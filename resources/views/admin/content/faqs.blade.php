@extends('layouts.app')
@section('title', __('nav.faqs'))

@section('page_head')
    <h1 class="t-2">{{ __('admin.faqs_headline') }}</h1>
    @permission('content.manage')<button class="btn btn-primary" data-modal-open="faqModal">{{ __('admin.new_faq') }}</button>@endpermission
@endsection

@section('content')
<div class="stack">
    @forelse ($faqs as $group => $items)
        <section class="panel">
            <header class="panel-head"><h2 class="t-4">{{ ucfirst($group) }}</h2><span class="badge">{{ $items->count() }}</span></header>
            <div class="panel-body stack-s">
                @foreach ($items as $faq)
                    <form method="POST" action="{{ route('admin.content.faqs.update', $faq) }}" class="stack-s"
                          style="padding-block:12px;border-bottom:1px solid var(--rule)">
                        @csrf @method('PUT')
                        <input type="hidden" name="group" value="{{ $faq->group }}">
                        <x-field name="question" :label="__('admin.question')" :value="$faq->question" required :id="'q'.$faq->id" />
                        <x-field name="answer" type="textarea" :label="__('admin.answer')" :value="$faq->answer" required rows="3" :id="'a'.$faq->id" />
                        <div class="spread">
                            <label class="check"><input type="checkbox" name="is_published" value="1" @checked($faq->is_published)><span class="t-micro">{{ __('status.published') }}</span></label>
                            <div class="row-tight">
                                <button class="btn btn-primary btn-sm">{{ __('common.save') }}</button>
                                <button type="submit" formaction="{{ route('admin.content.faqs.destroy', $faq) }}" formmethod="POST"
                                        class="btn btn-quiet btn-sm" data-confirm="{{ __('admin.faq_delete_confirm') }}">{{ __('common.delete') }}</button>
                            </div>
                        </div>
                    </form>
                @endforeach
            </div>
        </section>
    @empty
        <x-empty :title="__('admin.no_faqs')" />
    @endforelse
</div>

<div class="overlay" id="faqModal" role="dialog" aria-modal="true" aria-labelledby="faqTitle">
    <form method="POST" action="{{ route('admin.content.faqs.store') }}" class="modal">
        @csrf
        <div class="modal-head"><h2 class="t-3" id="faqTitle">{{ __('admin.new_faq') }}</h2></div>
        <div class="modal-body stack">
            <x-field name="question" :label="__('admin.question')" required id="newQuestion" />
            <x-field name="answer" type="textarea" :label="__('admin.answer')" required rows="4" id="newAnswer" />
            <div class="grid grid-2" style="gap:12px">
                <x-field name="group" :label="__('admin.faq_group')" required id="newGroup"
                         :options="['general' => __('admin.group_general'), 'product' => __('admin.group_product'), 'billing' => __('admin.group_billing'), 'security' => __('admin.group_security')]" />
                <x-field name="sort_order" type="number" :label="__('admin.sort_order')" value="0" id="newSort" />
            </div>
            <label class="check"><input type="checkbox" name="is_published" value="1" checked><span>{{ __('status.published') }}</span></label>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-quiet" data-modal-close>{{ __('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('common.create') }}</button>
        </div>
    </form>
</div>
@endsection
