<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ukr_poshta_cities', function (Blueprint $table) {
            $table->id();
            $table->string('ref')->unique();
            $table->string('region_ref')->index();
            $table->string('district_ref')->nullable()->index();
            $table->string('name_ua');
            $table->string('name_en')->nullable();
            $table->string('type_ua')->nullable();
            $table->string('short_type_ua')->nullable();
            $table->string('koatuu')->nullable();
            $table->string('katottg')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ukr_poshta_cities');
    }
};
