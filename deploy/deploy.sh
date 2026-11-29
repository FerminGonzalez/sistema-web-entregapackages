#!/usr/bin/env bash
# =====================================================================
# deploy.sh — Despliegue de "Sistema Web Entrega de Paquetes" en Oracle Cloud
# Ejecutar en la VM Ubuntu (22.04/24.04) como usuario con sudo:
#   sudo bash deploy.sh
# =====================================================================
set -euo pipefail

# --- Configuración ---
APP_DIR="/var/www/entregapackages"
REPO_URL="https://github.com/FerminGonzalez/sistema-web-entregapackages.git"
DB_NAME="EntregaPaquetes"
DB_USER="appweb"
DB_PASS="$(openssl rand -base64 24 | tr -d '/+=' | head -c 24)"

echo "==> [1/8] Instalando paquetes (Apache + PHP + MySQL) ..."
export DEBIAN_FRONTEND=noninteractive
sudo apt-get update -y
sudo apt-get install -y \
    apache2 php php-mysql php-mbstring php-xml libapache2-mod-php \
    mysql-server git unzip openssl

echo "==> [2/8] Configurando MySQL ..."
sudo systemctl enable --now mysql

sudo mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

echo "==> [3/8] Descargando el código ..."
sudo rm -rf "$APP_DIR"
sudo git clone --depth 1 "$REPO_URL" "$APP_DIR"

echo "==> [4/8] Creando .env (credenciales de producción) ..."
sudo tee "$APP_DIR/site/.env" > /dev/null <<ENV
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=${DB_NAME}
DB_USER=${DB_USER}
DB_PASS=${DB_PASS}
ENV
sudo chmod 640 "$APP_DIR/site/.env"
sudo chown root:www-data "$APP_DIR/site/.env"

echo "==> [5/8] Importando esquema de base de datos ..."
sudo mysql "$DB_NAME" < "$APP_DIR/db_schema_completo.sql"
sudo mysql "$DB_NAME" < "$APP_DIR/db_migraciones_extra.sql"

echo "==> [6/8] Configurando Apache ..."
sudo tee /etc/apache2/sites-available/entregapackages.conf > /dev/null <<VHOST
<VirtualHost *:80>
    ServerAdmin webmaster@localhost
    DocumentRoot $APP_DIR/site

    <Directory $APP_DIR/site>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog  \${APACHE_LOG_DIR}/entregapackages_error.log
    CustomLog \${APACHE_LOG_DIR}/entregapackages_access.log combined
</VirtualHost>
VHOST

sudo a2dissite 000-default.conf 2>/dev/null || true
sudo a2ensite entregapackages.conf
sudo a2enmod rewrite
sudo systemctl reload apache2

echo "==> [7/8] Ajustando permisos ..."
sudo chown -R www-data:www-data "$APP_DIR/site"

echo "==> [8/8] Abriendo puertos 80/443 en el firewall ..."
if command -v ufw >/dev/null 2>&1; then
    sudo ufw allow 80/tcp || true
    sudo ufw allow 443/tcp || true
fi
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT || true
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 443 -j ACCEPT || true

# Guardar reglas iptables para que persistan (Oracle Cloud usa iptables por defecto)
if command -v netfilter-persistent >/dev/null 2>&1; then
    sudo netfilter-persistent save || true
fi

echo ""
echo "================================================================"
echo "  DESPLIEGUE COMPLETADO"
echo "================================================================"
echo "  URL: http://<IP_PUBLICA_DE_LA_VM>/"
echo "  Base de datos: ${DB_NAME}"
echo "  Usuario BD:    ${DB_USER}"
echo "  Contraseña BD: ${DB_PASS}   <-- GUÁRDALA (se usó en .env)"
echo ""
echo "  Cuentas de acceso (DEMO — cámbialas al entrar):"
echo "    admin    / Adm1n\$EntregaWeb2026"
echo "    operador / Oper4\$SistemaWeb2026"
echo ""
echo "  ⚠️  Cambia la contraseña de 'admin' desde la app"
echo "     (toolbar -> Cambiar contraseña) tras el primer acceso."
echo "================================================================"
