<?php

namespace App\Http\Controllers\Admin;

use App\Models\Quiz;
use App\Models\Lesson;
use App\Models\Course;
use App\Models\Book;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\QuestionFavorite;
use App\Models\QuestionReport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use App\Helpers\AESHelper;

class QuizController extends Controller
{
    /** ========== Helpers للكاش ========== */
    protected function keyLessonQuizzes($lessonId, $userId) {
        $uid = $userId ?: 'guest';
        return "quizzes:lesson:{$lessonId}:user:{$uid}";
    }
    protected function keyCourseQuizzes($courseId, $userId) {
        $uid = $userId ?: 'guest';
        return "quizzes:course:{$courseId}:user:{$uid}";
    }
    protected function keyCourseBooks($courseId) {
        return "catalog:books:course:{$courseId}";
    }
    protected function keyBookLessons($bookId) {
        return "catalog:lessons:book:{$bookId}";
    }
    protected function keyFavorites($userId) {
        return "favorites:quizzes:user:{$userId}";
    }

    protected function forgetLesson($lessonId) {
        // نظّف لكل المستخدمين الشائعين: guest + المستخدم الحالي
        $current = auth()->id();
        Cache::forget($this->keyLessonQuizzes($lessonId, null));
        if ($current) Cache::forget($this->keyLessonQuizzes($lessonId, $current));
    }
    protected function forgetCourse($courseId) {
        $current = auth()->id();
        Cache::forget($this->keyCourseQuizzes($courseId, null));
        if ($current) Cache::forget($this->keyCourseQuizzes($courseId, $current));
        Cache::forget($this->keyCourseBooks($courseId));
    }
    protected function forgetBook($bookId) {
        Cache::forget($this->keyBookLessons($bookId));
        // امسح أيضًا قوائم الدورات المرتبطة
        $courseId = Book::whereKey($bookId)->value('course_id');
        if ($courseId) $this->forgetCourse($courseId);
    }
    protected function forgetFavoritesOf($userId) {
        Cache::forget($this->keyFavorites($userId));
    }

