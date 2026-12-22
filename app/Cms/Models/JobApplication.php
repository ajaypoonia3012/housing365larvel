<?php

namespace App\Cms\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobApplication extends Model
{
    protected $guarded = [];

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class, 'job_posting_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(JobApplicationNote::class, 'job_application_id')->latest();
    }

    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn () => trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''))
        );
    }

    public static function statuses(): array
    {
        return [
            'applied' => 'Applied',
            'under_review' => 'Under Review',
            'interview' => 'Interview',
            'offer' => 'Offer Extended',
            'hired' => 'Hired',
            'rejected' => 'Rejected',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return static::statuses()[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status ?? 'applied'));
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'applied' => 'info',
            'under_review' => 'warning',
            'interview' => 'primary',
            'offer' => 'success',
            'hired' => 'success',
            'rejected' => 'danger',
            default => 'gray',
        };
    }
}
