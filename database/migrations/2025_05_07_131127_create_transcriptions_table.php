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
        Schema::create('transcriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->text('text')->nullable();
            $table->string('language', 10);
            $table->string('model');
            $table->float('duration')->nullable()->comment('Duration in seconds');
            $table->unsignedInteger('word_count')->nullable();
            $table->unsignedInteger('character_count')->nullable();
            $table->float('cost')->nullable()->comment('Estimated cost in USD');
            $table->string('status')->default('completed');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transcriptions');
    }
};
