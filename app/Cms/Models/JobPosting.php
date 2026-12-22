<?php

namespace App\Cms\Models;

use App\Cms\Jobs\PublishJobPostingToLinkedIn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class JobPosting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'auto_post_linkedin' => 'boolean',
        'deadline_at' => 'datetime',
        'published_at' => 'datetime',
        'linkedin_posted_at' => 'datetime',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (JobPosting $job) {
            if (empty($job->slug)) {
                $base = Str::slug($job->title);
                $slug = $base;
                $counter = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base . '-' . $counter++;
                }
                $job->slug = $slug;
            }

            if ($job->is_published && empty($job->published_at)) {
                $job->published_at = now();
            }
        });

        static::updating(function (JobPosting $job) {
            if ($job->isDirty('is_published') && $job->is_published && empty($job->published_at)) {
                $job->published_at = now();
            }
        });

        static::saved(function (JobPosting $job): void {
            $newlyPublished = $job->wasRecentlyCreated
                ? (bool) $job->is_published
                : ($job->wasChanged('is_published') && (bool) $job->is_published);

            if (
                $newlyPublished
                && ($job->auto_post_linkedin ?? true)
                && ! $job->isExpired()
                && blank($job->linkedin_post_urn)
            ) {
                $job->updateQuietly([
                    'linkedin_status' => 'queued',
                    'linkedin_error' => null,
                ]);
                PublishJobPostingToLinkedIn::dispatch($job->id);
            }
        });
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'job_posting_id')->latest();
    }

    /**
     * Scope a query to only include published and active (non-expired) jobs.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(function (Builder $q) {
                $q->whereNull('deadline_at')
                    ->orWhere('deadline_at', '>=', now());
            });
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function isOpen(): bool
    {
        if (! $this->is_published) {
            return false;
        }

        if ($this->deadline_at && $this->deadline_at->isPast()) {
            return false;
        }

        return true;
    }

    public function isExpired(): bool
    {
        return $this->deadline_at !== null && $this->deadline_at->isPast();
    }

    public static function departments(): array
    {
        return [
            'Leasing & Property Management' => 'Leasing & Property Management',
            'Operations & Customer Experience' => 'Operations & Customer Experience',
            'Technology, Product & Engineering' => 'Technology, Product & Engineering',
            'Marketing & Growth' => 'Marketing & Growth',
            'Finance, Accounting & Advisory' => 'Finance, Accounting & Advisory',
            'Corporate & Legal' => 'Corporate & Legal',
        ];
    }

    public static function employmentTypes(): array
    {
        return [
            'Full-time' => 'Full-time',
            'Part-time' => 'Part-time',
            'Contract' => 'Contract',
            'Internship' => 'Internship',
        ];
    }

    public static function workplaceArrangements(): array
    {
        return [
            'Onsite' => 'Onsite',
            'Hybrid' => 'Hybrid',
            'Remote' => 'Remote',
        ];
    }
}
