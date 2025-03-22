<?php

namespace App\Livewire;

use App\Models\Event;
use Livewire\Component;

class SettingCard extends Component
{

    public $event;

    public function mount(): void
    {
        $this->event = Event::find(request('id'));
        // $this->event = Event::find(1);
    }

    public function save()
    {
        dd($this->halaman_tt);
    }

    public function render()
    {
        return view('livewire.setting-card');
    }
}
