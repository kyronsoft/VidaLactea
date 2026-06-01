<?php
// enviar.php - versión SMTP con PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('<h3>Acceso no permitido.</h3>');
}

// === CONFIGURACIÓN SMTP (ajusta estos valores) ===
const SMTP_HOST = 'mail.alimentosgamar.com';  // o el que te dé cPanel
const SMTP_USER = 'pqrs@alimentosgamar.com';
const SMTP_PASS = 'Gpqrs2024*';
const SMTP_PORT = 465;       // 465 (SMTPS) o 587 (STARTTLS)
const SMTP_SECURE = 'ssl';   // 'ssl' para 465, 'tls' para 587

// === DESTINATARIO ===
$destinatario = 'pqrs@alimentosgamar.com';

// === Captura y saneo ===
$nombres   = trim($_POST['nombres'] ?? '');
$apellidos = trim($_POST['apellidos'] ?? '');
$email     = trim($_POST['email'] ?? '');
$telefono  = trim($_POST['telefono'] ?? '');
$mensaje   = trim($_POST['mensaje'] ?? '');
// Honeypot (campo oculto en el HTML)
$empresa   = trim($_POST['empresa'] ?? '');

// Validaciones
if ($empresa !== '') {
    // Bot probable
    http_response_code(400);
    exit('<h3>Solicitud no válida.</h3>');
}

if ($nombres === '' || $apellidos === '' || $email === '' || $telefono === '' || $mensaje === '') {
    http_response_code(422);
    exit('<h3>⚠️ Por favor completa todos los campos antes de enviar.</h3>');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    exit('<h3>⚠️ El correo electrónico no es válido.</h3>');
}
if (preg_match('/[\r\n]/', $email)) {
    http_response_code(422);
    exit('<h3>⚠️ El correo electrónico contiene caracteres inválidos.</h3>');
}

// Arma el contenido
$asunto = 'Nuevo mensaje PQRS - Alimentos Gamar SAS';
$contenidoTxt = "Se ha recibido un nuevo mensaje desde el formulario PQRS del sitio web:\r\n\r\n"
    . "------------------------------------------------------------\r\n"
    . "Nombres: {$nombres}\r\n"
    . "Apellidos: {$apellidos}\r\n"
    . "Correo electrónico: {$email}\r\n"
    . "Teléfono: {$telefono}\r\n\r\n"
    . "Mensaje:\r\n{$mensaje}\r\n"
    . "------------------------------------------------------------\r\n"
    . "Fecha de envío: " . date("d/m/Y H:i:s") . "\r\n";

$contenidoHtml = nl2br(htmlentities($contenidoTxt, ENT_QUOTES, 'UTF-8'));

// Envío con PHPMailer
$mail = new PHPMailer(true);

try {
    // $mail->SMTPDebug = 2; // Úsalo solo en pruebas (muestra info sensible)
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USER;        // Debe existir en cPanel
    $mail->Password   = SMTP_PASS;
    $mail->Port       = SMTP_PORT;
    $mail->SMTPSecure = SMTP_SECURE;      // 'ssl' o 'tls'
    $mail->CharSet    = 'UTF-8';

    // IMPORTANTE: setFrom debe coincidir con la cuenta autenticada
    $mail->setFrom(SMTP_USER, 'Alimentos Gamar');
    $mail->addAddress($destinatario);
    // Quien llena el formulario queda como reply-to (seguro)
    $mail->addReplyTo($email, "{$nombres} {$apellidos}");

    $mail->Subject = $asunto;
    $mail->isHTML(true);
    $mail->Body    = $contenidoHtml;
    $mail->AltBody = $contenidoTxt; // fallback de texto plano

    // Opcional: prioridad y headers
    $mail->Priority = 1;
    $mail->addCustomHeader('X-Mailer', 'PHPMailer');

    if (!$mail->send()) {
        // Log simple en archivo local
        error_log('PHPMailer error: ' . $mail->ErrorInfo);
        http_response_code(500);
        exit('<h3>❌ Ocurrió un error al enviar el mensaje. Inténtalo más tarde.</h3>');
    }

    echo "<h2>✅ ¡Gracias! Tu mensaje ha sido enviado correctamente.</h2><a href='index.html'>Volver al sitio</a>";
} catch (Exception $e) {
    error_log('Excepción PHPMailer: ' . $e->getMessage());
    http_response_code(500);
    echo "<h3>❌ Ocurrió un error al enviar el mensaje (SMTP). Revisa los logs.</h3>";
}
