<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Group savings plans (e.g. ajo/esusu/thrift)
        Schema::create('group_savings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('created_by');             
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->decimal('target_amount', 15, 2);
            $table->decimal('contribution_per_member', 15, 2);
            $table->string('currency', 3)->default('NGN');
            $table->unsignedSmallInteger('max_members')->default(10);
            $table->enum('frequency', ['daily', 'weekly', 'bi_weekly', 'monthly'])->default('monthly');
            $table->enum('status', ['pending', 'active', 'paused', 'completed', 'cancelled'])->default('pending')->index();
            $table->date('start_date');
            $table->date('target_date')->nullable();
            $table->boolean('is_private')->default(false);
            $table->string('invite_code', 12)->unique()->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('created_by')->references('id')->on('users')->restrictOnDelete();

            $table->index(['created_by', 'status']);
            $table->index('invite_code');
        });

        // Pivot: group savings members
        Schema::create('group_savings_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_savings_id');
            $table->uuid('user_id');
            $table->enum('role', ['admin', 'member'])->default('member');
            $table->enum('status', ['active', 'removed', 'left'])->default('active')->index();
            $table->decimal('total_contributed', 15, 2)->default(0.00);
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();

            $table->unique(['group_savings_id', 'user_id']);
            $table->foreign('group_savings_id')->references('id')->on('group_savings')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            $table->index(['user_id', 'status']);
        });

        // Savings transactions (deposits/withdrawals)
        Schema::create('savings_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('personal_savings_id')->nullable();
            $table->uuid('group_savings_id')->nullable();
            $table->enum('type', ['deposit', 'withdrawal'])->index();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('NGN');
            $table->enum('status', ['pending', 'success', 'failed', 'reversed'])->default('pending')->index();
            $table->string('reference', 100)->unique();
            $table->string('payment_channel', 50)->nullable();
            $table->json('metadata')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('personal_savings_id')->references('id')->on('personal_savings')->nullOnDelete();
            $table->foreign('group_savings_id')->references('id')->on('group_savings')->nullOnDelete();

            $table->index(['user_id', 'created_at']);
            $table->index(['personal_savings_id', 'status']);
            $table->index(['group_savings_id', 'status']);
            $table->index('reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_transactions');
        Schema::dropIfExists('group_savings_members');
        Schema::dropIfExists('group_savings');
    }
};