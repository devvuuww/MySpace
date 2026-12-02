<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Sign In') — MySpace UPH</title>
  <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/brand/favicon-32x32.png') }}">
  <link rel="apple-touch-icon" href="{{ asset('assets/img/brand/apple-touch-icon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  @if(file_exists(public_path('build/manifest.json')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
  @endif
  <link rel="stylesheet" href="{{ asset('css/myspace.css') }}">
  <script>
    (function () {
      function disableAutocomplete(root) {
        if (!root || !root.querySelectorAll) return;
        if (root.matches && root.matches('form, input, textarea, select') && !root.hasAttribute('autocomplete')) {
          root.setAttribute('autocomplete', 'off');
        }
        root.querySelectorAll('form, input, textarea, select').forEach(function (el) {
          if (!el.hasAttribute('autocomplete')) {
            el.setAttribute('autocomplete', 'off');
          }
        });
      }
      document.addEventListener('DOMContentLoaded', function () {
        disableAutocomplete(document);
        if (document.body && typeof MutationObserver !== 'undefined') {
          var observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
              m.addedNodes.forEach(function (node) {
                if (node.nodeType === 1) {
                  disableAutocomplete(node);
                }
              });
            });
          });
          observer.observe(document.body, { childList: true, subtree: true });
        }
      });
    })();
  </script>
</head>
<body style="background: var(--canvas); margin:0; padding:0; min-height:100vh;">
<div class="ms-login-shell">

  {{-- Left Panel --}}
  <div class="ms-login-left">
    {{-- Brand --}}
    <div class="ms-login-brand" style="flex-direction: column; align-items: flex-start; gap: 6px;">
      <x-brand-logo variant="dark" size="lg" />
      <div class="ms-login-hub">UPH CAMPUS HUB</div>
    </div>

    {{-- Orbital graphic --}}
    <div class="ms-orbital">
      <svg class="ms-orbital-svg" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
        <!-- Concentric dashed circles -->
        <circle cx="100" cy="100" r="85" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="1" stroke-dasharray="4 6"/>
        <circle cx="100" cy="100" r="62" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1" stroke-dasharray="4 6"/>
        <circle cx="100" cy="100" r="40" fill="none" stroke="rgba(255,255,255,0.14)" stroke-width="1" stroke-dasharray="4 6"/>
        <!-- Center circle -->
        <circle cx="100" cy="100" r="28" fill="rgba(111,27,226,0.6)" stroke="rgba(111,27,226,0.8)" stroke-width="1.5"/>
        <!-- Orbiting dots -->
        <circle cx="100" cy="15" r="5" fill="#ff6c00"/>
        <circle cx="183" cy="75" r="4" fill="rgba(255,255,255,0.4)"/>
        <circle cx="30" cy="140" r="3.5" fill="rgba(111,27,226,0.8)"/>
        <circle cx="162" cy="155" r="3" fill="rgba(255,255,255,0.3)"/>
      </svg>
      <div style="position:absolute; width:56px; height:56px; border-radius:9999px; overflow:hidden; display:flex; align-items:center; justify-content:center;">
        <img src="{{ asset('assets/img/brand/myspace-mark-circle.png') }}" alt="MySpace" class="w-full h-full object-contain">
      </div>
    </div>

    {{-- Heading --}}
    <div class="ms-login-heading">Academic Space & Facility Operations</div>
    <div class="ms-login-desc" style="margin-top:10px;">
      Streamlined room bookings, audio-visual equipment<br>
      reservation, and campus banner management for<br>
      Universitas Pelita Harapan.
    </div>

    {{-- Footer --}}
    <div class="ms-login-footer">
      <span>Universitas Pelita Harapan</span>
      <span>WIB Zone (UTC+7)</span>
    </div>
  </div>

  {{-- Right Panel --}}
  <div class="ms-login-right">
    <div class="ms-login-card">
      <div class="md:hidden" style="margin-bottom: 20px;">
        <x-brand-logo variant="light" size="h-10" />
      </div>
      {{-- Flash messages --}}
      @if(session('error'))
        <div class="ms-alert ms-alert-error">{{ session('error') }}</div>
      @endif
      @if(session('success'))
        <div class="ms-alert ms-alert-success">{{ session('success') }}</div>
      @endif
      @if(session('info'))
        <div class="ms-alert ms-alert-info">{{ session('info') }}</div>
      @endif

      @yield('content')
    </div>
  </div>

</div>
<x-confirm-modal />
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
