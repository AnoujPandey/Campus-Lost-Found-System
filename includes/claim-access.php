<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';


// Execute a prepared SQL statement.
function claim_sql(
    PDO $db,
    string $sql,
    array $params = []
): PDOStatement {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return $stmt;
}


// Execute operations within a database transaction.
function claim_transaction(
    PDO $db,
    callable $work
): mixed {
    $db->beginTransaction();

    try {
        $result = $work();

        $db->commit();

        return $result;

    } catch (Throwable $e) {

        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $e;
    }
}


// Verify the user's account and role.
function claim_actor(
    PDO $db,
    int $userId,
    bool $staffOnly = false
): array {
    $actor = claim_sql(
        $db,
        "SELECT users.user_id,
                users.full_name,
                roles.role_name
         FROM users
         JOIN roles
             ON users.role_id = roles.role_id
         WHERE users.user_id = ?
           AND users.is_active = 1",
        [$userId]
    )->fetch();

    if (!$actor) {
        throw new DomainException(
            'Access denied.'
        );
    }

    if (
        $staffOnly &&
        !in_array(
            $actor['role_name'],
            ['staff', 'admin'],
            true
        )
    ) {
        throw new DomainException(
            'Staff access required.'
        );
    }

    return $actor;
}


// Protect pages that require authentication.
function claim_require(
    PDO $db,
    bool $staffOnly = false,
    string $loginPage = 'login.php'
): array {
    require_login($loginPage);

    $prefix = $loginPage === '../login.php'
        ? '../'
        : '';

    try {
        $actor = claim_actor(
            $db,
            (int) current_user()['user_id']
        );
    } catch (DomainException $e) {
        claim_access_denied(
            'Your account is unavailable or inactive.',
            null,
            $prefix
        );
    }

    if (
        $staffOnly &&
        !in_array(
            $actor['role_name'],
            ['staff', 'admin'],
            true
        )
    ) {
        claim_access_denied(
            'This feature is available to campus staff only.',
            $actor,
            $prefix,
            'staff'
        );
    }

    return $actor;
}


// Verify student permissions.
function claim_student(PDO $db, int $userId): array
{
    $actor = claim_actor($db, $userId);

    if ($actor['role_name'] !== 'user') {
        throw new DomainException('Student access required.');
    }

    return $actor;
}

function claim_require_student(PDO $db): array
{
    $actor = claim_require($db);

    if ($actor['role_name'] !== 'user') {
        claim_access_denied(
            'This feature is available to students only.',
            $actor,
            '',
            'student'
        );
    }

    return $actor;
}


// Display restricted access with account switching.
function claim_student_forbidden(string $message): void
{
    global $pdo;

    claim_access_denied(
        $message,
        claim_require($pdo),
        '',
        'student'
    );
}

