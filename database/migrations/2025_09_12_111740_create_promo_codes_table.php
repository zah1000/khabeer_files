<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();              // الكود نفسه
            $table->enum('discount_type', ['percent','fixed']); // نسبة أو قيمة ثابتة
            $table->decimal('discount_value', 8, 2);       // قيمة الخصم (٪ أو ريال)
            $table->unsignedBigInteger('course_id')->nullable(); // لو مخصص لكورس معين
            $table->dateTime('expires_at')->nullable();    // تاريخ انتهاء
            $table->timestamps();
        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promo_codes');
    }
};
