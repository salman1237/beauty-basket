<div class="row">
    <div class="col-md-8">
        <p class="help-block">{{ trans('storefront::beauty.admin_home_help') }}</p>

        @foreach ($sections as $section)
            {{ Form::checkbox("bb_home_{$section}_enabled", trans("storefront::beauty.section_{$section}"), trans('storefront::beauty.admin_show_section'), $errors, $settings) }}
        @endforeach
    </div>
</div>
