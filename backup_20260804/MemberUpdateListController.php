<?php

namespace App\Http\Controllers;

use App\Models\MemberUpdateSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use App\Models\Time;

class MemberUpdateListController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'reviewed'])],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $status = $filters['status'] ?? null;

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
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => MemberUpdateSubmission::count(),
            'pending' => MemberUpdateSubmission::where('status', 'pending')->count(),
            'reviewed' => MemberUpdateSubmission::where('status', 'reviewed')->count(),
        ];

        return $this->privateView('member-update-list.index', compact('submissions', 'summary', 'search', 'status'));
    }

    public function show(MemberUpdateSubmission $submission): Response
    {
        return $this->privateView('member-update-list.show', compact('submission'));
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
    private function validatedPayload1(Request $request): array
    {
        $validated = $request->validate([
            'member_number' => ['nullable', 'string', 'max:50'],
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'marital_status' => ['required', Rule::in(['single', 'married', 'widowed', 'divorced', 'other'])],
            'marriage_date' => ['nullable', 'date', 'before_or_equal:today'],
            'spouse_name' => ['nullable', 'string', 'max:255'],
            'has_children' => ['required', 'boolean'],
            'children' => ['nullable', 'array', 'max:15'],
            'children.*.full_name' => ['nullable', 'string', 'max:255'],
            'children.*.gender' => ['nullable', Rule::in(['male', 'female'])],
            'children.*.birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'children.*.status' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['pending', 'reviewed'])],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'marital_status.required' => 'Status pernikahan wajib dipilih.',
            'children.max' => 'Maksimal 15 data anak dapat disimpan.',
        ]);

        $hasChildren = (bool) $validated['has_children'];
        $maritalStatus = $validated['marital_status'];

        $children = collect($validated['children'] ?? [])
            ->map(function (array $child): array {
                return [
                    'full_name' => trim((string) ($child['full_name'] ?? '')),
                    'gender' => $child['gender'] ?? null,
                    'birth_date' => $child['birth_date'] ?? null,
                    'status' => trim((string) ($child['status'] ?? '')) ?: null,
                ];
            })
            ->filter(function (array $child): bool {
                return $child['full_name'] !== ''
                    || filled($child['gender'])
                    || filled($child['birth_date'])
                    || filled($child['status']);
            })
            ->values()
            ->all();

        if ($hasChildren && count($children) === 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'children' => 'Tambahkan minimal satu data anak atau pilih “Tidak memiliki anak”.',
            ]);
        }

        foreach ($children as $index => $child) {
            if ($child['full_name'] === '' || ! filled($child['gender']) || ! filled($child['birth_date'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "children.{$index}.full_name" => 'Lengkapi nama, jenis kelamin, dan tanggal lahir untuk setiap anak.',
                ]);
            }
        }

        return [
            'member_number' => trim((string) ($validated['member_number'] ?? '')) ?: null,
            'full_name' => trim($validated['full_name']),
            'phone' => $this->normalizePhone($validated['phone']),
            'birth_date' => $validated['birth_date'],
            'marital_status' => $maritalStatus,
            'marriage_date' => $maritalStatus === 'married' ? ($validated['marriage_date'] ?? null) : null,
            'spouse_name' => $maritalStatus === 'married'
                ? (trim((string) ($validated['spouse_name'] ?? '')) ?: null)
                : null,
            'has_children' => $hasChildren,
            'children' => $hasChildren ? $children : [],
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'status' => $validated['status'],
        ];
    }
    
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
    'tgl_nikah' => ['nullable','date','before_or_equal:today'],
    'nm_pasangan' => ['nullable','string','max:255'],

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

    private function privateView(string $view, array $data): Response
    {
        return response()
            ->view($view, $data)
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }
}
