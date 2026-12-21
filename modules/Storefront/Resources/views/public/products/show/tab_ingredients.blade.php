@if (filled($product->ingredients))
    <div id="ingredients" class="tab-pane custom-page-content">
        <div class="content">{!! nl2br(e($product->ingredients)) !!}</div>
    </div>
@endif
