# Manual de Programación — Sistema Web Entrega de Paquetes

> Manual paso a paso del proyecto académico **CS5_IISem_2026**.
> Documento consolidado que cubre el trabajo base **y** todos los extras y
> correcciones realizados. Reemplaza al `Manual_de_Programación.docx` original.

---

## Tabla de contenido

1. [Descripción general](#1-descripción-general)
2. [Stack tecnológico](#2-stack-tecnológico)
3. [Estructura del proyecto](#3-estructura-del-proyecto)
4. [Base de datos](#4-base-de-datos)
5. [Configuración local (paso a paso)](#5-configuración-local-paso-a-paso)
6. [Módulos del sistema](#6-módulos-del-sistema)
7. [Medidas de seguridad implementadas](#7-medidas-de-seguridad-implementadas)
8. [Internacionalización (i18n)](#8-internacionalización-i18n)
9. [Despliegue en producción](#9-despliegue-en-producción)
10. [Pruebas automatizadas](#10-pruebas-automatizadas)
11. [Historial de correcciones](#11-historial-de-correcciones)

---

## 1. Descripción general

Sistema web para la **gestión de camioneros** de una empresa de entrega de
paquetes. Está dividido en módulos:

| Módulo | Descripción |
|--------|-------------|
| **Login** | Autenticación segura con 2FA (TOTP), lockout y rate-limiting |
| **Mantenimiento** | CRUD de camioneros con búsqueda, paginación y exportación CSV |
| **Gestión de usuarios** | CRUD de cuentas (solo admin) |
| **Auditoría** | Vista de la bitácora `seguridad_log` (solo admin) |
| **Seguridad** | 17+ medidas OWASP + 2FA + rate-limit por IP + rotación de sesión |
| **i18n** | Sistema dual Español / Inglés |

## 2. Stack tecnológico

| Capa | Tecnología |
|------|------------|
| Backend | PHP 8.3 (sin framework, sin composer) |
| Base de datos | MySQL 8+ (PDO, prepared statements) |
| Frontend | HTML5 + CSS3 (custom properties) |
| Seguridad | Mitigaciones OWASP Top 10 + TOTP (RFC 6238) |
| i18n | Sistema propio es/en (cookie + sesión + URL) |
| Testing | Runner propio sin dependencias (`tests/run_tests.php`) |

## 3. Estructura del proyecto

```
SISTEMA_WEB_ENTREGAPACKAGES/
├── site/                       # Código fuente (se sube a producción)
│   ├── index.php               # Landing
│   ├── login.php / login_post.php / logout.php
│   ├── mantenimiento.php       # Dashboard (búsqueda + paginación)
│   ├── insertar.php / modificar.php / eliminar.php
│   ├── exportar_csv.php        # Exportación CSV
│   ├── usuarios.php / usuario_guardar.php / usuario_eliminar.php
│   ├── cambiar_password.php
│   ├── configurar_2fa.php      # Activar/desactivar 2FA
│   ├── auditoria.php           # Vista de auditoría (admin)
│   ├── config.php              # Conexión PDO (lee .env)
│   ├── headers.php             # Cabeceras de seguridad HTTP
│   ├── seguridad.php           # Funciones de seguridad
│   ├── session_config.php      # Configuración de sesión segura
│   ├── idioma.php              # i18n (traducciones + helpers)
│   ├── totp.php                # TOTP RFC 6238 (sin dependencias)
│   ├── flash.php               # Mensajes flash
│   ├── assets/css/style.css
│   ├── .htaccess               # Protección de archivos sensibles
│   └── .env.example            # Plantilla de configuración
├── db_schema_completo.sql      # Esquema base (4 tablas)
├── db_migraciones_extra.sql    # Extras (intentos_ip + totp_secret)
├── docs/                       # Documentación (ESTADO_ACTUAL, EXTRAS, este manual…)
├── deploy/                     # Scripts de despliegue
└── tests/run_tests.php         # Pruebas unitarias ligeras
```

## 4. Base de datos

Base de datos: **`EntregaPaquetes`** (charset `utf8mb4`).

### 4.1 Tablas

**`usuarios`** — cuentas de acceso
| Columna | Tipo | Notas |
|---------|------|-------|
| id | INT UNSIGNED PK AI | |
| username | VARCHAR(60) UNIQUE | |
| password_hash | VARCHAR(255) | bcrypt |
| rol | ENUM('admin','operador') | RBAC |
| totp_secret | VARCHAR(64) NULL | 2FA (extra #7) |
| email | VARCHAR(120) NULL | |
| failed_attempts | TINYINT UNSIGNED | lockout |
| locked_until | DATETIME NULL | lockout |

**`camionero`** — datos de camioneros (PK = `cedula`)
`cedula`, `pnombre`, `snombre`, `papellido`, `sapellido`, `telef`, `provincia`,
`distrito`, `corregim`, `calleave`, `numcasa` (INT), `salario` (DECIMAL(8,2)).

**`seguridad_log`** — bitácora de auditoría
`id`, `evento`, `usuario`, `ip`, `user_agent`, `detalle`, `creado_at`.

**`provincia`** — catálogo (10 provincias de Panamá)
`codprov` (PK), `nombre`.

**`intentos_ip`** — rate-limiting por IP (extra #5)
`ip` (PK), `intentos`, `bloqueado_hasta`, `creado_at`, `updated_at`.

### 4.2 Migraciones

```bash
mysql -u root -p < db_schema_completo.sql      # base (4 tablas)
mysql -u root -p < db_migraciones_extra.sql    # extras (intentos_ip + totp_secret)
```

## 5. Configuración local (paso a paso)

1. **Requisitos**: PHP 8.3+, MySQL 8+, extensión PDO MySQL.
2. **Crear la BD**: ejecutar `db_schema_completo.sql` y `db_migraciones_extra.sql`.
3. **Configurar `.env`**: copiar `site/.env.example` → `site/.env` y completar:
   ```env
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=EntregaPaquetes
   DB_USER=root
   DB_PASS=tu_contraseña
   ```
   > `config.php` aborta si faltan `DB_USER`/`DB_PASS` (sin fallbacks hardcodeados).
4. **Arrancar el servidor**:
   ```bash
   php -S 127.0.0.1:8080 -t site
   ```
5. **Acceder**: `http://127.0.0.1:8080` con `admin` / `Adm1n$EntregaWeb2026`.

## 6. Módulos del sistema

### 6.1 Login (con 2FA)
- `login.php` muestra el formulario (usuario/contraseña). Si hay una 2FA
  pendiente, muestra solo el campo de código TOTP.
- `login_post.php`:
  1. Valida CSRF.
  2. Comprueba bloqueo por IP (`intentos_ip`).
  3. Verifica credenciales (bcrypt + hash falso anti-enumeración).
  4. Si el usuario tiene `totp_secret` → estado `pendiente_2fa` (expira 5 min).
  5. Verifica el código TOTP (con lockout de cuenta ante fallos).
  6. `session_regenerate_id(true)` y redirige a `mantenimiento.php`.
- `logout.php` destruye la sesión e invalida la cookie.

### 6.2 Mantenimiento (CRUD de camioneros)
- `mantenimiento.php`: listado con **búsqueda** (por cédula/nombre, `LIKE`) y
  **paginación** (25/página), más botón **Exportar CSV**.
- `insertar.php` / `modificar.php` / `eliminar.php`: validación estricta por
  campo, CSRF, prepared statements, auditoría y **mensajes flash** de éxito.
- `exportar_csv.php`: genera CSV con `fputcsv`, BOM UTF-8 y neutralización de
  fórmulas (evita inyección CSV).

### 6.3 Gestión de usuarios (solo admin)
- `usuarios.php` lista las cuentas; `usuario_guardar.php` crea/edita;
  `usuario_eliminar.php` elimina.
- Protecciones: no eliminar/degradar el **último admin** ni a uno mismo;
  contraseñas con `password_hash` + validación de fortaleza (8+, mayúscula,
  minúscula, número, símbolo).

### 6.4 Cambio de contraseña
- `cambiar_password.php`: verifica la contraseña actual, valida la nueva,
  regenera el ID de sesión y muestra flash de confirmación.

### 6.5 Autenticación de dos factores (2FA TOTP)
- `totp.php`: implementación de **TOTP (RFC 6238)** pura (base32, HMAC-SHA1,
  ventana ±1 paso de 30 s).
- `configurar_2fa.php`: activa (verificando un código) y desactiva (exigiendo
  la contraseña actual). El secreto se guarda en sesión durante el alta y
  **nunca cruza el cliente** como dato de confianza.

### 6.6 Auditoría (solo admin)
- `auditoria.php`: bitácora `seguridad_log` con filtro por evento, búsqueda por
  usuario/IP y paginación. Evidencia las medidas de seguridad.

## 7. Medidas de seguridad implementadas

| # | Medida | Dónde |
|---|--------|-------|
| 1 | SQLi — prepared statements (`EMULATE_PREPARES=false`) | `config.php` + todo el CRUD |
| 2 | XSS — codificación de salida `h()` | `seguridad.php` |
| 3 | CSRF — tokens con `hash_equals` | `seguridad.php` + formularios |
| 4 | Contraseñas bcrypt | `password_hash`/`password_verify` |
| 5 | Hash falso anti-enumeración | `login_post.php` |
| 6 | Lockout por cuenta (3 intentos → 60 s) | `login_post.php` |
| 7 | **Rate-limiting por IP** (10 intentos → 10 min) | `intentos_ip` |
| 8 | Session fixation — `session_regenerate_id(true)` | login + `rotar_sesion_periodica()` |
| 9 | **Rotación periódica de sesión** (15 min) | `seguridad.php` |
| 10 | RBAC (admin/operador) | `seguridad.php` |
| 11 | Expiración por **inactividad** (25 min) | `sesion_expirada()` |
| 12 | CSP, HSTS, X-Frame-Options, nosniff, Referrer-Policy | `headers.php` |
| 13 | Validación de entrada (regex por campo) | `validar_*()` |
| 14 | Saneamiento de entrada | `limpieza()` |
| 15 | Auditoría en `seguridad_log` | `log_seguridad()` |
| 16 | Errores controlados (detalle solo en log) | `try/catch` + `error_log` |
| 17 | Cookies seguras (HttpOnly, SameSite=Strict, Secure según conexión) | `session_config.php` |
| 18 | Credenciales por variables de entorno (sin hardcode) | `config.php` + `.env` |
| 19 | **2FA TOTP** | `totp.php` + login |
| 20 | Protección de archivos sensibles por URL | `.htaccess` |
| 21 | Anti inyección de fórmulas CSV | `exportar_csv.php` |

## 8. Internacionalización (i18n)

- `idioma.php` define `$traducciones['es'/'en']` y funciones `obtener_idioma()`,
  `t()`, `__()`, `__f()`, `language_switcher()`, `html_lang()`.
- Prioridad de idioma: `?lang=` (URL) → cookie → sesión → español.
- **Botón de idioma** fijo arriba a la derecha en todas las páginas.

## 9. Despliegue en producción

Ver `docs/DESPLEGUE_INFINITYFREE.md` para el detalle. Resumen:

1. Crear cuenta y hosting en [InfinityFree](https://infinityfree.com).
2. Crear la **base de datos** (panel → MySQL) y copiar los 4 datos
   (⚠️ `DB_HOST` es **remoto**, no `localhost`; `DB_NAME` lleva prefijo).
3. **Importar** `db_schema_completo.sql` y `db_migraciones_extra.sql` en phpMyAdmin.
4. **Subir** el contenido de `site/` (o el ZIP de `deploy/`) a `htdocs/`.
5. Crear el **`.env`** con los datos del paso 2.
6. Abrir `https://tu-subdominio/` (HTTPS gratis de InfinityFree).

> El `.htaccess` está simplificado para hosting compartido: solo bloquea el
> acceso directo a archivos sensibles (los headers de seguridad los envía
> `headers.php` vía PHP).

## 10. Pruebas automatizadas

```bash
php tests/run_tests.php
```

Cubre `h()`, `limpieza()`, `validar_cedula/telef/numerico/salario` y
`password_hash`/`password_verify`. Resultado esperado: **27/27 pruebas**.

## 11. Historial de correcciones

1. **Ortografía**: "camióner" → "camionero", "Tabela" → "Tabla", "Agregregar" →
   "Agregar", "Corregim" → "Corregimiento".
2. **`modificar.php`**: `action` perdía `cedula`/`lang` (edición rota); etiquetas
   y footer duplicado corregidos.
3. **`eliminar.php`**: formulario duplicado + `delete_confirm` sin formatear.
4. **Endurecimiento de sesión** conectado: `session_config.php` ahora se incluye
   en todas las páginas (cookie `HttpOnly` verificada).
5. **Credenciales hardcodeadas** eliminadas de `config.php`.
6. **CSP** corregido (`style-src 'unsafe-inline'` + `img-src data:`).
7. **XSS reflejado** en `language_switcher()` y `lang` sin escapar.
8. **Timeout por inactividad** real (antes era tiempo absoluto).
9. **2FA**: secreto en sesión (no desde el cliente), reautenticación al
   desactivar, lockout y expiración del estado pendiente.
10. **Rate-limiting IP** sin reset en login exitoso (anti password-spraying).
11. **`.htaccess`** compatible con Apache 2.4 (sin bloquear `login_post.php`).
12. **Inyección de fórmulas CSV** neutralizada.

---

**Fin del manual.** Para más detalle: `docs/ESTADO_ACTUAL.md` (base) y
`docs/EXTRAS.md` (extras + revisión de seguridad).
