<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PendaftaranSeminar;
use App\Models\JadwalSeminar;
use App\Models\PeriodeSeminar;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // Dashboard
    public function dashboard()
    {
        $menungguAcc = PendaftaranSeminar::where('status', 'menunggu_acc')->count();
        $siapDijadwal = PendaftaranSeminar::where('status', 'siap_dijadwal')->count();
        $seminarSelesai = JadwalSeminar::where('status', 'selesai')->count();
        $totalMahasiswa = Mahasiswa::count();
        $totalDosen = Dosen::count();
        $periodeAktif = PeriodeSeminar::where('status', 'aktif')->count();

        return response()->json([
            'statistics' => [
                'menunggu_acc' => $menungguAcc,
                'siap_dijadwal' => $siapDijadwal,
                'seminar_selesai' => $seminarSelesai,
                'total_mahasiswa' => $totalMahasiswa,
                'total_dosen' => $totalDosen,
                'periode_aktif' => $periodeAktif,
            ],
        ]);
    }

    // CRUD Dosen
    public function getDosens(Request $request)
    {
        $query = Dosen::with('user');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nidn', 'like', "%{$search}%")
                  ->orWhere('prodi', 'like', "%{$search}%");
            });
        }

        $dosens = $query->paginate($request->per_page ?? 15);

        return response()->json($dosens);
    }

    public function storeDosen(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'nidn' => 'required|string|unique:dosens',
            'prodi' => 'required|string',
            'no_hp' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'dosen',
            ]);

            $dosen = Dosen::create([
                'user_id' => $user->id,
                'nidn' => $request->nidn,
                'nama' => $request->name,
                'prodi' => $request->prodi,
                'no_hp' => $request->no_hp,
                'email' => $request->email,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Dosen berhasil ditambahkan',
                'dosen' => $dosen->load('user'),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function updateDosen(Request $request, $id)
    {
        $dosen = Dosen::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $dosen->user_id,
            'password' => 'sometimes|nullable|string|min:8',
            'nidn' => 'sometimes|required|string|unique:dosens,nidn,' . $id,
            'prodi' => 'sometimes|required|string',
            'no_hp' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $userData = [];
            if ($request->has('name')) {
                $userData['name'] = $request->name;
            }
            if ($request->has('email')) {
                $userData['email'] = $request->email;
            }
            if ($request->has('password') && $request->password) {
                $userData['password'] = Hash::make($request->password);
            }

            if (!empty($userData)) {
                $dosen->user->update($userData);
            }

            $dosenData = [];
            if ($request->has('name')) {
                $dosenData['nama'] = $request->name;
            }
            if ($request->has('nidn')) {
                $dosenData['nidn'] = $request->nidn;
            }
            if ($request->has('prodi')) {
                $dosenData['prodi'] = $request->prodi;
            }
            if ($request->has('no_hp')) {
                $dosenData['no_hp'] = $request->no_hp;
            }
            if ($request->has('email')) {
                $dosenData['email'] = $request->email;
            }

            if (!empty($dosenData)) {
                $dosen->update($dosenData);
            }

            DB::commit();

            return response()->json([
                'message' => 'Dosen berhasil diupdate',
                'dosen' => $dosen->fresh()->load('user'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function destroyDosen($id)
    {
        $dosen = Dosen::findOrFail($id);
        $user = $dosen->user;

        DB::beginTransaction();
        try {
            $dosen->delete();
            $user->delete();

            DB::commit();

            return response()->json(['message' => 'Dosen berhasil dihapus']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    // CRUD Mahasiswa
    public function getMahasiswas(Request $request)
    {
        $query = Mahasiswa::with('user');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nim', 'like', "%{$search}%")
                  ->orWhere('prodi', 'like', "%{$search}%");
            });
        }

        $mahasiswas = $query->paginate($request->per_page ?? 15);

        return response()->json($mahasiswas);
    }

    public function storeMahasiswa(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'nim' => 'required|string|unique:mahasiswas',
            'prodi' => 'required|string',
            'angkatan' => 'required|string',
            'no_hp' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'mahasiswa',
            ]);

            $mahasiswa = Mahasiswa::create([
                'user_id' => $user->id,
                'nim' => $request->nim,
                'nama' => $request->name,
                'prodi' => $request->prodi,
                'angkatan' => $request->angkatan,
                'no_hp' => $request->no_hp,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Mahasiswa berhasil ditambahkan',
                'mahasiswa' => $mahasiswa->load('user'),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function importMahasiswa(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,xlsx,xls',
        ]);

        // This is a basic implementation
        // You might want to use a package like Maatwebsite\Excel for better CSV/Excel handling
        return response()->json([
            'message' => 'Import feature - implement sesuai kebutuhan (gunakan package seperti Maatwebsite\Excel)',
        ], 501);
    }

    public function updateMahasiswa(Request $request, $id)
    {
        $mahasiswa = Mahasiswa::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $mahasiswa->user_id,
            'password' => 'sometimes|nullable|string|min:8',
            'nim' => 'sometimes|required|string|unique:mahasiswas,nim,' . $id,
            'prodi' => 'sometimes|required|string',
            'angkatan' => 'sometimes|required|string',
            'no_hp' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $userData = [];
            if ($request->has('name')) {
                $userData['name'] = $request->name;
            }
            if ($request->has('email')) {
                $userData['email'] = $request->email;
            }
            if ($request->has('password') && $request->password) {
                $userData['password'] = Hash::make($request->password);
            }

            if (!empty($userData)) {
                $mahasiswa->user->update($userData);
            }

            $mahasiswaData = [];
            if ($request->has('name')) {
                $mahasiswaData['nama'] = $request->name;
            }
            if ($request->has('nim')) {
                $mahasiswaData['nim'] = $request->nim;
            }
            if ($request->has('prodi')) {
                $mahasiswaData['prodi'] = $request->prodi;
            }
            if ($request->has('angkatan')) {
                $mahasiswaData['angkatan'] = $request->angkatan;
            }
            if ($request->has('no_hp')) {
                $mahasiswaData['no_hp'] = $request->no_hp;
            }

            if (!empty($mahasiswaData)) {
                $mahasiswa->update($mahasiswaData);
            }

            DB::commit();

            return response()->json([
                'message' => 'Mahasiswa berhasil diupdate',
                'mahasiswa' => $mahasiswa->fresh()->load('user'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function destroyMahasiswa($id)
    {
        $mahasiswa = Mahasiswa::findOrFail($id);
        $user = $mahasiswa->user;

        DB::beginTransaction();
        try {
            $mahasiswa->delete();
            $user->delete();

            DB::commit();

            return response()->json(['message' => 'Mahasiswa berhasil dihapus']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    // Manajemen Periode Seminar
    public function getPeriodeSeminar(Request $request)
    {
        $periode = PeriodeSeminar::orderBy('created_at', 'desc')->get();

        return response()->json($periode);
    }

    public function storePeriodeSeminar(Request $request)
    {
        $request->validate([
            'nama_periode' => 'required|string|max:255',
            'tanggal_buka' => 'required|date',
            'tanggal_tutup' => 'required|date|after:tanggal_buka',
            'status' => 'sometimes|in:aktif,nonaktif',
        ]);

        // If setting as aktif, deactivate other active periods
        if ($request->status === 'aktif' || ($request->has('status') && $request->status === 'aktif')) {
            PeriodeSeminar::where('status', 'aktif')->update(['status' => 'nonaktif']);
        }

        $periode = PeriodeSeminar::create([
            'nama_periode' => $request->nama_periode,
            'tanggal_buka' => $request->tanggal_buka,
            'tanggal_tutup' => $request->tanggal_tutup,
            'status' => $request->status ?? 'nonaktif',
        ]);

        return response()->json([
            'message' => 'Periode seminar berhasil dibuat',
            'periode' => $periode,
        ], 201);
    }

    public function updatePeriodeSeminar(Request $request, $id)
    {
        $periode = PeriodeSeminar::findOrFail($id);

        $request->validate([
            'nama_periode' => 'sometimes|required|string|max:255',
            'tanggal_buka' => 'sometimes|required|date',
            'tanggal_tutup' => 'sometimes|required|date|after:tanggal_buka',
            'status' => 'sometimes|in:aktif,nonaktif',
        ]);

        // If setting as aktif, deactivate other active periods
        if ($request->has('status') && $request->status === 'aktif') {
            PeriodeSeminar::where('status', 'aktif')
                ->where('id', '!=', $id)
                ->update(['status' => 'nonaktif']);
        }

        $periode->update($request->only(['nama_periode', 'tanggal_buka', 'tanggal_tutup', 'status']));

        return response()->json([
            'message' => 'Periode seminar berhasil diupdate',
            'periode' => $periode,
        ]);
    }

    public function destroyPeriodeSeminar($id)
    {
        $periode = PeriodeSeminar::findOrFail($id);

        // Check if there are pendaftaran using this periode
        $pendaftaranCount = PendaftaranSeminar::where('periode_seminar_id', $id)->count();
        if ($pendaftaranCount > 0) {
            return response()->json([
                'message' => 'Tidak dapat menghapus periode yang sudah memiliki pendaftaran',
            ], 400);
        }

        $periode->delete();

        return response()->json(['message' => 'Periode seminar berhasil dihapus']);
    }

    // Penjadwalan Seminar
    public function getPendaftaranSiapDijadwal(Request $request)
    {
        $pendaftaran = PendaftaranSeminar::where('status', 'siap_dijadwal')
            ->whereDoesntHave('jadwalSeminar')
            ->with(['mahasiswa.user', 'mahasiswa', 'dosenPembimbing', 'periodeSeminar'])
            ->get();

        return response()->json($pendaftaran);
    }

    public function storeJadwalSeminar(Request $request)
    {
        $request->validate([
            'pendaftaran_seminar_id' => 'required|exists:pendaftaran_seminar,id',
            'dosen_penguji_id' => 'required|exists:dosens,id',
            'tanggal' => 'required|date',
            'jam' => 'required|date_format:H:i',
            'ruangan' => 'required|string|max:255',
        ]);

        // Check if pendaftaran is ready
        $pendaftaran = PendaftaranSeminar::findOrFail($request->pendaftaran_seminar_id);
        if ($pendaftaran->status !== 'siap_dijadwal') {
            return response()->json([
                'message' => 'Pendaftaran belum siap dijadwal',
            ], 400);
        }

        // Check if already has jadwal
        if ($pendaftaran->jadwalSeminar) {
            return response()->json([
                'message' => 'Pendaftaran ini sudah memiliki jadwal',
            ], 400);
        }

        $jadwal = JadwalSeminar::create([
            'pendaftaran_seminar_id' => $request->pendaftaran_seminar_id,
            'dosen_penguji_id' => $request->dosen_penguji_id,
            'tanggal' => $request->tanggal,
            'jam' => $request->jam,
            'ruangan' => $request->ruangan,
            'status' => 'draft',
        ]);

        return response()->json([
            'message' => 'Jadwal seminar berhasil dibuat',
            'jadwal' => $jadwal->load([
                'pendaftaranSeminar.mahasiswa.user',
                'pendaftaranSeminar.mahasiswa',
                'pendaftaranSeminar.dosenPembimbing',
                'dosenPenguji'
            ]),
        ], 201);
    }

    public function updateJadwalSeminar(Request $request, $id)
    {
        $jadwal = JadwalSeminar::findOrFail($id);

        $request->validate([
            'dosen_penguji_id' => 'sometimes|required|exists:dosens,id',
            'tanggal' => 'sometimes|required|date',
            'jam' => 'sometimes|required|date_format:H:i',
            'ruangan' => 'sometimes|required|string|max:255',
        ]);

        $jadwal->update($request->only(['dosen_penguji_id', 'tanggal', 'jam', 'ruangan']));

        return response()->json([
            'message' => 'Jadwal seminar berhasil diupdate',
            'jadwal' => $jadwal->load([
                'pendaftaranSeminar.mahasiswa.user',
                'pendaftaranSeminar.mahasiswa',
                'pendaftaranSeminar.dosenPembimbing',
                'dosenPenguji'
            ]),
        ]);
    }

    public function publishJadwal($id)
    {
        $jadwal = JadwalSeminar::findOrFail($id);

        if ($jadwal->status === 'published') {
            return response()->json([
                'message' => 'Jadwal sudah dipublish',
            ], 400);
        }

        $jadwal->update(['status' => 'published']);

        return response()->json([
            'message' => 'Jadwal berhasil dipublish',
            'jadwal' => $jadwal->load([
                'pendaftaranSeminar.mahasiswa.user',
                'pendaftaranSeminar.mahasiswa',
                'pendaftaranSeminar.dosenPembimbing',
                'dosenPenguji'
            ]),
        ]);
    }

    public function getJadwalSeminar(Request $request)
    {
        $query = JadwalSeminar::with([
            'pendaftaranSeminar.mahasiswa.user',
            'pendaftaranSeminar.mahasiswa',
            'pendaftaranSeminar.dosenPembimbing',
            'dosenPenguji'
        ]);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        $jadwal = $query->orderBy('tanggal')->orderBy('jam')->get();

        return response()->json($jadwal);
    }

    // Rekapitulasi Nilai
    public function getRekapitulasiNilai(Request $request)
    {
        $query = JadwalSeminar::whereNotNull('nilai_akhir')
            ->with(['pendaftaranSeminar.mahasiswa', 'dosenPenguji', 'pendaftaranSeminar.dosenPembimbing']);

        if ($request->has('periode')) {
            $query->whereHas('pendaftaranSeminar', function ($q) use ($request) {
                $q->where('periode_seminar_id', $request->periode);
            });
        }

        $rekapitulasi = $query->orderBy('tanggal')->get();

        return response()->json($rekapitulasi);
    }

    public function exportRekapitulasiNilai(Request $request)
    {
        // Basic implementation - you might want to use a package like Maatwebsite\Excel
        $rekapitulasi = $this->getRekapitulasiNilai($request)->getData(true);

        return response()->json([
            'message' => 'Export feature - implement sesuai kebutuhan (gunakan package seperti Maatwebsite\Excel)',
            'data' => $rekapitulasi,
        ]);
    }
}
