<?php
/**
 * idioma.php - Sistema de Internacionalización (i18n)
 * Sistema dual: Español (es) / Inglés (en)
 *
 * Uso:
 *   require 'idioma.php';
 *   $idioma = obtener_idioma();
 *   echo $t['login'];
 *
 * Variables disponibles:
 *   $t          - Array de traducciones para el idioma actual
 *   $idioma     - Código del idioma actual ('es' o 'en')
 *   $t_es       - Array completo en español
 *   $t_en       - Array completo en inglés
 */

// --- Traducciones completas ---
$traducciones = [
    'es' => [
        // ========== GENERALES ==========
        'app_name'           => 'Entrega de Paquetes',
        'app_subtitle'       => 'Sistema de gestión de camioneros',
        'back_home'          => '← Volver al inicio',
        'back_maint'         => '← Volver al mantenimiento',
        'save'               => 'Guardar',
        'cancel'             => 'Cancelar',
        'edit'               => 'Editar',
        'delete'             => 'Eliminar',
        'actions'            => 'Acciones',
        'required'           => 'obligatorio',
        'optional'           => 'opcional',
        'confirm_delete'     => '¿Eliminar este camionero?',
        'security_active'    => '🔒 Medidas de seguridad activas: CSRF, rate-limiting y protección contra enumeración.',
        'data_protected'     => '🛡️ Datos protegidos con prepared statements y codificación XSS prevention',
        'feature_auth'       => 'Autenticación Segura',
        'feature_auth_desc'  => 'CSRF, bcrypt, rate-limiting y protección contra enumeración.',
        'feature_threats'    => 'Prevención de Amenazas',
        'feature_threats_desc' => 'SQL Injection, XSS y CSRF con 17 medidas de seguridad.',
        'feature_audit'      => 'Auditoría Completa',
        'feature_audit_desc' => 'Registro de todas las operaciones críticas en seguridad_log.',

        // ========== LOGIN ==========
        'login_title'        => 'Iniciar sesión',
        'login_subtitle'     => 'Sistema de gestión de camioneros',
        'username_label'     => 'Usuario',
        'username_placeholder'=> 'admin o operador',
        'password_label'     => 'Contraseña',
        'password_placeholder'=> 'Tu contraseña',
        'login_btn'          => 'Iniciar sesión',
        'logout_btn'         => 'Cerrar sesión',

        // Mensajes de error login
        'err_invalid_cred'   => 'Credenciales inválidas.',
        'err_blocked'        => 'Tu cuenta está bloqueada temporalmente por intentos fallidos. Intenta más tarde.',
        'err_csrf'           => 'Error de seguridad. Vuelve a intentar.',
        'err_empty_user'     => 'Introduce tu nombre de usuario.',

        // ========== MANTENIMIENTO ==========
        'maint_title'        => 'Camioneros registrados',
        'maint_header'       => 'Gestión de Camioneros',
        'new_driver'         => '+ Nuevo camionero',
        'col_actions'        => 'Acciones',
        'col_cedula'         => 'Cédula',
        'col_name'           => 'Nombre completo',
        'col_phone'          => 'Teléfono',
        'col_location'       => 'Provincia/Distrito',
        'col_address'        => 'Dirección',
        'col_salary'         => 'Salario',
        'no_drivers'         => 'No hay camioneros registrados.',
        'search_label'       => 'Buscar',
        'search_placeholder' => 'Cédula, nombre o apellido...',
        'search_btn'         => 'Buscar',
        'export_csv'         => 'Exportar CSV',
        'pagination_prev'    => '← Anterior',
        'pagination_next'    => 'Siguiente →',
        'pagination_info'    => 'Mostrando %d–%d de %d',
        'no_results'         => 'No se encontraron camioneros con ese criterio.',
        'msg_driver_inserted' => 'Camionero agregado correctamente.',
        'msg_driver_updated'  => 'Camionero actualizado correctamente.',
        'msg_driver_deleted'  => 'Camionero eliminado correctamente.',

        // ========== INSERTAR ==========
        'insert_title'       => 'Agregar nuevo camionero',
        'insert_header'      => 'Nuevo camionero',
        'form_cedula'        => 'Cédula',
        'form_cedula_ph'     => 'Ej. 2-345-678',
        'form_pnombre'       => 'Pnombre',
        'form_snombre'       => 'Snombre',
        'form_papellido'     => 'Papellido',
        'form_sapellido'     => 'Sapellido',
        'form_phone'         => 'Teléfono',
        'form_phone_ph'      => 'Ej. 6834-3333',
        'form_province'      => 'Provincia',
        'form_province_ph'   => 'Selecciona una provincia',
        'form_district'      => 'Distrito',
        'form_corregim'      => 'Corregimiento',
        'form_street'        => 'Calle y número',
        'form_street_ph'     => 'Calle',
        'form_numcasa'       => '#Casa',
        'form_salary'        => 'Salario',
        'form_salary_ph'     => 'Ej. 459.08',
        'error_insert_title' => 'No se insertó. Errores:',

        // Errores de validación
        'err_invalid_cedula' => 'Cédula inválida (formato: d-XXX-XXXX, ej. 2-345-678).',
        'err_invalid_pnombre'=> 'Primer nombre inválido.',
        'err_invalid_snombre'=> 'Segundo nombre inválido.',
        'err_invalid_papellido'=>'Primer apellido inválido.',
        'err_invalid_sapellido'=>'Segundo apellido inválido.',
        'err_invalid_phone'  => 'Teléfono inválido (formato: XXXX-XXXX).',
        'err_invalid_province'=>'Provincia no válida.',
        'err_missing_fields' => 'Distrito, Corregim y Calle son obligatorios.',
        'err_invalid_numcasa'=> 'Número de casa inválido.',
        'err_invalid_salary' => 'Salario inválido (ej. 459.08).',
        'err_duplicate'      => 'Error al insertar (cédula duplicada o datos rechazados).',
        'err_csrf'           => 'Error de seguridad. Vuelve a intentar.',

        // ========== MODIFICAR ==========
        'edit_title'         => 'Modificar camionero',
        'edit_header'        => 'Modificar camionero',
        'err_not_found'      => 'Camionero no encontrado.',

        // ========== ELIMINAR ==========
        'delete_title'       => 'Eliminar camionero',
        'delete_header'      => 'Eliminar camionero',
        'delete_confirm'     => '¿Estás seguro de eliminar el camionero <strong>%s</strong>?',
        'delete_warning'     => 'Esta acción no se puede deshacer.',
        'delete_yes'         => 'Sí, eliminar',
        'delete_no'          => 'No, cancelar',
        'err_delete_csrf'    => 'Error de seguridad. Vuelve a intentar.',
        'err_delete_generic' => 'Error al eliminar.',

        // ========== SESIÓN / RBAC ==========
        'session_expired'    => 'Tu sesión ha expirado. Inicia sesión nuevamente.',
        'access_denied'      => 'Acceso denegado. No tienes permisos para esta acción.',
        'role_admin'         => 'Administrador',
        'role_operator'      => 'Operador',

        // ========== AUDITORÍA ==========
        'audit_title'        => 'Auditoría de seguridad',
        'nav_audit'          => 'Auditoría',
        'nav_users'          => 'Usuarios',
        'filter_event_label' => 'Evento',
        'filter_all_events'  => 'Todos los eventos',
        'filter_search_label'=> 'Buscar por usuario o IP',
        'filter_search_ph'   => 'Usuario o IP',
        'filter_apply'       => 'Filtrar',
        'col_date'           => 'Fecha',
        'col_event'          => 'Evento',
        'col_user'           => 'Usuario',
        'col_ip'             => 'IP',
        'col_detail'         => 'Detalle',
        'no_records'         => 'No hay registros de auditoría.',
        'audit_result_count' => '%s registros',
        'page_prev'          => '← Anterior',
        'page_next'          => 'Siguiente →',
        'page_info'          => 'Página %d de %d',
        'audit_load_error'   => 'Error al cargar la bitácora.',

        // ========== GESTIÓN DE USUARIOS ==========
        'user_management'    => 'Gestión de Usuarios',
        'new_user'           => '+ Nuevo usuario',
        'col_username'       => 'Usuario',
        'col_role'           => 'Rol',
        'col_email'          => 'Correo electrónico',
        'col_created_at'     => 'Fecha de creación',
        'no_users'           => 'No hay usuarios registrados.',
        'user_create_title'  => 'Crear usuario',
        'user_edit_title'    => 'Editar usuario',
        'user_create_header' => 'Nuevo usuario',
        'user_edit_header'   => 'Editar usuario',
        'form_username'      => 'Nombre de usuario',
        'form_email'         => 'Correo electrónico',
        'form_email_ph'      => 'usuario@ejemplo.com',
        'form_role'          => 'Rol',
        'form_password'      => 'Contraseña',
        'form_password_edit_hint' => 'Dejar en blanco para no cambiarla',
        'err_invalid_username' => 'Usuario inválido (3-60 caracteres; letras, números, guiones, puntos y guiones bajos).',
        'err_invalid_email'  => 'Correo electrónico inválido.',
        'err_duplicate_username' => 'El nombre de usuario ya está en uso.',
        'err_invalid_role'   => 'Rol no válido.',
        'err_password_required' => 'La contraseña es obligatoria al crear un usuario.',
        'err_password_weak'  => 'La contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula, un número y un símbolo.',
        'err_user_not_found' => 'Usuario no encontrado.',
        'err_save_user'      => 'Error al guardar el usuario.',
        'user_delete_title'  => 'Eliminar usuario',
        'user_delete_header' => 'Eliminar usuario',
        'user_delete_confirm'=> '¿Eliminar al usuario <strong>%s</strong>?',
        'err_delete_self'    => 'No puedes eliminar tu propio usuario.',
        'err_delete_last_admin' => 'No se puede eliminar el último administrador.',
        'err_demote_last_admin' => 'No se puede degradar al último administrador.',
        'change_password_title' => 'Cambiar contraseña',
        'change_password_header' => 'Cambiar contraseña',
        'form_current_password' => 'Contraseña actual',
        'form_new_password' => 'Nueva contraseña',
        'form_confirm_password' => 'Confirmar nueva contraseña',
        'err_current_password' => 'La contraseña actual es incorrecta.',
        'err_passwords_dont_match' => 'Las contraseñas nuevas no coinciden.',
        'err_password_same_as_current' => 'La nueva contraseña no puede ser igual a la actual.',
        'msg_password_changed' => 'Contraseña actualizada correctamente.',

        // ========== 2FA / LOGIN ==========
        'totp_code_label'        => 'Código 2FA',
        'totp_code_placeholder'  => '000000',
        'totp_code_help'         => 'Introduce el código de 6 dígitos de tu app de autenticación.',
        'err_2fa_invalid'        => 'Código de autenticación de dos factores inválido.',
        'err_2fa_required'       => 'Introduce el código de autenticación de dos factores.',
        '2fa_title'              => 'Autenticación de dos factores',
        '2fa_status_active'      => '2FA activa',
        '2fa_status_inactive'    => '2FA inactiva',
        '2fa_secret_label'       => 'Secreto TOTP',
        '2fa_qr_uri_label'       => 'URI para app autenticadora',
        '2fa_verify_label'       => 'Código de verificación',
        '2fa_activate_btn'       => 'Activar 2FA',
        '2fa_deactivate_btn'     => 'Desactivar 2FA',
        '2fa_instructions'       => 'Escanea el código QR con tu app de autenticación o introduce el secreto manualmente. Luego escribe el código de 6 dígitos generado para verificar.',
        '2fa_warning_save'       => 'Guarda este secreto en un lugar seguro. Si lo pierdes, contacta al administrador.',
        '2fa_activated_ok'       => '2FA activada correctamente.',
        '2fa_deactivated_ok'     => '2FA desactivada correctamente.',
        '2fa_invalid_code'       => 'Código de verificación inválido. Inténtalo de nuevo.',
        '2fa_activation_error'   => 'Error al activar 2FA.',
        '2fa_deactivation_error' => 'Error al desactivar 2FA.',
    ],

    'en' => [
        // ========== GENERAL ==========
        'app_name'           => 'Package Delivery',
        'app_subtitle'       => 'Driver management system',
        'back_home'          => '← Back to home',
        'back_maint'         => '← Back to maintenance',
        'save'               => 'Save',
        'cancel'             => 'Cancel',
        'edit'               => 'Edit',
        'delete'             => 'Delete',
        'actions'            => 'Actions',
        'required'           => 'required',
        'optional'           => 'optional',
        'confirm_delete'     => 'Delete this driver?',
        'security_active'    => '🔒 Active security measures: CSRF, rate-limiting and enumeration protection.',
        'data_protected'     => '🛡️ Data protected with prepared statements and XSS prevention encoding',
        'feature_auth'       => 'Secure Authentication',
        'feature_auth_desc'  => 'CSRF, bcrypt, rate-limiting and enumeration protection.',
        'feature_threats'    => 'Threat Prevention',
        'feature_threats_desc' => 'SQL Injection, XSS and CSRF with 17 security measures.',
        'feature_audit'      => 'Complete Auditing',
        'feature_audit_desc' => 'Logging of all critical operations in seguridad_log.',

        // ========== LOGIN ==========
        'login_title'        => 'Login',
        'login_subtitle'     => 'Driver management system',
        'username_label'     => 'Username',
        'username_placeholder'=> 'admin or operator',
        'password_label'     => 'Password',
        'password_placeholder'=> 'Your password',
        'login_btn'          => 'Login',
        'logout_btn'         => 'Logout',

        // Error messages login
        'err_invalid_cred'   => 'Invalid credentials.',
        'err_blocked'        => 'Your account is temporarily blocked due to failed attempts. Try again later.',
        'err_csrf'           => 'Security error. Please try again.',
        'err_empty_user'     => 'Please enter your username.',

        // ========== MAINTENANCE ==========
        'maint_title'        => 'Registered Drivers',
        'maint_header'       => 'Package Delivery <small>— Driver Management</small>',
        'new_driver'         => '+ New Driver',
        'col_actions'        => 'Actions',
        'col_cedula'         => 'ID Card',
        'col_name'           => 'Full Name',
        'col_phone'          => 'Phone',
        'col_location'       => 'Province/District',
        'col_address'        => 'Address',
        'col_salary'         => 'Salary',
        'no_drivers'         => 'No drivers registered.',
        'search_label'       => 'Search',
        'search_placeholder' => 'ID, first or last name...',
        'search_btn'         => 'Search',
        'export_csv'         => 'Export CSV',
        'pagination_prev'    => '← Previous',
        'pagination_next'    => 'Next →',
        'pagination_info'    => 'Showing %d–%d of %d',
        'no_results'         => 'No drivers found matching that criteria.',
        'msg_driver_inserted' => 'Driver added successfully.',
        'msg_driver_updated'  => 'Driver updated successfully.',
        'msg_driver_deleted'  => 'Driver deleted successfully.',

        // ========== INSERT ==========
        'insert_title'       => 'Add New Driver',
        'insert_header'      => 'Package Delivery <small>— New Driver</small>',
        'form_cedula'        => 'ID Card',
        'form_cedula_ph'     => 'Ex. 2-345-678',
        'form_pnombre'       => 'First Name',
        'form_snombre'       => 'Middle Name',
        'form_papellido'     => 'Last Name',
        'form_sapellido'     => 'Second Last Name',
        'form_phone'         => 'Phone',
        'form_phone_ph'      => 'Ex. 6834-3333',
        'form_province'      => 'Province',
        'form_province_ph'   => 'Select a province',
        'form_district'      => 'District',
        'form_corregim'      => 'Neighborhood',
        'form_street'        => 'Street & Number',
        'form_street_ph'     => 'Street',
        'form_numcasa'       => '#House',
        'form_salary'        => 'Salary',
        'form_salary_ph'     => 'Ex. 459.08',
        'error_insert_title' => 'Insert failed. Errors:',

        // Validation errors
        'err_invalid_cedula' => 'Invalid ID card (format: d-XXX-XXXX, e.g. 2-345-678).',
        'err_invalid_pnombre'=> 'First name invalid.',
        'err_invalid_snombre'=> 'Middle name invalid.',
        'err_invalid_papellido'=>'Last name invalid.',
        'err_invalid_sapellido'=>'Second last name invalid.',
        'err_invalid_phone'  => 'Phone invalid (format: XXXX-XXXX).',
        'err_invalid_province'=>'Province not valid.',
        'err_missing_fields' => 'District, Neighborhood and Street are required.',
        'err_invalid_numcasa'=> 'House number invalid.',
        'err_invalid_salary' => 'Salary invalid (e.g. 459.08).',
        'err_duplicate'      => 'Error inserting (duplicate ID or data rejected).',
        'err_csrf'           => 'Security error. Please try again.',

        // ========== EDIT ==========
        'edit_title'         => 'Edit Driver',
        'edit_header'        => 'Package Delivery <small>— Edit Driver</small>',
        'err_not_found'      => 'Driver not found.',

        // ========== DELETE ==========
        'delete_title'       => 'Delete Driver',
        'delete_header'      => 'Package Delivery <small>— Delete Driver</small>',
        'delete_confirm'     => 'Are you sure you want to delete driver <strong>%s</strong>?',
        'delete_warning'     => 'This action cannot be undone.',
        'delete_yes'         => 'Yes, delete',
        'delete_no'          => 'No, cancel',
        'err_delete_csrf'    => 'Security error. Please try again.',
        'err_delete_generic' => 'Error deleting.',

        // ========== SESSION / RBAC ==========
        'session_expired'    => 'Your session has expired. Please login again.',
        'access_denied'      => 'Access denied. You do not have permission for this action.',
        'role_admin'         => 'Administrator',
        'role_operator'      => 'Operator',

        // ========== AUDIT ==========
        'audit_title'        => 'Security audit log',
        'nav_audit'          => 'Audit log',
        'nav_users'          => 'Users',
        'filter_event_label' => 'Event',
        'filter_all_events'  => 'All events',
        'filter_search_label'=> 'Search by user or IP',
        'filter_search_ph'   => 'User or IP',
        'filter_apply'       => 'Filter',
        'col_date'           => 'Date',
        'col_event'          => 'Event',
        'col_user'           => 'User',
        'col_ip'             => 'IP',
        'col_detail'         => 'Detail',
        'no_records'         => 'No audit records found.',
        'audit_result_count' => '%s records',
        'page_prev'          => '← Previous',
        'page_next'          => 'Next →',
        'page_info'          => 'Page %d of %d',
        'audit_load_error'   => 'Error loading the audit log.',

        // ========== USER MANAGEMENT ==========
        'user_management'    => 'User Management',
        'new_user'           => '+ New user',
        'col_username'       => 'Username',
        'col_role'           => 'Role',
        'col_email'          => 'Email',
        'col_created_at'     => 'Created at',
        'no_users'           => 'No users registered.',
        'user_create_title'  => 'Create user',
        'user_edit_title'    => 'Edit user',
        'user_create_header' => 'New user',
        'user_edit_header'   => 'Edit user',
        'form_username'      => 'Username',
        'form_email'         => 'Email address',
        'form_email_ph'      => 'user@example.com',
        'form_role'          => 'Role',
        'form_password'      => 'Password',
        'form_password_edit_hint' => 'Leave blank to keep unchanged',
        'err_invalid_username' => 'Invalid username (3-60 characters; letters, numbers, dashes, dots and underscores).',
        'err_invalid_email'  => 'Invalid email address.',
        'err_duplicate_username' => 'Username already in use.',
        'err_invalid_role'   => 'Invalid role.',
        'err_password_required' => 'Password is required when creating a user.',
        'err_password_weak'  => 'Password must be at least 8 characters, including one uppercase letter, one lowercase letter, one number and one symbol.',
        'err_user_not_found' => 'User not found.',
        'err_save_user'      => 'Error saving user.',
        'user_delete_title'  => 'Delete user',
        'user_delete_header' => 'Delete user',
        'user_delete_confirm'=> 'Delete user <strong>%s</strong>?',
        'err_delete_self'    => 'You cannot delete your own user.',
        'err_delete_last_admin' => 'Cannot delete the last administrator.',
        'err_demote_last_admin' => 'Cannot demote the last administrator.',
        'change_password_title' => 'Change password',
        'change_password_header' => 'Change password',
        'form_current_password' => 'Current password',
        'form_new_password' => 'New password',
        'form_confirm_password' => 'Confirm new password',
        'err_current_password' => 'Current password is incorrect.',
        'err_passwords_dont_match' => 'New passwords do not match.',
        'err_password_same_as_current' => 'New password cannot be the same as the current one.',
        'msg_password_changed' => 'Password updated successfully.',

        // ========== 2FA / LOGIN ==========
        'totp_code_label'        => '2FA Code',
        'totp_code_placeholder'  => '000000',
        'totp_code_help'         => 'Enter the 6-digit code from your authenticator app.',
        'err_2fa_invalid'        => 'Invalid two-factor authentication code.',
        'err_2fa_required'       => 'Enter the two-factor authentication code.',
        '2fa_title'              => 'Two-factor authentication',
        '2fa_status_active'      => '2FA active',
        '2fa_status_inactive'    => '2FA inactive',
        '2fa_secret_label'       => 'TOTP secret',
        '2fa_qr_uri_label'       => 'URI for authenticator app',
        '2fa_verify_label'       => 'Verification code',
        '2fa_activate_btn'       => 'Activate 2FA',
        '2fa_deactivate_btn'     => 'Deactivate 2FA',
        '2fa_instructions'       => 'Scan the QR code with your authenticator app or enter the secret manually. Then type the generated 6-digit code to verify.',
        '2fa_warning_save'       => 'Save this secret in a safe place. If you lose it, contact the administrator.',
        '2fa_activated_ok'       => '2FA activated successfully.',
        '2fa_deactivated_ok'     => '2FA deactivated successfully.',
        '2fa_invalid_code'       => 'Invalid verification code. Please try again.',
        '2fa_activation_error'   => 'Error activating 2FA.',
        '2fa_deactivation_error' => 'Error deactivating 2FA.',
    ],
];

