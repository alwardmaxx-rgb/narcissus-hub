<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Website settings edited from /admin/website (announcement bar, online booking on/off, contact numbers).
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('source')->default('website')->after('code'); // website | phone | walkin
            $table->foreignId('created_by')->nullable()->after('source')->constrained('users');
        });

        // Cash taken at reception has no wallet.
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('wallet_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn('source');
        });
        Schema::dropIfExists('settings');
    }
};
