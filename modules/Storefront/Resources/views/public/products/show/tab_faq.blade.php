@if ($product->faqs->isNotEmpty())
    <div id="faq" class="tab-pane custom-page-content">
        <div class="accordion product-faq" id="product-faq-accordion">
            @foreach ($product->faqs as $faq)
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button
                            class="accordion-button {{ $loop->first ? '' : 'collapsed' }}"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#faq-item-{{ $faq->id }}"
                            aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                        >
                            {{ $faq->question }}
                        </button>
                    </h2>

                    <div id="faq-item-{{ $faq->id }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent="#product-faq-accordion">
                        <div class="accordion-body">{!! nl2br(e($faq->answer)) !!}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
