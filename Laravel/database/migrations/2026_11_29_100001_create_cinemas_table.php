<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cinemas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('city', 100);
            $table->string('address');
            $table->string('phone', 20)->nullable();
            $table->time('opens_at')->default('09:00');
            $table->time('closes_at')->default('23:59');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['city', 'name']);
        });

        // Every hall belongs to a cinema; a hall name is unique only inside its cinema
        Schema::table('halls', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->foreignId('cinema_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->unique(['cinema_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('halls', function (Blueprint $table) {
            $table->dropForeign(['cinema_id']);
            $table->dropUnique(['cinema_id', 'name']);
            $table->dropColumn('cinema_id');
            $table->unique('name');
        });
        Schema::dropIfExists('cinemas');
    }
};
