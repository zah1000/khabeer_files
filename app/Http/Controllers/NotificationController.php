<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Bus\Batch;
use App\Jobs\MarkNotificationsReadChunk;
use App\Jobs\DeleteNotificationsChunk;
use Illuminate\Foundation\Bus\Dispatchable;

class NotificationController extends Controller
{
    
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $notifications = $user->notifications()->latest()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead($id)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // نقرأ الإشعار مرة واحدة لتحديد الهدف (التحويل)،
        // بينما تحديث read_at يروح للكيو.
        $notification = $user->notifications()->whereKey($id)->firstOrFail();

        // ادفع تحديث read_at للكيو (دفعة واحدة)
        MarkNotificationsReadChunk::dispatch(
            $user->getMorphClass(),   // notifiable_type
            $user->getKey(),          // notifiable_id
            [$id]                     // ids
        )->afterResponse()->onQueue('high');

        // حساب مسار التحويل كما كان
        $quizId = data_get($notification->data, 'quiz_id');
        if ($quizId) {
            $quiz = Quiz::with('lesson.book.course')->find($quizId);
            if ($quiz && $quiz->lesson && $quiz->lesson->book && $quiz->lesson->book->course) {
                $slug = $quiz->lesson->book->course->slug;
                return redirect()->route('course.quiz', ['slug' => $slug, 'question_id' => $quizId]);
            }
        }

        return back();
    }

    public function markAllRead()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // خذ كل الـ unread ids
        $ids = $user->unreadNotifications()->pluck('id');

        if ($ids->isEmpty()) {
            return request()->wantsJson()
                ? response()->json(['ok' => true, 'affected' => 0, 'queued' => false])
                : back()->with('status', 'لا يوجد إشعارات غير مقروءة.');
        }

        // قسّمها دفعات 1000
        $jobs = $ids->chunk(1000)->map(function ($chunk) use ($user) {
            return new MarkNotificationsReadChunk(
                $user->getMorphClass(),
                $user->getKey(),
                $chunk->all()
            );
        })->all();

        Bus::batch($jobs)
            ->name("mark-all-read:user:{$user->id}")
            ->onQueue('low')
            ->dispatch();

        return request()->wantsJson()
            ? response()->json(['ok' => true, 'affected' => $ids->count(), 'queued' => true])
            : back()->with('status', 'تمت جدولة وضع علامة مقروء للجميع.');
    }

    public function deleteAll(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $ids = $user->notifications()->pluck('id');
        if ($ids->isEmpty()) {
            return $request->wantsJson()
                ? response()->json(['ok' => true, 'deleted' => 0, 'queued' => false], 200)
                : back()->with('status', 'لا توجد إشعارات لحذفها.');
        }

        $jobs = $ids->chunk(1000)->map(function ($chunk) use ($user) {
            return new DeleteNotificationsChunk(
                $user->getMorphClass(),
                $user->getKey(),
                $chunk->all()
            );
        })->all();

        Bus::batch($jobs)
            ->name("delete-all-notifications:user:{$user->id}")
            ->onQueue('low')
            ->dispatch();

        return $request->wantsJson()
            ? response()->json(['ok' => true, 'deleted' => $ids->count(), 'queued' => true], 200)
            : back()->with('status', 'تمت جدولة حذف جميع الإشعارات.');
    }

    public function destroy($id)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // حذف مفرد بالكيو (ممكن فوري أيضًا، لكن نمشي على نفس النمط)
        DeleteNotificationsChunk::dispatch(
            $user->getMorphClass(),
            $user->getKey(),
            [$id]
        )->afterResponse()->onQueue('default');

        return request()->wantsJson()
            ? response()->json(['ok' => true, 'id' => $id, 'queued' => true])
            : back()->with('status', 'تمت جدولة حذف الإشعار.');
    }

}
