<?php

namespace App\Livewire\Tenant\Settings;

use App\Models\Account;
use App\Models\AccountGrade;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Grades extends Component
{
    public ?int $editing = null;

    public string $code = '';

    public string $name_ps = '';

    public string $name_fa = '';

    public string $name_en = '';

    public function edit(?int $id = null): void
    {
        $this->resetValidation();
        $this->editing = $id ?? 0;
        $g = $id ? AccountGrade::query()->findOrFail($id) : null;
        $this->code = (string) $g?->code;
        $this->name_ps = (string) $g?->name_ps;
        $this->name_fa = (string) $g?->name_fa;
        $this->name_en = (string) $g?->name_en;
    }

    public function save(): void
    {
        $data = $this->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('account_grades', 'code')->ignore($this->editing ?: null)],
            'name_ps' => 'nullable|string|max:50', 'name_fa' => 'nullable|string|max:50', 'name_en' => 'nullable|string|max:50',
        ]);
        AccountGrade::query()->updateOrCreate(['id' => $this->editing ?: null], $data + ($this->editing ? [] : ['sort' => (int) AccountGrade::query()->max('sort') + 1]));
        $this->editing = null;
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function remove(int $id): void
    {
        $g = AccountGrade::query()->findOrFail($id);
        if (Account::query()->where('grade_id', $id)->exists()) {
            $g->update(['is_active' => ! $g->is_active]);

            return;
        }
        $g->delete();
    }

    public function render()
    {
        return view('livewire.tenant.settings.grades', [
            'grades' => AccountGrade::query()->withCount('accounts')->orderBy('sort')->orderBy('code')->get(),
        ])->title(__('Account grades'))->layoutData(['back' => route('administration')]);
    }
}
