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
        Schema::table('subjects', function (Blueprint $table) {
            $table->string('major')->nullable()->after('faculty')->index();
            $table->string('education_form')->nullable()->after('major')->index();
            $table->unsignedTinyInteger('course')->nullable()->after('education_form')->index();
            $table->unique(['name', 'major', 'education_form', 'course'], 'subjects_catalog_unique');
            $table->index(['major', 'education_form', 'course'], 'subjects_catalog_lookup_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropUnique('subjects_catalog_unique');
            $table->dropIndex('subjects_catalog_lookup_index');
            $table->dropIndex(['major']);
            $table->dropIndex(['education_form']);
            $table->dropIndex(['course']);
            $table->dropColumn(['major', 'education_form', 'course']);
        });
    }
};
