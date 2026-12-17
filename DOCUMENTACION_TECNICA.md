# DOCUMENTACIÓN TÉCNICA: FERRE-CRM

**Versión del documento:** 2.0  
**Plataforma:** Ferre-CRM — Sistema de Gestión Comercial para Ferreterías (Perú)  
**Arquitectura:** Monolito Modular Full-Stack (Laravel 13 + Livewire 4 Single-File Components)  
**Moneda e Impuestos:** Soles Peruanos (`PEN - S/`) · IGV 18 % (`config('app.tax_rate', 0.18)`)

---

## 1. Resumen Ejecutivo

**Ferre-CRM** es un sistema ERP ligero y CRM comercial diseñado específicamente para la operación diaria de ferreterías y distribuidoras de materiales de construcción en el mercado peruano. Su propósito central es sustituir el control manual en cuadernos o planillas dispersas por una plataforma web centralizada, responsiva y segura que digitaliza tres procesos críticos del negocio ferretero:

1. **Control de inventario en tiempo real**, con catálogo de materiales por código SKU, unidad de despacho (*unidad, bolsa, kilo, varilla, metro, galón, caja, rollo, millar*), descuento automático de existencias al concretar una venta y alertas tempranas de reposición cuando el stock cae por debajo de 5 unidades.
2. **Facturación comercial adaptada a Perú**, con cálculo íntegro en servidor de subtotales, Impuesto General a las Ventas (IGV del 18 %), formato monetario peruano (`S/ 1,500.00`), identificación fiscal mediante RUC / DNI y emisión de comprobantes en formato PDF listos para envío o impresión.
3. **Gestión de cuentas por cobrar (fiados) y abonos parciales**, permitiendo registrar ventas al crédito con o sin adelanto inicial, controlar pagos parciales sucesivos con actualización automática del saldo pendiente y transición inmediata al estado **Pagado** una vez cubierta la totalidad del comprobante.

La plataforma implementa aislamiento estricto de datos por cuenta (arquitectura multiusuario lógica por `user_id`), personalización de identidad corporativa (nombre comercial, RUC y logotipo) y cumplimiento de estándares de accesibilidad WCAG 2.2 AA y seguridad HTTP.

---

## 2. Stack Tecnológico

El sistema se construye sobre un stack moderno de PHP y frontend reactivo sin SPA separada, minimizando la complejidad operativa y manteniendo latencias bajas en transacciones de inventario y facturación.

| Capa | Tecnología | Versión / Paquete | Rol en el sistema |
|---|---|---|---|
| **Backend & Framework** | PHP / Laravel | PHP `^8.3` · `laravel/framework: ^13.17` | Enrutamiento, ORM Eloquent, transacciones ACID, Policies, Storage y middleware de seguridad. |
| **Autenticación** | Laravel Fortify | `laravel/fortify: ^1.37.2` | Inicio de sesión, registro, recuperación/restablecimiento de contraseña con tokens seguros y gestión de sesiones. |
| **Reactividad Full-Stack** | Livewire 4 + Blaze | `livewire/livewire: ^4.1` · `livewire/blaze: ^1.0` | Componentes Single-File (`⚡*.blade.php`) para CRUDs, POS dinámico, filtros en vivo y navegación SPA (`wire:navigate`). |
| **Librería UI** | Flux UI 2 | `livewire/flux: ^2.13.1` | Componentes empresariales accesibles (sidebar colapsable, modales, inputs, selectores, toasts, dropdowns). |
| **Estilos & Build** | Tailwind CSS v4 + Vite 8 | `tailwindcss: ^4.0.7` · `vite: ^8.0.0` · `vite-plus: 0.3.0` | Sistema de diseño utilitario Mobile-First, soporte de modo claro/oscuro y empaquetado de assets de producción. |
| **Interactividad Cliente** | Alpine.js | Integrado vía Livewire 4 | Filtrado instantáneo de catálogo en POS, cierre automático del drawer móvil y controles reactivos ligeros. |
| **Base de Datos** | SQLite / MySQL | SQLite (desarrollo/ligero) · MySQL/PostgreSQL (producción) | Persistencia relacional con claves foráneas en cascada, índices compuestos y bloqueos pesimistas (`lockForUpdate`). |
| **Generación PDF** | Laravel DomPDF | `barryvdh/laravel-dompdf: ^3.1` | Renderizado de facturas comerciales en formato A4 con CSS 2.1, tablas puras y tipografía `DejaVu Sans`. |
| **Calidad & Testing** | PHPUnit / Pest / Larastan / Pint | `pestphp/pest: ^5.3` · `larastan/larastan: ^3.9` · `laravel/pint: ^1.27` | Pruebas automatizadas de integración/funcionales, análisis estático de tipos y formateo de código. |

