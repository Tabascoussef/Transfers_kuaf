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
            $table->dropUnique('subjects_catalog_unique');
            $table->unsignedTinyInteger('semester')->nullable()->after('course')->index();
            $table->unique(['name', 'major', 'education_form', 'course', 'semester'], 'subjects_catalog_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropUnique('subjects_catalog_unique');
            $table->dropColumn('semester');
            $table->unique(['name', 'major', 'education_form', 'course'], 'subjects_catalog_unique');
        });
    }
};