function claim_access_denied(
    string $message,
    ?array $actor = null,
    string $prefix = '',
    string $requiredRole = ''
): void {
    http_response_code(403);

    header('Cache-Control: no-store');

    $role = match ($actor['role_name'] ?? '') {
        'user' => 'Student',
        'staff' => 'Campus Staff',
        'admin' => 'Administrator',
        default => 'Unavailable account'
    };

    $title = match ($requiredRole) {
        'staff' => 'Staff access required',
        'student' => 'Student access required',
        default => 'Access restricted'
    };

    $isStaff = in_array(
        $actor['role_name'] ?? '',
        ['staff', 'admin'],
        true
    );

    $backPage = $isStaff
        ? 'staff/claims.php'
        : ($actor ? 'my-claims.php' : 'listings.php');

    $backLabel = $isStaff
        ? 'Back to Staff Dashboard'
        : ($actor ? 'Back to My Claims' : 'Browse Items');

    $base = claim_e($prefix);

    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        <?= claim_e($title) ?> | Campus Lost &amp; Found
    </title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f4f7fb;
            color: #1e293b;
            font-family: Arial, sans-serif;
        }

        header {
            background: white;
            border-bottom: 1px solid #e2e8f0;
            padding: 22px;
        }

        .brand {
            max-width: 1000px;
            margin: auto;
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .logo {
            background: #2563eb;
            color: white;
            padding: 14px;
            border-radius: 10px;
            font-weight: bold;
        }

        .brand h2 {
            margin: 0 0 5px;
            font-size: 21px;
        }

        .muted {
            color: #64748b;
            font-size: 14px;
            line-height: 1.7;
        }

        .card {
            max-width: 540px;
            margin: 45px auto;
            padding: 36px;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 8px 30px #0f172a08;
        }

        .lock {
            font-size: 46px;
        }

        h1 {
            font-size: 26px;
            margin: 18px 0;
        }

        .account {
            padding: 18px;
            margin: 22px 0;
            border-radius: 9px;
            background: #f1f5f9;
            overflow-wrap: anywhere;
        }

        .btn {
            display: block;
            width: 100%;
            padding: 14px;
            margin-top: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .primary {
            background: #2563eb;
            border-color: #2563eb;
            color: white;
        }

        .secondary {
            background: white;
            color: #1e293b;
        }

        .browse {
            display: inline-block;
            margin-top: 20px;
            color: #2563eb;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #64748b;
            font-size: 12px;
        }

        @media (max-width: 600px) {
            .card {
                margin: 24px 16px;
                padding: 24px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="brand">
        <div class="logo">LF</div>

        <div>
            <h2>Campus Lost &amp; Found</h2>
            <span class="muted">
                Dong-Eui University
            </span>
        </div>
    </div>
</header>

<main class="card">

    <div class="lock" aria-hidden="true">
        &#128274;
    </div>

    <p class="muted">
        403 &mdash; Restricted access
    </p>

    <h1><?= claim_e($title) ?></h1>

    <?php if ($actor): ?>

        <p>
            You are currently logged in as
            <strong><?= claim_e($role) ?></strong>.
        </p>

        <div class="account">

            <p class="muted">Current account</p>

            <strong>
                <?= claim_e($actor['full_name']) ?>
            </strong>

            <p class="muted">
                Role: <?= claim_e($role) ?>
            </p>

        </div>

    <?php endif; ?>

    <p><?= claim_e($message) ?></p>

    <p class="muted">
        Log out and sign in with an authorized account
        to access this feature.
    </p>

    <form method="post"
          action="<?= $base ?>logout.php">

        <?= csrf_field() ?>

        <button type="submit" class="btn primary">
            Log out and switch account
        </button>

    </form>

    <a href="<?= $base . claim_e($backPage) ?>"
       class="btn secondary">
        <?= claim_e($backLabel) ?>
    </a>

    <a href="<?= $base ?>listings.php"
       class="browse">
        Browse Items
    </a>

</main>

<footer>
    &copy; <?= date('Y') ?> Campus Lost &amp; Found
    &middot; Dong-Eui University
</footer>

</body>
</html>

    <?php
    exit;
}

// Escape dynamic HTML output.
function claim_e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}


// Validate a positive integer ID.
function claim_id($value): int
{
    $id = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1
            ]
        ]
    );

    if ($id === false) {
        throw new InvalidArgumentException(
            'Invalid ID.'
        );
    }

    return $id;
}


// Require POST and validate CSRF protection.
function claim_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);

        exit('POST required.');
    }

    $token = $_POST['csrf_token'] ?? null;

    if (
        !is_string($token) ||
        !verify_csrf_token($token)
    ) {
        http_response_code(403);

        exit('Invalid security token.');
    }
}


// Return safe error messages.
function claim_error(Throwable $e): string
{
    if (
        $e instanceof DomainException ||
        $e instanceof InvalidArgumentException
    ) {
        return $e->getMessage();
    }

    error_log((string) $e);

    return 'Operation failed. Please try again.';
}


// Store a message before redirecting.
function claim_flash(string $message): void
{
    start_auth_session();

    $_SESSION['claim_flash'] = $message;
}


// Retrieve and remove a stored message.
function claim_take_flash(): string
{
    start_auth_session();

    $message = $_SESSION['claim_flash'] ?? '';

    unset($_SESSION['claim_flash']);

    return $message;
}


// Redirect to another page.
function claim_redirect(string $page): void
{
    header('Location: ' . $page);

    exit;
}