@props(['currencies', 'selected' => null, 'model' => 'currencyId', 'label' => null, 'live' => false, 'bind' => null])
{{--
    First four currencies as buttons, the rest in a select: one tap for the usual ones.
    The choice shows at once in the browser; the server learns it with the next request (or straight away with :live).
    Inside an Alpine form, bind="currency" ties it to that form's own value instead.
--}}
<div @if ($bind) x-data="{ get v() { return {{ $bind }} }, set v(x) { {{ $bind }} = x } }" @else x-data="{ v: $wire.entangle('{{ $model }}'){{ $live ? '.live' : '' }} }" @endif>
    <span class="field-label" id="{{ $gid = 'cur-'.\Illuminate\Support\Str::random(6) }}">{{ $label ?? __('Currency') }}</span>
    <div class="flex gap-1.5" role="group" aria-labelledby="{{ $gid }}">
        <div class="seg flex-1">
            @foreach ($currencies->take(4) as $c)
                <button type="button" @click="v = {{ $c->id }}" class="seg-item num" aria-pressed="{{ $selected == $c->id ? 'true' : 'false' }}" :aria-pressed="v == {{ $c->id }} ? 'true' : 'false'">{{ $c->code }}</button>
            @endforeach
        </div>
        @if ($currencies->count() > 4)
            @php $extra = $currencies->skip(4); @endphp
            {{-- the other currencies; it stays on "More" while one of the four buttons is chosen --}}
            <select :value="[{{ $extra->pluck('id')->implode(',') }}].includes(Number(v)) ? v : ''" @change="if ($event.target.value) v = Number($event.target.value)" class="select w-[98px] text-[13px] num"
                    :class="[{{ $extra->pluck('id')->implode(',') }}].includes(Number(v)) && 'ring-2 ring-brand'" aria-label="{{ __('More currencies') }}">
                <option value="">{{ __('More') }}</option>
                @foreach ($extra as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach
            </select>
        @endif
    </div>
</div>
