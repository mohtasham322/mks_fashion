<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsappButtonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function setStore(array $changes): void
    {
        Setting::put('store', array_replace_recursive(Setting::get('store', []), $changes));
    }

    public function test_numbers_are_normalised_for_wa_me(): void
    {
        $this->assertSame('https://wa.me/923001234567', whatsapp_url('0300 1234567'));
        $this->assertSame('https://wa.me/923001234567', whatsapp_url('+92 300 1234567'));
        $this->assertSame('https://wa.me/923001234567', whatsapp_url('0092-300-1234567'));
        $this->assertSame('https://wa.me/923001234567?text=Hi%20there', whatsapp_url('03001234567', 'Hi there'));
        $this->assertNull(whatsapp_url(''));
        $this->assertNull(whatsapp_url('123'));
    }

    public function test_button_is_hidden_until_a_number_is_set(): void
    {
        $this->get(route('home'))->assertDontSee('class="wa-float"', false);

        $this->setStore(['contact' => ['whatsapp' => '0300 1234567']]);

        $this->get(route('home'))->assertSee('class="wa-float"', false)->assertSee('https://wa.me/923001234567', false);
    }

    public function test_button_can_be_switched_off(): void
    {
        $this->setStore(['contact' => ['whatsapp' => '0300 1234567'], 'whatsappButton' => ['enabled' => false]]);

        $this->get(route('home'))->assertDontSee('class="wa-float"', false);
    }

    public function test_admin_sets_the_number_in_settings(): void
    {
        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail());

        Livewire::test(Settings::class)
            ->set('s.contact.whatsapp', '0321 7654321')
            ->set('s.whatsappButton.message', 'Hello MKS!')
            ->call('saveStore')
            ->assertHasNoErrors();

        $this->get(route('shop'))->assertSee('https://wa.me/923217654321?text=Hello%20MKS%21', false);
    }

    public function test_invalid_whatsapp_number_is_rejected(): void
    {
        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail());

        Livewire::test(Settings::class)->set('s.contact.whatsapp', '12345 67')->call('saveStore')->assertHasErrors('s.contact.whatsapp');
    }
}
