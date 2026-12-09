<x-layouts::app :title="__('Categorías')">
    @include('partials.flash')

    <div class="space-y-6">
        <livewire:admin.categoria-form />
        <livewire:admin.categoria-table />
    </div>
</x-layouts::app>
