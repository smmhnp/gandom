<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.users.index', ['users' => User::query()->orderBy('id')->paginate(25)]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);
        $data = $request->validated();
        $user = DB::transaction(function () use ($data, $request): User {
            $user = new User;
            $user->name = $data['name'];
            $user->email = mb_strtolower($data['email']);
            $user->password = $data['password'];
            $user->role = $data['role'];
            $user->is_active = $data['is_active'] ?? true;
            $user->save();

            $this->audit($request->user(), 'user.created', $user, null, $this->snapshot($user));

            return $user;
        });

        return redirect()->route('admin.users.index')->with('status', 'User created.');
    }

    public function edit(User $user): View
    {
        $this->authorize('view', $user);

        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);
        $data = $request->validated();

        DB::transaction(function () use ($data, $request, $user): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $before = $this->snapshot($user);

            foreach (['name', 'role', 'is_active'] as $field) {
                if (array_key_exists($field, $data)) {
                    $user->{$field} = $data[$field];
                }
            }
            if (array_key_exists('email', $data)) {
                $user->email = mb_strtolower($data['email']);
            }
            $credentialsChanged = ! empty($data['password']);
            $accessChanged = $before['role'] !== $user->role || $before['is_active'] !== (bool) $user->is_active;
            if ($credentialsChanged) {
                $user->password = $data['password'];
            }
            if ($credentialsChanged || $accessChanged) {
                $user->auth_version++;
                $user->remember_token = Str::random(60);
            }
            $user->save();

            $after = $this->snapshot($user);
            if ($before !== $after || $credentialsChanged) {
                $action = $credentialsChanged && $before === $after ? 'user.credentials_changed' : 'user.updated';
                $this->audit($request->user(), $action, $user, $before, $after);
            }
        });

        return redirect()->route('admin.users.index')->with('status', 'User updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        DB::transaction(function () use ($user): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $before = $this->snapshot($user);
            $this->audit(request()->user(), 'user.deleted', $user, $before, null);
            $user->delete();
        });

        return redirect()->route('admin.users.index')->with('status', 'User deleted.');
    }

    /** @return array<string, mixed> */
    private function snapshot(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->is_active,
        ];
    }

    /** @param array<string, mixed>|null $before @param array<string, mixed>|null $after */
    private function audit(User $actor, string $action, User $subject, ?array $before, ?array $after): void
    {
        AuditLog::query()->create([
            'actor_id' => $actor->id,
            'action' => $action,
            'subject_type' => User::class,
            'subject_id' => (string) $subject->getKey(),
            'before' => $before,
            'after' => $after,
            'created_at' => now(),
        ]);
    }
}
