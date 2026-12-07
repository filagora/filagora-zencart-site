@guest
    @php
        $intended = request()->getRequestUri();
    @endphp
    <div class="bg-[#1f883d] text-sm text-white" data-guest-intro>
        <div class="mx-auto max-w-[1320px] px-6 py-3 md:px-10">
            If this is your first visit, check our
            <a href="https://docs.zen-cart.com/user/" target="_blank" rel="noopener noreferrer" class="font-semibold text-white underline underline-offset-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">documentation</a>.
            To post,
            <a href="{{ route('home', ['auth' => 'register', 'intended' => $intended]) }}" class="mx-1 inline-flex items-center rounded-control border border-white bg-white px-2.5 py-1 text-xs font-semibold text-[#14532d] transition hover:bg-[#dcfce7] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" data-auth-modal-url="/register">register</a>
            or
            <a href="{{ route('home', ['auth' => 'login', 'intended' => $intended]) }}" class="mx-1 inline-flex items-center rounded-control border border-white bg-white px-2.5 py-1 text-xs font-semibold text-[#14532d] transition hover:bg-[#dcfce7] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" data-auth-modal-url="/login">login</a>.
        </div>
    </div>
@endguest
