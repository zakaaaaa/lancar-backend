<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\JadwalSeminar;
use App\Models\Mahasiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AbsensiController extends Controller
{
    /**
     * Absen untuk mahasiswa
     * Menerima foto dari kamera realtime dan geolocation
     */
    public function absen(Request $request)
    {
        $user = $request->user();
        $mahasiswa = $user->mahasiswa;

        if (!$mahasiswa) {
            return response()->json(['message' => 'Mahasiswa profile not found'], 404);
        }

        // Validasi input
        $validator = Validator::make($request->all(), [
            'jadwal_seminar_id' => 'required|exists:jadwal_seminar,id',
            'foto' => 'required|image|mimes:jpeg,png,jpg|max:5120', // 5MB max
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'alamat' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Cek jadwal seminar
        $jadwal = JadwalSeminar::findOrFail($request->jadwal_seminar_id);

        // Validasi apakah mahasiswa memiliki jadwal ini
        $pendaftaran = $jadwal->pendaftaranSeminar;
        if ($pendaftaran->mahasiswa_id !== $mahasiswa->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke jadwal ini'], 403);
        }

        // Cek apakah sudah absen
        $existingAbsensi = Absensi::where('mahasiswa_id', $mahasiswa->id)
            ->where('jadwal_seminar_id', $request->jadwal_seminar_id)
            ->first();

        if ($existingAbsensi) {
            return response()->json(['message' => 'Anda sudah melakukan absensi'], 400);
        }

        // Validasi geolocation (opsional: bisa ditambahkan validasi radius dari lokasi seminar)
        // Contoh: jika ada koordinat ruangan seminar, bisa validasi apakah dalam radius tertentu
        $isValidLocation = $this->validateLocation(
            $request->latitude,
            $request->longitude,
            $jadwal
        );

        if (!$isValidLocation) {
            return response()->json([
                'message' => 'Lokasi Anda tidak sesuai dengan lokasi seminar',
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
            ], 400);
        }

        // Upload foto
        $fotoPath = $request->file('foto')->store('absensi/' . $mahasiswa->id, 'public');

        // Tentukan status (hadir atau terlambat)
        $waktuAbsen = now();
        $waktuSeminar = \Carbon\Carbon::parse($jadwal->tanggal . ' ' . $jadwal->jam);
        $status = 'hadir';
        
        // Jika terlambat lebih dari 15 menit setelah waktu seminar, status = terlambat
        if ($waktuAbsen->gt($waktuSeminar)) {
            $menitTerlambat = $waktuAbsen->diffInMinutes($waktuSeminar);
            if ($menitTerlambat > 15) {
                $status = 'terlambat';
            }
        }

        // Simpan absensi
        $absensi = Absensi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'jadwal_seminar_id' => $request->jadwal_seminar_id,
            'foto' => $fotoPath,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'alamat' => $request->alamat,
            'waktu_absen' => $waktuAbsen,
            'status' => $status,
        ]);

        return response()->json([
            'message' => 'Absensi berhasil',
            'absensi' => $absensi->load(['mahasiswa', 'jadwalSeminar']),
        ], 201);
    }

    /**
     * Get absensi history untuk mahasiswa
     */
    public function getAbsensiHistory(Request $request)
    {
        $user = $request->user();
        $mahasiswa = $user->mahasiswa;

        if (!$mahasiswa) {
            return response()->json(['message' => 'Mahasiswa profile not found'], 404);
        }

        $absensi = Absensi::where('mahasiswa_id', $mahasiswa->id)
            ->with(['jadwalSeminar.pendaftaranSeminar', 'jadwalSeminar.dosenPenguji'])
            ->orderBy('waktu_absen', 'desc')
            ->get();

        return response()->json($absensi);
    }

    /**
     * Get absensi untuk jadwal seminar tertentu (untuk admin/dosen)
     */
    public function getAbsensiByJadwal(Request $request, $jadwalId)
    {
        $user = $request->user();

        // Hanya admin dan dosen yang bisa akses
        if (!$user->isAdmin() && !$user->isDosen()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $absensi = Absensi::where('jadwal_seminar_id', $jadwalId)
            ->with(['mahasiswa.user', 'jadwalSeminar'])
            ->orderBy('waktu_absen', 'asc')
            ->get();

        return response()->json($absensi);
    }

    /**
     * Validasi lokasi absensi
     * Bisa dikustomisasi sesuai kebutuhan (misalnya validasi radius dari koordinat ruangan)
     */
    private function validateLocation($latitude, $longitude, $jadwal)
    {
        // Untuk sekarang, kita terima semua lokasi
        // Nanti bisa ditambahkan validasi radius jika ada koordinat ruangan
        // Contoh:
        // $ruanganLat = -7.xxxxx; // koordinat ruangan
        // $ruanganLng = 110.xxxxx;
        // $radius = 0.01; // dalam derajat (sekitar 1km)
        // 
        // $distance = sqrt(
        //     pow($latitude - $ruanganLat, 2) + 
        //     pow($longitude - $ruanganLng, 2)
        // );
        // 
        // return $distance <= $radius;

        return true; // Untuk sekarang, terima semua lokasi
    }

    /**
     * Hitung jarak antara dua koordinat (Haversine formula)
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // Radius bumi dalam kilometer

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = $earthRadius * $c;

        return $distance; // dalam kilometer
    }
}
