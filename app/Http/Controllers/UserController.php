<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = User::query()->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $s = trim($request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        $users = $query->get()->map(function ($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role ?? 'user',
                'role_label' => match($u->role ?? 'user') {
                    'admin' => 'مدیر سیستم',
                    'chef' => 'سرآشپز',
                    default => 'کاربر عادی',
                },
                'is_active' => (bool)($u->is_active ?? true),
                'created_at' => $u->created_at?->format('Y/m/d H:i') ?? '—',
                'is_current_user' => (Auth::id() === $u->id),
            ];
        });

        if ($request->wantsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'users' => $users,
                'total' => $users->count(),
            ]);
        }

        return view('users.index', [
            'users' => $users,
            'currentUserId' => Auth::id(),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['nullable', 'string', 'in:admin,chef,user'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'] ?? 'user',
            'is_active' => $request->boolean('is_active', true),
        ]);

        $userData = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role ?? 'user',
            'role_label' => match($user->role ?? 'user') {
                'admin' => 'مدیر سیستم',
                'chef' => 'سرآشپز',
                default => 'کاربر عادی',
            },
            'is_active' => (bool)($user->is_active ?? true),
            'created_at' => $user->created_at?->format('Y/m/d H:i') ?? 'هم‌اکنون',
            'is_current_user' => (Auth::id() === $user->id),
        ];

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "کاربر «{$user->name}» با موفقیت ایجاد شد.",
                'user' => $userData,
            ]);
        }

        return redirect()->route('users.index')->with('success', "کاربر «{$user->name}» با موفقیت ایجاد شد.");
    }

    public function update(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['nullable', 'string', 'in:admin,chef,user'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'] ?? $user->role ?? 'user',
        ];

        if ($request->has('is_active')) {
            if ($user->id === Auth::id() && !$request->boolean('is_active')) {
                return response()->json([
                    'success' => false,
                    'message' => 'امکان غیرفعال کردن حساب کاربری خودتان وجود ندارد.',
                ], 422);
            }
            $updateData['is_active'] = $request->boolean('is_active');
        }

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        $userData = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role ?? 'user',
            'role_label' => match($user->role ?? 'user') {
                'admin' => 'مدیر سیستم',
                'chef' => 'سرآشپز',
                default => 'کاربر عادی',
            },
            'is_active' => (bool)($user->is_active ?? true),
            'created_at' => $user->created_at?->format('Y/m/d H:i') ?? '—',
            'is_current_user' => (Auth::id() === $user->id),
        ];

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "اطلاعات کاربر «{$user->name}» با موفقیت ویرایش شد.",
                'user' => $userData,
            ]);
        }

        return redirect()->route('users.index')->with('success', "اطلاعات کاربر با موفقیت ویرایش شد.");
    }

    public function toggleActive(Request $request, User $user): JsonResponse
    {
        if ($user->id === Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'امکان غیرفعال کردن حساب کاربری جاری خودتان وجود ندارد.',
            ], 422);
        }

        $user->is_active = !($user->is_active ?? true);
        $user->save();

        $statusStr = $user->is_active ? 'فعال' : 'غیرفعال';

        return response()->json([
            'success' => true,
            'message' => "وضعیت کاربر «{$user->name}» به {$statusStr} تغییر یافت.",
            'is_active' => (bool)$user->is_active,
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($user->id === Auth::id()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'شما نمی‌توانید حساب کاربری جاری خود را حذف کنید.',
                ], 422);
            }
            return back()->with('error', 'شما نمی‌توانید حساب کاربری جاری خود را حذف کنید.');
        }

        $name = $user->name;
        $user->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "کاربر «{$name}» با موفقیت حذف شد.",
            ]);
        }

        return redirect()->route('users.index')->with('success', "کاربر «{$name}» با موفقیت حذف شد.");
    }
}
