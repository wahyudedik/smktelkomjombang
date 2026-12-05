<?php

namespace App\Http\Controllers;

use App\Models\Calon;
use App\Models\Pemilih;
use App\Models\Siswa;
use App\Models\OsisElection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\CalonImport;
use App\Exports\CalonExport;
use App\Imports\PemilihImport;
use App\Exports\PemilihExport;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\Osis\OsisCalonService;
use App\Services\Osis\OsisPemilihService;
use App\Services\Osis\OsisResultService;
use App\Services\Osis\OsisVotingService;

class OSISController extends Controller
{
    public function __construct(
        private readonly OsisVotingService $votingService,
        private readonly OsisResultService $resultService,
        private readonly OsisCalonService $calonService,
        private readonly OsisPemilihService $pemilihService,
    ) {
    }

    /**
     * Display OSIS dashboard.
     */
    public function index()
    {
        // Cache stats for 2 minutes (voting data changes frequently)
        $stats = cache()->remember('osis_dashboard_stats', 120, function () {
            return $this->resultService->dashboardStats();
        });

        // Don't cache calons and votes - needs to be fresh
        $calons = $this->resultService->candidateVoteCounts();
        $recentVotes = $this->resultService->recentVotes(10);

        // Active election for status badge (fallback: latest election)
        $election = $this->resultService->currentOrLatestElection();
        $electionStatus = $election?->status;

        return view('osis.index', compact('stats', 'calons', 'recentVotes', 'electionStatus'));
    }

    /**
     * Display calon management.
     */
    public function calonIndex(Request $request)
    {
        $query = $this->calonService->filteredIndexQuery($request);

        $calons = $query->withCount('votings')->paginate(15)->withQueryString(); // Preserve query string saat pagination
        $pencalonanTypes = ['ketua', 'wakil', 'pasangan'];

        return view('osis.calon.index', compact('calons', 'pencalonanTypes'));
    }

    /**
     * Show the form for creating a new calon.
     */
    public function createCalon()
    {
        // Get active students for dropdown (cached for 5 minutes)
        $siswas = $this->calonService->activeStudentsForDropdown();

        // Get unique classes for dropdown (cached for 10 minutes)
        $kelas = $this->calonService->activeStudentClasses();

        // Catatan: guru TIDAK menjadi calon OSIS (keputusan pengguna:
        // "masak guru mau jadi ketua OSIS"). Form calon hanya 2 mode sumber —
        // Siswa (dropdown $siswas) dan Manual (nama teks bebas tanpa baris
        // di tabel siswas). Tidak ada dropdown guru untuk calon.
        return view('osis.calon.create', compact('siswas', 'kelas'));
    }

    /**
     * Store a newly created calon.
     */
    public function storeCalon(Request $request)
    {
        $request->validate([
            'nama_ketua' => 'required|string|max:255',
            'foto_ketua' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'nama_wakil' => 'nullable|string|max:255',
            'foto_wakil' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'jenis_kelamin' => 'required|in:L,P',
            'visi_misi' => 'required|string',
            'jenis_pencalonan' => 'required|in:ketua,wakil,pasangan',
            'is_active' => 'boolean',
            // Penanda asal calon dari form 2-mode sumber (Siswa/Manual).
            // 'manual' tidak dikirim (hidden field kosong) → null di DB.
            // Guru TIDAK valid sebagai calon — nilai 'guru' ditolak di sini.
            'user_type_ketua' => 'nullable|string|in:siswa',
            'user_type_wakil' => 'nullable|string|in:siswa',
        ]);

        // Whitelist: hanya field yang divalidasi yang boleh ter-assign (hindari mass assignment)
        $data = $request->only([
            'nama_ketua',
            'nama_wakil',
            'jenis_kelamin',
            'visi_misi',
            'jenis_pencalonan',
            'is_active',
        ]);

        // Derive user_type server-side (paling sederhana & aman): prioritaskan
        // penanda ketua, fallback ke wakil; keduanya kosong (mode Manual) → null.
        // TIDAK memengaruhi logika voting — kolom ini murni label/tampilan.
        $userType = $request->input('user_type_ketua') ?: $request->input('user_type_wakil') ?: null;
        $data['user_type'] = $userType === 'siswa' ? 'siswa' : null;

        // Handle photo uploads (path hanya diset jika benar-benar ada file baru)
        if ($request->hasFile('foto_ketua')) {
            $data['foto_ketua'] = $request->file('foto_ketua')->store('osis/calon', 'public');
        }
        if ($request->hasFile('foto_wakil')) {
            $data['foto_wakil'] = $request->file('foto_wakil')->store('osis/calon', 'public');
        }

        Calon::create($data);

        // Clear cache for OSIS stats and dropdowns
        cache()->forget('osis_dashboard_stats');
        cache()->forget('active_siswas_dropdown');
        cache()->forget('active_siswa_kelas');

        return redirect()->route('admin.osis.calon.index')
            ->with('success', 'Calon berhasil ditambahkan.');
    }

    /**
     * Display the specified calon.
     */
    public function showCalon(Calon $calon)
    {
        $calon->loadCount('votings');
        return view('osis.calon.show', compact('calon'));
    }

    /**
     * Show the form for editing the specified calon.
     */
    public function editCalon(Calon $calon)
    {
        // Get active students for dropdown (cached for 5 minutes)
        $siswas = $this->calonService->activeStudentsForDropdown();

        // Get unique classes for dropdown (cached for 10 minutes)
        $kelas = $this->calonService->activeStudentClasses();

        // Catatan: guru TIDAK menjadi calon OSIS — form edit calon hanya 2 mode
        // sumber (Siswa/Manual), tanpa dropdown guru (sinkron dengan createCalon).
        return view('osis.calon.edit', compact('calon', 'siswas', 'kelas'));
    }

