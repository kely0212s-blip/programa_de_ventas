# Sistema POS (TodoImpresión)

PHP 8 · MVC · MySQL/MariaDB (PDO) · Bulma + SweetAlert2

## Instalación (3 pasos)

1. Copia la carpeta del proyecto en `htdocs/pos` (XAMPP) y enciende **Apache** y **MySQL**.
2. En phpMyAdmin → **Importar** (sin elegir ninguna base) → selecciona `database/pos.sql` → *Continuar*.
   El archivo crea la base `pos`, las tablas y los datos iniciales. No hay que importar nada más.
3. Abre `http://localhost/pos/` e ingresa con `admin@sistema.com`.

> Si cambias la ruta, el usuario o la clave de MySQL, edita `config/App.php` (APP_URL) y `config/server.php`.

## Roles
| Rol | Alcance |
|---|---|
| Administrador | Todo: usuarios, productos del almacén, eliminar/reactivar clientes y usuarios, eliminar ventas |
| Vendedor / Cajero | Mismos módulos: ven usuarios (sin editar), registran/editan clientes, ven productos y registran ventas |

## Estructura
```
app/Controller   Reciben la petición, validan permisos y llaman al modelo
app/Model        Reglas de negocio y acceso a datos (PDO, consultas preparadas)
app/view         HTML (vistas) — siempre con htmlspecialchars al imprimir datos
app/Helpers      Respuesta (JSON único para el navegador), RespuestaException, traits (sesión, validaciones)
                 y los de reportes: RangoFechas, Formato, Agrupador y PdfGenerador
app/view/pdf     Plantillas HTML de los reportes PDF (sin menú ni Bulma: solo tablas y CSS simple)
libs             Librerías de terceros incluidas (PHPMailer y Dompdf); no se sirven por HTTP
config           Constantes de la app y del servidor
database/pos.sql Base de datos completa (un solo archivo)
```

## Reglas del código (para mantenerlo ordenado)
- **Modelos:** no usan `echo`, `die`, `$_POST` ni `$_SESSION`. Si algo no es válido lanzan `RespuestaException`; el `FrontController` la atrapa y responde.
- **Controladores:** reciben la petición, comprueban permisos (`AuthSession::soloAdmin()`) y llaman al modelo.
- **SQL:** solo consultas preparadas (`prepare` + parámetros). Nunca se concatena texto del usuario.
- **Carpetas = namespaces** (PSR-4): `app/Model` ↔ `App\Pos\Model`, etc. Funciona igual en Windows y Linux.
- **Errores:** el detalle técnico va al log (`error_log`), el usuario solo ve un mensaje genérico. `APP_DEBUG` en `config/App.php`.

## Reportes en PDF (ventas e inventario)
Desde **Reportes → Reporte general de ventas / inventario** se elige el período y se baja el PDF.

| Opción | Qué hace |
|---|---|
| Atajos: Todo, Hoy, Esta semana, Este mes, Mes anterior | Rellenan el rango solos (semana = lunes a domingo) |
| Rango personalizado (desde / hasta) | Cualquier rango, por ejemplo 4 días |
| **Descargar PDF** | Descarga exactamente el período que se ve en pantalla |

- **Ventas:** total de ventas, ingresos cobrados (subtotal + IVA), IVA cobrado, subtotal, resumen por fecha, todas las ventas agrupadas por fecha y las devoluciones del período.
- **Inventario:** stock actual por categoría y los movimientos (entradas/salidas) del período agrupados por fecha. El stock es el actual (no tiene fecha); el período filtra los movimientos.
- URL de ejemplo: `?url=reporte&periodo=personalizado&desde=2026-11-01&hasta=2026-11-04&formato=pdf` (`&type=inventario` para el de inventario).

Flujo (MVC): `reporteController` lee el período con `RangoFechas` (valida las fechas) → `VentaModel::reporteVentas()` / `ProductoModel::reporteInventario()` filtran con consultas preparadas
(`MainModel::filtroRango`) → `renderPdfView()` arma el HTML con `app/view/pdf/*` → `PdfGenerador` lo convierte con Dompdf y lo descarga.
El último día del rango se incluye completo (`fecha >= desde` y `fecha < hasta + 1 día`).

**No hay SQL nuevo:** las tablas y los índices por fecha (`idx_servicio_fecha`, `idx_mov_fecha`, `idx_devolucion_fecha`) ya estaban en `pos.sql`.
Requisitos de PHP (XAMPP los trae activos): `mbstring`, `dom` y `gd` (el logo del encabezado). Para cambiar el logo del PDF reemplaza `assets/img/logo.png`.
