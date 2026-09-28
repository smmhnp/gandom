<x-layout title="ورود به سامانه">
    <div class="min-h-[70vh] flex flex-col justify-center items-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8 bg-white p-8 rounded-3xl border border-slate-200/80 shadow-sm">
            <div class="text-center">
                <div class="inline-flex w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-600 items-center justify-center mb-4">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <h2 class="text-2xl font-black text-slate-900 tracking-tight">ورود به آشپزخانه هوشمند</h2>
                <p class="mt-2 text-sm text-slate-500">مدیریت مواد اولیه، کتابچه دستورها و پیشنهادهای هوشمند غذا</p>
            </div>

            <!-- Demo 1-Click Login Button -->
            <form method="POST" action="{{ route('login.demo') }}">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center px-4 py-3 border border-emerald-300 rounded-xl bg-emerald-50 text-emerald-800 text-sm font-bold hover:bg-emerald-100 transition-colors shadow-xs">
                    <svg class="w-5 h-5 ml-2 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    ورود سریع با حساب دمو (یک کلیک)
                </button>
            </form>

            <div class="relative flex items-center justify-center">
                <div class="border-t border-slate-200 w-full"></div>
                <span class="bg-white px-3 text-xs uppercase font-bold text-slate-400">یا با ایمیل وارد شوید</span>
                <div class="border-t border-slate-200 w-full"></div>
            </div>

            <form class="space-y-4" action="{{ route('login') }}" method="POST">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">نشانی ایمیل</label>
                    <input id="email" name="email" type="email" autocomplete="email" required value="{{ old('email', 'demo@kitchen.test') }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-left" dir="ltr">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">رمز عبور</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required value="password"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-left" dir="ltr">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center space-x-2 space-x-reverse text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>مرا به خاطر بسپار</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl font-bold text-sm text-white bg-slate-900 hover:bg-slate-800 transition-colors shadow-xs">
                    ورود به سیستم
                </button>
            </form>

            <div class="text-center text-xs text-slate-500">
                حساب کاربری ندارید؟
                <a href="{{ route('register') }}" class="font-bold text-emerald-600 hover:underline">ثبت‌نام حساب جدید</a>
            </div>
        </div>
    </div>
</x-layout>
