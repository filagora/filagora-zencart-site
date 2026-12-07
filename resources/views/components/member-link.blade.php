{{-- A member's name: a link to the profile for someone signed in, plain text for a guest, whom the profile only redirects to sign in (#33). --}}
@props(['user'])
@auth<a {{ $attributes }} href="{{ route('members.show', ['user' => $user]) }}">{{ $slot }}</a>@else<span>{{ $slot }}</span>@endauth