<?php
declare(strict_types=1);

require_once __DIR__ . '/claim-access.php';

// Display the shared page header.
function claim_header(
    string $title,
    string $prefix = ''
): void {
    $message = claim_take_flash();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= claim_e($title) ?> | Campus Lost & Found
    </title>

    <link rel="stylesheet"
          href="<?= claim_e($prefix) ?>assets/css/style.css">

    <link rel="stylesheet"
          href="<?= claim_e($prefix) ?>assets/css/layout.css">

    <link rel="stylesheet"
          href="<?= claim_e($prefix) ?>assets/css/forms.css">

    <style>

        .claim-container {
            max-width: 900px;
            margin: 30px auto;
            padding: 20px;
        }

        .claim-card {
            border: 1px solid #ccc;
            border-radius: 10px;
            padding: 20px;
            margin: 15px 0;
        }

        .claim-card textarea {
            width: 100%;
            min-height: 120px;
            box-sizing: border-box;
        }

        .claim-card p {
            overflow-wrap: anywhere;
        }

        .claim-card form {
            margin: 12px 0;
        }

        .claim-message {
            padding: 12px;
            border: 1px solid #888;
            border-radius: 6px;
        }

        .claim-card button {
            margin: 5px;
            padding: 8px 16px;
            cursor: pointer;
        }

        .claim-nav {
            margin: 20px 0;
        }

    </style>

</head>

<body>

<main class="claim-container">

    <h1><?= claim_e($title) ?></h1>

    <nav class="claim-nav">

        <a href="<?= $prefix ?>listings.php">
            Listings
        </a> |

        <a href="<?= $prefix ?>my-claims.php">
            My Claims
        </a>

        <?php if (
            in_array(
                current_user()['role'] ?? '',
                ['staff', 'admin'],
                true
            )
        ): ?>

            |

            <a href="<?= $prefix ?>staff/claims.php">
                Staff Claims
            </a>

        <?php endif; ?>

    </nav>

    <?php if ($message !== ''): ?>

        <p class="claim-message" role="status">

            <?= claim_e($message) ?>

        </p>

    <?php endif; ?>

<?php
}


// Display the shared page footer.
function claim_footer(): void
{
    echo '</main></body></html>';
}