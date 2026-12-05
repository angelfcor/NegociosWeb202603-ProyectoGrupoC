# Resumen y Diagnóstico del Proyecto — ENCAEX Cupos (`SimplePHPMvcOOP`)

## 1. ¿Por qué no carga `Sec_Register` (ni el resto del sitio)?

Al solicitar la ruta:
`http://localhost/Nw/NegociosWeb202603-ProyectoGrupoC-main/NegociosWeb202603-ProyectoGrupoC-main/index.php?page=Sec_Register`

el servidor Apache/PHP responde con **HTTP 500 Internal Server Error** y muestra únicamente la página de error genérica (`Oops. Error 500, Algo inesperado ocurrio en nuestro servicio.`) precedida de un *Warning* de PHP en `Renderer.php`, sin renderizar el formulario de registro ni cargar estilos.

### Causa raíz principal: `parameters.env` está en la carpeta equivocada
El proyecto tiene una **doble carpeta anidada**:

- **Carpeta externa:** `C:\xampp\htdocs\Nw\NegociosWeb202603-ProyectoGrupoC-main\`
  - Aquí está guardado actualmente `parameters.env`.
- **Carpeta real del proyecto (donde corre `index.php`):** `C:\xampp\htdocs\Nw\NegociosWeb202603-ProyectoGrupoC-main\NegociosWeb202603-ProyectoGrupoC-main\`
  - Aquí están `index.php`, `nav.config.json`, `composer.json`, `renameTo_parameters.env`, `src/`, `public/`, `docs/` y `vendor/`.

En `src/Utilities/Site.php` (línea 9), el arranque hace:
```php
$donenv = new \Utilities\DotEnv("parameters.env");
```
Como `index.php` busca `parameters.env` en su **mismo directorio**, no lo encuentra, lanza `InvalidArgumentException: parameters.env does not exist` antes de ejecutar ningún controlador, y entra al bloque `catch (Exception $ex)` de `index.php` para mostrar `\Controllers\Error`.

### Efecto secundario en el manejador de errores (`Error.php` + `Renderer.php`)
Como `Site::configure()` falló antes de cargar el `.env`:
- `DEVELOPMENT` queda vacío, por lo que `error.view.tpl` oculta el detalle técnico de la excepción.
- `USE_URLREWRITE` no existe en el contexto, lo que provoca `Warning: Undefined array key "USE_URLREWRITE"` en `src/Views/Renderer.php` (línea 90).
- `SITE_TITLE`, `BASE_DIR` y `PUBLIC_DEFAULT_CONTROLLER` quedan vacíos, rompiendo también la ruta del CSS (`/public/css/appstyle.css`).

---

## 2. Otros problemas detectados en configuración, código y base de datos

### A. `BASE_DIR` sin barra inicial `/` en `parameters.env`
En `parameters.env` (línea 23) aparece:
```env
BASE_DIR = Nw/NegociosWeb202603-ProyectoGrupoC-main/NegociosWeb202603-ProyectoGrupoC-main
```
Las plantillas (`src/Views/templates/layout.view.tpl` y `privatelayout.view.tpl`) construyen las rutas así:
```html
<link rel="stylesheet" href="{{BASE_DIR}}/public/css/appstyle.css" />
```
Sin una `/` al principio, el navegador interpreta `Nw/.../public/css/appstyle.css` como **ruta relativa** y termina pidiendo:
`http://localhost/Nw/NegociosWeb202603-ProyectoGrupoC-main/NegociosWeb202603-ProyectoGrupoC-main/Nw/NegociosWeb202603-ProyectoGrupoC-main/NegociosWeb202603-ProyectoGrupoC-main/public/css/appstyle.css` (404).

**Solución:** anteponer `/` al valor:
```env
BASE_DIR = /Nw/NegociosWeb202603-ProyectoGrupoC-main/NegociosWeb202603-ProyectoGrupoC-main
```

### B. Error tipográfico en `renameTo_parameters.env`
En `NegociosWeb202603-ProyectoGrupoC-main/renameTo_parameters.env` (línea 23) quedó duplicado el prefijo:
```env
BASE_DIR = BASE_DIR = Nw/NegociosWeb202603-ProyectoGrupoC-main/NegociosWeb202603-ProyectoGrupoC-main
```

### C. Credenciales externas sin configurar en `parameters.env`
- `PAYPAL_CLIENT_ID` y `PAYPAL_CLIENT_SECRET` están vacíos: el catálogo, carretilla, registro, login y CRUDs administrativos funcionan, pero al intentar ir a pagar en `Checkout_Checkout` lanzará el mensaje controlado indicando que faltan las credenciales de PayPal en `parameters.env`.
- `FONT_AWESOME_KIT` está vacío: en el HTML se genera `https://kit.fontawesome.com/.js`, por lo que los íconos `<i class="fas ...">` del menú y botones no se mostrarán.

