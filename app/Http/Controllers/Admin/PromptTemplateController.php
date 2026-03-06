<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromptTemplate;
use App\Services\openAIService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PromptTemplateController extends Controller
{
    public function index(Request $request): View
    {
        $query = PromptTemplate::query()->orderBy('name');

        $search = trim((string) $request->string('q'));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('permission_mode', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $status = (string) $request->string('status');
        if ($status === 'enabled') {
            $query->where('is_enabled', true);
        } elseif ($status === 'disabled') {
            $query->where('is_enabled', false);
        }

        return view('admin.prompts.index', [
            'promptTemplates' => $query->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'enabledCount' => PromptTemplate::query()->where('is_enabled', true)->count(),
            'totalCount' => PromptTemplate::query()->count(),
        ]);
    }

    public function import(openAIService $service): RedirectResponse
    {
        $prompts = $service->fetchExternalPromptLibrary();

        if (empty($prompts)) {
            return redirect()
                ->route('admin.prompts.index')
                ->with('status', 'Import nie powiodl sie. Zrodlo promptow jest niedostepne.');
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($prompts as $name => $content) {
            $normalized = $this->normalizeImportedPrompt((string) $name, (string) $content);

            if ($normalized === null) {
                $skipped++;

                continue;
            }

            $template = PromptTemplate::query()->firstOrNew([
                'name' => $normalized['name'],
            ]);

            $isNew = ! $template->exists;
            if ($isNew) {
                $template->is_enabled = true;
                $created++;
            }

            $template->fill([
                'slug' => $normalized['slug'],
                'description' => $normalized['description'],
                'model' => $normalized['model'],
                'color' => $normalized['color'],
                'tools' => $normalized['tools'],
                'permission_mode' => $normalized['permission_mode'],
                'content' => $normalized['content'],
                'raw_content' => $normalized['raw_content'],
                'source' => (string) config('gerwazy.prompts_library_url'),
                'imported_at' => now(),
            ]);

            $wasChanged = $template->isDirty();
            $template->save();

            if (! $isNew && $wasChanged) {
                $updated++;
            }
        }

        $importedCount = count($prompts);
        $processedCount = max(0, $importedCount - $skipped);
        $unchanged = max(0, $processedCount - $created - $updated);

        return redirect()
            ->route('admin.prompts.index')
            ->with(
                'status',
                "Import zakonczony. Dodano: {$created}, zaktualizowano: {$updated}, bez zmian: {$unchanged}, pominieto: {$skipped}."
            );
    }

    public function edit(PromptTemplate $promptTemplate): View
    {
        return view('admin.prompts.edit', [
            'promptTemplate' => $promptTemplate,
        ]);
    }

    public function update(Request $request, PromptTemplate $promptTemplate): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:prompt_templates,name,'.$promptTemplate->id],
            'content' => ['required', 'string'],
            'is_enabled' => ['required', 'boolean'],
        ]);

        $promptTemplate->update([
            'name' => $validated['name'],
            'content' => $validated['content'],
            'raw_content' => $validated['content'],
            'slug' => $promptTemplate->slug ?: Str::slug($validated['name']),
            'is_enabled' => (bool) $validated['is_enabled'],
        ]);

        return redirect()
            ->route('admin.prompts.index')
            ->with('status', "Prompt '{$promptTemplate->name}' has been updated.");
    }

    public function toggle(PromptTemplate $promptTemplate): RedirectResponse
    {
        $promptTemplate->update([
            'is_enabled' => ! $promptTemplate->is_enabled,
        ]);

        return redirect()
            ->route('admin.prompts.index')
            ->with('status', "Prompt '{$promptTemplate->name}' is now ".($promptTemplate->is_enabled ? 'enabled' : 'disabled').'.');
    }

    private function normalizeImportedPrompt(string $name, string $content): ?array
    {
        $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');
        $content = trim($content);

        if ($name === '' || $content === '') {
            return null;
        }

        // Source CSV may contain malformed rows where prompt text leaks into name and content becomes "top/front".
        if (mb_strlen($name) > 255 && mb_strlen($content) <= 10) {
            Log::warning('Skipping malformed prompt row from external source', [
                'name_preview' => Str::limit($name, 120),
                'content_preview' => $content,
            ]);

            return null;
        }

        $parsed = $this->extractPromptMetadata($content);
        $slug = $parsed['slug'];

        if (mb_strlen($name) > 255) {
            $hash = substr(sha1($name), 0, 10);
            $name = Str::limit($name, 240, '')." [{$hash}]";
        }

        if ($slug === null || $slug === '') {
            $slug = Str::slug($name);
        }

        if ($slug !== null && mb_strlen($slug) > 255) {
            $slug = Str::limit($slug, 255, '');
        }

        return [
            'name' => $name,
            'slug' => $slug,
            'description' => $parsed['description'],
            'model' => $parsed['model'],
            'color' => $parsed['color'],
            'tools' => $parsed['tools'],
            'permission_mode' => $parsed['permission_mode'],
            'content' => $parsed['content'],
            'raw_content' => $parsed['raw_content'],
        ];
    }

    private function extractPromptMetadata(string $rawContent): array
    {
        $normalizedRawContent = trim($rawContent);

        $parsed = [
            'slug' => null,
            'description' => null,
            'model' => null,
            'color' => null,
            'tools' => null,
            'permission_mode' => null,
            'content' => $normalizedRawContent,
            'raw_content' => $normalizedRawContent,
        ];

        if (! preg_match('/\A---\R(.*?)\R---\R?(.*)\z/s', $normalizedRawContent, $matches)) {
            return $parsed;
        }

        $frontMatterLines = preg_split('/\R/', trim((string) $matches[1])) ?: [];
        $body = trim((string) $matches[2]);

        foreach ($frontMatterLines as $line) {
            $line = trim((string) $line);
            if ($line === '' || ! str_contains($line, ':')) {
                continue;
            }

            [$key, $value] = array_pad(explode(':', $line, 2), 2, null);
            $key = trim((string) $key);
            $value = trim((string) $value);
            $value = trim($value, " \t\n\r\0\x0B\"'");

            if ($value === '') {
                continue;
            }

            $decodedValue = str_replace(
                ['\n', '\"'],
                ["\n", '"'],
                $value
            );

            switch (Str::lower($key)) {
                case 'name':
                    $parsed['slug'] = $decodedValue;
                    break;
                case 'description':
                    $parsed['description'] = $decodedValue;
                    break;
                case 'model':
                    $parsed['model'] = $decodedValue;
                    break;
                case 'color':
                    $parsed['color'] = $decodedValue;
                    break;
                case 'tools':
                    $parsed['tools'] = collect(explode(',', $decodedValue))
                        ->map(static fn (string $tool): string => trim($tool))
                        ->filter(static fn (string $tool): bool => $tool !== '')
                        ->values()
                        ->all();
                    break;
                case 'permissionmode':
                    $parsed['permission_mode'] = $decodedValue;
                    break;
            }
        }

        $parsed['content'] = $body !== '' ? $body : $normalizedRawContent;

        return $parsed;
    }
}
