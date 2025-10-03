<?php

// app/Http/Controllers/Api/FollowController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Follow;
use App\Notifications\FollowedYou;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FollowController extends Controller {
    public function toggle(User $user)
    {
        $me = Auth::user();
        abort_if(!$me, 401);
        abort_if($me->id === $user->id, 400, 'لا يمكنك متابعة نفسك');

        $exists = DB::table('follows')
            ->where('follower_id', $me->id)
            ->where('followed_id', $user->id)
            ->first();

        if ($exists) {
            DB::table('follows')
                ->where('follower_id', $me->id)
                ->where('followed_id', $user->id)
                ->delete();

            return response()->json(['following' => false]);
        } else {
            // يمكنك استخدام نموذج Follow::create إن أردت
            DB::table('follows')->insert([
                'follower_id' => $me->id,
                'followed_id' => $user->id,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
            // إشعار اختياري
            // $user->notify(new FollowedYou($me));
            return response()->json(['following' => true]);
        }
    }

    public function counts(User $user)
    {
        return response()->json([
            'followers'  => $user->followers()->count(),
            'followings' => $user->followings()->count(),
        ]);
    }

    public function status(User $user)
    {
        $me = Auth::user();
        if (!$me) {
            return response()->json(['following' => false]);
        }

        // افحص مباشرة على جدول follows (يستبعد أي لبس في العلاقات)
        $following = DB::table('follows')
            ->where('follower_id', $me->id)
            ->where('followed_id', $user->id)
            ->exists();

        return response()->json(['following' => $following]);
    } 

    public function followings(User $user, Request $request)
    {
        $per = min((int) $request->get('per_page', 20), 50);

        // يفترض وجود علاقة followings() على User
        $p = $user->followings()->select('users.id','users.name')->paginate($per);

        $meId = Auth::id();
        $myFollowSet = collect();
        if ($meId) {
            $myFollowSet = DB::table('follows')
                ->where('follower_id', $meId)
                ->whereIn('followed_id', $p->pluck('id'))
                ->pluck('followed_id')
                ->flip();
        }

        $data = $p->getCollection()->map(function($u) use ($myFollowSet) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'followed_by_me' => $myFollowSet->has($u->id),
            ];
        });

        return response()->json([
            'data' => $data,
            'next_page_url' => $p->nextPageUrl(),
        ]);
    }

}
