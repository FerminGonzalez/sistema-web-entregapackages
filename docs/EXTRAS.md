# Sistema Web Entrega de Paquetes — Extras Implementados

> Documentación de las **mejoras adicionales** ("extras") implementadas sobre el
> trabajo base (ver `docs/ESTADO_ACTUAL.md`). Cada extra refuerza el proyecto
> académico de seguridad y añade funcionalidad real.

---

## Resumen de extras

| # | Extra | Estado | Archivos principales |
|---|-------|--------|----------------------|
| 1 | Vista de auditoría (`seguridad_log`) | ✅ | `site/auditoria.php` |
| 2 | Búsqueda + paginación de camioneros | ✅ | `site/mantenimiento.php` |
| 3 | Gestión de usuarios (CRUD) | ✅ | `site/usuarios.php`, `usuario_guardar.php`, `usuario_eliminar.php` |
| 4 | Cambio de contraseña propia | ✅ | `site/cambiar_password.php` |
| 5 | Rate limiting por IP | ✅ | `site/login_post.php`, `seguridad.php` |
| 6 | Rotación periódica de sesión | ✅ | `site/seguridad.php` |
| 7 | 2FA con TOTP (RFC 6238) | ✅ | `site/totp.php`, `configurar_2fa.php`, `login*.php` |
| 8 | Exportación a CSV | ✅ | `site/exportar_csv.php` |
| 9 | Mensajes flash (feedback) | ✅ | `site/flash.php` |
| 10 | CSP corregido (estilos inline) | ✅ (parcial) | `site/headers.php` |
| 11 | Tests automatizados | ✅ | `tests/run_tests.php` |

---

## 1. Vista de auditoría (`auditoria.php`)

Interfaz web (solo **admin**) para consultar la bitácora `seguridad_log`.

- **Filtros**: por tipo de evento (`SELECT DISTINCT evento`) y búsqueda por
  usuario o IP (`LIKE`).
- **Paginación**: 25 registros por página con `LIMIT/OFFSET` vinculados como entero.
- **Seguridad**: RBAC admin, prepared statements, `h()` en todos los datos, detalle
  truncado a 80 caracteres.
- **Acceso**: botón "Auditoría" en el toolbar de `mantenimiento.php` (solo admin).

## 2. Búsqueda + paginación (`mantenimiento.php`)

- **Búsqueda** por cédula, nombre o apellido (`WHERE cedula LIKE ? OR ...`).
- **Paginación** de 25 registros, conservando `q` y `lang` en los enlaces.
- **Seguridad**: filtro saneado con `limpieza()`, consultas con placeholders,
  `PDO::PARAM_INT` para `LIMIT/OFFSET`.

## 3. Gestión de usuarios (CRUD)

Módulo solo **admin** para administrar cuentas de acceso.

- `usuarios.php` — listado (usuario, rol, email, fecha).
- `usuario_guardar.php` — crear/editar. Contraseña obligatoria al crear; en
  edición se deja en blanco para conservarla.
- `usuario_eliminar.php` — eliminación con confirmación. **Protecciones**:
  impide eliminarse a uno mismo y eliminar al **último admin**.
- **Seguridad**: `password_hash(PASSWORD_BCRYPT)`, validación de fortaleza
  (8+ caracteres, mayúscula, minúscula, número, símbolo), unicidad de usuario,
  CSRF, auditoría (`usuario_creado`/`usuario_modificado`/`usuario_eliminado`).

## 4. Cambio de contraseña (`cambiar_password.php`)

Cualquier usuario autenticado puede cambiar su contraseña:

- Verifica la contraseña actual con `password_verify`.
- Valida fortaleza y que la nueva sea distinta a la actual.
- Audita `cambio_password`.

## 5. Rate limiting por IP

Refuerzo anti fuerza bruta **distribuida** (complementa el lockout por cuenta).