### D. Diferencia de mayúsculas/minúsculas en namespace `PayPalOrder`
En `src/Utilities/PayPal/PayPalOrder.php` (línea 3) el namespace declarado es `Utilities\Paypal` (con `p` minúscula), e igualmente se importa como `use Utilities\Paypal\PayPalOrder;` en `src/Controllers/Checkout/Checkout.php` y `src/Utilities/PayPal/PayPalRestApi.php`, mientras la carpeta física es `src/Utilities/PayPal/`. En Windows (XAMPP) funciona porque el sistema de archivos no distingue mayúsculas/minúsculas, pero en Linux fallaría el autoload PSR-4 de Composer.

### E. Caracteres dañados (*mojibake*) en nombres de salidas en la base de datos
En `docs/scripts/encaex_completo.sql` (y ya insertados en la tabla `products` de MySQL), los caracteres `·` y `→` quedaron con doble codificación UTF-8:
- `One Box Â· Miami â†’ San Pedro Sula`
- `Carga consolidada Â· Miami â†’ Tegucigalpa`
- `Distribucion nacional Â· San Pedro Sula â†’ Tegucigalpa`

En cambio, `docs/scripts/04_seed.sql` sí conserva los caracteres limpios (`·` y `→`).

### F. Detalle menor en validación de correo
`Utilities\Validators::IsValidEmail` usa una expresión regular que no admite el carácter `+` (por ejemplo `usuario+test@correo.com`) ni dominios con TLD mayor a 6 letras. Para correos estándar funciona correctamente.

---

## 3. Arquitectura y Resumen General del Proyecto

El proyecto implementa **ENCAEX Cupos**, una aplicación web en **PHP 8** (entorno verificado: PHP 8.5.13, Apache 2.4.71, MySQL/XAMPP) basada en el patrón **MVC OOP** (`SimplePHPMvcOOP`) con autoload PSR-4 (`"" => "src/"`) vía Composer.

### 3.1 Estructura de carpetas principal (dentro de `NegociosWeb202603-ProyectoGrupoC-main/`)
- **`index.php`**: Front Controller. Inicia la sesión (`Security::startSession()`), carga configuración (`Site::configure()`), resuelve el controlador por parámetro `?page=` (`Sec_Register` → `Controllers\Sec\Register`) y captura excepciones de autenticación (`PrivateNoLoggedException`), autorización (`PrivateNoAuthException`) o errores generales (`Error`).
- **`nav.config.json`**: Define los menús `public` (Salidas Disponibles, Mi Carretilla, Iniciar Sesión, Crear Cuenta) y `private` (añade Mis Órdenes, Rutas, Servicios y Salidas según permisos RBAC `MNU`).
- **`src/Controllers/`**:
  - **Base:** `PublicController`, `PrivateController` (verifica sesión + permiso RBAC `CTR`), `Index` (muestra hasta 6 salidas destacadas y resumen de carretilla), `Error`, `NoAuth`.
  - **Seguridad (`Sec/`):**
    - `Login.php`: Autentica usuario, regenera sesión, transfiere carretilla anónima a carretilla de usuario (`Cart::transferAnonToUser`) y redirige.
    - `Register.php`: Valida CSRF, nombre (máx. 80), correo y contraseña fuerte; crea usuario y asigna automáticamente el rol `cliente` dentro de una transacción.
    - `Logout.php`: Destruye sesión y redirige a `index.php`.
  - **Tienda / Checkout (`Checkout/`):**
    - `Catalogo.php`: Lista salidas activas con filtros por texto, ruta y servicio; muestra libras disponibles descontando reservas vigentes; permite agregar libras a la carretilla.
    - `Cart.php`: Carretilla anónima (`carretillaanom` por cookie/sesión `encaex_anon_cart`) o autenticada (`carretilla` por `usercod`), con actualización, eliminación y vaciado.
    - `Checkout.php`: Requiere login, valida stock y crea orden en PayPal REST v2 (`PayPalRestApi::createOrder`).
    - `Accept.php`: Captura la orden PayPal (`captureOrder`), registra `ordenes` y `ordenes_detalle`, descuenta `productStock` en transacción y vacía la carretilla.
    - `Error.php`: Muestra mensaje si el pago en PayPal fue cancelado o falló.
    - `Ordenes.php`: Historial y detalle de órdenes pagadas del usuario autenticado.
  - **Mantenimientos privados (`Rutas/`, `Servicios/`, `Productos/`):**
    - `RutasList` / `RutasForm`: CRUD paginado con búsqueda, filtro por estado y ordenamiento sobre `rutas`.
    - `ServiciosList` / `ServiciosForm`: CRUD paginado sobre `servicios`.
    - `ProductosList` / `ProductosForm`: CRUD paginado de **Salidas** sobre `products` (relacionando `rutacod`, `srvcod`, `productCapacidad`, `productStock`, `productSalida` y `productPrice`).
