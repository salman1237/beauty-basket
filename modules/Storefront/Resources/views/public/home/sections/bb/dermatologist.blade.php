<section class="bb-section bb-derm">
    <div class="container">
        <div class="bb-derm-banner">
            <div>
                <h2>{{ trans('storefront::beauty.derm_title') }}</h2>
                <p>{{ trans('storefront::beauty.derm_text') }}</p>
            </div>

            <a href="{{ \Illuminate\Support\Facades\Route::has('appointments.create') ? route('appointments.create') : route('contact.create') }}" class="btn btn-light">
                {{ trans('storefront::beauty.derm_cta') }}
            </a>
        </div>
    </div>
</section>
