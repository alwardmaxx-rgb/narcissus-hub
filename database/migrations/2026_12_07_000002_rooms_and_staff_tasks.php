<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The physical units of a facility: room 714, chalet C2 ...
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained();
            $table->string('number');
            $table->string('floor')->nullable();
            $table->string('status')->default('ready'); // ready | dirty | cleaning | maintenance
            $table->string('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['facility_id', 'number']);
        });

        // Which room(s) a booking holds, so reception never gives them to someone else.
        Schema::create('booking_room', function (Blueprint $table) {
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->primary(['booking_id', 'room_id']);
        });

        Schema::create('staff_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // prepare | clean | other
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('facility_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->date('due_date');
            $table->string('status')->default('open'); // open | in_progress | done | cancelled
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'due_date']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('checked_out_at')->nullable()->after('confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn('checked_out_at'));
        Schema::dropIfExists('staff_tasks');
        Schema::dropIfExists('booking_room');
        Schema::dropIfExists('rooms');
    }
};
