<?php


// app/Http/Controllers/Web/UserProfileController.php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Comment;

class UserProfileController extends Controller {
    public function show(User $user) {
        $followers = $user->followers()->count();
        $followings = $user->followings()->count();
        $replies = Comment::where('user_id',$user->id)->whereNotNull('parent_id')->count();
        $commentsCount = Comment::where('user_id',$user->id)->count();

        // جميع التعليقات مع السؤال أو الدرس المرتبط
        $allComments = \App\Models\Comment::with([
          'quiz:id,lesson_id,question',                 // السؤال نفسه (جدول quizzes)
          'quiz.lesson:id,book_id',                     // الدرس
          'quiz.lesson.book:id,course_id',              // الوحدة/الكتاب
          'quiz.lesson.book.course:id,slug',            // الكورس (عشان نجيب الـ slug)
            ])->where('user_id', $user->id)
              ->latest()
              ->paginate(15);
      

        return view('web.profile', compact(
            'user','followers','followings','replies','commentsCount','allComments'
        ));
    }
}
