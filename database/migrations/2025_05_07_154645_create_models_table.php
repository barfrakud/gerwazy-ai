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
        Schema::create('models', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->enum('type', ['Chat', 'Transcription']);
            $table->decimal('input_cost', 8, 5)->comment('Cost per input token in USD');
            $table->decimal('cached_input_cost', 8, 5)->nullable()->comment('Cost per cached input token for Chat models');
            $table->decimal('output_cost', 8, 5)->comment('Cost per output token in USD');
            $table->decimal('audio_tokens_cost', 8, 5)->nullable()->comment('Cost per audio token for Transcription models');
            $table->text('purpose')->nullable()->comment('Description of the model');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('models');
    }
};
