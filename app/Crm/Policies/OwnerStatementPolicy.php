<?php

namespace App\Crm\Policies;

use App\Crm\Accounting\Models\OwnerStatement;
use App\Core\Models\User;

class OwnerStatementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasModulePermission('crm.owner_statements') || $user->isOwner();
    }

    public function view(User $user, OwnerStatement $statement): bool
    {
        if ($user->isStaff()) {
            return $user->hasModulePermission('crm.owner_statements');
        }

        if ($user->isOwner() && $user->contact) {
            return $statement->owner_contact_id === $user->contact->id
                && in_array($statement->status, [OwnerStatement::STATUS_PUBLISHED, OwnerStatement::STATUS_PAID], true);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasModulePermission('crm.owner_statements');
    }

    public function update(User $user, OwnerStatement $statement): bool
    {
        return $user->hasModulePermission('crm.owner_statements');
    }

    public function publish(User $user, OwnerStatement $statement): bool
    {
        return $user->hasModulePermission('crm.owner_statements');
    }
}
