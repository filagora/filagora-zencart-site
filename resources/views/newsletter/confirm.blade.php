@extends('layouts.main')

@section('title', $valid ? 'Confirm Your Subscription' : 'Newsletter Link')
@section('meta_description', 'Confirm your Zen Cart newsletter subscription.')
@section('main_class', '')

@section('content')
    <section class="bg-[color:var(--color-site-panel)] py-12 sm:py-16">
        <div class="cms-page-shell !max-w-[760px] !py-0">
            <div class="rounded-2xl border border-[#e6dccb] bg-white p-8 text-center shadow-[0_14px_28px_rgba(15,33,51,0.06)]">
                @if ($valid)
                    <h1 class="text-4xl font-black text-[#0f2133]">Confirm your subscription</h1>
                    <p class="mt-4 text-[1rem] leading-7 text-[#4b5968]">Press the button to receive the Zen Cart newsletter by email.</p>
                    <form method="post" action="{{ $action }}" class="mt-6">
                        @csrf
                        <button type="submit" class="ui-btn-primary">Confirm subscription</button>
                    </form>
                @else
                    <h1 class="text-4xl font-black text-[#0f2133]">This link is no longer valid</h1>
                    <p class="mt-4 text-[1rem] leading-7 text-[#4b5968]">It may have been used already or replaced by a newer one, or the subscription has changed since.@if(app(\Filagora\Newsletters\Services\Subscribers::class)->signupsOpen()) You can sign up again.@endif</p>
                    @if(app(\Filagora\Newsletters\Services\Subscribers::class)->signupsOpen())
                        <a href="{{ route('newsletter.show') }}" class="ui-btn-primary mt-6">Newsletter Signup</a>
                    @endif
                @endif
            </div>
        </div>
    </section>
@endsection
