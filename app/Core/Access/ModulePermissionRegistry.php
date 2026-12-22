<?php

namespace App\Core\Access;

use App\Core\Models\User;

class ModulePermissionRegistry
{
    public const GROUP_CRM_PIPELINE = 'CRM: Pipeline, Contacts & Mailbox';
    public const GROUP_CRM_OPERATIONS = 'CRM: Leasing & Property Operations';
    public const GROUP_CRM_ACCOUNTING = 'CRM: Accounting & Statements';
    public const GROUP_CRM_TRANSACTIONS = 'CRM: Transactions, Forms & DigiSign';
    public const GROUP_CRM_ADMINISTRATION = 'CRM: Team & Access Administration';
    public const GROUP_CMS_ADMIN = 'CMS Website & Admin Panel (/admin)';

    /**
     * Canonical definition of all granular module permissions across /crm and /admin.
     *
     * @return array<string, array{label: string, description: string, group: string, panel: 'crm'|'admin'}>
     */
    public static function definitions(): array
    {
        return [
            // CRM: Pipeline, Contacts & Mailbox
            'crm.pipeline_kanban' => [
                'label' => 'Pipeline Kanban Board',
                'description' => 'View and move applications, transactions, and website leads on the Kanban board.',
                'group' => self::GROUP_CRM_PIPELINE,
                'panel' => 'crm',
            ],
            'crm.contacts' => [
                'label' => 'Contacts Directory',
                'description' => 'Manage tenants, owners, buyers, sellers, vendors, and portal invites.',
                'group' => self::GROUP_CRM_PIPELINE,
                'panel' => 'crm',
            ],
            'crm.rental_applications' => [
                'label' => 'Rental Applications',
                'description' => 'Review, screen, approve, or reject rental applications.',
                'group' => self::GROUP_CRM_PIPELINE,
                'panel' => 'crm',
            ],
            'crm.tasks' => [
                'label' => 'Tasks & Follow-ups',
                'description' => 'Create and manage CRM operational tasks and reminders.',
                'group' => self::GROUP_CRM_PIPELINE,
                'panel' => 'crm',
            ],
            'crm.mailbox' => [
                'label' => 'CRM Mailbox & Synced Communications',
                'description' => 'Read, reply, compose, and sync emails/portal threads and download attachments.',
                'group' => self::GROUP_CRM_PIPELINE,
                'panel' => 'crm',
            ],
            'crm.mail_accounts' => [
                'label' => 'Email Accounts (SMTP/IMAP)',
                'description' => 'Configure connected SMTP/IMAP mailboxes and sync credentials.',
                'group' => self::GROUP_CRM_PIPELINE,
                'panel' => 'crm',
            ],

            // CRM: Leasing & Property Operations
            'crm.units' => [
                'label' => 'Units & Suites',
                'description' => 'Manage property units, occupancy status, rent rates, and utility providers.',
                'group' => self::GROUP_CRM_OPERATIONS,
                'panel' => 'crm',
            ],
            'crm.leases' => [
                'label' => 'Leases & Renewals',
                'description' => 'Create, edit, activate, renew, and terminate leases.',
                'group' => self::GROUP_CRM_OPERATIONS,
                'panel' => 'crm',
            ],
            'crm.work_orders' => [
                'label' => 'Work Orders & Maintenance',
                'description' => 'Manage maintenance tickets, vendor dispatch, and repair estimates.',
                'group' => self::GROUP_CRM_OPERATIONS,
                'panel' => 'crm',
            ],
            'crm.managers_log' => [
                'label' => "Manager's Compliance Log",
                'description' => 'Access daily compliance logs, notices, and property audits.',
                'group' => self::GROUP_CRM_OPERATIONS,
                'panel' => 'crm',
            ],

            // CRM: Accounting & Statements
            'crm.invoices' => [
                'label' => 'Invoices & Rent Roll',
                'description' => 'Manage receivables/payables, rent charges, and invoice settlements.',
                'group' => self::GROUP_CRM_ACCOUNTING,
                'panel' => 'crm',
            ],
            'crm.payments' => [
                'label' => 'Payments Ledger',
                'description' => 'View recorded payments, trust ledger entries, and Stripe transactions.',
                'group' => self::GROUP_CRM_ACCOUNTING,
                'panel' => 'crm',
            ],
            'crm.owner_statements' => [
                'label' => 'Owner Statements',
                'description' => 'Generate, publish, and export monthly owner payout statements.',
                'group' => self::GROUP_CRM_ACCOUNTING,
                'panel' => 'crm',
            ],

            // CRM: Transactions, Forms & DigiSign
            'crm.transactions' => [
                'label' => 'Transactions & Files',
                'description' => 'Manage brokerage/leasing SkySlope transaction files and checklists.',
                'group' => self::GROUP_CRM_TRANSACTIONS,
                'panel' => 'crm',
            ],
            'crm.transactions_approve' => [
                'label' => 'Compliance Approval (SkySlope)',
                'description' => 'Approve or reject transaction compliance checklists and audit files.',
                'group' => self::GROUP_CRM_TRANSACTIONS,
                'panel' => 'crm',
            ],
            'crm.checklist_templates' => [
                'label' => 'Checklist Templates',
                'description' => 'Create and edit reusable SkySlope compliance checklist templates.',
                'group' => self::GROUP_CRM_TRANSACTIONS,
                'panel' => 'crm',
            ],
            'crm.documents' => [
                'label' => 'Private Document Vault',
                'description' => 'Upload, view, and download confidential CRM vault documents.',
                'group' => self::GROUP_CRM_TRANSACTIONS,
                'panel' => 'crm',
            ],
            'crm.form_templates' => [
                'label' => 'Forms & PDF Library',
                'description' => 'Manage fillable PDF templates and forms library.',
                'group' => self::GROUP_CRM_TRANSACTIONS,
                'panel' => 'crm',
            ],
            'crm.clauses' => [
                'label' => 'Clause Manager',
                'description' => 'Create and edit standardized lease and brokerage clauses.',
                'group' => self::GROUP_CRM_TRANSACTIONS,
                'panel' => 'crm',
            ],
            'crm.form_packets' => [
                'label' => 'Form Packets',
                'description' => 'Assemble and manage grouped form packets for deals and leases.',
                'group' => self::GROUP_CRM_TRANSACTIONS,
                'panel' => 'crm',
            ],
            'crm.esign' => [
                'label' => 'E-Sign Envelopes & DigiSign Studio',
                'description' => 'Launch DigiSign Studio, place fields, send e-sign requests, and track envelopes.',
                'group' => self::GROUP_CRM_TRANSACTIONS,
                'panel' => 'crm',
            ],
            'crm.brand_logos' => [
                'label' => 'CRM Brand & Logo Library',
                'description' => 'Upload and select active brand logos inside CRM and DigiSign Studio.',
                'group' => self::GROUP_CRM_TRANSACTIONS,
                'panel' => 'crm',
            ],

            // CRM: Team & Access Administration
            'crm.staff_access' => [
                'label' => 'Employees & Access Control',
                'description' => 'Add employees, edit staff roles/module access, and deactivate accounts.',
                'group' => self::GROUP_CRM_ADMINISTRATION,
                'panel' => 'crm',
            ],

            // CMS Website & Admin Panel (/admin)
            'admin.properties' => [
                'label' => 'Website Properties & Listings',
                'description' => 'Manage public rental/sale property listings, galleries, and CSV imports.',
                'group' => self::GROUP_CMS_ADMIN,
                'panel' => 'admin',
            ],
            'admin.inquiries' => [
                'label' => 'Website Inquiries & Leads',
                'description' => 'View and follow up on public website inquiry submissions.',
                'group' => self::GROUP_CMS_ADMIN,
                'panel' => 'admin',
            ],
            'admin.blog_posts' => [
                'label' => 'Blog Posts & Guides',
                'description' => 'Create and publish CMS blog articles.',
                'group' => self::GROUP_CMS_ADMIN,
                'panel' => 'admin',
            ],
            'admin.services' => [
                'label' => 'Services Pages',
                'description' => 'Manage public service offerings and detail pages.',
                'group' => self::GROUP_CMS_ADMIN,
                'panel' => 'admin',
            ],
            'admin.team_members' => [
                'label' => 'Public Team Bios',
                'description' => 'Edit public website team member cards and bios.',
                'group' => self::GROUP_CMS_ADMIN,
                'panel' => 'admin',
            ],
            'admin.testimonials' => [
                'label' => 'Testimonials & Reviews',
                'description' => 'Manage customer testimonials displayed on the website.',
                'group' => self::GROUP_CMS_ADMIN,
                'panel' => 'admin',
            ],
            'admin.faqs' => [
                'label' => 'FAQs',
                'description' => 'Manage website frequently asked questions.',
                'group' => self::GROUP_CMS_ADMIN,
                'panel' => 'admin',
            ],
            'admin.city_locations' => [
                'label' => 'City & SEO Locations',
                'description' => 'Manage location landing pages and city directories.',
                'group' => self::GROUP_CMS_ADMIN,
                'panel' => 'admin',
            ],
            'admin.pages' => [
                'label' => 'CMS Static Pages',
                'description' => 'Edit CMS-managed marketing pages.',
                'group' => self::GROUP_CMS_ADMIN,
                'panel' => 'admin',
            ],
            'admin.careers' => [
                'label' => 'Careers & Job Applications',
                'description' => 'Manage job postings, candidate applications, and resume downloads.',
                'group' => self::GROUP_CMS_ADMIN,
                'panel' => 'admin',
            ],
            'admin.ddf' => [
                'label' => 'CREA DDF® Discovery & Sync',
                'description' => 'Access DDF properties, leads, sync controls, readiness, and audit logs.',
                'group' => self::GROUP_CMS_ADMIN,
                'panel' => 'admin',
            ],
            'admin.settings' => [
                'label' => 'Global CMS Settings, Analytics & Branding',
                'description' => 'Modify global site settings, analytics tracking, and admin brand logos.',
                'group' => self::GROUP_CMS_ADMIN,
                'panel' => 'admin',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function allKeys(): array
    {
        return array_keys(self::definitions());
    }

    /**
     * @return list<string>
     */
    public static function crmKeys(): array
    {
        return array_keys(array_filter(
            self::definitions(),
            fn (array $meta): bool => $meta['panel'] === 'crm'
        ));
    }

    /**
     * @return list<string>
     */
    public static function adminKeys(): array
    {
        return array_keys(array_filter(
            self::definitions(),
            fn (array $meta): bool => $meta['panel'] === 'admin'
        ));
    }

    /**
     * Options array formatted for Filament CheckboxList per group: [key => "Label — Description"].
     *
     * @return array<string, string>
     */
    public static function optionsForGroup(string $group): array
    {
        $options = [];
        foreach (self::definitions() as $key => $meta) {
            if ($meta['group'] === $group) {
                $options[$key] = $meta['label'];
            }
        }

        return $options;
    }

    /**
     * Helper text descriptions per option key for Filament CheckboxList::descriptions().
     *
     * @return array<string, string>
     */
    public static function descriptionsForGroup(string $group): array
    {
        $descriptions = [];
        foreach (self::definitions() as $key => $meta) {
            if ($meta['group'] === $group) {
                $descriptions[$key] = $meta['description'];
            }
        }

        return $descriptions;
    }

    /**
     * @return list<string>
     */
    public static function groups(): array
    {
        return [
            self::GROUP_CRM_PIPELINE,
            self::GROUP_CRM_OPERATIONS,
            self::GROUP_CRM_ACCOUNTING,
            self::GROUP_CRM_TRANSACTIONS,
            self::GROUP_CRM_ADMINISTRATION,
            self::GROUP_CMS_ADMIN,
        ];
    }

    /**
     * Sanitize an incoming permission array against valid registry keys.
     *
     * @param  array<mixed>  $keys
     * @return list<string>
     */
    public static function sanitize(array $keys): array
    {
        $valid = array_flip(self::allKeys());
        $clean = [];
        foreach ($keys as $key) {
            if (is_string($key) && isset($valid[$key])) {
                $clean[] = $key;
            }
        }

        return array_values(array_unique($clean));
    }

    /**
     * Default module keys granted to each role when user.permissions is null (or when "Load Role Defaults" is clicked).
     *
     * @return list<string>
     */
    public static function defaultPermissionsForRole(string $role): array
    {
        $baseOperational = [
            'crm.pipeline_kanban',
            'crm.contacts',
            'crm.rental_applications',
            'crm.tasks',
            'crm.mailbox',
            'crm.units',
            'crm.leases',
            'crm.work_orders',
            'crm.managers_log',
            'crm.transactions',
            'crm.checklist_templates',
            'crm.documents',
            'crm.form_templates',
            'crm.clauses',
            'crm.form_packets',
            'crm.esign',
        ];

        return match ($role) {
            User::ROLE_SUPER_ADMIN,
            User::ROLE_BROKER => self::allKeys(),

            User::ROLE_PROPERTY_MANAGER => array_values(array_merge($baseOperational, [
                'crm.invoices',
                'crm.payments',
            ])),

            User::ROLE_ACCOUNTANT => array_values(array_merge($baseOperational, [
                'crm.invoices',
                'crm.payments',
                'crm.owner_statements',
            ])),

            User::ROLE_AGENT => $baseOperational,

            default => [],
        };
    }
}
