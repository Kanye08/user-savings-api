<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Friend requests & friendship links
        Schema::create('friendships', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('requester_id');   
            $table->uuid('addressee_id');   
            $table->enum('status', ['pending', 'accepted', 'declined', 'blocked'])->default('pending')->index();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            // Prevent duplicate relationships in either direction
            $table->unique(['requester_id', 'addressee_id']);
            $table->foreign('requester_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('addressee_id')->references('id')->on('users')->cascadeOnDelete();

            $table->index(['addressee_id', 'status']);
            $table->index(['requester_id', 'status']);
        });

        // Invitations to join a group savings plan
        Schema::create('savings_invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_savings_id');
            $table->uuid('invited_by');                 
            $table->uuid('invited_user_id')->nullable(); 
            $table->string('invited_email', 255)->nullable(); 
            $table->enum('status', ['pending', 'accepted', 'declined', 'expired', 'cancelled'])->default('pending')->index();
            $table->string('token', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('responded_at')->nullable();
            $table->text('message')->nullable();
            $table->timestamps();

            $table->foreign('group_savings_id')->references('id')->on('group_savings')->cascadeOnDelete();
            $table->foreign('invited_by')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('invited_user_id')->references('id')->on('users')->nullOnDelete();

            $table->index(['invited_user_id', 'status']);
            $table->index(['invited_email', 'status']);
            $table->index(['group_savings_id', 'status']);
            $table->index('token');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_invitations');
        Schema::dropIfExists('friendships');
    }
};