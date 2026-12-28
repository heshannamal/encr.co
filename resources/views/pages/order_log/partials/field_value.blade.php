<button
    type="button"
    class="order-log-value js-order-log-history {{ !empty($tableValue) ? 'order-log-table-value' : '' }} {{ $extraClass ?? '' }}"
    data-url="{{ route('order_log.history', [
        'orderId' => $orderId,
        'type' => $record['type'],
        'recordId' => $record['id'],
        'field' => $field['key'],
    ]) }}"
    data-label="{{ $label ?? $field['label'] }}"
    title="Click to view {{ $label ?? $field['label'] }} history">
    @if (empty($tableValue))
        <span class="order-log-value-label">{{ $label ?? $field['label'] }}</span>
    @endif
    <span>{{ $field['value'] }}</span>
</button>
