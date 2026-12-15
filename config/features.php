<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feature Flags — Módulos Comerciales / Reportes Avanzados
    |--------------------------------------------------------------------------
    | Por defecto todos inician apagados (false) para que puedas desplegar
    | correcciones en producción sin exponer módulos nuevos hasta venderlos.
    |
    | - Activar todo el paquete: FEATURE_ADVANCED_REPORTS=true
    | - Activar un reporte individual: FEATURE_REPORT_CASH_CUT=true (etc.)
    */

    'advanced_reports' => filter_var(env('FEATURE_ADVANCED_REPORTS', false), FILTER_VALIDATE_BOOLEAN),

    'reports' => [
        'cash_cut' => filter_var(env('FEATURE_REPORT_CASH_CUT', false), FILTER_VALIDATE_BOOLEAN),
        'profit' => filter_var(env('FEATURE_REPORT_PROFIT', false), FILTER_VALIDATE_BOOLEAN),
        'top_products' => filter_var(env('FEATURE_REPORT_TOP_PRODUCTS', false), FILTER_VALIDATE_BOOLEAN),
        'discounts' => filter_var(env('FEATURE_REPORT_DISCOUNTS', false), FILTER_VALIDATE_BOOLEAN),
        'losses' => filter_var(env('FEATURE_REPORT_LOSSES', false), FILTER_VALIDATE_BOOLEAN),
        'clients' => filter_var(env('FEATURE_REPORT_CLIENTS', false), FILTER_VALIDATE_BOOLEAN),
        'expenses_by_concept' => filter_var(env('FEATURE_REPORT_EXPENSES_BY_CONCEPT', false), FILTER_VALIDATE_BOOLEAN),
    ],
];
