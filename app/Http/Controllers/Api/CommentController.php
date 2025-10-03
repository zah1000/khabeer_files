<?php

// app/Http/Controllers/Api/CommentController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Quiz;
use App\Models\User;
use App\Notifications\MentionedInComment;
use App\Notifications\RepliedToYourComment;


class CommentController extends Controller
{
    public function index(Quiz $quiz, Request $request)
{
    $per = min((int) $request->get('per_page', 10), 20);

    $p = Comment::with(['user:id,name,username', 'children.user:id,name,username'])
        ->where('quiz_id', $quiz->id)
        ->whereNull('parent_id')
        ->latest()
        ->simplePaginate($per);

    return response()->json([
        'data'          => $p->items(),
        'next_page_url' => $p->nextPageUrl(), // null إذا انتهت
    ]);
}

    // إضافة تعليق أو رد
    public function store(Request $request)
    {
        $data = $request->validate([
            'quiz_id'   => 'required|integer|exists:quizzes,id',
            'body'      => 'required|string|min:1',
            'parent_id' => 'nullable|integer|exists:comments,id',
        ]);
    
        $data['user_id'] = Auth::id();
    
        // أنشئ التعليق فقط
        $comment = Comment::create($data)->load('user:id,name,username','children.user:id,name,username');
    
        // ادفع الأعمال الثقيلة للصف (Queue)
        // 1) إشعار صاحب التعليق الأصلي عند الرد
        if (!empty($data['parent_id'])) {
            \App\Jobs\NotifyParentAboutReply::dispatch($comment->id, $data['parent_id'])->afterCommit();
        }
    
        // 2) إشعار المتابعين
        \App\Jobs\NotifyFollowersAboutComment::dispatch($comment->id)->afterCommit();
    
        // 3) إشعارات المنشن
        \App\Jobs\NotifyMentionsInComment::dispatch($comment->id)->afterCommit();
    
        return response()->json($comment, 201);
    }
    

  /**
 * فحص النص للبحث عن @username وإرسال إشعار
 * صيغة المنشن المسموحة: أحرف/أرقام + _ . - (بدون مسافات)
 */
private function notifyMentions(Comment $comment): void
{
    // التقط جميع @username
    preg_match_all('/@([\p{L}\p{M}\p{N}_\.\-]{1,50})/u', (string) $comment->body, $m);
    $usernames = array_unique($m[1] ?? []);

    if (empty($usernames)) return;

    // جلب المذكورين بالـ username
    $targets = \App\Models\User::whereIn('username', $usernames)->get();

    foreach ($targets as $u) {
        // لا ترسل لصاحب التعليق نفسه
        if ($u->id !== $comment->user_id) {
            $u->notify(new \App\Notifications\MentionedInComment($comment, $comment->user));
        }
    }
}



    public function update(Request $request, Comment $comment)
    {
        $this->authorizeAction($comment);
        $data = $request->validate(['body' => 'required|string|min:1']);
        $comment->update($data);
        return response()->json($comment->fresh()->load('user:id,name'));
    }

    public function destroy(Comment $comment)
    {
        $this->authorizeAction($comment);
        $comment->delete();
        return response()->json(['ok' => true]);
    }

    private function authorizeAction(Comment $comment)
    {
        if (Auth::id() !== $comment->user_id && !Auth::user()?->is_admin) {
            abort(403);
        }
    }
}
