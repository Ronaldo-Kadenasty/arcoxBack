# Changelog — Arcox Backend

Registro cronológico de funcionalidades, correcciones de bugs y mejoras de arquitectura aplicadas al proyecto.

---

## [2026-12-16] — Mejoras Operativas y Correcciones en Carga UDV, Punto de Venta y Almacén

### Carga a UDV (`/udv-products/{udv_id}`)
- **Buscador activo en vivo (reemplaza `<datalist>`):** consulta top-10 por nombre, código o categoría (eliminando `Product::get()` en cada clic), con navegación por teclado (`↑`/`↓`/`Enter`/`Esc`), presentación, stock en almacén y stock actual en UDV.
- **Botón `↑ Max` y filtros rápidos:** relleno automático hasta `udv_max_stock` respetando stock real en almacén, pestañas `Todos / Por cargar / Bajo stock`, resaltado de `Reciente` y acciones contextuales (`Quitar` / `Deshacer` / candado).
- **Layout `sticky`:** barra superior fija con info de UDV + vendedor + escáner/buscador, barra de filtrado de tabla fija debajo, panel lateral `RESUMEN DE STOCK` fijo al hacer scroll y botón flotante para volver arriba.

### Punto de Venta (`/sales`)
- **Corrección de bugs críticos (`Sales.php`, vistas parciales y `public/js/scan.js`):**
  - Eliminado doble escaneo USB (`scan.js` ignora escaneos globales cuando el foco ya está en un campo de entrada).
  - Revocación automática de promociones (`CPxP`/`CxP`) y retiro de regalos cuando el carrito deja de cumplir condiciones (`revalidateAppliedPromotions`), evitando descuentos fantasma.
  - Validación combinada de stock **Pieza + Paquete** en tiempo real en todas las operaciones del carrito.
  - Sincronización en vivo de `efectivo`, `discount_for_purchase_quantity`, `total_discount` y `change` (`updatedEfectivo`, `updatedDiscountForPurchaseQuantity`).
  - Desactivada la llamada forzosa a `WindowsPrintConnector("ECMP2")` en servidores Linux (solo se ejecuta en Windows si se define `POS_WINDOWS_PRINTER`), eliminado listener muerto de prueba en `sales.blade.php`, y persistencia de `date` y `sale_code` (`POS-...`).
  - Aislamiento de carrito por usuario (`Cart::session('pos_user_...')`), `mount()` silencioso, eager loading null-safe en promociones, buscador de cliente por teléfono limpio, y reemplazo de `<datalist>` por buscador activo con barra y panel `sticky`.

### Módulo de Almacén (`/products`, `/load-product_inventory`, `/add-product`, `/edit-product`, `/losses/{id}`)
- **Listado de Almacén (`/products`):**
  - Tabla compacta de **6 columnas sin scroll horizontal**, mostrando stock `En UDVs`, margen real y alerta `Bajo costo`.
  - **Scroll infinito automático** (30 en 30 con `IntersectionObserver`, `Ver todos`, botón `↑` y optimización SQL `withSum('losses', 'loss')`).
  - Búsqueda por nombre o código de barras, filtros por Proveedor, Presentación y Ordenamiento, contadores clicables (`Todos`, `Sin stock`, `Stock bajo ≤ 10`), panel de filtros y `<thead>` `sticky`.
  - **Protección contra borrado en cascada:** `deleteProduct()` bloquea la eliminación si el producto (o su paquete vinculado) tiene ventas registradas en `sale_details`.
- **Cargar Inventario (`/load-product_inventory`):**
  - Buscador activo en vivo, costo de factura obligatorio con `last_price` como sugerencia en `placeholder` + neto estimado con flete prorrateado, decimales (`step="0.01"`), sincronización completa **Pieza → Paquete** (`stock`, `total_package`, `net_cost`, `price`, `provider_id`, `last_price`), carrito aislado por usuario y barra/resumen `sticky`.
- **Crear y Editar Producto (`/add-product`, `/edit-product`):**
  - Buscador activo de piezas disponibles (sin paquete vinculado) y bloqueo contra paquetes duplicados; sincronización inicial de `total_package` en la pieza padre.
  - En edición: etiqueta clara `Cantidad (piezas en almacén)` con equivalencia automática en paquetes, vista previa de imagen actual y guía informativa de precio sugerido.
