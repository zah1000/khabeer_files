<?php

use App\Models\Course;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\web\PayController;
use App\Http\Controllers\web\WebController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\web\SearchController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\LessonController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\LessonSectionController;
use App\Http\Controllers\Admin\settings\TermController;
use App\Http\Controllers\Admin\settings\UnitController;
use App\Http\Controllers\Admin\CourseCategoryController;
use App\Http\Controllers\Admin\settings\SiteConfigController;
use App\Http\Controllers\Admin\settings\TrainerController;
use App\Http\Controllers\Admin\UploadController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\QuizzResultController;
use App\Http\Controllers\Api\CommentController;
use App\Models\QuizzResult;
use App\Models\Lesson;
use App\Http\Controllers\Web\UserProfileController;
use App\Http\Controllers\Api\FollowController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Api\FollowController as ApiFollowController;
use App\Http\Middleware\MinifyHtml;
use App\Http\Controllers\Admin\CacheController;

Route::get('/', [WebController::class, 'home'])->name('home');
Route::get('/course/{slug}', [WebController::class, 'singleCourse']);
Route::get('/course-category/{slug}', [WebController::class, 'courseCategory']);
Route::get('/privacy-policy', [WebController::class, 'policy']);
Route::get('/search/course', [SearchController::class, 'searchLessons']);


//Auth Routes
Route::middleware(['auth'])->group(
    function () {
        Route::get('/book/single/{slug}', [WebController::class, 'singleBook']);
        Route::get('/lesson/{slug}', [WebController::class, 'singleLesson']);
        Route::get('/lesson/{slug}/quiz', [WebController::class, 'takeQuiz']);
        Route::post('/result/submit', [QuizzResultController::class, 'store']);
        Route::get('/course/{slug}/subscribe', [WebController::class, 'subscribe']);
        Route::post('/subscribe/cart', [WebController::class, 'addToCart']);
        Route::get('/cart', [WebController::class, 'paymentInfo']);
        Route::post('/pay', [PayController::class, 'pay']);
        Route::get(env('TAP_CALLBACK'), [PayController::class, 'payCallBack']);
        Route::get(env('TAP_ERROR'), [PayController::class, 'payError']);
    }
);

//app\Listeners\GrantTrialSubscriptions.php يمنح تسجيل تجريبي لمدة 7 ايام  app\Providers\EventServiceProvider.php
//Admin Routes

Route::get('/admin', function () {
    if (Auth::user() != null) {
        $loggedUser = Auth::user();
        if ($loggedUser['admin'] != 1) {
            return redirect('/');
        } else {
            return view('admin.dashboard');
        }
    } else {
        return redirect('/login');
    }
})->middleware(['auth', 'verified'])->name('dashboard');

