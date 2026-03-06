<?php

namespace Tests\Unit;

use App\Models\PromptTemplate;
use App\Services\openAIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenAIServicePromptLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_parses_remote_csv_with_multiline_prompts(): void
    {
        $csv = <<<'CSV'
act,prompt
"Role One","First line
Second line"
"Role Two","Prompt with ""quotes"" and comma, inside text"
CSV;

        Http::fake([
            'raw.githubusercontent.com/*' => Http::response($csv, 200),
        ]);

        $roles = app(openAIService::class)->fetchExternalPromptLibrary();

        $this->assertCount(2, $roles);
        $this->assertSame("First line\nSecond line", $roles['Role One']);
        $this->assertSame('Prompt with "quotes" and comma, inside text', $roles['Role Two']);
    }

    public function test_it_uses_local_fallback_when_remote_source_is_unavailable(): void
    {
        Http::fake([
            'raw.githubusercontent.com/*' => Http::response('', 500),
        ]);

        $roles = app(openAIService::class)->fetchExternalPromptLibrary();

        $this->assertNotEmpty($roles);
        $this->assertArrayHasKey('General Assistant', $roles);
    }

    public function test_it_returns_only_enabled_prompt_templates_for_chat_arena(): void
    {
        PromptTemplate::create([
            'name' => 'Enabled Prompt',
            'content' => 'Enabled content',
            'is_enabled' => true,
        ]);

        PromptTemplate::create([
            'name' => 'Disabled Prompt',
            'content' => 'Disabled content',
            'is_enabled' => false,
        ]);

        $roles = app(openAIService::class)->availableGPTRoles();

        $this->assertArrayHasKey('Enabled Prompt', $roles);
        $this->assertArrayNotHasKey('Disabled Prompt', $roles);
    }
}