// --- Funciones auxiliares ---

/**
 * Obtiene el idioma actual desde cookie, sesión o parámetro URL
 * Prioridad: $_GET['lang'] > $_COOKIE['idioma'] > 'es'
 */
function obtener_idioma(): string
{
    // 1. Parámetro URL para cambio manual: ?lang=es o ?lang=en
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['es', 'en'], true)) {
        $lang = $_GET['lang'];
        setcookie('idioma', $lang, time() + 365 * 24 * 60 * 60, '/', '', false, true);
        $_SESSION['idioma'] = $lang;
        return $lang;
    }

    // 2. Cookie guardada
    if (isset($_COOKIE['idioma']) && in_array($_COOKIE['idioma'], ['es', 'en'], true)) {
        $_SESSION['idioma'] = $_COOKIE['idioma'];
        return $_COOKIE['idioma'];
    }

    // 3. Sesión
    if (isset($_SESSION['idioma']) && in_array($_SESSION['idioma'], ['es', 'en'], true)) {
        return $_SESSION['idioma'];
    }

    // 4. Por defecto español
    return 'es';
}

/**
 * Retorna array de traducciones para el idioma actual
 */
function t(string $idioma = null): array
{
    global $traducciones;
    $idioma = $idioma ?? obtener_idioma();
    return $traducciones[$idioma] ?? $traducciones['es'];
}

