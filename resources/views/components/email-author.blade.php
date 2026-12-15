{{-- A moderator's "Email" link to a queue item's author: a mailto with the item's name as the subject, like the one on a plugin page's releases. Shown as a button in the item's action row; `classes` sets its look. Not shown for yourself or an author with no address. --}}
@props(['user', 'subject' => '', 'classes' => 'inline-flex items-center rounded-pill border border-[#cabca8] bg-white px-2 py-0.5 text-[11px] font-semibold text-[#304458] transition hover:border-[#8f3f1f] hover:text-[#8f3f1f]'])
@if($user && filled($user->email) && (int) $user->getKey() !== (int) auth()->id())
    <a href="mailto:{{ $user->email }}?subject={{ rawurlencode(trim($subject)) }}" {{ $attributes->class($classes) }}>Email</a>
@endif