---

## 3. Arquitectura de la Base de Datos

El modelo relacional se estructura alrededor de cinco tablas principales de negocio (`users`, `products`, `clients`, `invoices` e `invoice_items`), diseñadas con particionamiento lógico por `user_id` e índices compuestos para optimizar consultas agregadas del Dashboard y listados filtrados.

### 3.1. Diccionario de Tablas Principales

#### Tabla `users`
Almacena las credenciales de acceso y la identidad corporativa de cada ferretería (mediante la migración `add_company_settings_to_users_table`).

| Columna | Tipo | Restricciones / Notas |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Clave primaria autoincremental. |
| `name` | `VARCHAR(255)` | Nombre del administrador / emisor. |
| `email` | `VARCHAR(255)` | Único (`UNIQUE`). Credencial de acceso. |
| `password` | `VARCHAR(255)` | Hash seguro (Bcrypt/Argon2). |
| `company_name` | `VARCHAR(255)` | `NULLABLE`. Nombre comercial de la ferretería (por defecto `Ferre-CRM`). |
| `company_ruc` | `VARCHAR(20)` | `NULLABLE`. RUC fiscal mostrado en sidebar y comprobantes PDF. |
| `company_logo_path` | `VARCHAR(255)` | `NULLABLE`. Ruta relativa del logotipo en el disco `public`. |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at`. |

#### Tabla `products`
Catálogo de materiales y herramientas del inventario de cada ferretería.

| Columna | Tipo | Restricciones / Notas |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Clave primaria. |
| `user_id` | `BIGINT UNSIGNED` | FK → `users.id` (`ON DELETE CASCADE`). |
| `name` | `VARCHAR(255)` | Nombre comercial del producto. |
| `sku` | `VARCHAR(255)` | `NULLABLE`. Código interno / referencia SKU. |
| `price` | `DECIMAL(10, 2)` | Precio unitario de venta en Soles (`S/`). |
| `stock` | `INTEGER` | Existencia física actual (`DEFAULT 0`). |
| `unit` | `VARCHAR(255)` | Unidad de despacho (`DEFAULT 'unidad'`). |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at`. |
| **Índices** | Compuestos | `(user_id, name)` · `(user_id, stock)` (acelera alertas `< 5`). |

#### Tabla `clients`
Directorio de clientes (contratistas, constructoras y maestros de obra).

| Columna | Tipo | Restricciones / Notas |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Clave primaria. |
| `user_id` | `BIGINT UNSIGNED` | FK → `users.id` (`ON DELETE CASCADE`). |
| `name` | `VARCHAR(255)` | Nombre completo o razón social. |
| `email` | `VARCHAR(255)` | `NULLABLE`. Correo de contacto / facturación. |
| `tax_id` | `VARCHAR(30)` | `NULLABLE`. RUC o DNI del cliente. |
| `address` | `VARCHAR(255)` | `NULLABLE`. Dirección fiscal o de obra. |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at`. |
| **Índices** | Compuesto | `(user_id, name)`. |

#### Tabla `invoices`
Cabecera de comprobantes de venta, control de estado documental y estado de cobro (contado/fiado).

| Columna | Tipo | Restricciones / Notas |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Clave primaria. |
| `user_id` | `BIGINT UNSIGNED` | FK → `users.id` (`ON DELETE CASCADE`). |
| `client_id` | `BIGINT UNSIGNED` | FK → `clients.id` (`ON DELETE CASCADE`). |
| `number` | `VARCHAR(20)` | Correlativo autogenerado (`FAC-0001`, `FAC-0002`, ...). |
| `issue_date` | `DATE` | Fecha de emisión del comprobante. |
| `status` | `ENUM` | `'draft'`, `'sent'`, `'paid'` (`DEFAULT 'draft'`). |
| `payment_status` | `ENUM` | `'paid'`, `'pending'` (`DEFAULT 'pending'`). |
| `amount_paid` | `DECIMAL(10, 2)` | Total acumulado de abonos recibidos (`DEFAULT 0.00`). |
| `subtotal` | `DECIMAL(12, 2)` | Base imponible calculada en servidor. |
| `tax_total` | `DECIMAL(12, 2)` | Monto de IGV (18 %) calculado en servidor. |
| `total` | `DECIMAL(12, 2)` | Importe total (`subtotal + tax_total`). |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at`. |
| **Índices** | Único / Compuestos | `UNIQUE(user_id, number)` · `(user_id, issue_date)` · `(user_id, status)` · `(user_id, payment_status)`. |

