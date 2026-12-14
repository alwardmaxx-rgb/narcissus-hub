<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One profile per phone number: loyalty points, marketing consent, win-back.
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->string('phone')->unique();
            $table->string('name');
            $table->integer('points')->default(0);
            $table->unsignedInteger('stays')->default(0);
            $table->date('last_stay_on')->nullable();
            $table->timestamp('winback_sent_at')->nullable();
            $table->boolean('marketing_opt_out')->default(false);
            $table->timestamps();
        });

        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('points'); // + earned, - redeemed
            $table->string('reason');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Extra charges on the room bill: room service, late checkout, extension...
        Schema::create('booking_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->unsignedBigInteger('amount');
            $table->foreignId('service_request_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('service_items', function (Blueprint $table) {
            $table->id();
            $table->string('category'); // food | housekeeping | maintenance
            $table->string('name');
            $table->unsignedBigInteger('price')->default(0);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // food | housekeeping | maintenance | extend | late_checkout
            $table->json('items')->nullable(); // [{name, qty, price}]
            $table->unsignedBigInteger('total')->default(0);
            $table->text('notes')->nullable();
            $table->string('status')->default('new'); // new | in_progress | delivered | rejected
            $table->string('staff_note')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->boolean('sent_to_google')->default(false);
            $table->timestamp('seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->unsignedInteger('recipients')->default(0);
            $table->unsignedInteger('sent')->default(0);
            $table->unsignedBigInteger('last_guest_id')->default(0);
            $table->string('status')->default('sending'); // sending | done | stopped
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('checked_in_at')->nullable()->after('confirmed_at');
            $table->timestamp('precheckin_at')->nullable();
            $table->string('id_type')->nullable();
            $table->string('id_number')->nullable();
            $table->string('id_file')->nullable(); // private storage, deleted after the stay
            $table->string('arrival_time')->nullable();
            $table->timestamp('thankyou_sent_at')->nullable();
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->string('token', 32)->nullable()->unique(); // the room's QR code
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->string('kind')->default('percent')->after('code'); // percent | free_night
            $table->string('reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('coupons', fn (Blueprint $t) => $t->dropColumn(['kind', 'reason']));
        Schema::table('rooms', fn (Blueprint $t) => $t->dropColumn('token'));
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn(['checked_in_at', 'precheckin_at', 'id_type', 'id_number', 'id_file', 'arrival_time', 'thankyou_sent_at']));
        foreach (['campaigns', 'reviews', 'service_requests', 'service_items', 'booking_charges', 'loyalty_transactions', 'guests'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
