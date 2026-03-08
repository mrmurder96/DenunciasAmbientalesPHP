<?php
// Utilidad para verificar permisos de usuario en el sistema
require_once __DIR__ . '/../controllers/PermisosRolMenuController.php';
require_once __DIR__ . '/../controllers/MenuController.php';

class PermissionsHelper {
    private static $permisosController;
    private static $menuController;
    
    // Mapeo de archivos PHP a nombres de menú en la base de datos
    private static $fileMenuMap = [
        'Dashboard.php' => 'Dashboard',
        'Usuarios.php' => 'Usuarios',
        'agregar_usuario.php' => 'Crear Usuario',
        'editar_usuario.php' => 'Usuarios',
        'categorias.php' => 'Categoria Denuncias',
        'roles.php' => 'Roles',
        'denunciantes.php' => 'Denunciantes',
        'menus.php' => 'Menu',
        'subcategorias.php' => 'Sub Categorias Denuncia',
        'seguimiento_denuncia.php' => 'Seguimiento Denuncias',
        'registrar_denuncias.php' => 'Registrar Denuncia',
        'consultar_denuncias.php' => 'Consultar Denuncias',
        'consulta_denuncia.php' => 'Consultar Denuncias',
        'editar_denuncia.php' => 'Consultar Denuncias',
        'denuncia_main.php' => 'Denuncias',
        'mapa_registro.php' => 'Mapa de Denuncias',
        'mapa_integrado.php' => 'Mapa de Denuncias',
        'reportes.php' => 'Reportes',
        'evidencias.php' => 'Seguimiento Denuncias',
        'registrar_evidencias.php' => 'Seguimiento Denuncias',
        'evidencias_log.php' => 'Seguimiento Denuncias',
        'perfil_admin.php' => 'Dashboard',
        'perfil_usuario.php' => 'Dashboard',
        'perfil_general.php' => 'Dashboard',
        'permisos.php' => 'Roles',
        'cambiar_contrasena.php' => 'Dashboard',
        'Main.php' => 'Dashboard'
    ];
    
    public static function init() {
        if (!self::$permisosController) {
            self::$permisosController = new PermisosRolMenuController();
        }
        if (!self::$menuController) {
            self::$menuController = new MenuController();
        }
    }
    
    /**
     * Verifica si el usuario actual tiene permiso para realizar una acción específica
     * @param string $nombreMenu - Nombre del menú (ej: 'Usuarios', 'Dashboard') o archivo PHP
     * @param string $accion - Acción a verificar ('crear', 'leer', 'actualizar', 'eliminar')
     * @return bool
     */
    public static function checkPermission($nombreMenu, $accion) {
        if (!isset($_SESSION['usuario']['idRol'])) {
            return false;
        }
        
        self::init();
        $idRol = $_SESSION['usuario']['idRol'];
        
        // Si es un archivo PHP, convertir a nombre de menú
        if (str_ends_with($nombreMenu, '.php')) {
            $nombreMenu = self::$fileMenuMap[$nombreMenu] ?? $nombreMenu;
        }
        
        // Obtener ID del menú por su nombre
        $idMenu = self::getMenuIdByName($nombreMenu);
        if (!$idMenu) {
            return false;
        }
        
        return self::$permisosController->verificarPermiso($idRol, $idMenu, $accion);
    }
    
    /**
     * Obtiene el ID del menú por su nombre
     * @param string $nombreMenu
     * @return int|null
     */
    private static function getMenuIdByName($nombreMenu) {
        self::init();
        $menus = self::$menuController->index();
        
        foreach ($menus as $menu) {
            if ($menu['nombreMenu'] === $nombreMenu) {
                return $menu['idMenu'];
            }
        }
        
        return null;
    }
    
    /**
     * Verifica si el usuario es administrador
     * @return bool
     */
    public static function isAdmin() {
        return isset($_SESSION['usuario']['idRol']) && $_SESSION['usuario']['idRol'] == 1;
    }
    
    /**
     * Obtiene todos los permisos del usuario actual
     * @return array
     */
    public static function getUserPermissions() {
        if (!isset($_SESSION['usuario']['idRol'])) {
            return [];
        }
        
        self::init();
        return self::$permisosController->getUserPermissions($_SESSION['usuario']['idRol']);
    }
    
    /**
     * Verifica si el usuario puede acceder a una vista específica
     * @param string $nombreMenu
     * @return bool
     */
    public static function canAccessView($nombreMenu) {
        return self::checkPermission($nombreMenu, 'leer');
    }
    
    /**
     * Middleware para proteger vistas - redirige si no tiene permisos
     * @param string $nombreMenu
     * @param string $redirectUrl
     */
    public static function requirePermission($nombreMenu, $redirectUrl = 'login.php') {
        if (!self::canAccessView($nombreMenu)) {
            // Verificar si ya se enviaron headers/output
            if (!headers_sent()) {
                header("Location: $redirectUrl");
                exit();
            } else {
                // Si ya hay output, usar JavaScript para redirigir
                echo "<script>window.location.href = '$redirectUrl';</script>";
                exit();
            }
        }
    }
    
    /**
     * Verifica permisos automáticamente basado en el archivo actual
     * Se puede llamar desde Master.php para proteger todas las vistas
     */
    public static function autoCheckCurrentFile() {
        $currentFile = basename($_SERVER['PHP_SELF']);
        
        // Archivos públicos que no requieren verificación de permisos
        $publicFiles = ['login.php', 'recupera_contrasena.php', 'contacto_main.php', 'mapa_integrado.php'];
        
        // Archivos que requieren autenticación pero no permisos específicos de menú
        $authOnlyFiles = ['Dashboard.php', 'Main.php', 'perfil_admin.php', 'perfil_general.php', 'perfil_usuario.php'];
        
        if (in_array($currentFile, $publicFiles)) {
            // No hacer nada para archivos públicos
            return;
        } elseif (in_array($currentFile, $authOnlyFiles)) {
            // Solo verificar que esté logueado
            if (!isset($_SESSION['usuario'])) {
                if (!headers_sent()) {
                    header("Location: login.php");
                    exit();
                } else {
                    echo "<script>window.location.href = 'login.php';</script>";
                    exit();
                }
            }
        } else {
            // Verificar permisos específicos del menú
            // Convertir nombre de archivo a nombre de menú
            if (isset(self::$fileMenuMap[$currentFile])) {
                $menuName = self::$fileMenuMap[$currentFile];
                self::requirePermission($menuName, 'login.php');
            } else {
                // Si el archivo no está en el mapa, requerir login por seguridad
                if (!isset($_SESSION['usuario'])) {
                    if (!headers_sent()) {
                        header("Location: login.php");
                        exit();
                    } else {
                        echo "<script>window.location.href = 'login.php';</script>";
                        exit();
                    }
                }
            }
        }
    }
    
    /**
     * Genera elementos HTML condicionalmente basado en permisos
     * @param string $nombreMenu
     * @param string $accion
     * @param string $html
     * @return string
     */
    public static function renderIfAllowed($nombreMenu, $accion, $html) {
        if (self::checkPermission($nombreMenu, $accion)) {
            return $html;
        }
        return '';
    }
}
