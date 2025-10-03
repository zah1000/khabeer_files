<?php

namespace App\Http\Controllers\web;

use App\Models\Cart;
use App\Models\Subscription;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Services\TapServices;
use App\Models\Invoice;
use App\Models\Payment;
use GuzzleHttp\Psr7\Response;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use App\Models\Course;
use Illuminate\Support\Facades\DB;

class PayController extends Controller
{
    private $tapServices;
    public function __construct(TapServices $tapServices)
    {
        $this->tapServices = $tapServices;
    }
    public function pay(Request $request)
    {
        $client = new \GuzzleHttp\Client();
        $cart = Cart::where('user_id', auth()->user()->id)->firstOrFail();
        $data = [
            "amount" => $cart->price,
            "currency" =>"SAR",
            "customer_initiated" => "true",
            "threeDSecure" => true,
            "product" => "GOSELL",
            "descripiton" => [],
            "metadata" => [
                "course_id" => $cart->course->id,
                "course_name" => $cart->course->title,
                "user_id" => auth()->user()->id,
            ],
            "customer" => [
                "first_name" => $request['first_name'],
                "middle_name" => $request['middle_name'],
                "last_name" => $request['last_name'],
                "email" => auth()->user()->email,
                "phone" => [
                    "country_code" => $request['country_code'],
                    "number" => $request['moble_number'],
                ],

            ],
            "source" => ["id" => "src_all"],
            "post" => ["url" => "https://khbeir.com/pay/callback"],
            "redirect" => ["url" => "https://khbeir.com/pay/callback"],
        ];
        return  $this->tapServices->sendPayment($data);
    }



    public function payCallback(Request $request)
{
    $tapId = $request->input('tap_id');

    if (!$tapId) {
        // لا يوجد tap_id → فشل
        return redirect('/pay/error');
    }

    try {
        // 1) اجلب بيانات العملية من Tap (المصدر الموثوق)
        $charge = $this->tapServices->retriveCharge($tapId);

        // حالة الدفع المقبولة
        $isSuccess = in_array(($charge['status'] ?? ''), ['CAPTURED', 'COMPLETED'], true);

        // استخرج البيانات المهمة من charge
        $meta     = $charge['metadata']   ?? [];
        $customer = $charge['customer']   ?? [];
        $source   = $charge['source']     ?? [];
        $ref      = $charge['reference']  ?? [];

        // لا تعتمد على جلسة المستخدم داخل callback — استخدم metadata
        $userId   = (int)($meta['user_id']   ?? 0);
        $courseId = (int)($meta['course_id'] ?? 0);
        $courseName = (string)($meta['course_name'] ?? '');

        if (!$userId || !$courseId) {
            // metadata ناقصة → لا نستطيع إنشاء اشتراك
            return redirect('/pay/error');
        }

        if (!$isSuccess) {
            // فشل الدفع: نظّف العربة (إن وجدت) ثم وجّه لصفحة الخطأ
            if ($userId) {
                $cart = Cart::where('user_id', $userId)->first();
                if ($cart) $cart->delete();
            }
            return redirect('/pay/error');
        }

        $course = Course::findOrFail($courseId);
        $durationDays = max(1, (int)$course->period);

        // 2) عند النجاح: خزّن كل شيء الذكي داخل معاملة واحدة + idempotency
        $paymentData = [
            'id'              => $tapId,
            'transaction_id'  => $tapId,
            'order_refrence'  => $ref['track'] ?? null,
            'payment_method'  => $source['payment_method'] ?? null,
            'payment_email'   => $customer['email'] ?? null,
            'first_name'      => $customer['first_name'] ?? null,
            'last_name'       => $customer['last_name']  ?? null,
            'country_code'    => $customer['phone']['country_code'] ?? null,
            'mobile_number'   => $customer['phone']['number'] ?? null,
            'amount'          => $charge['amount'] ?? null,
            'status'          => $charge['status'] ?? null,
            // احتفظ بالحقول الخام إذا كان موديل Payment عندك يقبلها
            'metadata'        => $meta,
        ];

        $invoice = null;

        DB::transaction(function () use ($tapId, $paymentData, $userId, $courseId, $courseName, $durationDays, &$invoice) {
            $payment = \App\Models\Payment::firstOrCreate(
                ['transaction_id' => $tapId],
                $paymentData
            );

            // 2.b) أنشئ/اجلب الفاتورة المرتبطة بهذه العملية
            $invoice = \App\Models\Invoice::firstOrCreate(
                ['payment_id' => $payment->id],
                [
                    'user_id'    => $userId,
                    'course_id'  => $courseId,
                    'course_name'=> $courseName,
                    'price'      => $paymentData['amount'] ?? 0,
                    'payment_id' => $payment->id,
                ]
            );

            // 2.c) أنشئ/اجلب الاشتراك (idempotent على invoiceNo)
            $endDate = now('Asia/Riyadh')->addDays($durationDays);
            \App\Models\Subscription::firstOrCreate(
                ['invoiceNo' => $invoice->id],
                [
                    'user_id'   => $userId,
                    'course_id' => $courseId,
                    'end_date'  => $endDate,
                ]
            );
        });

        // 3) نظّف السلة (إن وجدت)
        $cart = Cart::where('user_id', $userId)->first();
        if ($cart) $cart->delete();

        // 4) فكّ الكاش المتعلق باشتراكات المستخدم
        Cache::forget("user:$userId:activeCourses");
        Cache::forget("user:$userId:expiredCourses");
        Cache::forget("user:$userId:course:$courseId:isActive");
        Cache::forget("user:$userId:subscriptions:list");

        // 5) أعرض صفحة النجاح مع البيانات المهمة
        return view('web.subscribe.success', ['paymentData' => $charge]);

    } catch (\Throwable $e) {
        // في حال أي استثناء: لا تسرب تفاصيل للمستخدم
        try {
            if (!empty($userId)) {
                $cart = Cart::where('user_id', $userId)->first();
                if ($cart) $cart->delete();
            }
        } catch (\Throwable $ignore) {}

        return redirect('/pay/error');
    }
}


    public function payError()
    {
        return "Failed";
    }
    public function paymentSuccess(){
         return view('web.subscribe.success', ['courses' => $courses, 'units' => $units, 'languages' => $languages, 'terms' => $terms, 'book' => $book]);
    }
}