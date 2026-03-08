<?php
define('BASE_PATH', dirname(__DIR__) . '/');
$pageTitle = 'Generar Código QR';
ob_start();

require_once BASE_PATH . 'controllers/LoginController.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar que el usuario esté logueado
$usuario = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
if (!$usuario) {
    header('Location: login.php');
    exit;
}

$loginController = new LoginController();
$mensaje = '';
$qrData = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generar_qr'])) {
    $result = $loginController->generateQRCode($usuario['idUsuario']);
    if (isset($result['success'])) {
        $qrData = $result;
        $mensaje = '<div class="alert alert-success">Código QR generado exitosamente. Válido hasta: ' . date('d/m/Y H:i', strtotime($result['expiracion'])) . '</div>';
    } else {
        $mensaje = '<div class="alert alert-danger">Error: ' . $result['error'] . '</div>';
    }
}
?>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-md mx-auto bg-white rounded-lg shadow-md p-6">
        <h2 class="text-2xl font-bold text-center text-gray-800 mb-6">Generar Código QR de Acceso</h2>
        
        <div class="text-center mb-6">
            <div class="bg-gray-100 rounded-lg p-4 mb-4">
                <h3 class="font-semibold text-gray-700">Usuario:</h3>
                <p class="text-lg text-gray-900"><?php echo htmlspecialchars($usuario['nombres'] . ' ' . $usuario['apellidos']); ?></p>
                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($usuario['nombreUsuario']); ?></p>
            </div>
        </div>

        <?php if ($mensaje): ?>
            <?php echo $mensaje; ?>
        <?php endif; ?>

        <?php if ($qrData): ?>
            <div class="text-center mb-6">
                <div class="bg-white border-2 border-gray-300 rounded-lg p-4 inline-block">
                    <div id="qrcode" class="mx-auto"></div>
                </div>
                <div class="mt-4 p-3 bg-blue-50 rounded-lg">
                    <p class="text-sm text-blue-700">
                        <strong>Código:</strong> <span class="font-mono text-xs"><?php echo htmlspecialchars($qrData['codigo']); ?></span>
                    </p>
                    <p class="text-sm text-blue-700 mt-1">
                        <strong>Expira:</strong> <?php echo date('d/m/Y H:i', strtotime($qrData['expiracion'])); ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" class="text-center">
            <button type="submit" name="generar_qr" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg">
                <?php echo $qrData ? 'Generar Nuevo QR' : 'Generar Código QR'; ?>
            </button>
        </form>

        <div class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
            <h4 class="font-semibold text-yellow-800 mb-2">📝 Instrucciones:</h4>
            <ul class="text-sm text-yellow-700 space-y-1">
                <li>• El código QR es válido por 30 minutos</li>
                <li>• Solo se puede usar una vez</li>
                <li>• Escanea o copia el código en la pantalla de login</li>
                <li>• Genera un nuevo código si el actual expiró</li>
            </ul>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
<script>
<?php if ($qrData): ?>
    // Generar el código QR visual
    QRCode.toCanvas(document.getElementById('qrcode'), '<?php echo $qrData['codigo']; ?>', {
        width: 200,
        height: 200,
        colorDark: '#000000',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.M
    }, function (error) {
        if (error) console.error(error);
        console.log('QR code generated successfully!');
    });
<?php endif; ?>
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>

