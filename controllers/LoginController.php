<?php
require_once __DIR__ . '/../models/Usuarios.php';
session_start();

class LoginController {
    private $model;
    
    public function __construct() {
        $this->model = new Usuarios();
    }
    
    public function login($usuario, $contrasena) {
        // Validación de entrada
        if (empty($usuario) || empty($contrasena)) {
            return ['error' => 'Usuario y contraseña son requeridos'];
        }
        
        $user = $this->model->getByUsername($usuario);
        if (!$user) return ['error' => 'Usuario no encontrado'];
        
        // Estado B = Bloqueado, I = Inactivo
        if ($user['estado'] === 'B') return ['error' => 'Usuario bloqueado por intentos fallidos'];
        if ($user['estado'] === 'I') return ['error' => 'Usuario inactivo'];
        
        if (!isset($_SESSION['intentos'])) $_SESSION['intentos'] = [];
        if (!isset($_SESSION['intentos'][$usuario])) $_SESSION['intentos'][$usuario] = 0;
        
        if ($_SESSION['intentos'][$usuario] >= 3) {
            $this->model->update($user['idUsuario'], ['estado' => 'B']);
            return ['error' => 'Usuario bloqueado por intentos fallidos'];
        }
        
        if (password_verify($contrasena, $user['contrasena'])) {
            $_SESSION['usuario'] = $user;
            $_SESSION['intentos'][$usuario] = 0;
            
            // Si primerInicioSesion es 1, forzar cambio de contraseña
            if (isset($user['primerInicioSesion']) && $user['primerInicioSesion']) {
                return ['change_password' => true, 'idUsuario' => $user['idUsuario']];
            }
            
            // Estado A = Activo
            if ($user['estado'] === 'A') {
                return ['success' => true];
            }
            return ['error' => 'Estado de usuario no válido'];
        } else {
            $_SESSION['intentos'][$usuario]++;
            if ($_SESSION['intentos'][$usuario] >= 3) {
                $this->model->update($user['idUsuario'], ['estado' => 'B']);
                return ['error' => 'Usuario bloqueado por intentos fallidos'];
            }
            return ['error' => 'Contraseña incorrecta'];
        }
    }
    
    public function logout() {
        session_destroy();
    }
}
