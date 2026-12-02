@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
  <h2 style="font-size:28px; font-weight:800; color:var(--n-900); margin-bottom:6px;">Sign in</h2>
  <p style="font-size:14px; color:var(--n-500); margin-bottom:24px;">Use your Google account.</p>

  <a href="{{ route('auth.google.redirect') }}" class="ms-google-btn">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
      <path d="M12.24 10.285V14.4h6.806c-.275 1.765-2.056 5.174-6.806 5.174-4.095 0-7.439-3.389-7.439-7.574s3.345-7.574 7.439-7.574c2.33 0 3.891.989 4.785 1.849l3.254-3.138C18.189 1.186 15.479 0 12.24 0c-6.635 0-12 5.365-12 12s5.365 12 12 12c6.926 0 11.52-4.869 11.52-11.726 0-.788-.085-1.39-.189-1.989H12.24z"/>
    </svg>
    Continue with Google
  </a>

  @if(app()->environment('local'))
    <div style="margin-top:28px; padding-top:16px; border-top:1px dashed var(--n-300); text-align:center;">
      <p style="font-size:11.5px; color:var(--n-400); margin:0;">
        Local dev sign-in endpoint: <code>/dev-login/{email}</code> (requires <code>DEV_LOGIN_ENABLED=true</code>).
      </p>
    </div>
  @endif
@endsection
