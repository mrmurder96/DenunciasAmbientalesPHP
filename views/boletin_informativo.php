<?php
// Procesa la suscripción al boletín informativo y envía correo de bienvenida
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}
require_once BASE_PATH . 'controllers/CorreoController.php';

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['boletin_email'])) {
    $email = trim($_POST['boletin_email']);
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Enviar correo de bienvenida usando CorreoController
        $correoController = new CorreoController();
        $enviado = $correoController->enviarBoletinBienvenida($email);
        if ($enviado) {
            $mensaje = '<div class="bg-green-100 text-green-800 px-4 py-2 rounded mb-4">¡Gracias por suscribirte! Revisa tu correo para más información.</div>';
        } else {
            $mensaje = '<div class="bg-red-100 text-red-800 px-4 py-2 rounded mb-4">No se pudo enviar el correo. Intenta nuevamente.</div>';
        }
    } else {
        $mensaje = '<div class="bg-yellow-100 text-yellow-800 px-4 py-2 rounded mb-4">Correo electrónico inválido.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boletín Informativo SIGMAEC</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../public/CSS/main.css">
</head>
<body class="bg-gray-50 min-h-screen flex flex-col justify-center items-center">
    <div class="max-w-md w-full bg-white rounded-lg shadow-lg p-8 mt-10">
        <div class="flex items-center space-x-2 mb-6">
            <img src="../public/IMG/logosinfondo.png" alt="SIGMAEC Logo" class="h-10 w-10 object-contain" />
            <span class="text-2xl font-bold text-color3">SIGMAEC</span>
        </div>
        <h1 class="text-3xl font-bold mb-4 text-color3 text-center">Boletín Informativo</h1>
        <p class="text-gray-600 mb-6 text-center">Suscríbete para recibir noticias, consejos y actualizaciones sobre la protección ambiental en Ecuador.</p>
        <?php echo $mensaje; ?>
        <form method="POST" class="space-y-4">
            <div>
                <label for="boletin_email" class="block text-gray-700 font-semibold mb-2">Tu correo electrónico</label>
                <input type="email" name="boletin_email" id="boletin_email" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-color3 text-gray-800" placeholder="ejemplo@correo.com">
            </div>
            <button type="submit" class="w-full bg-color1 hover:bg-color2 text-white font-bold py-2 px-4 rounded-lg transition-colors">Suscribirme</button>
        </form>
        <div class="mt-6 text-center text-gray-400 text-sm">
            <span>Al suscribirte aceptas nuestra <a href="#" class="underline text-color3">política de privacidad</a>.</span>
        </div>
    </div>
</body>
</html>
