<x-auth title="Change password">
  <form method="post" action="{{ route('password.update') }}" data-validate>
    @csrf
    <h1>Change password</h1>
    <input type="hidden" name="username" value="{{ auth()->user()->email }}" autocomplete="username">
    <x-field name="current_password" label="Current password" type="password" autocomplete="current-password" required autofocus />
    <x-field name="password" label="New password" type="password" autocomplete="new-password" maxlength="72" required data-rules data-different="current_password">
      <x-password-rules />
    </x-field>
    <x-field name="password_confirmation" label="Repeat new password" type="password" autocomplete="new-password" maxlength="72" required data-same="password" />
    <button class="primary">Change password</button>
  </form>
  <p><a href="{{ route('timeline') }}">Back to timeline</a></p>
</x-auth>
