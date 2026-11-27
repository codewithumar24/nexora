@props(['status'])

@php
    $map = [
        'active'      => ['positive', __('status.active')],
        'connected'   => ['positive', __('status.connected')],
        'paid'        => ['positive', __('status.paid')],
        'ready'       => ['positive', __('status.ready')],
        'published'   => ['positive', __('status.published')],
        'resolved'    => ['positive', __('status.resolved')],
        'operational' => ['positive', __('status.operational')],
        'trialing'    => ['brand',    __('status.trialing')],
        'open'        => ['brand',    __('status.open')],
        'syncing'     => ['brand',    __('status.syncing')],
        'in_progress' => ['brand',    __('status.in_progress')],
        'scheduled'   => ['brand',    __('status.scheduled')],
        'new'         => ['brand',    __('status.new')],
        'pending'     => ['caution',  __('status.pending')],
        'past_due'    => ['caution',  __('status.past_due')],
        'queued'      => ['caution',  __('status.queued')],
        'draft'       => ['caution',  __('status.draft')],
        'degraded'    => ['caution',  __('status.degraded')],
        'generating'  => ['caution',  __('status.generating')],
        'processing'  => ['caution',  __('status.processing')],
        'suspended'   => ['signal',   __('status.suspended')],
        'banned'      => ['signal',   __('status.banned')],
        'failed'      => ['signal',   __('status.failed')],
        'error'       => ['signal',   __('status.error')],
        'cancelled'   => ['signal',   __('status.cancelled')],
        'expired'     => ['signal',   __('status.expired')],
        'overdue'     => ['signal',   __('status.overdue')],
    ];

    [$tone, $label] = $map[$status] ?? ['', ucfirst(str_replace('_', ' ', (string) $status))];
@endphp

<span class="badge {{ $tone ? 'badge-'.$tone : '' }}">
    <span class="dot" aria-hidden="true"></span>{{ $label }}
</span>
