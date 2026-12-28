<div class="row">
    <div class="col-md-8">
        {{ Form::checkbox('steadfast_enabled', trans('setting::attributes.steadfast_enabled'), trans('setting::settings.form.enable_steadfast'), $errors, $settings) }}
        {{ Form::text('steadfast_api_key', trans('setting::attributes.steadfast_api_key'), $errors, $settings, ['autocomplete' => 'off']) }}
        {{ Form::password('steadfast_secret_key', trans('setting::attributes.steadfast_secret_key'), $errors, $settings, ['autocomplete' => 'new-password']) }}

        <div class="form-group">
            <div class="col-md-9 col-md-offset-3">
                <button type="button" class="btn btn-default" id="steadfast-test" data-url="{{ route('admin.steadfast.test') }}">
                    {{ trans('setting::settings.form.steadfast_test') }}
                </button>

                <span class="help-block" id="steadfast-test-result" role="status"></span>
            </div>
        </div>

        <div class="form-group">
            <label class="col-md-3 control-label text-left">{{ trans('setting::settings.form.steadfast_webhook_url') }}</label>

            <div class="col-md-9">
                <input type="text" class="form-control" value="{{ LaravelLocalization::getNonLocalizedURL(route('webhooks.steadfast')) }}" readonly onfocus="this.select()">
            </div>
        </div>

        <div class="form-group">
            <label class="col-md-3 control-label text-left">{{ trans('setting::settings.form.steadfast_webhook_token') }}</label>

            <div class="col-md-9">
                <input type="text" class="form-control" value="{{ setting('steadfast_webhook_token') }}" readonly onfocus="this.select()">
                <span class="help-block">{{ trans('setting::settings.form.steadfast_webhook_help') }}</span>
            </div>
        </div>
    </div>
</div>
