<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            $now = now();
            $rows = [
                ['key' => 'contact_phone', 'value' => '+14178043904', 'group' => 'contact', 'type' => 'text', 'label' => 'Primary Phone'],
                ['key' => 'contact_phone_alt', 'value' => '', 'group' => 'contact', 'type' => 'text', 'label' => 'Secondary Phone'],
                ['key' => 'whatsapp_number', 'value' => '+14178043904', 'group' => 'contact', 'type' => 'text', 'label' => 'Official WhatsApp Number'],
                ['key' => 'whatsapp_enabled', 'value' => '1', 'group' => 'contact', 'type' => 'boolean', 'label' => 'Enable WhatsApp Chatbot Widget'],
                ['key' => 'whatsapp_agent_name', 'value' => 'Housing365 Concierge', 'group' => 'contact', 'type' => 'text', 'label' => 'WhatsApp Agent Display Name'],
                ['key' => 'office_address', 'value' => '1108 - 250 Consumers Road, North York, ON M2J 4V6, Canada', 'group' => 'contact', 'type' => 'text', 'label' => 'Head Office Address'],
            ];

            foreach ($rows as $row) {
                $existing = DB::table('settings')->where('key', $row['key'])->first();
                if ($existing) {
                    DB::table('settings')->where('key', $row['key'])->update([
                        'value' => $row['value'],
                        'group' => $row['group'],
                        'type' => $row['type'],
                        'label' => $row['label'],
                        'updated_at' => $now,
                    ]);
                } else {
                    DB::table('settings')->insert(array_merge($row, [
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]));
                }
            }
        }

        if (Schema::hasTable('pages')) {
            DB::table('pages')
                ->where('slug', 'contact')
                ->where('hero_cta_link', 'tel:+16473356449')
                ->update([
                    'hero_cta_link' => 'tel:+14178043904',
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Non-destructive contact update migration
    }
};
