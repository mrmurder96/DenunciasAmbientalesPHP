<?php
/**
 * API pública para obtener categorías y subcategorías
 * GET /api/v1/public/categorias
 */

require_once __DIR__ . '/../../ApiResponse.php';
require_once __DIR__ . '/../../../controllers/CategoriasDenunciasController.php';
require_once __DIR__ . '/../../../controllers/SubcategoriasDenunciasController.php';

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Validar método
ApiResponse::validateMethod(['GET']);

try {
    $categoriasController = new CategoriasDenunciasController();
    $subcategoriasController = new SubcategoriasDenunciasController();
    
    $categorias = $categoriasController->index();
    $subcategorias = $subcategoriasController->index();
    
    // Agrupar subcategorías por categoría
    $categoriasFormateadas = [];
    
    foreach ($categorias as $categoria) {
        $subcategoriasCategoria = array_filter($subcategorias, function($sub) use ($categoria) {
            return $sub['idCategoria'] == $categoria['idCategoria'];
        });
        
        $categoriasFormateadas[] = [
            'id' => $categoria['idCategoria'],
            'nombre' => $categoria['nombreCategoria'],
            'subcategorias' => array_map(function($sub) {
                return [
                    'id' => $sub['idSubcategoria'],
                    'nombre' => $sub['nombreSubcategoria']
                ];
            }, array_values($subcategoriasCategoria))
        ];
    }
    
    ApiResponse::success($categoriasFormateadas, 'Categorías obtenidas exitosamente');
    
} catch (Exception $e) {
    error_log('Error en categorías API: ' . $e->getMessage());
    ApiResponse::error('Error interno del servidor', 500);
}
