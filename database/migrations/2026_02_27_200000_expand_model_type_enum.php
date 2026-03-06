<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            $this->recreateSqliteModelsTableWithTypes([
                'Chat',
                'Transcription',
                'Image',
                'Video',
                'Audio',
                'Embedding',
                'Moderation',
                'Other',
            ]);

            return;
        }

        if ($driver !== 'mysql') {
            return;
        }

        DB::statement("
            ALTER TABLE models
            MODIFY COLUMN type ENUM(
                'Chat',
                'Transcription',
                'Image',
                'Video',
                'Audio',
                'Embedding',
                'Moderation',
                'Other'
            ) NOT NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            DB::table('models')
                ->whereNotIn('type', ['Chat', 'Transcription'])
                ->update(['type' => 'Chat']);

            $this->recreateSqliteModelsTableWithTypes([
                'Chat',
                'Transcription',
            ]);

            return;
        }

        if ($driver !== 'mysql') {
            return;
        }

        DB::table('models')
            ->whereNotIn('type', ['Chat', 'Transcription'])
            ->update(['type' => 'Chat']);

        DB::statement("
            ALTER TABLE models
            MODIFY COLUMN type ENUM('Chat', 'Transcription') NOT NULL
        ");
    }

    private function recreateSqliteModelsTableWithTypes(array $types): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('models_tmp', function (Blueprint $table) use ($types): void {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->enum('type', $types);
            $table->decimal('input_cost', 8, 5);
            $table->decimal('cached_input_cost', 8, 5)->nullable();
            $table->decimal('output_cost', 8, 5);
            $table->decimal('audio_tokens_cost', 8, 5)->nullable();
            $table->text('purpose')->nullable();
            $table->timestamps();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_from_openai')->default(false);
            $table->boolean('is_available_in_api')->default(false);
            $table->timestamp('last_synced_at')->nullable();
        });

        DB::statement('
            INSERT INTO models_tmp (
                id,
                name,
                code,
                type,
                input_cost,
                cached_input_cost,
                output_cost,
                audio_tokens_cost,
                purpose,
                created_at,
                updated_at,
                is_enabled,
                is_from_openai,
                is_available_in_api,
                last_synced_at
            )
            SELECT
                id,
                name,
                code,
                type,
                input_cost,
                cached_input_cost,
                output_cost,
                audio_tokens_cost,
                purpose,
                created_at,
                updated_at,
                is_enabled,
                is_from_openai,
                is_available_in_api,
                last_synced_at
            FROM models
        ');

        Schema::drop('models');
        Schema::rename('models_tmp', 'models');

        Schema::enableForeignKeyConstraints();
    }
};
