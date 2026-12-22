<x-auth title="Create account">
  <form method="post" action="{{ route('register') }}">
    @csrf
    <h1>Create account</h1>
    <label>Name
      <input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus>
      @error('name') <span class="error" role="alert">{{ $message }}</span> @enderror
    </label>
    <label>Email
      <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" maxlength="255" required>
      @error('email') <span class="error" role="alert">{{ $message }}</span> @enderror
    </label>
    <label>Password
      <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
      <small>At least 8 characters</small>
      @error('password') <span class="error" role="alert">{{ $message }}</span> @enderror
    </label>
    <label>Repeat password
      <input type="password" name="password_confirmation" autocomplete="new-password" required>
    </label>
    <button class="primary">Create account</button>
  </form>
  <p>Already registered? <a href="{{ route('login') }}">Log in</a></p>
</x-auth>
