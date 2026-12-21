<div
    class="flash-countdown"
    x-data="{
        end: {{ $endsAt->getTimestamp() * 1000 }},
        now: Date.now(),
        timer: null,
        init() { this.timer = setInterval(() => this.now = Date.now(), 1000); },
        get left() { return Math.max(0, this.end - this.now); },
        pad(n) { return String(n).padStart(2, '0'); },
        get days() { return Math.floor(this.left / 86400000); },
        get hours() { return this.pad(Math.floor(this.left / 3600000) % 24); },
        get minutes() { return this.pad(Math.floor(this.left / 60000) % 60); },
        get seconds() { return this.pad(Math.floor(this.left / 1000) % 60); },
    }"
    aria-label="{{ trans('storefront::flash_deals.ends_in') }}"
>
    <span class="flash-countdown-label">{{ trans('storefront::flash_deals.ends_in') }}</span>
    <span class="flash-countdown-unit"><b x-text="days"></b> {{ trans('storefront::flash_deals.days') }}</span>
    <span class="flash-countdown-unit"><b x-text="hours"></b> {{ trans('storefront::flash_deals.hours') }}</span>
    <span class="flash-countdown-unit"><b x-text="minutes"></b> {{ trans('storefront::flash_deals.minutes') }}</span>
    <span class="flash-countdown-unit"><b x-text="seconds"></b> {{ trans('storefront::flash_deals.seconds') }}</span>
</div>
