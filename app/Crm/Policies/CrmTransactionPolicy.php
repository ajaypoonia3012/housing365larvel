<?php

namespace App\Crm\Policies;

use App\Crm\Transactions\Models\CrmTransaction;
use App\Core\Models\User;

class CrmTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasModulePermission('crm.transactions');
    }

    public function view(User $user, CrmTransaction $transaction): bool
    {
        if (! $user->hasModulePermission('crm.transactions')) {
            return false;
        }

        if ($user->isBrokerOrAdmin() || $user->isPropertyManagerOrAdmin() || $user->isAccountantOrAdmin()) {
            return true;
        }

        return $user->role === User::ROLE_AGENT && $transaction->lead_agent_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasModulePermission('crm.transactions');
    }

    public function update(User $user, CrmTransaction $transaction): bool
    {
        if (! $user->hasModulePermission('crm.transactions')) {
            return false;
        }

        if ($user->isBrokerOrAdmin() || $user->isPropertyManagerOrAdmin()) {
            return true;
        }

        return $user->role === User::ROLE_AGENT && $transaction->lead_agent_id === $user->id;
    }

    public function reviewCompliance(User $user, CrmTransaction $transaction): bool
    {
        if (! $user->hasModulePermission('crm.transactions_approve')) {
            return false;
        }

        if ($transaction->lead_agent_id === $user->id && $user->role !== User::ROLE_SUPER_ADMIN) {
            return false;
        }

        return true;
    }

    public function delete(User $user, CrmTransaction $transaction): bool
    {
        return $user->isBrokerOrAdmin() && $user->hasModulePermission('crm.transactions');
    }
}
