<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Follow extends Model
{
    protected $fillable = [
        'follower_id',
        'followed_id',
    ];

    /**
     * المستخدم الذي يقوم بالمتابعة
     */
    public function follower()
    {
        return $this->belongsTo(User::class, 'follower_id');
    }

    /**
     * المستخدم الذي يتم متابعته
     */
    public function followed()
    {
        return $this->belongsTo(User::class, 'followed_id');
    }
}
