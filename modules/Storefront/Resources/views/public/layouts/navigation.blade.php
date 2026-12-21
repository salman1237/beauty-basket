<section class="navigation-wrap">
    <div class="container">
        <div class="navigation-inner">
            @include('storefront::public.layouts.navigation.category_menu')
            @include('storefront::public.layouts.navigation.primary_menu')
            @include('storefront::public.layouts.navigation.brands_panel')
        </div>
    </div>
</section>

@include('storefront::public.layouts.flash_deal_pills')

@include('storefront::public.layouts.navigation.bottom_navigation_menu')
