<div x-data>
    <flux:button
        type="button"
        variant="ghost"
        class="!size-11"
        x-on:click="$flux.dark = !$flux.dark"
        x-bind:aria-label="$flux.dark ? 'Activar tema claro' : 'Activar tema oscuro'"
        x-bind:title="$flux.dark ? 'Activar tema claro' : 'Activar tema oscuro'"
        data-test="theme-toggle"
    >
        <flux:icon.sun x-show="$flux.dark" x-cloak class="size-5" aria-hidden="true" />
        <flux:icon.moon x-show="!$flux.dark" x-cloak class="size-5" aria-hidden="true" />
    </flux:button>
</div>
