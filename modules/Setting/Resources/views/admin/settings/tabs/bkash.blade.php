<div class="row">
    <div class="col-md-8">
        {{ Form::checkbox('bkash_enabled', trans('setting::attributes.bkash_enabled'), trans('setting::settings.form.enable_bkash'), $errors, $settings) }}
        {{ Form::text('translatable[bkash_label]', trans('setting::attributes.translatable.bkash_label'), $errors, $settings, ['required' => true]) }}
        {{ Form::textarea('translatable[bkash_description]', trans('setting::attributes.translatable.bkash_description'), $errors, $settings, ['rows' => 3, 'required' => true]) }}
        {{ Form::text('bkash_merchant_number', trans('setting::attributes.bkash_merchant_number'), $errors, $settings) }}

        <div class="form-group">
            <label for="bkash_qr_image">{{ trans('setting::attributes.bkash_qr_image') }}</label>

            <div class="single-file-holder {{ isset($settings['bkash_qr_image']) && $settings['bkash_qr_image'] ? '' : 'not-selected' }}">
                @if (isset($settings['bkash_qr_image']) && $settings['bkash_qr_image'])
                    <div class="preview-image" style="max-width:200px;">
                        <img src="{{ $settings['bkash_qr_image'] }}" alt="Bkash QR" style="max-width:100%;">
                    </div>
                @endif

                <input type="file" name="bkash_qr_image_file" id="bkash_qr_image" class="form-control" accept="image/*">
                <input type="hidden" name="bkash_qr_image" value="{{ $settings['bkash_qr_image'] ?? '' }}">
                <small class="help-text">Upload Bkash QR Code image (JPG/PNG)</small>
            </div>
        </div>
    </div>
</div>
