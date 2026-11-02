<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class UserController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()->orderByDesc('id');
        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(fn ($builder) => $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }
        if ($request->input('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->input('status') === 'inactive') {
            $query->where('is_active', false);
        }
        if (in_array($request->input('role'), ['admin', 'chef', 'user'], true)) {
            $query->where('role', $request->input('role'));
        }

        $users = $query->get()->map(fn (User $user): array => $this->userData($user));
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'users' => $users, 'total' => $users->count()]);
        }

        return view('users.index', ['users' => $users, 'currentUserId' => Auth::id()]);
    }

    public function store(StoreUserRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', User::class);
        $data = $request->validated();

        $user = DB::transaction(function () use ($data, $request): User {
            $this->lockAdministrationState();
            $actor = $this->freshAdministrator($request->user());

            $user = new User;
            $user->name = $data['name'];
            $user->email = Str::lower($data['email']);
            $user->password = $data['password'];
            $user->role = $data['role'];
            $user->is_active = $data['is_active'] ?? true;
            $user->save();

            $this->audit($actor, 'user.created', $user, null, $this->snapshot($user));

            return $user;
        }, attempts: 3);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "کاربر «{$user->name}» با موفقیت ایجاد شد.",
                'user' => $this->userData($user),
            ], 201);
        }

        return redirect()->route('users.index')->with('success', "کاربر «{$user->name}» با موفقیت ایجاد شد.");
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $user);
        $data = $request->validated();

        $updated = DB::transaction(function () use ($request, $user, $data): User {
            $this->lockAdministrationState();
            $actor = $this->freshAdministrator($request->user());
            $subject = User::query()->lockForUpdate()->findOrFail($user->id);
            $before = $this->snapshot($subject);

            if ($subject->is($actor) && (
                (isset($data['role']) && $data['role'] !== $subject->role)
                || (isset($data['is_active']) && ! (bool) $data['is_active'])
            )) {
                throw ValidationException::withMessages([
                    'user' => 'نمی‌توانید نقش مدیریتی یا وضعیت حساب خود را تغییر دهید.',
                ]);
            }

            $newRole = $data['role'] ?? $subject->role;
            $newActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : (bool) $subject->is_active;
            $this->protectLastAdministrator($subject, $newRole, $newActive, false);

            foreach (['name', 'email', 'role', 'is_active'] as $field) {
                if (array_key_exists($field, $data)) {
                    $subject->{$field} = $field === 'email' ? Str::lower($data[$field]) : $data[$field];
                }
            }

            $passwordChanged = ! empty($data['password']);
            $securityChanged = $passwordChanged || $newRole !== $before['role'] || $newActive !== $before['is_active'];
            if ($passwordChanged) {
                $subject->password = $data['password'];
            }
            if ($securityChanged) {
                $subject->auth_version++;
                $subject->remember_token = Str::random(60);
            }
            $subject->save();

            $after = $this->snapshot($subject);
            if ($before['name'] !== $after['name'] || $before['email'] !== $after['email']) {
                $this->audit($actor, 'user.updated', $subject, $before, $after);
            }
            if ($before['role'] !== $after['role']) {
                $this->audit($actor, 'user.role_changed', $subject,
                    ['role' => $before['role']], ['role' => $after['role']]);
            }
            if ($before['is_active'] !== $after['is_active']) {
                $action = $after['is_active'] ? 'user.activated' : 'user.deactivated';
                $this->audit($actor, $action, $subject,
                    ['is_active' => $before['is_active']], ['is_active' => $after['is_active']]);
            }
            if ($passwordChanged) {
                $this->audit($actor, 'user.credentials_changed', $subject, null, null);
            }

            return $subject;
        }, attempts: 3);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "اطلاعات کاربر «{$updated->name}» با موفقیت ویرایش شد.",
                'user' => $this->userData($updated),
            ]);
        }

        return redirect()->route('users.index')->with('success', "اطلاعات کاربر «{$updated->name}» با موفقیت ویرایش شد.");
    }

    public function toggleActive(Request $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        $updated = DB::transaction(function () use ($request, $user, $data): User {
            $this->lockAdministrationState();
            $actor = $this->freshAdministrator($request->user());
            $subject = User::query()->lockForUpdate()->findOrFail($user->id);
            $newActive = (bool) $data['is_active'];

            if ($subject->is($actor) && ! $newActive) {
                throw ValidationException::withMessages(['user' => 'امکان غیرفعال کردن حساب کاربری جاری وجود ندارد.']);
            }
            $this->protectLastAdministrator($subject, $subject->role, $newActive, false);

            if ((bool) $subject->is_active !== $newActive) {
                $before = ['is_active' => (bool) $subject->is_active];
                $subject->is_active = $newActive;
                $subject->auth_version++;
                $subject->remember_token = Str::random(60);
                $subject->save();
                $this->audit($actor, $newActive ? 'user.activated' : 'user.deactivated', $subject,
                    $before, ['is_active' => $newActive]);
            }

            return $subject;
        }, attempts: 3);

        return response()->json([
            'success' => true,
            'message' => $updated->is_active ? 'دسترسی کاربر فعال شد.' : 'دسترسی کاربر غیرفعال شد.',
            'is_active' => (bool) $updated->is_active,
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $user);

        DB::transaction(function () use ($request, $user): void {
            $this->lockAdministrationState();
            $actor = $this->freshAdministrator($request->user());
            $subject = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->protectLastAdministrator($subject, $subject->role, (bool) $subject->is_active, true);

            $before = $this->snapshot($subject);
            $this->audit($actor, 'user.deleted', $subject, $before, null);
            $subject->delete(); // Soft delete keeps the owner's inventory and history intact.
        }, attempts: 3);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'حساب کاربری حذف شد.']);
        }

        return redirect()->route('users.index')->with('success', 'حساب کاربری حذف شد.');
    }

    private function lockAdministrationState(): void
    {
        if (! DB::table('security_locks')->where('id', 1)->lockForUpdate()->first()) {
            throw new RuntimeException('Administrator state lock row is missing; run database migrations.');
        }
    }

    private function freshAdministrator(User $actor): User
    {
        $freshActor = User::query()->lockForUpdate()->find($actor->id);
        if (! $freshActor?->isAdministrator()) {
            throw new AuthorizationException('Administrator privileges are required.');
        }

        return $freshActor;
    }

    private function protectLastAdministrator(User $subject, string $newRole, bool $newActive, bool $delete): void
    {
        $isActiveAdministrator = $subject->role === 'admin' && (bool) $subject->is_active;
        $willRemainActiveAdministrator = ! $delete && $newRole === 'admin' && $newActive;
        if (! $isActiveAdministrator || $willRemainActiveAdministrator) {
            return;
        }

        $activeAdministrators = User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->lockForUpdate()
            ->get(['id']);

        if ($activeAdministrators->count() <= 1) {
            throw ValidationException::withMessages([
                'user' => 'آخرین مدیر فعال را نمی‌توان حذف، غیرفعال یا تنزل‌رتبه داد.',
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function snapshot(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => (bool) $user->is_active,
        ];
    }

    /** @return array<string, mixed> */
    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role ?? 'user',
            'role_label' => match ($user->role ?? 'user') {
                'admin' => 'مدیر سیستم',
                'chef' => 'سرآشپز',
                default => 'کاربر عادی',
            },
            'is_active' => (bool) ($user->is_active ?? true),
            'created_at' => $user->created_at?->format('Y/m/d H:i') ?? '—',
            'is_current_user' => Auth::id() === $user->id,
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
