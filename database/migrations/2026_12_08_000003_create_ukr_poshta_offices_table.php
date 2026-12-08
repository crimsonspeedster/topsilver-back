<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ukr_poshta_offices', function (Blueprint $table) {
            $table->id();
            $table->string('ref')->unique();
            $table->string('region_ref')->index();
            $table->string('city_ref')->index();
            $table->string('postcode', 10)->nullable()->index();
            $table->string('techindex', 20)->nullable();
            $table->string('name')->nullable();
            $table->text('full_name')->nullable();
            $table->string('type')->nullable();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('lock_code')->nullable();
            $table->json('payload')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ukr_poshta_offices');
    }
};
