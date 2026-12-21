<?php

namespace Tests\Feature;

use Tests\TestCase;

class CentralRoutesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // the website reads plans from the central database
        $this->artisan('migrate', ['--force' => true]);
    }

    public function test_central_domain_has_the_website_and_the_control_panel(): void
    {
        $this->get('http://localhost/')->assertOk();
        $this->get('http://localhost/admin')->assertRedirect();
        $this->get('http://localhost/admin/login')->assertOk()->assertSee(__('SarafBook'));
    }

    public function test_dari_is_the_default_language_and_can_be_changed(): void
    {
        $this->get('http://localhost/admin/login')->assertSee('lang="fa" dir="rtl"', false);
        $this->get('http://localhost/language/en')->assertRedirect();
        $this->get('http://localhost/admin/login')->assertSee('lang="en" dir="ltr"', false);
    }
}
