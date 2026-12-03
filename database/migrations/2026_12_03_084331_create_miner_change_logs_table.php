<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Audit log: one row per changed miner field. Rows outlive the miner and the user.
     */
    public function up(): void
    {
        Schema::create('miner_change_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('miner_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('field', 50);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('ip_address', 45);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['miner_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('miner_change_logs');
    }
};
