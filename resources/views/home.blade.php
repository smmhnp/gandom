<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ config('app.name', 'گندم') }}</title></head>
<body>
    <main>
        <h1>{{ config('app.name', 'گندم') }}</h1>
        <p>Signed in as {{ auth()->user()->name }}.</p>
        @can('viewAny', App\Models\User::class)
            <p><a href="{{ route('admin.users.index') }}">Manage users</a></p>
        @endcan
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
    </main>
</body>
</html>
