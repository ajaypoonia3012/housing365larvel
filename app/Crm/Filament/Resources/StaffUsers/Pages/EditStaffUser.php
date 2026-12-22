<?php

namespace App\Crm\Filament\Resources\StaffUsers\Pages;

use App\Crm\Filament\Resources\StaffUsers\StaffUserResource;
use App\Core\Models\User;
use App\Core\Access\StaffAccessService;
use App\Core\Access\ModulePermissionRegistry;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EditStaffUser extends EditRecord
{
    protected static string $resource = StaffUserResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $record */
        $record = $this->getRecord();

        $data['access_mode'] = $record->permissions === null ? 'role_default' : 'custom';

        $effective = $record->permissions === null
            ? ModulePermissionRegistry::defaultPermissionsForRole((string) $record->role)
            : ModulePermissionRegistry::sanitize((array) $record->permissions);

        return array_merge($data, StaffUserResource::fillPermissionGroupFields($effective));
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $record */
        $accessMode = (string) ($data['access_mode'] ?? 'role_default');
        $permissions = $accessMode === 'custom'
            ? StaffUserResource::extractPermissionsFromData($data)
            : null;

        return app(StaffAccessService::class)->updateEmployeeAccess(
            auth()->user(),
            $record,
            [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'role' => $data['role'],
                'is_active' => $data['is_active'] ?? $record->is_active,
                'password' => $data['password'] ?? null,
                'access_mode' => $accessMode,
                'permissions' => $permissions,
            ]
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendInvite')
                ->label('Send Password Setup Invite')
                ->icon(Heroicon::Envelope)
                ->color('info')
                ->requiresConfirmation()
                ->visible(function (): bool {
                    $actor = auth()->user();
                    $record = $this->getRecord();

                    return $actor instanceof User
                        && $record instanceof User
                        && ($record->is_active ?? true)
                        && app(StaffAccessService::class)->canManageTarget($actor, $record);
                })
                ->action(function (StaffAccessService $service): void {
                    /** @var User $record */
                    $record = $this->getRecord();
                    $service->sendPasswordSetupInvite(auth()->user(), $record);
                    Notification::make()->title("Invite sent to {$record->email}")->success()->send();
                }),

            Action::make('deactivate')
                ->label('Deactivate Employee')
                ->icon(Heroicon::NoSymbol)
                ->color('danger')
                ->form([
                    Textarea::make('reason')
                        ->label('Offboarding Reason (Audit Log)')
                        ->rows(2)
                        ->maxLength(500),
                ])
                ->requiresConfirmation()
                ->visible(function (): bool {
                    $actor = auth()->user();
                    $record = $this->getRecord();

                    return $actor instanceof User
                        && $record instanceof User
                        && ($record->is_active ?? true)
                        && $record->id !== $actor->id
                        && app(StaffAccessService::class)->canManageTarget($actor, $record);
                })
                ->action(function (array $data, StaffAccessService $service): void {
                    /** @var User $record */
                    $record = $this->getRecord();
                    $service->deactivateEmployee(auth()->user(), $record, $data['reason'] ?? null);
                    Notification::make()->title("{$record->name} deactivated")->warning()->send();
                    $this->redirect(StaffUserResource::getUrl('index'));
                }),

            Action::make('reactivate')
                ->label('Reactivate Employee')
                ->icon(Heroicon::CheckCircle)
                ->color('success')
                ->requiresConfirmation()
                ->visible(function (): bool {
                    $actor = auth()->user();
                    $record = $this->getRecord();

                    return $actor instanceof User
                        && $record instanceof User
                        && ! ($record->is_active ?? true)
                        && app(StaffAccessService::class)->canManageTarget($actor, $record);
                })
                ->action(function (StaffAccessService $service): void {
                    /** @var User $record */
                    $record = $this->getRecord();
                    $service->reactivateEmployee(auth()->user(), $record);
                    Notification::make()->title("{$record->name} reactivated")->success()->send();
                    $this->refreshFormData(['is_active']);
                }),
        ];
    }
}
