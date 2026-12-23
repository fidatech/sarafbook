<?php

namespace Tests\Feature;

use App\Http\Controllers\Site\SiteController;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Tests\TestCase;

/** The public website: pages, the address check, sign-up and "find your company". */
class SiteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // the website reads plans from the central database
        $this->artisan('migrate', ['--force' => true]);
    }

    private string $base = 'http://localhost';

    protected function tearDown(): void
    {
        Tenant::find('phpunitsignup')?->delete();
        parent::tearDown();
    }

    public function test_pages_answer_in_dari_by_default(): void
    {
        $this->get($this->base.'/')->assertOk()->assertSee('lang="fa"', false)->assertSee(__('Start free', [], 'fa'));
        $this->get($this->base.'/register')->assertOk();
        $this->get($this->base.'/login')->assertOk();
    }

    public function test_every_page_of_the_website_opens_in_three_languages(): void
    {
        foreach (['fa', 'ps', 'en'] as $locale) {
            foreach (SiteController::PAGES as $page) {
                $this->withSession(['locale' => $locale])->get($this->base.'/'.$page)->assertOk()->assertSee('/img/site/', false);
            }
        }
        $this->get($this->base.'/nothing-here')->assertNotFound();
    }

    public function test_the_price_is_shown_from_the_settings(): void
    {
        config(['atlas.price_first' => 500, 'atlas.price_yearly' => 100]);
        $this->get($this->base.'/pricing')->assertOk()->assertSee('$500')->assertSee('$100');
        $this->get($this->base.'/')->assertOk()->assertSee('$500')->assertSee('$100');
        foreach (SiteController::PAGES as $page) {
            foreach (['fa', 'ps', 'en'] as $locale) {
                $this->assertFileExists(public_path("img/site/{$locale}/dashboard.webp"));
            }
        }
    }

    public function test_address_check(): void
    {
        $this->getJson($this->base.'/register/check?name=admin')->assertJson(['ok' => false]);
        $this->getJson($this->base.'/register/check?name=ab')->assertJson(['ok' => false]);
        $this->getJson($this->base.'/register/check?name=Kabul-Star!')->assertJson(['name' => 'kabulstar', 'ok' => true]);
    }

    public function test_sign_up_creates_a_working_client(): void
    {
        $this->artisan('migrate', ['--force' => true]);
        Tenant::find('phpunitsignup')?->delete();

        $this->post($this->base.'/register', [
            'company' => 'Signup Sarafi', 'address' => 'phpunitsignup', 'name' => 'Owner', 'email' => 'Owner@Signup.af',
            'phone' => '+93700000000', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'locale' => 'ps', 'terms' => '1',
        ])->assertRedirect('http://phpunitsignup.'.config('atlas.client_domain').'/login?email=owner%40signup.af&welcome=1');

        $tenant = Tenant::find('phpunitsignup');
        $this->assertNotNull($tenant);
        $this->assertSame('+93700000000', $tenant->phone);
        $this->assertSame('trial', $tenant->subscriptions()->first()->status);
        $tenant->run(function () {
            $owner = User::where('email', 'owner@signup.af')->first();
            $this->assertTrue($owner->hasRole('Owner'));
            $this->assertSame('ps', Setting::get('locale'));
        });

        // the same address cannot be taken twice
        $this->post($this->base.'/register', ['company' => 'X', 'address' => 'phpunitsignup', 'name' => 'X', 'email' => 'x@x.af', 'phone' => '0700000000',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'locale' => 'fa', 'terms' => '1'])->assertSessionHasErrors('address');

        // find the company by its address
        $this->post($this->base.'/login', ['address' => 'phpunitsignup'])->assertRedirect('http://phpunitsignup.'.config('atlas.client_domain').'/login');
        $this->post($this->base.'/login', ['address' => 'nosuchcompany'])->assertSessionHasErrors('address');
    }

    public function test_bots_filling_the_hidden_field_are_ignored(): void
    {
        $this->post($this->base.'/register', ['website' => 'spam', 'company' => 'Bot', 'address' => 'botsarafi'])->assertRedirect();
        $this->assertNull(Tenant::find('botsarafi'));
    }
}
