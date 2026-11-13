<?php

namespace App\Http\Controllers;

use App\Models\MemberUpdateSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use App\Models\Time;
use App\Models\Anggota;
use App\Models\Baptisan;
use App\Models\Pernikahan;
use App\Models\Anak;
use Illuminate\Support\Facades\DB;

class MemberUpdateListController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'reviewed'])],
            'follow_up' => [
                'nullable',
                Rule::in([
                    'kk',
                    'baptisan',
                    'time',
                    'anak',
                ]),
            ],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $status = $filters['status'] ?? null;
        $followUp = $filters['follow_up'] ?? null;

        $submissions = MemberUpdateSubmission::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('member_number', 'like', "%{$search}%")
                        ->orWhere('submission_code', 'like', "%{$search}%");
                });
            })
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($followUp, function ($query) use ($followUp) {

                switch ($followUp) {

                    case 'kk':
                        $query->where('marital_status', 'Menikah')
                              ->where(function ($q) {
                                    $q->whereNull('no_kk')
                                    ->orWhere('no_kk', '');
                                });
                    break;

                    case 'baptisan':
                        $query->where('status_baptisan', 'Belum');
                    break;

                    case 'time':
                        $query->where('is_time', 'Belum');
                    break;

                    case 'anak':
                        $query->where('has_children', true);
                    break;
                }

            })
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
            
            $submissions->getCollection()->transform(function ($submission) {

            $submission->matches = $this->findMatchingMembers($submission);
        
            $submission->bestMatch = $submission->matches->first();
        
            return $submission;
        
            });

        $summary = [

            'total' => MemberUpdateSubmission::count(),
        
            'pending' => MemberUpdateSubmission::where(
                'status',
                'pending'
            )->count(),
        
            'reviewed' => MemberUpdateSubmission::where(
                'status',
                'reviewed'
            )->count(),
        
            'need_kk' => MemberUpdateSubmission::where(
                'marital_status',
                'Menikah'
            )
            ->where(function ($q) {
                $q->whereNull('no_kk')
                  ->orWhere('no_kk', '');
            })
            ->count(),
        
            'need_baptisan' => MemberUpdateSubmission::where(
                'status_baptisan',
                'Belum'
            )->count(),
        
            'need_time' => MemberUpdateSubmission::where(
                'is_time',
                'Belum'
            )->count(),
        
            'has_children' => MemberUpdateSubmission::where(
                'has_children',
                true
            )->count(),

        ];

        return $this->privateView('member-update-list.index', compact('submissions', 'summary', 'search', 'status','followUp'));
    }

    public function show(MemberUpdateSubmission $submission): Response
{
    $analysis = $this->buildAnalysis($submission);

    $conclusion = $this->buildConclusion($analysis);

    $submission->matches = $this->findMatchingMembers($submission);

    $submission->bestMatch = $submission->matches->first();

    $comparison = $submission->bestMatch
        ? app(\App\Services\MemberComparisonService::class)->compare(
            $submission,
            $submission->bestMatch['anggota']
        )
        : [];

    return $this->privateView(
        'member-update-list.show',
        compact(
            'submission',
            'analysis',
            'conclusion',
            'comparison'
        )
    );
}

    private function buildAnalysis(MemberUpdateSubmission $submission): array
    {
        $analysis = [];
    
        // Identitas
        $analysis[] = [
            'type' => 'success',
            'title' => 'Data Identitas',
            'message' => 'Data identitas telah lengkap.',
        ];
    
        // Nomor KK
        if (
            $submission->marital_status === 'Menikah' &&
            blank($submission->no_kk)
        ) {
            $analysis[] = [
                'type' => 'warning',
                'title' => 'Nomor KK',
                'message' => 'Nomor Kartu Keluarga belum diisi.',
            ];
        }
    
        // Baptisan
        if ($submission->status_baptisan === 'Belum') {
    
            $analysis[] = [
                'type' => 'info',
                'title' => 'Status Baptisan',
                'message' => 'Jemaat belum dibaptis.',
            ];
    
        } else {
    
            $analysis[] = [
                'type' => 'success',
                'title' => 'Status Baptisan',
                'message' => 'Data baptisan siap disinkronkan.',
            ];
    
        }
    
        // TIME
        if ($submission->is_time === 'Belum') {
    
            $analysis[] = [
                'type' => 'info',
                'title' => 'Komunitas TIME',
                'message' => 'Belum tergabung dalam komunitas TIME.',
            ];
    
        } else {
    
            $analysis[] = [
                'type' => 'success',
                'title' => 'Komunitas TIME',
                'message' => 'Data TIME siap disinkronkan.',
            ];
    
        }
    
        // Pernikahan
        if ($submission->marital_status === 'Menikah') {
    
            $analysis[] = [
                'type' => 'success',
                'title' => 'Data Pernikahan',
                'message' => 'Data pernikahan siap disinkronkan.',
            ];
    
        }
    
        // Anak
        if ($submission->has_children) {
    
            $jumlahAnak = count($submission->children ?? []);
    
            $analysis[] = [
                'type' => 'success',
                'title' => 'Data Anak',
                'message' => "{$jumlahAnak} data anak siap disinkronkan.",
            ];
    
        }
    
        return $analysis;
    }
    
    private function buildConclusion(array $analysis): array
    {
        $hasWarning = collect($analysis)
            ->contains(fn ($item) => $item['type'] === 'warning');
    
        $hasInfo = collect($analysis)
            ->contains(fn ($item) => $item['type'] === 'info');
    
        if ($hasWarning) {
    
            return [
                'type' => 'warning',
                'title' => 'Siap Diproses',
                'message' => 'Masih terdapat data yang perlu ditindaklanjuti.',
            ];
    
        }
    
        if ($hasInfo) {
    
            return [
                'type' => 'info',
                'title' => 'Perlu Pelayanan',
                'message' => 'Data dapat diproses, namun masih memerlukan tindak lanjut pelayanan.',
            ];
    
        }
    
        return [
            'type' => 'success',
            'title' => 'Siap Disinkronkan',
            'message' => 'Seluruh data telah lengkap dan siap disinkronkan.',
        ];
    }
    public function edit(MemberUpdateSubmission $submission): Response
    {
         $times = Time::orderBy('nama_time')->get();
    $today = now()->format('Y-m-d');

    return $this->privateView(
        'member-update-list.edit',
        compact(
            'submission',
            'times',
            'today'
        )
    );
    }

    public function update(Request $request, MemberUpdateSubmission $submission): RedirectResponse
    {
        $submission->update($this->validatedPayload($request));

        return redirect()
            ->route('member-update-list.show', $submission)
            ->with('status', 'Data jemaat berhasil diperbarui.');
    }
    
    public function syncUpdate(
    Request $request,
    MemberUpdateSubmission $submission
): RedirectResponse {

    // =========================================================
    // VALIDASI
    // =========================================================

    $validated = $request->validate([
        'anggota_id' => [
            'required',
            'integer',
            'exists:anggota,id',
        ],

        'selected_fields' => [
            'required',
            'array',
            'min:1',
        ],

        'selected_fields.*' => [
            'required',
            'string',
            Rule::in([
                // Anggota
                'no_ktp',
                'nama',
                'jk',
                'tempat_lahir',
                'tgl_lahir',
                'alamat',
                'phone',
                'email',
                'pekerjaan',
                'pend_akhir',
                'stat_anggota',
                'status_nikah',

                // TIME
                'is_time',
                'id_time',

                // Baptisan
                'status_baptisan',
                'tgl_baptis',

                // Pernikahan
                'no_kk',
                'nm_pasangan',
                'tgl_nikah',

                // Anak
                'nama_anak1',
                'nama_anak2',
                'nama_anak3',
                'nama_anak4',
                'nama_anak5',
                'nama_anak6',
            ]),
        ],
    ]);


    // =========================================================
    // JANGAN PROSES SUBMISSION YANG SUDAH REVIEWED
    // =========================================================

    if ($submission->status === 'reviewed') {

        return back()->with(
            'error',
            'Pengajuan ini sudah pernah diproses.'
        );
    }


    $anggota = Anggota::findOrFail(
        $validated['anggota_id']
    );

    $selectedFields = collect(
        $validated['selected_fields']
    )->unique()->values();


    // =========================================================
    // VALIDASI NO. KTP
    // =========================================================

    if (
        $selectedFields->contains('no_ktp') &&
        filled($submission->no_ktp)
    ) {

        $exists = Anggota::where(
            'no_ktp',
            $submission->no_ktp
        )
        ->where(
            'id',
            '!=',
            $anggota->id
        )
        ->exists();

        if ($exists) {

            return back()->with(
                'error',
                'Nomor KTP sudah terdaftar pada jemaat lain.'
            );
        }
    }


    // =========================================================
    // VALIDASI NOMOR TELEPON
    // =========================================================

    if (
        $selectedFields->contains('phone') &&
        filled($submission->phone)
    ) {

        $phone = $this->normalizePhone(
            $submission->phone
        );

        $exists = Anggota::where(
            'no_telp',
            $phone
        )
        ->where(
            'id',
            '!=',
            $anggota->id
        )
        ->exists();

        if ($exists) {

            return back()->with(
                'warning',
                'Nomor WhatsApp sudah digunakan oleh jemaat lain.'
            );
        }
    }


    // =========================================================
    // TRANSACTION
    // =========================================================

    DB::transaction(function () use (
        $submission,
        $anggota,
        $selectedFields
    ) {

        // =====================================================
        // DATA ANGGOTA
        // =====================================================

        foreach ($selectedFields as $field) {

            switch ($field) {

                case 'no_ktp':

                    $anggota->no_ktp =
                        $submission->no_ktp;

                    break;


                case 'nama':

                    $anggota->nama =
                        $submission->full_name;

                    break;


                case 'jk':

                    $anggota->jk =
                        $submission->jk;

                    break;


                case 'tempat_lahir':

                    $anggota->tempat_lahir =
                        $submission->tempat_lahir;

                    break;


                case 'tgl_lahir':

                    $anggota->tgl_lahir =
                        $submission->birth_date;

                    break;


                case 'alamat':

                    $anggota->alamat =
                        $submission->alamat;

                    break;


                case 'phone':

                    $anggota->no_telp =
                        $this->normalizePhone(
                            $submission->phone
                        );

                    break;


                case 'email':

                    $anggota->email =
                        $submission->email;

                    break;


                case 'pekerjaan':

                    $anggota->pekerjaan =
                        $submission->pekerjaan;

                    break;


                case 'pend_akhir':

                    $anggota->pend_akhir =
                        $submission->pend_akhir;

                    break;


                case 'stat_anggota':

                    $anggota->stat_anggota =
                        $submission->stat_anggota;

                    break;


                case 'status_nikah':

                    $anggota->status_nikah =
                        $submission->marital_status;

                    break;


                case 'is_time':

                    $anggota->is_time =
                        $submission->is_time;

                    break;


                case 'id_time':

                    $anggota->id_time =
                        $submission->id_time;

                    break;
            }
        }


        $anggota->save();


        // =====================================================
// BAPTISAN
// =====================================================

if (
    $selectedFields->contains('status_baptisan') ||
    $selectedFields->contains('tgl_baptis')
) {

    $baptisan = Baptisan::where(
        'id_anggota',
        $anggota->id
    )->first();


    // -----------------------------------------------------
    // Jika record baptisan SUDAH ADA
    // -----------------------------------------------------

    if ($baptisan) {

        // Status baptisan
        //
        // Untuk sementara status "Sudah/Belum"
        // hanya menjadi keputusan review.
        // Record baptisan tidak dibuat/dihapus otomatis.
        //

        if (
            $selectedFields->contains('tgl_baptis')
        ) {

            $baptisan->tgl_baptis =
                $submission->tgl_baptis;

            $baptisan->save();
        }
    }


    // -----------------------------------------------------
    // Jika record baptisan BELUM ADA
    // -----------------------------------------------------

    else {

        /*
         * Jangan membuat record Baptisan baru di sini.
         *
         * Tabel baptisan memiliki field wajib seperti
         * no_suratb yang belum tersedia dari submission.
         *
         * Jadi sinkronisasi tanggal hanya dilakukan
         * terhadap record baptisan yang sudah ada.
         */
    }
}


        // =====================================================
        // PERNIKAHAN
        // =====================================================

        $marriageFields = [
            'no_kk',
            'nm_pasangan',
            'tgl_nikah',
        ];


        if (
            $selectedFields
                ->intersect($marriageFields)
                ->isNotEmpty()
        ) {

            $pernikahan = Pernikahan::where(
                'id_anggota',
                $anggota->id
            )->first();


            /*
             * Jika belum ada record pernikahan,
             * buat record baru.
             */

            if (!$pernikahan) {

                $pernikahan = new Pernikahan();

                $pernikahan->id_anggota =
                    $anggota->id;
            }


            if (
                $selectedFields->contains('no_kk')
            ) {

                $pernikahan->no_kk =
                    $submission->no_kk;
            }


            if (
                $selectedFields->contains('nm_pasangan')
            ) {

                $pernikahan->nm_pasangan =
                    $submission->nm_pasangan;
            }


            if (
                $selectedFields->contains('tgl_nikah')
            ) {

                $pernikahan->tgl_nikah =
                    $submission->tgl_nikah;
            }


            $pernikahan->save();
        }


        // =====================================================
        // ANAK
        // =====================================================

        $childFields = [
            'nama_anak1',
            'nama_anak2',
            'nama_anak3',
            'nama_anak4',
            'nama_anak5',
            'nama_anak6',
        ];


        if (
            $selectedFields
                ->intersect($childFields)
                ->isNotEmpty()
        ) {

            $pernikahan = Pernikahan::where(
                'id_anggota',
                $anggota->id
            )->first();


            /*
             * Anak membutuhkan record Pernikahan.
             */

            if ($pernikahan) {

                $anak = Anak::firstOrNew([
                    'id_pernikahan' =>
                        $pernikahan->id,
                ]);


                $submittedChildren = collect(
                    $submission->children ?? []
                )
                ->map(
                    fn ($nama) =>
                        trim((string) $nama)
                )
                ->values()
                ->all();


                foreach ($selectedFields as $field) {

                    if (
                        !str_starts_with(
                            $field,
                            'nama_anak'
                        )
                    ) {
                        continue;
                    }


                    $nomor = (int) str_replace(
                        'nama_anak',
                        '',
                        $field
                    );


                    if (
                        $nomor < 1 ||
                        $nomor > 6
                    ) {
                        continue;
                    }


                    $anak->{'nama_anak' . $nomor} =
                        $submittedChildren[$nomor - 1]
                        ?? null;
                }


                $anak->save();
            }
        }


        // =====================================================
        // SELESAI
        // =====================================================

        $submission->status = 'reviewed';

        $submission->save();
    });


    // =========================================================
    // REDIRECT
    // =========================================================

    return redirect()
        ->route(
            'member-update-list.show',
            $submission
        )
        ->with(
            'success',
            'Data jemaat berhasil disinkronkan ke SIGER.'
        );
}
    
    public function syncCreate(MemberUpdateSubmission $submission): RedirectResponse
    {
        if ($submission->status === 'reviewed') {
           return back()->with('error', 'Pengajuan ini sudah pernah diproses.');
        }
        
        if (!empty($submission->no_ktp)) {
            if (Anggota::where('no_ktp', $submission->no_ktp)->exists()) {
                return back()->with('error', 'Nomor KTP sudah terdaftar sebagai jemaat.');
            }
        }
        
        if (Anggota::where('no_telp', $submission->phone)->exists()) {
            return back()->with('warning', 'Nomor WhatsApp sudah digunakan oleh jemaat lain. Silakan periksa kembali.');
        }


        DB::transaction(function () use ($submission) {

            $anggota = Anggota::create([

                'no_ktp'        => $submission->no_ktp,
                'nama'          => $submission->nama,
                'jk'            => $submission->jk,
                'tempat_lahir'  => $submission->tempat_lahir,
                'tgl_lahir'     => $submission->birth_date,
                'alamat'        => $submission->alamat,
                'no_telp'       => $submission->phone,
                'email'         => $submission->email,
                'pekerjaan'     => $submission->pekerjaan,
                'status_nikah'  => $submission->marital_status,
                'pend_akhir'    => $submission->pend_akhir,
                'is_time'       => $submission->is_time,
                'id_time'       => $submission->id_time,
                'stat_anggota'  => $submission->stat_anggota,
                'st_aktif'      => 1,

            ]);
            
            // =====================================
            // Sinkronikasi Baptisan
            // =====================================
            
            if ($submission->status_baptisan === 'Sudah') 
            {

                $baptisan = Baptisan::where('id_anggota', $anggota->id)->first();
                
                if ($baptisan && !empty($submission->tgl_baptis)) {
                    
                    $baptisan->tgl_baptis = $submission->tgl_baptis;
                    $baptisan->save();
                }
            }
            
            // ====================================
            // Sinkronikasi Pernikahan
            // ====================================
            
            if ($submission->marital_status === 'Menikah') {

                $pernikahan = Pernikahan::where('id_anggota', $anggota->id)->first();

                if ($pernikahan) {

                    // Nomor KK hanya diupdate jika diisi
                    if (!empty($submission->no_kk)) {
                        $pernikahan->no_kk = $submission->no_kk;
                    }

                    // Wajib diisi pada Member Update
                    $pernikahan->nm_pasangan = $submission->nm_pasangan;
                    $pernikahan->tgl_nikah   = $submission->tgl_nikah;

                    $pernikahan->save();
                }
            }
            
            // ====================================
            // Sinkronisasi Anak
            // ====================================

            if ($submission->has_children) {

            // Cari data pernikahan jemaat
            $pernikahan = Pernikahan::where(
                'id_anggota',
                $anggota->id
            )->first();

            // Anak hanya dapat disimpan jika data pernikahan ada
            if ($pernikahan) {
        
                // Ambil record anak atau buat object baru
                $anak = Anak::firstOrNew([
                    'id_pernikahan' => $pernikahan->id,
                ]);
        
                // ------------------------------------
                // Ambil data anak yang sudah ada
                // ------------------------------------
        
                $existingChildren = [];
        
                for ($i = 1; $i <= 6; $i++) {
        
                    $nama = $anak->{'nama_anak'.$i};
        
                    if (!empty($nama)) {
                        $existingChildren[] = trim($nama);
                    }
        
                }
        
                // ------------------------------------
                // Ambil data anak dari submission
                // ------------------------------------
        
                $submittedChildren = collect($submission->children ?? [])
                    ->map(fn ($nama) => trim($nama))
                    ->filter()
                    ->values()
                    ->all();
        
                // ------------------------------------
                // Merge + Hilangkan Duplikat
                // ------------------------------------
        
                $mergedChildren = collect($existingChildren)
                    ->merge($submittedChildren)
                    ->map(fn ($nama) => trim($nama))
                    ->filter()
                    ->unique(fn ($nama) => mb_strtolower($nama))
                    ->values()
                    ->take(6)
                    ->all();
        
                // ------------------------------------
                // Simpan kembali ke tabel anak
                // ------------------------------------
        
                for ($i = 1; $i <= 6; $i++) {
        
                    $anak->{'nama_anak'.$i} = $mergedChildren[$i - 1] ?? null;
        
                }
        
                $anak->save();
        
            }
        
        }

            return redirect()
            ->route('member-update-list.show', $submission)
            ->with('success', 'Jemaat baru berhasil ditambahkan.');

        }); 
    }

    public function destroy(MemberUpdateSubmission $submission): RedirectResponse
    {
        $name = $submission->full_name;
        $submission->delete();

        return redirect()
            ->route('member-update-list.index')
            ->with('status', "Pengajuan {$name} berhasil dihapus.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'selected' => ['required', 'array', 'min:1', 'max:500'],
            'selected.*' => ['required', 'integer', 'distinct', 'exists:member_update_submissions,id'],
        ], [
            'selected.required' => 'Pilih minimal satu data yang akan dihapus.',
            'selected.min' => 'Pilih minimal satu data yang akan dihapus.',
        ]);

        $deleted = MemberUpdateSubmission::query()
            ->whereIn('id', $validated['selected'])
            ->delete();

        return redirect()
            ->route('member-update-list.index')
            ->with('status', "{$deleted} data pengajuan berhasil dihapus.");
    }

    /**
     * Validasi khusus edit admin. Data lama tetap tersimpan di tabel pengajuan,
     * tetapi isinya dapat dikoreksi dari halaman daftar tanpa menyentuh tabel jemaat utama.
     */
    
    private function validatedPayload(Request $request): array
    {
        $validated = Validator::make($request->all(), [

    // IDENTITAS
    'member_number' => ['nullable','string','max:50'],
    'nama' => ['required','string','max:255'],
    'jk' => ['required', Rule::in(['Pria','Wanita'])],
    'tempat_lahir' => ['required','string','max:100'],
    'birth_date' => ['required','date','before_or_equal:today'],
    'alamat' => ['required','string','max:1000'],
    'phone' => ['required','string','min:9','max:20'],
    'email' => ['nullable','email','max:255'],

    // PENDIDIKAN
    'pend_akhir' => ['nullable', Rule::in(['SD','SMP','SMA/SMK','S-1','S-2','S-3'])],
    'pekerjaan' => ['nullable','string','max:150'],

    // STATUS JEMAAT
    'stat_anggota' => ['required', Rule::in(['Jemaat Tetap','Simpatisan'])],

    // TIME
    'id_time' => ['nullable','exists:time,id'],

    // BAPTISAN
    'status_baptisan' => ['required', Rule::in(['Sudah','Belum'])],
    'tgl_baptisan' => ['nullable','date','before_or_equal:today'],

    // NIKAH
    'marital_status' => ['required', Rule::in(['Single','Menikah','Duda/Janda'])],
    'no_kk' => ['nullable','string','max:30'],
    
    'tgl_nikah' => [
        Rule::requiredIf(fn () => $request->input('marital_status') === 'Menikah'),
    'nullable',
    'date',
    'before_or_equal:today',
],
    'nm_pasangan' => [
        Rule::requiredIf(fn () => $request->input('marital_status') === 'Menikah'),
    'nullable',
    'string',
    'max:255',
],

    // ANAK
    'has_children' => ['required','boolean'],
    'children' => ['nullable','array','max:6'],
    'children.*' => ['nullable','string','max:255'],

    // LAIN
    'notes' => ['nullable','string','max:1000'],
    'privacy_consent' => ['accepted'],

    

])->validate();

    return [

    // IDENTITAS
    'member_number' => $validated['member_number'] ?? null,

    'nama' => $validated['nama'],
    'full_name' => $validated['nama'],

    'jk' => $validated['jk'],

    'tempat_lahir' => $validated['tempat_lahir'],

    'birth_date' => $validated['birth_date'],

    'alamat' => $validated['alamat'],

    'phone' => $this->normalizePhone($validated['phone']),

    'email' => $validated['email'] ?? null,

    // PEKERJAAN
    'pekerjaan' => $validated['pekerjaan'] ?? null,

    'pend_akhir' => $validated['pend_akhir'] ?? null,

    // TIME
    'is_time' => filled($validated['id_time'] ?? null)
        ? 'Ya'
        : 'Belum',

    'id_time' => $validated['id_time'] ?? null,

    // STATUS JEMAAT
    'stat_anggota' => $validated['stat_anggota'],

    // BAPTISAN
    'status_baptisan' => $validated['status_baptisan'],

    'tgl_baptisan' => $validated['tgl_baptisan'] ?? null,

    // PERNIKAHAN
    'marital_status' => $validated['marital_status'],
    
    'no_kk' => $validated['no_kk'] ?? null,
 
    'tgl_nikah' => $validated['tgl_nikah'] ?? null,

    'marriage_date' => $validated['tgl_nikah'] ?? null,

    'nm_pasangan' => $validated['nm_pasangan'] ?? null,

    'spouse_name' => $validated['nm_pasangan'] ?? null,

    // ANAK
    'has_children' => $validated['has_children'],

    'children' => $validated['children'] ?? [],

    // LAIN
    'notes' => $validated['notes'] ?? null,

    'privacy_consent' => true,

    // STATUS ADMIN
    'status' => $request->route('submission')->status,

];
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9+]/', '', $phone) ?? '';

        if (str_starts_with($phone, '08')) {
            return '+62'.substr($phone, 1);
        }

        if (str_starts_with($phone, '62')) {
            return '+'.$phone;
        }

        return $phone;
    }
    
    private function findMatchingMembers(
    MemberUpdateSubmission $submission
): \Illuminate\Support\Collection {

    $candidates = Anggota::query()->get();

    $matches = collect();

    $submissionName = trim(
        (string) ($submission->full_name ?? $submission->nama ?? '')
    );

    /*
    |--------------------------------------------------------------------------
    | Normalisasi nama
    |--------------------------------------------------------------------------
    | Menghilangkan tanda baca, membuat lowercase,
    | dan merapikan spasi.
    */
    $normalizeName = function ($name): string {

        $name = mb_strtolower(trim((string) $name));

        $name = str_replace(
            ['.', ',', '-', '_', '/'],
            ' ',
            $name
        );

        $name = preg_replace('/\s+/', ' ', $name);

        return trim($name);
    };


    /*
    |--------------------------------------------------------------------------
    | Token nama
    |--------------------------------------------------------------------------
    */
    $nameTokens = function ($name) use ($normalizeName): array {

        $name = $normalizeName($name);

        if ($name === '') {
            return [];
        }

        return array_values(
            array_filter(
                preg_split('/\s+/', $name)
            )
        );
    };


    /*
    |--------------------------------------------------------------------------
    | Apakah token kedua merupakan inisial token pertama?
    |
    | David      → D
    | Paulus     → P
    | Meylanda   → M
    |--------------------------------------------------------------------------
    */
    $isInitialMatch = function (
        string $tokenA,
        string $tokenB
    ): bool {

        $tokenA = mb_strtolower($tokenA);
        $tokenB = mb_strtolower($tokenB);

        if ($tokenA === '' || $tokenB === '') {
            return false;
        }

        if (
            mb_strlen($tokenA) === 1 &&
            str_starts_with($tokenB, $tokenA)
        ) {
            return true;
        }

        if (
            mb_strlen($tokenB) === 1 &&
            str_starts_with($tokenA, $tokenB)
        ) {
            return true;
        }

        return false;
    };


    foreach ($candidates as $anggota) {

        $score = 0;

        $reasons = [];


        // =====================================================
        // NORMALISASI NAMA
        // =====================================================

        $anggotaName = trim(
            (string) $anggota->nama
        );

        $normalizedSubmission =
            $normalizeName($submissionName);

        $normalizedAnggota =
            $normalizeName($anggotaName);


        $submissionTokens =
            $nameTokens($submissionName);

        $anggotaTokens =
            $nameTokens($anggotaName);


        // =====================================================
        // NOMOR KTP
        // =====================================================

        if (
            !blank($submission->no_ktp) &&
            !blank($anggota->no_ktp) &&
            trim((string) $submission->no_ktp)
                === trim((string) $anggota->no_ktp)
        ) {

            $score += 100;

            $reasons[] = 'Nomor KTP sama';
        }


        // =====================================================
        // NOMOR HP
        // =====================================================

        if (
            !blank($submission->phone) &&
            !blank($anggota->no_telp) &&
            $this->normalizePhone(
                $submission->phone
            ) ===
            $this->normalizePhone(
                $anggota->no_telp
            )
        ) {

            $score += 80;

            $reasons[] = 'Nomor WhatsApp sama';
        }


        // =====================================================
        // KEMIRIPAN NAMA
        // =====================================================

        if (
            $normalizedSubmission !== '' &&
            $normalizedAnggota !== ''
        ) {

            // -------------------------------------------------
            // Nama persis
            // -------------------------------------------------

            if (
                $normalizedSubmission ===
                $normalizedAnggota
            ) {

                $score += 80;

                $reasons[] = 'Nama sama persis';
            }


            // -------------------------------------------------
            // Token nama
            // -------------------------------------------------

            $matchedTokens = 0;

            foreach ($submissionTokens as $submissionToken) {

                foreach ($anggotaTokens as $anggotaToken) {

                    if (
                        $submissionToken ===
                        $anggotaToken
                    ) {

                        $matchedTokens++;

                        break;
                    }


                    if (
                        $isInitialMatch(
                            $submissionToken,
                            $anggotaToken
                        )
                    ) {

                        $matchedTokens++;

                        break;
                    }
                }
            }


            $totalSubmissionTokens =
                count($submissionTokens);

            $totalAnggotaTokens =
                count($anggotaTokens);


            $maxTokens = max(
                $totalSubmissionTokens,
                $totalAnggotaTokens
            );


            if ($maxTokens > 0) {

                $tokenSimilarity =
                    $matchedTokens / $maxTokens;


                /*
                |--------------------------------------------------------------------------
                | Contoh:
                |
                | Glenn David Paulus Maramis
                | Glenn D P Maramis
                |
                | Glenn   = sama
                | David   = D
                | Paulus  = P
                | Maramis = sama
                |
                | 4/4 token cocok secara semantik.
                |--------------------------------------------------------------------------
                */

                if ($tokenSimilarity >= 0.75) {

                    $score += 75;

                    $reasons[] =
                        'Nama sangat mirip';
                }

                elseif ($tokenSimilarity >= 0.50) {

                    $score += 50;

                    $reasons[] =
                        'Nama cukup mirip';
                }

                elseif ($tokenSimilarity >= 0.25) {

                    $score += 30;

                    $reasons[] =
                        'Sebagian nama cocok';
                }
            }


            // -------------------------------------------------
            // Similarity Levenshtein
            // -------------------------------------------------

            similar_text(
                $normalizedSubmission,
                $normalizedAnggota,
                $percent
            );


            /*
            |--------------------------------------------------------------------------
            | Hanya gunakan similarity sebagai bonus.
            | Token matching tetap menjadi dasar utama.
            |--------------------------------------------------------------------------
            */

            if ($percent >= 85) {

                $score += 25;

                $reasons[] =
                    'Kemiripan nama ' .
                    round($percent) . '%';
            }

            elseif ($percent >= 70) {

                $score += 15;

                $reasons[] =
                    'Kemiripan nama ' .
                    round($percent) . '%';
            }

            elseif ($percent >= 55) {

                $score += 5;
            }
        }


        // =====================================================
        // TANGGAL LAHIR
        // =====================================================

        if (
            !blank($submission->birth_date) &&
            !blank($anggota->tgl_lahir) &&
            $submission->birth_date ==
            $anggota->tgl_lahir
        ) {

            $score += 20;

            $reasons[] =
                'Tanggal lahir sama';
        }


        // =====================================================
        // SIMPAN MATCH
        // =====================================================

        if ($score > 0) {

            $matches->push([
                'anggota' => $anggota,
                'score' => $score,
                'reasons' => array_values(
                    array_unique($reasons)
                ),
            ]);
        }
    }


    return $matches
        ->sortByDesc('score')
        ->values();
}

    private function privateView(string $view, array $data): Response
    {
        return response()
            ->view($view, $data)
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }
}
