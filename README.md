# Green Mantenimientos — sistema de solicitudes de servicio

Sistema web para la gestión de pedidos y solicitudes de servicios de **Green Mantenimientos & Servicios Ambientales S.A.S.** (Copacabana, área metropolitana de Medellín). Es el producto del trabajo de grado de Ingeniería de Software de la Corporación Universitaria Remington.

El núcleo de esta entrega atiende las problemáticas P1, P2, P3 y P6 del diagnóstico: **registro estructurado de la solicitud**, **asignación del técnico**, **historial de estados** y **constancia del servicio en PDF**, con acceso por rol (administrador, técnico y cliente).

## Requisitos

| Componente | Versión | Nota |
|---|---|---|
| PHP | 8.1 o superior (desarrollado y probado con 8.3.6) | extensiones `pdo_mysql`, `mbstring`; `pdo_sqlite` y `curl` solo para las pruebas |
| MySQL | 8.0.16 o superior | necesario para que se apliquen las restricciones `CHECK` |
| Servidor web | Apache 2.4 con `mod_rewrite` o Nginx | el directorio público es `public/` |

> **Estado de la verificación del gestor.** Las pruebas automáticas de este repositorio se ejecutan sobre SQLite 3: los ejecutores tests/ejecutar.php, tests/rendimiento.php y tests/medicion_solicitudes.php fijan DB_DRIVER=sqlite. La instalación (database/instalar.php, 19 tablas y 8 índices) y el recorrido manual del flujo principal se validaron el 10 de diciembre de 2026 en MySQL Community Server 8.0.46. Repetir las pruebas automáticas y las de rendimiento en MySQL 8 exige adaptar esos ejecutores y queda pendiente antes de la puesta en producción.

## Instalación

```bash
cp .env.example .env            # ajuste las credenciales de la base de datos
php database/instalar.php       # crea las tablas y carga los catálogos
php database/crear_admin.php admin@empresa.co "Nombres" "Apellidos" 1234567 3001234567
```

Apache: apunte el `DocumentRoot` a `public/` (el `.htaccess` ya redirige al punto de entrada).
Nginx: `location / { try_files $uri /index.php?$query_string; }` con la raíz en `public/`.

Para probarlo localmente con datos de demostración **sintéticos**:

```bash
DB_DRIVER=sqlite php database/instalar.php
DB_DRIVER=sqlite php database/semilla.php
DB_DRIVER=sqlite php -S 127.0.0.1:8080 -t public public/index.php
```

En Windows basta con hacer doble clic en `iniciar.bat`: crea la configuración y la base de demostración la primera vez, abre el navegador y deja el servidor corriendo (requiere PHP en el PATH).

Cuentas de demostración (clave `Demo2026*`): `admin@demo.green.test`, `tecnico1@demo.green.test`, `tecnico2@demo.green.test`, `elena.vargas@demo.test` (cliente).

## Variables de configuración

| Variable | Por defecto | Uso |
|---|---|---|
| `DB_DRIVER` | `mysql` | `mysql` en producción, `sqlite` para pruebas |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | `127.0.0.1`, `3306`, `green_mantenimientos`, `root`, vacío | conexión MySQL |
| `DB_SQLITE` | `storage/green.sqlite` | archivo de la base SQLite |
| `APP_DEBUG` | `0` | `1` muestra los errores en pantalla (nunca en producción) |

## Marca y datos de la empresa

El logo es el oficial de la empresa (versión blanca con fondo transparente, 900 px de ancho). Está en `public/assets/img/`: `logo-blanco.png` (barra lateral y acceso, sobre fondo oscuro), `logo-verde.png` (para fondos claros), `emblema-blanco.png` y los íconos de la pestaña y del celular. Para la constancia en PDF va incrustado en `app/Domain/logo_pdf.php` (sobre la franja negra del encabezado). Si cambia el logo, reemplace `logo-blanco.png` y regenere ese archivo.

La paleta es verde y negro, con tonos suaves (carbón verdoso y gris verdoso claro; nunca negro ni blanco puros). Hay **modo claro** y **modo oscuro**: el botón «Claro / Oscuro» está en la barra lateral y en la pantalla de acceso, y la elección se recuerda en el navegador (`public/assets/tema.js`). Los colores de cada modo están como variables al inicio de `public/assets/app.css` (`:root` y `:root[data-tema=oscuro]`). La razón social, el NIT, la dirección y los teléfonos que salen en pantalla y en la constancia se cambian en `config/config.php` (`empresa`, `nit`, `direccion`, `ciudad`, `celular`, `pbx`).

## Servicios que ofrece la empresa

El catálogo (`database/datos_base.sql`) tiene solo los cuatro servicios de la empresa: **mantenimiento de pozo séptico**, **mantenimiento de trampa de grasa**, **mantenimiento de tanques de agua potable** e **instalaciones de pozos y trampas**.

Los pozos sépticos y las trampas de grasa se miden en **m³**; las trampas y sistemas pequeños se registran en **litros**, desde 100 L (0,1 m³). Al crear una sede se elige la unidad de la capacidad (m³ o L) y el sistema la muestra tal como se registró; internamente se guarda en m³ junto con la unidad elegida. En el reporte del técnico, la cantidad atendida usa m³, L o unidades, y la disposición final (con tiquete de báscula) también admite kg.

## Estructura (patrón MVC)

```
public/            único directorio expuesto: index.php (front controller) y assets/
app/Core/          infraestructura: Router, Controller, Database, Session, Csrf, Validator, Auth, Auditoria, Pdf
app/Domain/        reglas de negocio puras: EstadoSolicitud (máquina de estados), Politica, ConstanciaPdf
app/Models/        acceso a datos (consultas preparadas): Cliente, Solicitud, Reporte, Ubicacion, Empleado, Usuario, Catalogo
app/Controllers/   uno por módulo; delgados: validan, llaman al modelo y eligen la vista
app/Views/         plantillas PHP con escape de salida
database/          schema.sql (fuente única), instaladores y semilla
tests/             pruebas automáticas y herramientas de medición
docs/              catálogo de requisitos (requisitos.json)
```

## Pruebas

```bash
php tests/ejecutar.php               # 57 casos: unitarias, sistema, integración y seguridad
php tests/rendimiento.php            # 5.000 solicitudes: tiempos de respuesta y 10 usuarios simultáneos
php tests/medicion_solicitudes.php   # rechazo de solicitudes incompletas (indicador de la línea base)
```

Cada caso declara los requisitos que verifica; los resultados quedan en `tests/resultados/*.json`.

## Seguridad en breve

Contraseñas con bcrypt · consultas preparadas · escape de toda salida · token CSRF en cada formulario · sesión con cookie `HttpOnly` y `SameSite=Lax`, regeneración del identificador al entrar y expiración por inactividad (60 min) · bloqueo de 15 min tras 5 intentos fallidos · cabeceras de seguridad (CSP, `X-Frame-Options`, `nosniff`) · control de acceso por rol y por propiedad del registro · bitácora de auditoría.

## Control de versiones

Cada commit cita en su mensaje el identificador del requisito que implementa (`RF-023`, `RNF-13`…), definido en `docs/requisitos.json`.

## Alcance y trabajo futuro

Fuera de esta entrega: recordatorios automáticos, calificación del servicio, promociones, mantenimiento de catálogos desde la interfaz, informes gerenciales, envío real de correos (hoy el buzón de salida se simula en `storage/mail/`), firma en pantalla, evidencias fotográficas y agenda de técnicos. Ver `docs/requisitos.json` (`rf_futuro`).
