<form method="post" action="{{ $action }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <h1>{{ $labels['title'] }}</h1>
    <p><label>{{ $labels['email'] }} <input type="email" name="email" value="{{ $email }}" autocomplete="username" required></label></p>
    @error('email')<p role="alert">{{ $message }}</p>@enderror
    <p><label>{{ $labels['password'] }} <input type="password" name="password" autocomplete="new-password" required></label></p>
    <p><label>{{ $labels['confirmation'] }} <input type="password" name="password_confirmation" autocomplete="new-password" required></label></p>
    @error('password')<p role="alert">{{ $message }}</p>@enderror
    <p><button type="submit">{{ $labels['submit'] }}</button></p>
</form>
