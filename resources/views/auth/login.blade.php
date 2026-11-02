<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in</title></head>
<body>
    <main>
        <h1>Sign in</h1>
        @if ($errors->any())
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required maxlength="254">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <label><input type="checkbox" name="remember" value="1"> Remember me</label>
            <button type="submit">Sign in</button>
        </form>
    </main>
</body>
</html>