Route::group(
    ['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth', 'verified']],
    function () {
        Route::resource('/courses-categories', CourseCategoryController::class)->names('courseCategories');
        Route::get('/course-category/courses/{id}', [CourseCategoryController::class, 'filter']);
        Route::post('/courses-categories/{courses_category}/deleteimage', [CourseCategoryController::class, 'deleteImage']);
        Route::resource('courses', CourseController::class)->names('courses');
        Route::post('/courses/{course}/deleteimage', [CourseController::class, 'deleteImage']);
        Route::get('/course/books/{id}', [CourseController::class, 'filter']);
        Route::resource('/books', BookController::class)->names('books');
        Route::get('/book/lessons/{id}', [BookController::class, 'filter']);
        Route::resource('/lessons', LessonController::class)->names('lesson');
        Route::resource('/subscriptions', SubscriptionController::class)->names('subscriptions');
        Route::resource('/lesson-sections', LessonSectionController::class)->names('lessonSections');
        Route::get('/lessson/lesson-sections/{id}', [LessonController::class, 'filter']);
        Route::resource('/quizzes', QuizController::class)->names('quiz');
        Route::resource('/users', UserController::class)->names('user');
        Route::get('/admins', [UserController::class, 'getAdmins']);
        
        //Settings
        Route::resource('/units', UnitController::class);
        Route::get('/units/books/{id}', [UnitController::class, 'filter']);

        Route::resource('/terms', TermController::class);
        Route::get('/terms/books/{id}', [TermController::class, 'filter']);

        Route::resource('/trainers', TrainerController::class);
        Route::get('/trainers/courses/{id}', [TrainerController::class, 'filter']);

        Route::get('/about', [SiteConfigController::class, 'editAbout']);
        Route::put('/about', [SiteConfigController::class, 'updateAbout']);

        Route::get('/policy', [SiteConfigController::class, 'editPolicy']);
        Route::put('/policy', [SiteConfigController::class, 'updatePolicy']);

        Route::get('/contacts', [SiteConfigController::class, 'editContacts']);
        Route::put('/contacts', [SiteConfigController::class, 'updateContacts']);


        // Trashed
        Route::get('/trashed/courses-categories', [CourseCategoryController::class, 'trashed']);
        Route::get('/trashed/courses', [CourseController::class, 'trashed']);
        Route::get('/trashed/books', [BookController::class, 'trashed']);
        Route::get('/trashed/lessons', [LessonController::class, 'trashed']);


        //Force Delete
        Route::post('/trashed/courses-categories/force-delete/{id}', [CourseCategoryController::class, 'forceDelete']);
        Route::post('/trashed/courses/force-delete/{id}', [CourseController::class, 'forceDelete']);
        Route::post('/trashed/books/force-delete/{id}', [BookController::class, 'forceDelete']);
        Route::post('/trashed/lessons/force-delete/{id}', [LessonController::class, 'forceDelete']);

        // Restore Trashed
        Route::get('/trashed/courses-categories/{id}/restore', [CourseCategoryController::class, 'restore']);
        Route::get('/trashed/courses/{id}/restore', [CourseController::class, 'restore']);
        Route::get('/trashed/books/{id}/restore', [BookController::class, 'restore']);
        Route::get('/trashed/lessons/{id}/restore', [LessonController::class, 'restore']);
        
        Route::post('/upload', [UploadController::class, 'storeUpload']);
        
    }
);

    Route::get('/lesson-sections/create', [LessonSectionController::class, 'create'])->name('lessonSections.create');
    Route::post('/lesson-sections', [LessonSectionController::class, 'store'])->name('lessonSections.store');
    Route::get('/courses/lesson_index', [SearchController::class, 'lessonIndex'])->name('lessons.index');


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/my-courses', [WebController::class, 'myCourses']);
    Route::get('/register', [ProfileController::class, 'create'])->name('profile.create');
    Route::post('/admin/logout', [AuthenticatedSessionController::class, 'adminLogout'])
        ->name('adminLogout');
    Route::post('/logout', [AuthenticatedSessionController::class, 'adminLogout'])
        ->name('logout');
});


// اسمح فقط بـ ar أو en مثلاً
Route::get('/{locale}', function ($locale) {
    $allowed = config('app.available_locales', ['ar', 'en']);
    if (in_array($locale, $allowed, true)) {
        app()->setLocale($locale);
        // رجّع المستخدم للصفحة الرئيسية (أو لأي صفحة تناسبك)
        return redirect()->route('home');
    }
    abort(404);
})->where('locale', 'ar|en');



Route::get('language/{locale}', function ($locale) {
    app()->setLocale($locale);
    session()->put('locale', $locale);
    return redirect()->back();
});
/*
Route::get('/courses/{slug}', function ($slug) {
    $course = Course::where('slug', $slug)->first();
});
*/
require __DIR__ . '/auth.php';

Route::get('/lesson/{id}/quiz-vue', [WebController::class, 'vueQuiz']);
/*
Route::middleware('auth')->get('/lesson/{id}/quiz-data', function ($id) {
    $user = auth()->user();
    $lesson = Lesson::findOrFail($id);
    $previousresults = QuizzResult::where('user_id', $user->id)
        ->where('lesson_id', $lesson->id)->first();

    $submit = $previousresults === null;
    $questions = $lesson->quiz;

    return response()->json([
        'lesson' => $lesson,
        'questions' => $questions->map(function ($q) {
            return [
                'id' => $q->id,
                'question' => $q->question,
                'answer0' => $q->answer0,
                'answer1' => $q->answer1,
                'answer2' => $q->answer2,
                'answer3' => $q->answer3,
                'explaination' => $q->explaination,
            ];
        }),
        'answers' => $questions->pluck('right_answer'),
        'submit' => $submit
    ]);
});
*/
//خاص بصفحة  انشاء الاسئلة للادمن لجلب الوحدة و الدرس
//خاص بصفحة QuizApp
Route::get('/get-books/{courseId}', [QuizController::class, 'getBooks']);
Route::get('/get-lessons/{bookId}', [QuizController::class, 'getLessons']);
Route::get('/api/courses', function () {
    return response()->json(\App\Models\Course::all());
});

