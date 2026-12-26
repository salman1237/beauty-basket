{{-- Opens a WhatsApp chat with the store phone (Settings > Store), so both always show the same number. --}}
@php($whatsapp = substr(preg_replace('/\D/', '', (string) setting('store_phone')), -10))

@if (strlen($whatsapp) === 10)
    <a
        href="https://wa.me/880{{ $whatsapp }}?text={{ rawurlencode(trans('storefront::beauty.whatsapp_message', ['store' => setting('store_name')])) }}"
        class="bb-whatsapp"
        target="_blank"
        rel="noopener"
        aria-label="{{ trans('storefront::beauty.whatsapp_chat') }}"
        title="{{ trans('storefront::beauty.whatsapp_chat') }}"
    >
        <i class="lab la-whatsapp"></i>
    </a>
@endif