- **Mermas (`/losses/{product_id}`):**
  - Búsqueda en UDV por `old_product_id` con `lockForUpdate()` (inmune a cambios de barcode y duplicados históricos), `abort(404)`, `WithPagination` Bootstrap, protección contra división por cero, visualización en vivo del stock en almacén y UDV seleccionada.

---

## [2026-12-15] — Reportes Avanzados (Feature Flags) y Corrección Integral de Bugs

### Nuevas Funcionalidades
- **Infraestructura de Feature Flags (`config/features.php`, `App\Support\Feature`, middleware `feature:*`):**
  - Todos los reportes comerciales nuevos inician apagados (`false`) por defecto en producción.
  - Permiten activación en paquete (`FEATURE_ADVANCED_REPORTS=true`) o individual por módulo (`FEATURE_REPORT_CASH_CUT`, `FEATURE_REPORT_PROFIT`, `FEATURE_REPORT_TOP_PRODUCTS`, `FEATURE_REPORT_DISCOUNTS`, `FEATURE_REPORT_LOSSES`, `FEATURE_REPORT_CLIENTS`, `FEATURE_REPORT_EXPENSES_BY_CONCEPT`).
- **7 Reportes Avanzados integrados en el selector `Tipo de reporte` de `/sales-reports` con exportación a PDF (`/advanced-reports/pdf/{report}`):**
  1. **Corte de Caja (`cash_cut`):** liquidación por UDV (ventas pagadas/pendientes/canceladas, gastos desglosados por concepto, almacén y neto a entregar).
  2. **Utilidad Real (`profit`):** ingresos netos vs `net_cost`, gastos y mermas, con margen y desglose por UDV y categoría.
  3. **Top Productos (`top_products`):** top 25 más vendidos, alertas de stock bajo y productos sin movimiento.
  4. **Descuentos y Regalos (`discounts`):** auditoría por vendedor/UDV de descuentos y piezas regaladas.
  5. **Mermas Consolidadas (`losses`):** consolidado almacén vs UDVs con costo perdido (`loss * net_cost`).
  6. **Cartera Clientes (`clients`):** clientes activos (ticket promedio y frecuencia) e inactivos por días configurables.
  7. **Gastos por Concepto (`expenses_by_concept`):** agrupación de `expense_details` por concepto y por unidad.
- **Comando de mantenimiento `php artisan arcox:audit-udv-duplicates` (`--fix`):** detecta y consolida filas duplicadas históricas en `udv_products` por `(udv_id, old_product_id)`.

### Correcciones en Reportes, PDFs y Exportación
- **`SalesReports` (`/sales-reports`) y `ExportController`:**
  - Filtrado de gastos (`bills`) por la UDV del vendedor seleccionado (`whereHas('udv', ...)`), corrigiendo tanto pantalla como PDF completo y Ticket Detalles.
  - Paginación independiente (`salesPage` y `billsPage`) para evitar que cambiar de página en Ventas vacíe la tabla de Gastos.
  - Botones de exportación PDF y Excel visibles desde el inicio en *Venta por día* y *Visitas* (fecha de hoy precargada).
  - Consistencia de `Ventas totales` para el rol `Fake Admin`, `total_items` filtrado a `status = 'paid'`, `colspan="8"` y limpieza de `</div>` extra.
- **Plantillas PDF y Excel:**
  - `pdfs/report.blade.php`: corregida fecha de gastos (`$bill->created_at` en vez de `$sale->created_at`), vendedor null-safe (`?? 'N/A'`), alineación del pie `<tfoot>` de gastos y estados vacíos.
  - `pdfs/visits_report.blade.php` y `ExportController::exportVisitsPDF`: corregida numeración saltada (`->values()` + `$loop->iteration`).
  - `pdfs/ticket_report.blade.php`: fallback de fechas por query string y resumen de Gastos + Neto al pie.
  - `SalesExport.php`: respeta filtro de vendedor (`user_id`), fecha seleccionada en `reportType = 0` y usa `leftJoin`.
