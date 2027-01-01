<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product', function (Blueprint $table) {
            $table->id('prod_id');
            $table->foreignId('seller_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->string('nama', 150);
            $table->text('deskripsi');
            $table->decimal('harga', 12, 2);
            $table->string('kondisi', 50);
            $table->string('kategori', 100);
            $table->boolean('opsi_nego')->default(true);
            $table->enum('sts_prod', ['draft', 'active', 'rejected', 'sold'])->default('draft');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product');
    }
};
