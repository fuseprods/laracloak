<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credential_delegations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credential_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('destination');
            $table->char('destination_hash', 64);
            $table->string('method', 4);
            $table->unique(['credential_id', 'user_id', 'destination_hash', 'method'], 'credential_delegations_identity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credential_delegations');
    }
};
