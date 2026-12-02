@props(['status'])
@php
  $norm = strtoupper(trim($status ?? 'CANCELLED'));
  $cls = strtolower($norm);
  $label = match($norm) {
    'PENDING'   => 'Pending',
    'APPROVED'  => 'Approved',
    'REJECTED'  => 'Rejected',
    'CANCELLED' => 'Cancelled',
    'RELEASED'  => 'Released',
    default     => ucfirst(strtolower($status ?? '')),
  };
@endphp
<span class="ms-badge ms-badge-{{ $cls }}">{{ $label }}</span>