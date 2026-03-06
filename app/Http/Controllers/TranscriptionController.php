<?php

namespace App\Http\Controllers;

use App\Models\AudioFile;
use App\Models\Transcription;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TranscriptionController extends Controller
{
    /**
     * Display details of the transcription
     *
     * @return \Illuminate\View\View
     */
    public function show(Transcription $transcription)
    {
        // Zabezpieczenie przed dostępem do transkrypcji innych użytkowników
        if ($transcription->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access');
        }

        // Pobierz powiązany plik audio
        $audioFile = $transcription->audioFile;

        return view('transcription.show', [
            'transcription' => $transcription,
            'audioFile' => $audioFile,
        ]);
    }

    /**
     * Remove the specified transcription from storage.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Transcription $transcription)
    {
        // Zabezpieczenie przed usunięciem transkrypcji innych użytkowników
        if ($transcription->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action');
        }

        // Usuń powiązany plik audio, jeśli istnieje
        if ($transcription->audioFile) {
            $transcription->audioFile->delete();
        }

        // Usuń transkrypcję
        $transcription->delete();

        // Przekieruj z powrotem do dashboardu z komunikatem sukcesu
        return redirect()->route('dashboard')->with('success', 'Transcription was deleted.');
    }

    /**
     * Serve the audio file with proper headers
     *
     * @param  AudioFile  $audioFile
     * @return StreamedResponse
     */
    public function serveAudio($id)
    {
        // Find the audio file
        $audioFile = AudioFile::findOrFail($id);

        // Check access permission (user must own the transcription)
        if ($audioFile->transcription->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access');
        }

        // Get the file path
        $path = $audioFile->path;

        // If file doesn't exist, abort
        if (! Storage::exists($path)) {
            abort(404, 'Audio file not found');
        }

        // Get file content
        $fileContent = Storage::get($path);

        // Set appropriate MIME type or fall back to a generic audio type
        $mime = $audioFile->mime_type;

        // Special handling for m4a files with potentially problematic MIME types
        if ($audioFile->extension === 'm4a') {
            // Use a more widely supported MIME type for m4a files
            $mime = 'audio/mp4';
        }

        // Force the response to be downloaded or played based on the browser's capabilities
        $headers = [
            'Content-Type' => $mime,
            'Content-Length' => Storage::size($path),
            'Accept-Ranges' => 'bytes',
        ];

        // Create a streamed response to handle large files
        return response()->stream(
            function () use ($fileContent) {
                echo $fileContent;
            },
            200,
            $headers
        );
    }
}