    /** ========== CRUD (لوحة التحكم) ========== */
    public function index(Request $request)
    {
        // سنعرض قائمة الدورات لتعبئة فلتر الدورة في الواجهة
        $courses = Cache::rememberForever('catalog:courses:all', fn () =>
            Course::select('id','title')->orderByDesc('id')->get()
        );

        $quizzes = Quiz::with(['lesson.book.course'])
            ->when($request->filled('course_id'), function ($q) use ($request) {
                $q->whereHas('lesson.book', function ($q2) use ($request) {
                    $q2->where('course_id', $request->course_id);
                });
            })
            ->when($request->filled('book_id'), function ($q) use ($request) {
                $q->whereHas('lesson', function ($q2) use ($request) {
                    $q2->where('book_id', $request->book_id);
                });
            })
            ->when($request->filled('lesson_id'), function ($q) use ($request) {
                $q->where('lesson_id', $request->lesson_id);
            })
            ->when($request->filled('keyword'), function ($q) use ($request) {
                $kw = trim($request->keyword);
                if ($kw !== '') {
                    $q->where('question', 'like', "%{$kw}%");
                }
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->appends($request->query()); // للحفاظ على الفلاتر أثناء التصفح

        return view('admin.quizzes.index', [
            'quizzes' => $quizzes,
            'courses' => $courses,
        ]);
    }


    public function create()
    {
        // لو عدد الكورسات كبير، يمكنك عمل rememberForever
        $courses = Cache::rememberForever('catalog:courses:all', fn() => Course::all());
        return view('admin.quizzes.create', ['courses' => $courses]);
    }

    public function store(Request $request)
    {
        $request->validate(
            [
                'lesson_id' => 'required',
                'question.*.question' => 'required',
                'question.*.answer0' => 'required',
                'question.*.answer1' => 'required',
                'question.*.answer2' => 'required',
                'question.*.answer3' => 'required',
                'question.*.right_answer' => 'required',
                'question.*.explaination' => 'nullable',
            ],
            [
                'lesson_id' => 'لابد من اختيار الدرس',
                'question.*.question' => 'حقل السؤال مطلوب',
                'question.*.answer0' => 'حقل الإجابات مطلوب',
                'question.*.answer1' => 'حقل الإجابات مطلوب',
                'question.*.answer2' => 'حقل الإجابات مطلوب',
                'question.*.answer3' => 'حقل الإجابات مطلوب',
                'question.*.right_answer' => 'حقل الإجابة الصحيحة  مطلوب',
            ]
        );

        $lessonId = (int) $request->lesson_id;
        $bookId   = Lesson::whereKey($lessonId)->value('book_id');
        $courseId = $bookId ? Book::whereKey($bookId)->value('course_id') : null;

        foreach ($request->question as $record) {
            $record['lesson_id'] = $lessonId;
            Quiz::create($record);
        }

        // نظف كاش الدرس/الكتاب/الدورة
        $this->forgetLesson($lessonId);
        if ($bookId) $this->forgetBook($bookId);
        if ($courseId) $this->forgetCourse($courseId);

        return redirect('/admin/quizzes')->with('message', 'Quiz created Successfully');
    }

    public function edit(string $id)
        {
            $quiz     = Quiz::with('lesson.book.course')->findOrFail($id);
            $lessons  = Cache::rememberForever('catalog:lessons:all', fn() => Lesson::all());
            $courses  = Cache::rememberForever('catalog:courses:all', fn() => Course::select('id','title')->get());
            return view('admin.quizzes.edit', compact('quiz','lessons','courses'));
        }


    public function update(Request $request, string $id)
    {
        $quiz = Quiz::find($id);

        $data = $request->validate(
            [
                'lesson_id' => 'required',
                'question' => 'required',
                'answer0' => 'required',
                'answer1' => 'required',
                'answer2' => 'required',
                'answer3' => 'required',
                'right_answer' => 'required',
                'explaination' => 'nullable',
            ],
            [
                'lesson_id' => 'لابد من اختيار الدرس',
                'question' => 'حقل السؤال مطلوب',
                'answer0' => 'حقل الإجابات مطلوب',
                'answer1' => 'حقل الإجابات مطلوب',
                'answer2' => 'حقل الإجابات مطلوب',
                'answer3' => 'حقل الإجابات مطلوب',
                'right_answer' => 'حقل الإجابة الصحيحة  مطلوب',
            ]
        );

        $oldLessonId = $quiz->lesson_id;
        $quiz->update($data);

        // نظّف كاش الدرس القديم والجديد وما يتبعهم
        foreach (array_unique([$oldLessonId, (int)$data['lesson_id']]) as $lessonId) {
            $bookId   = Lesson::whereKey($lessonId)->value('book_id');
            $courseId = $bookId ? Book::whereKey($bookId)->value('course_id') : null;
            $this->forgetLesson($lessonId);
            if ($bookId) $this->forgetBook($bookId);
            if ($courseId) $this->forgetCourse($courseId);
        }

        return redirect('/admin/quizzes')->with('message', 'Quiz Edited Successfully');
    }

    public function destroy(string $id)
    {
        $quiz = Quiz::find($id);
        if ($quiz) {
            $lessonId = $quiz->lesson_id;
            $quiz->delete();

            $bookId   = Lesson::whereKey($lessonId)->value('book_id');
            $courseId = $bookId ? Book::whereKey($bookId)->value('course_id') : null;

            $this->forgetLesson($lessonId);
            if ($bookId) $this->forgetBook($bookId);
            if ($courseId) $this->forgetCourse($courseId);
        }
        return redirect('/admin/quizzes')->with('message', 'Quiz Deleted Successfully');
    }

    /** ========== Endpoints مساعدة ========== */
    public function getBooks($courseId)
    {
        $books = Cache::rememberForever($this->keyCourseBooks($courseId), function () use ($courseId) {
            return Book::where('course_id', $courseId)->get();
        });
        return response()->json($books);
    }

    public function getLessons($bookId)
    {
        $lessons = Cache::rememberForever($this->keyBookLessons($bookId), function () use ($bookId) {
            return Lesson::where('book_id', $bookId)->get();
        });
        return response()->json($lessons);
    }

    public function getAllQuizzesByCourse($courseId)
    {
        // (بدون بيانات المفضلة/التقارير لكل مستخدم) — استخدام عام
        $key = "quizzes:course:{$courseId}:basic";
        $quizzes = Cache::remember($key, 600, function () use ($courseId) {
            return Quiz::with('lesson')
                ->whereHas('lesson.book.course', fn($q) => $q->where('id', $courseId))
                ->get();
        });
        return response()->json($quizzes);
    }

    /** ========== Toggle Favorite / Report ========== */
    public function toggleFavorite($id)
    {
        $userId = auth()->id();
        $favorite = QuestionFavorite::where('user_id', $userId)
                                    ->where('quiz_id', $id)
                                    ->first();

        if ($favorite) {
            $favorite->delete();
            $this->forgetFavoritesOf($userId);
            // نظّف مفاتيح قوائم الأسئلة التي تعتمد is_favorite
            $this->cleanUserDependentKeys($userId, $id);
            return response()->json(['is_favorite' => false]);
        } else {
            QuestionFavorite::create([
                'user_id' => $userId,
                'quiz_id' => $id
            ]);
            $this->forgetFavoritesOf($userId);
            $this->cleanUserDependentKeys($userId, $id);
            return response()->json(['is_favorite' => true]);
        }
    }

    public function report(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:1000'
        ]);

        QuestionReport::create([
            'user_id' => auth()->id(),
            'quiz_id' => $id,
            'reason' => $request->reason
        ]);

        // نظّف مفاتيح تعتمد is_reported
        $this->cleanUserDependentKeys(auth()->id(), $id);

        return response()->json(['success' => true]);
    }