Route::get('/quizzes/by-course/{courseId}', [QuizController::class, 'getAllQuizzesByCourse']);
// حق رابط الاختبار للدورات
Route::middleware(['auth', MinifyHtml::class])->get('/course/{slug}/quiz', [WebController::class, 'courseQuizPage'])->name('course.quiz');

Route::middleware('auth')->group(function () {
    Route::post('/quizzes/{id}/favorite', [QuizController::class, 'toggleFavorite']);
    Route::post('/quizzes/{id}/report', [QuizController::class, 'report']);
});

// routes/web.php أو routes/api.php حسب استخدامك
Route::get('/lesson/{lessonId}/quiz-data', [\App\Http\Controllers\Admin\QuizController::class, 'quizData']);
Route::get('/quizzes/by-course/{courseId}', [\App\Http\Controllers\Admin\QuizController::class, 'quizzesByCourse']);

Route::middleware('auth')->group(function () {
    Route::post('/quizzes/{id}/favorite', [\App\Http\Controllers\Admin\QuizController::class, 'toggleFavorite']);
    Route::post('/quizzes/{id}/report',   [\App\Http\Controllers\Admin\QuizController::class, 'report']);
});
Route::middleware('auth')->group(function () {
    Route::get('/quizzes/favorites', [\App\Http\Controllers\Admin\QuizController::class, 'favoriteQuizzes']);
});


// routes/api.php

Route::middleware('auth')->group(function () {
    Route::get('/comments/{quiz}', [CommentController::class, 'index']); 
    Route::post('/comments', [CommentController::class, 'store']);
    Route::put('/comments/{comment}', [CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
});

Route::get('/u/{user}', [UserProfileController::class, 'show'])->name('profile.show');


Route::get('/users/{user}/followings', [ApiFollowController::class, 'followings'])
    ->name('follow.followings');

Route::middleware('auth')->group(function () {
    Route::post('/users/{user}/follow-toggle', [FollowController::class, 'toggle'])->name('follow.toggle');
    Route::get('/users/{user}/follow-counts', [FollowController::class, 'counts'])->name('follow.counts');
    Route::get('/users/{user}/follow-status', [FollowController::class, 'status'])->name('follow.status');
  });

  Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
});

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.markAllRead');

    Route::delete('/notifications/delete-all', [NotificationController::class, 'deleteAll'])->name('notifications.deleteAll');

    Route::get('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
});


Route::middleware('auth')->get('/quiz/{id}', [WebController::class, 'showQuestion'])->name('quiz.question');

// routes/web.php
Route::middleware('auth')->delete(
    '/results/lesson/{lesson}',
    [\App\Http\Controllers\QuizzResultController::class, 'destroyByLesson']
)->name('results.destroyByLesson');

Route::get('/admin/course/books/{id}', [CourseController::class, 'myfilter']);

Route::fallback(function () {
    abort(404);
});



Route::middleware(['auth']) // أضف وسيط الصلاحيات المناسب عندك (مثلاً is_admin)
    ->prefix('admin/cache')
    ->group(function () {
        Route::post('/flush-all', [CacheController::class, 'flushAll'])->name('admin.cache.flushAll');
        Route::post('/flush-catalog', [CacheController::class, 'flushCatalog'])->name('admin.cache.flushCatalog'); // اختياري
    });


    Route::middleware(['auth'])->prefix('admin')->group(function () {
        Route::resource('promocodes', \App\Http\Controllers\Admin\PromoCodeController::class);
    });
    