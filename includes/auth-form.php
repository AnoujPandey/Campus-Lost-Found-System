<?php

$isRegister = $authMode === 'register';

$pageTitle = $isRegister
    ? 'Create an account'
    : 'Welcome back';

$pageDescription = $isRegister
    ? 'Create your student account.'
    : 'Sign in using your account ID or email.';

function auth_e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Generate CSRF field before HTML output
$csrfField = csrf_field();

// Define login and registration fields
$fields = [];

// Registration fields
if ($isRegister) {

    $fields = [
        [
            'name' => 'student_id',
            'label' => 'Student ID',
            'type' => 'text',
            'placeholder' => 'Enter student ID',
            'value' => $student_id,
            'maxlength' => 30,
            'autocomplete' => 'off',
            'required' => true
        ],
        [
            'name' => 'full_name',
            'label' => 'Full name',
            'type' => 'text',
            'placeholder' => 'Enter your full name',
            'value' => $full_name,
            'maxlength' => 100,
            'autocomplete' => 'name',
            'required' => true
        ]
    ];
}


// Email for registration
// Account ID or Email for login

if ($isRegister) {

    $fields[] = [
        'name' => 'email',
        'label' => 'Email address',
        'type' => 'email',
        'placeholder' => 'you@example.com',
        'value' => $email,
        'maxlength' => 150,
        'autocomplete' => 'email',
        'required' => true
    ];

} else {

    $fields[] = [
        'name' => 'identifier',
        'label' => 'Account ID or Email',
        'type' => 'text',
        'placeholder' => 'Enter account ID or email',
        'value' => $identifier ?? '',
        'maxlength' => 150,
        'autocomplete' => 'username',
        'required' => true
    ];
}

// Optional phone number for registration
if ($isRegister) {

    $fields[] = [
        'name' => 'phone',
        'label' => 'Phone (optional)',
        'type' => 'tel',
        'placeholder' => '010-0000-0000',
        'value' => $phone,
        'maxlength' => 30,
        'autocomplete' => 'tel',
        'required' => false
    ];
}

// Password field
$fields[] = [
    'name' => 'password',
    'label' => 'Password',
    'type' => 'password',
    'placeholder' => $isRegister
        ? 'Create a password'
        : 'Enter your password',
    'value' => '',
    'autocomplete' => $isRegister
        ? 'new-password'
        : 'current-password',
    'required' => true
];

