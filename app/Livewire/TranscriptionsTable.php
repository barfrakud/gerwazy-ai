<?php

namespace App\Livewire;

use App\Models\Transcription;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class TranscriptionsTable extends Component
{
    public $perPage = 10;

    public $transcriptionIdToDelete = null;

    public $confirmingDelete = false;

    protected $listeners = ['transcriptionAdded' => '$refresh'];

    public function confirmDelete($transcriptionId)
    {
        $this->transcriptionIdToDelete = $transcriptionId;
        $this->confirmingDelete = true;
        $this->dispatch('open-modal', 'confirm-delete');
    }

    public function deleteTranscription()
    {
        if ($this->transcriptionIdToDelete) {
            $transcription = Transcription::where('id', $this->transcriptionIdToDelete)
                ->where('user_id', Auth::id())
                ->first();

            if ($transcription) {
                // Usuń powiązany plik audio, jeśli istnieje
                if ($transcription->audioFile) {
                    $transcription->audioFile->delete();
                }

                // Usuń transkrypcję
                $transcription->delete();

                $this->dispatch('notify', [
                    'type' => 'success',
                    'message' => 'Transcription was deleted.',
                ]);
            }
        }

        $this->transcriptionIdToDelete = null;
        $this->confirmingDelete = false;
        $this->dispatch('close-modal', 'confirm-delete');
    }

    public function cancelDelete()
    {
        $this->transcriptionIdToDelete = null;
        $this->confirmingDelete = false;
        $this->dispatch('close-modal', 'confirm-delete');
    }

    public function render()
    {
        $transcriptions = Transcription::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate($this->perPage);

        return view('livewire.transcriptions-table', [
            'transcriptions' => $transcriptions,
        ]);
    }
}
