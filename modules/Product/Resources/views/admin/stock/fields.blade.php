{{-- The cells of one product, size or shade. $item and $productId are JavaScript expressions. --}}
<td class="text-nowrap">
    <strong v-if="{{ $item }}.stock !== null" :class="{ 'text-danger': {{ $item }}.stock <= 0 }" v-text="{{ $item }}.stock"></strong>
    <span v-else class="text-muted">{{ trans('product::stock.not_entered') }}</span>
</td>
<td class="text-nowrap" v-text="money({{ $item }}.price)"></td>
@foreach (['received' => 1, 'cost' => '0.01', 'count' => 1] as $field => $step)
    <td>
        <input
            type="number"
            min="{{ $field === 'received' ? 1 : 0 }}"
            step="{{ $step }}"
            class="form-control"
            :class="{ 'is-changed': value({{ $key }}, '{{ $field }}') !== '' }"
            :value="value({{ $key }}, '{{ $field }}')"
            @input="edit({{ $productId }}, {{ $variantId }}, '{{ $field }}', $event.target.value)"
            @wheel="$event.target.blur()"
            @if ($field === 'received') :disabled="!canEdit || value({{ $key }}, 'count') !== ''"
            @elseif ($field === 'count') :disabled="!canEdit || value({{ $key }}, 'received') !== ''"
            @else :disabled="!canEdit" :placeholder="{{ $item }}.cost === null ? '' : {{ $item }}.cost" @endif
            :aria-label="{{ $label }} + ': {{ trans("product::stock.{$field}") }}'"
        >
        <span v-if="error({{ $key }}, '{{ $field }}')" class="help-block text-red" v-text="error({{ $key }}, '{{ $field }}')"></span>
    </td>
@endforeach
<td>
    <a :href="historyUrl({{ $productId }}, {{ $variantId }})" title="{{ trans('product::stock.history') }}" aria-label="{{ trans('product::stock.history') }}"><i class="fa fa-history"></i></a>
</td>
