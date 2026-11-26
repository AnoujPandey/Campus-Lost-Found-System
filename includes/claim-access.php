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

    try {
        return claim_actor(
            $db,
            (int) current_user()['user_id'],
            $staffOnly
        );

    } catch (DomainException $e) {

        http_response_code(403);

        exit('Access denied.');
    }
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