<x-layout title="ورود به سامانه">
    <div class="min-h-[70vh] flex flex-col justify-center items-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8 bg-white p-8 rounded-3xl border border-slate-200/80 shadow-sm">
            <div class="text-center">
                <img src="{{ asset(config('app.logo', 'images/gandom-logo.png')) }}" alt="نشان {{ config('app.name', 'گندم') }}" class="w-16 h-16 object-contain mx-auto mb-4">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">ورود به {{ config('app.name', 'گندم') }}</h1>
                <p class="mt-2 text-sm text-slate-500">مدیریت مواد اولیه، دستورها و پیشنهادهای هوشمند غذا</p>
            </div>

            <form class="space-y-4" action="{{ route('login.store') }}" method="POST">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 mb-1">نشانی ایمیل</label>
                    <input id="email" name="email" type="email" autocomplete="username" required maxlength="254"
                           value="{{ old('email') }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-left" dir="ltr">
                </div>
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 mb-1">رمز عبور</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-left" dir="ltr">
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>مرا به خاطر بسپار</span>
                </label>
                <button type="submit" class="w-full py-3 px-4 rounded-xl font-bold text-sm text-white bg-slate-900 hover:bg-slate-800 transition-colors shadow-xs">
                    ورود به سیستم
                </button>
            </form>
        </div>
    </div>
</x-layout>
