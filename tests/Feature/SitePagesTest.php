<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    public function test_about_page_is_rendered(): void
    {
        $this->get('/about')
            ->assertInertia(fn (Assert $page) => $page->component('About'));
    }

    public function test_contact_page_is_rendered(): void
    {
        $this->get('/contact')
            ->assertInertia(fn (Assert $page) => $page->component('Contact'));
    }

    public function test_artist_card_page_is_rendered(): void
    {
        $this->get('/card')
            ->assertInertia(fn (Assert $page) => $page->component('ArtistCard'));
    }

    public function test_whatsapp_number_is_shared_as_digits_only(): void
    {
        config(['services.whatsapp.number' => '+971 557 057 156']);

        $this->get('/contact')
            ->assertInertia(fn (Assert $page) => $page
                ->where('contact.whatsapp', '971557057156')
                ->where('contact.email', config('services.contact.email')));
    }

    public function test_mobile_number_is_shared_with_the_artist_card(): void
    {
        config(['services.contact.mobile' => '+254 701893050']);

        $this->get('/card')
            ->assertInertia(fn (Assert $page) => $page->where('contact.mobile', '+254 701893050'));
    }

    public function test_whatsapp_is_omitted_when_no_number_is_configured(): void
    {
        config(['services.whatsapp.number' => null]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('contact.whatsapp', null));
    }
}
