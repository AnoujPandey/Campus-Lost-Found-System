<?php
session_start();

// Connect to the shared database file (update path if your team uses config/db.php)
require_once __DIR__ . '/../includes/db.php';

// Load Kabiraj's CSRF helper if it exists; otherwise generate a fallback token so this page works standalone
if (file_exists(__DIR__ . '/../includes/csrf.php')) {
    require_once __DIR__ . '/../includes/csrf.php';
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = '';
$error   = '';

// If the user is already logged in, grab their ID, name, and email to pre-fill the form
$user_id       = $_SESSION['user_id'] ?? null;
$default_name  = $_SESSION['user_name'] ?? '';
$default_email = $_SESSION['user_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token   = $_POST['csrf_token'] ?? '';
    $name    = trim($_POST['sender_name'] ?? '');
    $email   = trim($_POST['sender_email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // hash_equals() safely compares the submitted token with the session token to prevent timing/CSRF attacks
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Invalid security token. Please refresh and try again.";
    } elseif ($name === '' || $email === '' || $subject === '' || $message === '') {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Prepared statement prevents SQL injection; "issss" = 1 integer ($user_id) + 4 strings
        $stmt = $conn->prepare(
            "INSERT INTO contact_messages (user_id, sender_name, sender_email, subject, message) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("issss", $user_id, $name, $email, $subject, $message);

        if ($stmt->execute()) {
            $success = "Your message has been sent to Campus Administration. We will get back to you soon.";
        } else {
            $error = "Could not send message. Please try again later.";
        }
        $stmt->close();
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<h2>Contact Campus Administration</h2>
<p>Have a question about a lost item, claim verification, or account issue? Send us a message below.</p>

<?php if ($success): ?>
    <!-- htmlspecialchars() prevents XSS attacks by escaping HTML characters -->
    <div class="alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" action="">
    <!-- Hidden CSRF token sent with the form to verify the request came from this site -->
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <div class="form-group">
        <label for="sender_name">Your Full Name</label>
        <input type="text" id="sender_name" name="sender_name" value="<?= htmlspecialchars($default_name) ?>" required>
    </div>

    <div class="form-group">
        <label for="sender_email">Campus / Contact Email</label>
        <input type="email" id="sender_email" name="sender_email" value="<?= htmlspecialchars($default_email) ?>" required>
    </div>

    <div class="form-group">
        <label for="subject">Subject</label>
        <input type="text" id="subject" name="subject" placeholder="e.g., Lost ID Card, Claim Follow-up" required>
    </div>

    <div class="form-group">
        <label for="message">Message</label>
        <textarea id="message" name="message" rows="5" placeholder="Describe your inquiry in detail..." required></textarea>
    </div>

    <button type="submit">Send Message</button>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
