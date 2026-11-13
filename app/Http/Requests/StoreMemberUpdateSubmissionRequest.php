<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class StoreMemberUpdateSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $idTime = $this->input('id_time');

        $this->merge([
            'member_number'     => trim((string) $this->input('member_number')) ?: null,
            'nama'              => trim((string) $this->input('nama')),
            'tempat_lahir'      => trim((string) $this->input('tempat_lahir')),
            'alamat'            => trim((string) $this->input('alamat')),
            'email'             => trim((string) $this->input('email')) ?: null,
            'pekerjaan'         => trim((string) $this->input('pekerjaan')) ?: null,
            'nm_pasangan'       => trim((string) $this->input('nm_pasangan')) ?: null,
            'notes'             => trim((string) $this->input('notes')) ?: null,

            // otomatis
            'is_time' => filled($idTime) ? 'Ya' : 'Belum',

            // honeypot
            'website' => trim((string) $this->input('website')),
        ]);
    }

    public function rules(): array
    {
        return [

            // IDENTITAS
            'member_number' => ['nullable','string','max:50'],

            'no_ktp' => [
                'nullable',
                'digits:16',
                Rule::unique('anggota','no_ktp'),
            ],
            
            'nama' => [
                'required',
                'string',
                'max:255',
            ],

            'jk' => [
                'required',
                Rule::in(['Pria','Wanita']),
            ],

            'tempat_lahir' => [
                'required',
                'string',
                'max:100',
            ],

            'birth_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'alamat' => [
                'required',
                'string',
                'max:1000',
            ],

            'phone' => [
                'required',
                'string',
                'min:9',
                'max:20',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            // PENDIDIKAN

            'pend_akhir' => [
                'nullable',
                Rule::in([
                    'SD',
                    'SMP',
                    'SMA/SMK',
                    'S-1',
                    'S-2',
                    'S-3',
                ]),
            ],

            'pekerjaan' => [
                'nullable',
                'string',
                'max:150',
            ],

            // STATUS JEMAAT

            'stat_anggota' => [
                'required',
                Rule::in([
                    'Jemaat Tetap',
                    'Simpatisan',
                ]),
            ],

            // TIME

            'id_time' => [
                'nullable',
                'exists:time,id',
            ],

            // BAPTISAN

            'status_baptisan' => [
                'required',
                Rule::in([
                    'Sudah',
                    'Belum',
                ]),
            ],

            'tgl_baptisan' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            // NIKAH

            'marital_status' => [
                'required',
                Rule::in([
                    'Single',
                    'Menikah',
                    'Duda/Janda',
                ]),
            ],
            
            'no_kk' => [
                'nullable',
                'string',
                'max:30',
            ],

            'tgl_nikah' => [
                Rule::requiredIf(
                  fn() => $this->input('marital_status') === "Menikah"  
                ),
                'date',
                'before_or_equal:today',
            ],

            'nm_pasangan' => [
                Rule::requiredIf(
                  fn() => $this->input('marital_status') === "Menikah"  
                ),
                'nullable',
                'string',
                'max:255',
            ],

            // ANAK

            'has_children' => [
                'required',
                'boolean',
            ],

            'children' => [
                'nullable',
                'array',
                'max:6',
            ],

            'children.*' => [
                'nullable',
                'string',
                'max:255',
            ],

            // LAINNYA

            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'privacy_consent' => [
                'accepted',
            ],

            'website' => [
                'nullable',
                'max:0',
            ],

        ];
    }

    public function attributes(): array
    {
        return [

            'member_number' => 'Nomor Jemaat',
            'nama' => 'Nama Lengkap',
            'jk' => 'Jenis Kelamin',
            'tempat_lahir' => 'Tempat Lahir',
            'birth_date' => 'Tanggal Lahir',
            'alamat' => 'Alamat',
            'phone' => 'Nomor HP',
            'email' => 'Email',
            'pend_akhir' => 'Pendidikan',
            'pekerjaan' => 'Pekerjaan',
            'stat_anggota' => 'Status Jemaat',
            'id_time' => 'TIME',
            'status_baptisan' => 'Status Baptisan',
            'tgl_baptisan' => 'Tanggal Baptisan',
            'marital_status' => 'Status Pernikahan',
            'tgl_nikah' => 'Tanggal Pernikahan',
            'nm_pasangan' => 'Nama Pasangan',
            'children' => 'Data Anak',
            'notes' => 'Catatan',
            'privacy_consent' => 'Persetujuan',

        ];
    }
}