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
        Schema::table('prompt_templates', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('name');
            $table->text('description')->nullable()->after('slug');
            $table->string('model')->nullable()->after('description');
            $table->string('color')->nullable()->after('model');
            $table->json('tools')->nullable()->after('color');
            $table->string('permission_mode')->nullable()->after('tools');
            $table->longText('raw_content')->nullable()->after('content');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prompt_templates', function (Blueprint $table) {
            $table->dropColumn([
                'slug',
                'description',
                'model',
                'color',
                'tools',
                'permission_mode',
                'raw_content',
            ]);
        });
    }
};
