<?php

require_once __DIR__ . '/portal-nav.php';

// Campus Lost & Found System
// Shared Lost and Found Report Form

$isFound = $itemType === 'found';
$typeLabel = $isFound ? 'Found' : 'Lost';

$viewer = current_user();

$reportRole = (string) ($reportActor['role_name'] ?? '');

// Determine current page
$currentPage = $isFound
    ? 'report-found.php'
    : 'report-lost.php';

// Determine return destination
$dashboard = $viewer
    ? auth_dashboard($viewer['role'])
    : 'listings.php';

$dashboardLabel = match ($viewer['role'] ?? 'guest') {
    'admin' => 'Back to Admin Dashboard',
    'staff' => 'Back to Staff Portal',
    default => 'Back to listings'
};


// Prevent XSS
function report_e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}


// Preserve entered values when validation fails
function report_old(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value) ? $value : '';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        Report <?= $typeLabel ?> Item | Campus Lost &amp; Found
    </title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/forms.css">
    <link rel="stylesheet" href="assets/css/app.css?v=2">

    <style>

        .report-wrapper {
            max-width: 850px;
            margin: 0 auto;
        }

        .report-back {
            display: inline-block;
            margin-bottom: 18px;
            font-size: 13px;
            font-weight: 600;
        }

        .report-intro {
            margin-bottom: 24px;
        }

        .report-intro p {
            color: #64748b;
            margin: 6px 0;
        }

        .report-section {
            margin-bottom: 26px;
            padding-bottom: 26px;
            border-bottom: 1px solid #e2e8f0;
        }

        .report-section h3 {
            margin-bottom: 18px;
            font-size: 16px;
        }

        .report-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .report-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }

        .report-field label {
            font-size: 13px;
            font-weight: 600;
        }

        .report-full {
            grid-column: 1 / -1;
        }

        .report-field small {
            color: #64748b;
            font-size: 12px;
        }

        .report-upload {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            padding: 24px;
            text-align: center;
        }

        .report-upload p {
            margin: 5px 0 14px;
            color: #64748b;
        }

        .report-upload input[type="file"] {
            background: white;
            cursor: pointer;
        }

        .report-upload input::file-selector-button {
            background: #eff6ff;
            color: #2563eb;
            border: 0;
            border-radius: 5px;
            padding: 8px 12px;
            margin-right: 10px;
            cursor: pointer;
        }

        .report-consent {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 16px;
            border-radius: 8px;
            background: #f8fafc;
        }

        .report-consent input {
            margin-top: 4px;
            accent-color: #2563eb;
            flex-shrink: 0;
        }

        .report-consent label {
            font-size: 13px;
            font-weight: 400;
            cursor: pointer;
        }

        .report-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 24px;
        }

        .report-notice {
            background: #eff6ff;
            color: #1d4ed8;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .report-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {

            .report-grid {
                grid-template-columns: 1fr;
            }

            .report-wrapper .app-panel {
                padding: 18px;
            }

            .report-upload {
                padding: 16px;
            }

            .report-actions {
                flex-direction: column;
            }

            .report-actions .app-btn {
                width: 100%;
            }
        }

    </style>

</head>

<body class="app-page">


<!-- ================= HEADER ================= -->

<header class="app-header">

    <div class="app-container">

        <div class="app-header-inner">


            <!-- University branding -->

            <a class="app-brand"
               href="<?= report_e($dashboard) ?>"
               style="text-decoration:none;color:inherit;">

                <img class="app-logo" src="assets/branding/deu-logo.webp" alt="Dong-Eui University logo" width="56" height="56">

                <div>

                    <h1>Campus Lost &amp; Found</h1>

                    <p>Dong-Eui University</p>

                </div>

            </a>


            <!-- User account controls -->

            <div class="app-user">

                <?php if ($viewer): ?>

                    <span>

                        <?= report_e($viewer['full_name']) ?>

                    </span>

                    <a href="profile.php"
                       class="app-btn app-btn-secondary">

                        My Profile

                    </a>

                    <form method="post" action="logout.php">

                        <?= csrf_field() ?>

                        <button type="submit"
                                class="app-btn app-btn-secondary">

                            Log out

                        </button>

                    </form>

                <?php else: ?>

                    <a href="login.php"
                       class="app-btn app-btn-secondary">

                        Log in

                    </a>

                    <a href="register.php"
                       class="app-btn">

                        Register

                    </a>

                <?php endif; ?>

            </div>

        </div>


        <!-- ================= COMMON ROLE-BASED NAVIGATION ================= -->

        <?php render_portal_nav('', $currentPage); ?>


    </div>

</header>


<!-- ================= MAIN CONTENT ================= -->

