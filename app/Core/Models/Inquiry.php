<?php

namespace App\Core\Models;

use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inquiry extends Model
{
    protected $guarded = [];

    protected $casts = [
        'follow_up_date' => 'date',
    ];

    public function notes(): HasMany
    {
        return $this->hasMany(InquiryNote::class)->latest();
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Supported Lead Types
     */
    public static function leadTypes(): array
    {
        return [
            'owner' => 'Property Owner / Landlord',
            'tenant' => 'Tenant / Renter',
            'investor' => 'Real Estate Investor',
            'general' => 'General Inquiry',
        ];
    }

    /**
     * Stages for Property Owners / Landlords
     */
    public static function ownerStages(): array
    {
        return [
            'new' => 'New Owner Lead',
            'contact_made' => 'Initial Contact Made',
            'consultation_scheduled' => 'Valuation / Consultation',
            'proposal_sent' => 'Proposal & Agreement Sent',
            'signed_onboarded' => 'Signed & Onboarded (Won)',
            'closed_lost' => 'Closed / Lost',
        ];
    }

    /**
     * Stages for Tenants / Renters
     */
    public static function tenantStages(): array
    {
        return [
            'new' => 'New Tenant Inquiry',
            'contact_made' => 'Contact Made',
            'showing_scheduled' => 'Showing Scheduled',
            'application_received' => 'Application Submitted',
            'screening_approved' => 'Screening & Approved',
            'lease_signed' => 'Lease Signed (Won)',
            'closed_lost' => 'Closed / Lost',
        ];
    }

    /**
     * Stages for General Inquiries
     */
    public static function generalStages(): array
    {
        return [
            'new' => 'New Inquiry',
            'contact_made' => 'In Discussion',
            'resolved' => 'Resolved / Completed',
            'closed_lost' => 'Archived / Lost',
        ];
    }

    /**
     * Get all available stages combined
     */
    public static function allStages(): array
    {
        return array_merge(
            self::ownerStages(),
            self::tenantStages(),
            self::generalStages()
        );
    }

    /**
     * Get stages relevant for a specific lead type
     */
    public static function getStagesForType(?string $type): array
    {
        return match ($type) {
            'owner', 'investor' => self::ownerStages(),
            'tenant' => self::tenantStages(),
            default => self::generalStages(),
        };
    }

    /**
     * Supported Priorities
     */
    public static function priorities(): array
    {
        return [
            'low' => 'Low',
            'normal' => 'Normal',
            'high' => 'High',
            'urgent' => 'Urgent',
        ];
    }

    /**
     * Stage human-readable label
     */
    public function getStageLabelAttribute(): string
    {
        $all = self::allStages();
        return $all[$this->stage] ?? ucfirst(str_replace('_', ' ', $this->stage ?? 'new'));
    }

    /**
     * Filament badge color for current stage
     */
    public function getStageColorAttribute(): string
    {
        return match ($this->stage) {
            'new' => 'info',
            'contact_made' => 'warning',
            'showing_scheduled', 'consultation_scheduled' => 'primary',
            'application_received', 'proposal_sent' => 'warning',
            'screening_approved' => 'info',
            'signed_onboarded', 'lease_signed', 'resolved' => 'success',
            'closed_lost' => 'danger',
            default => 'gray',
        };
    }

    /**
     * Quick helper to add a note
     */
    public function addNote(string $note, ?string $authorName = null, ?int $userId = null): InquiryNote
    {
        return $this->notes()->create([
            'note' => $note,
            'author_name' => $authorName ?? (auth()->user()?->name ?? 'Admin'),
            'user_id' => $userId ?? auth()->id(),
            'stage_at_time' => $this->stage,
        ]);
    }
}
