<?php
session_start();
require_once __DIR__ . '/../utils/db.php';

// Verificar que el usuario esté autenticado
if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

try {
    // Obtener rutas y menús activos y ordenados
    $routes = require __DIR__ . '/../utils/routes.php';
    $db = getDB();
    $menus = $db->select('menu', '*', [
        'estado' => 'A',
        'ORDER' => ['idMenuPadre' => 'ASC', 'ordenVisualizacion' => 'ASC']
    ]);
    
    // Obtener la ruta actual para marcar el menú activo
    $currentPath = $_SERVER['HTTP_REFERER'] ?? $_SERVER['PHP_SELF'];
    
    // Función para renderizar el menú jerárquico
    function renderMenuHTML($menus, $routes, $parentId = null, $currentPath = null, &$foundActive = false, $isTopLevel = true) {
        $html = '';
        
        foreach ($menus as $menu) {
            if ($menu['idMenuPadre'] == $parentId) {
                $hasChildren = false;
                foreach ($menus as $submenu) {
                    if ($submenu['idMenuPadre'] == $menu['idMenu']) {
                        $hasChildren = true;
                        break;
                    }
                }
                
                $href = $routes[$menu['nombreMenu']] ?? null;
                $liClass = $hasChildren ? 'sidebar-item has-dropdown' : 'sidebar-item';
                $nombreMenu = htmlspecialchars($menu['nombreMenu']);
                $nombreMenuFixed = mb_strimwidth($nombreMenu, 0, 30, '');
                $nombreMenuFixed = str_pad($nombreMenuFixed, 30, ' ');

                // Detectar si este menú o alguno de sus hijos es activo
                $isActive = false;
                $childFoundActive = false;
                
                if ($hasChildren) {
                    $submenuHtml = renderMenuHTML($menus, $routes, $menu['idMenu'], $currentPath, $childFoundActive, false);
                } else {
                    $submenuHtml = '';
                }
                
                if ($isTopLevel) {
                    if (($href && strpos($currentPath, $href) !== false) || $childFoundActive) {
                        $isActive = true;
                        $foundActive = true;
                    }
                } else {
                    if ($href && strpos($currentPath, $href) !== false) {
                        $foundActive = true;
                    }
                }

                $liClass .= $isActive ? ' active' : '';
                
                $html .= '<li class="' . $liClass . '">';
                
                if ($href) {
                    $html .= '<a href="' . $href . '"' . ($isActive && $isTopLevel ? ' class="active"' : '') . '><span class="menu-text-fixed">' . $nombreMenuFixed . '</span></a>';
                } else {
                    $html .= '<span class="dropdown-toggle' . ($isActive && $isTopLevel ? ' active' : '') . '"><span class="menu-text-fixed">' . $nombreMenuFixed . '</span>';
                    if ($hasChildren) $html .= '<i class="fas fa-chevron-down menu-arrow"></i>';
                    $html .= '</span>';
                }
                
                if ($hasChildren) {
                    $html .= '<ul class="submenu">' . $submenuHtml . '</ul>';
                }
                
                $html .= '</li>';
            }
        }
        
        return $html;
    }
    
    $menuHTML = renderMenuHTML($menus, $routes, null, $currentPath);
    
    echo json_encode([
        'success' => true,
        'menu_html' => $menuHTML,
        'message' => 'Menú actualizado correctamente'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Error al cargar el menú: ' . $e->getMessage()
    ]);
}
?>
