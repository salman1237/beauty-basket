<div class="row">
    <div class="col-md-8">
        {{ Form::textarea('seo_text', trans('brand::attributes.seo_text'), $errors, $brand, ['rows' => 6]) }}
        {{ Form::textarea('faq_text', trans('brand::attributes.faq_text'), $errors, $brand, ['rows' => 8]) }}

        @include('meta::admin.meta_fields', ['entity' => $brand])
    </div>
</div>
