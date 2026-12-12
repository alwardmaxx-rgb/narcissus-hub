<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->unsignedBigInteger('price')->nullable(); // YER; null = not orderable until priced
            $table->unsignedInteger('kcal')->nullable();
            $table->string('image')->nullable(); // file name under public/images/menu
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('available')->default(true);
            $table->timestamps();
        });

        Schema::create('menu_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('guest_name');
            $table->string('guest_phone')->nullable();
            $table->string('location_type'); // room | table | pickup
            $table->string('location')->nullable(); // room or table number
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('total');
            // new | preparing | on_the_way | delivered | cancelled
            $table->string('status')->default('new');
            $table->foreignId('handled_by')->nullable()->constrained('users');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('menu_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name'); // copied so the order stays readable if the item changes
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('line_total');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_order_items');
        Schema::dropIfExists('menu_orders');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menu_categories');
    }
};
