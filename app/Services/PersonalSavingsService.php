<?php

namespace App\Services;

use App\Models\PersonalSavings;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Traits\AuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class PersonalSavingsService
{
    use AuditLogger;

    /**
     * List paginated personal savings for the given user.
     */
    public function list(User $user, array $filters = []): LengthAwarePaginator
    {
        $query = $user->personalSavings()
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(isset($filters['currency']), fn ($q) => $q->where('currency', $filters['currency']))
            ->orderByDesc('created_at');

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Create a new personal savings plan.
     */
    public function create(User $user, array $data): PersonalSavings
    {
        $savings = $user->personalSavings()->create([
            'title'               => $data['title'],
            'description'         => $data['description'] ?? null,
            'target_amount'       => $data['target_amount'],
            'currency'            => $data['currency'] ?? 'NGN',
            'frequency'           => $data['frequency'],
            'contribution_amount' => $data['contribution_amount'] ?? null,
            'start_date'          => $data['start_date'],
            'target_date'         => $data['target_date'] ?? null,
            'auto_save'           => $data['auto_save'] ?? false,
        ]);

        $this->log('savings.personal.created', $user, null, ['savings_id' => $savings->id]);

        return $savings;
    }

    /**
     * Get a specific savings plan (ownership enforced at policy level).
     */
    public function findForUser(User $user, string $id): PersonalSavings
    {
        return $user->personalSavings()
            ->where('id', $id)
            ->firstOrFail();
    }

    /**
     * Update a personal savings plan.
     */
    public function update(User $user, PersonalSavings $savings, array $data): PersonalSavings
    {
        $old = $savings->toArray();

        // Completed/cancelled savings cannot be edited
        if (in_array($savings->status, ['completed', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'status' => ['Cannot update a ' . $savings->status . ' savings plan.'],
            ]);
        }

        $savings->update(array_filter([
            'title'               => $data['title'] ?? null,
            'description'         => $data['description'] ?? null,
            'target_amount'       => $data['target_amount'] ?? null,
            'frequency'           => $data['frequency'] ?? null,
            'contribution_amount' => $data['contribution_amount'] ?? null,
            'target_date'         => $data['target_date'] ?? null,
            'auto_save'           => isset($data['auto_save']) ? (bool) $data['auto_save'] : null,
        ], fn ($v) => ! is_null($v)));

        $this->log('savings.personal.updated', $user, $old, $savings->fresh()->toArray());

        return $savings->fresh();
    }

    /**
     * Soft-delete a savings plan.
     */
    public function delete(User $user, PersonalSavings $savings): void
    {
        if ($savings->status === 'active' && $savings->current_amount > 0) {
            throw ValidationException::withMessages([
                'savings' => ['Cannot delete an active savings plan with balance. Withdraw funds first.'],
            ]);
        }

        $savings->delete();
        $this->log('savings.personal.deleted', $user, null, ['savings_id' => $savings->id]);
    }

    /**
     * Deposit funds into a personal savings plan.
     */
    public function deposit(User $user, PersonalSavings $savings, array $data): SavingsTransaction
    {
        if ($savings->status !== 'active') {
            throw ValidationException::withMessages([
                'status' => ['Can only deposit into an active savings plan.'],
            ]);
        }

        $amount = (float) $data['amount'];

        $transaction = SavingsTransaction::create([
            'user_id'             => $user->id,
            'personal_savings_id' => $savings->id,
            'type'                => 'deposit',
            'amount'              => $amount,
            'currency'            => $savings->currency,
            'status'              => 'success',
            'payment_channel'     => $data['payment_channel'] ?? 'manual',
            'note'                => $data['note'] ?? null,
        ]);

        // Update running balance
        $savings->increment('current_amount', $amount);
        $savings->refresh();

        // Auto-complete when target is reached
        if ($savings->current_amount >= $savings->target_amount) {
            $savings->update(['status' => 'completed', 'completed_at' => now()->toDateString()]);
        }

        $this->log('savings.personal.deposit', $user, null, ['savings_id' => $savings->id, 'amount' => $amount]);

        return $transaction->load('personalSavings');
    }
}