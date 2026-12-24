<form method="post" action="{{ $action }}">
    @csrf
    <h1>{{ $labels['title'] }}</h1>
    @foreach (['name' => 'text', 'email' => 'email', 'password' => 'password'] as $field => $type)
        <p><label>{{ $labels[$field] }} <input type="{{ $type }}" name="{{ $field }}" value="{{ $type === 'password' ? '' : old($field) }}" required></label></p>
        @error($field)<p role="alert">{{ $message }}</p>@enderror
    @endforeach
    <p><button type="submit">{{ $labels['submit'] }}</button></p>
</form>
