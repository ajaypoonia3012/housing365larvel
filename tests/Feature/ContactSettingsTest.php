<?php

namespace Tests\Feature;

use App\Cms\Filament\Pages\ContactSettings;
use App\Cms\Models\BlogPost;
use App\Core\Models\Setting;
use App\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_phone_whatsapp_and_office_address_render_everywhere(): void
    {
        BlogPost::create([
            'title' => 'Ontario Leasing Market Update',
            'slug' => 'ontario-leasing-market-update',
            'excerpt' => 'Latest rental trends.',
            'content' => '<p>Body</p>',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        foreach (['/', '/contact', '/blog', '/blog/ontario-leasing-market-update'] as $path) {
            $response = $this->get($path);
            $response->assertStatus(200);
            $response->assertSee('+1 (417) 804-3904', false);
            $response->assertSee('tel:+14178043904', false);
            $response->assertSee('https://wa.me/14178043904', false);
            $response->assertDontSee('335-6449', false);
            $response->assertDontSee('470-4513', false);
            $response->assertDontSee('100 Sheppard', false);
        }

        $this->get('/contact')
            ->assertSee('1108 - 250 Consumers Road, North York, ON M2J 4V6, Canada', false);

        $this->get('/')
            ->assertSee('1108 - 250 Consumers Road, North York, ON M2J 4V6, Canada', false)
            ->assertSee('const WA_NUMBER = "14178043904";', false);
    }

    public function test_admin_contact_settings_updates_phone_whatsapp_and_address_everywhere(): void
    {
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(ContactSettings::class)
            ->set('contact_phone', '+1 (416) 999-1234')
            ->set('whatsapp_number', '+1 (416) 999-5678')
            ->set('office_address', '999 Bay Street, Suite 2100, Toronto, ON M5S 3A5, Canada')
            ->set('contact_email', 'desk@housing365.ca')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('+1 (416) 999-1234', Setting::get('contact_phone'));
        $this->assertSame('+1 (416) 999-5678', Setting::get('whatsapp_number'));
        $this->assertSame('999 Bay Street, Suite 2100, Toronto, ON M5S 3A5, Canada', Setting::get('office_address'));

        $contactResp = $this->get('/contact');
        $contactResp->assertStatus(200);
        $contactResp->assertSee('+1 (416) 999-1234', false);
        $contactResp->assertSee('tel:+14169991234', false);
        $contactResp->assertSee('https://wa.me/14169995678', false);
        $contactResp->assertSee('999 Bay Street, Suite 2100, Toronto, ON M5S 3A5, Canada', false);
        $contactResp->assertSee('desk@housing365.ca', false);

        $homeResp = $this->get('/');
        $homeResp->assertStatus(200);
        $homeResp->assertSee('+1 (416) 999-1234', false);
        $homeResp->assertSee('999 Bay Street, Suite 2100, Toronto, ON M5S 3A5, Canada', false);
        $homeResp->assertSee('const WA_NUMBER = "14169995678";', false);
    }

    public function test_non_admin_user_without_settings_permission_is_forbidden_from_contact_settings(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
            'is_active' => true,
        ]);

        $this->actingAs($tenant)
            ->get('/admin/contact-settings')
            ->assertStatus(403);
    }
}
