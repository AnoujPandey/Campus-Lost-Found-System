<?php

// =========================================
// Campus Lost & Found System
// Common Website Header
// =========================================

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/portal-nav.php';


// 1. Start secure session

start_auth_session();


// 2. Retrieve current authenticated account

$headerUser = current_user();

$is_logged_in = $headerUser !== null;

$role = $headerUser['role'] ?? 'guest';

$is_staff = $role === 'staff';
$is_admin = $role === 'admin';
$is_student = $role === 'user';


// 3. Determine the application base URL

$scriptDirectory = str_replace(
    '\\',
    '/',
    dirname($_SERVER['SCRIPT_NAME'] ?? '/public/')
);

if (in_array(
    basename($scriptDirectory),
    ['admin', 'staff'],
    true
)) {
    $scriptDirectory = dirname($scriptDirectory);
}

$base_url = rtrim($scriptDirectory, '/') . '/';

$safe_base_url = htmlspecialchars(
    $base_url,
    ENT_QUOTES,
    'UTF-8'
);


// 4. Determine the current page

$scriptPath = str_replace(
    '\\',
    '/',
    $_SERVER['SCRIPT_NAME'] ?? ''
);

$currentPage = substr(
    $scriptPath,
    strlen($base_url)
);

// Preserve compatibility with existing pages
$current_page = basename($scriptPath);


// 5. Determine the correct dashboard

$homePage = $is_logged_in
    ? auth_dashboard($role)
    : 'listings.php';

$homeUrl = htmlspecialchars(
    $base_url . $homePage,
    ENT_QUOTES,
    'UTF-8'
);


// 6. Navigation helper for existing pages

function app_nav_active(
    string $page,
    string $currentPage
): string {
    return $page === $currentPage
        ? 'active'
        : '';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Campus Lost &amp; Found</title>

    <link rel="stylesheet"
          href="<?= $safe_base_url ?>assets/css/style.css">

    <link rel="stylesheet"
          href="<?= $safe_base_url ?>assets/css/layout.css">

    <link rel="stylesheet"
          href="<?= $safe_base_url ?>assets/css/forms.css">

    <link rel="stylesheet"
          href="<?= $safe_base_url ?>assets/css/app.css">

</head>

<body class="app-page">


<!-- ================= COMMON HEADER ================= -->

<header class="app-header">

    <div class="app-container">

        <div class="app-header-inner">


            <!-- University branding -->

            <a class="app-brand"
               href="<?= $homeUrl ?>"
               style="text-decoration:none;color:inherit;">

                <img
                    class="app-logo"
                    src="<?= $safe_base_url ?>assets/images/dong-eui-university-logo.webp"
                    alt="Dong-Eui University logo"
                    width="56"
                    height="56"
                >

                <div>

                    <h1>Campus Lost &amp; Found</h1>

                    <p>Dong-Eui University</p>

                </div>

            </a>


            <!-- Account information -->

            <div class="app-user">

                <?php if ($is_logged_in): ?>


                    <!-- Display current user's name -->

                    <span>

                        <?= htmlspecialchars(
                            $headerUser['full_name'],
                            ENT_QUOTES | ENT_SUBSTITUTE,
                            'UTF-8'
                        ) ?>

                    </span>


                    <!-- Profile button -->

                    <a href="<?= $safe_base_url ?>profile.php"
                       class="app-btn app-btn-secondary">

                        My Profile

                    </a>


                    <!-- Secure logout form -->

                    <form method="post"
                          action="<?= $safe_base_url ?>logout.php">

                        <?= csrf_field() ?>

                        <button type="submit"
                                class="app-btn app-btn-secondary">

                            Log out

                        </button>

                    </form>


                <?php else: ?>


                    <!-- Guest login button -->

                    <a href="<?= $safe_base_url ?>login.php"
                       class="app-btn app-btn-secondary">

                        Log in

                    </a>


                    <!-- Guest registration button -->

                    <a href="<?= $safe_base_url ?>register.php"
                       class="app-btn">

                        Register

                    </a>


                <?php endif; ?>

            </div>

        </div>


        <!-- ================= ROLE-BASED NAVIGATION ================= -->

        <?php

        render_portal_nav(
            $base_url,
            $currentPage
        );

        ?>

    </div>

</header>


<!-- ================= MAIN CONTENT ================= -->

<main class="app-container app-main">
