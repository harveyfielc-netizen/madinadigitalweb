<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Harga grosir bertingkat: [{"min":1,"max":10,"price":15000,"days":1}, ...]
            $table->json('price_tiers')->nullable();
            $table->unsignedSmallInteger('lead_time_days')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price_tiers', 'lead_time_days']);
        });
    }
};