#### Tabla `invoice_items`
Líneas de detalle inmutables (instantánea comercial) asociadas a cada factura.

| Columna | Tipo | Restricciones / Notas |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Clave primaria. |
| `invoice_id` | `BIGINT UNSIGNED` | FK → `invoices.id` (`ON DELETE CASCADE`). |
| `product_id` | `BIGINT UNSIGNED` | `NULLABLE`, indexado. Referencia al producto de inventario para trazabilidad y reintegro de stock. |
| `description` | `VARCHAR(255)` | Nombre del producto capturado al momento de la venta. |
| `quantity` | `DECIMAL(10, 2)` | Cantidad vendida. |
| `unit_price` | `DECIMAL(12, 2)` | Precio unitario vigente obtenido de `products` en servidor. |
| `line_total` | `DECIMAL(12, 2)` | `round(quantity * unit_price, 2)`. |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at`. |

### 3.2. Relaciones Entidad-Relación (1:N)

- **`User` 1 → N `Product`**: Cada usuario posee su catálogo independiente de materiales.
- **`User` 1 → N `Client`**: Cada usuario gestiona su propia cartera de clientes.
- **`User` 1 → N `Invoice`**: Cada comprobante pertenece estrictamente a un propietario.
- **`Client` 1 → N `Invoice`**: Un cliente puede tener múltiples comprobantes asociados.
- **`Invoice` 1 → N `InvoiceItem`**: Una factura contiene una o más líneas de productos.

### 3.3. Control de Concurrencia y Transacciones ACID (`DB::transaction` + `lockForUpdate`)

Todas las operaciones que alteran existencias o saldos financieros (creación de factura, edición de borrador, eliminación de borrador y registro de abonos) se ejecutan dentro de `DB::transaction()` utilizando bloqueos pesimistas a nivel de fila (`->lockForUpdate()`):

1. **Prevención de sobreventa (Race Conditions)**: Al guardar una factura en `pages/invoices/⚡create.blade.php`, el sistema agrega las cantidades solicitadas por `product_id`, bloquea las filas correspondientes en `products` con `lockForUpdate()`, verifica que `stock >= cantidad_total_solicitada` y solo entonces ejecuta `$product->decrement('stock', $quantity)`. Si dos ventas simultáneas compiten por las últimas unidades de cemento o fierro, la segunda espera a que la primera confirme y valida contra el stock real remanente, evitando inventarios negativos.
2. **Correlativo seguro por usuario**: La generación del número de factura (`FAC-0001`) bloquea la consulta de máximo `id` del usuario dentro de la misma transacción, evitando colisiones en el índice `UNIQUE(user_id, number)`.
3. **Atomicidad en edición y eliminación de borradores**: Al editar o eliminar una factura en estado `draft`, primero se reintegra el stock previo con `lockForUpdate()` y `increment('stock', ...)` y luego se descuentan las nuevas cantidades. Si cualquier validación falla, la transacción realiza *rollback* completo sin dejar stock descuadrado.

---

## 4. Roles y Perfiles de Usuario

Actualmente Ferre-CRM opera bajo un modelo de cuenta propietaria directa orientada a micro y pequeñas empresas ferreteras, donde cada cuenta registrada representa un entorno operativo aislado.

### Perfil: Administrador / Dueño de Ferretería

- **Alcance de permisos**: Control total sobre su propia instancia lógica de inventario, clientes, facturación, cobros/fiados, exportación de PDF y personalización de marca. Sin visibilidad alguna sobre datos de otros usuarios registrados.
- **Flujo de trabajo operativo típico**:
  1. **Configuración inicial**: Ingresa a `/settings/company` para registrar la razón social de su ferretería, su RUC y subir su logotipo oficial.
  2. **Carga de inventario y clientes**: Registra materiales en `/products` (SKU, unidad, precio en `S/` y stock físico) y contratistas/clientes en `/clients` (RUC/DNI, correo y dirección).
  3. **Monitoreo diario**: Inicia sesión en `/dashboard` para revisar el total facturado del mes, el monto total fiado por cobrar y el panel de *Reposición prioritaria de almacén* (`stock < 5`).
  4. **Atención en mostrador (POS)**: Accede a `/invoices/create`, selecciona el cliente, filtra materiales, indica cantidades y elige entre *Pagado al contado* o *Fiado (Por cobrar)* (con adelanto opcional).
  5. **Gestión de cobros y comprobantes**: Desde `/invoices/{id}` descarga el comprobante en PDF, gestiona el ciclo documental (`draft → sent → paid`) y registra abonos parciales conforme el cliente amortiza su deuda.

---

## 5. Módulos y Requisitos Funcionales

| Módulo | Ruta principal | Componente / Controlador |
|---|---|---|
| **Dashboard** | `/dashboard` | `resources/views/pages/⚡dashboard.blade.php` |
| **Gestión de Inventario** | `/products` | `resources/views/pages/products/⚡index.blade.php` |
| **Directorio de Clientes** | `/clients` | `resources/views/pages/clients/⚡index.blade.php` |
| **Ventas y Cuentas por Cobrar** | `/invoices` | `resources/views/pages/invoices/⚡index.blade.php` |
| **Punto de Venta (Crear / Editar)** | `/invoices/create`, `/invoices/{invoice}/edit` | `pages/invoices/⚡create.blade.php`, `⚡edit.blade.php` |
| **Detalle de Factura y Abonos** | `/invoices/{invoice}` | `resources/views/pages/invoices/⚡show.blade.php` |
| **Exportación PDF** | `/invoices/{invoice}/pdf` | `App\Http\Controllers\InvoicePdfController` + `resources/views/pdf/invoice.blade.php` |
| **Configuración de Empresa** | `/settings/company` | `resources/views/pages/settings/⚡company.blade.php` |
| **Cuenta y Seguridad** | `/settings/profile`, `/settings/security`, `/settings/appearance` | `resources/views/pages/settings/⚡*.blade.php` |

### 5.1. Dashboard (`/dashboard`)
- Calcula métricas mediante **agregaciones SQL directas** (`SUM`, `COUNT` y `DB::raw`) sobre `Auth::user()`, evitando cargar colecciones innecesarias en memoria PHP:
  - **Total Facturado (Mes)**: Suma de `total` de comprobantes emitidos en el mes en curso con estado `sent` o `paid`.
  - **Total Fiado (Por Cobrar)**: Suma de `MAX(total - amount_paid, 0)` para facturas con `payment_status = 'pending'`.
  - **Productos con Bajo Stock**: Conteo de productos con `stock < 5`.
  - **Cartera de Clientes**: Total de clientes registrados del usuario.
- Incluye el panel **Reposición prioritaria de almacén** (listado de productos críticos ordenados por menor stock con acceso directo al inventario filtrado) y la tabla/tarjetas de **Últimas 5 ventas registradas**.

### 5.2. Gestión de Inventario (`/products`)
- CRUD completo sobre modales reactivos de Livewire/Flux con búsqueda en tiempo real (`wire:model.live.debounce.300ms`) por nombre o código SKU y paginación de 10 elementos.
- Filtro rápido mediante checkbox y parámetro URL (`?lowStockOnly=true`) para aislar productos con menos de 5 unidades.
- Soporte para 9 unidades de despacho ferreteras (*unidad, bolsa, kilo, varilla, metro, galón, caja, rollo, millar*).
- Indicadores de stock diferenciados con icono y texto: normal (verde), bajo stock `< 5` (`¡Reponer!`, rojo) y agotado `0` (`Agotado`, contraste alto).

### 5.3. Punto de Venta (`/invoices/create` y `/invoices/{invoice}/edit`)
- Selección obligatoria de cliente perteneciente al usuario y fecha de emisión.
- Modalidad de cobro configurable: **Fiado (Por cobrar)** con campo opcional de *Adelanto / Abono inicial (S/)*, o **Pagado al contado**.
- Buscador instantáneo en cliente (Alpine.js) para filtrar el selector de productos por nombre o SKU sin round-trips al servidor.
- Líneas dinámicas con adición y eliminación sin recargar la página, validación visual y de servidor contra el stock físico disponible, y cálculo de vista previa en vivo.
- Panel independiente de **Resumen de Facturación** (fijo a la derecha en escritorio `≥ 1280px` y destacado al final en móvil/tablet) con desglose de Subtotal, IGV (18 %), Total a Pagar, Abono inicial y Saldo Fiado.

### 5.4. Cuentas por Cobrar / Fiados (`/invoices` y `/invoices/{invoice}`)
- Listado paginado con triple filtro combinable: estado documental (`draft`, `sent`, `paid`), condición de cobro (`pending`, `paid`) y cliente específico.
- **Transiciones de estado estrictas**:
  - `draft → sent` (acción *Enviar*).
  - `sent → paid` (acción *Marcar pagada*; si existía saldo pendiente, lo liquida automáticamente igualando `amount_paid = total` y `payment_status = 'paid'`).
  - Cualquier otra transición lanza `ValidationException`.
- **Registro de Abonos Parciales**: Desde el detalle (`/invoices/{invoice}`), el modal *Registrar Abono* muestra el saldo pendiente actual (`$invoice->pendingBalance()`), valida que el monto sea `> 0` y no exceda el saldo pendiente, incrementa `amount_paid` dentro de una transacción con `lockForUpdate()`, y cuando `amount_paid >= total` promueve automáticamente el comprobante a `payment_status = 'paid'` y `status = 'paid'`.

### 5.5. Configuración de Marca (`/settings/company`)
- Permite personalizar `company_name`, `company_ruc` y subir un logotipo (`PNG`, `JPG`, `WEBP`, `SVG`, máx. 2 MB) almacenado en `Storage::disk('public')` bajo `logos/`.
- Vista previa reactiva inmediata antes de guardar y opción para restaurar las iniciales por defecto (`companyInitials()`).
- El componente `<x-app-logo>` en el sidebar y encabezado móvil, así como la plantilla PDF, leen dinámicamente estos atributos del usuario autenticado.

### 5.6. Exportación de PDF (`/invoices/{invoice}/pdf`)
- Accesible tanto por descarga directa vía Livewire (`downloadPdf`) como por ruta dedicada `GET /invoices/{invoice}/pdf` (`InvoicePdfController`), protegida por `InvoicePolicy::view`.
- Renderizada mediante `barryvdh/laravel-dompdf` usando la plantilla editorial [invoice.blade.php](resources/views/pdf/invoice.blade.php) en formato **A4** (`@page`), tipografía `DejaVu Sans`, CSS 2.1 centralizado y maquetación 100 % en tablas HTML:
  - Encabezado comercial con empresa, RUC, emisor y caja fiscal del comprobante.
  - Bloque de datos del cliente (omitiendo campos opcionales nulos).
  - Tabla de productos con repetición automática de encabezados (`display: table-header-group`) y protección contra cortes de fila (`page-break-inside: avoid`) en facturas multipágina.
  - Resumen económico con Subtotal, IGV (18 %), Total, Monto abonado y Saldo pendiente (o estado cancelado), más importe en letras en español cuando `ext-intl` (`NumberFormatter`) está disponible.
  - Pie de página fijo en margen inferior con numeración de página (`counter(page)`), completamente legible en impresión monocromática.

---

## 6. Seguridad y Reglas de Negocio (Core)

### 6.1. Aislamiento Multiusuario (*Data Isolation*)
1. **Consultas acotadas al propietario**: Todos los listados, métricas y selectores nacen exclusivamente de las relaciones del usuario autenticado (`Auth::user()->products()`, `Auth::user()->clients()`, `Auth::user()->invoices()`).
2. **Autorización mediante Policies**:
   - `ProductPolicy` y `ClientPolicy`: `view`, `update` y `delete` verifican estrictamente `$model->user_id === $user->id`.
   - `InvoicePolicy`: `view` exige `$invoice->user_id === $user->id`; `update` y `delete` exigen adicionalmente `$invoice->status === Invoice::STATUS_DRAFT`.
   - Toda acción Livewire destructiva o de edición ejecuta `$this->authorize(...)`, retornando `403 Forbidden` ante accesos cruzados entre usuarios.
3. **Validación de referencias foráneas**: Al crear o editar facturas, tanto `client_id` como cada `items.*.product_id` se validan con `Rule::exists(...)->where('user_id', Auth::id())`, impidiendo asociar clientes o productos de otro usuario mediante manipulación de peticiones.

### 6.2. Recálculo Estricto en Servidor (*Zero-Trust Frontend*)
- Los totales mostrados en el navegador durante la creación o edición de una factura son únicamente referenciales.
- Al ejecutar `save()`, el servidor **ignora cualquier precio o total proveniente del cliente**: consulta cada producto directamente en `products`, toma `$product->price` de la base de datos y calcula:
  - `line_total = round($quantity * $unitPrice, 2)`
  - `subtotal = round(Σ line_total, 2)`
  - `tax_total = round($subtotal * config('app.tax_rate', 0.18), 2)`
  - `total = round($subtotal + $tax_total, 2)`

### 6.3. Inmutabilidad de Registros Financieros
- Una factura en estado **`sent`** (Enviada) o **`paid`** (Pagada) no puede ser editada ni eliminada ni por su propio dueño (`InvoicePolicy::update` y `InvoicePolicy::delete` deniegan la operación devolviendo `403`).
- Solo las facturas en estado **`draft`** (Borrador) admiten modificación o borrado (con reintegro automático de stock).

### 6.4. Cabeceras de Seguridad HTTP y Privacidad
El middleware global `App\Http\Middleware\SecurityHeaders` (registrado en `bootstrap/app.php`) inyecta cabeceras defensivas compatibles con Livewire 4, Alpine.js, Flux UI y DomPDF:
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: camera=(), microphone=(), geolocation=()`
- `Cross-Origin-Opener-Policy: same-origin` (en orígenes confiables/HTTPS)
- `Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'; form-action 'self'` (en respuestas HTML)
- `Strict-Transport-Security: max-age=31536000; includeSubDomains` (únicamente en `production` bajo HTTPS)
- Metadato `<meta name="robots" content="noindex, nofollow" />` en rutas privadas y preservación de `Cache-Control: no-store` en vistas autenticadas para evitar exposición de datos al retroceder tras cerrar sesión.

