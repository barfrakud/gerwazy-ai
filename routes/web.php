<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Admin\OpenAIDiagnosticsController;
use App\Http\Controllers\Admin\PromptTemplateController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\AIModelController;
use App\Http\Controllers\ChatBoxController;
use App\Http\Controllers\ProfileController;
use App\Models\ChatBox;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/up', function () {
    return response()->json([
        'status' => 'ok',
    ]);
})->name('health.up');

Route::get('/dashboard', function () {
    $chatboxes = ChatBox::whereUserId(Auth::id())->paginate(10);

    return view('dashboard', [
        'chatboxes' => $chatboxes,
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::delete('/chatbox/{chatbox}', [ChatBoxController::class, 'destroy'])->name('chatbox.destroy');
    Route::get('/chatbox/{chatbox?}', [ChatBoxController::class, 'index'])->name('chatbox');
    Route::middleware('can:manage-app-settings')->group(function () {
        Route::get('/models', [AIModelController::class, 'index'])->name('models.index');
        Route::post('/models/sync', [AIModelController::class, 'sync'])->name('models.sync');
        Route::patch('/models/{model}/toggle', [AIModelController::class, 'toggle'])->name('models.toggle');
        Route::get('/models/create', [AIModelController::class, 'create'])->name('models.create');
        Route::post('/models', [AIModelController::class, 'store'])->name('models.store');
        Route::get('/models/{model}', [AIModelController::class, 'show'])->name('models.show');
        Route::get('/models/{model}/edit', [AIModelController::class, 'edit'])->name('models.edit');
        Route::put('/models/{model}', [AIModelController::class, 'update'])->name('models.update');
        Route::delete('/models/{model}', [AIModelController::class, 'destroy'])->name('models.destroy');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/about', [AboutController::class, 'index'])->name('about');

    Route::get('/transcription', function () {
        return view('livewire.transcription-page-wrapper');
    })->name('transcription');

    Route::get('/transcription/{transcription}', [\App\Http\Controllers\TranscriptionController::class, 'show'])->name('transcription.show');
    Route::delete('/transcription/{transcription}', [\App\Http\Controllers\TranscriptionController::class, 'destroy'])->name('transcription.destroy');
    Route::get('/audio-file/{id}', [\App\Http\Controllers\TranscriptionController::class, 'serveAudio'])->name('audio.serve');

    Route::middleware('can:manage-app-settings')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::patch('/settings/users/{user}/approve', [SettingsController::class, 'approveUser'])->name('settings.users.approve');
        Route::get('/openai-diagnostics', [OpenAIDiagnosticsController::class, 'index'])->name('openai.diagnostics');

        Route::get('/prompts', [PromptTemplateController::class, 'index'])->name('prompts.index');
        Route::post('/prompts/import', [PromptTemplateController::class, 'import'])->name('prompts.import');
        Route::get('/prompts/{promptTemplate}/edit', [PromptTemplateController::class, 'edit'])->name('prompts.edit');
        Route::put('/prompts/{promptTemplate}', [PromptTemplateController::class, 'update'])->name('prompts.update');
        Route::patch('/prompts/{promptTemplate}/toggle', [PromptTemplateController::class, 'toggle'])->name('prompts.toggle');
    });
});

require __DIR__.'/auth.php';
