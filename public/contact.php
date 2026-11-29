<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

start_auth_session();

$success = '';
$error = '';
$userId = null;
$defaultName = '';
$defaultEmail = '';

if (isset($_SESSION['user_id'])) {
    // Do not trust identity fields stored in a browser form or stale session.
    $account = $pdo->prepare(
        'SELECT user_id, full_name, email FROM users WHERE user_id = ? AND is_active = 1'
    );
    $account->execute([(int) $_SESSION['user_id']]);
    $currentAccount = $account->fetch(PDO::FETCH_ASSOC);

    if ($currentAccount) {
        $userId = (int) $currentAccount['user_id'];
        $defaultName = (string) $currentAccount['full_name'];
        $defaultEmail = (string) $currentAccount['email'];
        $_SESSION['full_name'] = $defaultName;
        $_SESSION['email'] = $defaultEmail;
    } else {
        logout_user();
        start_auth_session();
    }
}

$name = $defaultName;
$email = $defaultEmail;
$subject = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fieldsAreStrings = true;
    foreach (['name', 'email', 'subject', 'message'] as $field) {
        if (isset($_POST[$field]) && !is_string($_POST[$field])) {
            $fieldsAreStrings = false;
            break;
        }
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session security token is invalid. Refresh the page and try again.';
    } elseif (!$fieldsAreStrings) {
        http_response_code(400);
        $error = 'Invalid form data.';
    } else {
        $submittedName = trim((string) ($_POST['name'] ?? ''));
        $submittedEmail = trim((string) ($_POST['email'] ?? ''));
        $name = $userId !== null ? $defaultName : $submittedName;
        $email = $userId !== null ? $defaultEmail : $submittedEmail;
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        if ($name === '' || $email === '' || $subject === '' || $message === '') {
            $error = 'Please complete every field.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (
            mb_strlen($name) > 100 ||
            mb_strlen($email) > 150 ||
            mb_strlen($subject) > 200 ||
            mb_strlen($message) > 4000
        ) {
            $error = 'Name, email, subject, or message exceeds the allowed length.';
        } else {
            try {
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
            } catch (PDOException $e) {
                error_log((string) $e);
                $error = 'Your message could not be sent right now. Please try again.';
            }
        }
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
               value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" required
               <?= $userId !== null ? 'readonly' : '' ?>>
    </div>

    <div class="form-group">
        <label for="email">Campus / Contact Email</label>
        <input type="email" id="email" name="email" maxlength="150"
               value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required
               <?= $userId !== null ? 'readonly' : '' ?>>
    </div>

    <div class="form-group">
        <label for="subject">Subject</label>
        <input type="text" id="subject" name="subject" maxlength="200"
               value="<?= htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') ?>"
               placeholder="e.g. Lost ID Card, Claim Follow-up" required>
    </div>

    <div class="form-group">
        <label for="message">Message</label>
        <textarea id="message" name="message" rows="5" maxlength="4000" required><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></textarea>
    </div>

    <button type="submit">Send Message</button>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