// Confirm password for registration
if ($isRegister) {

    $fields[] = [
        'name' => 'confirm_password',
        'label' => 'Confirm password',
        'type' => 'password',
        'placeholder' => 'Repeat your password',
        'value' => '',
        'autocomplete' => 'new-password',
        'required' => true
    ];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        <?= $isRegister ? 'Register' : 'Login' ?>
        | Campus Lost &amp; Found
    </title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/forms.css">
    <link rel="stylesheet" href="assets/css/app.css?v=2">
    <link rel="stylesheet" href="assets/css/auth.css">

</head>

<body class="app-page auth-page">

<main class="auth-main">

    <!-- University branding -->

    <div class="auth-brand">

        <img class="app-logo" src="assets/branding/deu-logo.webp" alt="Dong-Eui University logo" width="56" height="56">

        <h1>Campus Lost &amp; Found</h1>

        <p>Dong-Eui University</p>

    </div>

    <!-- Authentication card -->
    <section class="auth-card <?=
        $isRegister ? 'auth-card-register' : ''
    ?>">

        <div class="auth-heading">

            <h2><?= auth_e($pageTitle) ?></h2>
            <p><?= auth_e($pageDescription) ?></p>

        </div>

        <!-- Registration success -->
        <?php if (!$isRegister && !empty($registered)): ?>

            <div class="auth-alert auth-success"
                 role="status">

                Account created successfully.
                You can now sign in.

            </div>
        <?php endif; ?>

        <!-- Logout success -->
        <?php if (
            !$isRegister &&
            !empty($logged_out)
        ): ?>

            <div class="auth-alert auth-success"
                 role="status">
                You have been logged out successfully.
            </div>

        <?php endif; ?>

        <!-- General errors -->
        <?php if (isset($errors['general'])): ?>

            <div class="auth-alert" role="alert">

                <?= auth_e($errors['general']) ?>

            </div>

        <?php endif; ?>

        <!-- Authentication form -->
        <form method="post"
              action="<?= $isRegister
                  ? 'register.php'
                  : 'login.php' ?>"
              class="auth-form">

            <?= $csrfField ?>

            <div class="<?= $isRegister
                ? 'auth-grid'
                : 'auth-form' ?>">

                <?php foreach ($fields as $field): ?>
                    <?php

                    $name = $field['name'];
                    $hasError = isset($errors[$name]);

                    ?>
                    <div class="auth-field">

                        <label for="<?= auth_e($name) ?>">

                            <?= auth_e($field['label']) ?>

                            <?php if ($field['required']): ?>

                                <span class="required">*</span>

                            <?php endif; ?>

                        </label>
                        <input
                            type="<?= auth_e($field['type']) ?>"
                            id="<?= auth_e($name) ?>"
                            name="<?= auth_e($name) ?>"
                            placeholder="<?= auth_e(
                                $field['placeholder']
                            ) ?>"

                            value="<?= auth_e($field['value']) ?>"

                            autocomplete="<?= auth_e(
                                $field['autocomplete']
                            ) ?>"

                            class="<?= $hasError
                                ? 'auth-invalid' : '' ?>"

                            aria-invalid="<?= $hasError
                                ? 'true' : 'false' ?>"

                            <?php if ($hasError): ?>

                                aria-describedby="error-<?= auth_e($name) ?>"

                            <?php endif; ?>

                            <?php if (isset($field['maxlength'])): ?>

                                maxlength="<?= (int) $field['maxlength'] ?>"

                            <?php endif; ?>

                            <?php if (
                                $isRegister &&
                                $name === 'password'
                            ): ?>

                                minlength="8"

                            <?php endif; ?>

                            <?= $field['required']
                                ? 'required' : '' ?>

                        >

                        <!-- Student ID requirements -->
                        <?php if (
                            $isRegister &&
                            $name === 'student_id'
                        ): ?>
                            <small>
                                3-30 characters. Letters, numbers,
                                hyphens and underscores are allowed.
                            </small>

                        <?php endif; ?>

                        <!-- Password requirements -->
                       <?php if (
                        $isRegister && $name === 'password' && !$hasError
                        ): ?>
                            <small>
                                At least 8 characters, including
                                uppercase, lowercase and a number.
                            </small>

                        <?php endif; ?>

                        <!-- Field error -->
                        <?php if ($hasError): ?>

                            <p class="auth-error"
                               id="error-<?= auth_e($name) ?>">

                                <?= auth_e($errors[$name]) ?>

                            </p>

                        <?php endif; ?>

                    </div>
                <?php endforeach; ?>

            </div>

            <!-- Password visibility control -->
            <label class="auth-password-toggle">

                <input type="checkbox"
                       id="show-password">

                Show password

            </label>

            <!-- Submit button -->
            <button type="submit"
                    class="app-btn auth-submit">

                <?= $isRegister
                    ? 'Create account'
                    : 'Sign in' ?>

            </button>

        </form>

        <!-- Switch between login and register -->
        <div class="auth-switch">

            <?php if ($isRegister): ?>

                Already have an account?

                <a href="login.php">Sign in</a>

            <?php else: ?>

                Don't have an account?

                <a href="register.php">Create an account</a>

            <?php endif; ?>
        </div>

    </section>

    <!-- Back to public listings -->
    <a href="listings.php" class="auth-back">

        &larr; Back to listings

    </a>


    <p class="auth-copyright">

        &copy; <?= date('Y') ?> Campus Lost &amp; Found
        &middot; Dong-Eui University

    </p>
</main>


<!-- Password visibility -->
<script>

    const toggle = document.getElementById('show-password');

    toggle.addEventListener('change', function () {

        const passwordFields = [
            document.getElementById('password'),
            document.getElementById('confirm_password')
        ];

        passwordFields.forEach(function (field) {

            if (field) {

                field.type = toggle.checked
                    ? 'text'
                    : 'password';
            }
        });
    });
</script>
</body>
</html>