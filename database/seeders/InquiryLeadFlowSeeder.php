<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Core\Models\Inquiry;

class InquiryLeadFlowSeeder extends Seeder
{
    public function run(): void
    {
        $owner = Inquiry::firstOrCreate(
            ['email' => 'robert.macleod@investorholdings.ca'],
            [
                'name' => 'Robert MacLeod',
                'phone' => '+1 (416) 555-0192',
                'lead_type' => 'owner',
                'service_type' => 'Full-Service Property Management',
                'subject' => 'Leasing Management for 2 Downtown Condos',
                'message' => 'I own two condo units downtown in CityPlace and need full leasing and property management.',
                'status' => 'contact_made',
                'stage' => 'consultation_scheduled',
                'priority' => 'high',
                'source' => 'Website Contact',
                'budget' => '$3,200/mo target',
                'city' => 'Toronto',
                'follow_up_date' => now()->addDays(2),
            ]
        );

        if ($owner->notes()->count() === 0) {
            $owner->addNote('Spoke on phone for 15 mins. Owner is self-managing and wants to hand off operations before his overseas trip.', 'Ajay Poonia');
            $owner->addNote('Sent property valuation report ($3,150 - $3,300/mo). Scheduled in-person unit inspection for Friday 11 AM.', 'Ajay Poonia');
        }

        $tenant = Inquiry::firstOrCreate(
            ['email' => 'sarah.j@alumni.ca'],
            [
                'name' => 'Sarah Jenkins',
                'phone' => '+1 (647) 555-8831',
                'lead_type' => 'tenant',
                'service_type' => 'Tenant Placement',
                'subject' => '1 Bed + Den in Mississauga',
                'message' => 'Looking for a 1 bed + den near transit, move-in for 1st of next month.',
                'status' => 'contact_made',
                'stage' => 'showing_scheduled',
                'priority' => 'normal',
                'source' => 'WhatsApp Chatbot',
                'budget' => '$2,400/mo',
                'city' => 'Mississauga',
                'follow_up_date' => now()->addDay(),
            ]
        );

        if ($tenant->notes()->count() === 0) {
            $tenant->addNote('Verified employment at TD Bank and credit score (740+). Booked showing for Unit 402.', 'Ajay Poonia');
        }
    }
}