---

## 7. Sistema de Diseño y UI/UX

La interfaz de Ferre-CRM sigue una arquitectura visual coherente inspirada en software SaaS empresarial:

### 7.1. Estrategia Mobile-First y Comportamiento Responsivo
Verificado en 7 resoluciones de referencia (`1920×1080`, `1366×768`, `1280×720`, `1024×768`, `768×1024`, `390×844` y `360×800`) con **cero desbordamiento horizontal de página** (`overflow-x: clip` en raíz y `min-w-0` en toda la jerarquía flex/grid):

| Rango de pantalla | Navegación | Tablas y Listados | Formularios POS |
|---|---|---|---|
| **Escritorio (`≥ 1024 px`)** | Sidebar fijo/sticky de `256 px` (`h-dvh`), cabecera fija arriba, navegación con scroll interno y perfil de usuario anclado abajo. | Tabla completa con espaciado adaptativo (`px-3 xl:px-4`) y scroll estrictamente contenido en `.overflow-x-auto` cuando se requiere. | Dos columnas (`8/4`) desde `≥ 1280 px` con resumen sticky; apilado espacioso en `1024 px`. |
| **Tablet (`768–1023 px`)** | Barra superior sticky con botón hamburguesa, accesos rápidos (`Panel`, `Inventario`, `Ventas y Fiados`, `Clientes`) y drawer lateral completo. | Tabla con desplazamiento horizontal contenido (`overscroll-x-contain`), nunca desbordando la página. | Formulario apilado al 100 % del ancho con tarjetas de resumen destacadas al pie. |
| **Móvil (`< 768 px`)** | Drawer off-canvas (`z-index: 50` sobre backdrop `z-index: 40`) con cierre automático al navegar y perfil visible al pie. | Tarjetas apiladas (`md:hidden`) con toda la información comercial y botones de ancho completo. | Campos en 1 columna y controles táctiles `≥ 44 px` (`min-h-11`). |

