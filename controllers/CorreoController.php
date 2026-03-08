<?php
// Manejo tradicional del formulario de boletín
if (isset($_POST['enviar_boletin']) && isset($_POST['boletin_email'])) {
  require_once __DIR__ . '/../vendor/autoload.php';
  $correo = trim($_POST['boletin_email']);
  $controller = new CorreoController();
  $ok = false;
  if (filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $ok = $controller->enviarBoletinBienvenida($correo);
  }
  if ($ok) {
    header('Location: ../views/Main.php?boletin=ok');
  } else {
    header('Location: ../views/Main.php?boletin=error');
  }
  exit;
}

// Manejo del formulario de contacto
if (isset($_POST['enviar_contacto'])) {
  require_once __DIR__ . '/../vendor/autoload.php';
  $nombre = trim($_POST['nombre'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $telefono = trim($_POST['telefono'] ?? '');
  $asunto = trim($_POST['asunto'] ?? '');
  $mensaje = trim($_POST['mensaje'] ?? '');
  $acepto = isset($_POST['acepto']);
  $controller = new CorreoController();
  $adminEmail = 'mrganja96@hotmail.com';
  $ok = false;
  if ($acepto && $nombre && $email && $asunto && $mensaje && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $subject = "Nuevo mensaje de contacto: $asunto";
    $html = "<h2>Nuevo mensaje de contacto desde SIGMAEC</h2>"
      . "<p><b>Nombre:</b> $nombre</p>"
      . "<p><b>Email:</b> $email</p>"
      . "<p><b>Teléfono:</b> $telefono</p>"
      . "<p><b>Asunto:</b> $asunto</p>"
      . "<p><b>Mensaje:</b><br>" . nl2br(htmlspecialchars($mensaje)) . "</p>"
      . "<p><b>Política de privacidad aceptada:</b> " . ($acepto ? 'Sí' : 'No') . "</p>";
    $ok = $controller->sendEmail($adminEmail, $subject, $html);
  }
  if ($ok) {
    header('Location: ../views/contacto_main.php?contacto=ok');
  } else {
    header('Location: ../views/contacto_main.php?contacto=error');
  }
  exit;
}
require_once __DIR__ . '/../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class CorreoController {
    // Plantilla profesional para boletín informativo
    public function getBoletinTemplate($correo) {
        $logoUrl = 'cid:logo_boletin';
        $sistema = 'SIGMAEC';
        $anio = date('Y');
        return <<<HTML
        <div style="background:#f8f9fa;padding:0;margin:0;font-family:Segoe UI,Tahoma,Geneva,Verdana,sans-serif;">
          <table style="max-width:500px;margin:40px auto;background:#fff;border-radius:12px;box-shadow:0 4px 16px rgba(0,33,0,0.11);overflow:hidden;">
            <tr>
              <td style="background:#427a35;padding:24px;text-align:center;">
                <img src="$logoUrl" alt="$sistema" style="height:60px;margin-bottom:8px;">
                <h2 style="color:#fff;margin:0;font-size:1.5em;">$sistema</h2>
              </td>
            </tr>
            <tr>
              <td style="padding:32px 24px 24px 24px;">
                <h3 style="color:#316428;margin-top:0;">¡Bienvenido al Boletín Informativo!</h3>
                <div style="font-size:1em;color:#214e1b;line-height:1.6;">
                  <p>Hola,</p>
                  <p>Gracias por suscribirte al boletín informativo de SIGMAEC. Recibirás noticias, consejos y actualizaciones sobre la protección ambiental en Ecuador directamente en tu correo <b>$correo</b>.</p>
                  <p>¡Tu participación ayuda a proteger nuestros ecosistemas!</p>
                </div>
              </td>
            </tr>
            <tr>
              <td style="background:#f8f9fa;color:#888;font-size:0.9em;padding:16px;text-align:center;">
                SIGMAEC &copy; $anio
              </td>
            </tr>
          </table>
        </div>
        HTML;
    }

    // Enviar correo de bienvenida al boletín informativo
    public function enviarBoletinBienvenida($correo) {
        $subject = "Bienvenido al Boletín SIGMAEC";
        $html = $this->getBoletinTemplate($correo);
        $logoPath = __DIR__ . '/../public/IMG/logosinfondo.png';
        return $this->sendEmail($correo, $subject, $html, ['logo_boletin' => $logoPath]);
    }
    private $fromEmail = "jcalahorrano96@gmail.com";
    private $fromName = "EcoAlerta";
    private $smtpPassword = "nfjq quvt xmqk isav";

    public function sendEmail($to, $subject, $html, $inlineAttachments = []) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $this->fromEmail;
            $mail->Password = $this->smtpPassword;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';

            $mail->setFrom($this->fromEmail, $this->fromName);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;

            // Adjuntar imágenes embebidas (inline)
            foreach ($inlineAttachments as $cid => $filePath) {
                if (file_exists($filePath)) {
                    $mail->addEmbeddedImage($filePath, $cid);
                }
            }

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("PHPMailer error: " . $mail->ErrorInfo);
            return false;
        }
    }

    // Plantilla profesional para recuperación de contraseña
    public function getRecuperacionTemplate($nombre, $enlace) {
        $logoUrl = 'cid:logo_denuncias';
        $sistema = 'EcoAlerta';
        $anio = date('Y');
        return <<<HTML
        <div style="background:#f8f9fa;padding:0;margin:0;font-family:Segoe UI,Tahoma,Geneva,Verdana,sans-serif;">
          <table style="max-width:500px;margin:40px auto;background:#fff;border-radius:12px;box-shadow:0 4px 16px rgba(0,33,0,0.11);overflow:hidden;">
            <tr>
              <td style="background:#427a35;padding:24px;text-align:center;">
                <img src="$logoUrl" alt="$sistema" style="height:60px;margin-bottom:8px;">
                <h2 style="color:#fff;margin:0;font-size:1.5em;">$sistema</h2>
              </td>
            </tr>
            <tr>
              <td style="padding:32px 24px 24px 24px;">
                <h3 style="color:#316428;margin-top:0;">Recuperación de Contraseña</h3>
                <div style="font-size:1em;color:#214e1b;line-height:1.6;">
                  <p>Hola <b>$nombre</b>,</p>
                  <p>Recibimos una solicitud para recuperar tu contraseña. Haz clic en el siguiente botón para cambiarla de forma segura:</p>
                </div>
                <div style="text-align:center;margin:32px 0 0 0;">
                  <a href="$enlace" style="background:#427a35;color:#fff;text-decoration:none;padding:12px 32px;border-radius:6px;font-weight:bold;font-size:1em;display:inline-block;">Cambiar Contraseña</a>
                </div>
                <p style="margin-top:24px;color:#888;font-size:0.95em;">Si no solicitaste este cambio, puedes ignorar este mensaje.</p>
              </td>
            </tr>
            <tr>
              <td style="background:#f8f9fa;color:#888;font-size:0.9em;padding:16px;text-align:center;">
                Registro de Denuncias Ambientales &copy; $anio
              </td>
            </tr>
          </table>
        </div>
        HTML;
    }

    // Enviar correo de recuperación
    public function enviarCorreoRecuperacion($correo, $nombre, $enlace) {
        $subject = "Recuperación de Contraseña - EcoAlerta";
        $html = $this->getRecuperacionTemplate($nombre, $enlace);
        $logoPath = __DIR__ . '/../public/IMG/cineplex_logo.png'; // Cambia por tu logo real
        return $this->sendEmail($correo, $subject, $html, ['logo_denuncias' => $logoPath]);
    }

    // Puedes agregar más métodos para otros tipos de correos aquí
}
