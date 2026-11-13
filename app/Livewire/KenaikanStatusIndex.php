<?php

namespace App\Livewire;

use App\Models\MemberProgression;
use App\Services\ChurchInsightsService;
use App\Services\MemberProgressionRules;
use App\Services\MemberProgressionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Halaman untuk pengurus: siapa saja yang sudah dinaikkan statusnya otomatis,
 * siapa yang tertahan karena data belum lengkap, siapa yang sudah naik tetapi
 * datanya masih perlu dilengkapi, dan rekomendasi kunjungan.
 */
class KenaikanStatusIndex extends Component
{
    use WithPagination;

    public string $filter = '';

    public function mount(): void
    {
        abort_unless($this->canView(), 403);
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function runNow(MemberProgressionService $progression): void
    {
        abort_unless(auth()->user()->hasRole('super_admin'), 403);

        $result = $progression->apply();
        $total = $result['newcomers_promoted'] + $result['sympathizers_promoted'];

        $this->resetPage();
        $this->dispatch('notify',
            message: $total > 0
                ? "Pemeriksaan selesai: {$result['newcomers_promoted']} pendatang menjadi Simpatisan, {$result['sympathizers_promoted']} simpatisan menjadi Jemaat Tetap."
                : 'Pemeriksaan selesai: belum ada yang memenuhi syarat kenaikan status.',
            type: 'success',
        );
    }

    public function render(MemberProgressionService $progression, ChurchInsightsService $insights): View
    {
        $user = auth()->user();
        $lastRun = $progression->lastRun();
        $isSuperAdmin = $user->hasRole('super_admin');

        return view('livewire.kenaikan-status-index', [
            'progressions' => MemberProgression::query()
                ->when($this->filter !== '', fn ($query) => $query->where('to_status', $this->filter))
                ->latest('promoted_at')
                ->latest('id')
                ->paginate(10),
            'totals' => MemberProgression::query()
                ->selectRaw('to_status, COUNT(*) AS total')
                ->groupBy('to_status')
                ->pluck('total', 'to_status'),
            'pending' => $progression->pendingIncompleteNewcomers(),
            'incompleteMembers' => $progression->promotedWithIncompleteData(),
            'visits' => $insights->visitRecommendationsFor($user),
            'lastRunAt' => $lastRun ? Carbon::parse($lastRun['at'])->locale('id') : null,
            'canRun' => $isSuperAdmin,
            'canEditNewcomer' => $isSuperAdmin || $user->can('update_new::commers'),
            'canEditMember' => $isSuperAdmin || $user->can('update_anggota'),
            'rules' => [
                'newcomerSessions' => MemberProgressionRules::NEWCOMER_PRESENT_SESSIONS,
                'newcomerWindow' => MemberProgressionRules::NEWCOMER_WINDOW_DAYS,
                'simpatisanSessions' => MemberProgressionRules::SIMPATISAN_PRESENT_SESSIONS,
                'simpatisanWindow' => MemberProgressionRules::SIMPATISAN_WINDOW_DAYS,
                'simpatisanAge' => MemberProgressionRules::SIMPATISAN_MINIMUM_AGE_DAYS,
                'absences' => MemberProgressionRules::INACTIVE_ABSENCE_SESSIONS,
                'absenceWindow' => MemberProgressionRules::INACTIVE_WINDOW_DAYS,
            ],
        ])->layout('components.admin-layout', ['title' => 'Kenaikan Status']);
    }

    private function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasRole('super_admin') || $user->can('view_any_anggota'));
    }
}
