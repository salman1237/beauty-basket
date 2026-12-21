@if (filled($seoText ?? null) || ! empty($faqItems ?? []))
    <section class="listing-seo">
        <div class="container">
            @if (filled($seoText ?? null))
                <div class="listing-seo-text">{!! nl2br(e($seoText)) !!}</div>
            @endif

            @if (! empty($faqItems ?? []))
                <h3 class="listing-faq-title">{{ trans('storefront::products.faq') }}</h3>

                <div class="accordion listing-faq" id="listing-faq-accordion">
                    @foreach ($faqItems as $i => $faq)
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button
                                    class="accordion-button {{ $i === 0 ? '' : 'collapsed' }}"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#listing-faq-{{ $i }}"
                                    aria-expanded="{{ $i === 0 ? 'true' : 'false' }}"
                                >{{ $faq['question'] }}</button>
                            </h2>

                            <div id="listing-faq-{{ $i }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}" data-bs-parent="#listing-faq-accordion">
                                <div class="accordion-body">{!! nl2br(e($faq['answer'])) !!}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <script type="application/ld+json">{!! json_encode([
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => collect($faqItems)->map(fn ($f) => [
                        '@type' => 'Question',
                        'name' => $f['question'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']],
                    ])->all(),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
            @endif
        </div>
    </section>
@endif
