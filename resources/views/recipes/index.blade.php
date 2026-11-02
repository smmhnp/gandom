<x-layout title="کتابچه دستورهای پخت">
    <recipe-catalog
        :initial-recipes='@json($recipes)'
        :initial-filters='@json($filters)'
        create-url="{{ route('recipes.create') }}"
    ></recipe-catalog>
</x-layout>
