<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('token_blacklists', function (Blueprint $table) {
            $table->id();
            $table->string('jti', 255)->unique(); 
            $table->uuid('user_id')->index();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index('expires_at'); 
        });

        // Audit log for all sensitive operations
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable();
            $table->string('action', 100)->index(); 
            $table->string('entity_type', 100)->nullable()->index();
            $table->uuid('entity_id')->nullable()->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('token_blacklists');
    }
};