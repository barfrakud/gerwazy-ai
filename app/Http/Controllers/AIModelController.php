<?php

namespace App\Http\Controllers;

use App\Models\AIModel;
use App\Services\openAIService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AIModelController extends Controller
{
    private const ALLOWED_MODEL_TYPES = [
        'Chat',
        'Transcription',
        'Image',
        'Video',
        'Audio',
        'Embedding',
        'Moderation',
        'Other',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $query = AIModel::query();

        $search = trim((string) $request->string('q'));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('purpose', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%");
            });
        }

        $status = (string) $request->string('status');
        if ($status === 'enabled') {
            $query->where('is_enabled', true);
        } elseif ($status === 'disabled') {
            $query->where('is_enabled', false);
        }

        $models = $query
            ->orderBy('name')
            ->orderBy('code')
            ->paginate(5)
            ->withQueryString();

        return view('models.index', [
            'models' => $models,
            'search' => $search,
            'status' => $status,
            'filteredCount' => $models->total(),
            'chatApprovedCount' => AIModel::query()->approved()->chat()->count(),
            'transcriptionApprovedCount' => AIModel::query()->approved()->transcription()->count(),
            'totalCount' => AIModel::query()->count(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('models.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255|unique:models,code',
            'type' => ['required', Rule::in(self::ALLOWED_MODEL_TYPES)],
            'is_enabled' => 'nullable|boolean',
            'input_cost' => 'required|numeric|min:0',
            'output_cost' => 'required|numeric|min:0',
            'cached_input_cost' => 'nullable|numeric|min:0',
            'audio_tokens_cost' => 'nullable|numeric|min:0',
            'purpose' => 'nullable|string',
        ]);

        $validated['is_enabled'] = (bool) ($validated['is_enabled'] ?? true);
        $validated['is_from_openai'] = false;
        $validated['is_available_in_api'] = false;
        $validated['last_synced_at'] = null;

        AIModel::create($validated);

        return redirect()->route('models.index')
            ->with('success', 'Model created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(AIModel $model): View
    {
        return view('models.show', compact('model'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AIModel $model): View
    {
        return view('models.edit', compact('model'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AIModel $model): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:255', Rule::unique('models')->ignore($model->id)],
            'type' => ['required', Rule::in(self::ALLOWED_MODEL_TYPES)],
            'is_enabled' => 'nullable|boolean',
            'input_cost' => 'required|numeric|min:0',
            'output_cost' => 'required|numeric|min:0',
            'cached_input_cost' => 'nullable|numeric|min:0',
            'audio_tokens_cost' => 'nullable|numeric|min:0',
            'purpose' => 'nullable|string',
        ]);

        $validated['is_enabled'] = (bool) ($validated['is_enabled'] ?? false);

        $model->update($validated);

        return redirect()->route('models.index')
            ->with('success', 'Model updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AIModel $model): RedirectResponse
    {
        $model->delete();

        return redirect()->route('models.index')
            ->with('success', 'Model deleted successfully.');
    }

    public function toggle(Request $request, AIModel $model): RedirectResponse
    {
        $model->update([
            'is_enabled' => ! $model->is_enabled,
        ]);

        return redirect()->route('models.index', $this->preservedIndexFilters($request))
            ->with('success', "Model {$model->name} is now ".($model->is_enabled ? 'enabled' : 'disabled').'.');
    }

    public function sync(openAIService $service): RedirectResponse
    {
        $result = $service->syncModelsFromOpenAI();

        if (($result['success'] ?? false) !== true) {
            return redirect()->route('models.index')
                ->with('error', $result['message'] ?? 'Model sync failed.');
        }

        return redirect()->route('models.index')
            ->with(
                'success',
                "Sync completed. Imported: {$result['created']}, updated: {$result['updated']}, unchanged: {$result['unchanged']}, disabled (not in API): {$result['disabled']}."
            );
    }

    private function preservedIndexFilters(Request $request): array
    {
        $query = [];

        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query['q'] = $search;
        }

        $status = trim((string) $request->input('status', ''));
        if (in_array($status, ['enabled', 'disabled'], true)) {
            $query['status'] = $status;
        }

        $page = (int) $request->input('page', 0);
        if ($page > 1) {
            $query['page'] = $page;
        }

        $scroll = (int) $request->input('scroll', -1);
        if ($scroll >= 0) {
            $query['scroll'] = $scroll;
        }

        return $query;
    }
}
