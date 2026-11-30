<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('bridge_token_hash', 64)
                ->nullable()
                ->unique();

            $table->timestamp('bridge_expires_at')->nullable();
            $table->timestamp('bridge_paid_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['bridge_token_hash']);

            $table->dropColumn([
                'bridge_token_hash',
                'bridge_expires_at',
                'bridge_paid_at',
            ]);
        });
    }
};