/**
 * Traduce una clave específica
 */
function __(string $key, string $idioma = null): string
{
    $t = t($idioma);
    return $t[$key] ?? $key;
}

/**
 * Traduce con sprintf (para placeholders como %s)
 */
function __f(string $key, ...$args): string
{
    $str = __($key);
    if ($args) {
        return vsprintf($str, $args);
    }
    return $str;
}

/**
 * Genera enlaces de cambio de idioma
 */
function language_switcher(string $current_file = ''): string
{
    $current_lang = obtener_idioma();
    $other_lang = $current_lang === 'es' ? 'en' : 'es';
    $lang_name = $current_lang === 'es' ? 'English' : 'Español';

    // Construir URL actual con parámetro lang (script sin PATH_INFO, seguro)
    $url = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    $query = $_SERVER['QUERY_STRING'] ?? '';
    parse_str($query, $params);
    $params['lang'] = $other_lang;
    $new_query = http_build_query($params);

    return '<a href="' . h($url) . '?' . h($new_query) . '" class="lang-switch" title="Cambiar a ' . $lang_name . '">'
        . ($current_lang === 'es' ? '🇺🇸 EN' : '🇪🇸 ES')
        . '</a>';
}

/**
 * Devuelve el código de idioma HTML (para <html lang="">)
 */
function html_lang(): string
{
    return obtener_idioma();
}

/**
 * Devuelve el nombre del idioma actual
 */
function current_language_name(): string
{
    return obtener_idioma() === 'es' ? 'Español' : 'English';
}