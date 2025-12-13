<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\PendaftaranSeminar;
use App\Models\JadwalSeminar;
use App\Models\PeriodeSeminar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MahasiswaController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $mahasiswa = $user->mahasiswa;

        if (!$mahasiswa) {
            return response()->json(['message' => 'Mahasiswa profile not found'], 404);
        }

        $pendaftaran = PendaftaranSeminar::where('mahasiswa_id', $mahasiswa->id)
            ->with(['periodeSeminar', 'dosenPembimbing', 'jadwalSeminar.dosenPenguji'])
            ->latest()
            ->first();

        $status = 'Belum Mendaftar';
        $timeline = [];

        if ($pendaftaran) {
            switch ($pendaftaran->status) {
                case 'menunggu_acc':
                    $status = 'Menunggu ACC Dosen Pembimbing';
                    break;
                case 'disetujui':
                    $status = 'Disetujui, Menunggu Penjadwalan';
                    break;
                case 'siap_dijadwal':
                    $status = 'Siap Dijadwal';
                    break;
                case 'ditolak':
                    $status = 'Ditolak - Perlu Revisi';
                    break;
            }

            if ($pendaftaran->jadwalSeminar && $pendaftaran->jadwalSeminar->status === 'published') {
                $status = 'Seminar Terjadwal pada ' . $pendaftaran->jadwalSeminar->tanggal->format('d M Y');
            }

            if ($pendaftaran->jadwalSeminar && $pendaftaran->jadwalSeminar->nilai_akhir) {
                $status = 'Seminar Selesai - Nilai: ' . $pendaftaran->jadwalSeminar->nilai_akhir;
            }
        }

        return response()->json([
            'status' => $status,
            'pendaftaran' => $pendaftaran,
        ]);
    }

    public function getPendaftaran(Request $request)
    {
        $user = $request->user();
        $mahasiswa = $user->mahasiswa;

        $pendaftaran = PendaftaranSeminar::where('mahasiswa_id', $mahasiswa->id)
            ->with(['periodeSeminar', 'dosenPembimbing', 'jadwalSeminar.dosenPenguji'])
            ->latest()
            ->first();

        return response()->json($pendaftaran);
    }

    public function storePendaftaran(Request $request)
    {
        $user = $request->user();
        $mahasiswa = $user->mahasiswa;

        // Check if there's an active periode
        $periodeAktif = PeriodeSeminar::where('status', 'aktif')
            ->where('tanggal_buka', '<=', now())
            ->where('tanggal_tutup', '>=', now())
            ->first();

        if (!$periodeAktif) {
            return response()->json(['message' => 'Tidak ada periode pendaftaran yang aktif'], 400);
        }

        // Check if already registered
        $existingPendaftaran = PendaftaranSeminar::where('mahasiswa_id', $mahasiswa->id)
            ->where('periode_seminar_id', $periodeAktif->id)
            ->first();

        if ($existingPendaftaran) {
            return response()->json(['message' => 'Anda sudah terdaftar pada periode ini'], 400);
        }

        $request->validate([
            'judul_laporan' => 'required|string|max:255',
            'dosen_pembimbing_id' => 'required|exists:dosens,id',
        ]);

        $pendaftaran = PendaftaranSeminar::create([
            'mahasiswa_id' => $mahasiswa->id,
            'periode_seminar_id' => $periodeAktif->id,
            'dosen_pembimbing_id' => $request->dosen_pembimbing_id,
            'judul_laporan' => $request->judul_laporan,
            'status' => 'menunggu_acc',
        ]);

        return response()->json([
            'message' => 'Pendaftaran berhasil dibuat',
            'pendaftaran' => $pendaftaran->load(['periodeSeminar', 'dosenPembimbing']),
        ], 201);
    }

    public function updatePendaftaran(Request $request, $id)
    {
        $user = $request->user();
        $mahasiswa = $user->mahasiswa;

        $pendaftaran = PendaftaranSeminar::where('id', $id)
            ->where('mahasiswa_id', $mahasiswa->id)
            ->first();

        if (!$pendaftaran) {
            return response()->json(['message' => 'Pendaftaran not found'], 404);
        }

        if ($pendaftaran->status !== 'menunggu_acc' && $pendaftaran->status !== 'ditolak') {
            return response()->json(['message' => 'Pendaftaran tidak dapat diubah'], 400);
        }

        $request->validate([
            'judul_laporan' => 'sometimes|required|string|max:255',
            'dosen_pembimbing_id' => 'sometimes|required|exists:dosens,id',
        ]);

        $pendaftaran->update($request->only(['judul_laporan', 'dosen_pembimbing_id']));

        // Reset status if it was rejected
        if ($pendaftaran->status === 'ditolak') {
            $pendaftaran->update(['status' => 'menunggu_acc', 'catatan_revisi' => null]);
        }

        return response()->json([
            'message' => 'Pendaftaran berhasil diupdate',
            'pendaftaran' => $pendaftaran->load(['periodeSeminar', 'dosenPembimbing']),
        ]);
    }

    public function uploadLaporan(Request $request, $id)
    {
        return $this->uploadFile($request, $id, 'file_laporan', 'laporan');
    }

    public function uploadTranskrip(Request $request, $id)
    {
        return $this->uploadFile($request, $id, 'file_transkrip', 'transkrip');
    }

    public function uploadKhs(Request $request, $id)
    {
        return $this->uploadFile($request, $id, 'file_khs', 'khs');
    }

    private function uploadFile(Request $request, $id, $field, $type)
    {
        $user = $request->user();
        $mahasiswa = $user->mahasiswa;

        $pendaftaran = PendaftaranSeminar::where('id', $id)
            ->where('mahasiswa_id', $mahasiswa->id)
            ->first();

        if (!$pendaftaran) {
            return response()->json(['message' => 'Pendaftaran not found'], 404);
        }

        $request->validate([
            'file' => 'required|file|mimes:pdf|max:10240', // 10MB max
        ]);

        // Delete old file if exists
        if ($pendaftaran->$field) {
            Storage::disk('public')->delete($pendaftaran->$field);
        }

        $path = $request->file('file')->store('pendaftaran/' . $pendaftaran->id, 'public');

        $pendaftaran->update([$field => $path]);

        // If all files are uploaded and status is disetujui, update to siap_dijadwal
        if ($pendaftaran->status === 'disetujui' && 
            $pendaftaran->file_laporan && 
            $pendaftaran->file_transkrip && 
            $pendaftaran->file_khs) {
            $pendaftaran->update(['status' => 'siap_dijadwal']);
        }

        return response()->json([
            'message' => "File {$type} berhasil diupload",
            'pendaftaran' => $pendaftaran->load(['periodeSeminar', 'dosenPembimbing']),
        ]);
    }

    public function getJadwalSeminar(Request $request)
    {
        $user = $request->user();
        $mahasiswa = $user->mahasiswa;

        $pendaftaran = PendaftaranSeminar::where('mahasiswa_id', $mahasiswa->id)
            ->latest()
            ->first();

        if (!$pendaftaran) {
            return response()->json(['message' => 'Anda belum memiliki pendaftaran'], 404);
        }

        $jadwal = $pendaftaran->jadwalSeminar;

        if (!$jadwal || $jadwal->status !== 'published') {
            return response()->json(['message' => 'Jadwal belum dipublish'], 404);
        }

        return response()->json($jadwal->load([
            'dosenPenguji',
            'pendaftaranSeminar.dosenPembimbing',
            'pendaftaranSeminar.mahasiswa'
        ]));
    }

    public function getNilai(Request $request)
    {
        $user = $request->user();
        $mahasiswa = $user->mahasiswa;

        $pendaftaran = PendaftaranSeminar::where('mahasiswa_id', $mahasiswa->id)
            ->latest()
            ->first();

        if (!$pendaftaran) {
            return response()->json(['message' => 'Anda belum memiliki pendaftaran'], 404);
        }

        $jadwal = $pendaftaran->jadwalSeminar;

        if (!$jadwal || !$jadwal->nilai_akhir) {
            return response()->json(['message' => 'Nilai belum tersedia'], 404);
        }

        return response()->json([
            'nilai_pembimbing' => $jadwal->nilai_pembimbing,
            'nilai_penguji' => $jadwal->nilai_penguji,
            'nilai_akhir' => $jadwal->nilai_akhir,
            'catatan_pembimbing' => $jadwal->catatan_pembimbing,
            'catatan_penguji' => $jadwal->catatan_penguji,
            'jadwal' => $jadwal->load(['dosenPenguji', 'pendaftaranSeminar.dosenPembimbing']),
        ]);
    }

    public function getDosens(Request $request)
    {
        $dosens = \App\Models\Dosen::select('id', 'nama', 'nidn', 'prodi')
            ->orderBy('nama')
            ->get();

        return response()->json($dosens);
    }
}

