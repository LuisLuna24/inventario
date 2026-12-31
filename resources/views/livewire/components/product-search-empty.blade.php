<div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 px-6 py-14 text-center dark:border-zinc-700" role="status">
    <x-w-icon name="magnifying-glass" class="mb-3 h-10 w-10 text-slate-300 dark:text-zinc-600" />
    <p class="text-sm font-medium text-slate-700 dark:text-zinc-300">
        {{ mb_strlen(trim($productSearch)) < config('product-search.min_chars') ? 'Escribe al menos '.config('product-search.min_chars').' caracteres.' : 'No se encontraron productos.' }}
    </p>
</div>
