@extends('layouts.app')
@section('title', __('security.two_factor_title'))

@section('page_head')
    <div class="stack-s">
        <h1 class="t-2">{{ __('security.setup_headline') }}</h1>
        <p class="muted t-small">{{ __('security.setup_subheadline') }}</p>
    </div>
@endsection

@section('content')
<form method="POST" action="{{ route('account.security.two-factor.enable') }}" class="panel" style="max-width:640px" data-pending>
    @csrf

    <div class="panel-body stack">
        <div class="field">
            <span class="label">{{ __('security.choose_method') }}</span>

            @foreach ([
                'totp'  => [__('security.method_totp'), __('security.method_totp_hint')],
                'email' => [__('security.method_email'), __('security.method_email_hint')],
                'sms'   => [__('security.method_sms'), __('security.method_sms_hint')],
            ] as $value => [$methodLabel, $methodHint])
                <label class="check" style="padding:12px;border:1px solid var(--rule);border-radius:var(--radius);margin-bottom:8px">
                    <input type="radio" name="channel" value="{{ $value }}" @checked($value === 'totp')
                           onchange="document.getElementById('totpBlock').hidden = this.value !== 'totp'">
                    <span>
                        <span class="t-small" style="font-weight:600">{{ $methodLabel }}</span><br>
                        <span class="t-micro faint">{{ $methodHint }}</span>
                    </span>
                </label>
            @endforeach
        </div>

        <div id="totpBlock" class="stack">
            <hr class="rule">

            <div class="stack-s">
                <h3 class="t-4">{{ __('security.scan_title') }}</h3>
                <p class="t-small muted">{{ __('security.scan_body') }}</p>

                <div class="row" style="align-items:flex-start">
                    {{-- Rendered client-side so no secret ever leaves as an image URL --}}
                    <div id="qrTarget" style="width:168px;height:168px;background:var(--sunken);border:1px solid var(--rule);
                                              display:grid;place-items:center;padding:8px"></div>

                    <div class="stack-s" style="flex:1">
                        <span class="label">{{ __('security.manual_key') }}</span>
                        <div class="row-tight">
                            <input class="input num" readonly value="{{ $secret }}" id="totpSecret" style="letter-spacing:.08em">
                            <button type="button" class="btn btn-outline" data-copy-from="totpSecret">{{ __('common.copy') }}</button>
                        </div>
                        <p class="hint">{{ __('security.manual_key_hint') }}</p>
                    </div>
                </div>
            </div>

            <x-field name="code" :label="__('security.confirm_code')" :hint="__('security.confirm_code_hint')"
                     inputmode="numeric" autocomplete="one-time-code" maxlength="6" />
        </div>
    </div>

    <div class="panel-foot" style="display:flex;justify-content:space-between">
        <a href="{{ route('account.security.index') }}" class="btn btn-quiet">{{ __('common.cancel') }}</a>
        <button type="submit" class="btn btn-primary" data-pending="{{ __('common.saving') }}">{{ __('security.turn_on_two_factor') }}</button>
    </div>
</form>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>
<script>
    // The provisioning URI stays in the page; nothing is round-tripped to a QR service.
    const uri = @json($uri);
    const qr = qrcode(0, 'M');
    qr.addData(uri);
    qr.make();
    document.getElementById('qrTarget').innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0 });
</script>
@endpush
@endsection
