<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_settings', function (Blueprint $table) {
            $table->id();
            $table->string('cafe_name')->default('Rak Cafe');
            $table->string('cafe_subtitle')->nullable()->default('Cafe & Breakfast House');
            $table->string('primary_color', 20)->default('#b45309');
            $table->string('accent_color', 20)->default('#78350f');
            $table->string('currency', 16)->default('ETB');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_settings');
    }
};
