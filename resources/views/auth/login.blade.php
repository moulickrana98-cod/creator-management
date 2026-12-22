<x-auth title="Log in">
  <form id="login" method="post" action="{{ route('login') }}">
    @csrf
    <h1>Log in</h1>
    <label>Email
      <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
    </label>
    <label>Password
      <input type="password" name="password" autocomplete="current-password" required>
    </label>
    @if ($errors->any())
      <p class="error" role="alert">{{ $errors->first() }}</p>
    @endif
    <label class="check"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
    <button class="primary">Log in</button>
  </form>
  @if ($demoAccounts->isNotEmpty())
    <section class="demo" aria-labelledby="demo-title">
      <h2 id="demo-title">Demo logins</h2>
      <p>Tap one to fill in the form, then choose Log in.</p>
      @foreach ($demoAccounts as $account)
        <button type="button" data-email="{{ $account['email'] }}" data-password="{{ $account['password'] }}">
          <b aria-hidden="true">{{ $account['name'][0] }}</b>
          <strong>{{ $account['name'] }}</strong>
          <span>{{ $account['email'] }}</span>
          <span class="secret">{{ $account['password'] }}</span>
        </button>
      @endforeach
    </section>
  @endif
  @if (config('app.registration'))
    <p>New here? <a href="{{ route('register') }}">Create an account</a></p>
  @endif
</x-auth>
