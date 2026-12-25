<div class="max-w-[980px] space-y-4" @if ($rec && in_array($rec->status, ['uploaded', 'queued', 'importing'], true)) wire:poll.3s @endif>
    @if (! $rec)
        <form class="card p-5 space-y-4" wire:ignore @submit.prevent="send()" x-data="importUpload(@js([
            'url' => route('admin.import.upload', $tenant), 'token' => csrf_token(), 'max' => $maxBytes, 'piece' => $piece,
            'text' => [
                'type' => __('Choose the .sql file exported from the old system.'),
                'large' => __('The file is larger than :s.', ['s' => $maxUpload]),
                'empty' => __('The file is empty.'),
                'session' => __('You were signed out. Open this page again and sign in.'),
                'line' => __('The connection was lost. Press the button again; the upload goes on from where it stopped.'),
            ],
        ]))">
            <div class="flex items-start gap-3">
                <x-tone-icon icon="upload" tone="brand" />
                <div>
                    <div class="font-extrabold">{{ __('Upload the SQL file of the old system') }}</div>
                    <p class="text-[13px] text-muted">{{ __('Export the whole database from the old system (phpMyAdmin → Export → SQL) and choose the file. It is read and checked first; nothing changes until you confirm.') }}</p>
                </div>
            </div>
            <label class="flex flex-col items-center justify-center gap-2 h-36 rounded-[18px] border-2 border-dashed border-line bg-[#F8FAFB] cursor-pointer hover:border-brand">
                {!! icon('file', 'w-8 h-8 text-muted') !!}
                <span class="font-bold" x-text="name || '{{ __('Choose .sql file') }}'"></span>
                <span class="text-[12px] text-muted">{{ __('Largest file the server accepts: :s', ['s' => $maxUpload]) }}</span>
                <input type="file" name="file" accept=".sql,.txt" class="sr-only" required :disabled="busy" @change="pick($event.target.files[0])">
            </label>
            <div x-cloak x-show="busy || percent > 0" class="space-y-1.5">
                <div class="h-2.5 rounded-full bg-chip overflow-hidden"><div class="h-full bg-brand rounded-full transition-all" :style="`width:${percent}%`"></div></div>
                <div class="text-[12.5px] text-muted num" dir="ltr" x-text="`${percent}% · ${(sent / 1048576).toFixed(1)} / ${((file?.size || 0) / 1048576).toFixed(1)} MB`"></div>
            </div>
            <p x-cloak x-show="error" class="error" role="alert" x-text="error"></p>
            <button class="btn-brand" :disabled="busy || !file"><span x-show="!busy">{{ __('Upload and check') }}</span><span x-cloak x-show="busy">{{ __('Uploading… keep this page open') }}</span></button>
        </form>
    @endif

    @if ($rec)
        @php $pre = $rec->precheck ?? []; @endphp
        <section class="card p-4 flex flex-wrap items-center gap-3">
            <x-tone-icon :icon="$rec->status === 'succeeded' ? 'check' : ($rec->status === 'failed' ? 'x' : 'file')" :tone="$rec->status === 'succeeded' ? 'credit' : ($rec->status === 'failed' ? 'debit' : 'brand')" />
            <div class="flex-1 min-w-0">
                <div class="font-bold num truncate" dir="ltr">{{ $rec->file_name }}</div>
                <div class="text-[12.5px] text-muted"><span class="num">{{ number_format($rec->file_size / 1048576, 1) }} MB</span> · {{ __('import.'.$rec->status) }}</div>
            </div>
            @if (in_array($rec->status, ['failed', 'succeeded'], true))
                <a href="{{ route('admin.import', ['tenant' => $tenant, 'new' => 1]) }}" class="btn-ghost btn-sm">{{ __('New import') }}</a>
            @endif
        </section>

        @if ($rec->error)
            <div class="card p-4 bg-debit-soft border-[#F2CDB8] text-debit-ink text-[14px] font-semibold">{{ $rec->error }}</div>
        @endif

        @if (in_array($rec->status, ['uploaded', 'queued', 'importing'], true))
            <div class="card p-5 flex items-center gap-3">
                <svg class="w-6 h-6 animate-spin text-brand" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                <div><div class="font-bold">{{ $rec->status === 'uploaded' ? __('Checking the file…') : __('Importing…') }}</div><div class="text-[13px] text-muted">{{ $progress }}</div></div>
            </div>
        @endif

        @if ($pre && $rec->status !== 'succeeded')
            <section class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach (['accounts' => __('Accounts'), 'entries_active' => __('Active rows'), 'entries_deleted' => __('Deleted rows'), 'hawalas' => __('Hawalas'), 'exchanges' => __('Exchanges'), 'users' => __('Users')] as $k => $l)
                    <div class="card p-3"><div class="text-[12px] text-muted font-semibold">{{ $l }}</div><div class="num font-extrabold text-[18px]">{{ number_format($pre['counts'][$k] ?? 0) }}</div></div>
                @endforeach
                <div class="card p-3 col-span-2"><div class="text-[12px] text-muted font-semibold">{{ __('Dates') }}</div><div class="num font-bold text-[13.5px]">{{ $pre['date_range'][0] ?? '' }} → {{ $pre['date_range'][1] ?? '' }}</div></div>
            </section>

            @if (! empty($pre['issues']))
                <section class="card overflow-hidden">
                    <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('What the check found') }}</div>
                    @foreach ($pre['issues'] as $issue)
                        <details class="border-b border-divider last:border-b-0">
                            <summary class="px-4 py-3 cursor-pointer flex items-start gap-2 text-[13.5px]">
                                <span class="chip bg-accent-soft text-accent-ink num shrink-0">{{ $issue['count'] ?: '!' }}</span>
                                <span dir="ltr" class="text-start">{{ $issue['message'] }}</span>
                            </summary>
                            @if (! empty($issue['rows']))
                                <pre class="px-4 pb-3 text-[11.5px] text-muted overflow-x-auto" dir="ltr">{{ json_encode($issue['rows'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                            @endif
                        </details>
                    @endforeach
                </section>
            @endif
        @endif

        @if ($rec->status === 'checked')
            <section class="card overflow-x-auto">
                <div class="px-4 py-3 border-b border-divider">
                    <div class="font-extrabold">{{ __('Currencies') }}</div>
                    <div class="text-[12.5px] text-muted">{{ __('Confirm the ISO code of each old currency and its rate (units per 1 USD). Rates do not change any balance.') }}</div>
                </div>
                <table class="t min-w-[640px]">
                    <thead><tr><th>#</th><th>{{ __('Old name') }}</th><th>{{ __('Old rate') }}</th><th class="w-[110px]">{{ __('Code') }}</th><th class="w-[150px]">{{ __('Per 1 USD') }}</th></tr></thead>
                    <tbody>
                    @foreach ($pre['currencies'] ?? [] as $c)
                        <tr class="{{ $c['code'] ? '' : 'bg-accent-soft/50' }}">
                            <td class="num text-muted">{{ $c['legacy_id'] }}</td>
                            <td>{{ $c['name'] }} <span class="text-muted">{{ $c['symbol'] }}</span> @if ($c['deleted'])<span class="chip bg-chip text-muted h-5 text-[11px]">{{ __('Deleted') }}</span>@endif</td>
                            <td class="num {{ $c['rate_ok'] ? '' : 'text-debit' }}">{{ $c['rate'] }}</td>
                            <td><input wire:model="codes.{{ $c['legacy_id'] }}" class="input h-9 num uppercase text-center" dir="ltr" maxlength="3">@error('codes.'.$c['legacy_id'])<p class="error">{{ $message }}</p>@enderror</td>
                            <td><input wire:model="rates.{{ $c['legacy_id'] }}" class="input h-9 num text-center" dir="ltr"></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>

            <section class="card p-4 space-y-3 border-debit/40">
                <div class="flex items-start gap-3">
                    <x-tone-icon icon="trash" tone="debit" />
                    <div class="text-[13.5px]">
                        <div class="font-extrabold text-debit-ink">{{ __('This replaces all data of :name.', ['name' => $tenant->name]) }}</div>
                        <div class="text-muted">{{ __('The client database is emptied and filled from this file; users get their old emails and passwords. Then every balance and statement line is compared with the old system, and if anything differs the whole import is undone.') }}</div>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 items-end">
                    <label class="flex-1 min-w-[200px]"><span class="field-label">{{ __('Type :id to confirm', ['id' => $tenant->id]) }}</span><input wire:model="confirmId" class="input num" dir="ltr" autocomplete="off"></label>
                    <button type="button" wire:click="start" class="btn-debit" wire:loading.attr="disabled">{{ __('Start import') }}</button>
                </div>
                @error('confirmId')<p class="error">{{ $message }}</p>@enderror
            </section>
        @endif

        @if ($rec->report)
            @php $rep = $rec->report; @endphp
            <section class="card overflow-hidden">
                <div class="px-4 py-3 border-b border-divider flex items-center justify-between">
                    <span class="font-extrabold">{{ __('Reconciliation with the old system') }}</span>
                    @isset($rep['seconds'])<span class="text-[12.5px] text-muted num">{{ $rep['seconds'] }} s</span>@endisset
                </div>
                @foreach ($rep['checks'] ?? [] as $chk)
                    <div class="flex items-center gap-3 px-4 py-2.5 border-b border-divider last:border-b-0">
                        <x-tone-icon :icon="$chk['passed'] ? 'check' : 'x'" :tone="$chk['passed'] ? 'credit' : 'debit'" size="w-8 h-8" />
                        <span class="flex-1 text-[13.5px]" dir="ltr">{{ $chk['name'] }}</span>
                        <span class="num text-[12.5px] text-muted">{{ number_format($chk['compared']) }} {{ __('compared') }} · {{ $chk['mismatches'] }} {{ __('different') }}</span>
                    </div>
                @endforeach
            </section>
            @if (! empty($rep['notes']))
                <section class="card p-4">
                    <div class="font-extrabold mb-2">{{ __('Notes') }}</div>
                    <ul class="list-disc ps-5 text-[13px] text-muted space-y-1" dir="ltr">@foreach ($rep['notes'] as $n)<li>{{ $n }}</li>@endforeach</ul>
                </section>
            @endif
        @endif
    @endif
</div>
