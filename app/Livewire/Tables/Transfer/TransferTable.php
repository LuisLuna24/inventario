<?php

namespace App\Livewire\Tables\Transfer;

use App\Models\Transfer;
use App\Models\Warehouse;
use App\Services\Inventory\TransferWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

final class TransferTable extends PowerGridComponent
{
    public string $tableName = 'transferTable';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public function setUp(): array
    {
        return [
            'header' => PowerGrid::header()->showSearchInput()->showToggleColumns(),
            'responsive' => PowerGrid::responsive()
                ->fixedColumns('folio_cell', 'actions')
                ->sortOrder('status_badge', 'type_label', 'origin_name', 'destination_name', 'date_formatted', 'items_count'),
            'footer' => PowerGrid::footer()->showPerPage()->showRecordCount(),
        ];
    }

    /** @return Builder<Transfer> */
    public function datasource(): Builder
    {
        abort_unless(auth()->user()?->can('transfers.view'), 403);

        return TransferWorkflow::visibleTo(auth()->user())
            ->withAggregate('originWarehouse as origin_name', 'name')
            ->withAggregate('destinationWarehouse as destination_name', 'name')
            ->withCount('items');
    }

    public function relationSearch(): array
    {
        return [
            'originWarehouse' => ['name'],
            'destinationWarehouse' => ['name'],
        ];
    }

    /** Permite buscar por folio (TR-000012), que se deriva del id. */
    public function beforeSearchId(?string $search): ?string
    {
        return preg_match('/^\s*tr-?0*(\d+)\s*$/i', (string) $search, $matches) ? $matches[1] : $search;
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            // En celular no cabe la columna de estatus: el badge va bajo el folio.
            ->add('folio_cell', fn (Transfer $transfer): HtmlString => new HtmlString(
                e($transfer->folio).'<span class="mt-1 block sm:hidden">'.$this->statusBadge($transfer).'</span>'
            ))
            ->add('date_formatted', fn (Transfer $transfer): string => $transfer->date->format('d/m/Y H:i'))
            ->add('origin_name')
            ->add('destination_name')
            ->add('items_count')
            ->add('type_label', fn (Transfer $transfer): string => match (true) {
                ! $transfer->is_request => 'Envío',
                (int) $transfer->origin_warehouse_id === (int) auth()->user()->warehouse_id => 'Me solicitaron',
                default => 'Yo solicité',
            })
            ->add('status_badge', fn (Transfer $transfer): HtmlString => new HtmlString($this->statusBadge($transfer)));
    }

    private function statusBadge(Transfer $transfer): string
    {
        return view('livewire.modules.transfers.components.status', ['transfer' => $transfer])->render();
    }

    public function columns(): array
    {
        return [
            Column::make('Folio', 'folio_cell', 'id')->sortable()->searchable(),
            Column::make('Fecha', 'date_formatted', 'date')->sortable(),
            Column::make('Tipo', 'type_label', 'is_request')->sortable(),
            Column::make('Origen', 'origin_name')->sortable(),
            Column::make('Destino', 'destination_name')->sortable(),
            Column::make('Productos', 'items_count')->sortable(),
            Column::make('Estatus', 'status_badge', 'status')->sortable(),
            Column::action('Acciones'),
        ];
    }

    public function filters(): array
    {
        $warehouses = Warehouse::query()->orderBy('name')->get(['id', 'name']);
        $statuses = collect(Transfer::statusOptions())->map(fn (string $name, string $id): array => compact('id', 'name'))->values();

        $types = collect(['incoming' => 'Me solicitaron', 'outgoing' => 'Yo solicité', 'direct' => 'Envío'])
            ->map(fn (string $name, string $id): array => compact('id', 'name'))->values();

        return [
            Filter::select('type_label', 'is_request')->dataSource($types)->optionLabel('name')->optionValue('id')
                ->builder(function (Builder $query, string $value): Builder {
                    $warehouseId = auth()->user()->warehouse_id;

                    return match ($value) {
                        'incoming' => $query->where('is_request', true)->where('origin_warehouse_id', $warehouseId),
                        'outgoing' => $query->where('is_request', true)->where('destination_warehouse_id', $warehouseId),
                        'direct' => $query->where('is_request', false),
                        default => $query,
                    };
                }),
            Filter::select('origin_name', 'origin_warehouse_id')->dataSource($warehouses)->optionLabel('name')->optionValue('id'),
            Filter::select('destination_name', 'destination_warehouse_id')->dataSource($warehouses)->optionLabel('name')->optionValue('id'),
            Filter::select('status_badge', 'status')->dataSource($statuses)->optionLabel('name')->optionValue('id'),
        ];
    }

    public function noDataLabel(): string
    {
        return 'No hay transferencias que mostrar.';
    }

    public function send(int $rowId): void
    {
        $this->dispatch('send-transfer', rowId: $rowId);
    }

    public function receive(int $rowId): void
    {
        $this->dispatch('receive-transfer', rowId: $rowId);
    }

    public function delete(int $rowId): void
    {
        $this->dispatch('delete-transfer', rowId: $rowId);
    }

    /** @return array<int, Button> */
    public function actions(Transfer $row): array
    {
        return [Button::add('actions')->view('livewire.modules.transfers.components.actions')];
    }
}
