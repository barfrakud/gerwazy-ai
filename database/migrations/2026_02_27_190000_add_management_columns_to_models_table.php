<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('models', function (Blueprint $table): void {
            $table->boolean('is_enabled')
                ->default(true)
                ->after('type')
                ->comment('Whether the model is approved by admin for end-user selection');
            $table->boolean('is_from_openai')
                ->default(false)
                ->after('is_enabled');
            $table->boolean('is_available_in_api')
                ->default(false)
                ->after('is_from_openai');
            $table->timestamp('last_synced_at')
                ->nullable()
                ->after('is_available_in_api');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('models', function (Blueprint $table): void {
            $table->dropColumn([
                'is_enabled',
                'is_from_openai',
                'is_available_in_api',
                'last_synced_at',
            ]);
        });
    }
};
