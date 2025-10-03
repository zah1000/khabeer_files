<?php

// app/Models/Comment.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    protected $fillable = ['quiz_id','user_id','parent_id','body'];

    public function user(){ return $this->belongsTo(\App\Models\User::class); }
    public function quiz(){ return $this->belongsTo(\App\Models\Quiz::class); }
    public function parent(){ return $this->belongsTo(self::class, 'parent_id'); }
    public function children(){ return $this->hasMany(self::class, 'parent_id')->latest(); }
}
