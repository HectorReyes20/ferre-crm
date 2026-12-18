# Ferre-CRM

Sistema de gestión comercial para ferreterías adaptado al mercado peruano, desarrollado con **Laravel 13**, **Livewire 4** (Single-File Components), **Flux UI 2**, **Tailwind CSS 4**, **SQLite** (desarrollo local), **PostgreSQL / Neon** (producción) y **DomPDF**. Centraliza el control de inventario, la facturación interna en Soles Peruanos (`S/`) con IGV del 18 %, el seguimiento de cuentas por cobrar (**fiados** y abonos parciales) y la exportación de comprobantes en PDF.

![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13.38-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![Livewire 4](https://img.shields.io/badge/Livewire-4.4-FB70A9?style=flat-square&logo=livewire&logoColor=white)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4.3-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Neon_Free-4169E1?style=flat-square&logo=postgresql&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-Local_Dev-003B57?style=flat-square&logo=sqlite&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Render_Free-2496ED?style=flat-square&logo=docker&logoColor=white)

> Documentación complementaria disponible en [DOCUMENTACION_TECNICA.md](DOCUMENTACION_TECNICA.md).

---

## Capturas de pantalla

### Dashboard (Panel de Control)
![Dashboard de Ferre-CRM](docs/screenshots/dashboard.png)
*Resumen operativo en tiempo real con métricas SQL en Soles (`S/`), total fiado por cobrar, alertas de reposición prioritaria (`< 5` unidades) y últimas ventas registradas.*

### Inventario de productos
![Inventario de Ferretería](docs/screenshots/inventario.png)
*Catálogo de materiales ferreteros con buscador por nombre o SKU, filtro de bajo stock, unidades de despacho e indicadores visuales de estado de existencias.*

### Clientes
![Directorio de Clientes](docs/screenshots/clientes.png)
*Directorio multiusuario de constructoras, contratistas y maestros de obra con identificación fiscal peruana (`RUC / DNI`), correo, dirección fiscal y conteo de comprobantes.*

### Ventas y cuentas por cobrar
![Ventas y Cuentas por Cobrar](docs/screenshots/ventas.png)
*Historial de comprobantes con filtros por estado documental, condición de cobro (`Pagado` / `Fiado`) y cliente, detallando total, monto abonado y saldo pendiente.*

### Detalle de factura y abonos
![Detalle de Factura y Abonos](docs/screenshots/detalle-factura.png)
*Vista individual del comprobante con tarjetas de estado de cobro, desglose de ítems, cálculo de IGV (18 %) y acciones directas para registrar abonos parciales o descargar PDF.*

### Comprobante PDF
![Comprobante PDF generado con DomPDF](docs/screenshots/factura-pdf.png)
*Factura comercial en formato A4 generada con DomPDF (`DejaVu Sans`), diseñada para impresión en color o blanco y negro con desglose tributario y saldo pendiente.*

---

## Descripción del proyecto

**Ferre-CRM** digitaliza la operación diaria de una ferretería o distribuidora de materiales de construcción en Perú, reemplazando registros manuales por una interfaz web reactiva y 100 % responsive (escritorio, tablet y móvil):

- **Control de inventario en tiempo real:** gestión de materiales con código SKU, unidades ferreteras (*bolsa, varilla, unidad, kilo, millar, galón, metro, caja, rollo*) y alertas automáticas cuando el stock cae por debajo de 5 unidades.
- **Ventas en Soles Peruanos (`S/`) e IGV (18 %):** formato numérico peruano (`S/ 1,500.00`) y cálculo íntegro de subtotales, IGV y totales en servidor.
- **Gestión de fiados y abonos parciales:** registro de ventas al contado o al crédito (con adelanto inicial opcional) y seguimiento de amortizaciones hasta cancelar el comprobante.
- **Interfaz responsive y accesible:** sidebar fijo en escritorio (`≥ 1024 px`), barra adaptable en tablet (`768–1023 px`), drawer móvil off-canvas (`< 768 px`) y vista en tarjetas para listados en pantallas pequeñas.

---

## Funcionalidades principales

### Dashboard (`/dashboard`)
- **Facturado este mes:** suma SQL directa de facturas en estado `sent` y `paid` emitidas en el mes en curso.
- **Total Fiado (Por Cobrar):** suma SQL de saldos pendientes (`total - amount_paid`) de comprobantes con `payment_status = 'pending'`.
- **Productos con Bajo Stock:** conteo y panel de *Reposición prioritaria de almacén* para materiales con `stock < 5`.
- **Cartera de Clientes** y **Últimas 5 ventas registradas** con acceso directo al detalle.

### Productos e inventario (`/products`)
- CRUD completo en modales reactivos de Livewire con búsqueda por nombre o código SKU y paginación.
- Filtro rápido de alertas de reposición (`?lowStockOnly=true`).
- Indicadores visuales con icono y texto para stock normal, bajo stock (`¡Reponer!`) y agotado (`0`).

### Clientes (`/clients`)
- CRUD completo con búsqueda por nombre/razón social o correo, paginación y conteo de comprobantes emitidos.
- Identificación fiscal peruana (**RUC / DNI**) y dirección fiscal o de obra.

### Ventas y facturación interna (`/invoices`, `/invoices/create`, `/invoices/{invoice}/edit`)
- Selector de clientes del usuario y buscador instantáneo de catálogo (Alpine.js) para filtrar productos por nombre o SKU.
- Líneas dinámicas (añadir/quitar productos sin recargar), validación de stock disponible y descuento atómico (`decrement('stock', $quantity)`).
- Edición y borrado restringidos exclusivamente al estado `draft` (borrador), con reintegro automático de stock.
- Ciclo documental controlado: `draft → sent` (*Enviar*) y `sent → paid` (*Marcar pagada*).

### Cuentas por cobrar y fiados (`/invoices/{invoice}`)
- Registro de ventas al contado (`paid`) o al crédito (`pending`) con adelanto inicial opcional.
- Acción **Registrar Abono** para pagos parciales o totales; cuando `amount_paid >= total`, el comprobante pasa automáticamente a `payment_status = 'paid'` y `status = 'paid'`.

### Exportación PDF (`/invoices/{invoice}/pdf`)
- Comprobante comercial en formato **A4** generado con **DomPDF** ([invoice.blade.php](resources/views/pdf/invoice.blade.php)), maquetado con CSS 2.1 y tablas puras, tipografía `DejaVu Sans` y alta legibilidad en impresión monocromática.
- Incluye datos fiscales de la empresa, cliente, tabla de productos con repetición de encabezados en documentos multipágina, desglose de Subtotal, IGV (18 %), Total, Monto abonado, Saldo pendiente e importe en letras en español (cuando la extensión PHP `intl` está habilitada).

### Autenticación, seguridad y recuperación de contraseña con Brevo
- Autenticación con **Laravel Fortify**: inicio de sesión (`/login`), registro (`/register`), confirmación de contraseña y recuperación de contraseña (`/forgot-password`, `/reset-password/{token}`).
- El flujo de *"¿Olvidaste tu contraseña?"* envía enlaces de restablecimiento mediante **Brevo (SMTP)** configurado por variables `MAIL_*`, con vistas completamente en español y respuesta neutra para prevenir enumeración de cuentas.
- *(2FA y verificación de correo electrónico están desactivados en [config/fortify.php](config/fortify.php).)*

### Configuración de empresa (`/settings/company`)
- Personalización del **nombre comercial**, **RUC** y **logotipo** de la ferretería (con vista previa en vivo y respaldo automático con iniciales).
- La identidad configurada se refleja dinámicamente en el sidebar, encabezado móvil y encabezados de los comprobantes PDF.

---

## Stack tecnológico

Versiones verificadas directamente en [composer.json](composer.json), `composer.lock`, [package.json](package.json) y `package-lock.json`:

| Categoría | Tecnología | Versión |
|---|---|---|
| **Backend** | PHP · Laravel Framework | PHP `8.4` (`^8.3` en Composer; `8.4.0` local) · `laravel/framework v13.38.0` |
| **Frontend** | Livewire (SFC) · Alpine.js · Vite · Tailwind CSS | `livewire/livewire v4.4.8` · `livewire/blaze v1.0.19` · `vite 8.4.4` · `tailwindcss 4.3.5` |
| **Componentes UI** | Flux UI | `livewire/flux v2.21.0` |
| **Base de datos** | SQLite (local) · PostgreSQL (producción) | Compatibilidad dual: SQLite local (`WAL`, `busy_timeout=5000`, `NORMAL`) y PostgreSQL administrado en Neon Free (`pdo_pgsql`, `sslmode=require`) |
| **Autenticación** | Laravel Fortify | `laravel/fortify v1.41.0` (Login, Registro, Recuperación y Confirmación de contraseña) |
| **Generación PDF** | Laravel DomPDF | `barryvdh/laravel-dompdf v3.1.2` (`dompdf/dompdf v3.1.6`) |
| **Correo electrónico** | Brevo (SMTP) | Integración SMTP nativa de Laravel (`smtp-relay.brevo.com:587`) |
| **Infraestructura** | Docker · Render Free · Neon Free | Imagen `php:8.4-cli` (`pdo_pgsql` + `pdo_sqlite`) + Node.js 22 LTS ([Dockerfile](Dockerfile), [entrypoint.sh](docker/entrypoint.sh)) |
| **Testing y calidad** | Pest · PHPUnit · Laravel Pint · Larastan (PHPStan) | `pestphp/pest v5.3.3` · `phpunit/phpunit 13.4.3` · `laravel/pint v1.32.1` (`pint.json`) · `larastan/larastan v3.13.1` (`phpstan.neon` nivel 7) |

---

## Arquitectura del sistema

Ferre-CRM opera como un monolito full-stack reactivo sobre Laravel 13 con compatibilidad dual de base de datos (**SQLite** en desarrollo local y **PostgreSQL / Neon** en producción). Las vistas de cada módulo son componentes Single-File de Livewire 4 (`resources/views/pages/`) estilizados con Flux UI y Tailwind CSS. Las operaciones de escritura se validan y recalculan en servidor dentro de transacciones SQL (`DB::transaction` + `lockForUpdate`); la generación de comprobantes se delega a `InvoicePdfController` (DomPDF) y el envío de enlaces de recuperación a Brevo vía SMTP.

```mermaid
flowchart LR
    Browser["Navegador Web (Desktop / Móvil)"]
    Laravel["Laravel 13 + Fortify + SecurityHeaders"]
    Livewire["Livewire 4 SFC + Flux UI 2 + Alpine.js"]
    PDF["InvoicePdfController + DomPDF"]
    DB[("SQLite (local) / Neon PostgreSQL (prod)")]
    Brevo["Brevo SMTP (Recuperación de contraseña)"]

    Browser <-->|"HTTP / HTTPS + Livewire"| Laravel
    Laravel <--> Livewire
    Laravel --> PDF
    Livewire <-->|"Eloquent + DB::transaction + lockForUpdate"| DB
    PDF -->|"Lectura de factura e ítems"| DB
    Laravel -->|"SMTP TLS :587"| Brevo
```

---

## Instalación y puesta en marcha (entorno local)

### Requisitos previos
- PHP `8.3` o `8.4` con extensiones `pdo_sqlite`, `mbstring`, `zip`, `gd`, `bcmath` (y `intl` opcional para importe en letras en PDF).
- Composer 2.
- Node.js `20.19+` o `22 LTS` y npm (recomendado Node.js 22 LTS).

### Pasos (Windows PowerShell)

1. **Clonar el repositorio:**
   ```powershell
   git clone https://github.com/HectorReyes20/ferre-crm.git
   cd ferre-crm
   ```

2. **Instalar dependencias:**
   ```powershell
   composer install
   npm install
   ```

3. **Configurar el entorno:**
   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

4. **Crear SQLite si no existe:**
   ```powershell
   if (-not (Test-Path database\database.sqlite)) {
       New-Item -ItemType File -Path database\database.sqlite | Out-Null
   }
   ```

5. **Ejecutar migraciones:**
   ```powershell
   php artisan migrate
   ```

6. **(Opcional, solo desarrollo local) Cargar datos de demostración:**
   ```powershell
   php artisan db:seed
   ```
   > **Advertencia:** Si necesitas reiniciar una base de datos vacía **exclusivamente en desarrollo**, puedes ejecutar `php artisan migrate:fresh --seed`. Ese comando **elimina todas las tablas y datos existentes** antes de recrearlos. **Nunca** ejecutes `migrate:fresh` ni seeders de demostración en producción.

7. **Crear el enlace simbólico de almacenamiento:**
   ```powershell
   php artisan storage:link
   ```

8. **Compilar assets de frontend:**
   ```powershell
   npm run build
   ```

9. **Iniciar el servidor de desarrollo:**
   ```powershell
   php artisan serve
   ```

La aplicación quedará disponible en `http://127.0.0.1:8000`. Para desarrollo con recarga en vivo de estilos, ejecuta `npm run dev` en una segunda terminal.

> **Diferencia entre entorno local y producción:** En local se utilizan `.env`, `APP_ENV=local`, `APP_DEBUG=true`, `DB_CONNECTION=sqlite` (`database/database.sqlite`) y opcionalmente datos de prueba (`DatabaseSeeder`). En producción (Render Free + Neon PostgreSQL) las variables se inyectan desde el panel de Render (`APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=pgsql` con `DB_URL` o parámetros de Neon + `DB_SSLMODE=require`), los assets se compilan durante el `docker build`, el contenedor ejecuta únicamente `php artisan migrate --force` al arrancar y **no se ejecutan seeders de demostración**.

---

## Credenciales de demostración

Para poblar los datos de prueba en un entorno local (en una base vacía), ejecuta los seeders:

```powershell
php artisan db:seed
```

*(Si deseas reiniciar por completo una base de datos **exclusivamente local o de demostración**, puedes usar `php artisan migrate:fresh --seed`, teniendo en cuenta que elimina todos los datos previos.)*

[DatabaseSeeder.php](database/seeders/DatabaseSeeder.php) genera una cuenta de demostración con datos completamente ficticios:
- **Identidad comercial ficticia:** **Ferretería Demo** (`DEMO-RUC-001`, usuario `Usuario Demo`).
- **10 productos de ferretería** (cemento, fierro corrugado, tubos PVC, ladrillos, pintura, carretilla, etc., incluyendo 2 productos con stock crítico `< 5`).
- **5 clientes ficticios** (`Cliente Demo 01` a `Cliente Demo 05`, correos `@example.com`, identificadores `DEMO-ID-001` a `DEMO-ID-005` y direcciones genéricas).
- **10 facturas de demostración** distribuidas entre estados `paid`, `sent` y `draft`, cubriendo ventas al contado, fiados sin abonos y fiados con abonos parciales.

Credenciales de acceso local:
- **Correo:** `demo@example.com`
- **Contraseña:** `password`

> **Advertencia de seguridad y producción:** Estas credenciales son exclusivamente para desarrollo y demostración local; nunca deben utilizarse en producción. Adicionalmente, cuando `APP_ENV=production`, [AppServiceProvider.php](app/Providers/AppServiceProvider.php) aplica reglas estrictas de contraseña (`Password::min(12)->mixedCase()->letters()->numbers()->symbols()->uncompromised()`), por lo que contraseñas débiles como `password` no cumplen la política de producción. En producción, registra un usuario nuevo con una contraseña robusta o actualiza la contraseña antes de operar.

---

## Variables de entorno

Las variables clave se agrupan en cuatro bloques. **Las credenciales reales deben configurarse únicamente en tu `.env` local o en el panel de Environment de Render, y nunca publicarse en GitHub.**

### 1. Configuración general de Laravel
```dotenv
APP_NAME="Ferre-CRM"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
APP_TIMEZONE=America/Lima
APP_TAX_RATE=0.18
LOG_CHANNEL=stack
LOG_LEVEL=debug
```

### 2. Base de datos (SQLite local / PostgreSQL Neon en producción) y almacenamiento público

**Desarrollo local (SQLite — predeterminado):**
```dotenv
DB_CONNECTION=sqlite
# En local usa por defecto database/database.sqlite
# Opcionales para SQLite (valores predeterminados en config/database.php):
# DB_JOURNAL_MODE=WAL
# DB_BUSY_TIMEOUT=5000
# DB_SYNCHRONOUS=NORMAL
```

**Producción en Neon PostgreSQL — Opción A (`DB_URL`, recomendada):**
```dotenv
DB_CONNECTION=pgsql
DB_URL=postgresql://usuario:contrasena@ep-ejemplo.region.aws.neon.tech/neondb?sslmode=require
```

**Producción en Neon PostgreSQL — Opción B (parámetros separados):**
```dotenv
DB_CONNECTION=pgsql
DB_HOST=ep-ejemplo.region.aws.neon.tech
DB_PORT=5432
DB_DATABASE=neondb
DB_USERNAME=usuario
DB_PASSWORD=contrasena
DB_SSLMODE=require
```

**Almacenamiento público (opcional):**
```dotenv
# Por defecto usa storage/app/public (funciona en local y en Render Free sin Persistent Disk).
# Si montas un Persistent Disk en un plan de pago, puedes definir:
# FILESYSTEM_PUBLIC_ROOT=/var/data/public
```

### 3. Sesiones, caché y colas
```dotenv
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=false
CACHE_STORE=database
QUEUE_CONNECTION=database
```

### 4. Correo electrónico mediante Brevo SMTP
```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=tu-login-smtp-de-brevo
MAIL_PASSWORD=tu-smtp-key-de-brevo
MAIL_FROM_ADDRESS=remitente-verificado@tu-dominio.com
MAIL_FROM_NAME="Ferre-CRM"
```

| Variable | Descripción |
|---|---|
| `MAIL_SCHEME` / `MAIL_HOST` / `MAIL_PORT` | Esquema SMTP (`smtp` para STARTTLS en puerto `587`, o `smtps` en puerto `465`) definido en [config/mail.php](config/mail.php) hacia `smtp-relay.brevo.com`. |
| `MAIL_USERNAME` | **Login SMTP** proporcionado por Brevo en *SMTP & API → SMTP* (ej. `usuario@smtp-brevo.com`). |
| `MAIL_PASSWORD` | **SMTP Key** generada en Brevo (*SMTP & API → SMTP*). **No** es la contraseña de inicio de sesión de tu cuenta de Brevo ni una API Key HTTP genérica. |
| `MAIL_FROM_ADDRESS` | Dirección de **remitente verificado** (o dominio autenticado con SPF/DKIM) en tu cuenta de Brevo. |

---

## Retos técnicos resueltos

### 1. Control transaccional del inventario y bloqueo pesimista (`lockForUpdate()`)
- **Problema:** Dos ventas concurrentes sobre un producto con pocas existencias pueden provocar sobreventa o stock negativo; además, editar o eliminar un borrador debe mantener la consistencia del almacén.
- **Solución:** Las operaciones de creación, edición y borrado de facturas se envuelven en `DB::transaction()`. El servidor agrupa las cantidades por `product_id`, bloquea las filas con `lockForUpdate()`, valida `stock >= cantidad_solicitada` y ejecuta `$product->decrement('stock', $quantity)`. Al editar o eliminar un borrador, el stock previo se reintegra atómicamente antes de aplicar los cambios.

### 2. Cálculo de precios y totales en servidor
- **Problema:** Confiar en precios, subtotales o impuestos enviados desde el navegador expone el sistema a manipulación de importes.
- **Solución:** Los totales mostrados en pantalla son solo de vista previa. Al persistir, el servidor consulta `$product->price` directamente en base de datos y recalcula `line_total`, `subtotal`, `tax_total` (IGV configurable mediante `config('app.tax_rate', 0.18)`) y `total`.

### 3. Gestión de fiados y abonos parciales
- **Problema:** En ferreterías peruanas es frecuente vender a crédito con adelantos y múltiples pagos parciales posteriores.
- **Solución:** Cada factura almacena `payment_status` (`pending` / `paid`) y `amount_paid`. El registro de abonos valida el monto contra `$invoice->pendingBalance()` dentro de una transacción con bloqueo y promueve automáticamente el comprobante a `paid` al cubrirse el 100 %.

### 4. Aislamiento de datos multiusuario (`user_id` y Policies)
- **Problema:** Impedir que un usuario visualice, modifique, facture o descargue recursos pertenecientes a otra cuenta.
- **Solución:** Todas las consultas nacen de `Auth::user()->products()`, `clients()` e `invoices()`; las referencias foráneas se validan con `Rule::exists(...)->where('user_id', Auth::id())`; y las políticas (`ProductPolicy`, `ClientPolicy`, `InvoicePolicy`) autorizan cada acción y bloquean la edición/eliminación de comprobantes `sent` o `paid`.

---

## Seguridad y calidad

Medidas implementadas y verificadas en el código base:

- **Autenticación con Laravel Fortify:** hashing seguro de contraseñas, limitación de intentos en login (`RateLimiter`) y tokens de recuperación de un solo uso con respuesta neutra.
- **Autorización y validación:** Policies por entidad (`ProductPolicy`, `ClientPolicy`, `InvoicePolicy`) y reglas de validación del lado servidor en cada componente Livewire.
- **Integridad transaccional:** operaciones financieras y de inventario protegidas con `DB::transaction()` y `lockForUpdate()`.
- **Cabeceras HTTP defensivas:** middleware [SecurityHeaders.php](app/Http/Middleware/SecurityHeaders.php) (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `Content-Security-Policy` base y `Strict-Transport-Security` únicamente en producción HTTPS).
- **HTTPS detrás de proxy inverso:** `URL::forceScheme('https')` en producción ([AppServiceProvider.php](app/Providers/AppServiceProvider.php)) y `$middleware->trustProxies(at: '*')` ([bootstrap/app.php](bootstrap/app.php)).
- **Protección de credenciales:** `.env` y bases SQLite locales excluidos en `.gitignore` y `.dockerignore`; ningún secreto se almacena en el `Dockerfile`.
- **Calidad de código:** configuración de formato con Laravel Pint (`pint.json`) y análisis estático con Larastan (`phpstan.neon`, nivel 7).

---

## Testing

La suite de pruebas se ejecuta mediante **Pest** (`pestphp/pest v5.3.3`) sobre **PHPUnit** (`phpunit/phpunit 13.4.3`, clases `Tests\TestCase` en `tests/Feature/` y `tests/Unit/`) usando base de datos SQLite en memoria (`RefreshDatabase`) y mailer `array` definidos en [phpunit.xml](phpunit.xml).

### Comandos
```powershell
# Ejecutar la suite completa de pruebas
php artisan test

# Ejecutar solo las pruebas de negocio de Ferre-CRM
php artisan test tests/Feature/MiniCrmTest.php

# Ejecutar solo las pruebas de recuperación de contraseña
php artisan test tests/Feature/Auth/PasswordResetTest.php
```

### Último resultado verificado
Correspondiente a la última ejecución documentada de `php artisan test` (no representa una garantía permanente ante cambios futuros):
- **40 pruebas ejecutadas:** **39 aprobadas** (`155 assertions`), **0 fallidas**.
- **1 prueba omitida** (`test_users_with_two_factor_enabled_are_redirected_to_two_factor_challenge`, porque 2FA está desactivado en Fortify) y **1 prueba marcada como risky** perteneciente al starter kit base.

---

## Despliegue en producción con Docker, Render Free y Neon PostgreSQL

El proyecto está **preparado para despliegue** en **Render Free** (runtime **Docker**) conectado a **Neon Free (PostgreSQL administrado)** mediante tres archivos dedicados:

- [Dockerfile](Dockerfile): construye una imagen basada en `php:8.4-cli`, instala bibliotecas del sistema (`libpq-dev`, `libsqlite3-dev`, etc.), extensiones PHP (`pdo`, `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `mbstring`, `zip`, `gd`, `intl`, `bcmath`), Composer 2 y **Node.js 22 LTS**, ejecuta `composer install --no-dev --optimize-autoloader`, compila los assets con `npm ci && npm run build` y elimina `node_modules` y restos de desarrollo (`public/hot`).
- [docker/entrypoint.sh](docker/entrypoint.sh): detecta `DB_CONNECTION` automáticamente:
  - Si es `pgsql`: verifica conectividad con PostgreSQL mediante reintentos limitados (10 intentos con 3 s de espera, configurable con `DB_CONNECT_MAX_RETRIES` y `DB_CONNECT_RETRY_DELAY`) para absorber el *cold start* de Neon Free sin bucles infinitos ni ocultar errores.
  - Si es `sqlite`: valida el directorio y archivo SQLite sin sobrescribir datos existentes.
  - Prepara el almacenamiento público (`storage/app/public` por defecto, o `FILESYSTEM_PUBLIC_ROOT` si existe disco persistente), asegura `public/storage`, ejecuta únicamente `php artisan migrate --force` e inicia Laravel en el puerto dinámico de Render (`php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"`).
- [.dockerignore](.dockerignore): evita incluir `.env`, `vendor`, `node_modules`, `database/database.sqlite`, `docs/` y logs locales en el contexto de construcción.

### Pasos generales en Render Free + Neon Free
1. Crear un proyecto gratuito en **Neon** y obtener la cadena de conexión PostgreSQL con TLS (`sslmode=require`; se recomienda el endpoint directo para una sola instancia Laravel).
2. Crear un nuevo **Web Service** en **Render** (plan **Free**) conectado a `HectorReyes20/ferre-crm` (rama `main`) con runtime **Docker**.
3. Configurar **Health Check Path** en `/up` (endpoint configurado en [bootstrap/app.php](bootstrap/app.php)).
4. Cargar las variables de entorno de producción en el panel de Render (`APP_NAME`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL`, `APP_LOCALE=es`, `APP_FALLBACK_LOCALE=es`, `APP_TIMEZONE=America/Lima`, `LOG_CHANNEL=stderr`, `DB_CONNECTION=pgsql`, `DB_URL` —o `DB_HOST`/`DB_PORT`/`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD`/`DB_SSLMODE=require`—, `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database` y las variables `MAIL_*` de Brevo).
5. Desplegar el servicio y verificar en los logs de Render la conexión a PostgreSQL, la ejecución de las 8 migraciones (`php artisan migrate --force`) y la respuesta HTTP 200 en `/up`.

> **Procedimiento de migraciones en producción:** el contenedor ejecuta automáticamente `php artisan migrate --force` en cada despliegue, aplicando únicamente migraciones pendientes de forma no destructiva. **Nunca** ejecutes `migrate:fresh` ni seeders de demostración sobre la base de datos de producción (`AppServiceProvider` bloquea además los comandos destructivos cuando `APP_ENV=production`).

---

## Persistencia de datos en producción

- **Base de datos persistente (Neon PostgreSQL):** todos los datos comerciales (usuarios, clientes, productos, facturas, ítems, sesiones, caché y colas) se almacenan de forma persistente fuera del contenedor en Neon PostgreSQL con cifrado TLS (`sslmode=require`), sobreviviendo a reinicios, suspensiones y redeploys de Render Free.
- **Almacenamiento efímero de archivos públicos en Render Free:** el sistema de archivos de los contenedores en Render Free es **efímero** (no incluye Persistent Disk). Por ello, los logotipos subidos desde `/settings/company` se guardan en `storage/app/public` (enlazado vía `public/storage`) y **se perderán** cuando Render suspenda o redespliegue el contenedor; la aplicación mostrará automáticamente el respaldo con las iniciales de la empresa.
- **Opción con Persistent Disk o almacenamiento de objetos:** si posteriormente se migra a un plan con Persistent Disk montado en `/var/data`, basta definir `FILESYSTEM_PUBLIC_ROOT=/var/data/public` (para persistir archivos públicos) o integrar un disco externo compatible con S3 (Cloudflare R2 / AWS S3 / Cloudinary).
- **Configuración de concurrencia de SQLite ([`config/database.php`](config/database.php)):** para uso local o despliegues con SQLite, utiliza por defecto `journal_mode=WAL`, `busy_timeout=5000` (5000 ms) y `synchronous=NORMAL`. WAL permite que las lecturas convivan con una escritura, mientras que `busy_timeout` establece el tiempo de espera ante bloqueos. Estos parámetros son configurables mediante `DB_JOURNAL_MODE`, `DB_BUSY_TIMEOUT` y `DB_SYNCHRONOUS`.
- **Estado actual:** el repositorio está preparado y validado localmente en Docker tanto con PostgreSQL 16 como con SQLite, pero no se encuentra desplegado públicamente de forma automática.

---

## Limitaciones conocidas

1. **Almacenamiento efímero de logotipos en Render Free:** sin Persistent Disk ni almacenamiento de objetos externo (S3/R2), los logotipos cargados en `/settings/company` desaparecen al reiniciarse o suspenderse el contenedor en el plan gratuito de Render.
2. **Cold start y límites de niveles gratuitos (Render Free + Neon Free):** Render Free suspende el servicio tras inactividad y Neon Free auto-suspende el compute tras ~5 minutos sin consultas; la primera petición después de un periodo inactivo puede tardar varios segundos en responder mientras ambos servicios despiertan.
3. **Extensión PHP `intl` para importe en letras en PDF:** la conversión del total a texto en español (`NumberFormatter`) se muestra automáticamente cuando `ext-intl` está instalada (incluida en el `Dockerfile` de producción) y se omite sin error cuando no está disponible en entornos locales.
4. **Numeración total de páginas en DomPDF:** el pie del PDF muestra `Página N` usando CSS `counter(page)` sin habilitar scripts embebidos (`isPhpEnabled`), por lo que no muestra el total (`de M`) por seguridad.
5. **Autenticación de dos factores (2FA) y verificación de email:** desactivadas intencionalmente en [config/fortify.php](config/fortify.php).

---

## Autor y contacto

- **GitHub:** [https://github.com/HectorReyes20](https://github.com/HectorReyes20)
- **Portafolio:** [https://www.reyesfatama.me](https://www.reyesfatama.me)
