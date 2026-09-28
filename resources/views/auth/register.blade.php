<x-layout title="ثبت‌نام حساب کاربری">
    <div class="min-h-[70vh] flex flex-col justify-center items-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-6 bg-white p-8 rounded-3xl border border-slate-200/80 shadow-sm">
            <div class="text-center">
                <h2 class="text-2xl font-black text-slate-900 tracking-tight">ایجاد حساب آشپزخانه شما</h2>
                <p class="mt-1 text-sm text-slate-500">مدیریت هوشمند مواد اولیه و پیشنهاد هوشمندانه غذا بر اساس موجودی</p>
            </div>

            <form class="space-y-4" action="{{ route('register') }}" method="POST">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">نام و نام خانوادگی</label>
                    <input id="name" name="name" type="text" required value="{{ old('name') }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">نشانی ایمیل</label>
                    <input id="email" name="email" type="email" required value="{{ old('email') }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-left" dir="ltr">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">رمز عبور</label>
                    <input id="password" name="password" type="password" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-left" dir="ltr">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">تکرار رمز عبور</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-left" dir="ltr">
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl font-bold text-sm text-white bg-emerald-600 hover:bg-emerald-700 transition-colors shadow-xs">
                    ثبت‌نام و شروع
                </button>
            </form>

            <div class="text-center text-xs text-slate-500">
                از قبل حساب کاربری دارید؟
                <a href="{{ route('login') }}" class="font-bold text-emerald-600 hover:underline">وارد شوید</a>
            </div>
        </div>
    </div>
</x-layout>
