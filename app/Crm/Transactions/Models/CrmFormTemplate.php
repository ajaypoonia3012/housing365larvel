<?php

namespace App\Crm\Transactions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CrmFormTemplate extends Model
{
    public const SOURCE_HTML_FORM = 'html_form';
    public const SOURCE_PDF_LIBRARY = 'pdf_library';

    protected $guarded = [];

    protected $casts = [
        'merge_fields' => 'array',
        'default_fields' => 'array',
        'signer_roles' => 'array',
        'template_fields' => 'array',
        'static_prefills' => 'array',
        'is_active' => 'boolean',
        'is_favorite' => 'boolean',
    ];

    public static function jurisdictions(): array
    {
        return [
            'ALL' => 'All Regions / Universal',
            'OR' => 'Oregon (Multifamily NW / OR)',
            'WA' => 'Washington (WA State)',
            'CA' => 'California (C.A.R. / CA)',
            'ON' => 'Ontario (Standard Lease / OREA)',
            'BC' => 'British Columbia (RTB / BC)',
            'US' => 'United States (General)',
        ];
    }

    public static function categories(): array
    {
        return [
            'leasing' => 'Leasing & Tenancy Forms',
            'management' => 'Property Management Agreements',
            'sales' => 'Purchase & Sale Forms',
            'compliance' => 'Brokerage Disclosures & Addenda',
        ];
    }

    public static function sourceTypes(): array
    {
        return [
            self::SOURCE_PDF_LIBRARY => 'Uploaded PDF Library Document',
            self::SOURCE_HTML_FORM => 'Auto-Fill Smart HTML Form',
        ];
    }

    public function packets(): BelongsToMany
    {
        return $this->belongsToMany(CrmFormPacket::class, 'crm_form_packet_items', 'form_template_id', 'packet_id')
            ->withPivot('sort_order')
            ->withTimestamps();
    }
}
