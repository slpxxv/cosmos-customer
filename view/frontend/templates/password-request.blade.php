<form method="post" action="{{ $action }}">
    @csrf
    <h1>{{ $labels['title'] }}</h1>
    @if ($status ?? null)<p role="status">{{ $status }}</p>@endif
    <p><label>{{ $labels['email'] }} <input type="email" name="email" autocomplete="username" required></label></p>
    @error('email')<p role="alert">{{ $message }}</p>@enderror
    <p><button type="submit">{{ $labels['submit'] }}</button></p>
</form>
