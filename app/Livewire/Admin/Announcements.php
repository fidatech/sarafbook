<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Models\Central\Announcement;
use App\Models\Tenant;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Notices shown at the top of the client app: to every client or one, between two dates. */
#[Layout('layouts::admin')]
class Announcements extends Component
{
    public bool $showForm = false;

    public ?int $editing = null;

    public string $title = '';

    public string $body = '';

    public string $level = 'info';

    public string $tenantId = '';

    public string $startsOn = '';

    public string $endsOn = '';

    public bool $isActive = true;

    public function new(): void
    {
        $this->reset('editing', 'title', 'body', 'level', 'tenantId', 'endsOn');
        $this->startsOn = now()->toDateString();
        $this->isActive = true;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $a = Announcement::query()->findOrFail($id);
        $this->fill(['editing' => $a->id, 'title' => $a->title, 'body' => $a->body, 'level' => $a->level, 'tenantId' => (string) $a->tenant_id,
            'startsOn' => (string) $a->starts_on?->toDateString(), 'endsOn' => (string) $a->ends_on?->toDateString(), 'isActive' => $a->is_active]);
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'title' => 'required|string|max:150', 'body' => 'required|string|max:3000', 'level' => 'required|in:info,warning,danger',
            'tenantId' => 'nullable|exists:tenants,id', 'startsOn' => 'nullable|date', 'endsOn' => 'nullable|date|after_or_equal:startsOn',
        ]);
        $data = ['title' => $this->title, 'body' => $this->body, 'level' => $this->level, 'tenant_id' => $this->tenantId ?: null,
            'starts_on' => $this->startsOn ?: null, 'ends_on' => $this->endsOn ?: null, 'is_active' => $this->isActive];
        $a = $this->editing ? tap(Announcement::query()->findOrFail($this->editing))->update($data) : Announcement::query()->create($data + ['user_id' => auth()->id()]);
        AdminLog::record($this->editing ? 'announcement.updated' : 'announcement.created', $a->title, $a->tenant_id);
        $this->reset('showForm', 'editing');
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function remove(int $id): void
    {
        $a = Announcement::query()->findOrFail($id);
        AdminLog::record('announcement.deleted', $a->title, $a->tenant_id);
        $a->delete();
    }

    public function render()
    {
        return view('livewire.admin.announcements', [
            'rows' => Announcement::query()->with('tenant')->latest('id')->get(),
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name']),
        ])->title(__('Announcements'))->layoutData(['icon' => 'bell']);
    }
}
