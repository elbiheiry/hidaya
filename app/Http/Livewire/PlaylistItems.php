<?php

namespace App\Http\Livewire;

use App\Enums\PlaylistModule;
use App\Models\Playlist;
use Illuminate\View\View;
use Livewire\Component;

class PlaylistItems extends Component
{
    public array $data = [];

    public ?Playlist $playlist;

    protected $listeners = ['itemDeleted'];

    public function mount(): void
    {
        if ($this->playlist) {
            foreach ($this->playlist->audio as $audio) {
                if ($audio->audio) {
                    $this->data[] = [
                        'module' => PlaylistModule::fromClass($audio->audio_type),
                        'reciter_id' => $audio->audio->reciter_id,
                        'item_id' => $audio->audio_id,
                    ];
                }
            }
        }
    }

    public function render(): View
    {
        return view('livewire.playlist-items');
    }

    public function addItem(): void
    {
        $this->data[] = [
            'module' => null,
            'reciter_id' => null,
            'item_id' => null,
        ];
    }

    public function itemDeleted($index): void
    {
        if (isset($this->data[$index])) {
            unset($this->data[$index]);
        }
    }

    protected function modules(): array
    {
        return [
            'DUA' => 'Dua',
            'ANASHEED' => 'Anasheed',
            'QURAN' => 'Quran',
            'QURAN_STREAMING' => 'Quran Streaming',
            'ATHKAR' => 'Athkar'
        ];
    }
}
