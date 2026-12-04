<div {{ $attributes->class(['smart-captcha'])->merge(['style' => 'height: 100px']) }}
     data-sitekey="{{ $clientKey }}"
     @if($widgetLanguage) data-hl="{{ $widgetLanguage }}" @endif
></div>
@if($script)
    @once
        <script src="{{ $scriptUrl }}" defer></script>
    @endonce
@endif
