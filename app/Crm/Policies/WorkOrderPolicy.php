<?php

namespace App\Crm\Policies;

use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\User;

class WorkOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasModulePermission('crm.work_orders') || $user->isOwner() || $user->isTenant();
    }

    public function view(User $user, WorkOrder $workOrder): bool
    {
        if ($user->isStaff()) {
            return $user->hasModulePermission('crm.work_orders');
        }

        $contact = $user->contact;
        if (! $contact) {
            return false;
        }

        if ($user->isOwner()) {
            return $contact->ownedProperties()->where('properties.id', $workOrder->property_id)->exists();
        }

        if ($user->isTenant()) {
            if ($workOrder->requested_by_contact_id === $contact->id) {
                return true;
            }

            return $workOrder->lease
                && $workOrder->lease->tenants()->where('crm_contacts.id', $contact->id)->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasModulePermission('crm.work_orders') || $user->isTenant() || $user->isOwner();
    }

    public function update(User $user, WorkOrder $workOrder): bool
    {
        return $user->isPropertyManagerOrAdmin() && $user->hasModulePermission('crm.work_orders');
    }

    public function approveEstimate(User $user, WorkOrder $workOrder): bool
    {
        if ($user->isBrokerOrAdmin() && $user->hasModulePermission('crm.work_orders')) {
            return true;
        }

        if ($user->isOwner() && $user->contact) {
            return $user->contact->ownedProperties()
                ->where('properties.id', $workOrder->property_id)
                ->exists();
        }

        return false;
    }
}
