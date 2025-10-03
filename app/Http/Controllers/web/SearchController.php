<?php

namespace App\Http\Controllers\web;

use App\Models\Book;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Subscription;
use App\Models\LessonSection;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class SearchController extends Controller
{
    
    
   public function searchLessons(Request $request)
{
    if (Auth::check()) {
        $book = Book::where('id', $request->search_id)->firstOrFail();
        $course = $book->course;
        $isSubscribed = Subscription::where('user_id', auth()->user()->id)
                                    ->where('course_id', $course->id)
                                    ->exists();

        if ($isSubscribed) {
            $keyword = $request->input('keyword', ''); // ✅ Ensure keyword is set

            // Search lessons by name or details
            $lessonsByNameOrDetails = Lesson::where('book_id', $book->id)
                ->where(function ($query) use ($keyword) {
                    $query->where('name', 'like', '%' . $keyword . '%')
                          ->orWhere('details', 'like', '%' . $keyword . '%');
                })
                ->get();

            // Search lesson sections by content
            $lessonSections = LessonSection::whereRaw("MATCH(content) AGAINST(? IN BOOLEAN MODE)", [$keyword])->get();

            // Get related lesson IDs
            $lessonIdsFromSections = $lessonSections->pluck('lesson_id')->unique();

            // Retrieve lessons that have matching sections
            $lessonsFromSections = Lesson::whereIn('id', $lessonIdsFromSections)->get();

            // Merge both result sets and remove duplicates
            $lessons = $lessonsByNameOrDetails->merge($lessonsFromSections)->unique('id');

            return view('web.courses.search', [
                'lessons' => $lessons, 
                'book' => $book, 
                'keyword' => $keyword // ✅ Pass keyword to view
            ]);
        } else {
            return view('web.courses.single', ['subscriber' => 'false', 'course' => $course]);
        }
    } else {
        return redirect('/login');
    }
}


           public function lessonIndex(Request $request)
{
    if (Auth::check()) {
        $lessons = Lesson::select('id', 'name', 'slug')->orderBy('name', 'asc')->get();

        // Optionally fetch the first available book (Modify this as per your logic)
        $book = Book::first(); // You may need to change this to match your needs.

        return view('web.courses.lesson_index', compact('lessons', 'book'));
    } else {
        return redirect('/login');
    }
}



}
