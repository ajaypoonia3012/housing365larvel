<?php

namespace App\Cms\Jobs;

use App\Cms\Models\JobPosting;
use App\Cms\Services\LinkedInCompanyPublisher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PublishJobPostingToLinkedIn implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public int $jobPostingId,
        public bool $force = false,
    ) {}

    public function handle(LinkedInCompanyPublisher $publisher): void
    {
        $job = JobPosting::find($this->jobPostingId);
        if (! $job) {
            return;
        }

        $publisher->publishJobPosting($job, $this->force);
    }
}
