<?php

namespace App\Crm\Contacts\Services;

use App\Crm\Mailbox\Services\MailboxService;
use App\Core\Audit\CrmAuditService;
use App\Crm\Models\CrmActivity;
use App\Crm\Contacts\Models\CrmContact;
use App\Core\Models\User;
use App\Crm\Contacts\Notifications\PortalInviteNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PortalInviteService
{
    public function __construct(
        protected CrmAuditService $audit,
    ) {}

    public function sendInvite(CrmContact $contact, ?User $actor = null): string
    {
        if (blank($contact->email)) {
            throw new InvalidArgumentException('Contact must have an email address before sending a portal invite.');
        }

        $token = Str::random(64);
        $contact->update([
            'portal_invite_token' => $token,
            'portal_invited_at' => now(),
            'portal_invite_expires_at' => now()->addDays(7),
        ]);

        $inviteUrl = route('portal.invite.show', ['token' => $token]);

        Notification::route('mail', $contact->email)
            ->notify(new PortalInviteNotification($contact, $inviteUrl));

        app(MailboxService::class)->logSystemEmail(
            $contact->email,
            $contact->full_name,
            'Activate Your Housing365 Portal Access',
            "Hello {$contact->full_name},\n\nYou have been invited to access the Housing365 Self-Service Portal. Activate your account here: {$inviteUrl}",
            ['contact_id' => $contact->id],
            $actor
        );

        $this->audit->log($actor, $contact, 'portal_invite_sent', [], ['email' => $contact->email]);

        return $inviteUrl;
    }

    public function acceptInvite(string $token, string $password): User
    {
        $contact = CrmContact::where('portal_invite_token', $token)
            ->where('portal_invite_expires_at', '>', now())
            ->firstOrFail();

        return DB::transaction(function () use ($contact, $password): User {
            $portalRole = $contact->contact_type === CrmContact::TYPE_OWNER
                ? User::ROLE_OWNER
                : User::ROLE_TENANT;

            $user = $contact->user ?? User::where('email', $contact->email)->first();

            if (! $user) {
                $user = User::create([
                    'name' => $contact->full_name,
                    'email' => $contact->email,
                    'password' => Hash::make($password),
                    'role' => $portalRole,
                    'phone' => $contact->phone,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);
            } else {
                $updates = [
                    'password' => Hash::make($password),
                    'is_active' => true,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ];
                if (! $user->isStaff()) {
                    $updates['role'] = $portalRole;
                }
                $user->update($updates);
            }

            $contact->update([
                'user_id' => $user->id,
                'portal_invite_token' => null,
                'portal_invite_expires_at' => null,
            ]);

            $this->audit->log($user, $contact, 'portal_invite_accepted', [], ['user_id' => $user->id]);

            return $user;
        });
    }
}