- **`src/Dao/`**:
  - `Dao.php` y `Table.php`: Conexión PDO (`utf8mb4`, `ERRMODE_EXCEPTION`, `ATTR_EMULATE_PREPARES => true`) y helpers `obtenerRegistros`, `obtenerUnRegistro`, `executeNonQuery`.
  - Modelos: `Security\Security`, `Security\Estados`, `Security\UsuarioTipo`, `Security\Bitacora`, `Cart\Cart`, `Checkout\Ordenes`, `Productos\Productos`, `Rutas\Rutas`, `Servicios\Servicios`.
- **`src/Utilities/`**: `DotEnv`, `Context`, `Site`, `Security` (sesiones, CSRF, RBAC), `Nav`, `Html` (escape XSS), `Validators`, `Paging`, `Cart\CartFns` (TTL de reservas: 6 horas autenticados / 10 minutos anónimos), `PayPal\PayPalOrder`, `PayPal\PayPalRestApi`, `PixelPay\PixelPayOrder`.
- **`src/Views/`**: `Renderer.php` (motor de plantillas `.view.tpl` con `{{if}}`, `{{ifnot}}`, `{{foreach}}`, `{{with}}`, `{{include}}` y soporte opcional de URL rewrite) y plantillas en `src/Views/templates/`.
- **`public/`**: Hojas de estilo CSS/LESS e imágenes en `public/imgs/hero/` (`1.jpg`, `2.jpg`, `3.jpg`).
- **`docs/scripts/`**: Scripts SQL modulares (`00_database.sql` a `05_ordenes_paypal.sql`) y script consolidado (`encaex_completo.sql`).

---

## 4. Estado Verificado de la Base de Datos (`encaex`)

Se inspeccionó directamente la instancia local de MySQL (`127.0.0.1:3306`, usuario `root`, base de datos `encaex`):

| Tabla | Filas actuales | Rol en el sistema |
| --- | ---: | --- |
| `usuario` | 2 | Usuarios registrados (`admin@encaex.test`, `cliente@encaex.test`) |
| `roles` | 2 | Roles RBAC (`administrador`, `cliente`) |
| `roles_usuarios` | 2 | Asignación usuario ↔ rol (ambos usuarios seed asignados) |
| `funciones` | 25 | Permisos `CTR` y `MNU` para Rutas, Servicios, Salidas y Checkout |
| `funciones_roles` | 29 | Asignación de permisos a `administrador` y `cliente` |
| `rutas` | 3 | Miami→SPS, Miami→Tegucigalpa, SPS→Tegucigalpa |
| `servicios` | 3 | One Box, Carga consolidada, Distribución nacional |
| `products` | 12 | Salidas programadas (4 fechas de dic. 2026 × 3 servicios/rutas) |
| `carretilla` | 0 | Carretilla de usuarios autenticados |
| `carretillaanom` | 0 | Carretilla de visitantes anónimos |
| `ordenes` | 0 | Órdenes confirmadas con PayPal |
| `ordenes_detalle` | 0 | Detalle de salidas/libras por orden |
| `bitacora` | 0 | Registro de auditoría |

### Validaciones realizadas sobre la BD
- Todas las tablas, llaves foráneas e índices del esquema completo (`encaex_completo.sql`) están creados correctamente.
- Se verificaron los hashes de contraseña de ambos usuarios de prueba con `PWD_HASH=ChangeThisSecretAsap`:
  - `admin@encaex.test` / `Admin#2026x` → **válido (`true`)**
  - `cliente@encaex.test` / `Cliente#2026x` → **válido (`true`)**
- El rol `cliente` existe y está activo (`ACT`), por lo que el registro de nuevos usuarios en `Sec_Register` funcionará correctamente en cuanto se corrija la ubicación de `parameters.env`.
- Al simular la ejecución de `index.php?page=Sec_Register` cargando el `parameters.env` existente, el controlador y la vista `security/sigin.view.tpl` renderizan el formulario completo sin errores.

---

## 5. Pasos recomendados para dejarlo funcionando

1. **Mover o copiar `parameters.env`** desde:
   `C:\xampp\htdocs\Nw\NegociosWeb202603-ProyectoGrupoC-main\parameters.env`
   hacia dentro de la carpeta donde está `index.php`:
   `C:\xampp\htdocs\Nw\NegociosWeb202603-ProyectoGrupoC-main\NegociosWeb202603-ProyectoGrupoC-main\parameters.env`
2. **Corregir `BASE_DIR`** en ese `parameters.env` agregando `/` al inicio:
   ```env
   BASE_DIR = /Nw/NegociosWeb202603-ProyectoGrupoC-main/NegociosWeb202603-ProyectoGrupoC-main
   ```
   *(Opcional: eliminar la carpeta anidada extra si prefieres una URL más corta como `http://localhost/Nw/NegociosWeb202603-ProyectoGrupoC-main/index.php` y ajustar `BASE_DIR` acorde).*
3. *(Opcional para pruebas de pago)* Configurar `PAYPAL_CLIENT_ID` y `PAYPAL_CLIENT_SECRET` (modo `DEV` / Sandbox) en `parameters.env`.
4. *(Opcional estético)* Corregir en MySQL los textos con *mojibake* de `products.productName` (o reimportar `docs/scripts/04_seed.sql` en UTF-8).
