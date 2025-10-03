<?php

namespace App\Http\Controllers\web;

use App\Models\Book;
use App\Models\Cart;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\SiteConfig;
use App\Models\QuizzResult;
use App\Models\Subscription;
use Illuminate\Http\Request;
use App\Models\CourseCategory;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class WebController extends Controller
{

public function home()
{
    $categories = Cache::tags(['home','categories'])
        ->remember('home:categories', now()->addHours(6), function () {
            return CourseCategory::has('courses')->get();
        });

    $courses = Cache::tags(['home','courses'])
        ->remember('home:courses', now()->addHours(6), function () {
            return Course::all();
        });

    $activeCourseIds  = [];
    $expiredCourseIds = [];

    if (Auth::check()) {
        $uid = Auth::id();

        $activeCourseIds = Cache::tags(['subscriptions',"user:$uid"])
            ->remember("user:$uid:activeCourses", now()->addMinutes(5), function () use ($uid) {
                return Subscription::where('user_id', $uid)
                    ->active()
                    ->pluck('course_id')
                    ->toArray();
            });

        $expiredCourseIds = Cache::tags(['subscriptions',"user:$uid"])
            ->remember("user:$uid:expiredCourses", now()->addMinutes(5), function () use ($uid) {
                return Subscription::where('user_id', $uid)
                    ->whereNotNull('end_date')
                    ->whereDate('end_date', '<', now('Asia/Riyadh')->startOfDay())
                    ->pluck('course_id')
                    ->toArray();
            });
    }

    return view('web.home', [
        'courses' => $courses,
        'categories' => $categories,
        'activeCourseIds' => $activeCourseIds,
        'expiredCourseIds' => $expiredCourseIds,
    ]);
}


public function policy()
{
    $policy = Cache::remember('site:policy', now()->addHours(12), function () {
        return SiteConfig::query()->select('privacy-policy')->firstOrFail()['privacy-policy'];
    });

    return view('web.policy', ['policy' => $policy]);
}

private function getUserCourseStates(): array
{
    $activeCourseIds = [];
    $expiredCourseIds = [];

    if (Auth::check()) {
        $uid = Auth::id();

        $activeCourseIds = Cache::tags(['subscriptions',"user:$uid"])
            ->remember("user:$uid:activeCourses", now()->addMinutes(5), function () use ($uid) {
                return Subscription::where('user_id', $uid)
                    ->active()
                    ->pluck('course_id')
                    ->toArray();
            });

        $expiredCourseIds = Cache::tags(['subscriptions',"user:$uid"])
            ->remember("user:$uid:expiredCourses", now()->addMinutes(5), function () use ($uid) {
                return Subscription::where('user_id', $uid)
                    ->whereNotNull('end_date')
                    ->whereDate('end_date', '<', now('Asia/Riyadh')->startOfDay())
                    ->pluck('course_id')
                    ->toArray();
            });
    }

    return [$activeCourseIds, $expiredCourseIds];
}

public function courseCategory($slug)
{
    $category = Cache::remember("category:$slug:data", now()->addHours(6), function () use ($slug) {
        return CourseCategory::where('slug', $slug)->firstOrFail();
    });

    $courses = Cache::remember("category:$slug:courses", now()->addHours(6), function () use ($category) {
        return Course::where('category_id', $category->id)
            ->orderByDesc('id')
            ->get();
    });

    [$activeCourseIds, $expiredCourseIds] = $this->getUserCourseStates();

    return view('web.courses.category', [
        'category'         => $category,
        'courses'          => $courses,
        'activeCourseIds'  => $activeCourseIds,   // <<< مهم
        'expiredCourseIds' => $expiredCourseIds,  // <<< مهم
    ]);
}

public function singleCourse($slug)
{
    if (!Auth::check()) return redirect('/login');

    $course = Cache::remember("course:$slug:data", now()->addHours(6), function () use ($slug) {
        return Course::where('slug',$slug)->firstOrFail();
    });

    $isSubscribed = $this->hasActiveSubscription(auth()->id(), $course->id);
    if (!$isSubscribed) {
        return view('web.courses.single', ['subscriber' => 'false', 'course' => $course]);
    }

    $page = request('page', 1);
    $books = Cache::remember("course:{$course->id}:books:p{$page}", now()->addMinutes(10), function () use ($course) {
        // قلل N+1
        return Book::where('course_id', $course->id)
            ->with(['lessons.results:id,lesson_id', 'lessons.quiz:id,lesson_id'])
            ->paginate(20);
    });

    // احسب progress بدون ضرب DB ثاني
    foreach ($books as $book) {
        $resultCount = 0; $quizCount = 0;
        foreach ($book->lessons as $lesson) {
            if ($lesson->results && $lesson->results->isNotEmpty()) $resultCount++;
            if ($lesson->quiz && $lesson->quiz->isNotEmpty())       $quizCount++;
        }
        $book->progress = $quizCount > 0 ? ($resultCount / max(1,$quizCount) * 100) : 0;
    }

    return view('web.courses.single', [
        "books" => $books,
        "course" => $course,
        'subscriber' => 'true'
    ]);

        return view('web.courses.single', [
            'subscriber' => 'false',
            'course' => $course
        ]);
    }

    public function myCourses()
    {
        if (!Auth::check()) return redirect('/login');
        $uid = auth()->id();
    
        $subscribe = Cache::remember("user:$uid:subscriptions:list", now()->addMinutes(5), function () use ($uid) {
            return Subscription::where('user_id', $uid)->latest()->get();
        });
    
        return view('web.courses.myCourses', ['subscribe' => $subscribe]);
    }
    // عند إتمام دفع/إنشاء اشتراك/إلغائه: Cache::forget("user:$uid:subscriptions:list");
    

    public function singleBook($slug)
    {
        if (!Auth::check()) return redirect('/login');
    
        $book = Cache::remember("book:$slug:data", now()->addHours(6), function () use ($slug) {
            return Book::where('slug', $slug)->with('course:id,slug')->firstOrFail();
        });
    
        $course = $book->course;
        if (!$this->hasActiveSubscription(auth()->id(), $course->id)) {
            return view('web.courses.single', ['subscriber' => 'false', 'course' => $course]);
        }
    
        $lessons = Cache::remember("book:{$book->id}:lessons", now()->addHours(6), function () use ($book) {
            return Lesson::where('book_id', $book->id)->get();
        });

        return view('web.books.single', ["book" => $book, "lessons" => $lessons]);
    }

    public function singleLesson($slug, Request $request)
    {
        if (!Auth::check()) return redirect('/login');
    
        $lesson = Cache::remember("lesson:$slug:data", now()->addHours(6), function () use ($slug) {
            return Lesson::where('slug', $slug)
                ->with(['book.course:id,slug','lesson_sections'])
                ->firstOrFail();
        });
    
        $course = $lesson->book->course;
        if (!$this->hasActiveSubscription(auth()->id(), $course->id)) {
            return view('web.courses.single', ['subscriber' => 'false', 'course' => $course]);
        }
    
        // بدلاً من ضرب DB ثاني لجلب كل دروس الكتاب:
        $bookLessons = Cache::remember("book:{$lesson->book_id}:lessons", now()->addHours(6), function () use ($lesson) {
            return Lesson::where('book_id', $lesson->book_id)
                ->select('id','name','slug','book_id')
                ->get();
        });
        
    
        $keyword = $request->query('keyword', '');
        return view('web.lessons.single', [
            'lesson'=>$lesson, 'book'=>$lesson->book, 'lessons'=>$bookLessons,
            'sections'=>$lesson->lesson_sections, 'keyword'=>$keyword
        ]);
    }
    

    public function takeQuiz($id)
    {
        if (!Auth::check()) return redirect('/login');
    
        $lesson = Cache::remember("lesson:id:$id:model", now()->addHours(6), fn() =>
            Lesson::with(['book.course:id,slug'])->findOrFail($id)
        );
        $course = $lesson->book->course;
    
        if (!$this->hasActiveSubscription(Auth::id(), $course->id)) {
            return view('web.courses.single', ['subscriber' => 'false', 'course' => $course]);
        }
    
        // لا نجلب أسئلة هنا؛ واجهة Vue ستجلبها عبر /lesson/{lessonId}/quiz-data
        return view('web.lessons.quiz', ['lesson' => $lesson, 'course' => $course]);
    }
    
    
    public function vueQuiz($id)
    {
        if (!Auth::check()) return redirect('/login');
    
        $lesson = Cache::remember("lesson:id:$id:model", now()->addHours(6), fn() => Lesson::findOrFail($id));
        $course = $lesson->book->course;
    
        if (!$this->hasActiveSubscription(auth()->id(), $course->id)) {
            return view('web.courses.single', ['subscriber' => false, 'course' => $course]);
        }
    
        return view('web.lessons.quiz-vue', ['lesson'=>$lesson, 'course'=>$course]);
    }
    // عند إضافة/تعديل/حذف أسئلة: Cache::forget("lesson:{$lessonId}:questions");
    

    public function subscribe($slug, User $user)
    {
        $user = auth()->user();
        $course = Course::where('slug', $slug)->firstOrFail();

        if (!$user) {
            return redirect('/login');
        }

        // لو عنده اشتراك فعّال، رجّعه لكورساتي
        if ($this->hasActiveSubscription($user->id, $course->id)) {
            return redirect('/my-courses');
        }

        //  لو الدورة مجانية نسجّلها مباشرة كاشتراك بدون دفع
        if ($course->price == 0) {
            Subscription::create([
                'user_id'   => $user->id,
                'course_id' => $course->id,
                'invoiceNo' => 0,
                'end_date' => now('Asia/Riyadh')->addYear(),
            ]);

            // نسيان الكاش عشان يظهر على طول
            Cache::forget("user:{$user->id}:course:{$course->id}:isActive");
            Cache::forget("user:{$user->id}:subscriptions:list");

            return redirect('/course/' . $course->slug)
                ->with('success', 'تم تسجيلك في الدورة المجانية بنجاح');
        }

        // إذا ما عنده أو منتهي، يروح نموذج الاشتراك المدفوع
        return view('web.subscribe.form', ['user'  => $user,  'course' => $course]);
    }

    public function addToCart(Request $request)
    {
        if (!Auth::check()) {
            return redirect('/login');
        }
    
        $userId = auth()->id();
        $course = Course::findOrFail($request->course_id);
    
        // لو عنده اشتراك نشط بالفعل
        if ($this->hasActiveSubscription($userId, $course->id)) {
            return redirect('/my-courses');
        }
    
        //  التحقق من كود الخصم
        $promoCodeInput = $request->input('promocode');
        $discount = 0;
    
        if ($promoCodeInput) {
            $promo = \App\Models\PromoCode::where('code', $promoCodeInput)
                ->where(function($q) use ($course) {
                    $q->whereNull('course_id')
                      ->orWhere('course_id', $course->id);
                })
                ->where(function($q) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
                })
                ->first();
    
            if ($promo) {
                if ($promo->discount_type === 'percent') {
                    $discount = ($course->price * $promo->discount_value) / 100;
                } else {
                    $discount = $promo->discount_value;
                }
            }
        }
    
        $finalPrice = max(0, $course->price - $discount);
    
        //  لو السعر النهائي = 0 (دورة مجانية أو بعد الخصم)
        if ($finalPrice == 0) {
            $durationDays = max(1, (int)$course->period);
    
            \App\Models\Subscription::create([
                'user_id'   => $userId,
                'course_id' => $course->id,
                'invoiceNo' => 0,
                'end_date'  => now('Asia/Riyadh')->addDays($durationDays),
            ]);
    
            Cache::forget("user:$userId:course:{$course->id}:isActive");
            Cache::forget("user:$userId:subscriptions:list");
    
            return redirect('/course/' . $course->slug)
                ->with('success', 'تم تسجيلك في الدورة مجاناً');
        }
    
        //  إذا السعر > 0 → أضفه للسلة
        Cart::updateOrCreate(
            ['user_id' => $userId],
            [
                'course_id' => $course->id,
                'price'     => $finalPrice,
            ]
        );
    
        return redirect('/cart/');
    }
    

    public function paymentInfo(Cart $cart, User $user)
{
    if (!Auth::check()) {
        return redirect('/login');
    }

    $user = auth()->user();
    $cart = Cart::where('user_id', $user->id)->firstOrFail();

    $courseId = (int) $cart->course_id;

    if ($this->hasActiveSubscription($user->id, $courseId)) {
        return redirect('/my-courses');
    }

    return view('web.subscribe.payment-info', compact('user', 'cart'));
}

 
public function courseQuizPage($slug)
{
    if (!Auth::check()) return redirect('/login');

    $course = Cache::remember("course:$slug:data", now()->addHours(6), function () use ($slug) {
        return Course::where('slug', $slug)->firstOrFail();
    });

    $isSubscribed = $this->hasActiveSubscription(auth()->id(), $course->id);
    return $isSubscribed
        ? view('web.lessons.quiz-vue', ['course' => $course])
        : view('web.courses.single', ['subscriber' => 'false', 'course' => $course]);
}

private function hasActiveSubscription(int $userId, int $courseId): bool
{
    $key = "user:$userId:course:$courseId:isActive";
    return Cache::remember($key, now()->addSeconds(45), function () use ($userId, $courseId) {
        return Subscription::where('user_id', $userId)
            ->where('course_id', $courseId)
            ->active()
            ->exists();
    });
}
// عند نجاح الدفع/إنشاء اشتراك: Cache::forget("user:$userId:course:$courseId:isActive");

}
