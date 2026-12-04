<?php

namespace App\Livewire\Tables\InventoryAdjustment;

use App\Models\InventoryAdjustment;
use Illuminate\Database\Eloquent\Builder;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

final class InventoryAdjustmentTable extends PowerGridComponent
{
    public string $tableName = 'inventoryAdjustmentTable';

    public function setUp(): array
    {
        return [
            'header' => PowerGrid::header()->showSearchInput()->showToggleColumns(),
            'responsive' => PowerGrid::responsive()
                ->fixedColumns('folio', 'difference_formatted', 'status_label', 'actions')
                ->sortOrder('created_at_formatted', 'type_label', 'created_by_name'),
            'footer' => PowerGrid::footer()->showPerPage()->showRecordCount(),
        ];
    }

    /** @return Builder<InventoryAdjustment> */
    public function datasource(): Builder
    {
        return InventoryAdjustment::query()
            ->with(['warehouse:id,name', 'createdBy:id,name'])
            ->withCount('items')
            ->withSum('items as quantity_difference_total', 'quantity_difference')
            ->where('warehouse_id', auth()->user()->warehouse_id);
    }

    public function relationSearch(): array
    {
        return [
            'createdBy' => ['name'],
            'items.product' => ['name', 'sku', 'barcode'],
        ];
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('folio', fn (InventoryAdjustment $adjustment): string => $adjustment->folio)
            ->add('created_at')
            ->add('created_at_formatted', fn (InventoryAdjustment $adjustment): string => $adjustment->created_at?->format('d/m/Y H:i') ?? '-')
            ->add('type_label', fn (InventoryAdjustment $adjustment): string => $adjustment->typeLabel())
            ->add('items_count')
            ->add('difference_formatted', function (InventoryAdjustment $adjustment): string {
                $difference = (float) ($adjustment->quantity_difference_total ?? 0);

                return ($difference > 0 ? '+' : '').number_format($difference, 3);
            })
            ->add('created_by_name', fn (InventoryAdjustment $adjustment): string => $adjustment->createdBy->name)
            ->add('status_label', fn (InventoryAdjustment $adjustment): string => $adjustment->statusLabel());
    }

    public function columns(): array
    {
        return [
            Column::make('Folio', 'folio', 'id')->sortable(),
            Column::make('Fecha', 'created_at_formatted', 'created_at')->sortable(),
            Column::make('Tipo', 'type_label', 'adjustment_type')->sortable(),
            Column::make('Productos', 'items_count')->sortable(),
            Column::make('Diferencia', 'difference_formatted', 'quantity_difference_total')->sortable(),
            Column::make('Registró', 'created_by_name'),
            Column::make('Estado', 'status_label', 'status')->sortable(),
            Column::action('Acciones'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('adjustment_type', 'adjustment_type')
                ->dataSource(collect(InventoryAdjustment::typeOptions())->map(fn (string $name, string $id): array => compact('id', 'name'))->values())
                ->optionValue('id')
                ->optionLabel('name'),
            Filter::select('status', 'status')
                ->dataSource(collect([
                    ['id' => InventoryAdjustment::STATUS_PENDING, 'name' => 'Pendiente'],
                    ['id' => InventoryAdjustment::STATUS_AUTHORIZED, 'name' => 'Autorizado'],
                    ['id' => InventoryAdjustment::STATUS_COMPLETED, 'name' => 'Completado'],
                    ['id' => InventoryAdjustment::STATUS_CANCELLED, 'name' => 'Cancelado'],
                ]))
                ->optionValue('id')
                ->optionLabel('name'),
            Filter::datepicker('created_at', 'created_at'),
        ];
    }

    public function apply(int|string $rowId): void
    {
        $this->dispatch('apply-inventory-adjustment', rowId: $rowId);
    }

    public function cancel(int|string $rowId): void
    {
        $this->dispatch('cancel-inventory-adjustment', rowId: $rowId);
    }

    /** @return array<int, Button> */
    public function actions(InventoryAdjustment $row): array
    {
        return [Button::add('actions')->view('livewire.modules.inventory-adjustments.components.actions')];
    }
}
