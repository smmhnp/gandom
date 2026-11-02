<x-layout title="چی بپزم؟ | پیشنهادهای هوشمند غذا">
    <meal-suggestions
        :initial-can-cook='@json($canCook)'
        :initial-almost-available='@json($almostAvailable)'
        :initial-filters='@json($filters)'
        history-url="{{ route('meals.history') }}"
        create-inventory-url="{{ route('inventory.create') }}"
    ></meal-suggestions>
</x-layout>
