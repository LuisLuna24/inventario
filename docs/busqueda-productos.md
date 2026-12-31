# Búsqueda de productos

Todo en la base de datos de la aplicación (FULLTEXT de MySQL/MariaDB). No necesita servidor de búsqueda,
cola ni cron. La lógica está en `App\Services\ProductSearchService`.

## Cómo busca

1. Código de barras exacto (si coincide, no se mezcla con nada más).
2. SKU exacto y después SKU que **empieza** igual.
3. Nombre y SKU por palabras (desde 2 caracteres): deben coincidir todas, en cualquier orden. Las palabras
   de 3 o más letras y la última que se escribe admiten estar a medias; los demás números deben ser exactos.

Un SKU exacto, o una lista ya llena con códigos, no lanza la búsqueda por nombre.
Un código escaneado (Enter) se encuentra aunque la cuadrícula tenga otra categoría elegida.

Se ignoran acentos y se separan letras de números (`150sz` = `150 SZ`, `DM-150` = `dm 150`).
**No corrige errores ortográficos**: `balta` no encuentra `balata`.

## Cómo está guardado

`products.search_text` guarda las palabras normalizadas con el prefijo `xq`. Así MySQL y MariaDB indexan
también `dm`, `z` o `de` sin cambiar la configuración del servidor (algo que un hosting compartido no permite).
Se actualiza solo al guardar un producto con el modelo.

Si cargas productos sin eventos (seeders con `WithoutModelEvents`, `DB::table`, `upsert`, importar SQL):

```bash
php artisan products:rebuild-search
```

## Publicar en Hostinger

```bash
php artisan migrate --force
```

La migración agrega la columna, la rellena para los productos existentes y crea los índices.
Haz un respaldo antes. Compila los estilos (`npm run build`) y sube `public/build`.

Probado en MySQL 8.4. **No se ha probado en MariaDB**: revisa la versión en phpMyAdmin.

## Ajustes

`config/product-search.php`: debounce (`PRODUCT_SEARCH_DEBOUNCE`), mínimo de caracteres, límite, sinónimos
(una palabra por entrada) y ajustes por módulo.

## Usar el buscador en otro módulo

```blade
<div x-on:product-selected.window="miFuncion($event.detail.product)">
    <livewire:components.product-search module="sales" :category-id="$categoryId" />
</div>
```

Cada módulo se declara en `config/product-search.php` (permisos, almacén, disponibilidad) y sus datos
de salida en `ProductSearch::payload()`. Un buscador por pantalla: el evento se escucha en `window`.

Si la pantalla ya muestra cards, usa `cards wire:model.live="productSearch"`: no hay desplegable y el formulario
filtra sus cards con el trait `App\Livewire\Concerns\FiltersCatalogBySearch`.

El evento solo sirve para armar la pantalla. **Al guardar, valida de nuevo en el servidor**.

## Pruebas

```bash
php artisan test --filter=ProductSearch
```

Esa suite usa SQLite y no comprueba FULLTEXT. Para eso hay pruebas aparte, con una base MySQL separada
cuyo nombre termine en `_test` (solo borra lo que la prueba crea):

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_DATABASE='inventario_test'; php vendor/bin/pest tests/MySql
```

Rendimiento, con otra base terminada en `_perf`:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_DATABASE='inventario_perf'; $env:PERF_PRODUCTS='100000'; php vendor/bin/pest tests/Performance
```

Cierra esa terminal después, para que las variables no afecten a otros comandos.

## Medidas

2026-12-30, equipo de desarrollo, MySQL 8.4, 100 000 productos sintéticos, mediana. Un hosting compartido
será más lento. No se probó con 1 000 000.

| Búsqueda | Tiempo |
|---|---|
| Código de barras | 2.5 ms |
| SKU exacto / parcial | 5 ms |
| Palabra común (unas 12 500 coincidencias) | 104 ms |
| La misma, solo con existencia | 123 ms |
| Dos palabras, una presente en todos | 245 ms |

La cuadrícula de catálogo (sin cambios: `order by name`, sin índice en `name`) tarda 221 ms en la primera
página y 418 ms en la página 500.
