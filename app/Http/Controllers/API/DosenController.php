<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\PendaftaranSeminar;
use App\Models\JadwalSeminar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DosenController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $dosen = $user->dosen;

        if (!$dosen) {
            return response()->json(['message' => 'Dosen profile not found'], 404);
        }

        // Get upcoming seminars (as pembimbing or penguji)
        $upcomingSeminars = JadwalSeminar::where('status', 'published')
            ->where(function ($query) use ($dosen) {
                $query->whereHas('pendaftaranSeminar', function ($q) use ($dosen) {
                    $q->where('dosen_pembimbing_id', $dosen->id);
                })->orWhere('dosen_penguji_id', $dosen->id);
            })
            ->where('tanggal', '>=', now())
            ->with(['pendaftaranSeminar.mahasiswa', 'dosenPenguji'])
            ->orderBy('tanggal')
            ->orderBy('jam')
            ->get();

        // Get pending approvals
        $pendingApprovals = PendaftaranSeminar::where('dosen_pembimbing_id', $dosen->id)
            ->where('status', 'menunggu_acc')
            ->with('mahasiswa')
            ->get();

        return response()->json([
            'upcoming_seminars' => $upcomingSeminars,
            'pending_approvals_count' => $pendingApprovals->count(),
            'pending_approvals' => $pendingApprovals,
        ]);
    }

    public function getPendaftaranMenungguAcc(Request $request)
    {
        $user = $request->user();
        $dosen = $user->dosen;

        $pendaftaran = PendaftaranSeminar::where('dosen_pembimbing_id', $dosen->id)
            ->where('status', 'menunggu_acc')
            ->with(['mahasiswa', 'periodeSeminar'])
            ->get();

        return response()->json($pendaftaran);
    }

    public function getPendaftaranDetail(Request $request, $id)
    {
        $user = $request->user();
        $dosen = $user->dosen;

        $pendaftaran = PendaftaranSeminar::where('id', $id)
            ->where('dosen_pembimbing_id', $dosen->id)
            ->with(['mahasiswa', 'periodeSeminar', 'jadwalSeminar'])
            ->first();

        if (!$pendaftaran) {
            return response()->json(['message' => 'Pendaftaran not found'], 404);
        }

        return response()->json($pendaftaran);
    }

    public function approvePendaftaran(Request $request, $id)
    {
        $user = $request->user();
        $dosen = $user->dosen;

        $pendaftaran = PendaftaranSeminar::where('id', $id)
            ->where('dosen_pembimbing_id', $dosen->id)
            ->first();

        if (!$pendaftaran) {
            return response()->json(['message' => 'Pendaftaran not found'], 404);
        }

        $request->validate([
            'catatan_dosen' => 'nullable|string',
        ]);

        $pendaftaran->update([
            'status' => 'disetujui',
            'catatan_dosen' => $request->catatan_dosen,
        ]);

        // Update to siap_dijadwal if all requirements are met
        if ($pendaftaran->file_laporan && $pendaftaran->file_transkrip && $pendaftaran->file_khs) {
            $pendaftaran->update(['status' => 'siap_dijadwal']);
        }

        return response()->json([
            'message' => 'Pendaftaran approved successfully',
            'pendaftaran' => $pendaftaran->load(['mahasiswa', 'periodeSeminar']),
        ]);
    }

    public function rejectPendaftaran(Request $request, $id)
    {
        $user = $request->user();
        $dosen = $user->dosen;

        $pendaftaran = PendaftaranSeminar::where('id', $id)
            ->where('dosen_pembimbing_id', $dosen->id)
            ->first();

        if (!$pendaftaran) {
            return response()->json(['message' => 'Pendaftaran not found'], 404);
        }

        $request->validate([
            'catatan_revisi' => 'required|string',
        ]);

        $pendaftaran->update([
            'status' => 'ditolak',
            'catatan_revisi' => $request->catatan_revisi,
        ]);

        return response()->json([
            'message' => 'Pendaftaran rejected',
            'pendaftaran' => $pendaftaran->load(['mahasiswa', 'periodeSeminar']),
        ]);
    }

    public function getJadwalSeminar(Request $request)
    {
        $user = $request->user();
        $dosen = $user->dosen;

        $jadwal = JadwalSeminar::where(function ($query) use ($dosen) {
            $query->whereHas('pendaftaranSeminar', function ($q) use ($dosen) {
                $q->where('dosen_pembimbing_id', $dosen->id);
            })->orWhere('dosen_penguji_id', $dosen->id);
        })
        ->with([
            'pendaftaranSeminar.mahasiswa.user',
            'pendaftaranSeminar.mahasiswa',
            'pendaftaranSeminar.dosenPembimbing',
            'dosenPenguji'
        ])
        ->orderBy('tanggal')
        ->orderBy('jam')
        ->get();

        return response()->json($jadwal);
    }

    public function inputNilai(Request $request, $id)
    {
        $user = $request->user();
        $dosen = $user->dosen;

        $jadwal = JadwalSeminar::with('pendaftaranSeminar')->find($id);

        if (!$jadwal) {
            return response()->json(['message' => 'Jadwal not found'], 404);
        }

        // Check if dosen is pembimbing or penguji
        $isPembimbing = $jadwal->pendaftaranSeminar->dosen_pembimbing_id === $dosen->id;
        $isPenguji = $jadwal->dosen_penguji_id === $dosen->id;

        if (!$isPembimbing && !$isPenguji) {
            return response()->json(['message' => 'You are not authorized to input nilai for this jadwal'], 403);
        }

        if ($isPembimbing) {
            $request->validate([
                'nilai_pembimbing' => 'required|numeric|min:0|max:100',
                'catatan_pembimbing' => 'nullable|string',
            ]);

            $jadwal->update([
                'nilai_pembimbing' => $request->nilai_pembimbing,
                'catatan_pembimbing' => $request->catatan_pembimbing,
            ]);
        }

        if ($isPenguji) {
            $request->validate([
                'nilai_penguji' => 'required|numeric|min:0|max:100',
                'catatan_penguji' => 'nullable|string',
            ]);

            $jadwal->update([
                'nilai_penguji' => $request->nilai_penguji,
                'catatan_penguji' => $request->catatan_penguji,
            ]);
        }

        // Calculate nilai akhir if both values exist
        if ($jadwal->nilai_pembimbing && $jadwal->nilai_penguji) {
            $nilaiAkhir = ($jadwal->nilai_pembimbing + $jadwal->nilai_penguji) / 2;
            $jadwal->update(['nilai_akhir' => $nilaiAkhir]);
        }

        return response()->json([
            'message' => 'Nilai berhasil diinput',
            'jadwal' => $jadwal->load(['pendaftaranSeminar.mahasiswa', 'dosenPenguji']),
        ]);
    }

    public function downloadFile(Request $request, $pendaftaranId, $fileType)
    {
        $user = $request->user();
        $dosen = $user->dosen;

        if (!$dosen) {
            return response()->json(['message' => 'Dosen profile not found'], 404);
        }

        $pendaftaran = PendaftaranSeminar::where('id', $pendaftaranId)
            ->where('dosen_pembimbing_id', $dosen->id)
            ->first();

        if (!$pendaftaran) {
            return response()->json(['message' => 'Pendaftaran not found'], 404);
        }

        // Determine which file to download
        $fileField = null;
        switch ($fileType) {
            case 'laporan':
                $fileField = 'file_laporan';
                break;
            case 'transkrip':
                $fileField = 'file_transkrip';
                break;
            case 'khs':
                $fileField = 'file_khs';
                break;
            default:
                $fileField = null;
        }

        if (!$fileField || !$pendaftaran->$fileField) {
            return response()->json(['message' => 'File not found'], 404);
        }

        $filePath = storage_path('app/public/' . $pendaftaran->$fileField);

        if (!file_exists($filePath)) {
            return response()->json(['message' => 'File tidak ditemukan di server'], 404);
        }

        return response()->download($filePath);
    }
}

