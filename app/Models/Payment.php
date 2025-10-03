<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Dyrynda\Database\Support\CascadeSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Payment extends Model
{
    use HasFactory, SoftDeletes, CascadeSoftDeletes;
    protected $fillable = ['transaction_id', 'status', 'amount', 'currency', 'description', 'order_refrence', 'payment_method', 'payment_email', 'first_name',  'last_name', 'country_code',  'mobile_number'];
}
