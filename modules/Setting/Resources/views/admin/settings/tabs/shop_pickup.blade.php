<div class="row">
    <div class="col-md-8">
        {{ Form::checkbox('shop_pickup_enabled', trans('setting::attributes.shop_pickup_enabled'), trans('setting::settings.form.enable_shop_pickup'), $errors, $settings) }}
        {{ Form::text('translatable[shop_pickup_label]', trans('setting::attributes.translatable.shop_pickup_label'), $errors, $settings, ['required' => true]) }}
        {{ Form::number('shop_pickup_cost', trans('setting::attributes.shop_pickup_cost'), $errors, $settings, ['min' => 0, 'required' => true]) }}
    </div>
</div>
