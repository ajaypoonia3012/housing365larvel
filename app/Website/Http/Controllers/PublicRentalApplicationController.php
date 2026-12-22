<?php

namespace App\Website\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Crm\Models\CrmActivity;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Leasing\Models\CrmManagersLog;
use App\Crm\Contacts\Models\RentalApplication;
use App\Core\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicRentalApplicationController extends Controller
{
    public function show(string $slug)
    {
        $property = Property::with(['units' => fn ($q) => $q->where('status', 'vacant')])
            ->where('slug', $slug)
            ->firstOrFail();

        if (! ($property->getDetail('show_on_website', true))) {
            abort(404);
        }

        return view('properties.apply', compact('property'));
    }

    public function store(Request $request, string $slug)
    {
        $property = Property::where('slug', $slug)->firstOrFail();

        if (! ($property->getDetail('show_on_website', true))) {
            abort(404);
        }

        if ($request->filled('website_url_hp')) {
            return redirect()->route('properties.apply', $property->slug)
                ->with('success', 'Thank you! Your rental application has been received.');
        }

        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email:rfc,filter|max:255',
            'phone' => 'required|string|max:50',
            'unit_id' => [
                'nullable',
                'integer',
                Rule::exists('crm_units', 'id')->where('property_id', $property->id),
            ],
            'desired_move_in_date' => 'required|date',
            'monthly_income' => 'required|numeric|min:0',
            'employer_name' => 'required|string|max:150',
            'credit_score_band' => 'nullable|string|max:40',
            'occupants_count' => 'required|integer|min:1|max:15',
            'co_applicants_text' => 'nullable|string|max:1000',
            'has_pets' => 'nullable|boolean',
            'pet_type' => 'nullable|string|max:80',
            'pet_breed' => 'nullable|string|max:80',
            'vehicle_make' => 'nullable|string|max:60',
            'vehicle_model' => 'nullable|string|max:60',
            'vehicle_color' => 'nullable|string|max:40',
            'vehicle_state' => 'nullable|string|max:20',
            'vehicle_plate' => 'nullable|string|max:30',
            'screening_notes' => 'nullable|string|max:2000',
            'consent_screening' => 'accepted',
            'applicant_signature_text' => 'required|string|min:2|max:150',
            'supporting_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $contact = CrmContact::firstOrCreate(
            ['email' => strtolower(trim($validated['email']))],
            [
                'contact_type' => CrmContact::TYPE_TENANT,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'phone' => $validated['phone'],
                'city' => $property->city,
            ]
        );

        if (blank($contact->phone)) {
            $contact->update(['phone' => $validated['phone']]);
        }

        $coApplicants = ! empty($validated['co_applicants_text'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['co_applicants_text']))))
            : [];

        $petsDetails = (! empty($validated['has_pets']) && (! empty($validated['pet_type']) || ! empty($validated['pet_breed'])))
            ? [['type' => $validated['pet_type'] ?? 'Pet', 'breed' => $validated['pet_breed'] ?? '']]
            : [];

        $vehicles = (! empty($validated['vehicle_make']) || ! empty($validated['vehicle_plate']))
            ? [[
                'make' => $validated['vehicle_make'] ?? '',
                'model' => $validated['vehicle_model'] ?? '',
                'color' => $validated['vehicle_color'] ?? '',
                'state' => $validated['vehicle_state'] ?? '',
                'plate' => $validated['vehicle_plate'] ?? '',
            ]]
            : [];

        $appFee = (float) ($property->getDetail('application_fee', 0) ?? 0);
        $signedAt = now();

        $rawSnapshot = [
            'submitted_at' => $signedAt->utc()->toIso8601String(),
            'property' => $property->title,
            'applicant_name' => "{$validated['first_name']} {$validated['last_name']}",
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'desired_move_in_date' => $validated['desired_move_in_date'],
            'monthly_income' => $validated['monthly_income'],
            'employer_name' => $validated['employer_name'],
            'occupants_count' => $validated['occupants_count'],
            'co_applicants' => $coApplicants,
            'pets_details' => $petsDetails,
            'vehicles' => $vehicles,
            'screening_notes' => $validated['screening_notes'] ?? null,
            'consent_screening' => true,
            'applicant_signature_text' => $validated['applicant_signature_text'],
            'applicant_signed_ip' => $request->ip(),
        ];

        $application = RentalApplication::create([
            'property_id' => $property->id,
            'unit_id' => $validated['unit_id'] ?? null,
            'applicant_contact_id' => $contact->id,
            'status' => RentalApplication::STATUS_SUBMITTED,
            'desired_move_in_date' => $validated['desired_move_in_date'],
            'monthly_income' => $validated['monthly_income'],
            'employer_name' => $validated['employer_name'],
            'credit_score_band' => $validated['credit_score_band'] ?? null,
            'occupants_count' => $validated['occupants_count'],
            'co_applicants' => $coApplicants,
            'has_pets' => (bool) ($validated['has_pets'] ?? false),
            'pets_details' => $petsDetails,
            'vehicles' => $vehicles,
            'screening_notes' => $validated['screening_notes'] ?? null,
            'raw_snapshot' => $rawSnapshot,
            'applicant_signature_text' => $validated['applicant_signature_text'],
            'applicant_signed_ip' => $request->ip(),
            'applicant_signed_at' => $signedAt,
            'consent_screening' => true,
            'application_fee_amount' => $appFee,
            'application_fee_status' => $appFee > 0 ? 'unpaid' : 'waived',
            'screening_status' => 'not_started',
        ]);

        if ($request->hasFile('supporting_document')) {
            $file = $request->file('supporting_document');
            $path = $file->store('crm-vault/applications', 'local');

            CrmDocument::create([
                'documentable_type' => RentalApplication::class,
                'documentable_id' => $application->id,
                'title' => 'Applicant Supporting Document',
                'category' => 'financial',
                'disk' => 'local',
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize() ?? 0,
                'visibility' => CrmDocument::VISIBILITY_STAFF_ONLY,
            ]);
        }

        CrmActivity::create([
            'subject_type' => RentalApplication::class,
            'subject_id' => $application->id,
            'contact_id' => $contact->id,
            'activity_type' => 'system',
            'summary' => "Submitted online rental application with e-sign screening consent for {$property->title}",
            'occurred_at' => $signedAt,
        ]);

        CrmManagersLog::create([
            'property_id' => $property->id,
            'unit_id' => $application->unit_id,
            'contact_id' => $contact->id,
            'category' => 'fair_housing',
            'subject' => "Application #{$application->id} Received",
            'entry_body' => "Online application submitted by {$contact->full_name} ({$contact->email}) with e-sign screening consent at {$signedAt->toIso8601String()}.",
            'logged_at' => $signedAt,
        ]);

        return redirect()->route('properties.apply', $property->slug)
            ->with('success', 'Your rental application and screening consent have been submitted. Application #' . $application->id . '.');
    }
}
