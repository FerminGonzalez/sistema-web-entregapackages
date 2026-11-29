# Sistema Web Entrega de Paquetes — Documentación de Estado Actual

> Documento de referencia del estado del proyecto **antes** de aplicar los
> "extras" (ver `docs/EXTRAS.md`). Proyecto académico del semestre CS5_IISem_2026.

---

## 1. Descripción general

Sistema web para la gestión de **camioneros** de una empresa de entrega de
paquetes. Consta de dos módulos:

1. **Módulo de Login** — autenticación segura con medidas anti-fuerza-bruta.
2. **Módulo de Mantenimiento** — CRUD de camioneros con validación y auditoría.

Todo el sitio incorpora un **sistema de internacionalización (i18n)** Español /
Inglés y **17 medidas de seguridad web** documentadas.

## 2. Stack tecnológico

| Capa | Tecnología |
|------|------------|
| Backend | PHP 8.3 (sin framework) |
| Base de datos | MySQL 8.4+ (PDO) |
| Frontend | HTML5, CSS3 (CSS custom properties), PHP embebido |
| Seguridad | Mitigaciones OWASP Top 10 |
| i18n | Sistema propio es/en (cookie + sesión + URL) |

## 3. Estructura de archivos (`site/`)

| Archivo | Responsabilidad |
|---------|-----------------|
| `index.php` | Landing page con feature-cards |
| `login.php` | Formulario de login (con token CSRF) |
| `login_post.php` | Procesa el login (bcrypt, lockout, sesión) |
| `logout.php` | Cierra sesión (destruye + invalida cookie) |
| `mantenimiento.php` | Dashboard: listado de camioneros |
| `insertar.php` | Alta de camionero |
| `modificar.php` | Edición de camionero |
| `eliminar.php` | Baja de camionero (con confirmación) |
| `config.php` | Conexión PDO (credenciales desde `.env`) |
| `headers.php` | Cabeceras de seguridad HTTP (CSP, HSTS…) |
| `seguridad.php` | Funciones de seguridad compartidas |
| `session_config.php` | Configuración segura de sesión |
| `idioma.php` | Sistema i18n (traducciones es/en + helpers) |
| `assets/css/style.css` | Estilos del sitio |
| `.htaccess` | Hardening Apache |
| `.env` / `.env.example` | Variables de entorno |

## 4. Base de datos (`EntregaPaquetes`)

Esquema completo en `db_schema_completo.sql`. Cuatro tablas:

| Tabla | Propósito |
|-------|-----------|
| `usuarios` | Cuentas de acceso (bcrypt, rol, lockout) |
| `camionero` | Datos de camioneros (PK = cédula) |
| `seguridad_log` | Bitácora de auditoría de seguridad |
| `provincia` | Catálogo de provincias (Panamá, 10 registros) |

## 5. Medidas de seguridad implementadas

| Nº | Medida | Dónde |
|----|--------|-------|
| 1 | SQLi — prepared statements reales (`EMULATE_PREPARES=false`) | `config.php` + todos los CRUD |
| 2 | XSS — codificación de salida (`h()` = htmlspecialchars) | `seguridad.php` |
| 3 | CSRF — tokens con `hash_equals` | `seguridad.php` + formularios |
| 4 | Contraseñas bcrypt | `password_hash`/`password_verify` |
| 5 | Hash falso para usuarios inexistentes (anti-enumeración) | `login_post.php` |
| 6 | Rate limiting + lockout por cuenta (3 intentos → 60 s) | `login_post.php` |
| 7 | Session fixation — `session_regenerate_id(true)` tras login | `login_post.php` |
| 8 | RBAC (roles `admin`/`operador`) | `seguridad.php` |
| 9 | Expiración de sesión por inactividad (25 min) | `sesion_expirada()` |
| 10 | CSP, HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy | `headers.php` |
| 11 | Validación de entrada (regex por campo) | `validar_*()` |
| 12 | Saneamiento de entrada | `limpieza()` |
| 13 | Auditoría en `seguridad_log` | `log_seguridad()` |
| 14 | Errores controlados (detalle solo en log) | `try/catch` + `error_log` |
| 15 | HTTPS recomendado | documentado |
| 16 | Cookies seguras (Secure, HttpOnly, SameSite=Strict) | `session_config.php` |
| 17 | Credenciales por variables de entorno | `config.php` + `.env` |

## 6. Sistema i18n (Español / Inglés)

- Archivo `idioma.php` con arrays de traducción `$traducciones['es']` y `['en']`.
- Funciones: `obtener_idioma()`, `t()`, `__()`, `__f()`, `language_switcher()`, `html_lang()`.
- Persistencia: `?lang=` (URL) → cookie `idioma` → sesión → `es` por defecto.
- Botón de cambio de idioma fijo arriba a la derecha en todas las páginas
  (clase CSS `.lang-switch`).

## 7. Correcciones aplicadas durante la revisión (historial)

1. **Ortografía**: "camióner/camióneres" → "camionero/camioneros" (tilde
   incorrecta), "Tabela" → "Tabla", "Agregregar" → "Agregar", "Corregim" →
   "Corregimiento".
2. **`modificar.php`**: `action` del formulario perdía `cedula` y `lang`
   (edición rota); etiqueta `</div>` → `</label>`; footer duplicado eliminado.
3. **`eliminar.php`**: formulario duplicado (uno sin `cedula`), `</p>` suelto,
   `delete_confirm` con `%s` sin formatear → reescrito limpio con `__f()`.
4. **`mantenimiento.php`**: `maint_header` anidaba `<small>` + nombre de app
   duplicado.
5. **`index.php`**: título con `app_name` duplicado; feature-cards con texto
   erróneo → claves `feature_*` nuevas.
6. **`insertar.php`**: refactorizado completo a `$t[...]`; redirect conserva
   `lang`; usa `err_duplicate`.
7. **CSP**: `style-src` permitía solo `'self'` bloqueando los estilos inline →
   añadido `'unsafe-inline'` (y `img-src data:` para el favicon).
8. Eliminado `mantenimiento.php.bak` (backup residual).

## 8. Cómo ejecutar

```bash
# 1. Base de datos
mysql -u root -p < db_schema_completo.sql
mysql -u root -p < db_migraciones_extra.sql   # solo para los extras

# 2. Variables de entorno (site/.env)
# DB_HOST / DB_PORT / DB_NAME / DB_USER / DB_PASS

# 3. Servidor de desarrollo
php -S 127.0.0.1:8080 -t site
```

## 9. Cuentas de prueba

| Usuario | Contraseña | Rol |
|---------|-----------|-----|
| `admin` | `Adm1n$EntregaWeb2026` | admin |
| `operador` | `Oper4$SistemaWeb2026` | operador |