- Tabla `intentos_ip(ip PK, intentos, bloqueado_hasta)`.
- 10 fallos desde una IP → bloqueo de 10 minutos.
- Fallos se registran en `login_ip_bloqueado` / `login_error`; éxito resetea el
  contador. Todo con *fail open* (si la tabla falla, el login no se rompe).

## 6. Rotación periódica de sesión

`rotar_sesion_periodica()` regenera el `session_id` cada **15 minutos** de
actividad (`session_regenerate_id(true)`), reduciendo la ventana de un ID de
sesión robado. Se invoca desde `requerir_autenticado()`,
`requerir_rol_valido()` y en las páginas que usan `autenticado()` directamente.

## 7. Autenticación de dos factores (2FA TOTP)

Implementación completa de **TOTP (RFC 6238)** sin dependencias externas.

- `totp.php` — `generar_totp_secret()`, `base32_encode/decode`,
  `generar_hotp()` (RFC 4226), `verificar_totp()` (ventana ±1 paso de 30 s),
  `generar_otpauth_uri()`.
- `configurar_2fa.php` — activa (verifica un código) y desactiva 2FA.
- Flujo de login: contraseña correcta → estado `pendiente_2fa` → campo de código
  TOTP → verificación → sesión completa. Los usuarios **sin** 2FA inician sesión
  como siempre.
- Columna `usuarios.totp_secret` (ver migraciones).

## 8. Exportación a CSV (`exportar_csv.php`)

Descarga de camioneros (con el filtro de búsqueda actual) a CSV:

- `Content-Type: text/csv`, `Content-Disposition: attachment`.
- `fputcsv()` para escapado correcto + BOM UTF-8 para Excel.
- RBAC admin/operador y prepared statements.

## 9. Mensajes flash (`flash.php`)

Feedback de éxito/error tras redirecciones (patrón PRG):

- `flash_set(tipo, mensaje)` antes de redirigir; `flash_render()` en la página
  destino. Mensajes: alta/edición/baja de camionero y operaciones de usuario.

## 10. CSP corregido (estilos inline)

**Hallazgo**: el CSP original (`style-src 'self'`) bloqueaba los estilos inline
usados en todas las páginas, dejando el sitio sin estilo.

- **Fix**: `style-src 'self' 'unsafe-inline'` + `img-src data:` (favicon).
- **Pendiente (trabajo futuro)**: migrar los estilos inline a clases CSS para
  poder volver a un CSP estricto sin `unsafe-inline`.

## 11. Tests automatizados (`tests/run_tests.php`)

Runner ligero **sin composer** que cubre las funciones puras de seguridad:

- `h()`, `limpieza()`, `validar_cedula/telef/numerico/salario` y
  `password_hash`/`password_verify`.
- Ejecutar: `php tests/run_tests.php` → **27/27 pruebas**.
- (Para PHPUnit sería necesario instalar composer; el runner cubre lo esencial.)

---

## Migraciones de BD (`db_migraciones_extra.sql`)

Aplicar sobre el esquema base:

```bash
mysql -u root -p < db_schema_completo.sql      # base
mysql -u root -p < db_migraciones_extra.sql    # extras
```

