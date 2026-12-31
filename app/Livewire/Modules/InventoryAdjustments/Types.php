<?php

namespace App\Livewire\Modules\InventoryAdjustments;

use App\Models\InventoryAdjustmentType;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Types extends Component
{
    public ?int $editingId = null;
    public string $name = '';
    public string $direction = 'entry';

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function edit(int $id): void
    {
        $this->authorizeAdmin();
        $type = InventoryAdjustmentType::findOrFail($id);
        $this->editingId = $type->id;
        $this->name = $type->name;
        $this->direction = $type->direction;
        $this->resetValidation();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'name']);
        $this->direction = 'entry';
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorizeAdmin();
        $this->name = trim($this->name);
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'direction' => ['required', 'in:entry,exit,count'],
        ], [
            'name.unique' => 'Ya existe un tipo con ese nombre para este movimiento.',
        ]);

        $type = $this->editingId ? InventoryAdjustmentType::findOrFail($this->editingId) : new InventoryAdjustmentType;
        $used = $type->exists && \App\Models\InventoryAdjustment::where('adjustment_type', $type->code)->exists();
        if ($used && $type->direction !== $validated['direction']) {
            $this->addError('direction', 'No se puede cambiar el movimiento de un tipo que ya tiene ajustes registrados.');
            return;
        }

        $baseCode = $this->makeSlug($validated['name']);
        $code = $type->exists && $used ? $type->code : $this->uniqueCode($validated['direction'].'_'.$baseCode, $type->getKey());
        // inventories.movement_type is limited to 30 characters; keep generated values compact.
        $movementType = $type->exists && $used ? $type->movement_type : substr('adj_'.$code, 0, 30);
        $sortOrder = (int) (InventoryAdjustmentType::query()->where('direction', $validated['direction'])->max('sort_order') ?? 0) + 10;

        $type->fill([
            'code' => $code, 'name' => $validated['name'], 'direction' => $validated['direction'],
            'movement_type' => $movementType, 'sort_order' => $sortOrder, 'is_active' => true,
        ])->save();
        $this->resetForm();
    }

    public function render(): View
    {
        $this->authorizeAdmin();
        return view('livewire.modules.inventory-adjustments.types', [
            'types' => InventoryAdjustmentType::query()->orderBy('direction')->orderBy('name')->get(),
        ]);
    }

    private function makeSlug(string $name): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name;
        $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '_', $ascii), '_'));
        return substr($slug !== '' ? $slug : 'tipo', 0, 30);
    }

    private function uniqueCode(string $base, ?int $ignoreId): string
    {
        $base = substr($base, 0, 30);
        $candidate = $base;
        $suffix = 2;
        while (InventoryAdjustmentType::query()->where('code', $candidate)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $tail = '_'.$suffix++;
            $candidate = substr($base, 0, 30 - strlen($tail)).$tail;
        }
        return $candidate;
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::user()?->can('inventory-adjustments.types.manage'), 403);
    }
}
