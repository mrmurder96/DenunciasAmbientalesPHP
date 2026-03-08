<?php
require_once __DIR__ . '/../models/PermisosRolMenu.php';
class MenuHelper {
    public static function getMenusByRol($idRol) {
        $permisoModel = new PermisosRolMenu();
        $permisos = $permisoModel->getUserPermissions($idRol);
        $menusPermitidos = [];
        foreach ($permisos as $permiso) {
            $menusPermitidos[] = [
                'idMenu' => $permiso['idMenu'],
                'nombreMenu' => $permiso['nombreMenu'],
                'puedeCrear' => $permiso['puedeCrear'],
                'puedeLeer' => $permiso['puedeLeer'],
                'puedeActualizar' => $permiso['puedeActualizar'],
                'puedeEliminar' => $permiso['puedeEliminar'],
            ];
        }
        return $menusPermitidos;
    }
}
