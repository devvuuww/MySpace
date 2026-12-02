@props(['title', 'value', 'subtitle' => '', 'color' => 'PENDING', 'icon' => ''])
<div class="ms-kpi-card kpi-{{ $color }}">
  <div class="ms-kpi-label">{{ $title }}</div>
  <div class="ms-kpi-value">{{ $value }}</div>
  @if($subtitle)
    <div class="ms-kpi-sub">{{ $subtitle }}</div>
  @endif
</div>
