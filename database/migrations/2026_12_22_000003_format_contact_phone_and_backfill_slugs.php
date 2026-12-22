<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            foreach (['contact_phone', 'whatsapp_number'] as $key) {
                $row = DB::table('settings')->where('key', $key)->first();
                if ($row) {
                    $digits = preg_replace('/\D+/', '', (string) $row->value);
                    if (in_array($digits, ['14178043904', '4178043904'], true)) {
                        DB::table('settings')
                            ->where('key', $key)
                            ->update([
                                'value' => '+1 (417) 804-3904',
                                'updated_at' => now(),
                            ]);
                    }
                }
            }
        }

        $tables = [
            'properties' => 'title',
            'blog_posts' => 'title',
            'city_locations' => 'name',
            'job_postings' => 'title',
            'pages' => 'title',
            'services' => 'title',
        ];

        foreach ($tables as $table => $sourceColumn) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $rows = DB::table($table)
                ->where(function ($query): void {
                    $query->whereNull('slug')->orWhere('slug', '');
                })
                ->get(['id', $sourceColumn]);

            foreach ($rows as $row) {
                $base = Str::slug((string) ($row->{$sourceColumn} ?? ''));
                if ($base === '') {
                    $base = Str::singular($table) . '-' . $row->id;
                }

                $candidate = $base;
                $suffix = 2;
                while (DB::table($table)->where('slug', $candidate)->where('id', '!=', $row->id)->exists()) {
                    $candidate = "{$base}-{$suffix}";
                    $suffix++;
                }

                DB::table($table)
                    ->where('id', $row->id)
                    ->update(['slug' => $candidate]);
            }
        }

        if (Schema::hasTable('market_trend_snapshots')) {
            $rows = DB::table('market_trend_snapshots')
                ->where(function ($query): void {
                    $query->whereNull('community_slug')->orWhere('community_slug', '');
                })
                ->get(['id', 'community_name']);

            foreach ($rows as $row) {
                DB::table('market_trend_snapshots')
                    ->where('id', $row->id)
                    ->update([
                        'community_slug' => Str::slug((string) ($row->community_name ?? '')) ?: 'all',
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Data normalization and backfill migration; intentionally non-destructive on rollback.
    }
};
