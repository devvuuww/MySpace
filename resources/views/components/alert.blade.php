@props(['type' => 'info', 'message', 'dismissible' => true])
<div class="ms-alert ms-alert-{{ $type }}">
  <span>{{ $message }}</span>
  @if($dismissible)
    <button class="ms-alert-dismiss" onclick="this.parentElement.remove()">×</button>
  @endif
</div>
