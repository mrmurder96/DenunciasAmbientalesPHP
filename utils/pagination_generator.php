<?php
/**
 * Script para implementar paginación automáticamente en múltiples vistas
 * Genera el código necesario para cada vista
 */

class PaginationGenerator {
    
    public static function generateControllerMethods($modelName) {
        return "
    /**
     * Obtiene registros paginados
     */
    public function getPaginated(\$limit = 10, \$offset = 0, \$search = null) {
        return \$this->model->getAllPaginated(\$limit, \$offset, \$search);
    }
    
    /**
     * Obtiene el total de registros
     */
    public function getTotalCount(\$search = null) {
        return \$this->model->getTotalCount(\$search);
    }";
    }
    
    public static function generateModelMethods($tableName, $searchFields) {
        $searchConditions = [];
        foreach ($searchFields as $field) {
            $searchConditions[] = "'{$field}[~]' => \$search";
        }
        $searchConditionsStr = implode(",\n                ", $searchConditions);
        
        return "
    /**
     * Obtiene registros con paginación
     */
    public function getAllPaginated(\$limit = 10, \$offset = 0, \$search = null) {
        \$where = ['estado[!]' => 'D'];
        
        if (!empty(\$search)) {
            \$where['OR'] = [
                {$searchConditionsStr}
            ];
        }
        
        return \$this->db->select('{$tableName}', '*', [
            'AND' => \$where,
            'ORDER' => ['fechaRegistro' => 'DESC'],
            'LIMIT' => [\$offset, \$limit]
        ]);
    }
    
    /**
     * Cuenta total de registros
     */
    public function getTotalCount(\$search = null) {
        \$where = ['estado[!]' => 'D'];
        
        if (!empty(\$search)) {
            \$where['OR'] = [
                {$searchConditionsStr}
            ];
        }
        
        return \$this->db->count('{$tableName}', ['AND' => \$where]);
    }";
    }
    
    public static function generateViewPaginationCode($controllerVar, $searchPlaceholder) {
        return "
// Paginación
require_once BASE_PATH . 'utils/PaginationHelper.php';

\$page = isset(\$_GET['page']) ? max(1, intval(\$_GET['page'])) : 1;
\$search = isset(\$_GET['search']) ? trim(\$_GET['search']) : '';
\$itemsPerPage = 10;

\$totalItems = {$controllerVar}->getTotalCount(\$search);
\$pagination = PaginationHelper::paginate(\$totalItems, \$page, \$itemsPerPage);

// Reemplazar la línea que obtiene todos los registros con:
// \$records = {$controllerVar}->getPaginated(\$itemsPerPage, \$pagination['offset'], \$search);";
    }
    
    public static function generateSearchForm($searchPlaceholder) {
        return "
<!-- Barra de búsqueda -->
<div class=\"search-container\" style=\"margin: 20px 0;\">
    <form method=\"GET\" style=\"display: flex; gap: 10px; align-items: center;\">
        <input type=\"text\" 
               name=\"search\" 
               value=\"<?php echo htmlspecialchars(\$search); ?>\" 
               placeholder=\"{$searchPlaceholder}\"
               style=\"flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 5px;\">
        <button type=\"submit\" class=\"btn-search\" style=\"padding: 10px 15px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;\">
            <i class=\"fas fa-search\"></i> Buscar
        </button>
        <?php if (!empty(\$search)): ?>
            <a href=\"<?php echo basename(\$_SERVER['PHP_SELF']); ?>\" style=\"padding: 10px 15px; background: #6c757d; color: white; border: none; border-radius: 5px; text-decoration: none;\">
                <i class=\"fas fa-times\"></i> Limpiar
            </a>
        <?php endif; ?>
    </form>
</div>";
    }
    
    public static function generatePaginationControls() {
        return "
<?php 
// Incluir CSS de paginación
echo PaginationHelper::getPaginationCSS();

// Mostrar controles de paginación
\$paginationParams = PaginationHelper::getCurrentParams();
echo PaginationHelper::renderPaginationControls(\$pagination, basename(\$_SERVER['PHP_SELF']), \$paginationParams);
?>";
    }
}

// Configuración de vistas para implementar paginación
$views = [
    'roles.php' => [
        'model' => 'Roles',
        'controller' => '$rolesController', 
        'table' => 'roles',
        'search_fields' => ['nombreRol', 'descripcion'],
        'search_placeholder' => 'Buscar por nombre o descripción del rol...'
    ],
    'permisos.php' => [
        'model' => 'PermisosRolMenu', 
        'controller' => '$permisosController',
        'table' => 'permisosrolmenu',
        'search_fields' => ['nombrePermiso'],
        'search_placeholder' => 'Buscar permisos...'
    ],
    'subcategorias.php' => [
        'model' => 'SubcategoriasDenuncias',
        'controller' => '$controller', 
        'table' => 'subcategoriasdenuncias',
        'search_fields' => ['nombreSubcategoria', 'descripcion'],
        'search_placeholder' => 'Buscar por nombre o descripción...'
    ],
    'categorias.php' => [
        'model' => 'CategoriasDenuncias',
        'controller' => '$categoriasController',
        'table' => 'categoriasdenuncias', 
        'search_fields' => ['nombreCategoria', 'descripcion'],
        'search_placeholder' => 'Buscar por nombre o descripción...'
    ]
];

echo "=== CÓDIGO PARA IMPLEMENTAR PAGINACIÓN ===\n\n";

foreach ($views as $viewFile => $config) {
    echo "=== {$viewFile} ===\n";
    echo "1. CÓDIGO PARA EL MODELO ({$config['model']}.php):\n";
    echo PaginationGenerator::generateModelMethods($config['table'], $config['search_fields']);
    echo "\n\n2. CÓDIGO PARA EL CONTROLADOR:\n";
    echo PaginationGenerator::generateControllerMethods($config['model']);
    echo "\n\n3. CÓDIGO PARA LA VISTA - PAGINACIÓN:\n";
    echo PaginationGenerator::generateViewPaginationCode($config['controller'], $config['search_placeholder']);
    echo "\n\n4. CÓDIGO PARA LA VISTA - BARRA DE BÚSQUEDA:\n";
    echo PaginationGenerator::generateSearchForm($config['search_placeholder']);
    echo "\n\n5. CÓDIGO PARA LA VISTA - CONTROLES DE PAGINACIÓN:\n";
    echo PaginationGenerator::generatePaginationControls();
    echo "\n\n" . str_repeat("=", 80) . "\n\n";
}
?>
