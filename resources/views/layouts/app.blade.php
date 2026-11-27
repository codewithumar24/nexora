@extends('layouts.base')

@section('body')
    <div class="app">
        @include('partials.sidebar')
        <div class="side-scrim" aria-hidden="true"></div>

        <div style="min-width:0">
            @if ($impersonating ?? false)
                <div class="strip" style="background:var(--signal)">
                    <div class="shell strip-inner">
                        <span>{{ __('admin.impersonation_banner', ['name' => auth()->user()->name]) }}</span>
                        <form method="POST" action="{{ route('admin.stop-impersonating') }}">
                            @csrf
                            <button class="btn btn-sm" style="background:#fff;color:var(--signal)">{{ __('admin.stop_impersonating') }}</button>
                        </form>
                    </div>
                </div>
            @endif

            @include('partials.workbar')

            <main id="main" class="work">
                @hasSection('page_head')
                    <div class="page-head">
                        @yield('page_head')
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.commandbar')
@endsection
