<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobApplicationNote;
use App\Models\JobPosting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CareersController extends Controller
{
    /**
     * Display a listing of open, published vacancies.
     */
    public function index(Request $request)
    {
        $query = JobPosting::published();

        if ($request->filled('department')) {
            $query->where('department', $request->query('department'));
        }

        if ($request->filled('type')) {
            $query->where('employment_type', $request->query('type'));
        }

        if ($request->filled('q')) {
            $search = '%' . trim($request->query('q')) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', $search)
                    ->orWhere('location', 'LIKE', $search)
                    ->orWhere('department', 'LIKE', $search)
                    ->orWhere('summary', 'LIKE', $search);
            });
        }

        $jobs = $query->orderBy('is_featured', 'desc')
            ->orderBy('sort_order', 'asc')
            ->orderBy('published_at', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(12)
            ->withQueryString();

        $departments = JobPosting::published()->distinct()->pluck('department')->filter()->values();
        $employmentTypes = JobPosting::published()->distinct()->pluck('employment_type')->filter()->values();

        return view('careers.index', [
            'jobs' => $jobs,
            'departments' => $departments,
            'employmentTypes' => $employmentTypes,
            'selectedDepartment' => $request->query('department'),
            'selectedType' => $request->query('type'),
            'searchQuery' => $request->query('q'),
        ]);
    }

    /**
     * Display the specified vacancy details and application form.
     */
    public function show(string $slug)
    {
        $job = JobPosting::where('slug', $slug)->first();

        if (! $job || ! $job->is_published) {
            abort(404, 'Vacancy not found or no longer available.');
        }

        return view('careers.show', [
            'job' => $job,
        ]);
    }

    /**
     * Handle candidate application submission.
     */
    public function apply(Request $request, string $slug)
    {
        $job = JobPosting::where('slug', $slug)->where('is_published', true)->first();

        if (! $job) {
            abort(404, 'Vacancy not found or no longer available.');
        }

        // Enforce application deadline
        if ($job->isExpired()) {
            return back()->withErrors([
                'deadline' => 'Applications for this vacancy are now closed as the deadline has passed.',
            ])->withInput();
        }

        // Anti-spam Honeypot Check
        if ($request->filled('website_url_hp')) {
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => 'Application received.']);
            }
            return back()->with('success', 'Thank you! Your application has been received successfully.');
        }

        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email:rfc,filter|max:255',
            'phone' => 'nullable|string|max:50',
            'linkedin_url' => 'nullable|url|max:255',
            'portfolio_url' => 'nullable|url|max:255',
            'cover_letter' => 'nullable|string|max:10000',
            'resume' => 'required|file|mimes:pdf,docx,doc|max:10240', // 10MB max, safe doc formats
        ]);

        // Duplicate submission prevention (within 24 hours for same email and vacancy)
        $existing = JobApplication::where('job_posting_id', $job->id)
            ->where('email', $validated['email'])
            ->where('created_at', '>=', now()->subDay())
            ->first();

        if ($existing) {
            return back()->with(
                'info',
                'We have already received an application from this email address for this role within the past 24 hours. Our recruitment team has your profile on file.'
            );
        }

        // Store resume securely on the private disk outside of public HTTP access
        $resumeFile = $request->file('resume');
        $originalFilename = $resumeFile->getClientOriginalName();
        $storedPath = $resumeFile->store('resumes', 'local');

        $application = JobApplication::create([
            'job_posting_id' => $job->id,
            'first_name' => strip_tags(trim($validated['first_name'])),
            'last_name' => strip_tags(trim($validated['last_name'])),
            'email' => filter_var(trim($validated['email']), FILTER_SANITIZE_EMAIL),
            'phone' => ! empty($validated['phone']) ? strip_tags(trim($validated['phone'])) : null,
            'linkedin_url' => ! empty($validated['linkedin_url']) ? filter_var(trim($validated['linkedin_url']), FILTER_SANITIZE_URL) : null,
            'portfolio_url' => ! empty($validated['portfolio_url']) ? filter_var(trim($validated['portfolio_url']), FILTER_SANITIZE_URL) : null,
            'cover_letter' => ! empty($validated['cover_letter']) ? strip_tags(trim($validated['cover_letter'])) : null,
            'resume_path' => $storedPath,
            'resume_original_name' => $originalFilename,
            'status' => 'applied',
        ]);

        JobApplicationNote::create([
            'job_application_id' => $application->id,
            'author_name' => 'System',
            'note' => 'Candidate submitted application online with resume file: ' . $originalFilename,
            'status_at_time' => 'applied',
        ]);

        return redirect()->route('careers.show', $job->slug)->with(
            'success',
            'Thank you, ' . strip_tags($validated['first_name']) . '! Your application for ' . strip_tags($job->title) . ' has been received. Our team will review your qualifications and contact you if selected for an interview.'
        );
    }

    /**
     * Download an applicant's resume securely (authorized administrators only).
     */
    public function downloadResume(JobApplication $application)
    {
        if (! auth()->check()) {
            abort(403, 'Unauthorized access to applicant documentation.');
        }

        if (empty($application->resume_path) || ! Storage::disk('local')->exists($application->resume_path)) {
            abort(404, 'Candidate resume file not found.');
        }

        return Storage::disk('local')->download(
            $application->resume_path,
            $application->resume_original_name ?: 'candidate-resume.pdf'
        );
    }
}
