<?php

class PaginationHelper {
    
    /**
     * Calcula la paginación
     */
    public static function paginate($totalItems, $currentPage = 1, $itemsPerPage = 10) {
        $totalPages = ceil($totalItems / $itemsPerPage);
        $currentPage = max(1, min($currentPage, $totalPages));
        $offset = ($currentPage - 1) * $itemsPerPage;
        
        return [
            'total_items' => $totalItems,
            'items_per_page' => $itemsPerPage,
            'current_page' => $currentPage,
            'total_pages' => $totalPages,
            'offset' => $offset,
            'has_previous' => $currentPage > 1,
            'has_next' => $currentPage < $totalPages,
            'previous_page' => max(1, $currentPage - 1),
            'next_page' => min($totalPages, $currentPage + 1)
        ];
    }
    
    /**
     * Genera HTML para los controles de paginación
     */
    public static function renderPaginationControls($pagination, $baseUrl = '', $additionalParams = []) {
        if ($pagination['total_pages'] <= 1) {
            return '';
        }
        
        $html = '<div class="pagination-container">';
        $html .= '<div class="pagination-info">';
        $html .= 'Mostrando ' . (($pagination['current_page'] - 1) * $pagination['items_per_page'] + 1);
        $html .= ' - ' . min($pagination['current_page'] * $pagination['items_per_page'], $pagination['total_items']);
        $html .= ' de ' . $pagination['total_items'] . ' registros';
        $html .= '</div>';
        
        $html .= '<div class="pagination-controls">';
        
        // Botón anterior
        if ($pagination['has_previous']) {
            $url = self::buildUrl($baseUrl, array_merge($additionalParams, ['page' => $pagination['previous_page']]));
            $html .= '<a href="' . $url . '" class="pagination-btn pagination-prev">‹ Anterior</a>';
        } else {
            $html .= '<span class="pagination-btn pagination-disabled">‹ Anterior</span>';
        }
        
        // Números de página
        $startPage = max(1, $pagination['current_page'] - 2);
        $endPage = min($pagination['total_pages'], $pagination['current_page'] + 2);
        
        if ($startPage > 1) {
            $url = self::buildUrl($baseUrl, array_merge($additionalParams, ['page' => 1]));
            $html .= '<a href="' . $url . '" class="pagination-btn">1</a>';
            if ($startPage > 2) {
                $html .= '<span class="pagination-ellipsis">...</span>';
            }
        }
        
        for ($i = $startPage; $i <= $endPage; $i++) {
            if ($i == $pagination['current_page']) {
                $html .= '<span class="pagination-btn pagination-current">' . $i . '</span>';
            } else {
                $url = self::buildUrl($baseUrl, array_merge($additionalParams, ['page' => $i]));
                $html .= '<a href="' . $url . '" class="pagination-btn">' . $i . '</a>';
            }
        }
        
        if ($endPage < $pagination['total_pages']) {
            if ($endPage < $pagination['total_pages'] - 1) {
                $html .= '<span class="pagination-ellipsis">...</span>';
            }
            $url = self::buildUrl($baseUrl, array_merge($additionalParams, ['page' => $pagination['total_pages']]));
            $html .= '<a href="' . $url . '" class="pagination-btn">' . $pagination['total_pages'] . '</a>';
        }
        
        // Botón siguiente
        if ($pagination['has_next']) {
            $url = self::buildUrl($baseUrl, array_merge($additionalParams, ['page' => $pagination['next_page']]));
            $html .= '<a href="' . $url . '" class="pagination-btn pagination-next">Siguiente ›</a>';
        } else {
            $html .= '<span class="pagination-btn pagination-disabled">Siguiente ›</span>';
        }
        
        $html .= '</div></div>';
        
        return $html;
    }
    
    /**
     * Genera CSS para la paginación
     */
    public static function getPaginationCSS() {
        return '
        <style>
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        
        .pagination-info {
            color: #6c757d;
            font-size: 14px;
            font-weight: 500;
        }
        
        .pagination-controls {
            display: flex;
            gap: 5px;
            align-items: center;
        }
        
        .pagination-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 12px;
            margin: 0 2px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            color: #495057;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            transition: all 0.2s ease;
            min-width: 35px;
            height: 35px;
        }
        
        .pagination-btn:hover:not(.pagination-disabled):not(.pagination-current) {
            color: #0056b3;
            background: #e9ecef;
            border-color: #adb5bd;
            transform: translateY(-1px);
        }
        
        .pagination-current {
            color: white;
            background: #007bff;
            border-color: #007bff;
            font-weight: 600;
        }
        
        .pagination-disabled {
            color: #adb5bd;
            background: #f8f9fa;
            border-color: #dee2e6;
            cursor: not-allowed;
        }
        
        .pagination-prev,
        .pagination-next {
            padding: 8px 15px;
            font-weight: 600;
        }
        
        .pagination-ellipsis {
            padding: 8px 4px;
            color: #6c757d;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .pagination-container {
                flex-direction: column;
                gap: 15px;
            }
            
            .pagination-controls {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .pagination-btn {
                padding: 6px 10px;
                font-size: 12px;
                min-width: 30px;
                height: 30px;
            }
        }
        </style>';
    }
    
    /**
     * Construye URL con parámetros
     */
    private static function buildUrl($baseUrl, $params) {
        if (empty($baseUrl)) {
            $baseUrl = $_SERVER['PHP_SELF'];
        }
        
        if (empty($params)) {
            return $baseUrl;
        }
        
        return $baseUrl . '?' . http_build_query($params);
    }
    
    /**
     * Obtiene parámetros de búsqueda de la URL actual
     */
    public static function getCurrentParams($excludeKeys = ['page']) {
        $params = [];
        foreach ($_GET as $key => $value) {
            if (!in_array($key, $excludeKeys) && !empty($value)) {
                $params[$key] = $value;
            }
        }
        return $params;
    }
}
