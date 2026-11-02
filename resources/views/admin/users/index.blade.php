<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Users</title></head><body>
<main><h1>Users</h1>
@if (session('status'))<p role="status">{{ session('status') }}</p>@endif
<p><a href="{{ route('admin.users.create') }}">Create user</a></p>
<table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Active</th><th>Actions</th></tr></thead><tbody>
@foreach ($users as $user)<tr><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ $user->role }}</td><td>{{ $user->is_active ? 'Yes' : 'No' }}</td><td><a href="{{ route('admin.users.edit', $user) }}">Edit</a>
<form method="POST" action="{{ route('admin.users.destroy', $user) }}">@csrf @method('DELETE')<button type="submit">Delete</button></form></td></tr>@endforeach
</tbody></table>{{ $users->links() }}
<form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form></main></body></html>
