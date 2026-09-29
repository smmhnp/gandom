@props([
    'title' => 'موردی یافت نشد',
    'description' => 'برای شروع اولین مورد را اضافه کنید.',
    'icon' => 'folder-open',
    'action' => null,
])

<div {{ $attributes->merge(['class' => 'text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-white/50']) }}>
    <div class="mx-auto w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4">
        @if ($icon === 'kitchen')
            <i class="fa-solid fa-kitchen-set text-2xl"></i>
        @elseif ($icon === 'recipe')
            <i class="fa-solid fa-book-open text-2xl"></i>
        @else
            <i class="fa-solid fa-box-open text-2xl"></i>
        @endif
    </div>
    <h3 class="text-base font-bold text-slate-800 tracking-tight">{{ $title }}</h3>
    <p class="text-sm text-slate-500 max-w-sm mx-auto mt-1 mb-6">{{ $description }}</p>
    @if ($action)
        <div>
            {{ $action }}
        </div>
    @endif
</div>
