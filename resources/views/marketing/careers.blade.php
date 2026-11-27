@extends('layouts.marketing')
@section('title', __('careers.title') . ' — ' . config('nexora.brand.name'))

@section('content')
<x-marketing.page-header :eyebrow="__('careers.eyebrow')" :title="__('careers.headline')" :body="__('careers.subheadline')" />

<section class="section">
    <div class="shell stack-l">
        @forelse ($openings as $department => $roles)
            <div class="stack">
                <h2 class="t-3">{{ $department }}</h2>
                <div class="panel">
                    @foreach ($roles as $role)
                        <details id="{{ $role->slug }}" style="border-bottom:1px solid var(--rule)">
                            <summary style="padding:16px 20px;cursor:pointer;list-style:none">
                                <span class="spread">
                                    <span>
                                        <span class="t-4">{{ $role->title }}</span><br>
                                        <span class="t-micro faint">{{ $role->location }} · {{ $role->employment_type }}@if($role->salary_range) · {{ $role->salary_range }}@endif</span>
                                    </span>
                                    <span class="btn btn-outline btn-sm">{{ __('careers.view_role') }}</span>
                                </span>
                            </summary>
                            <div class="panel-body prose" style="border-top:1px solid var(--rule)">
                                <p><strong>{{ $role->summary }}</strong></p>
                                {!! nl2br(e($role->description)) !!}
                                <a href="mailto:careers@nexora.io?subject={{ urlencode($role->title) }}" class="btn btn-primary" style="margin-top:16px">
                                    {{ __('careers.apply') }}
                                </a>
                            </div>
                        </details>
                    @endforeach
                </div>
            </div>
        @empty
            <x-empty :title="__('careers.empty_title')" :body="__('careers.empty_body')">
                <x-slot:action><a href="{{ route('contact') }}" class="btn btn-outline btn-sm">{{ __('nav.contact') }}</a></x-slot:action>
            </x-empty>
        @endforelse
    </div>
</section>
@endsection
