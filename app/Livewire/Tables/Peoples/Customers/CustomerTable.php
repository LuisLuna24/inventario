<?php

namespace App\Livewire\Tables\Peoples\Customers;

use App\Models\Customer;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;
use Throwable;

final class CustomerTable extends PowerGridComponent
{
    public string $tableName = 'customerTable';

    public string $sortField = 'id';

    public string $sortDirection = 'desc';

    public function setUp(): array
    {
        return [
            'header' => PowerGrid::header()->showSearchInput(),
            'footer' => PowerGrid::footer()->showPerPage()->showRecordCount(),
        ];
    }

    public function datasource(): Builder
    {
        return Customer::query()->with('identity:id,name');
    }

    public function relationSearch(): array
    {
        return [];
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('identity_name', fn (Customer $model) => $model->identity?->name ?? 'Sin identidad')
            ->add('document_number')

            /** Example of custom column using a closure **/
            ->add('document_number_lower', fn (Customer $model) => strtolower($model->document_number))

            ->add('name')
            ->add('email')
            ->add('phone');
    }

    public function columns(): array
    {
        return [
            Column::make('Id', 'id'),
            Column::make('Documento', 'identity_name'),
            Column::make('Número de documento', 'document_number')
                ->sortable()
                ->searchable(),

            Column::make('Nombre', 'name')
                ->sortable()
                ->searchable(),

            Column::make('Correo', 'email')
                ->sortable()
                ->searchable(),

            Column::make('Teléfono', 'phone')
                ->sortable()
                ->searchable(),

            Column::action('Action'),
        ];
    }

    #[On('edit')]
    public function edit($rowId): void
    {
        $this->redirect(route('customers.edit', ['customer' => $rowId]));
    }

    public function delete(int|string $rowId): void
    {
        abort_unless(auth()->user()?->can('customers.delete'), 403);
        $customer = Customer::findOrFail($rowId);

        if ($customer->quotes()->exists() || $customer->layaways()->exists() || $customer->sales()->exists() || $customer->deliveryNotes()->exists()) {
            Flux::toast(
                heading: 'No se puede eliminar',
                text: 'El cliente tiene cotizaciones, apartados, ventas o notas de entrega relacionados.',
                variant: 'warning',
            );

            return;
        }

        try {
            $customer->delete();
        } catch (Throwable $e) {
            report($e);
            Flux::toast(
                heading: 'No se puede eliminar',
                text: 'El cliente está relacionado con otros registros.',
                variant: 'warning',
            );

            return;
        }

        Flux::toast(
            heading: 'Cliente eliminado',
            text: 'El cliente se ha eliminado correctamente.',
            variant: 'success',
        );
    }

    public function actions(Customer $row): array
    {
        return [
            Button::add('actions')
                ->view('livewire.modules.peoples.customers.components.actions'),
        ];
    }

    /*
    public function actionRules($row): array
    {
       return [
            // Hide button edit for ID 1
            Rule::button('edit')
                ->when(fn($row) => $row->id === 1)
                ->hide(),
        ];
    }
    */
}
