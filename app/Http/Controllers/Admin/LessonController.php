<?php

namespace App\Http\Controllers\Admin;

use App\Models\Course;
use App\Models\Book;
use App\Models\Lesson;
use App\Models\LessonSection;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class LessonController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
{
    // لملء فلتر الدورة
    $courses = Course::select('id','title')->orderByDesc('id')->get();

    $lessons = Lesson::with(['book.course'])
        ->when($request->filled('course_id'), function ($q) use ($request) {
            $q->whereHas('book', function ($q2) use ($request) {
                $q2->where('course_id', $request->course_id);
            });
        })
        ->when($request->filled('book_id'), function ($q) use ($request) {
            $q->where('book_id', $request->book_id);
        })
        ->when($request->filled('lesson_id'), function ($q) use ($request) {
            $q->where('id', $request->lesson_id);
        })
        ->when($request->filled('keyword'), function ($q) use ($request) {
            $kw = trim($request->keyword);
            if ($kw !== '') {
                $q->where(function ($qq) use ($kw) {
                    $qq->where('name', 'like', "%{$kw}%")
                       ->orWhere('short_title', 'like', "%{$kw}%")
                       ->orWhereHas('book', function ($b) use ($kw) {
                           $b->where('title', 'like', "%{$kw}%");
                       });
                });
            }
        })
        ->orderByDesc('id')
        ->paginate(10)
        ->appends($request->query());

    return view('admin.lessons.index', [
        'lessons' => $lessons,
        'courses' => $courses,
    ]);
}

    public function filter($id)
    {
        $lessonSections = LessonSection::where('lesson_id', $id)->get();
        return view('admin.lessonSections.index', ['lessonSections' => $lessonSections]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $books  = Book::all();
        $courses = \App\Models\Course::all();
        return view('admin.lessons.create', [
            'books' => $books,
            'courses' => $courses
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //

        $data = $request->validate(
            [
                'book_id' => 'required',
                'name' => 'required',
                'short_title' => 'required',
                'section.*.title' => 'required',
                'section.*.content' => 'required',
            ],
            [
                'book_id' => 'لابد من اختيار الكتاب',
                'name' => 'لابد من إضافة اسم الدرس',
                'short_title' => 'الوصف القصير مطلوب',
                'section.*.title'  => 'اسم القسم مطلوب',
                'section.*.content' => 'محتوى قسم الدرس  مطلوب',
            ]
        );
        $data['active'] = $request->input('active', 1);
        $lesson = Lesson::create($data);
        foreach ($request->section as  $record) {
            $record['lesson_id'] = $lesson->id;
            LessonSection::create($record);
        }

        session()->flash('success', 'Lesson created successfully');
        return redirect('/admin/lessons/')->with('message', 'Lesson Created Successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id) {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $lesson = Lesson::find($id);
        $courses = \App\Models\Course::all();
        $book = $lesson->book;
        $books = Book::all();
        return view('admin.lessons.edit', [
            'lesson'  => $lesson,
            'book'    => $book,
            'books'   => $books,
            'courses' => $courses,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $lesson = Lesson::find($id);
        $data = $request->validate(
            [
                'book_id' => 'required',
                'name' => 'required',
                'short_title' => 'required',
                'section.*.title' => 'required',
                'section.*.content' => 'required',
            ],
            [
                'lesson_id' => 'لابد من اختيار الدرس',
                'name' => 'لابد من إضافة اسم الدرس',
                'short_title' => 'الوصف القصير مطلوب',
                'section.*.title'  => 'اسم القسم مطلوب',
                'section.*.content' => 'محتوى قسم الدرس  مطلوب',
            ]
        );
        $data['active'] = $request->input('active', 1);
        $lesson->update($data);
        return redirect('/admin/lessons/')->with('message', 'Lesson Edited Successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $lesson  = Lesson::find($id);
        $lesson->delete();
        return redirect('/admin/lessons')->with('message', 'Lesson Deleted Successfully');
    }

    public function trashed()
    {
        $lessons = Lesson::onlyTrashed()->paginate(10);
        $courses = Course::select('id','title')->orderByDesc('id')->get();

        return view('admin.lessons.index', [
            'lessons' => $lessons,
            'courses' => $courses,
        ]);
    }

    public function restore($id)
    {
        $lessons = Lesson::onlyTrashed()->paginate(10);
        $lesson = Lesson::onlyTrashed()->where('id', $id)->firstOrFail();

        if ($lesson == null) {
            abort(404);
        } else {
            $lesson->restore();
        }

        return redirect('/admin/trashed/lessons/');
    }
    public function forceDelete($id)
    {

        $lessons = Lesson::onlyTrashed()->paginate(10);

        $lesson = Lesson::onlyTrashed()->where('id', $id)->firstOrFail();
        if ($lesson == null) {
            abort(404);
        } else {

            $lesson->forceDelete();
        }

        return redirect('/admin/trashed/lessons/');
    }
}
