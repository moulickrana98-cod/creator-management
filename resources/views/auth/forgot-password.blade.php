<x-auth title="Forgot password">
  <form method="post" action="{{ route('password.email') }}" data-validate>
    @csrf
    <h1>Forgot password</h1>
    <p>Enter the email you log in with. We will send a link to choose a new password.</p>
    <x-field name="email" label="Email" type="email" autocomplete="username" maxlength="255" required autofocus />
    <button class="primary">Send reset link</button>
    @if (app()->isLocal() && config('mail.default') === 'log')
      <small>Email is not set up on this computer. The message is written to storage/logs/laravel.log instead.</small>
    @endif
  </form>
  <p><a href="{{ route('login') }}">Back to log in</a></p>
</x-auth>
