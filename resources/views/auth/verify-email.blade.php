<x-auth title="Confirm your email">
  <form method="post" action="{{ route('verification.verify') }}" data-validate>
    @csrf
    <h1>Confirm your email</h1>
    <p>Enter the 6-digit code from the email to <strong>{{ auth()->user()->email }}</strong>. It works for {{ \App\Services\EmailVerification::MINUTES }} minutes.</p>
    <x-field name="code" label="Code" class="code" inputmode="numeric" autocomplete="one-time-code" required autofocus data-code />
    <button class="primary">Confirm</button>
    @if (app()->isLocal() && config('mail.default') === 'log')
      <small>Email is not set up on this computer. The message is written to storage/logs/laravel.log instead.</small>
    @endif
  </form>
  <form method="post" action="{{ route('verification.send') }}" class="other-account">
    @csrf
    <p>No email? Check your spam folder first.</p>
    <button>Send a new code</button>
  </form>
  <form method="post" action="{{ route('logout') }}" class="other-account">
    @csrf
    <p>Wrong address? Log out, then create an account with the right one.</p>
    <button>Log out</button>
  </form>
</x-auth>
