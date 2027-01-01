<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id('spt_id');
            $table->foreignId('trans_id')->unique()->constrained('transactions', 'trans_id')->cascadeOnDelete();
            $table->string('ekspedisi', 100);
            $table->text('alm_tujuan');
            $table->dateTime('jadwal_kirim');
            $table->enum('sts_kirim', ['pending_approval', 'scheduled', 'in_transit', 'delivered', 'rejected'])->default('pending_approval');
            $table->string('bfoto_buy', 255)->nullable();
            $table->timestamp('batas_waktu')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
