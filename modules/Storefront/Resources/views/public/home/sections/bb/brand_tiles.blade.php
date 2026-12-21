@php($tiles = $bb::brands(8))
@if ($tiles->isNotEmpty())
    <section class="bb-section bb-brand-tiles">
        <div class="container">
            <ul class="list-inline bb-tile-row">
                @foreach ($tiles as $brand)
                    <li>
                        <a href="{{ $brand->url() }}" title="{{ $brand->name }}">
                            @if ($brand->logo->exists)
                                <img src="{{ $brand->logo->path }}" alt="{{ $brand->name }}" loading="lazy">
                            @else
                                <span>{{ $brand->name }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
