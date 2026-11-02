<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Create user</title></head><body>
<main><h1>Create user</h1>@include('admin.users._errors')
<form method="POST" action="{{ route('admin.users.store') }}">@csrf
@include('admin.users._fields')
<button type="submit">Create</button></form><a href="{{ route('admin.users.index') }}">Cancel</a></main></body></html>
