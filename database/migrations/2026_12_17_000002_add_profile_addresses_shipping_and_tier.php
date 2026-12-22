<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 60)->default('Rumah');
            $table->string('recipient_name', 120);
            $table->string('phone', 30);
            $table->string('region_code', 40)->default('jatim_dekat');
            $table->string('city_name', 120)->default('Surabaya / Sidoarjo / Malang');
            $table->string('postal_code', 15)->nullable();
            $table->text('full_address');
            $table->boolean('is_default')->default(false)->index();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('customer_tier', 20)->default('reguler')->index();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_courier', 80)->nullable();
            $table->string('shipping_service', 80)->nullable();
            $table->unsignedInteger('shipping_weight_grams')->default(0);
            $table->string('tracking_number', 120)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['tracking_number']);
            $table->dropColumn(['shipping_courier', 'shipping_service', 'shipping_weight_grams', 'tracking_number']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['customer_tier']);
            $table->dropColumn('customer_tier');
        });
        Schema::dropIfExists('user_addresses');
    }
};
