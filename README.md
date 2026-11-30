# Sistema Web Entrega de Paquetes

Sistema web para la gestión de Camioneros — Desarrollado en el semestre (CS5_IISem_2026).

Módulos: Módulo de Login + Módulo de Mantenimiento (Camionero) con medidas de seguridad web.

## ✨ Extras implementados (mejoras adicionales)

Documentación completa en [docs/MANUAL_DE_PROGRAMACION.md](docs/MANUAL_DE_PROGRAMACION.md)
(el manual paso a paso), [docs/ESTADO_ACTUAL.md](docs/ESTADO_ACTUAL.md) y
[docs/EXTRAS.md](docs/EXTRAS.md).

- 🔎 Vista de auditoría de seguridad (solo admin)
- 🔍 Búsqueda + paginación + exportación CSV de camioneros
- 👥 Gestión de usuarios (CRUD) y cambio de contraseña
- 🛡️ Rate limiting por IP, rotación de sesión y **2FA (TOTP)**
- 💬 Mensajes flash y ✅ tests automatizados (`php tests/run_tests.php`)

> Migraciones extra: aplicar `db_migraciones_extra.sql` tras el esquema base.

## 📚 Documentación Paso a Paso

### 1. Preparación del Entorno

#### Requisitos previos:
- ✅ PHP 8.3 o superior instalado
- ✅ MySQL 8.4 o superior
- ✅ Extensión PDO MySQL habilitada

#### Verificar instalación:
```bash
# Verificar PHP
php -v

# Verificar MySQL
mysql --version
```

### 2. Configuración de la Base de Datos

#### Paso 2.1: Crear la base de datos
```bash
# Conectar a MySQL y crear la base
mysql -h 127.0.0.1 -u root -p
```

```sql
CREATE DATABASE EntregaPaquetes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE EntregaPaquetes;
SOURCE db_schema_web.sql;
SOURCE setup_users.sql;
EXIT;
```

#### Paso 2.2: Verificar tablas creadas
```bash
mysql -h 127.0.0.1 -u root -p -e "USE EntregaPaquetes; SHOW TABLES;"
```

Deberías ver: `usuarios`, `camionero`, `seguridad_log`, `provincia`

### 3. Configuración de Variables de Entorno

#### Paso 3.1: Crear archivo .env
```bash
cd site/
copy .env.example .env
```

#### Paso 3.2: Editar .env con tus credenciales:
```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=EntregaPaquetes
DB_USER=root
DB_PASS=Root$Entrega2026
```

### 4. Iniciar el Servidor de Desarrollo

#### Opción A: PHP Servidor Integrado (recomendado)
```bash
# Desde la raíz del proyecto
cd "C:\php83"
php -S 127.0.0.1:8080 -t "C:\Users\Ghost\OneDrive\Desktop\ciber5\SISTEMA_WEB_ENTREGAPACKAGES\site"
```

#### Opción B: Con XAMPP/WAMP
1. Copia la carpeta `site/` a `C:\xampp\htdocs\entregapackages\`
2. Inicia Apache desde el panel de control de XAMPP
3. Visita: `http://localhost/entregapackages/`

### 5. Acceder al Sistema

Abre tu navegador y visita:

**URL:** http://127.0.0.1:8080

#### Cuentas de prueba:
| Usuario | Contraseña |
|---------|------------|
| `admin` | `Adm1n$EntregaWeb2026` |
| `operador` | `Oper4$SistemaWeb2026` |

### 6. Probar las Funcionalidades

Una vez iniciado sesión, puedes:

1. **Ver Dashboard:** http://127.0.0.1:8080/mantenimiento.php
2. **Agregar Camionero:** http://127.0.0.1:8080/insertar.php
3. **Editar:** Clic en "Editar" en cualquier fila
4. **Eliminar:** Clic en "Eliminar" y confirmar

### 7. Verificar Bitácora de Seguridad

```bash
mysql -h 127.0.0.1 -u root -p -e "USE EntregaPaquetes; SELECT * FROM seguridad_log ORDER BY id DESC LIMIT 10;"
```

### 8. Detener el Servidor

Presiona `Ctrl + C` en la terminal donde está corriendo PHP.

---

## 🛡️ Medidas de Seguridad Implementadas

