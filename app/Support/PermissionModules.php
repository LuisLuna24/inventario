<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

/**
 * El módulo de un permiso es su primer segmento; su permiso "ver" es el que termina en ".view".
 */
final class PermissionModules
{
    private const MODULES = [
        'categories' => 'Categorías',
        'products' => 'Productos',
        'warehouses' => 'Almacenes',
        'methods' => 'Métodos de pago',
        'identities' => 'Identidades',
        'customers' => 'Clientes',
        'suppliers' => 'Proveedores',
        'purchases' => 'Compras',
        'inventory-adjustments' => 'Ajustes de inventario',
        'transfers' => 'Transferencias',
        'quotes' => 'Presupuestos',
        'sales' => 'Ventas',
        'cash' => 'Cajas',
        'employees' => 'Empleados',
        'roles' => 'Roles',
    ];

    private const ACTIONS = [
        'view' => 'Ver',
        'create' => 'Crear',
        'update' => 'Editar',
        'delete' => 'Eliminar',
        'confirm' => 'Confirmar recepción',
        'apply' => 'Autorizar y aplicar',
        'cancel' => 'Cancelar',
        'send' => 'Enviar',
        'receive' => 'Recibir',
        'types.manage' => 'Administrar tipos',
        'registers.manage' => 'Administrar cajas',
        'registers.assign' => 'Asignar cajas',
        'sessions.view' => 'Ver',
        'sessions.open' => 'Abrir turno',
        'sessions.close' => 'Cerrar turno',
        'sessions.override' => 'Intervenir turnos',
        'sessions.close.any' => 'Cerrar cualquier turno',
        'movements.create' => 'Registrar movimientos',
        'movements.authorize' => 'Autorizar movimientos',
        'differences.review' => 'Revisar diferencias',
        'differences.approve' => 'Aprobar diferencias',
    ];

    /** @return Collection<string, Collection<int, string>> */
    public static function grouped(): Collection
    {
        $order = array_flip(array_keys(self::MODULES));

        return Permission::query()->where('guard_name', 'web')->orderBy('id')->pluck('name')
            ->groupBy(fn (string $name): string => Str::before($name, '.'))
            ->sortBy(fn (Collection $names, string $module): int => $order[$module] ?? count($order));
    }

    public static function moduleLabel(string $module): string
    {
        return self::MODULES[$module] ?? Str::headline($module);
    }

    public static function actionLabel(string $permission): string
    {
        $action = Str::after($permission, '.');

        return self::ACTIONS[$action] ?? Str::headline($action);
    }

    /**
     * Agrega el permiso "ver" de cada módulo que tenga al menos un permiso seleccionado.
     *
     * @param  array<int, string>  $selected
     * @return array<int, string>
     */
    public static function withRequiredViews(array $selected): array
    {
        foreach (self::grouped() as $names) {
            $view = $names->first(fn (string $name): bool => str_ends_with($name, '.view'));

            if ($view !== null && $names->intersect($selected)->isNotEmpty()) {
                $selected[] = $view;
            }
        }

        return array_values(array_unique($selected));
    }
}
