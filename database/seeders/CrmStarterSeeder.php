<?php

namespace Database\Seeders;

use App\Crm\Transactions\Models\ChecklistTemplate;
use App\Crm\Transactions\Models\CrmClause;
use App\Crm\Transactions\Models\CrmFormPacket;
use App\Crm\Transactions\Models\CrmFormTemplate;
use App\Crm\Transactions\Models\CrmTransaction;
use Illuminate\Database\Seeder;

class CrmStarterSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Standard Residential Lease Listing Checklist',
                'transaction_type' => CrmTransaction::TYPE_LEASE_LISTING,
                'is_default' => true,
                'items' => [
                    ['title' => 'Government Photo ID (Landlord)', 'category' => 'identity', 'is_required' => true, 'due_days_offset' => 1],
                    ['title' => 'Exclusive Listing / Management Agreement', 'category' => 'agency', 'is_required' => true, 'due_days_offset' => 1],
                    ['title' => 'Executed Residential Tenancy Agreement', 'category' => 'contract', 'is_required' => true, 'due_days_offset' => 3],
                    ['title' => 'Tenant Application & Credit Verification', 'category' => 'financial', 'is_required' => true, 'due_days_offset' => 3],
                    ['title' => 'First & Last Month / Security Deposit Receipt', 'category' => 'financial', 'is_required' => true, 'due_days_offset' => 5],
                    ['title' => 'Move-In Condition Inspection Report', 'category' => 'inspection', 'is_required' => false, 'due_days_offset' => 7],
                ],
            ],
            [
                'name' => 'Tenant Representation & Lease Execution Checklist',
                'transaction_type' => CrmTransaction::TYPE_LEASE_REPRESENTATION,
                'is_default' => true,
                'items' => [
                    ['title' => 'Tenant Buyer/Representation Agreement', 'category' => 'agency', 'is_required' => true, 'due_days_offset' => 1],
                    ['title' => 'Tenant Photo ID & Employment Letter', 'category' => 'identity', 'is_required' => true, 'due_days_offset' => 2],
                    ['title' => 'Signed Offer to Lease & Schedules', 'category' => 'contract', 'is_required' => true, 'due_days_offset' => 2],
                    ['title' => 'Deposit Bank Draft / e-Transfer Receipt', 'category' => 'financial', 'is_required' => true, 'due_days_offset' => 3],
                    ['title' => 'Tenant Insurance Binder', 'category' => 'disclosure', 'is_required' => true, 'due_days_offset' => 5],
                ],
            ],
            [
                'name' => 'Residential Purchase Compliance Checklist',
                'transaction_type' => CrmTransaction::TYPE_PURCHASE,
                'is_default' => true,
                'items' => [
                    ['title' => 'FINTRAC / KYC Buyer Identity Form', 'category' => 'identity', 'is_required' => true, 'due_days_offset' => 1],
                    ['title' => 'Buyer Representation Agreement', 'category' => 'agency', 'is_required' => true, 'due_days_offset' => 1],
                    ['title' => 'Agreement of Purchase and Sale (Accepted)', 'category' => 'contract', 'is_required' => true, 'due_days_offset' => 2],
                    ['title' => 'Deposit Receipt & Trust Ledger Confirmation', 'category' => 'financial', 'is_required' => true, 'due_days_offset' => 2],
                    ['title' => 'Waivers / Notices of Fulfillment', 'category' => 'disclosure', 'is_required' => true, 'due_days_offset' => 7],
                ],
            ],
            [
                'name' => 'Residential Sale Listing Compliance Checklist',
                'transaction_type' => CrmTransaction::TYPE_SALE,
                'is_default' => true,
                'items' => [
                    ['title' => 'FINTRAC / KYC Seller Identity Form', 'category' => 'identity', 'is_required' => true, 'due_days_offset' => 1],
                    ['title' => 'Seller Listing Agreement & Data Form', 'category' => 'agency', 'is_required' => true, 'due_days_offset' => 1],
                    ['title' => 'Seller Property Disclosure Statement', 'category' => 'disclosure', 'is_required' => true, 'due_days_offset' => 2],
                    ['title' => 'Executed Agreement of Purchase and Sale', 'category' => 'contract', 'is_required' => true, 'due_days_offset' => 5],
                    ['title' => 'Commission Invoice / Trade Record Sheet', 'category' => 'financial', 'is_required' => true, 'due_days_offset' => 7],
                ],
            ],
            [
                'name' => 'Property Management Onboarding Checklist',
                'transaction_type' => CrmTransaction::TYPE_MANAGEMENT_ONBOARDING,
                'is_default' => true,
                'items' => [
                    ['title' => 'Signed Property Management Agreement', 'category' => 'agency', 'is_required' => true, 'due_days_offset' => 1],
                    ['title' => 'Proof of Ownership & Landlord Insurance', 'category' => 'disclosure', 'is_required' => true, 'due_days_offset' => 2],
                    ['title' => 'Owner Void Cheque / EFT Payout Authorization', 'category' => 'financial', 'is_required' => true, 'due_days_offset' => 3],
                    ['title' => 'Keys, Fobs & Utility Account Handover Sheet', 'category' => 'inspection', 'is_required' => true, 'due_days_offset' => 5],
                ],
            ],
        ];

        foreach ($templates as $data) {
            $items = $data['items'];
            unset($data['items']);

            $template = ChecklistTemplate::firstOrCreate(
                ['name' => $data['name'], 'transaction_type' => $data['transaction_type']],
                ['is_default' => $data['is_default'], 'is_active' => true]
            );

            if ($template->items()->count() === 0) {
                foreach ($items as $idx => $item) {
                    $template->items()->create(array_merge($item, ['sort_order' => $idx + 1]));
                }
            }
        }

        $this->seedFormTemplates();
    }

    protected function seedFormTemplates(): void
    {
        $forms = [
            [
                'code' => 'RTA-STANDARD',
                'name' => 'Residential Tenancy Agreement (Standard Lease)',
                'category' => 'leasing',
                'description' => 'Auto-fills landlord, tenant, unit address, monthly rent, deposit, and term dates.',
                'merge_fields' => ['landlord_name', 'tenant_name', 'property_address', 'monthly_rent', 'security_deposit', 'start_date', 'end_date'],
                'default_fields' => [
                    ['recipient_index' => 0, 'field_type' => 'signature', 'label' => 'Tenant Signature', 'page_number' => 1, 'x_percent' => 10, 'y_percent' => 80],
                    ['recipient_index' => 0, 'field_type' => 'date', 'label' => 'Date', 'page_number' => 1, 'x_percent' => 40, 'y_percent' => 80],
                    ['recipient_index' => 1, 'field_type' => 'signature', 'label' => 'Landlord Signature', 'page_number' => 1, 'x_percent' => 58, 'y_percent' => 80],
                ],
                'body_html' => '<div style="font-family: Georgia, serif; color: #0F172A; line-height: 1.65;">
<h2 style="text-align:center; color:#03234B; margin-bottom:4px;">RESIDENTIAL TENANCY AGREEMENT</h2>
<p style="text-align:center; font-size:12px; color:#64748B; margin-top:0;">Prepared via Housing365 Forms &amp; E-Signature Studio</p>
<hr style="border:none; border-top:1px solid #CBD5E1; margin:16px 0;">
<p><strong>1. PARTIES:</strong> This Residential Tenancy Agreement is entered into on <strong>{{today_date}}</strong> between <strong>{{landlord_name}}</strong> ("Landlord") and <strong>{{tenant_name}}</strong> ("Tenant").</p>
<p><strong>2. RENTAL PREMISES:</strong> Landlord agrees to lease to Tenant the residential premises located at <strong>{{property_address}}</strong>.</p>
<p><strong>3. TERM:</strong> The tenancy begins on <strong>{{start_date}}</strong> and continues until <strong>{{end_date}}</strong>, subject to applicable residential tenancy statutes.</p>
<p><strong>4. RENT &amp; DEPOSIT:</strong> Tenant agrees to pay monthly rent of <strong>${{monthly_rent}}</strong> on the 1st day of each month. A security/last-month deposit of <strong>${{security_deposit}}</strong> is held in trust.</p>
<p><strong>5. MAINTENANCE &amp; RULES:</strong> Tenant shall maintain the premises in clean condition and promptly report maintenance issues via the Housing365 Resident Portal.</p>
<p style="margin-top:40px;"><strong>SIGNATURES BELOW:</strong></p>
</div>',
            ],
            [
                'code' => 'PMA-EXCLUSIVE',
                'name' => 'Exclusive Property Management Agreement',
                'category' => 'management',
                'description' => 'Authorizes Housing365 to lease, manage, collect rent, and issue owner statements.',
                'merge_fields' => ['landlord_name', 'property_address', 'management_fee_percent', 'start_date'],
                'default_fields' => [
                    ['recipient_index' => 0, 'field_type' => 'signature', 'label' => 'Property Owner Signature', 'page_number' => 1, 'x_percent' => 12, 'y_percent' => 80],
                    ['recipient_index' => 0, 'field_type' => 'date', 'label' => 'Date Signed', 'page_number' => 1, 'x_percent' => 45, 'y_percent' => 80],
                ],
                'body_html' => '<div style="font-family: Georgia, serif; color: #0F172A; line-height: 1.65;">
<h2 style="text-align:center; color:#03234B; margin-bottom:4px;">EXCLUSIVE PROPERTY MANAGEMENT AGREEMENT</h2>
<p style="text-align:center; font-size:12px; color:#64748B; margin-top:0;">Housing365 Inc. Brokerage</p>
<hr style="border:none; border-top:1px solid #CBD5E1; margin:16px 0;">
<p><strong>1. APPOINTMENT:</strong> <strong>{{landlord_name}}</strong> ("Owner") appoints <strong>Housing365</strong> ("Manager") as exclusive leasing and property manager for <strong>{{property_address}}</strong> commencing <strong>{{start_date}}</strong>.</p>
<p><strong>2. MANAGEMENT FEE:</strong> Owner agrees to pay Manager a monthly management fee of <strong>{{management_fee_percent}}%</strong> of gross collected rent, deducted on each monthly Owner Statement.</p>
<p><strong>3. TRUST ACCOUNTING &amp; REPAIRS:</strong> Manager shall deposit rents in trust, coordinate maintenance up to approved thresholds, and publish monthly Owner Statements in the Housing365 Owner Portal.</p>
</div>',
            ],
            [
                'code' => 'OFFER-LEASE-SCH-A',
                'name' => 'Offer to Lease & Schedule A',
                'category' => 'leasing',
                'description' => 'Standard Offer to Lease with tenant terms, rent, move-in date, and initials.',
                'merge_fields' => ['tenant_name', 'landlord_name', 'property_address', 'monthly_rent', 'start_date', 'security_deposit'],
                'default_fields' => [
                    ['recipient_index' => 0, 'field_type' => 'initials', 'label' => 'Tenant Initials', 'page_number' => 1, 'x_percent' => 12, 'y_percent' => 68],
                    ['recipient_index' => 0, 'field_type' => 'signature', 'label' => 'Tenant Signature', 'page_number' => 1, 'x_percent' => 12, 'y_percent' => 80],
                    ['recipient_index' => 0, 'field_type' => 'date', 'label' => 'Date', 'page_number' => 1, 'x_percent' => 45, 'y_percent' => 80],
                ],
                'body_html' => '<div style="font-family: Georgia, serif; color: #0F172A; line-height: 1.65;">
<h2 style="text-align:center; color:#03234B; margin-bottom:4px;">OFFER TO LEASE &amp; SCHEDULE A</h2>
<hr style="border:none; border-top:1px solid #CBD5E1; margin:16px 0;">
<p><strong>APPLICANT / TENANT:</strong> {{tenant_name}} &nbsp;|&nbsp; <strong>LANDLORD:</strong> {{landlord_name}}</p>
<p><strong>PREMISES:</strong> {{property_address}}</p>
<p><strong>OFFERED RENT:</strong> ${{monthly_rent}} / month &nbsp;|&nbsp; <strong>DEPOSIT:</strong> ${{security_deposit}} &nbsp;|&nbsp; <strong>COMMENCEMENT:</strong> {{start_date}}</p>
<p><strong>SCHEDULE A TERMS:</strong> Tenant agrees to provide proof of tenant liability insurance prior to key release and abide by condominium/building bylaws.</p>
</div>',
            ],
            [
                'code' => 'APS-ADDENDUM',
                'name' => 'Purchase / Sale Amendment & Disclosure',
                'category' => 'sales',
                'description' => 'Brokerage amendment/disclosure for purchase and sale transaction files.',
                'merge_fields' => ['tenant_name', 'property_address', 'deal_value', 'closing_date'],
                'default_fields' => [
                    ['recipient_index' => 0, 'field_type' => 'signature', 'label' => 'Client Signature', 'page_number' => 1, 'x_percent' => 12, 'y_percent' => 80],
                    ['recipient_index' => 0, 'field_type' => 'date', 'label' => 'Date', 'page_number' => 1, 'x_percent' => 45, 'y_percent' => 80],
                ],
                'body_html' => '<div style="font-family: Georgia, serif; color: #0F172A; line-height: 1.65;">
<h2 style="text-align:center; color:#03234B; margin-bottom:4px;">AGREEMENT AMENDMENT &amp; COMPLIANCE DISCLOSURE</h2>
<hr style="border:none; border-top:1px solid #CBD5E1; margin:16px 0;">
<p><strong>CLIENT:</strong> {{tenant_name}} &nbsp;|&nbsp; <strong>PROPERTY:</strong> {{property_address}}</p>
<p><strong>TRANSACTION VALUE:</strong> ${{deal_value}} &nbsp;|&nbsp; <strong>CLOSING DATE:</strong> {{closing_date}}</p>
<p>All parties confirm receipt of brokerage representation disclosures and consent to electronic document execution.</p>
</div>',
            ],
        ];

        foreach ($forms as $form) {
            CrmFormTemplate::updateOrCreate(['code' => $form['code']], $form);
        }

        $clauses = [
            [
                'title' => 'HOA / Utilities Included Clause',
                'category' => 'utilities',
                'body' => 'HOA dues, trash collection, and high-speed internet are included in monthly rent. Resident is responsible for electricity, gas, and water usage.',
                'is_broker_clause' => true,
            ],
            [
                'title' => 'Standard Pet Addendum Clause',
                'category' => 'pets',
                'body' => 'Resident is permitted up to two (2) domestic pets subject to building bylaws and prompt repair of any pet-related wear or damage.',
                'is_broker_clause' => true,
            ],
            [
                'title' => 'Air Filter & Preventative Care Clause',
                'category' => 'maintenance',
                'body' => 'Resident agrees to replace HVAC air filters every 90 days and promptly report any water leaks or moisture intrusion via the Housing365 Portal.',
                'is_broker_clause' => true,
            ],
            [
                'title' => 'Electronic Notice & Entry Consent',
                'category' => 'disclosure',
                'body' => 'All parties consent to receive official notices electronically and acknowledge 24-hour advance entry notice for inspections or repairs.',
                'is_broker_clause' => true,
            ],
        ];

        foreach ($clauses as $clause) {
            CrmClause::firstOrCreate(['title' => $clause['title']], $clause);
        }

        $packet = CrmFormPacket::firstOrCreate(
            ['name' => 'Complete Residential Lease Packet'],
            [
                'category' => 'leasing',
                'description' => 'Bundles Standard Residential Tenancy Agreement + Offer to Lease & Schedule A.',
                'is_active' => true,
            ]
        );

        if ($packet->templates()->count() === 0) {
            $tplIds = CrmFormTemplate::whereIn('code', ['RTA-STANDARD', 'OFFER-LEASE-SCH-A'])->pluck('id');
            foreach ($tplIds as $idx => $id) {
                $packet->templates()->attach($id, ['sort_order' => $idx + 1]);
            }
        }
    }
}