### 7.2. Identidad Dual y Componentes Reutilizables
- **Flujo de Autenticación (`/login`, `/register`, `/forgot-password`, `/reset-password`)**: Diseño Split-Screen oscuro (`#0D1015` fondo, `#171B23` superficie, `#F5F5F5` texto, `#75CEC5` acento) con isotipo geométrico de cubo isométrico (`<x-ferre-logo-cube>`, `public/favicon.svg`) y composición SVG arquitectónica sin dependencias externas.
- **Panel Operativo**: Paleta neutra `zinc` con acento corporativo `indigo`, soporte completo de modo claro/oscuro y biblioteca interna de componentes Blade:
  - `<x-ui.page-header>`: Encabezado semántico `<h1>`, descripción y barra de acciones responsiva.
  - `<x-ui.stat-card>`: Tarjeta KPI con icono, badge, título y cifra en `whitespace-nowrap tabular-nums`.
  - `<x-ui.status-badge>`: Badges semánticos para estado documental (`Borrador`, `Enviada`, `Pagada`) y condición de cobro (`Fiado`, `Pagado`).
  - `<x-ui.stock-badge>`: Indicador de existencias (`stock normal`, `¡Reponer!`, `Agotado`).
  - `<x-ui.empty-state>`: Estados vacíos estructurados con llamada a la acción directa.

