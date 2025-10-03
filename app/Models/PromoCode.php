<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'discount_type',
        'discount_value',
        'course_id',
        'expires_at',
    ];

    public function course()
    {
        return $this->belongsTo(\App\Models\Course::class);
    }

}
