{{-- A link for address harvesters only: out of every visitor's sight and reach, assistive technology
     included. The script behind it belongs to the host, so there is no link until its address is set.
     Pass `emptyBox` for the second form, a link around an empty box. --}}
@if(filled(config('spam.honeypot_trap.url')))
@if($emptyBox ?? false)
<a href="{{ config('spam.honeypot_trap.url') }}" aria-hidden="true" tabindex="-1"><div style="height: 0px; width: 0px;"></div></a>
@else
<div style="display: none;" aria-hidden="true"><a href="{{ config('spam.honeypot_trap.url') }}">{{ config('spam.honeypot_trap.text') }}</a></div>
@endif
@endif
