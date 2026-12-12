<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // admin | manager | accountant | reception
            $table->string('role')->default('reception')->after('email');
            $table->string('phone')->nullable()->after('role');
        });

        // Anything bookable from the website: room types, chalets, hall, pool, packages, restaurant.
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('kind'); // room | chalet | hall | pool | package | restaurant
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('units')->default(1); // how many can be booked at the same time
            $table->unsignedBigInteger('price'); // YER per pricing unit
            $table->string('price_unit')->default('night'); // night | day | person
            $table->unsignedTinyInteger('deposit_percent')->default(100); // 100 = full payment required
            $table->unsignedInteger('max_guests')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // jaib, floosak, kuraimi, jawali, onecash ...
            $table->string('name');
            $table->string('merchant_number'); // where guests send money
            $table->string('merchant_name')->nullable();
            $table->string('adapter')->default('manual'); // manual until the wallet's merchant API is wired
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('facility_id')->constrained();
            $table->string('guest_name');
            $table->string('guest_phone');
            $table->date('start_date');
            $table->date('end_date'); // exclusive for nightly stays, same as start for day bookings
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('guests')->default(1);
            $table->unsignedBigInteger('total');
            $table->unsignedBigInteger('amount_due_now'); // full or deposit
            $table->unsignedBigInteger('amount_paid')->default(0);
            // pending_payment | under_review | confirmed | cancelled | expired
            $table->string('status')->default('pending_payment');
            $table->timestamp('hold_expires_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('ezee_reservation_no')->nullable();
            $table->timestamp('arrival_reminder_sent_at')->nullable();
            $table->timestamp('checkout_reminder_sent_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['facility_id', 'status', 'start_date', 'end_date']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained();
            $table->foreignId('wallet_id')->constrained();
            $table->string('transaction_ref');
            $table->string('payer_phone')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('status')->default('submitted'); // submitted | verified | rejected
            $table->string('method')->default('manual'); // manual | api
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reject_reason')->nullable();
            $table->json('gateway_response')->nullable();
            $table->timestamps();
            $table->unique(['wallet_id', 'transaction_ref']); // the same transfer can never pay twice
        });

        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained();
            $table->string('to');
            $table->string('event');
            $table->text('body');
            $table->string('status')->default('queued'); // queued | sent | failed
            $table->text('provider_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_messages');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('facilities');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'phone']));
    }
};
