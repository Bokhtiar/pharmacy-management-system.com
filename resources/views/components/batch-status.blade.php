@props(['batch'])

@php($status = $batch->qty_available > 0 && $batch->isExpired() ? \App\Enums\BatchStatus::Expired : $batch->status)
<span @class([
    'badge',
    'badge-danger' => in_array($status, [\App\Enums\BatchStatus::Expired, \App\Enums\BatchStatus::Blocked], true),
    'badge-off' => $status === \App\Enums\BatchStatus::Depleted,
])>{{ ucfirst(strtolower($status->value)) }}</span>
