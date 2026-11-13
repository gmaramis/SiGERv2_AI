<?php

namespace App\Livewire;

use App\Models\Event;
use Livewire\Component;

class SettingCard extends Component
{
    public ?Event $event = null;
    public bool $eventNotFound = false;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasRole('super_admin') || $user->can('view_any_event')), 403);

        $eventId = request()->query('id');

        if ($eventId === null || $eventId === '') {
            return;
        }

        $validatedEventId = filter_var($eventId, FILTER_VALIDATE_INT);

        if ($validatedEventId === false) {
            $this->eventNotFound = true;

            return;
        }

        $this->event = Event::find($validatedEventId);
        $this->eventNotFound = $this->event === null;
    }

    public function render()
    {
        return view('livewire.setting-card');
    }
}
