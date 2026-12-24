<h1>{{ $labels['title'] }}</h1>
<p>{{ $name }}</p>
<p>{{ $labels['email'] }}: {{ $email }}</p>
<p>{{ $labels['group'] }}: {{ $group }}</p>
<form method="post" action="{{ $logout_url }}">
    @csrf
    <button type="submit">{{ $labels['logout'] }}</button>
</form>
