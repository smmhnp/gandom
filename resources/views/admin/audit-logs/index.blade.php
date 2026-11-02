<x-layout title="گزارش رویدادهای مدیریتی">
    <section class="space-y-5" dir="rtl">
        <h1 class="text-2xl font-black text-slate-900">گزارش رویدادهای مدیریتی</h1>
        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
            <table class="w-full text-right text-sm">
                <thead class="bg-slate-50"><tr><th class="p-3">زمان</th><th class="p-3">عامل</th><th class="p-3">رویداد</th><th class="p-3">کاربر متأثر</th><th class="p-3">جزئیات</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="p-3 whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td class="p-3">{{ $log->actor?->name ?? 'راه‌اندازی اولیه' }}</td>
                        <td class="p-3" dir="ltr">{{ $log->action }}</td>
                        <td class="p-3">{{ $log->after['email'] ?? $log->before['email'] ?? $log->subject_id }}</td>
                        <td class="p-3"><pre class="whitespace-pre-wrap text-xs">{{ json_encode(['before' => $log->before, 'after' => $log->after], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-slate-500">رویدادی ثبت نشده است.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </section>
</x-layout>
