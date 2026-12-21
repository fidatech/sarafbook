<?php

namespace App\Livewire\Tenant\Settings;

use App\Http\Controllers\Tenant\BrandController;
use App\Models\Setting;
use App\Support\Cal;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class Company extends Component
{
    use WithFileUploads;

    public string $company_name = '';

    /** @var list<string> */
    public array $phones = [''];

    public string $company_email = '';

    public string $company_address = '';

    public string $locale = 'fa';

    public string $calendar = 'gregorian';

    public string $statement_footer = '';

    public $logo = null;

    public function mount(): void
    {
        $this->company_name = (string) Setting::get('company_name', tenant('name'));
        $phones = Setting::list('company_phones');
        if (! $phones && ($old = Setting::get('company_phone'))) {
            $phones = [$old];
        }
        $this->phones = $phones ?: [''];
        $this->company_email = (string) Setting::get('company_email', '');
        $this->company_address = (string) Setting::get('company_address', '');
        $this->locale = (string) (Setting::get('locale') ?: tenant('locale') ?: 'fa');
        $this->calendar = (string) (Setting::get('calendar') ?: 'gregorian');
        $this->statement_footer = (string) Setting::get('statement_footer', '');
    }

    public function addPhone(): void
    {
        if (count($this->phones) < 6) {
            $this->phones[] = '';
        }
    }

    public function removePhone(int $i): void
    {
        unset($this->phones[$i]);
        $this->phones = array_values($this->phones) ?: [''];
    }

    public function updatedLogo(): void
    {
        $this->validate(['logo' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:3072']], [], ['logo' => __('logo')]);

        // Square-ish PNG, at most 512 px: small enough for slow internet, sharp enough for print.
        $png = $this->resize($this->logo->getRealPath());
        Storage::disk('local')->put(BrandController::PATH, $png);
        Setting::put('logo_version', substr(sha1($png), 0, 10));
        $this->logo = null;
        activity('settings')->log('logo changed');
        $this->dispatch('toast', message: __('Logo saved.'));
    }

    public function removeLogo(): void
    {
        Storage::disk('local')->delete(BrandController::PATH);
        Setting::put('logo_version', null);
        $this->dispatch('toast', message: __('Logo removed.'));
    }

    private function resize(string $path): string
    {
        if (! function_exists('imagecreatefromstring') || ! ($src = @imagecreatefromstring((string) file_get_contents($path)))) {
            return (string) file_get_contents($path);
        }
        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min(1, 512 / max($w, $h));
        [$nw, $nh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagepng($dst, null, 8);

        return (string) ob_get_clean();
    }

    public function save(): void
    {
        $this->phones = array_map(fn ($p) => trim((string) $p), $this->phones);
        $data = $this->validate([
            'company_name' => 'required|string|max:150',
            'phones' => 'array|max:6',
            'phones.*' => 'nullable|string|max:40',
            'company_email' => 'nullable|email|max:150',
            'company_address' => 'nullable|string|max:255',
            'locale' => 'required|in:ps,fa,en',
            'calendar' => 'required|in:gregorian,shamsi,qamari',
            'statement_footer' => 'nullable|string|max:500',
        ], [], ['phones.*' => __('phone'), 'company_email' => __('email')]);

        $phones = array_values(array_filter($this->phones, 'filled'));
        Setting::put('company_name', $data['company_name']);
        Setting::put('company_phones', json_encode($phones, JSON_UNESCAPED_UNICODE));
        Setting::put('company_phone', $phones[0] ?? null);
        Setting::put('company_email', $data['company_email'] ?: null);
        Setting::put('company_address', $data['company_address'] ?: null);
        Setting::put('locale', $data['locale']);
        Setting::put('calendar', $data['calendar']);
        Cal::forget();
        Setting::put('statement_footer', $data['statement_footer'] ?: null);
        $this->phones = $phones ?: [''];
        activity('settings')->log('company settings updated');
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function render()
    {
        return view('livewire.tenant.settings.company', ['logoUrl' => company_logo_url()])->title(__('Company'))->layoutData(['back' => route('administration')]);
    }
}
