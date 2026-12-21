<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Models\Tenant;
use App\Services\Central\Peek;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * A view-only window into one Sarafi, for staff: it looks like the Sarafi's own system in a browser frame, with its
 * address on the bar and its menu on the side. Nothing can be changed from here, and every look is written down.
 */
#[Layout('layouts::admin')]
class ClientPreview extends Component
{
    public Tenant $tenant;

    public string $section = 'overview';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: 1)]
    public int $page = 1;

    public function mount(Tenant $tenant, string $section = 'overview'): void
    {
        $this->tenant = $tenant;
        $this->section = Peek::has($section) ? $section : 'overview';
        AdminLog::record('client.previewed', $this->section, $tenant->id);
    }

    public function updated(string $name): void
    {
        if ($name !== 'page') {
            $this->page = 1;
        }
    }

    public function go(int $page): void
    {
        $this->page = max(1, $page);
    }

    public function render(Peek $peek)
    {
        $error = null;
        try {
            $data = $peek->section($this->tenant, $this->section, ['from' => $this->from, 'to' => $this->to, 'q' => $this->q, 'page' => $this->page]);
        } catch (\Throwable $e) {
            report($e);
            $data = ['codes' => []];
            $error = $e->getMessage();
        }
        $label = '';
        foreach (Peek::SECTIONS as $items) {
            $label = $items[$this->section][0] ?? $label;
        }

        return view('livewire.admin.client-preview', [
            'data' => $data, 'error' => $error, 'label' => $label, 'sections' => Peek::SECTIONS,
            'domain' => $this->tenant->domains->first()?->domain,
            'filters' => in_array($this->section, ['transactions', 'expenses', 'exchanges', 'hawalas', 'activity'], true),
            'search' => in_array($this->section, ['accounts', 'transactions', 'expenses', 'exchanges', 'hawalas'], true),
        ])->title(__('Preview').' · '.$this->tenant->name)->layoutData(['back' => route('admin.clients.show', $this->tenant), 'backLabel' => $this->tenant->name, 'icon' => 'eye']);
    }
}
