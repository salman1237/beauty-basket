@if (filled($product->how_to_use))
    <div id="how-to-use" class="tab-pane custom-page-content">
        <div class="content">{!! nl2br(e($product->how_to_use)) !!}</div>
    </div>
@endif
