<?php

return [

    'debounce' => (int) env('PRODUCT_SEARCH_DEBOUNCE', 300),

    // Mínimo de caracteres para SKU parcial y nombre. Los códigos exactos no tienen mínimo.
    'min_chars' => 2,

    'limit' => 20,

    /*
    | Sinónimos, una palabra por entrada, en minúsculas, sin acentos y en ambos sentidos si aplica.
    | Ej.: ['balata' => ['pastilla'], 'pastilla' => ['balata']]
    */
    'synonyms' => [],

    /*
    | permissions: basta con tener uno.
    | warehouse: 'user' usa el almacén del usuario; 'input' el elegido en el formulario.
    | only_available: solo lista productos con existencia en el almacén.
    | require_stock: se listan los agotados, pero no se pueden elegir.
    */
    'modules' => [
        'sales' => ['permissions' => ['sales.create'], 'warehouse' => 'user', 'only_available' => false, 'require_stock' => true],
        'quotes' => ['permissions' => ['quotes.create', 'quotes.update'], 'warehouse' => 'user', 'only_available' => false, 'require_stock' => false],
        'purchases' => ['permissions' => ['purchases.create', 'purchases.update'], 'warehouse' => 'input', 'only_available' => false, 'require_stock' => false],
        'inventory-adjustments' => ['permissions' => ['inventory-adjustments.create'], 'warehouse' => 'user', 'only_available' => false, 'require_stock' => false],
        'transfers' => ['permissions' => ['transfers.create', 'transfers.update'], 'warehouse' => 'user', 'only_available' => false, 'require_stock' => false],
    ],

];
