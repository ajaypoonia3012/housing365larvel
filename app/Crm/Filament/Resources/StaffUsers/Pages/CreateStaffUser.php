<?php

namespace App\Crm\Filament\Resources\StaffUsers\Pages;

use App\Crm\Filament\Resources\StaffUsers\StaffUserResource;
use App\Core\Access\StaffAccessService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateStaffUser extends CreateRecord
{
    protected static string $resource = StaffUserResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $accessMode = (string) ($data['access_mode'] ?? 'role_default');
        $permissions = $accessMode === 'custom'
            ? StaffUserResource::extractPermissionsFromData($data)
            : null;

        return app(StaffAccessService::class)->createEmployee(
            auth()->user(),
            [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'role' => $data['role'],
                'is_active' => $data['is_active'] ?? true,
                'password' => $data['password'] ?? null,
                'access_mode' => $accessMode,
                'permissions' => $permissions,
            ],
            (bool) ($data['send_invite'] ?? true)
        );
    }
}
