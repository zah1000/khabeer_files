<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class Subscription extends Model
{
    use HasFactory;
    protected $fillable = ['user_id', 'course_id', 'invoiceNo', 'end_date'];
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function course()
    {
        return $this->belongsTo(Course::class);
    }
    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

      // اشتراك فعّال (يأخذ بالاعتبار المنطقة الزمنية)
      public function scopeActive(Builder $q): Builder
      {
          // لو عندك اشتراك مدى الحياة خلّي end_date = null يعتبر فعّال
          $now = Carbon::now(config('app.timezone', 'Asia/Riyadh'))->startOfDay();
          return $q->where(function ($qq) use ($now) {
              $qq->whereNull('end_date')
                 ->orWhereDate('end_date', '>=', $now);
          });
      }
}
