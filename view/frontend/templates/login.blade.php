<form method="post" action="{{ $action }}">
    @csrf
    <h1>{{ $labels['title'] }}</h1>
    @if ($status ?? null)<p role="status">{{ $status }}</p>@endif
    <p><label>{{ $labels['email'] }} <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label></p>
    @error('email')<p role="alert">{{ $message }}</p>@enderror
    <p><label>{{ $labels['password'] }} <input type="password" name="password" autocomplete="current-password" required></label></p>
    <p><label><input type="checkbox" name="remember" value="1"> {{ $labels['remember'] }}</label></p>
    <p><button type="submit">{{ $labels['submit'] }}</button> <a href="{{ $register_url }}">{{ $labels['register'] }}</a></p>
    <p><a href="{{ $forgot_url }}">{{ $labels['forgot'] }}</a></p>
</form>
