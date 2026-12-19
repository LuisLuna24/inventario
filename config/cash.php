<?php

return [
    'approval_limit' => 1000,

    // Cierre a ciegas: oculta el esperado y la diferencia hasta que el cajero termina de contar.
    'blind_close' => (bool) env('CASH_BLIND_CLOSE', false),
];
