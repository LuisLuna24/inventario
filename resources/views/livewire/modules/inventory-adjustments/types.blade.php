<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-2xl font-bold">Tipos de ajuste</h1>
        <x-w-button label="Volver" :href="route('inventory-adjustments.index')" wire:navigate />
    </div>

    <form wire:submit="save" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900 sm:grid-cols-2">
        <div><label for="type-name" class="block text-sm font-medium">Nombre</label><input id="type-name" wire:model="name" placeholder="Consumo interno" maxlength="100" class="mt-1 w-full rounded-lg border p-2 dark:bg-zinc-800" /><p class="mt-1 text-xs text-zinc-500">Texto que verá el usuario.</p>@error('name') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror</div>
        <div><label for="type-direction" class="block text-sm font-medium">Movimiento</label><select id="type-direction" wire:model="direction" class="mt-1 w-full rounded-lg border p-2 dark:bg-zinc-800"><option value="entry">Entrada</option><option value="exit">Salida</option><option value="count">Conteo físico</option></select><p class="mt-1 text-xs text-zinc-500">Define si aumenta, disminuye o corrige el stock.</p>@error('direction') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror</div>
        <div class="flex gap-2 sm:col-span-2"><x-w-button type="submit" :label="$editingId ? 'Guardar cambios' : 'Agregar tipo'" primary /><x-w-button type="button" label="Limpiar" wire:click="resetForm" /></div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-zinc-700">
        <table class="min-w-full text-left text-sm"><thead class="bg-slate-100 dark:bg-zinc-800"><tr><th class="p-3">Movimiento</th><th class="p-3">Tipo</th><th class="p-3">Código</th><th class="p-3">Estado</th><th class="p-3">Acción</th></tr></thead><tbody>
            @foreach($types as $type)
                <tr wire:key="type-{{ $type->id }}" class="border-t dark:border-zinc-700"><td class="p-3">{{ ['entry' => 'Entrada', 'exit' => 'Salida', 'count' => 'Conteo físico'][$type->direction] ?? $type->direction }}</td><td class="p-3">{{ $type->name }}</td><td class="p-3 font-mono">{{ $type->code }}</td><td class="p-3">{{ $type->is_active ? 'Activo' : 'Inactivo' }}</td><td class="p-3"><button type="button" wire:click="edit({{ $type->id }})" class="text-emerald-700 underline dark:text-emerald-400">Editar</button></td></tr>
            @endforeach
        </tbody></table>
    </div>
</div>
