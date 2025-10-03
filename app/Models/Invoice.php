<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Http\Controllers\PaymentController;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['user_id', 'course_id', 'course_name', 'price', 'payment_id'];
    public function order()
    {
        return $this->hasOne(Subscription::class);
    }
    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
}
