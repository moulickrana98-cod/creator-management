<x-auth title="Create account">
  <form method="post" action="{{ route('register') }}" data-validate>
    @csrf
    <h1>Create account</h1>
    <x-field name="name" label="Name" autocomplete="name" maxlength="255" required autofocus />
    <x-field name="email" label="Email" type="email" autocomplete="username" maxlength="255" required />
    <x-field name="password" label="Password" type="password" autocomplete="new-password" maxlength="72" required data-rules>
      <x-password-rules />
    </x-field>
    <x-field name="password_confirmation" label="Repeat password" type="password" autocomplete="new-password" maxlength="72" required data-same="password" />
    <button class="primary">Create account</button>
  </form>
  <p>Already registered? <a href="{{ route('login') }}">Log in</a></p>
</x-auth>
