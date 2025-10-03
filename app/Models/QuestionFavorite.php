<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionFavorite extends Model
{
    protected $fillable = ['user_id', 'quiz_id'];

}
