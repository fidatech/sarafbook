<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\Tenancy\ClientCreator;
use App\Support\Central\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Stancl\Tenancy\Database\Models\Domain;
use Throwable;

/** The public website: home page, self sign-up with a free trial, and "find your company" sign-in. */
class SiteController extends Controller
{
    /** Addresses a client cannot take. */
    public const RESERVED = ['www', 'admin', 'app', 'api', 'mail', 'webmail', 'cpanel', 'whm', 'ftp', 'smtp', 'pop', 'imap', 'ns1', 'ns2',
        'demo', 'stage', 'staging', 'test', 'dev', 'help', 'support', 'docs', 'blog', 'status', 'login', 'register', 'billing', 'erp',
        'fida', 'fidaerp', 'sarafbook', 'atlas', 'static', 'cdn', 'assets', 'autodiscover', 'autoconfig', 'cpcalendars', 'cpcontacts', 'webdisk'];

    /** The pages of the website besides the home page; each is the view site.<name>. */
    public const PAGES = ['features', 'reporting', 'pricing', 'moving', 'security', 'help', 'contact'];

    public function home(): View
    {
        return view('site.home');
    }

    public function page(string $page): View
    {
        return view('site.'.$page);
    }

    public function registerForm(): View
    {
        return view('site.register', ['base' => config('atlas.client_domain'), 'trialDays' => (int) config('atlas.trial_days')]);
    }

    public function check(Request $request): JsonResponse
    {
        $sub = $this->normalize((string) $request->query('name'));

        return response()->json(['name' => $sub, 'ok' => $this->problem($sub) === null, 'message' => $this->problem($sub)]);
    }

    public function register(Request $request): RedirectResponse
    {
        // a filled hidden field is a bot
        if (filled($request->input('website'))) {
            return back();
        }
        $request->merge(['address' => $this->normalize((string) $request->input('address'))]);
        $data = $request->validate([
            'company' => ['required', 'string', 'min:2', 'max:120'],
            'address' => ['required', 'string', function ($attr, $value, $fail) {
                if ($why = $this->problem($value)) {
                    $fail($why);
                }
            }],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'min:7', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'locale' => ['required', 'in:fa,ps,en'],
            'terms' => ['accepted'],
        ], [], [
            'company' => __('company name'), 'address' => __('address'), 'name' => __('your name'), 'phone' => __('phone'),
        ]);

        @set_time_limit(180);
        $domain = $data['address'].'.'.config('atlas.client_domain');
        try {
            app(ClientCreator::class)->create([
                'id' => $data['address'], 'name' => $data['company'], 'domain' => $domain, 'locale' => $data['locale'],
                'trial_days' => (int) Settings::get('trial_days'),
                'owner_phone' => $data['phone'], 'review' => 'new',
                'owner_name' => $data['name'], 'owner_email' => strtolower($data['email']), 'owner_password' => $data['password'],
            ]);
            $tenant = Tenant::query()->findOrFail($data['address']);
            $tenant->phone = $data['phone'];
            $tenant->signed_up_at = now()->toDateTimeString();
            $tenant->save();
        } catch (Throwable $e) {
            report($e);
            Tenant::find($data['address'])?->delete();

            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['address' => __('Your system could not be created right now. Please try again in a minute or contact us on WhatsApp.')]);
        }
        Log::info('New client signed up', ['id' => $data['address'], 'company' => $data['company'], 'phone' => $data['phone']]);

        return redirect()->away($request->getScheme().'://'.$domain.$this->port($request).'/login?'.http_build_query(['email' => strtolower($data['email']), 'welcome' => 1]));
    }

    public function loginForm(): View
    {
        return view('site.login', ['base' => config('atlas.client_domain')]);
    }

    /** "Find your company": by its address, or by the email of one of its users. */
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['address' => ['required', 'string', 'max:150']]);
        $q = strtolower(trim($data['address']));
        $q = preg_replace('#^https?://#', '', $q);
        $q = explode('/', $q)[0];
        $domain = str_contains($q, '.') ? $q : $q.'.'.config('atlas.client_domain');

        if (! Domain::query()->where('domain', $domain)->exists()) {
            return back()->withInput()->withErrors(['address' => __('No company with this address. Check the spelling, or ask your manager for the address.')]);
        }

        return redirect()->away($request->getScheme().'://'.$domain.$this->port($request).'/login');
    }

    private function port(Request $request): string
    {
        return in_array($request->getPort(), [80, 443], true) ? '' : ':'.$request->getPort();
    }

    private function normalize(string $value): string
    {
        $value = strtolower(trim($value));
        $base = '.'.config('atlas.client_domain');
        if (str_ends_with($value, $base)) {
            $value = substr($value, 0, -strlen($base));
        }

        return preg_replace('/[^a-z0-9]/', '', $value);
    }

    private function problem(string $sub): ?string
    {
        if (strlen($sub) < 3 || strlen($sub) > 30) {
            return __('Use 3 to 30 English letters or digits.');
        }
        if (! preg_match('/^[a-z][a-z0-9]*$/', $sub)) {
            return __('Only English letters and digits, starting with a letter.');
        }
        if (in_array($sub, self::RESERVED, true) || Tenant::query()->whereKey($sub)->exists()
            || Domain::query()->where('domain', $sub.'.'.config('atlas.client_domain'))->exists()) {
            return __('This address is taken. Try another one.');
        }
        // the client database name must fit MySQL's 64 characters
        if (strlen(config('tenancy.database.prefix').$sub.'_import') > 64) {
            return __('This address is too long.');
        }

        return null;
    }
}
