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
        Schema::create('pendaftaran_seminar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswas')->onDelete('cascade');
            $table->foreignId('periode_seminar_id')->nullable()->constrained('periode_seminar')->onDelete('set null');
            $table->foreignId('dosen_pembimbing_id')->nullable()->constrained('dosens')->onDelete('set null');
            $table->string('judul_laporan');
            $table->string('file_laporan')->nullable(); // path ke file PDF
            $table->string('file_transkrip')->nullable();
            $table->string('file_khs')->nullable();
            $table->enum('status', ['menunggu_acc', 'disetujui', 'ditolak', 'siap_dijadwal'])->default('menunggu_acc');
            $table->text('catatan_dosen')->nullable();
            $table->text('catatan_revisi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_seminar');
    }
};