### 7.3. Accesibilidad (WCAG 2.2 AA) y Precisión Financiera
- **Independencia del color**: Ningún estado (stock bajo, agotado, pagado, fiado, borrador) depende únicamente del color; todos combinan icono SVG, etiqueta textual explícita y borde/contraste ≥ `4.5:1`.
- **Semántica y teclado**: Landmark único `<main id="main-content">`, enlace de salto *«Saltar al contenido principal»*, jerarquía de encabezados continua sin saltos (`h1 → h2 → h3`), `aria-label` descriptivos en enlaces repetidos (`Ver comprobante FAC-...`) y anillos `:focus-visible` de alto contraste.
- **Legibilidad numérica**: Todos los importes en Soles utilizan `S/&nbsp;`, `whitespace-nowrap` (evita la ruptura de línea entre el símbolo `S/` y la cifra) y `tabular-nums` con alineación a la derecha para alinear visualmente los decimales.

---

## 8. Pruebas Automatizadas (QA)

La calidad funcional y de seguridad está respaldada por una suite automatizada de pruebas de integración (`tests/Feature/`) ejecutada con PHPUnit sobre base de datos aislada (`RefreshDatabase`), que cubre **23 escenarios aprobados (0 fallos)** divididos en pruebas de negocio (`MiniCrmTest`) y pruebas de acceso/autenticación:

