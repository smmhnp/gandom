<label for="name">Name</label><input id="name" name="name" value="{{ old('name', $user->name ?? '') }}" required maxlength="255">
<label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}" required maxlength="254">
<label for="password">{{ isset($user) ? 'New password (leave blank to keep current)' : 'Password' }}</label><input id="password" name="password" type="password" {{ isset($user) ? '' : 'required' }} minlength="12" autocomplete="new-password">
<label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
<label for="role">Role</label><select id="role" name="role" required><option value="user" @selected(old('role', $user->role ?? 'user') === 'user')>User</option><option value="admin" @selected(old('role', $user->role ?? 'user') === 'admin')>Administrator</option></select>
<input type="hidden" name="is_active" value="0"><label><input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $user->is_active ?? true))> Active</label>
