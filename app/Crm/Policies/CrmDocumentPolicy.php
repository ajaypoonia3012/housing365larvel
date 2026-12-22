<?php

namespace App\Crm\Policies;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Crm\Contacts\Models\RentalApplication;
use App\Crm\Leasing\Models\WorkOrder;
use App\Core\Models\Property;
use App\Core\Models\User;

class CrmDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasModulePermission('crm.documents') || $user->isOwner() || $user->isTenant();
    }

    public function view(User $user, CrmDocument $document): bool
    {
        if ($user->isStaff()) {
            return $user->hasModulePermission('crm.documents');
        }

        if ($document->visibility === CrmDocument::VISIBILITY_STAFF_ONLY) {
            return false;
        }

        $contact = $user->contact;
        if (! $contact) {
            return false;
        }

        if ($user->isOwner() && in_array($document->visibility, [
            CrmDocument::VISIBILITY_OWNER_VISIBLE,
            CrmDocument::VISIBILITY_ALL_PARTIES,
        ], true)) {
            return $this->ownerCanAccessDocumentable($contact, $document);
        }

        if ($user->isTenant() && in_array($document->visibility, [
            CrmDocument::VISIBILITY_TENANT_VISIBLE,
            CrmDocument::VISIBILITY_ALL_PARTIES,
        ], true)) {
            return $this->tenantCanAccessDocumentable($contact, $document);
        }

        return false;
    }

    public function download(User $user, CrmDocument $document): bool
    {
        return $this->view($user, $document);
    }

    public function create(User $user): bool
    {
        return $user->hasModulePermission('crm.documents') || $user->isOwner() || $user->isTenant();
    }

    public function delete(User $user, CrmDocument $document): bool
    {
        return $user->isBrokerOrAdmin() && $user->hasModulePermission('crm.documents');
    }

    protected function ownerCanAccessDocumentable(CrmContact $ownerContact, CrmDocument $document): bool
    {
        $target = $document->documentable;
        if (! $target) {
            return false;
        }

        if ($target instanceof CrmContact) {
            return $target->id === $ownerContact->id;
        }

        if ($target instanceof OwnerStatement) {
            return $target->owner_contact_id === $ownerContact->id
                && in_array($target->status, [OwnerStatement::STATUS_PUBLISHED, OwnerStatement::STATUS_PAID], true);
        }

        $ownedPropertyIds = $ownerContact->ownedProperties()->pluck('properties.id')->all();

        if ($target instanceof Property) {
            return in_array($target->id, $ownedPropertyIds, true);
        }

        if ($target instanceof Lease || $target instanceof WorkOrder || $target instanceof CrmTransaction || $target instanceof RentalApplication) {
            return $target->property_id && in_array($target->property_id, $ownedPropertyIds, true);
        }

        return false;
    }

    protected function tenantCanAccessDocumentable(CrmContact $tenantContact, CrmDocument $document): bool
    {
        $target = $document->documentable;
        if (! $target) {
            return false;
        }

        if ($target instanceof CrmContact) {
            return $target->id === $tenantContact->id;
        }

        if ($target instanceof Lease) {
            return $target->tenants()->where('crm_contacts.id', $tenantContact->id)->exists();
        }

        if ($target instanceof RentalApplication) {
            return $target->applicant_contact_id === $tenantContact->id;
        }

        if ($target instanceof WorkOrder) {
            return $target->requested_by_contact_id === $tenantContact->id
                || ($target->lease && $target->lease->tenants()->where('crm_contacts.id', $tenantContact->id)->exists());
        }

        if ($target instanceof CrmTransaction) {
            return $target->primary_contact_id === $tenantContact->id
                || $target->parties()->where('contact_id', $tenantContact->id)->exists();
        }

        return false;
    }
}