### 8.1. Cobertura de Lógica de Negocio (`tests/Feature/MiniCrmTest.php`)

| # | Prueba automatizada | Escenario verificado |
|---|---|---|
| 1 | `test_database_seeder_populates_demo_user_products_clients_and_invoices` | Verifica que `DatabaseSeeder` crea el usuario demo (`demo@example.com`), 5 clientes, 10 productos ferreteros y 10 facturas con estados `paid` y `pending`. |
| 2 | `test_new_user_can_create_products_client_and_invoice_decrementing_stock_and_calculating_totals` | Crea 3 productos y 1 cliente, añade/elimina líneas dinámicamente en Livewire, emite factura de 3 líneas, valida IGV 18 % en servidor (`600.00 + 108.00 = 708.00`) y confirma el descuento exacto de stock en base de datos. |
| 3 | `test_cannot_create_invoice_when_product_stock_is_insufficient` | Bloquea la creación de factura cuando la cantidad excede el stock disponible (error en `items.0.quantity`), manteniendo intacto el stock y sin crear registros huérfanos. |
| 4 | `test_partial_payments_increase_amount_paid_and_automatically_mark_as_paid_when_complete` | Registra un primer abono de `S/ 200.00` sobre una deuda de `S/ 500.00` (saldo `S/ 300.00`, sigue `pending`) y un segundo abono de `S/ 300.00` que liquida la factura cambiando automáticamente a `payment_status = paid` y `status = paid`. |
| 5 | `test_user_a_cannot_view_edit_or_delete_user_b_products_clients_or_invoices` | Comprueba aislamiento total entre Usuario A y Usuario B: retorna `403 Forbidden` en vistas de factura, edición, descarga PDF y acciones Livewire de productos, y rechaza clientes/productos ajenos en la creación de facturas. |
| 6 | `test_paid_and_sent_invoices_cannot_be_edited_or_deleted` | Garantiza inmutabilidad: una factura `paid` bloquea la ruta de edición y la acción `delete` con `403`, conservando el registro en base de datos. |
| 7 | `test_dashboard_metrics_include_total_fiado_and_low_stock_products` | Valida exactitud SQL de `billedThisMonth`, `totalFiado`, `lowStockCount` (`< 5`) y `clientsCount` en el Dashboard. |
| 8 | `test_authenticated_owner_can_download_invoice_pdf` | Verifica la descarga del PDF tanto desde Livewire (`Factura-FAC-0001.pdf`) como desde la ruta HTTP (`200 OK`, `content-type: application/pdf`). |
| 9 | `test_user_can_update_company_name_ruc_and_logo_in_settings` | Valida valores por defecto (`Ferre-CRM` / `FC`), actualización de nombre, RUC y subida de logo en `Storage::fake('public')`, y su renderizado dinámico en el sidebar del Dashboard. |

