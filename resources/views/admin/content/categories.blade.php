@extends('layouts.app')
@section('title', __('admin.categories'))

@section('page_head')
    <h1 class="t-2">{{ __('admin.categories_headline') }}</h1>
@endsection

@section('content')
<div class="grid grid-2" style="align-items:start">
    <section class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('admin.categories') }}</h2></header>
        <div class="table-wrap">
            <table class="table table-compact">
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td><span class="dot" style="color:{{ $category->color }}"></span> <span class="t-small" style="font-weight:600">{{ $category->name }}</span>
                                <div class="t-micro faint">{{ $category->description }}</div></td>
                            <td class="num-cell t-small">{{ $category->posts_count }}</td>
                            <td class="num-cell">
                                <form method="POST" action="{{ route('admin.content.categories.destroy', $category) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.category_delete_confirm') }}">&times;</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('admin.content.categories.store') }}" class="panel-foot stack-s">
            @csrf
            <div class="grid grid-2" style="gap:12px">
                <x-field name="name" :label="__('admin.category_name')" required id="catName" />
                <div class="field">
                    <label class="label" for="catColor">{{ __('admin.role_colour') }}</label>
                    <input id="catColor" class="input" type="color" name="color" value="#3346D3" style="height:42px;padding:4px">
                </div>
            </div>
            <x-field name="description" :label="__('common.description')" id="catDescription" />
            <button class="btn btn-primary btn-sm">{{ __('common.add') }}</button>
        </form>
    </section>

    <section class="panel">
        <header class="panel-head"><h2 class="t-4">{{ __('admin.tags') }}</h2></header>
        <div class="panel-body row">
            @forelse ($tags as $tag)
                <span class="badge">{{ $tag->name }} <span class="faint">{{ $tag->posts_count }}</span></span>
            @empty
                <p class="t-small muted">{{ __('admin.no_tags') }}</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
