<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMemberUpdateSubmissionRequest;
use App\Models\MemberUpdateSubmission;
use App\Models\Time;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MemberUpdateSubmissionController extends Controller
{
    public function create(): View
    {
        return view('member-update.create', [
            'today' => now()->toDateString(),
            'times' => Time::orderBy('nama_time')->get(),
        ]);
    }

    public function store(StoreMemberUpdateSubmissionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        unset($validated['website']);
        
        // Cegah pengajuan ganda yang masih menunggu diproses
        $pendingSubmission = MemberUpdateSubmission::query()
            ->where('phone', $validated['phone'])
            ->where('status', 'pending')
            ->exists();

        if ($pendingSubmission) {
            return back()
                ->withInput()
                ->with('duplicate_submission', true)
                ->withErrors([
                'phone' => 'Pengajuan pemutakhiran data dengan nomor WhatsApp ini masih sedang diproses oleh admin. Silakan menunggu hingga proses selesai sebelum mengirim pengajuan baru.',
                ]);
}

        $submission = DB::transaction(function () use ($validated, $request) {

            return MemberUpdateSubmission::create([

                // kode
                'submission_code' => $this->makeSubmissionCode(),

                // identitas
                'member_number' => $validated['member_number'] ?? null,

                'no_ktp' => $validated['no_ktp'] ?? null,
                
                'nama' => $validated['nama'],
                'full_name' => $validated['nama'],

                'jk' => $validated['jk'],

                'tempat_lahir' => $validated['tempat_lahir'],

                'birth_date' => $validated['birth_date'],

                'alamat' => $validated['alamat'],

                'phone' => $validated['phone'],

                'email' => $validated['email'] ?? null,

                // pekerjaan

                'pekerjaan' => $validated['pekerjaan'] ?? null,

                'pend_akhir' => $validated['pend_akhir'] ?? null,

                // TIME

                'is_time' => filled($validated['id_time'] ?? null)
                    ? 'Ya'
                    : 'Belum',

                'id_time' => $validated['id_time'] ?? null,

                // status jemaat

                'stat_anggota' => $validated['stat_anggota'],

                // baptisan

                'status_baptisan' => $validated['status_baptisan'],

                'tgl_baptisan' => $validated['tgl_baptisan'] ?? null,

                // nikah

                'marital_status' => $validated['marital_status'],

                'no_kk' => $validated['no_kk'] ?? null,
                
                'marriage_date' => $validated['tgl_nikah'] ?? null,

                'tgl_nikah' => $validated['tgl_nikah'] ?? null,

                'spouse_name' => $validated['nm_pasangan'] ?? null,

                'nm_pasangan' => $validated['nm_pasangan'] ?? null,

                // anak

                'has_children' => $validated['has_children'],

                'children' => $validated['children'] ?? [],

                // lain

                'notes' => $validated['notes'] ?? null,

                'privacy_consent' => true,

                'status' => 'pending',

                'ip_address' => $request->ip(),

                'user_agent' => Str::limit(
                    (string) $request->userAgent(),
                    1000,
                    ''
                ),

                'submitted_at' => now(),

            ]);
        });

        return redirect()->route(
            'member-update.success',
            $submission->submission_code
        );
    }

    public function success(string $submissionCode): View
    {
        return view(
            'member-update.success',
            compact('submissionCode')
        );
    }

    private function makeSubmissionCode(): string
    {
        do {

            $code =
                'JMT-' .
                now()->format('Ymd') .
                '-' .
                strtoupper(Str::random(7));

        } while (
            MemberUpdateSubmission::where(
                'submission_code',
                $code
            )->exists()
        );

        return $code;
    }
}