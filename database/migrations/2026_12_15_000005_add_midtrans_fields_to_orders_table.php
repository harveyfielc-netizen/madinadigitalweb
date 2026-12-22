<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status', 30)->default('unpaid')->index();
            $table->string('payment_transaction_id')->nullable()->index();
            $table->string('payment_type')->nullable();
            $table->string('snap_token', 100)->nullable();
            $table->text('snap_redirect_url')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('payment_payload')->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['payment_status']); $table->dropIndex(['payment_transaction_id']);
            $table->dropColumn(['payment_status','payment_transaction_id','payment_type','snap_token','snap_redirect_url','paid_at','payment_payload']);
        });
    }
};
