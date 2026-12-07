{{--
    A ban's reason and length: ban_reason, ban_duration and ban_until, as BanUserAction takes
    them. Shared by the "also ban the author" controls and the member page.
--}}
@php
    $fieldClass = 'border border-[#d8dce2] bg-white px-3 py-2 text-sm text-[#0f2133] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]';
    $chosenDuration = old('ban_duration', '30d');
@endphp
<div class="grid gap-2 sm:grid-cols-[1fr_auto]">
    <input type="text" name="ban_reason" maxlength="4000" value="{{ old('ban_reason') }}" class="w-full min-w-0 {{ $fieldClass }}" placeholder="Ban reason" aria-label="Ban reason">
    <select name="ban_duration" class="{{ $fieldClass }}" aria-label="Ban length">
        @foreach(\App\Actions\BanUserAction::DURATIONS + ['permanent' => 'Permanent', 'custom' => 'Custom date…'] as $value => $label)
            <option value="{{ $value }}" @selected($chosenDuration === $value)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<label class="grid gap-1 text-xs text-[#5c6570]">
    Custom end date <span class="font-normal">(used only when “Custom date…” is selected)</span>
    <input type="datetime-local" name="ban_until" value="{{ old('ban_until') }}" class="{{ $fieldClass }}">
</label>
