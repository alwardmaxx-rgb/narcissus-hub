<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Guests' special dates (wedding anniversary...) for a reminder and a gift discount every year.
        Schema::create('occasions', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('wedding'); // wedding | birthday
            $table->string('guest_name');
            $table->string('phone');
            $table->date('date'); // the original date; month and day repeat every year
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('reminded_before_year')->nullable();
            $table->unsignedSmallInteger('reminded_day_year')->nullable();
            $table->timestamps();
            $table->unique(['phone', 'type']);
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('occasion_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone')->nullable(); // only this guest's number can use it
            $table->unsignedTinyInteger('percent');
            $table->date('expires_on');
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete(); // set when used
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('discount')->default(0)->after('total');
            $table->foreignId('coupon_id')->nullable()->after('discount')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn('discount');
        });
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('occasions');
    }
};