<main class="app-container app-main">

    <div class="report-wrapper">


        <!-- Back to appropriate dashboard -->

        <a href="<?= report_e($dashboard) ?>"
           class="report-back">

            &larr; <?= report_e($dashboardLabel) ?>

        </a>


        <!-- Report introduction -->

        <div class="report-intro">

            <div class="app-badges">

                <span class="app-badge app-badge-<?=
                    $isFound ? 'found' : 'lost'
                ?>">

                    <?= $typeLabel ?> Item Report

                </span>

            </div>

            <h2 style="margin-top: 12px;">

                Report a <?= strtolower($typeLabel) ?> item

            </h2>

            <?php if ($isFound): ?>

                <p>

                    Found something on campus? Provide its details
                    to help return it to its owner.

                </p>

            <?php else: ?>

                <p>

                    Describe your missing belongings so other
                    students and campus staff can help find them.

                </p>

            <?php endif; ?>

        </div>


        <!-- ================= REPORT FORM ================= -->

        <section class="app-panel">

            <div class="report-notice">

                You are submitting this report using your
                signed-in campus account.

            </div>


            <!-- Display form validation errors -->

            <?php if ($formError !== ''): ?>

                <div class="report-error" role="alert">

                    <?= report_e($formError) ?>

                </div>

            <?php endif; ?>


            <form method="post"
                  enctype="multipart/form-data">

                <?= csrf_field() ?>


                <!-- ================= ITEM INFORMATION ================= -->

                <section class="report-section">

                    <h3>1. Item information</h3>

                    <div class="report-grid">


                        <!-- Item name -->

                        <div class="report-field">

                            <label for="item-name">

                                Item name
                                <span class="required">*</span>

                            </label>

                            <input
                                type="text"
                                id="item-name"
                                name="item_name"
                                placeholder="<?= $isFound
                                    ? 'e.g. Black Wallet'
                                    : 'e.g. Black Backpack' ?>"
                                value="<?= report_e(
                                    report_old('item_name')
                                ) ?>"
                                maxlength="150"
                                required
                            >

                        </div>


                        <!-- Category -->

                        <div class="report-field">

                            <label for="category">

                                Category
                                <span class="required">*</span>

                            </label>

                            <select id="category"
                                    name="category_id"
                                    required>

                                <option value="">

                                    Select a category

                                </option>

                                <?php foreach ($categories as $category): ?>

                                    <option
                                        value="<?= (int) $category['category_id'] ?>"

                                        <?= report_old('category_id') ===
                                            (string) $category['category_id']
                                            ? 'selected' : '' ?>
                                    >

                                        <?= report_e(
                                            $category['category_name']
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- Description -->

                        <div class="report-field report-full">

                            <label for="description">

                                Description
                                <span class="required">*</span>

                            </label>

                            <textarea
                                id="description"
                                name="description"
                                rows="5"
                                maxlength="5000"
                                placeholder="Describe the colour, brand, size and appearance of the item..."
                                required
                            ><?= report_e(report_old('description')) ?></textarea>

                            <small>

                                Do not include passwords, private ID
                                numbers or other sensitive information.

                            </small>

                        </div>

                    </div>

                </section>


                <!-- ================= LOCATION AND DATE ================= -->

                <section class="report-section">

                    <h3>2. Where and when</h3>

                    <div class="report-grid">


                        <!-- Date -->

                        <div class="report-field">

                            <label for="item-date">

                                Date <?= strtolower($typeLabel) ?>

                                <span class="required">*</span>

                            </label>

                            <input
                                type="date"
                                id="item-date"
                                name="date_lost_found"
                                max="<?= date('Y-m-d') ?>"
                                value="<?= report_e(
                                    report_old('date_lost_found')
                                ) ?>"
                                required
                            >

                        </div>


                        <!-- Campus location -->

                        <div class="report-field">

                            <label for="location">

                                <?= $isFound
                                    ? 'Where is the item now?'
                                    : 'Location lost' ?>

                                <span class="required">*</span>

                            </label>

                            <select id="location"
                                    name="location_id"
                                    required>

                                <option value="">

                                    Select campus location

                                </option>

                                <?php foreach ($locations as $location): ?>

                                    <option
                                        value="<?= (int) $location['location_id'] ?>"

                                        <?= report_old('location_id') ===
                                            (string) $location['location_id']
                                            ? 'selected' : '' ?>
                                    >

                                        <?= report_e(
                                            $location['location_name']
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>

                </section>


                <!-- ================= IMAGE UPLOAD ================= -->

                <section class="report-section">

                    <h3>3. Item photograph</h3>

                    <div class="report-upload">

                        <label for="image">

                            Upload a photograph

                        </label>

                        <p>

                            A clear photograph can help identify
                            the item more easily.

                        </p>

                        <input
                            type="file"
                            id="image"
                            name="image"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <p>

                            <small>

                                Optional &middot; JPG, PNG or WEBP
                                &middot; Maximum 5MB

                            </small>

                        </p>

                        <small>

                            Cover personal information before uploading.

                        </small>

                    </div>

                </section>


                <!-- ================= CONFIRMATION ================= -->

                <div class="report-consent">

                    <input
                        type="checkbox"
                        id="consent"
                        name="consent"
                        value="yes"
                        <?= report_old('consent') === 'yes'
                            ? 'checked' : '' ?>
                        required
                    >

                    <label for="consent">

                        <?php if ($isFound): ?>

                            I confirm that I have handled this item
                            safely and provided accurate information.

                        <?php else: ?>

                            I confirm that this information is accurate
                            and agree to be contacted regarding this report.

                        <?php endif; ?>

                        <span class="required">*</span>

                    </label>

                </div>


                <!-- ================= SUBMIT BUTTONS ================= -->

                <div class="report-actions">

                    <a href="<?= report_e($currentPage) ?>"
                       class="app-btn app-btn-secondary">

                        Clear Form

                    </a>

                    <button type="submit"
                            class="app-btn">

                        Submit <?= $typeLabel ?> Report

                    </button>

                </div>

            </form>

        </section>

    </div>

</main>


<!-- ================= FOOTER ================= -->

<footer class="app-footer">

    &copy; <?= date('Y') ?> Campus Lost &amp; Found

    &middot; Dong-Eui University

</footer>

</body>
</html>