    /**
     * Update the specified calon.
     */
    public function updateCalon(Request $request, Calon $calon)
    {
        $request->validate([
            'nama_ketua' => 'required|string|max:255',
            'foto_ketua' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'nama_wakil' => 'nullable|string|max:255',
            'foto_wakil' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'jenis_kelamin' => 'required|in:L,P',
            'visi_misi' => 'required|string',
            'jenis_pencalonan' => 'required|in:ketua,wakil,pasangan',
            'is_active' => 'boolean',
            // Penanda asal calon dari form 2-mode sumber (Siswa/Manual).
            // 'manual' tidak dikirim (hidden field kosong) → null di DB.
            // Guru TIDAK valid sebagai calon — nilai 'guru' ditolak di sini.
            'user_type_ketua' => 'nullable|string|in:siswa',
            'user_type_wakil' => 'nullable|string|in:siswa',
        ]);

        // Whitelist: hanya field yang divalidasi yang boleh ter-assign (hindari mass assignment)
        $data = $request->only([
            'nama_ketua',
            'nama_wakil',
            'jenis_kelamin',
            'visi_misi',
            'jenis_pencalonan',
            'is_active',
        ]);

        // Derive user_type server-side (paling sederhana & aman): prioritaskan
        // penanda ketua, fallback ke wakil; keduanya kosong (mode Manual) → null.
        // TIDAK memengaruhi logika voting — kolom ini murni label/tampilan.
        $userType = $request->input('user_type_ketua') ?: $request->input('user_type_wakil') ?: null;
        $data['user_type'] = $userType === 'siswa' ? 'siswa' : null;

        // Handle photo uploads (hapus foto lama hanya jika ada file baru yang diunggah)
        if ($request->hasFile('foto_ketua')) {
            if ($calon->foto_ketua) {
                Storage::disk('public')->delete($calon->foto_ketua);
            }
            $data['foto_ketua'] = $request->file('foto_ketua')->store('osis/calon', 'public');
        }
        if ($request->hasFile('foto_wakil')) {
            if ($calon->foto_wakil) {
                Storage::disk('public')->delete($calon->foto_wakil);
            }
            $data['foto_wakil'] = $request->file('foto_wakil')->store('osis/calon', 'public');
        }

        $calon->update($data);

        // Clear cache for OSIS stats
        cache()->forget('osis_dashboard_stats');

        return redirect()->route('admin.osis.calon.index')
            ->with('success', 'Calon berhasil diperbarui.');
    }

    /**
     * Remove the specified calon.
     */
    public function destroyCalon(Calon $calon)
    {
        // Delete photos
        if ($calon->foto_ketua) {
            Storage::disk('public')->delete($calon->foto_ketua);
        }
        if ($calon->foto_wakil) {
            Storage::disk('public')->delete($calon->foto_wakil);
        }

        $calon->delete();

        // Clear cache for OSIS stats
        cache()->forget('osis_dashboard_stats');

        return redirect()->route('admin.osis.calon.index')
            ->with('success', 'Calon berhasil dihapus.');
    }

    /**
     * Display pemilih management.
     */
    public function pemilihIndex(Request $request)
    {
        $query = $this->pemilihService->filteredIndexQuery($request);

        $pemilihs = $query->orderBy('nama')->paginate(15);
        $kelas = $this->pemilihService->availableClasses();

        return view('osis.pemilih.index', compact('pemilihs', 'kelas'));
    }

    /**
     * Show the form for creating a new pemilih.
     */
    public function createPemilih()
    {
        $kelas = $this->pemilihService->availableClasses();
        return view('osis.pemilih.create', compact('kelas'));
    }