| Nº | Medida | Estado |
|----|--------|--------|
| 1 | SQLi prevention (prepared statements) | ✅ Implementado |
| 2 | XSS prevention (codificación HTML) | ✅ Implementado |
| 3 | CSRF (tokens con hash_equals) | ✅ Implementado |
| 4 | Contraseñas hasheadas (bcrypt) | ✅ Implementado |
| 5 | Hash falso para usuarios desconocidos | ✅ Implementado |
| 6 | Rate limiting + lockout por intentos | ✅ Implementado |
| 7 | Session fixation protection | ✅ Implementado |
| 8 | RBAC (Role-Based Access Control) | ✅ Implementado |
| 9 | Expiración de sesión (25 min) | ✅ Implementado |
| 10 | CSP, HSTS, X-Frame-Options | ✅ Implementado |
| 11 | Validación de entrada | ✅ Implementado |
| 12 | Saneamiento de entrada | ✅ Implementado |
| 13 | Auditoría en seguridad_log | ✅ Implementado |
| 14 | Detalle de errores controlado | ✅ Implementado |
| 15 | HTTPS recomendado | 📝 Documentado |
| 16 | Cookies seguras (Secure, HttpOnly) | ✅ Implementado |
| 17 | Variables de entorno para credenciales | ✅ Implementado |

---

## 📁 Estructura del Proyecto

```
SISTEMA_WEB_ENTREGAPACKAGES/
├── site/                          # Código fuente del sitio
│   ├── config.php                 # Conexión a BD (usando .env)
│   ├── headers.php                # Headers de seguridad HTTP
│   ├── seguridad.php              # Funciones de seguridad
│   ├── session_config.php         # Configuración de sesión
│   ├── .env.example               # Plantilla de variables de entorno
│   ├── .env                       # (CREAR) Variables reales
│   ├── index.php                  # Página principal
│   ├── login.php                  # Formulario de login
│   ├── login_post.php             # Procesar login
│   ├── logout.php                 # Cerrar sesión
│   ├── mantenimiento.php          # Dashboard
│   ├── insertar.php               # Agregar camionero
│   ├── modificar.php              # Editar camionero
│   ├── eliminar.php               # Eliminar camionero
│   ├── assets/css/style.css       # Estilos CSS modernos
│   └── .htaccess                  # Hardening Apache
├── db_schema_web.sql              # Esquema de base de datos
├── setup_users.sql                # Usuarios de prueba
├── Manual_de_Programación.docx    # Documentación completa
├── README.md                      # Este archivo
└── video/                         # Videos tutoriales
```

---

## 🆘 Solución de Problemas Comunes

### Error: "Error de configuración del servidor"
**Causa:** Archivo `.env` no existe o no tiene las credenciales correctas.

**Solución:**
```bash
# 1. Crear .env
echo "DB_HOST=127.0.0.1" > site/.env
echo "DB_PORT=3306" >> site/.env
echo "DB_NAME=EntregaPaquetes" >> site/.env
echo "DB_USER=root" >> site/.env
echo "DB_PASS=Root$Entrega2026" >> site/.env
```

### Error: "Error de conexión a la base de datos"
**Causa:** MySQL no está corriendo o las credenciales son incorrectas.

**Solución:**
1. Verificar MySQL está ejecutándose
2. Probar conexión: `mysql -h 127.0.0.1 -u root -pRoot$Entrega2026`
3. Verificar base de datos existe

### Error: "Credenciales inválidas" al login
**Causa:** Usuario/contraseña incorrectos.

**Solución:** Verificar cuentas en `setup_users.sql` y asegurar que se ejecutaron los scripts de setup

---

## 🔧 Tecnologías Usadas

- **Backend:** PHP 8.3 + PDO
- **Base de Datos:** MySQL 8.4
- **Frontend:** HTML5, CSS3, PHP
- **Seguridad:** OWASP Top 10 mitigaciones
- **Estilos:** CSS Modern with custom properties

---

## 📖 Recursos Adicionales

- **Manual de programación (paso a paso):** [`docs/MANUAL_DE_PROGRAMACION.md`](docs/MANUAL_DE_PROGRAMACION.md)
- **Manual original (Word):** `Manual_de_Programación.docx`
- **Video tutorial:** `video/tutorial_sitio_entregapackages.mp4`
- **Bitácora de seguridad:** Consultar tabla `seguridad_log`

---

**Licencia:** Este proyecto es de uso educativo para fines académicos.