@props(['level'])
@php
  $cls = match(strtolower($level ?? '')) {
    'high'   => 'high',
    'medium' => 'medium',
    'low'    => 'low',
    default  => 'low',
  };
@endphp
<span class="ms-urgency ms-urgency-{{ $cls }}">{{ ucfirst($level) }}</span>
