<div class="row">
    <div class="col-md-8">
        <p class="help-block">{{ trans('storefront::beauty.admin_home_help') }}</p>

        @foreach ($sections as $section)
            {{ Form::checkbox("bb_home_{$section}_enabled", trans("storefront::beauty.section_{$section}"), trans('storefront::beauty.admin_show_section'), $errors, $settings) }}
        @endforeach

        {{ Form::select('bb_home_categories', trans('storefront::beauty.admin_home_categories'), $errors, $categoryChoices, setting(), ['class' => 'selectize prevent-creation', 'multiple' => true, 'help' => trans('storefront::beauty.admin_home_categories_help')]) }}

        {{ Form::select('bb_home_new_arrivals', trans('storefront::beauty.admin_home_new_arrivals'), $errors, $newArrivals, setting(), ['class' => 'selectize prevent-creation', 'data-url' => route('admin.products.index'), 'multiple' => true, 'help' => trans('storefront::beauty.admin_home_new_arrivals_help')]) }}

        {{ Form::select('bb_home_best_sellers', trans('storefront::beauty.admin_home_best_sellers'), $errors, $bestSellers, setting(), ['class' => 'selectize prevent-creation', 'data-url' => route('admin.products.index'), 'multiple' => true, 'help' => trans('storefront::beauty.admin_home_best_sellers_help')]) }}
    </div>
</div>
