<div x-data="{ expanded: false }">
    <button type="button" class="secondary sm:hidden" aria-controls="filters" :aria-expanded="expanded" @click="expanded = !expanded">
        <x-icon name="search" /> Cari dan filter <x-icon name="chevron-down" />
    </button>
    <div id="filters" class="filters sm:grid mt-3 sm:mt-0" :class="{ hidden: !expanded }">
        {{ $slot }}
        <button type="button" class="secondary" wire:click="resetFilters">Reset Filter</button>
    </div>
</div>
