<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Edit user</title></head><body>
<main><h1>Edit user</h1>@include('admin.users._errors')
<form method="POST" action="{{ route('admin.users.update', $user) }}">@csrf @method('PUT')
@include('admin.users._fields')
<button type="submit">Save</button></form><a href="{{ route('admin.users.index') }}">Cancel</a></main></body></html>
