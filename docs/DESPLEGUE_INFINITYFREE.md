# Despliegue en InfinityFree (gratis, PHP + MySQL)

Guía para alojar el **Sistema Web Entrega de Paquetes** en
[InfinityFree](https://www.infinityfree.com) sin tarjeta de crédito.

> Tu app usa PHP + MySQL. InfinityFree ofrece ambos gratis. Ideal para una demo
> académica. Limitaciones: recursos compartidos (sirve para demostrar, no para
> producción seria).

---

## 1. Crear cuenta y cuenta de hosting

1. Entra en https://www.infinityfree.com → **Sign up** (gratis).
2. Crea una **cuenta de hosting**: en el panel → **Create Account**.
   - Elige un **subdominio** (ej. `entregapackages.infinityfreeapp.com`).
3. Anota tu **subdominio** — será tu URL.

---

## 2. Crear la base de datos MySQL

1. En el panel de tu cuenta → **MySQL Databases** → **Create Database**.
2. Pon un nombre (ej. `entrega`).
3. El panel te mostrará **4 datos — cópialos tal cual**:
   - **MySQL Host** (ej. `sqlXXX.infinityfree.com` — ⚠️ **NO es `localhost`**).
   - **Database Name** (ej. `ifX_XXXXXX_entrega` — lleva prefijo).
   - **Database User** (ej. `ifX_XXXXXX`).
   - **Password** (la que tú definas).

> Guarda estos datos: los usarás en el `.env` (paso 5).

---

## 3. Importar el esquema de la base de datos

1. En el panel → **phpMyAdmin**.
2. Selecciona tu base de datos (columna izquierda).
3. Pestaña **Import** → sube **`db_schema_completo.sql`** (está en el repo).
4. Repite → importa **`db_migraciones_extra.sql`**.

> Esto crea las tablas `usuarios`, `camionero`, `seguridad_log`, `provincia`
> e `intentos_ip`, y las cuentas demo `admin` / `operador`.

---

## 4. Subir los archivos del sitio

Hay dos formas. La más fácil es el **ZIP**:

1. En el panel → **File Manager** (o usa FTP con FileZilla).
2. Entra en la carpeta **`htdocs/`**.
3. Sube el ZIP **`site_infinityfree.zip`** (lo tienes en la carpeta `deploy/`).
4. **Extráelo ahí mismo**: los archivos deben quedar **directamente en
   `htdocs/`** (es decir, `htdocs/index.php`, `htdocs/config.php`,
   `htdocs/assets/...`), **NO** dentro de una subcarpeta `site/`.

> Si usas FTP: sube el **contenido** de la carpeta `site/` a `htdocs/`
> (sin la carpeta `site/` en sí, y **sin** el `.env`).

---

## 5. Crear el archivo `.env`

Dentro de `htdocs/`, crea un archivo llamado **`.env`** con estos datos
(los del **paso 2**):

```env
DB_HOST=sqlXXX.infinityfree.com
DB_PORT=3306
DB_NAME=ifX_XXXXXX_entrega
DB_USER=ifX_XXXXXX
DB_PASS=tu_contraseña_de_la_bd
```

> ⚠️ Reemplaza `sqlXXX`, `ifX_XXXXXX`, etc. por los valores **reales** que te
> dio el panel. `DB_HOST` es el **host remoto**, no `127.0.0.1`.

> Si el file manager no te deja crear un archivo que empieza por punto (`.`),
> hazlo por **FTP** (FileZilla) o crea un archivo `env.txt`, súbelo y renómbralo
> a `.env`.

---

## 6. Acceder

Abre en el navegador:

```
http://entregapackages.infinityfreeapp.com/
```

Cuentas demo (cámbialas al entrar):

| Usuario | Contraseña | Rol |
|---------|-----------|-----|
| `admin` | `Adm1n$EntregaWeb2026` | admin |
| `operador` | `Oper4$SistemaWeb2026` | operador |

---

## 7. Post-despliegue (importante)

1. **Cambia la contraseña de `admin`** desde la app: toolbar → *Cambiar contraseña*.
2. Opcional: activa **2FA** (TOTP) desde `configurar_2fa.php`.
3. El `.htaccess` ya protege `.env`, `config.php`, `seguridad.php`, etc. de
   acceso por URL (InfinityFree usa Apache, así que funciona).

## Solución de problemas

| Error | Causa | Solución |
|-------|-------|----------|
| "Error de conexión a la base de datos" | `.env` mal configurado | Revisa los 4 valores del paso 2 (sobre todo `DB_HOST` remoto y el prefijo de `DB_NAME`). |
| "Error de configuración del servidor" | Falta `.env` | Crea el `.env` en `htdocs/`. |
| Estilos no cargan | Subiste en subcarpeta | Los archivos deben estar en la raíz de `htdocs/`. |
| Página en blanco | Error de PHP | Activa temporalmente `display_errors` en `config.php` para depurar. |
