<?php

namespace App\Portal\Filament\Pages\Auth;

use App\Crm\Contacts\Models\CrmContact;
use App\Core\Models\User;
use App\Core\Audit\CrmAuditService;
use Closure;
use Filament\Auth\Pages\Register;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use SensitiveParameter;

class PortalRegister extends Register
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getNameFormComponent(),
            $this->getEmailFormComponent(),
            $this->getAccountTypeFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
        ]);
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label(__('filament-panels::auth/pages/register.form.email.label'))
            ->email()
            ->required()
            ->maxLength(255)
            ->dehydrateStateUsing(fn (?string $state): string => strtolower(trim((string) $state)))
            ->rule(function (): Closure {
                return function (string $attribute, mixed $value, Closure $fail): void {
                    $normalized = strtolower(trim((string) $value));
                    if ($normalized === '') {
                        return;
                    }

                    $existingUser = User::whereRaw('LOWER(email) = ?', [$normalized])->exists();
                    $hasPendingInvite = CrmContact::whereRaw('LOWER(email) = ?', [$normalized])
                        ->whereNotNull('portal_invite_token')
                        ->where('portal_invite_expires_at', '>', now())
                        ->exists();

                    if ($existingUser) {
                        $fail($hasPendingInvite
                            ? 'An account and pending portal invitation already exist for this email. Use your invite link, sign in, or reset your password.'
                            : 'An account with this email already exists. Please sign in or use Forgot Password to reset access.');

                        return;
                    }

                    if ($hasPendingInvite) {
                        $fail('A portal activation invitation is already pending for this email. Please open the invitation link sent to your inbox to activate your account.');
                    }
                };
            });
    }

    protected function getAccountTypeFormComponent(): Component
    {
        return Select::make('account_type')
            ->label('Account Type')
            ->options([
                User::ROLE_TENANT => 'Tenant / Resident',
                User::ROLE_OWNER => 'Property Owner',
            ])
            ->default(User::ROLE_TENANT)
            ->in([User::ROLE_TENANT, User::ROLE_OWNER])
            ->required();
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label(__('filament-panels::auth/pages/register.form.password.label'))
            ->password()
            ->revealable()
            ->required()
            ->rule(Password::default()->min(8))
            ->showAllValidationMessages()
            ->dehydrateStateUsing(fn (#[SensitiveParameter] $state) => Hash::make($state))
            ->same('passwordConfirmation')
            ->autocomplete('new-password')
            ->validationAttribute(__('filament-panels::auth/pages/register.form.password.validation_attribute'));
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return TextInput::make('passwordConfirmation')
            ->label(__('filament-panels::auth/pages/register.form.password_confirmation.label'))
            ->password()
            ->revealable()
            ->required()
            ->autocomplete('new-password')
            ->dehydrated(false);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeRegister(#[SensitiveParameter] array $data): array
    {
        $data['email'] = strtolower(trim((string) ($data['email'] ?? '')));

        $requestedType = (string) ($data['account_type'] ?? User::ROLE_TENANT);
        unset($data['account_type']);

        // Strictly constrain self-service signups to portal roles.
        $data['role'] = in_array($requestedType, [User::ROLE_TENANT, User::ROLE_OWNER], true)
            ? $requestedType
            : User::ROLE_TENANT;
        $data['is_active'] = true;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        return DB::transaction(function () use ($data): User {
            /** @var User $user */
            $user = User::create($data);

            $contactType = $user->role === User::ROLE_OWNER
                ? CrmContact::TYPE_OWNER
                : CrmContact::TYPE_TENANT;

            $normalizedEmail = strtolower(trim((string) $user->email));
            $nameParts = preg_split('/\s+/', trim((string) $user->name), 2) ?: [];
            $firstName = $nameParts[0] ?: $user->name;
            $lastName = $nameParts[1] ?? null;

            // Only match active (non-soft-deleted), unlinked contacts matching the chosen portal role.
            // Never hijack a CrmContact already linked to another user_id.
            $existingContact = CrmContact::where('contact_type', $contactType)
                ->whereNull('user_id')
                ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($existingContact) {
                $existingContact->update([
                    'user_id' => $user->id,
                    'portal_invite_token' => null,
                    'portal_invite_expires_at' => null,
                ]);
            } else {
                CrmContact::create([
                    'user_id' => $user->id,
                    'contact_type' => $contactType,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $normalizedEmail,
                ]);
            }

            app(CrmAuditService::class)->log($user, $user, 'portal_self_registered', [], [
                'role' => $user->role,
                'email' => $user->email,
                'matched_existing_contact' => (bool) $existingContact,
            ]);

            return $user;
        });
    }
}
