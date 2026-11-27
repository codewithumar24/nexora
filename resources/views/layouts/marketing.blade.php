@extends('layouts.base')

@section('body')
    @include('partials.announcement')
    @include('partials.topbar')
    @include('partials.drawer')

    <main id="main">
        @yield('content')

        {{-- Every marketing page closes with the same invitation, unless it opts out. --}}
        @unless (View::hasSection('no_cta'))
            @include('partials.cta-band')
        @endunless
    </main>

    @include('partials.footer')
    @include('partials.commandbar')
@endsection
