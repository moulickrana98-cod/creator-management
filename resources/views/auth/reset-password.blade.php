<x-auth title="Choose a new password">
  <form method="post" action="{{ route('password.store') }}" data-validate>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <h1>Choose a new password</h1>
    <x-field name="email" label="Email" type="email" :value="$email" autocomplete="username" maxlength="255" required />
    <x-field name="password" label="New password" type="password" autocomplete="new-password" maxlength="72" required autofocus data-rules>
      <x-password-rules />
    </x-field>
    <x-field name="password_confirmation" label="Repeat new password" type="password" autocomplete="new-password" maxlength="72" required data-same="password" />
    <button class="primary">Save new password</button>
  </form>
  <p><a href="{{ route('password.request') }}">Ask for a new link</a></p>
</x-auth>
