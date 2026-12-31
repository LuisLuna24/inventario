{{-- x-data: "active" es la fila resaltada (-1: ninguna); "moved" indica que se eligió con las flechas. --}}
<div class="relative" x-data="{
        active: -1,
        moved: false,
        cards: @js($cards),
        results() { return this.cards ? document.querySelector('[data-search-results]') : this.$root.querySelector('[role=listbox]') },
        options() {
            if (!this.cards) return [...this.$root.querySelectorAll('[role=option]')];
            const box = this.results();
            return box?.dataset.term ? [...box.querySelectorAll('[data-id]')] : [];
        },
        highlight() {
            if (this.cards) this.options().forEach((el, i) => i === this.active ? el.setAttribute('aria-current', 'true') : el.removeAttribute('aria-current'));
        },
        reset() {
            this.active = -1;
            this.moved = false;
            this.highlight();
        },
        move(step) {
            const total = this.options().length;
            if (!total) return;
            this.active = this.active < 0 ? (step > 0 ? 0 : total - 1) : (this.active + step + total) % total;
            this.moved = true;
            this.highlight();
            this.$nextTick(() => this.options()[this.active]?.scrollIntoView({ block: 'nearest' }));
        },
        submit(input, event) {
            if (event.repeat) return;
            const value = input.value.trim();
            const option = this.options()[this.active];
            const fresh = this.results()?.dataset.term === value;

            if (this.moved && fresh && option) {
                this.pick(Number(option.dataset.id));
                return;
            }
            if (value === '') return;

            // Se vacía de inmediato para que el siguiente disparo del lector no se concatene.
            input.value = '';
            this.$wire.term = '';
            this.reset();
            this.$wire.enter(value);
        },
        pick(id) {
            this.reset();
            this.$wire.select(id);
            this.focus();
        },
        focus() { this.$root.querySelector('input')?.focus() },
        close() {
            this.reset();
            this.$wire.term = '';
            this.$wire.$refresh();
        },
    }" x-init="$nextTick(() => focus())" x-on:product-pick.window="pick($event.detail)">
    {{-- Blade no admite {{ }} en el nombre de un atributo de componente: el debounce va en la bolsa. --}}
    @php
        $attributes = new \Illuminate\View\ComponentAttributeBag(['wire:model.live.debounce.'.(int) config('product-search.debounce').'ms' => 'term']);
    @endphp
    <x-w-input id="product-search-{{ $module }}" type="search" icon="magnifying-glass" clearable autocomplete="off"
        aria-label="Buscar producto" role="combobox" aria-autocomplete="list"
        aria-expanded="{{ ($cards ? trim($term) !== '' : $results->isNotEmpty()) ? 'true' : 'false' }}" aria-controls="{{ $cards ? 'product-search-cards' : 'product-search-list-'.$module }}"
        {{ $attributes }}
        x-on:input="reset()"
        x-on:keydown.arrow-down.prevent.stop="move(1)" x-on:keydown.arrow-up.prevent.stop="move(-1)"
        x-on:keydown.enter.prevent.stop="submit($event.target, $event)" x-on:keydown.escape.prevent.stop="close()"
        placeholder="Buscar por nombre, SKU o código..." />

    <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400" wire:loading wire:target="term,enter,select">Buscando…</p>

    @if ($notice !== '')
        <p class="mt-1 text-xs font-medium text-amber-700 dark:text-amber-400" role="status">{{ $notice }}</p>
    @endif

    @if (! $cards && trim($term) !== '')
        <div id="product-search-list-{{ $module }}" role="listbox" data-term="{{ trim($term) }}"
            class="absolute right-0 z-30 mt-1 max-h-80 w-full min-w-72 overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg dark:border-zinc-700 dark:bg-zinc-900">
            @forelse ($results as $product)
                @php
                    $available = max((float) $product->physical_stock - (float) $product->reserved_stock, 0);
                    $disabled = $requireStock && $available < 1;
                @endphp
                <button type="button" role="option" wire:key="product-option-{{ $product->id }}" data-id="{{ $product->id }}"
                    x-on:click="pick({{ $product->id }})" wire:loading.attr="disabled" wire:target="select,enter"
                    x-bind:aria-selected="options()[active] === $el"
                    x-bind:class="options()[active] === $el && 'bg-emerald-50 dark:bg-emerald-950/40'"
                    @if ($disabled) aria-disabled="true" @endif
                    class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-slate-50 dark:hover:bg-zinc-800 {{ $disabled ? 'opacity-60' : '' }}">
                    <span class="min-w-0">
                        <span class="line-clamp-2 font-medium text-slate-900 dark:text-zinc-100">{{ $product->name }}</span>
                        <span class="font-mono text-xs text-slate-500 dark:text-zinc-400">{{ $product->sku ?: ($product->barcode ?: '#'.$product->id) }}</span>
                    </span>
                    <span class="shrink-0 text-xs tabular-nums {{ $available > 0 ? 'text-slate-600 dark:text-zinc-400' : 'text-rose-700 dark:text-rose-400' }}">
                        {{ $available > 0 ? 'Disp.: '.(float) round($available, 3) : 'Sin stock' }}
                    </span>
                </button>
            @empty
                <p class="px-3 py-2 text-sm text-slate-500 dark:text-zinc-400">
                    {{ mb_strlen(trim($term)) < config('product-search.min_chars') ? 'Escribe al menos '.config('product-search.min_chars').' caracteres.' : 'No se encontraron productos.' }}
                </p>
            @endforelse
        </div>
    @endif
</div>
