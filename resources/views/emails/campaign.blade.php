<x-mail::message>
{!! $bodyHtml !!}

<x-mail::button :url="config('app.url')">
{{ __('mail.open_nexora') }}
</x-mail::button>

{{ __('mail.regards') }}<br>
{{ config('nexora.brand.name') }}

<x-slot:subcopy>
{{ __('mail.campaign_footer') }}
</x-slot:subcopy>
</x-mail::message>
