<?php

namespace App\Http\Controllers\Admin;

use App\Models\Lesson;
use Illuminate\Http\Request;
use App\Models\LessonSection;
use App\Http\Controllers\Controller;
use Illuminate\Support\Str;

class LessonSectionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
   public function index()
{
    // Paginate lesson sections (10 per page)
    $lessonSections = LessonSection::paginate(10); 

    return view('admin.lessonSections.index', ['lessonSections' => $lessonSections]);
}




    /**
     * Show the form for creating a new resource.
     */
   public function create()
    {
        $lessons = Lesson::all(); // Get all lessons to associate a section
        return view('admin.lesson_sections.create', compact('lessons'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'lesson_id' => 'required|exists:lessons,id',
            'title' => 'required|string|max:255',
            'content' => 'required|string',
        ], [
            'lesson_id.required' => 'يجب اختيار الدرس المرتبط بالقسم',
            'lesson_id.exists' => 'الدرس المحدد غير موجود',
            'title.required' => 'عنوان القسم مطلوب',
            'content.required' => 'محتوى القسم مطلوب',
        ]);

        // Generate a slug
        $data['slug'] = Str::slug($data['title']);

        LessonSection::create($data);

        session()->flash('success', 'تم إنشاء القسم بنجاح');
        return redirect()->route('lessonSections.create')->with('message', 'تمت إضافة القسم بنجاح');
    }
    

    /**
     * Store a newly created resource in storage.
     */
    public function store1(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $lessonSection = LessonSection::with('lesson')->findOrFail($id);

        $bookId  = optional($lessonSection->lesson)->book_id; // قد يكون null احتياطاً
        $lessons = $bookId
            ? \App\Models\Lesson::where('book_id', $bookId)->get()
            : \App\Models\Lesson::whereRaw('1=0')->get(); // لا تُظهر شيء إن لم يوجد book

        return view('admin.lessonSections.edit', [
            'lessons'       => $lessons,
            'lessonSection' => $lessonSection,
        ]);
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $lessonSection = LessonSection::findOrFail($id);

        $data = $request->validate([
            'lesson_id' => 'required|exists:lessons,id',
            'title'     => 'required|string|max:255',
            'content'   => 'required|string',
            'active'    => 'nullable|in:1',
        ], [
            'lesson_id.required' => 'يجب اختيار الدرس المرتبط بالقسم',
            'lesson_id.exists'   => 'الدرس المحدد غير موجود',
            'title.required'     => 'اسم القسم مطلوب',
            'content.required'   => 'محتوى قسم الدرس مطلوب',
        ]);

        // إعادة توليد slug إذا تغير العنوان (اختياري)
        if ($lessonSection->title !== $data['title']) {
            $data['slug'] = \Illuminate\Support\Str::slug($data['title']);
        }

        // عالج الـ active كـ checkbox
        $data['active'] = $request->has('active') ? 1 : 0;

        $lessonSection->update($data);

        return redirect('/admin/lesson-sections/')
            ->with('message', 'Lesson Section Edited Successfully');
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $lessonSection = LessonSection::find($id);
        $lessonSection->delete();
        return redirect('/admin/lesson-sections')->with('message', 'Lesson Section Deleted Successfully');
    }
}
