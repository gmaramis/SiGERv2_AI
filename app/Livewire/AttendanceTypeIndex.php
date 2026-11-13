<?php

namespace App\Livewire;

use App\Models\AttendanceType;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class AttendanceTypeIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', AttendanceType::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function generateQr(int $id): void
    {
        $record = AttendanceType::findOrFail($id);
        $this->authorize('update', $record);
        $qrcode = $record->qrcode;

        if (! $record->expired || now()->gte($record->expired) || ! File::exists(public_path('assets/qrcode/'.$qrcode.'.png'))) {
            $qrcode = 'DzBQwWQkYHP7Sk5Pt3nu5OAOimFbgdDAPo40peSdCJ7nGn297dyBu1kndlskBcRkXC8HUhOOQIBimgYKKcY2DXtQp2u5beXv5BoC-'.Str::random(100);
            $writer = new PngWriter();
            $result = $writer->write(QrCode::create($qrcode)->setEncoding(new Encoding('UTF-8'))->setErrorCorrectionLevel(ErrorCorrectionLevel::Low)->setSize(300)->setMargin(10)->setRoundBlockSizeMode(RoundBlockSizeMode::Margin)->setForegroundColor(new Color(0, 0, 0))->setBackgroundColor(new Color(255, 255, 255)));
            File::ensureDirectoryExists(public_path('assets/qrcode'));
            $result->saveToFile(public_path('assets/qrcode/'.$qrcode.'.png'));
            $record->update(['qrcode' => $qrcode, 'expired' => now()->addYear()]);
        }

        $this->redirect('/assets/qrcode/'.$qrcode.'.png', navigate: false);
    }

    public function delete(int $id): void
    {
        $record = AttendanceType::findOrFail($id);
        $this->authorize('delete', $record);
        if ($record->attendances()->exists()) {
            $this->addError('delete', 'Jenis absen sedang digunakan oleh data absensi.');
            return;
        }
        $record->delete(); $this->dispatch('notify', message: 'Data berhasil dihapus.', type: 'success');
    }

    public function render(): View
    {
        $attendanceTypes = AttendanceType::query()->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))->latest('id')->paginate(15);
        return view('livewire.attendance-type-index', compact('attendanceTypes'))->layout('components.admin-layout', ['title' => 'Jenis Absen']);
    }
}