### 8.2. Cobertura de Autenticación, Registro, Recuperación y Acceso (`tests/Feature/`)

| Suite | Escenarios cubiertos |
|---|---|
| `Auth/AuthenticationTest` | Renderizado de `/login`, inicio de sesión exitoso, rechazo de contraseña inválida y cierre de sesión (`logout`). |
| `Auth/RegistrationTest` | Renderizado de `/register` y creación de nuevas cuentas de usuario. |
| `Auth/PasswordResetTest` | Pantalla de solicitud, envío de token para correos registrados, respuesta neutral para correos no registrados, restablecimiento válido con invalidación de token y rechazo de tokens inválidos o confirmaciones distintas. |
| `DashboardTest` | Redirección de invitados al login y acceso autenticado a `/dashboard`. |

---

## 9. Guía de Despliegue (Deployment)

### 9.1. Requisitos del Servidor de Producción
- **PHP**: `8.3` o superior (recomendado `8.4.1+`) con extensiones: `pdo_mysql` (o `pdo_sqlite`), `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `dom`, `gd` y **`intl`** *(recomendada para habilitar el importe total en letras en los comprobantes PDF)*.
- **Node.js**: `20 LTS` o superior y `npm`.
- **Composer**: `2.x`.
- **Servidor Web**: Nginx o Apache apuntando el `DocumentRoot` estrictamente al directorio `/public` con certificado TLS/HTTPS activo.

### 9.2. Variables de Entorno Críticas (`.env`)

```dotenv
APP_NAME="Ferre-CRM"
APP_ENV=production
APP_KEY=base64:... # Generar con php artisan key:generate
APP_DEBUG=false
APP_URL=https://tu-dominio.pe
APP_LOCALE=es
APP_TIMEZONE=America/Lima
APP_TAX_RATE=0.18

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ferre_crm
DB_USERNAME=usuario_db
DB_PASSWORD=contrasena_segura

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=smtp.tu-proveedor.com
MAIL_PORT=587
MAIL_USERNAME=usuario_smtp
MAIL_PASSWORD=contrasena_smtp
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="no-reply@tu-dominio.pe"
MAIL_FROM_NAME="${APP_NAME}"
```

### 9.3. Secuencia de Despliegue paso a paso

```bash
# 1. Instalar dependencias PHP optimizadas para producción
composer install --no-dev --optimize-autoloader

# 2. Instalar dependencias frontend y compilar assets de producción (sin public/hot)
npm ci
npm run build

# 3. Configurar entorno y generar clave de aplicación (solo primer despliegue)
cp .env.example .env
php artisan key:generate

# 4. Ejecutar migraciones de base de datos
php artisan migrate --force
# Opcional (solo entornos de demostración): php artisan db:seed --force

# 5. Crear enlace simbólico de almacenamiento público para logotipos de empresa
php artisan storage:link

# 6. Cachear configuración, rutas, vistas y eventos para máximo rendimiento
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

### 9.4. Verificaciones Post-Despliegue
1. Confirmar que **no existe** el archivo `public/hot` en el servidor (garantiza que Laravel sirva `public/build/manifest.json` y no el servidor de desarrollo de Vite).
2. Verificar permisos de escritura del usuario del servidor web (`www-data`) sobre `storage/` y `bootstrap/cache/`.
3. Comprobar que el tráfico HTTP redirige a HTTPS para activar automáticamente la cabecera `Strict-Transport-Security` del middleware `SecurityHeaders`.
4. Validar la subida de un logotipo en `/settings/company` y la descarga de un comprobante PDF desde `/invoices/{id}/pdf`.
