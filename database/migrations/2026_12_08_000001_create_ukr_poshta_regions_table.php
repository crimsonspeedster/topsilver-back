<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ukr_poshta_regions', function (Blueprint $table) {
            $table->id();
            $table->string('ref')->unique();
            $table->string('name_ua');
            $table->string('name_en')->nullable();
            $table->string('koatuu')->nullable();
            $table->string('katottg')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ukr_poshta_regions');
    }
};
