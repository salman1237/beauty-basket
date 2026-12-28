@if (\Modules\Storefront\MetaPixel::id())
    <script>
        window.fbq && fbq('track', {{ \Illuminate\Support\Js::from($event) }}, {{ \Illuminate\Support\Js::from($data) }}, {{ \Illuminate\Support\Js::from(['eventID' => $eventId ?? (string) \Illuminate\Support\Str::uuid()]) }});
    </script>
@endif