Cambios: tabla `intentos_ip` (extra #5) y columna `usuarios.totp_secret` (extra #7).

## Nuevos archivos

```
site/
├── auditoria.php          # extra 1
├── usuarios.php           # extra 3
├── usuario_guardar.php    # extra 3
├── usuario_eliminar.php   # extra 3
├── cambiar_password.php   # extra 4
├── configurar_2fa.php     # extra 7
├── exportar_csv.php       # extra 8
├── totp.php               # extra 7
└── flash.php              # extra 9
tests/
└── run_tests.php          # extra 11
docs/
├── ESTADO_ACTUAL.md       # documentación base
└── EXTRAS.md              # este documento
```

---

## 🔎 Revisión de seguridad (correcciones aplicadas)

Tras implementar los extras se ejecutó una **revisión de código** independiente
que detectó y corrigió los siguientes hallazgos:

| Severidad | Hallazgo | Corrección |
|-----------|----------|------------|
| Crítico | Endurecimiento de sesión **no se aplicaba** (`session_config.php` nunca se incluía → cookie sin `HttpOnly`/`SameSite`) | Todas las páginas ahora `require 'session_config.php'` (que hace `session_start()` endurecido). Verificado: cookie con `HttpOnly`. |
| Crítico | Credenciales de BD hardcodeadas como fallback en `config.php` | Eliminado el fallback; aborta si faltan `DB_USER`/`DB_PASS` en `.env`. |
| Crítico | **Editar usuario roto** (el POST perdía `$editando` y hacía INSERT) | `$editando` se deriva ahora del `id` del POST. Verificado: actualiza, no duplica. |
| Crítico | `.htaccess` bloqueaba `login_post.php` (login imposible en Apache) + sintaxis Apache 2.2 inválida | `login_post.php` fuera del `FilesMatch`, `Require all denied`, bloque `php_admin_*` eliminado, backslashes del regex normalizados. |
| Alto | Secreto TOTP aceptado desde el cliente (enrolamiento controlado por atacante) | El secreto se persiste en `$_SESSION['_totp_pendiente']`; ya no cruza el cliente. |
| Alto | Desactivar 2FA sin reautenticación | Exige la contraseña actual antes de desactivar. |
| Alto | Rate limiting por IP reseteado con login exitoso (password spraying) | Ya no se resetea el contador de IP en login correcto. |
| Alto | 2FA sin lockout por cuenta ni expiración del estado pendiente | Fallos TOTP incrementan `failed_attempts` + lockout; `pendiente_2fa` expira a los 5 min. |
| Alto | XSS reflejado en `language_switcher()` (`PHP_SELF`) | Usa `basename($_SERVER['SCRIPT_NAME'])` escapado. |
| Alto | `lang` sin escapar dentro de `action=""` | Se usa `h($idioma)` en todos los `action`/`href`. |
| Alto | `usuario_eliminar.php`: el `id` del POST sobrescribía al del GET | Se re-fetcha la fila con el id del POST (fuente única). |
| Alto | Timeout absoluto en vez de inactividad | `sesion_expirada()` mide inactividad real (`_ultima_act`). |
| Medio | Inyección de fórmulas CSV | Se neutralizan celdas que empiezan con `= + - @ tab CR`. |
| Medio | `cambiar_password` con flash roto y sin invalidar sesión | `flash_set()` correcto + `session_regenerate_id(true)`. |
| Medio | Sin protección del último admin al degradar rol | Impide degradar (o auto-degradar) al último admin. |
| Medio | Export CSV sin auditoría | `log_seguridad('exportacion_csv', ...)`. |
| Medio | `h()` aplicado a datos antes de guardarlos en el log | Se guarda el valor crudo en `seguridad_log`. |
| Medio | CSP duplicada (`.htaccess` vs `headers.php`) contradictoria | Ambas alineadas con `style-src 'unsafe-inline'`; `Cache-Control` sin `immutable`. |

## ⚠️ Limitaciones conocidas (trabajo futuro)

- **`php -S` sirve `.env`** (no aplica `.htaccess`): en desarrollo conviene un
  `router.php` que devuelva 404 para `.*`, `*.sql`, `*.txt`, `*.docx`; en
  producción Apache el `.htaccess` ya los bloquea.
- **Logout por GET** (logout-CSRF, de bajo impacto: solo fuerza el cierre de
  sesión). Convertir a `POST` + CSRF si se requiere.
- **Anti-replay TOTP**: el mismo código vale ~90 s (ventana ±1). Guardar el
  último contador aceptado por usuario.
- **Hash falso recalculado** en cada login fallido (`password_hash('')`):
  usar una constante precalculada.
- **Migración de estilos inline → clases CSS** para poder volver a un CSP
  estricto sin `unsafe-inline`.

