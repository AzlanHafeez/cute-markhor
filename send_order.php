<?php
/**
 * ============================================================
 * Cute Markhor Store – Order Handler
 * ============================================================
 * Receives order form, sends email + screenshot to admin.
 *
 * ⚙️  SETUP: Fill in your Gmail App Password below (line 20)
 * ============================================================
 */

// ─── ADMIN CONFIG ────────────────────────────────────────────
define('ADMIN_EMAIL',        'azlanhafeez329@gmail.com');
define('GMAIL_USER',         'azlanhafeez329@gmail.com');
define('GMAIL_APP_PASSWORD', 'ENTER_YOUR_APP_PASSWORD_HERE');  // <-- sirf yeh change karo
define('MAX_FILE_SIZE',      5 * 1024 * 1024);                 // 5 MB
// ─────────────────────────────────────────────────────────────

// Headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Method not allowed.']));
}

// ─── LOAD PHPMAILER ──────────────────────────────────────────
// First try Composer autoload, then fallback to manual files
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/PHPMailer/src/PHPMailer.php')) {
    require __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require __DIR__ . '/PHPMailer/src/SMTP.php';
    require __DIR__ . '/PHPMailer/src/Exception.php';
} else {
    http_response_code(500);
    exit(json_encode([
        'success' => false,
        'message' => 'Server config error: PHPMailer not found. Run: composer install'
    ]));
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// ─── VALIDATE FIELDS ─────────────────────────────────────────
$name           = trim($_POST['name']           ?? '');
$email          = trim($_POST['email']          ?? '');
$phone          = trim($_POST['phone']          ?? '');
$product        = trim($_POST['product']        ?? '');
$quantity       = trim($_POST['quantity']       ?? '');
$payment_method = trim($_POST['payment_method'] ?? '');

$errors = [];
if (!$name)           $errors[] = 'Full name is required.';
if (!$email)          $errors[] = 'Email address is required.';
elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))
                      $errors[] = 'Invalid email address.';
if (!$phone)          $errors[] = 'Phone number is required.';
if (!$product)        $errors[] = 'Please select a product.';
if (!$quantity)       $errors[] = 'Please select quantity.';
if (!$payment_method) $errors[] = 'Please select payment method.';

if (!empty($errors)) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => implode(' ', $errors)]));
}

// ─── HANDLE SCREENSHOT UPLOAD ────────────────────────────────
$screenshotPath = null;
$screenshotName = null;

if (!isset($_FILES['screenshot']) || $_FILES['screenshot']['error'] === UPLOAD_ERR_NO_FILE) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Payment screenshot is required.']));
}

$file = $_FILES['screenshot'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $uploadErrors = [
        UPLOAD_ERR_INI_SIZE   => 'File too large (server limit).',
        UPLOAD_ERR_FORM_SIZE  => 'File too large.',
        UPLOAD_ERR_PARTIAL    => 'File upload incomplete.',
        UPLOAD_ERR_NO_TMP_DIR => 'No temp directory.',
        UPLOAD_ERR_CANT_WRITE => 'Cannot write file.',
    ];
    $msg = $uploadErrors[$file['error']] ?? 'Upload error.';
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => $msg]));
}

// Check size
if ($file['size'] > MAX_FILE_SIZE) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Screenshot must be less than 5MB.']));
}

// Check type (use finfo for security)
$finfo    = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file['tmp_name']);
$allowed  = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];

if (!in_array($mimeType, $allowed)) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Only image files are allowed (JPG, PNG, GIF, WEBP).']));
}

// Move to temp location
$ext            = pathinfo($file['name'], PATHINFO_EXTENSION);
$screenshotName = 'payment_' . date('Ymd_His') . '_' . uniqid() . '.' . $ext;
$screenshotPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $screenshotName;

if (!move_uploaded_file($file['tmp_name'], $screenshotPath)) {
    http_response_code(500);
    exit(json_encode(['success' => false, 'message' => 'Failed to process the uploaded file.']));
}

// ─── ORDER DETAILS ───────────────────────────────────────────
$orderID   = 'CMS-' . strtoupper(substr(uniqid(), -6));
$orderDate = date('d M Y, h:i A');
$name      = htmlspecialchars($name,           ENT_QUOTES, 'UTF-8');
$phone     = htmlspecialchars($phone,          ENT_QUOTES, 'UTF-8');
$product   = htmlspecialchars($product,        ENT_QUOTES, 'UTF-8');
$quantity  = htmlspecialchars($quantity,       ENT_QUOTES, 'UTF-8');
$payment_method = htmlspecialchars($payment_method, ENT_QUOTES, 'UTF-8');

