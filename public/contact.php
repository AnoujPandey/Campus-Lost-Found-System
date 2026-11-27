<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Contact messages are available only to authenticated users.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$success = '';
$error = '';

$userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$defaultName = $_SESSION['full_name'] ?? '';
$defaultEmail = $_SESSION['email'] ?? '';

$name = $defaultName;
$email = $defaultEmail;
$subject = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session security token is invalid. Refresh the page and try again.';
    } elseif ($name === '' || $email === '' || $subject === '' || $message === '') {
        $error = 'Please complete every field.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (mb_strlen($name) > 100 || mb_strlen($email) > 150 || mb_strlen($subject) > 200) {
        $error = 'One or more fields exceed the allowed length.';
    } else {
        $statement = $pdo->prepare(
            'INSERT INTO contact_messages (user_id, name, email, subject, message)
             VALUES (:user_id, :name, :email, :subject, :message)'
        );
        $statement->execute([
            'user_id' => $userId,
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'message' => $message
        ]);

        $success = 'Your message has been sent to Campus Administration.';
        $subject = '';
        $message = '';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<h2>Contact Campus Administration</h2>
<p>Have a question about a lost item, claim verification, or account issue? Send us a message below.</p>

<?php if ($success !== ''): ?>
    <div class="alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<form method="POST" action="">
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="name">Your Full Name</label>
        <input type="text" id="name" name="name" maxlength="100"
               value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" required>
    </div>

    <div class="form-group">
        <label for="email">Campus / Contact Email</label>
        <input type="email" id="email" name="email" maxlength="150"
               value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
    </div>

    <div class="form-group">
        <label for="subject">Subject</label>
        <input type="text" id="subject" name="subject" maxlength="200"
               value="<?= htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') ?>"
               placeholder="e.g. Lost ID Card, Claim Follow-up" required>
    </div>

    <div class="form-group">
        <label for="message">Message</label>
        <textarea id="message" name="message" rows="5" required><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>

    <button type="submit">Send Message</button>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