- **`Bills` (`/bills`), `Losses` (`/losses/{id}`) y `CargoDetails` (`/cargo-details/{id}`):**
  - `Bills`: rango de fechas de día completo (`00:00:00`–`23:59:59`), `resetPage()` al filtrar y suma `total_expenses` antes de paginar.
  - `Losses`: corregida validación de stock almacén vs UDV, protección ante producto ausente en UDV y cálculo de `total_pieces` restando `$this->loss` en vez de `$stock`.
  - `CargoDetails`: `resetPage()` al filtrar o limpiar fecha.

### Refactor de Carga a UDV y Correcciones en Inventario, Ventas y API
- **`UdvProducts` (`/udv-products/{id}`):**
  - Eliminado uso de `Darryldecode\Cart` global (evita colisión de sesiones con `/sales` y `/load-product_inventory`).
  - Refactorizado con estado propio basado en **deltas (`to_load`)**, eliminando el bug de concurrencia con ventas móviles y el parche `'modified' => true` que ignoraba productos recién escaneados.
  - Búsqueda unificada por `old_product_id` (evita duplicación de filas al cambiar códigos de barras), `lockForUpdate()` con revalidación de stock almacén (incluyendo Paquete + Pieza) y `>` en `udv_max_stock`.
- **`EditProduct`, `AddProduct`, `Products` y `LoadProductInventory`:**
  - `EditProduct`: sincroniza `udv_products` por `old_product_id` (incluyendo `barcode`, `image`, `price`, `name`, `slug`, `description` y `piece_barcode`), sincroniza pieza/paquete al editar stock y mueve la validación de imagen (`max:1024`) fuera del `try/catch`.
  - `LoadProductInventory`: corregida la suma doble de piezas y la división fija `/ 20` (usa `pieces_per_package` real y sincroniza paquete/pieza), bloquea costos `<= 0` o vacíos y valida flete `>= 0`.
  - `AddProduct` y `Products`: validación numérica en `profit_percentage` (evita error SQL con `%`), `pieces_per_package >= 1`, `piece` tipo `piece`, slug único, limpieza completa de `udv_products` al eliminar pieza y comillas seguras en `deleteProduct()`.
- **`Sales` (`/sales`):**
  - `DxC` null-safe, validación de efectivo contra `$total - $total_discount`, recálculo automático de descuentos/cambio/regalos al modificar carrito, limpieza de `$this->name` tras venta, `$listeners` y `ScanCode()` corregidos, control contra aplicación duplicada de `cpxp`/`cxp` y `lockForUpdate()` al descontar stock.
- **API Vendedores (`ApiUdvsController` y `ApiSaleController`):**
  - Null-checks en `UdvProduct` en `PUT /api/udvs/update/{id}` y defaults seguros (`?? 0`, `?? false`) en `POST /api/sale`.

### Correcciones en Módulos Administrativos y Permisos
- **`AddBill` (`/add-bill/{udv_id}`):** `remove()` ahora limpia `$concept`, `$description` y `$amount`, `save()` guarda solo filas activas en `$inputs`, valida gastos vacíos y montos `> 0`, y el input numérico soporta centavos (`step="0.01"`).
- **`Promotions`, `AddPromotion` y `EditPromotion`:** `remove()` limpia regalos eliminados, corregido bloqueo en `PxQR`, `WithPagination`, `exists:products,name`, rangos numéricos y visualización de `PxQR` en modal.
- **`Users`, `AddUser` y `EditUser`:** autorización por rol real (evita escalamiento a `Administrator` y borrado de contraseñas cambiando `{role}` en URL), contraseña opcional en edición, eliminado `dd($th)`, transacción en alta y `resetPage()`.
- **`Categories`, `AddCategory` y `EditCategory`:** impide eliminar categorías con proveedores asignados (evita borrado en cascada) y saca validación de imagen (`max:1024`) fuera de `try/catch`.
- **`Settings`, `Providers` y `routes/web.php`:** corregido `@error` y validación `0..100` para `descuento-sat` en Configuración, `public $provider` en `EditProvider`, protección contra `min([])` en `Providers`, y middlewares de permisos agregados en `/load-product_inventory`, `/users*`, `/promotions` (`Ver promociones`) y `/denominations`.

---

## [2026-12-10] — Endpoint API de Gastos por UDV (`1f710f8`)
- Agregado `POST /api/bills` (`ApiBillsController`, `BillResource`, `ExpenseDetailResource`, `ApiBillsTest`) bajo `auth:sanctum` replicando la lógica transaccional de `AddBill`.