    /**
     * Store a newly created pemilih.
     *
     * Mendukung `user_type` (siswa/guru, nullable — NULL = record legacy/lama):
     * - Mode guru: `nis` = NIP (verifikasi publik tanpa login) + `kelas` DIPAKSA
     *   'Guru' server-side (input mode guru di form bisa disabled/readonly pair).
     * - Form lama tanpa field `user_type` → kolom diisi default DB (NULL).
     */
    public function storePemilih(Request $request)
    {
        // Paksa kelas='Guru' SEBELUM validasi bila tipe guru — jangan percaya
        // nilai kiriman client (input bisa disabled/readonly di form mode guru).
        if ($request->input('user_type') === 'guru') {
            $request->merge(['kelas' => 'Guru']);
        }

        $request->validate([
            'nama' => 'required|string|max:255',
            'nis' => 'required|string|unique:pemilihs,nis',
            'user_type' => 'nullable|string|in:siswa,guru',
            'kelas' => 'required|string|max:50',
            'jenis_kelamin' => 'required|in:L,P',
            'email' => 'nullable|email|max:255',
            'nomor_hp' => 'nullable|regex:/^[\d+\-\s()]+$/|min:10|max:20',
            'alamat' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        // Handle status checkbox
        $data = $request->all();
        if ($request->has('status_sudah_memilih') && $request->status_sudah_memilih == '1') {
            $data['status'] = 'sudah_memilih';
            $data['waktu_memilih'] = now();
        } else {
            $data['status'] = 'belum_memilih';
            $data['waktu_memilih'] = null;
        }
        unset($data['status_sudah_memilih']); // Remove the checkbox field

        // Backward compat: '' (kosong) → NULL. Jika field tidak dikirim sama
        // sekali (request lama), key tidak ada di $data → default DB (NULL).
        if (array_key_exists('user_type', $data) && $data['user_type'] === '') {
            $data['user_type'] = null;
        }

        // Defensif (konsisten generatePemilihFromUsers): guru → kelas 'Guru'.
        if (($data['user_type'] ?? null) === 'guru') {
            $data['kelas'] = 'Guru';
        }

        Pemilih::create($data);

        // Invalidate cached dashboard stats so totals stay fresh
        cache()->forget('osis_dashboard_stats');

        return redirect()->route('admin.osis.pemilih.index')
            ->with('success', 'Pemilih berhasil ditambahkan.');
    }

    /**
     * Display the specified pemilih.
     */
    public function showPemilih(Pemilih $pemilih)
    {
        $pemilih->load('votings.calon');
        return view('osis.pemilih.show', compact('pemilih'));
    }

    /**
     * Show the form for editing the specified pemilih.
     */
    public function editPemilih(Pemilih $pemilih)
    {
        $kelas = $this->pemilihService->availableClasses();
        return view('osis.pemilih.edit', compact('pemilih', 'kelas'));
    }

    /**
     * Update the specified pemilih.
     *
     * Strategi aman untuk `user_type`: hidden input di form edit mengirim
     * '' (→ NULL) bila admin TIDAK mengubah tipe → record legacy
     * `user_type=NULL` TIDAK dipaksa overwrite ke 'siswa' tanpa perubahan
     * eksplisit. Nilai hanya berubah saat admin memilih tipe berbeda.
     */
    public function updatePemilih(Request $request, Pemilih $pemilih)
    {
        // Paksa kelas='Guru' SEBELUM validasi bila tipe guru (konsisten storePemilih).
        if ($request->input('user_type') === 'guru') {
            $request->merge(['kelas' => 'Guru']);
        }

        $request->validate([
            'nama' => 'required|string|max:255',
            'nis' => 'required|string|unique:pemilihs,nis,' . $pemilih->id,
            'user_type' => 'nullable|string|in:siswa,guru',
            'kelas' => 'required|string|max:50',
            'jenis_kelamin' => 'required|in:L,P',
            'email' => 'nullable|email|max:255',
            'nomor_hp' => 'nullable|regex:/^[\d+\-\s()]+$/|min:10|max:20',
            'alamat' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        // Handle status checkbox
        $data = $request->all();
        if ($request->has('status_sudah_memilih') && $request->status_sudah_memilih == '1') {
            $data['status'] = 'sudah_memilih';
            $data['waktu_memilih'] = now();
        } else {
            $data['status'] = 'belum_memilih';
            $data['waktu_memilih'] = null;
        }
        unset($data['status_sudah_memilih']); // Remove the checkbox field

        // Tipe tidak diubah ('' → NULL via middleware) → JANGAN timpa nilai
        // tersimpan (record legacy user_type=NULL tetap NULL).
        if (array_key_exists('user_type', $data) && $data['user_type'] === null) {
            unset($data['user_type']);
        }

        // Defensif (konsisten storePemilih): guru → kelas 'Guru'.
        if (($data['user_type'] ?? null) === 'guru') {
            $data['kelas'] = 'Guru';
        }

        $pemilih->update($data);

        // Invalidate cached dashboard stats so totals stay fresh
        cache()->forget('osis_dashboard_stats');

        return redirect()->route('admin.osis.pemilih.index')
            ->with('success', 'Pemilih berhasil diperbarui.');
    }

    /**
     * Remove the specified pemilih.
     */
    public function destroyPemilih(Pemilih $pemilih)
    {
        $pemilih->delete();

        // Invalidate cached dashboard stats so totals stay fresh
        cache()->forget('osis_dashboard_stats');

        return redirect()->route('admin.osis.pemilih.index')
            ->with('success', 'Pemilih berhasil dihapus.');
    }

    /**
     * Display voting interface.
     */
    public function voting()
    {
        $user = Auth::user();

        // Allow siswa and guru to access voting
        if (!$user->hasRole('siswa') && !$user->hasRole('guru')) {
            return redirect()->route('admin.osis.index')
                ->with('error', 'Hanya siswa dan guru yang dapat memilih. Silakan login dengan role yang sesuai untuk melakukan voting.');
        }

        $isGuru = $user->hasRole('guru');

        if ($isGuru) {
            // Resolve guru voter record
            $pemilihData = $this->votingService->resolveGuruPemilih($user->id);
            if (!$pemilihData) {
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Data pemilih guru belum tersedia. Hubungi admin untuk generate data pemilih.');
            }
            // Gate pemilihs.is_active (konsisten dengan processVote()): pemilih
            // yang dinonaktifkan admin tidak boleh mengakses form voting.
            if (!$pemilihData->is_active) {
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Akun Anda tidak aktif sebagai pemilih. Hubungi admin sekolah untuk mengaktifkan kembali akun Anda.');
            }
            $hasVoted = $pemilihData->hasVoted();
        } else {
            // Resolve student record — siswa WAJIB punya baris `siswas` ter-link (user_id).
            // Tanpa baris ini vote pasti ditolak di processVote() (resolve
            // Siswa::where('user_id', ...) → null), jadi JANGAN render form
            // (hindari user mengisi form lalu submit gagal diam-diam).
            // Arahkan ke dashboard dengan pesan jelas agar siswa menghubungi admin
            // untuk verifikasi/ linking data.
            $siswa = Siswa::where('user_id', $user->id)->first();
            if (!$siswa) {
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Akun Anda belum terdaftar sebagai siswa pada sistem voting OSIS. Silakan hubungi admin sekolah untuk proses verifikasi data.');
            }
            // Gate pemilihs.is_active (konsisten dengan processVote()): siswa
            // dengan record pemilih non-aktif tidak boleh mengakses form voting.
            $inactiveError = $this->votingService->siswaPemilihInactiveError($siswa);
            if ($inactiveError !== null) {
                return redirect()->route('admin.dashboard')->with('error', $inactiveError);
            }
            $pemilihData = $siswa;
            $hasVoted = $siswa->hasVotedOsis();
        }

        // Check if user has already voted
        if ($hasVoted) {
            return redirect()->route('admin.osis.results')
                ->with('info', 'Anda sudah memilih dalam pemilihan OSIS ini.');
        }

        // Get active election
        $election = OsisElection::active()->first();
        if (!$election) {
            return redirect()->route('admin.osis.index')
                ->with('error', 'Tidak ada pemilihan OSIS yang sedang berlangsung.');
        }

        // Check if student's class is allowed to vote (students only)
        if (!$isGuru && $pemilihData && $election->allowed_classes && !in_array($pemilihData->kelas, $election->allowed_classes)) {
            return redirect()->route('admin.osis.index')
                ->with('error', 'Kelas Anda tidak diizinkan untuk memilih dalam pemilihan ini.');
        }

        // Aturan bisnis filter gender kandidat:
        // - Guru → melihat SEMUA kandidat aktif
        // - Siswa L → hanya kandidat L; Siswi P → hanya kandidat P
        // - Fallback aman: jenis_kelamin null/kosong → SEMUA kandidat
        //   (row siswa sudah dijamin ada — guard siswa-null di atas meredirect)
        // NOTE: calons table has NO election_id column (schema is global, not per-election).
        // Ballot must show ALL active calons (incl. those with zero votes in this election),
        // so query Calon directly instead of $election->candidates() (resolves via votes pivot).
        [
            'calons' => $calons,
            'showAll' => $showAll,
            'genderLabel' => $genderLabel,
        ] = $this->calonService->ballotCandidates($isGuru, $pemilihData?->jenis_kelamin);

        // $siswa: Siswa object (siswa — dijamin non-null via guard di atas) atau
        // Pemilih object (guru) — kept for view compatibility
        $siswa = $pemilihData;

        return view('osis.voting', compact('calons', 'siswa', 'election', 'hasVoted', 'isGuru', 'showAll', 'genderLabel'));
    }

    /**
     * Process vote.
     */
    /**
     * Process vote.
     *
     * Aturan bisnis multi-select (dikonfirmasi user):
     * - SISWA: satu `calon_id` tunggal (radio) → 1 baris Voting (semantik TIDAK berubah).
     * - GURU: `calon_ids` array 1–2 pasangan calon DISTINCT → 1–2 baris Voting dalam satu
     *   transaksi; setelah submit guru dianggap sudah memilih (status='sudah_memilih').
     * - Backward compatibility: form lama/cache yang mengirim `calon_id` tunggal dari
     *   user guru diperlakukan sebagai array 1 elemen.
     *
     * Pertahankan SEMUA perilaku keamanan: transaksi DB + lockForUpdate, dobel-check
     * election aktif, dobel-check sudah voting, missing pemilih handling (tanpa
     * auto-generate), dan gender enforcement khusus siswa (guru bebas semua gender).
     */
    public function processVote(Request $request)
    {
        $user = Auth::user();

        if (!$user->hasRole('siswa') && !$user->hasRole('guru')) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Hanya siswa dan guru yang dapat melakukan voting.');
        }

        $isGuru = $user->hasRole('guru');
        $siswa = null;
        $pemilih = null;
        $calonIds = [];

        if ($isGuru) {
            // Backward compatibility: form lama / cache browser mengirim calon_id tunggal
            // dari user guru → perlakukan sebagai array 1 elemen.
            if (!$request->filled('calon_ids') && $request->filled('calon_id')) {
                $request->merge(['calon_ids' => array_filter([$request->input('calon_id')])]);
            }

            // Validasi multi-select guru: 1–2 pasangan calon, tiap elemen integer,
            // DISTINCT (tolak calon sama dipilih 2 kali), dan calon AKTIF (scope active).
            $request->validate([
                'calon_ids' => ['required', 'array', 'min:1', 'max:2'],
                'calon_ids.*' => [
                    'integer',
                    'distinct',
                    Rule::exists('calons', 'id')->where('is_active', true),
                ],
            ], [
                'calon_ids.required' => 'Pilih minimal satu pasangan calon.',
                'calon_ids.min' => 'Pilih minimal satu pasangan calon.',
                'calon_ids.max' => 'Guru dapat memilih maksimal 2 pasangan calon dalam satu pemungutan suara.',
                'calon_ids.*.distinct' => 'Setiap pasangan calon yang dipilih harus berbeda.',
                'calon_ids.*.exists' => 'Calon yang dipilih tidak ditemukan atau tidak aktif.',
            ]);

            $calonIds = collect($request->input('calon_ids'))
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            // Resolve guru voter record (user_type='guru')
            $pemilih = $this->votingService->resolveGuruPemilih($user->id);
            if (!$pemilih) {
                // Pesan jelas: jangan auto-generate pemilih (implikasi anti-fraud);
                // serahkan ke admin lewat generatePemilihFromUsers().
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Data pemilih belum tersedia, hubungi admin untuk generate data pemilih.');
            }

            // Gate pemilihs.is_active (konsisten dengan voting publik): pemilih
            // guru yang dinonaktifkan admin TIDAK boleh vote via login.
            if (!$pemilih->is_active) {
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Akun Anda tidak aktif sebagai pemilih. Hubungi admin sekolah untuk mengaktifkan kembali akun Anda.');
            }

            if ($pemilih->hasVoted()) {
                // Double-vote → redirect ke hasil voting dengan pesan info (bukan fake success)
                return redirect()->route('admin.osis.results')
                    ->with('info', 'Anda sudah melakukan voting. Berikut hasil pemilihan OSIS.');
            }
        } else {
            // Siswa: satu calon_id tunggal (radio) — semantik TIDAK berubah.
            // Hanya calon AKTIF yang boleh dipilih (konsisten dengan jalur guru
            // & voting publik — fix audit keamanan: sebelumnya `exists:calons,id`
            // tanpa filter is_active membolehkan vote ke calon non-aktif).
            $request->validate([
                'calon_id' => ['required', Rule::exists('calons', 'id')->where('is_active', true)],
            ], [
                'calon_id.exists' => 'Calon yang dipilih tidak ditemukan atau tidak aktif.',
            ]);

            // Resolve student record
            $siswa = Siswa::where('user_id', $user->id)->first();
            if (!$siswa) {
                // Pesan jelas: data siswa belum terdaftar sebagai pemilih
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Data pemilih belum tersedia, hubungi admin untuk mendaftarkan Anda sebagai pemilih.');
            }

            // Gate pemilihs.is_active (konsisten dengan voting publik): siswa
            // dengan record pemilih non-aktif TIDAK boleh vote via login.
            $inactiveError = $this->votingService->siswaPemilihInactiveError($siswa);
            if ($inactiveError !== null) {
                return redirect()->route('admin.dashboard')->with('error', $inactiveError);
            }

            if ($siswa->hasVotedOsis()) {
                // Double-vote → redirect ke hasil voting dengan pesan info (bukan fake success)
                return redirect()->route('admin.osis.results')
                    ->with('info', 'Anda sudah memilih dalam pemilihan OSIS ini. Berikut hasil pemilihan.');
            }
        }

        // Get active election (scopeActive: is_active + start<=now<=end + belum locked)
        $election = OsisElection::active()->first();
        if (!$election) {
            // Redirect ke dashboard (bukan admin.osis.index yang 403 untuk siswa/guru)
            return redirect()->route('admin.dashboard')
                ->with('error', 'Tidak ada pemilihan OSIS yang sedang berlangsung.');
        }

        // Defense in depth: cek allowed_classes di POST (bukan hanya di GET voting()).
        // Tanpa cek ini, request langsung ke POST /admin/osis/vote bisa bypass
        // batasan kelas yang sudah ditampilkan/dicek di form voting().
        // Guru tidak dibatasi kelas (konsisten dengan voting()).
        if (!$isGuru
            && $siswa
            && $election->allowed_classes
            && !in_array($siswa->kelas, $election->allowed_classes)) {
            return redirect()->route('admin.osis.voting')
                ->with('error', 'Kelas Anda tidak diizinkan untuk memilih dalam pemilihan ini.');
        }

        if ($isGuru) {
            // Guru voting path: catat 1–2 vote (multi-select maksimal 2 pasangan calon)
            // dalam SATU transaksi + lockForUpdate (pola double-check yang sudah ada).
            $voteCount = count($calonIds);

            $voteRecorded = $this->votingService->recordGuruVotes(
                $pemilih,
                $calonIds,
                $election,
                $request->ip(),
                $request->userAgent()
            );
        } else {
            // Siswa voting path — SEMANTIK TIDAK BERUBAH (satu calon_id, satu baris Voting)
            $calon = Calon::findOrFail($request->calon_id);

            // Server-side gender enforcement (mencegah manipulasi request di luar UI):
            // siswa hanya boleh memilih kandidat segender. Tolak hanya jika keduanya non-null dan
            // berbeda; gender null (fallback: semua kandidat tampil) → vote tetap diterima.
            // Guru: TIDAK ada pembatasan gender (voting() menampilkan semua kandidat aktif).
            if ($calon->jenis_kelamin
                && $siswa->jenis_kelamin
                && $siswa->jenis_kelamin !== $calon->jenis_kelamin) {
                return redirect()->route('admin.osis.voting')
                    ->with('error', 'Anda hanya dapat memilih calon yang sesuai dengan jenis kelamin Anda.');
            }

            // Siswa voting path: record vote via siswa_id (existing logic)
            // Bug 1 & 2 fix: wrap the whole voting process in a DB transaction with a
            // double-check pattern (lockForUpdate) to prevent concurrent double-votes,
            // and update BOTH vote markers (siswas.has_voted_osis + pemilihs.status)
            // atomically so the dual-tracking state never diverges.
            $voteRecorded = $this->votingService->recordSiswaVote(
                $siswa,
                $calon,
                $election,
                $request->ip(),
                $request->userAgent()
            );

            $voteCount = 1;
        }

        if (!$voteRecorded) {
            // Race condition: request lain mencatat vote lebih dulu (lockForUpdate double-check).
            // Redirect ke hasil voting dengan pesan info — jangan tampilkan fake "Berhasil".
            return redirect()->route('admin.osis.results')
                ->with('info', 'Anda sudah memilih dalam pemilihan OSIS ini. Berikut hasil pemilihan.');
        }

        // Invalidate cached dashboard stats so the new vote is reflected
        cache()->forget('osis_dashboard_stats');

        // Toast sukses memakai pesan voting yang benar (bukan "Updated successfully" generic CRUD).
        // Guru dengan 2 pilihan → pesan mencerminkan jumlah vote; siswa & guru 1 pilihan tetap
        // memakai pesan suara klasik.
        $successMessage = match (true) {
            !$isGuru => 'Terima kasih! Suara Anda telah tercatat.',
            $voteCount >= 2 => "Terima kasih! {$voteCount} pilihan Anda telah tercatat.",
            default => 'Terima kasih! Suara Anda telah tercatat.',
        };

        return redirect()->route('admin.osis.results')
            ->with('success', $successMessage);
    }

    /**
     * Display voting results.
     *
     * BUG FIX (scoped per-election): sebelumnya semua query menghitung
     * Voting::valid() GLOBAL — campur vote dari semua election. Sekarang
     * di-scope ke election aktif (fallback: election terakhir), memakai
     * helper buildVotingResultsForElection() yang sudah dipakai export
     * PDF/JSON/XML agar angka halaman hasil = angka export.
     *
     * Mode hasil tersembunyi: selama pemilihan berjalan DAN election
     * show_results=false, perolehan per calon TIDAK ditampilkan — hanya
     * ringkasan partisipasi anonim (total pemilih/sudah memilih/belum).
     */
    public function results()
    {
        // Election aktif, atau election terakhir sebagai fallback (pola index())
        $election = $this->resultService->currentOrLatestElection();

        // Ringkasan partisipasi anonim — SELALU dihitung & ditampilkan
        // (tidak membocorkan perolehan per calon, aman untuk mode tersembunyi)
        [
            'totalPemilih' => $totalPemilih,
            'sudahMemilih' => $sudahMemilih,
            'belumMemilih' => $belumMemilih,
        ] = $this->resultService->participationSummary();

        $resultsHidden = false;
        $calons = collect();
        $totalVotes = 0;
        $recentVotes = collect();

        if ($election) {
            // Perolehan per calon hanya tampil jika election ended/locked ATAU show_results=true
            $resultsHidden = !$election->resultsVisible();

            if ($resultsHidden) {
                // Total vote tetap dihitung per-election untuk persentase partisipasi,
                // tapi TANPA rincian per calon
                $totalVotes = $this->resultService->countValidVotesForElection($election);
            } else {
                ['results' => $calons, 'totalVoted' => $totalVotes] =
                    $this->resultService->buildResultsForElection($election);

                $recentVotes = $this->resultService->recentVotesForElection($election, 5);
            }
        }

        $votingPercentage = $totalPemilih > 0 ? round(($totalVotes / $totalPemilih) * 100, 2) : 0;

        return view('osis.results', compact(
            'election',
            'resultsHidden',
            'calons',
            'totalVotes',
            'totalPemilih',
            'sudahMemilih',
            'belumMemilih',
            'votingPercentage',
            'recentVotes'
        ));
    }

    /**
     * Display all candidates for teachers (no gender filter).
     */
    public function teacherView()
    {
        // Check if user is a teacher or admin
        $user = Auth::user();
        if (!$user->hasAnyRole(['guru', 'admin', 'superadmin'])) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Hanya guru dan admin yang dapat mengakses halaman ini.');
        }

        // Get active election
        $election = OsisElection::active()->first();
        if (!$election) {
            return redirect()->route('admin.osis.index')
                ->with('error', 'Tidak ada pemilihan OSIS yang sedang berlangsung.');
        }

        // Get all candidates (no gender filter for teachers and admins)
        // NOTE: calons table has NO election_id column — query Calon directly.
        $calons = Calon::active()->ordered()->get();

        return view('osis.teacher-view', compact('calons', 'election'));
    }

    /**
     * Display voting analytics.
     */
    public function analytics()
    {
        $stats = $this->resultService->dashboardStats();

        $calons = $this->resultService->candidateVoteCounts();
        $recentVotes = $this->resultService->recentVotes(10);

        return view('osis.analytics', compact('stats', 'calons', 'recentVotes'));
    }

    /**
     * Show import form for calon.
     */
    public function importCalon()
    {
        return view('osis.calon.import');
    }

    /**
     * Download template Excel for calon import.
     */
    public function downloadCalonTemplate()
    {
        // Create sample data for template.
        // Kolom `user_type` (opsional, hanya `siswa`) hanya PENANDA asal calon —
        // nama ketua/wakil boleh teks bebas (tidak harus ada di sistem siswa).
        // Guru TIDAK menjadi calon OSIS: baris contoh guru DIHAPUS (nilai 'guru'
        // akan ditolak validasi import & barisnya dilewati SkipsOnFailure).
        // Contoh: pasangan siswa, ketua siswa, dan pasangan manual (tanpa penanda).
        $sampleData = [
            [
                'nama_ketua' => 'Ahmad Rizki',
                'nama_wakil' => 'Siti Nurhaliza',
                'jenis_kelamin' => 'L',
                'user_type' => 'siswa',
                'visi_misi' => 'Mewujudkan OSIS yang berprestasi dan berkarakter. Misi: 1. Meningkatkan prestasi akademik 2. Mengembangkan bakat dan minat siswa 3. Menjalin kerjasama yang baik dengan semua pihak',
                'jenis_pencalonan' => 'pasangan',
                'status_aktif' => 'aktif'
            ],
            [
                'nama_ketua' => 'Budi Santoso',
                'nama_wakil' => '',
                'jenis_kelamin' => 'L',
                'user_type' => 'siswa',
                'visi_misi' => 'Menjadi ketua OSIS yang melayani dengan hati. Misi: 1. Melayani kebutuhan siswa 2. Menjadi contoh yang baik 3. Membangun komunikasi yang efektif',
                'jenis_pencalonan' => 'ketua',
                'status_aktif' => 'aktif'
            ],
            [
                'nama_ketua' => 'Rina Wulandari',
                'nama_wakil' => 'Dedi Kurniawan',
                'jenis_kelamin' => 'P',
                'user_type' => '',
                'visi_misi' => 'Calon pasangan dengan pendaftaran manual (tanpa penanda user_type). Misi: 1. Memperkuat kekompakan OSIS 2. Mengadakan kegiatan sosial yang bermanfaat 3. Mewakili aspirasi seluruh siswa dengan bijak',
                'jenis_pencalonan' => 'pasangan',
                'status_aktif' => 'aktif'
            ]
        ];

        // Create a new export class for template
        $templateExport = new class($sampleData) implements \Maatwebsite\Excel\Concerns\FromArray, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\WithColumnWidths {
            protected $data;

            public function __construct($data)
            {
                $this->data = $data;
            }

            public function array(): array
            {
                return $this->data;
            }

            public function headings(): array
            {
                return [
                    'nama_ketua',
                    'nama_wakil',
                    'jenis_kelamin',
                    'user_type',
                    'visi_misi',
                    'jenis_pencalonan',
                    'status_aktif'
                ];
            }

            public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
            {
                return [
                    1 => ['font' => ['bold' => true]],
                ];
            }

            public function columnWidths(): array
            {
                return [
                    'A' => 25,
                    'B' => 25,
                    'C' => 15,
                    'D' => 12,
                    'E' => 50,
                    'F' => 20,
                    'G' => 15,
                ];
            }
        };

        return Excel::download($templateExport, 'template-import-calon.xlsx');
    }

    /**
     * Process calon import.
     */
    public function processCalonImport(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            // Get file info for logging
            $file = $request->file('file');
            $fileName = $file->getClientOriginalName();
            $fileSize = $file->getSize();

            Log::info("Starting calon import process", [
                'file_name' => $fileName,
                'file_size' => $fileSize,
                'user_id' => Auth::id()
            ]);

            // Create import instance
            $import = new CalonImport();

            // Import the file
            Excel::import($import, $file);

            // Get import results
            $importedCount = $import->getRowCount() ?? 0;
            $errors = $import->errors();
            $failures = $import->failures();

            Log::info("Calon import completed", [
                'imported_count' => $importedCount,
                'errors_count' => count($errors),
                'failures_count' => count($failures)
            ]);

            // Prepare success message with details
            $message = "Data calon OSIS berhasil diimpor!";
            $details = [];

            if ($importedCount > 0) {
                $details[] = "Berhasil mengimpor {$importedCount} calon";
            }

            if (count($failures) > 0) {
                $details[] = count($failures) . " calon gagal diimpor (cek log untuk detail)";
            }

            if (count($errors) > 0) {
                $details[] = count($errors) . " calon memiliki error validasi";
            }

            if (!empty($details)) {
                $message .= " (" . implode(', ', $details) . ")";
            }

            cache()->forget('osis_dashboard_stats');

            return redirect()->route('admin.osis.calon.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            Log::error("Calon import failed", [
                'error' => $e->getMessage(),
                'file' => $request->file('file')->getClientOriginalName(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat mengimpor data: ' . $e->getMessage());
        }
    }

    /**
     * Export calon data.
     */
    public function exportCalon(Request $request)
    {
        $calons = $this->calonService->exportQuery($request)->get();

        return Excel::download(new CalonExport($calons), 'calon-osis-' . date('Y-m-d') . '.xlsx');
    }


    /**
     * Auto-generate pemilih from existing guru and siswa.
     */
    public function generatePemilihFromUsers()
    {
        try {
            ['created' => $createdCount, 'updated' => $updatedCount] = $this->pemilihService->syncFromUsers();

            cache()->forget('osis_dashboard_stats');

            return redirect()->route('admin.osis.pemilih.index')
                ->with('success', "Pemilih berhasil dibuat otomatis! Dibuat: {$createdCount}, Diupdate: {$updatedCount}");
        } catch (\Exception $e) {
            Log::error('Error generating pemilih from users: ' . $e->getMessage());
            return redirect()->route('admin.osis.pemilih.index')
                ->with('error', 'Terjadi kesalahan saat membuat pemilih: ' . $e->getMessage());
        }
    }

    /**
     * Show import form for pemilih.
     */
    public function importPemilih()
    {
        return view('osis.pemilih.import');
    }

    /**
     * Download template Excel for pemilih import.
     */
    public function downloadPemilihTemplate()
    {
        // Create sample data for template.
        // `nis` is optional: NIS for siswa / NIP for guru — required in practice for
        // public verification (POST /osis/verify) without login.
        $sampleData = [
            [
                'nama' => 'Ahmad Rizki',
                'nis' => '24001', // NIS untuk siswa (opsional, dipakai verifikasi publik)
                'email' => 'ahmad.rizki@email.com',
                'user_type' => 'siswa', // Keep user_type in pemilihs table for tracking
                'jenis_kelamin' => 'L',
                'kelas' => 'XII IPA 1',
                'status' => 'belum_memilih',
            ],
            [
                'nama' => 'Siti Nurhaliza',
                'nis' => '24002', // NIS untuk siswa (opsional, dipakai verifikasi publik)
                'email' => 'siti.nurhaliza@email.com',
                'user_type' => 'siswa', // Keep user_type in pemilihs table for tracking
                'jenis_kelamin' => 'P',
                'kelas' => 'XI IPS 2',
                'status' => 'belum_memilih',
            ],
            [
                'nama' => 'Dr. Budi Santoso, S.Pd',
                'nis' => '198703122010011003', // NIP untuk guru (wajib terisi agar bisa verifikasi publik)
                'email' => 'budi.santoso@email.com',
                'user_type' => 'guru', // Keep user_type in pemilihs table for tracking
                'jenis_kelamin' => 'L',
                'kelas' => 'Guru',
                'status' => 'belum_memilih',
            ],
            [
                'nama' => 'Rina Wulandari, S.Pd',
                'nis' => '199005152015032004', // NIP untuk guru (wajib terisi agar bisa verifikasi publik)
                'email' => 'rina.wulandari@email.com',
                'user_type' => 'guru', // Keep user_type in pemilihs table for tracking
                'jenis_kelamin' => 'P',
                'kelas' => 'Guru',
                'status' => 'belum_memilih',
            ],
        ];

        $templateExport = new class($sampleData) implements \Maatwebsite\Excel\Concerns\FromArray, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\WithColumnWidths {
            private $data;

            public function __construct($data)
            {
                $this->data = $data;
            }

            public function array(): array
            {
                return $this->data;
            }

            public function headings(): array
            {
                return [
                    'nama',
                    'nis',
                    'email',
                    'user_type',
                    'jenis_kelamin',
                    'kelas',
                    'status'
                ];
            }

            public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
            {
                // Kolom `nis` (B) harus bertipe teks. Sheet::close() memanggil
                // styles() SETELAH data ditulis, jadi sel contoh dipaksa jadi
                // teks eksplisit di sini: NIP 18 digit yang disimpan sebagai
                // angka (IEEE 754 double) tampil sebagai notasi ilmiah
                // (1,98703E+17) dan digit terakhirnya bisa berubah.
                $lastRow = count($this->data) + 1;
                for ($row = 2; $row <= $lastRow; $row++) {
                    $coordinate = 'B' . $row;
                    $value = $sheet->getCell($coordinate)->getValue();
                    if (is_scalar($value) && $value !== '') {
                        $sheet->getCell($coordinate)->setValueExplicit(
                            (string) $value,
                            \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                        );
                    }
                }

                return [
                    1 => ['font' => ['bold' => true]],
                    // Format Text (@) di seluruh kolom B — sel baru (baris yang
                    // diisi user) ikut menyimpan NIS/NIP sebagai teks sehingga
                    // 18 digit NIP tampil utuh, bukan notasi ilmiah.
                    'B1:B1048576' => ['numberFormat' => ['formatCode' => '@']],
                ];
            }

            public function columnWidths(): array
            {
                return [
                    'A' => 30, // nama
                    'B' => 22, // nis (NIS siswa / NIP guru)
                    'C' => 30, // email
                    'D' => 15, // user_type
                    'E' => 15, // jenis_kelamin
                    'F' => 25, // kelas
                    'G' => 12, // status
                ];
            }
        };

        return Excel::download($templateExport, 'template-import-pemilih.xlsx');
    }

    /**
     * Process pemilih import.
     */
    public function processPemilihImport(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            // Get file info for logging
            $file = $request->file('file');
            $fileName = $file->getClientOriginalName();
            $fileSize = $file->getSize();

            Log::info("Starting pemilih import process", [
                'file_name' => $fileName,
                'file_size' => $fileSize,
                'user_id' => Auth::id()
            ]);

            // Create import instance
            $import = new PemilihImport();

            // Import the file
            Excel::import($import, $file);

            // Get import results
            $importedCount = $import->getRowCount() ?? 0;
            $errors = $import->errors();
            $failures = $import->failures();

            Log::info("Pemilih import completed", [
                'imported_count' => $importedCount,
                'errors_count' => count($errors),
                'failures_count' => count($failures)
            ]);

            // Prepare success message with details
            $message = "Data pemilih berhasil diimpor!";
            $details = [];

            if ($importedCount > 0) {
                $details[] = "Berhasil mengimpor {$importedCount} pemilih";
            }

            if (count($failures) > 0) {
                $details[] = count($failures) . " pemilih gagal diimpor (cek log untuk detail)";
            }

            if (count($errors) > 0) {
                $details[] = count($errors) . " pemilih memiliki error validasi";
            }

            if (!empty($details)) {
                $message .= " (" . implode(', ', $details) . ")";
            }

            cache()->forget('osis_dashboard_stats');

            return redirect()->route('admin.osis.pemilih.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            Log::error("Pemilih import failed", [
                'error' => $e->getMessage(),
                'file' => $request->file('file')->getClientOriginalName(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat mengimpor data: ' . $e->getMessage());
        }
    }

    /**
     * Export pemilih data.
     */
    public function exportPemilih(Request $request)
    {
        $pemilihs = $this->pemilihService->exportQuery($request)->get();

        return Excel::download(new PemilihExport($pemilihs), 'pemilih-osis-' . date('Y-m-d') . '.xlsx');
    }

    /**
     * Export voting results to PDF.
     */
    public function exportVotingResultsPdf(Request $request)
    {
        // Fallback ke election aktif jika election_id tidak dikirim (URL langsung tanpa query param)
        $election = OsisElection::findOrFail($request->election_id ?? OsisElection::active()->value('id'));

        ['results' => $results, 'totalVoters' => $totalVoters, 'totalVoted' => $totalVoted, 'votePercentage' => $votePercentage] =
            $this->resultService->buildResultsForElection($election);

        $pdf = Pdf::loadView('osis.voting-results-pdf', compact('election', 'results', 'totalVoters', 'totalVoted', 'votePercentage'));
        $pdf->setPaper('a4', 'portrait');

        return $pdf->download('hasil-voting-osis-' . date('Y-m-d') . '.pdf');
    }

    /**
     * Export voting results to JSON.
     */
    public function exportVotingResultsJson(Request $request)
    {
        // Fallback ke election aktif jika election_id tidak dikirim (URL langsung tanpa query param)
        $election = OsisElection::findOrFail($request->election_id ?? OsisElection::active()->value('id'));

        ['results' => $results, 'totalVoters' => $totalVoters, 'totalVoted' => $totalVoted, 'votePercentage' => $votePercentage] =
            $this->resultService->buildResultsForElection($election);

        return response()->json([
            'success' => true,
            'election' => [
                'id' => $election->id,
                'title' => $election->title,
                'year' => $election->start_date?->format('Y'),
                'status' => $election->status,
            ],
            'statistics' => [
                'total_voters' => $totalVoters,
                'total_voted' => $totalVoted,
                'vote_percentage' => $votePercentage,
            ],
            'results' => $results->map(function (Calon $calon) use ($totalVoted) {
                return [
                    'id' => $calon->id,
                    'nama' => $calon->full_candidate_name,
                    'nama_ketua' => $calon->nama_ketua,
                    'nama_wakil' => $calon->nama_wakil,
                    'jenis_pencalonan' => $calon->pencalonan_type_display,
                    'visi_misi' => $calon->visi_misi,
                    'program_kerja' => $calon->program_kerja,
                    'motivasi' => $calon->motivasi,
                    'total_votes' => $calon->votings_count,
                    'vote_percentage' => $totalVoted > 0 ? round(($calon->votings_count / $totalVoted) * 100, 2) : 0,
                ];
            }),
            'exported_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * Export voting results to XML.
     */
    public function exportVotingResultsXml(Request $request)
    {
        // Fallback ke election aktif jika election_id tidak dikirim (URL langsung tanpa query param)
        $election = OsisElection::findOrFail($request->election_id ?? OsisElection::active()->value('id'));

        ['results' => $results, 'totalVoters' => $totalVoters, 'totalVoted' => $totalVoted, 'votePercentage' => $votePercentage] =
            $this->resultService->buildResultsForElection($election);

        $xml = new \SimpleXMLElement('<voting_results/>');
        $xml->addAttribute('exported_at', now()->toIso8601String());

        $electionNode = $xml->addChild('election');
        $electionNode->addChild('id', $election->id);
        $electionNode->addChild('title', htmlspecialchars((string) $election->title));
        $electionNode->addChild('year', $election->start_date?->format('Y') ?? '');
        $electionNode->addChild('status', $election->status);

        $statsNode = $xml->addChild('statistics');
        $statsNode->addChild('total_voters', $totalVoters);
        $statsNode->addChild('total_voted', $totalVoted);
        $statsNode->addChild('vote_percentage', $votePercentage);

        $resultsNode = $xml->addChild('results');
        foreach ($results as $calon) {
            $calonNode = $resultsNode->addChild('candidate');
            $calonNode->addChild('id', $calon->id);
            $calonNode->addChild('nama', htmlspecialchars($calon->full_candidate_name));
            $calonNode->addChild('jenis_pencalonan', htmlspecialchars($calon->pencalonan_type_display));
            $calonNode->addChild('total_votes', $calon->votings_count);
        }

        return response($xml->asXML(), 200)
            ->header('Content-Type', 'application/xml')
            ->header('Content-Disposition', 'attachment; filename="hasil-voting-osis-' . date('Y-m-d') . '.xml"');
    }
}
