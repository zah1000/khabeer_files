<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Registered;
use App\Models\Subscription;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GrantTrialSubscriptions
{
    public function handle(Registered $event): void
    {
        $user = $event->user;

        // الدورات المطلوب منحها تجريبيًا
        $courseIds = [1, 3];

        foreach ($courseIds as $courseId) {
            // رقم فاتورة شكلي لتجربة
            $invoice = 1;

            // ينتهي بعد 7 أيام (حسب توقيت الرياض) بنهاية اليوم
            $endDate = now('Asia/Riyadh')->addDays(7)->endOfDay();

            // امنع التكرار لو أعيد الحدث لأي سبب
            Subscription::updateOrCreate(
                ['user_id' => $user->id, 'course_id' => $courseId],
                ['invoiceNo' => $invoice, 'end_date' => $endDate]
            );

            // نظّف الكاش اللي تعتمد عليه في العرض
            Cache::forget("user:{$user->id}:subscriptions:list");
            Cache::forget("user:{$user->id}:course:{$courseId}:isActive");
        }
    }
}
