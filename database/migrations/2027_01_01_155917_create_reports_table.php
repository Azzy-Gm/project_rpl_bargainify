<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id('rep_id');
            $table->foreignId('trans_id')->constrained('transactions', 'trans_id')->cascadeOnDelete();
            $table->foreignId('pel_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignId('adm_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->string('kategori', 100);
            $table->text('kronologi');
            $table->string('bfoto_laporan', 255)->nullable();
            $table->enum('sts_laporan', ['open', 'in_review', 'resolved', 'rejected'])->default('open');
            $table->text('kep_admin')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
