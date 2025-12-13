<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jadwal_seminar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_seminar_id')->constrained('pendaftaran_seminar')->onDelete('cascade');
            $table->foreignId('dosen_penguji_id')->nullable()->constrained('dosens')->onDelete('set null');
            $table->date('tanggal');
            $table->time('jam');
            $table->string('ruangan');
            $table->enum('status', ['draft', 'published', 'selesai'])->default('draft');
            $table->decimal('nilai_pembimbing', 5, 2)->nullable();
            $table->decimal('nilai_penguji', 5, 2)->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->text('catatan_pembimbing')->nullable();
            $table->text('catatan_penguji')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_seminar');
    }
};
