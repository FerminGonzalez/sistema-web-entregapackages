# Despliegue en Oracle Cloud Free Tier

Guía para alojar el **Sistema Web Entrega de Paquetes** (PHP + MySQL) en una VM
gratuita de Oracle Cloud y dejarlo accesible por internet.

> Requisito: cuenta gratuita de Oracle Cloud (Always Free).

---

## Resumen del flujo

1. Crear una **VM** en el panel de Oracle Cloud (Always Free).
2. **Conectar por SSH** a la VM.
3. Ejecutar **`deploy.sh`** (instala Apache + PHP + MySQL e importa la BD).
4. Abrir el **puerto 80** (y 443) en la lista de seguridad.
5. Acceder por `http://<IP pública>/`.

---

## 1. Crear la VM (instancia) en Oracle Cloud

1. Entra en https://cloud.oracle.com → menú ☰ → **Compute** → **Instances**.
2. Confirma que estás en el compartimento correcto y pulsa **Create instance**.
3. Configura:
   - **Name**: `entregapackages`.
   - **Image**: `Canonical Ubuntu 24.04` (o 22.04).
   - **Shape**: en *Specialty and legacy* → **VM.Standard.E2.1.Micro**
     (es la *Always Free*; 1 OCPU, 1 GB RAM).
   - **Networking**: deja que cree una VCN por defecto (o usa una existente).
4. **SSH keys** → **Paste public keys** → pega tu clave pública (ver paso 1.1).
5. Pulsa **Create** y espera a que quede `RUNNING`.

### 1.1 Generar la clave SSH (una sola vez, en tu PC)

```powershell
ssh-keygen -t ed25519 -f "$env:USERPROFILE\.ssh\entregapackages_oci" -N '""'
```

Esto crea:
- `~\.ssh\entregapackages_oci` (clave **privada**, no compartir).
- `~\.ssh\entregapackages_oci.pub` (clave **pública**, la que pegas en Oracle).

Para ver la pública y copiarla:

```powershell
Get-Content "$env:USERPROFILE\.ssh\entregapackages_oci.pub"
```

---

## 2. Conectar por SSH

En la página de la instancia, copia la **Public IP**. Luego desde tu PC:

```powershell
ssh -i "$env:USERPROFILE\.ssh\entregapackages_oci" ubuntu@<IP_PUBLICA>
```

> Si dice "Permission denied", verifica que pegaste la clave pública correcta y
> que usas el usuario `ubuntu` (imágenes de Ubuntu) u `opc` (Oracle Linux).

---

## 3. Ejecutar el despliegue

Ya dentro de la VM:

```bash
curl -fsSL https://raw.githubusercontent.com/FerminGonzalez/sistema-web-entregapackages/main/deploy/deploy.sh -o deploy.sh
sudo bash deploy.sh
```

El script instala Apache + PHP + MySQL, crea la base de datos `EntregaPaquetes`
con un usuario dedicado y contraseña aleatoria, descarga el código, crea el
`.env` de producción e importa el esquema.

> ⚠️ Al final imprime la **contraseña de la BD** y las credenciales demo.
> Guárdalas. Cambia la contraseña de `admin` desde la app en el primer acceso.

---

## 4. Abrir el puerto 80 en Oracle Cloud

**Importante:** Oracle Cloud bloquea el tráfico entrante por defecto en dos
sitios: la **Security List** (red) y el **firewall de la VM** (`iptables`).

### 4.1 Security List (panel web)

1. Menú ☰ → **Networking** → **Virtual Cloud Networks** → tu VCN.
2. Pulsa tu **Subnet** → **Default Security List** → **Add Ingress Rules**.
3. Añade:
   - `Source CIDR: 0.0.0.0/0`, `IP Protocol: TCP`, `Destination Port: 80`.
   - `Source CIDR: 0.0.0.0/0`, `IP Protocol: TCP`, `Destination Port: 443` (opcional).
4. Guarda.

### 4.2 Firewall de la VM (iptables)

El `deploy.sh` ya inserta las reglas. Si no funcionan, ejecuta manualmente en la
VM:

```bash
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT
sudo netfilter-persistent save
```

---

## 5. Acceder

Abre en el navegador:

```
http://<IP_PUBLICA>/
```

Cuentas demo (cámbialas al entrar):

| Usuario | Contraseña | Rol |
|---------|-----------|-----|
| `admin` | `Adm1n$EntregaWeb2026` | admin |
| `operador` | `Oper4$SistemaWeb2026` | operador |

---

## HTTPS (opcional)

Para HTTPS gratis puedes usar **Let's Encrypt** con `certbot`:

```bash
sudo apt-get install -y certbot python3-certbot-apache
sudo certbot --apache -d tu-dominio.com
```

---

## Notas de seguridad post-despliegue

1. **Cambia la contraseña de `admin`** (y `operador`) desde la app.
2. La contraseña de la BD se generó aleatoria y vive solo en `site/.env`
   (con permisos `640`, no se versiona).
3. Activa **2FA** (TOTP) para tu cuenta desde `configurar_2fa.php`.
4. Considera cerrar el puerto 22 (SSH) o restringirlo a tu IP una vez desplegado.
