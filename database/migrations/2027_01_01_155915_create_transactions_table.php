<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id('trans_id');
            $table->foreignId('bid_id')->unique()->constrained('bids', 'bid_id')->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->string('no_va', 50)->nullable();
            $table->decimal('total_byr', 12, 2);
            $table->timestamp('batas_byr');
            $table->enum('sts_trans', ['unpaid', 'paid', 'completed', 'cancelled', 'refunded'])->default('unpaid');
            $table->timestamp('wkt_trans')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