    protected function cleanUserDependentKeys($userId, $quizId)
    {
        // امسح صفحات الكاش التي تعرض is_favorite/is_reported
        // 1) بحسب الدرس
        $lessonId = Quiz::whereKey($quizId)->value('lesson_id');
        if ($lessonId) {
            Cache::forget($this->keyLessonQuizzes($lessonId, $userId));
        }

        // 2) بحسب الدورة
        if ($lessonId) {
            $bookId   = Lesson::whereKey($lessonId)->value('book_id');
            $courseId = $bookId ? Book::whereKey($bookId)->value('course_id') : null;
            if ($courseId) {
                Cache::forget($this->keyCourseQuizzes($courseId, $userId));
            }
        }
    }

    /** ========== Endpoints واجهة المستخدم ========== */
    public function quizData($lessonId)
    {
        $userId = auth()->id();

        $key = $this->keyLessonQuizzes($lessonId, $userId);
        $payload = Cache::remember($key, 600, function () use ($lessonId, $userId) {
            $quizzes = Quiz::where('lesson_id', $lessonId)
                ->withCount([
                    'favorites as is_favorite' => function ($q) use ($userId) {
                        if ($userId) $q->where('user_id', $userId);
                        else $q->whereRaw('1=0');
                    },
                    'reports as is_reported' => function ($q) use ($userId) {
                        if ($userId) $q->where('user_id', $userId);
                        else $q->whereRaw('1=0');
                    },
                ])
                ->get();

            $lesson  = Lesson::find($lessonId);
            $answers = $quizzes->map(function ($q) {
                return AESHelper::encrypt($q->right_answer);
            });
            

            return [
                'lesson'    => $lesson,
                'questions' => $quizzes->map(function ($q) {
                    return [
                        'id'          => $q->id,
                        'question'    => AESHelper::encrypt($q->question),
                        'answer0'     => AESHelper::encrypt($q->answer0),
                        'answer1'     => AESHelper::encrypt($q->answer1),
                        'answer2'     => AESHelper::encrypt($q->answer2),
                        'answer3'     => AESHelper::encrypt($q->answer3),
                        'explaination'=> AESHelper::encrypt($q->explaination),
                        'is_favorite' => $q->is_favorite,
                        'is_reported' => $q->is_reported,
                    ];
                }),
                'answers'   => $quizzes->map(fn($q) => AESHelper::encrypt($q->right_answer)),
                'submit'    => true,
            ];
            
        });

        return response()->json($payload);
    }

    public function quizzesByCourse($courseId)
{
    $userId = auth()->id();
    $key = $this->keyCourseQuizzes($courseId, $userId);

    $quizzes = Cache::remember($key, 600, function () use ($courseId, $userId) {
        return Quiz::whereHas('lesson.book', function ($q) use ($courseId) {
                $q->where('course_id', $courseId);
            })
            ->with(['lesson:id,name,book_id'])
            ->withCount([
                'favorites as is_favorite' => function ($q) use ($userId) {
                    if ($userId) $q->where('user_id', $userId);
                    else $q->whereRaw('1=0');
                },
                'reports as is_reported' => function ($q) use ($userId) {
                    if ($userId) $q->where('user_id', $userId);
                    else $q->whereRaw('1=0');
                },
            ])
            ->get();
    });

    // جلب بيانات الكورس نفسه
    $course = \App\Models\Course::find($courseId);

    return response()->json([
        'questions' => $quizzes,
        'answers'   => $quizzes->pluck('right_answer')->values(), // زي quiz-data
        'lesson'    => null, // لأنه جاي من الكورس
        'course'    => $course ? [
            'id'    => $course->id,
            'title' => $course->title,
        ] : null,
        'submit'    => false, // أو true لو تبغى تتيح إرسال النتيجة
    ]);
}



public function favoriteQuizzes(Request $request)
{
    $userId = auth()->id();
    if (!$userId) {
        return response()->json(['message' => 'Unauthenticated'], 401);
    }

    $key = $this->keyFavorites($userId);
    $quizzes = Cache::remember($key, 600, function () use ($userId) {
        return Quiz::whereHas('favorites', fn($q) => $q->where('user_id', $userId))
            ->with(['lesson:id,name,book_id'])
            ->withCount([
                'favorites as is_favorite' => fn($q)=>$q->where('user_id', $userId),
                'reports as is_reported'   => fn($q)=>$q->where('user_id', $userId),
            ])
            ->latest()
            ->get()
            ->map(function ($q) {
                return [
                    'id'          => $q->id,
                    'question'    => AESHelper::encrypt($q->question),
                    'answer0'     => AESHelper::encrypt($q->answer0),
                    'answer1'     => AESHelper::encrypt($q->answer1),
                    'answer2'     => AESHelper::encrypt($q->answer2),
                    'answer3'     => AESHelper::encrypt($q->answer3),
                    'explaination'=> AESHelper::encrypt($q->explaination),
                    'right_answer'=> AESHelper::encrypt($q->right_answer),
                    'is_favorite' => $q->is_favorite,
                    'is_reported' => $q->is_reported,
                ];
            });
    });

    return response()->json($quizzes);
}
}
