<?php

namespace App\Cms\Filament\Pages;

use App\Cms\Models\Page as CmsPage;
use App\Core\Access\ChecksPagePermission;
use App\Core\Models\Setting;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;

class ContactSettings extends Page
{
    use ChecksPagePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.settings';
    }

    protected string $view = 'filament.pages.contact-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static \UnitEnum|string|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Contact, WhatsApp & Office';

    protected static ?string $title = 'Contact Phone, WhatsApp & Office Address Settings';

    protected static ?string $slug = 'contact-settings';

    protected static ?int $navigationSort = 97;

    public string $contact_phone = '+1 (417) 804-3904';
    public string $contact_phone_alt = '';
    public string $whatsapp_number = '+1 (417) 804-3904';
    public bool $whatsapp_enabled = true;
    public string $whatsapp_agent_name = 'Housing365 Concierge';
    public string $contact_email = 'contact@housing365.ca';
    public string $office_address = '1108 - 250 Consumers Road, North York, ON M2J 4V6, Canada';
    public string $footer_copyright = '© 2026 Housing365 Inc. All rights reserved.';

    public function mount(): void
    {
        $this->contact_phone = Setting::formatPhoneDisplay(Setting::get('contact_phone', '+1 (417) 804-3904'));
        $this->contact_phone_alt = (string) Setting::get('contact_phone_alt', '');
        $this->whatsapp_number = Setting::formatPhoneDisplay(Setting::get('whatsapp_number', $this->contact_phone), $this->contact_phone);
        $this->whatsapp_enabled = filter_var(Setting::get('whatsapp_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $this->whatsapp_agent_name = (string) (Setting::get('whatsapp_agent_name', 'Housing365 Concierge') ?: 'Housing365 Concierge');
        $this->contact_email = (string) (Setting::get('contact_email', 'contact@housing365.ca') ?: 'contact@housing365.ca');
        $this->office_address = (string) (Setting::get('office_address', '1108 - 250 Consumers Road, North York, ON M2J 4V6, Canada') ?: '1108 - 250 Consumers Road, North York, ON M2J 4V6, Canada');
        $this->footer_copyright = (string) (Setting::get('footer_copyright', '© 2026 Housing365 Inc. All rights reserved.') ?: '© 2026 Housing365 Inc. All rights reserved.');
    }

    public function syncWhatsAppWithPrimaryPhone(): void
    {
        $this->whatsapp_number = trim($this->contact_phone);
    }

    public function save(): void
    {
        $validated = $this->validate([
            'contact_phone' => 'required|string|max:40',
            'contact_phone_alt' => 'nullable|string|max:40',
            'whatsapp_number' => 'required|string|max:40',
            'whatsapp_enabled' => 'boolean',
            'whatsapp_agent_name' => 'required|string|max:80',
            'contact_email' => 'required|email|max:150',
            'office_address' => 'required|string|max:255',
            'footer_copyright' => 'nullable|string|max:255',
        ]);

        $primaryPhone = trim($validated['contact_phone']);
        $whatsappPhone = trim($validated['whatsapp_number']);

        Setting::set('contact_phone', $primaryPhone, 'contact', 'text', 'Primary Phone');
        Setting::set('contact_phone_alt', trim((string) ($validated['contact_phone_alt'] ?? '')), 'contact', 'text', 'Secondary Phone');
        Setting::set('whatsapp_number', $whatsappPhone, 'contact', 'text', 'Official WhatsApp Number');
        Setting::set('whatsapp_enabled', $validated['whatsapp_enabled'] ? '1' : '0', 'contact', 'boolean', 'Enable WhatsApp Chatbot Widget');
        Setting::set('whatsapp_agent_name', trim($validated['whatsapp_agent_name']), 'contact', 'text', 'WhatsApp Agent Display Name');
        Setting::set('contact_email', trim($validated['contact_email']), 'contact', 'text', 'Contact Email');
        Setting::set('office_address', trim($validated['office_address']), 'contact', 'text', 'Head Office Address');

        if (filled($validated['footer_copyright'] ?? null)) {
            Setting::set('footer_copyright', trim((string) $validated['footer_copyright']), 'brand', 'text', 'Copyright');
        }

        if (Schema::hasTable('pages')) {
            CmsPage::where('slug', 'contact')
                ->where(function ($q): void {
                    $q->whereNull('hero_cta_link')
                        ->orWhere('hero_cta_link', '')
                        ->orWhere('hero_cta_link', 'like', 'tel:%');
                })
                ->update(['hero_cta_link' => 'tel:' . Setting::telHref($primaryPhone)]);
        }

        Notification::make()
            ->title('Contact & Address Settings Updated')
            ->body('Phone, WhatsApp number, email, and office address have been updated everywhere on the website.')
            ->success()
            ->send();
    }
}
