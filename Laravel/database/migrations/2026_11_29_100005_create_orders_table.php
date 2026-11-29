<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('screening_id')->constrained()->cascadeOnDelete();
            $table->foreignId('promo_code_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('pending'); // pending | paid | cancelled | expired
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        // A seat is unique among NOT cancelled tickets only, so a released seat can be sold again.
        // MySQL has no partial indexes: the generated column is 1 for active tickets and NULL
        // for cancelled ones, and NULL values never collide in a unique index.
        DB::statement("ALTER TABLE tickets ADD seat_lock TINYINT GENERATED ALWAYS AS (IF(status <> 'cancelled', 1, NULL)) STORED");
        Schema::table('tickets', function (Blueprint $table) {
            $table->unique(['screening_id', 'seat_row', 'seat_number', 'seat_lock'], 'tickets_active_seat_unique');
            $table->dropUnique(['screening_id', 'seat_row', 'seat_number']);
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->unique(['screening_id', 'seat_row', 'seat_number']);
            $table->dropUnique('tickets_active_seat_unique');
            $table->dropColumn('seat_lock');
            $table->dropConstrainedForeignId('order_id');
        });
        Schema::dropIfExists('orders');
    }
};