// ─── SEND EMAIL ──────────────────────────────────────────────
try {
    $mail = new PHPMailer(true);

    // ── SMTP (Gmail) ──
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = GMAIL_USER;
    $mail->Password   = GMAIL_APP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    $mail->CharSet    = 'UTF-8';

    // ── From / To ──
    $mail->setFrom(GMAIL_USER, 'Cute Markhor Store');
    $mail->addAddress(ADMIN_EMAIL, 'Admin – Azlan');
    $mail->addReplyTo($email, $name);

    // ── Subject ──
    $mail->Subject = "🛒 New Order [$orderID] — $product";

    // ── Attach screenshot ──
    if ($screenshotPath && file_exists($screenshotPath)) {
        $mail->addAttachment($screenshotPath, 'payment_screenshot.' . $ext);
    }

    // ── HTML Body ──
    $mail->isHTML(true);
    $mail->Body = '
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
  body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
  .wrap { max-width: 600px; margin: 30px auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,.1); }
  .header { background: linear-gradient(135deg, #6c63ff, #ff6584); padding: 28px 30px; text-align: center; }
  .header h1 { color: #fff; font-size: 22px; margin: 0 0 4px; }
  .header p { color: rgba(255,255,255,.85); font-size: 13px; margin: 0; }
  .body { padding: 28px 30px; }
  .order-id { display: inline-block; padding: 6px 14px; background: #f0eeff; color: #6c63ff; border-radius: 99px; font-size: 12px; font-weight: 700; margin-bottom: 20px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
  table tr { border-bottom: 1px solid #eee; }
  table tr:last-child { border: none; }
  table td { padding: 11px 8px; font-size: 14px; }
  table td:first-child { color: #888; width: 38%; font-weight: 600; }
  table td:last-child { color: #222; font-weight: 500; }
  .highlight td:last-child { color: #6c63ff; font-weight: 700; font-size: 15px; }
  .note { padding: 14px 16px; background: #fff8e1; border-left: 3px solid #ffd166; border-radius: 6px; font-size: 13px; color: #7a6000; margin-top: 4px; }
  .footer-note { padding: 18px 30px; background: #f8f8ff; text-align: center; font-size: 12px; color: #999; border-top: 1px solid #eee; }
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <h1>🛒 New Order Received!</h1>
    <p>' . $orderDate . '</p>
  </div>
  <div class="body">
    <div class="order-id">Order ID: ' . $orderID . '</div>
    <table>
      <tr><td>Full Name</td><td>' . $name . '</td></tr>
      <tr><td>Email</td><td>' . htmlspecialchars($email) . '</td></tr>
      <tr><td>Phone / WhatsApp</td><td>' . $phone . '</td></tr>
      <tr class="highlight"><td>Product</td><td>' . $product . '</td></tr>
      <tr><td>Quantity</td><td>' . $quantity . '</td></tr>
      <tr><td>Payment Method</td><td>' . $payment_method . '</td></tr>
    </table>
    <div class="note">
      📎 <strong>Payment screenshot is attached</strong> to this email. Please check the attachment to verify payment.
    </div>
  </div>
  <div class="footer-note">
    Contact customer on WhatsApp: <strong>' . $phone . '</strong><br>
    Cute Markhor Store &mdash; ' . $orderDate . '
  </div>
</div>
</body>
</html>';

    // Plain text fallback
    $mail->AltBody =
        "NEW ORDER - CUTE MARKHOR STORE\n" .
        "Order ID   : $orderID\n" .
        "Date       : $orderDate\n\n" .
        "Customer   : $name\n" .
        "Email      : $email\n" .
        "WhatsApp   : $phone\n" .
        "Product    : $product\n" .
        "Quantity   : $quantity\n" .
        "Payment    : $payment_method\n\n" .
        "Payment screenshot is attached.\n";

    $mail->send();

} catch (Exception $e) {
    // Clean up temp file
    if ($screenshotPath && file_exists($screenshotPath)) {
        @unlink($screenshotPath);
    }
    http_response_code(500);
    exit(json_encode([
        'success' => false,
        'message' => 'Failed to send order email. Please try WhatsApp instead.',
        'debug'   => $mail->ErrorInfo   // remove this line on live site
    ]));
}

// ─── CLEAN UP & RESPOND ──────────────────────────────────────
if ($screenshotPath && file_exists($screenshotPath)) {
    @unlink($screenshotPath);
}

echo json_encode([
    'success'  => true,
    'message'  => 'Order submitted successfully!',
    'order_id' => $orderID
]);
