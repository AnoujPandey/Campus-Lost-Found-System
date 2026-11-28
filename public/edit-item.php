<?php

declare(strict_types=1);

// =========================================
// Campus Lost & Found System
// Edit Item Report
// =========================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/upload-item-image.php';
require_once __DIR__ . '/../models/Item.php';

// Require authentication
$editActor = claim_require($pdo);

$user = current_user();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$model = new Item($pdo);

$item = ($id && $id > 0)
    ? $model->findById($id)
    : false;

// Verify ownership and report status
if (
    !$item ||
    (int) $item['user_id'] !== (int) $user['user_id'] ||
    $item['item_status'] !== 'active'
) {
    http_response_code(404);
    exit('Item not found or you do not have permission to edit it.');
}

$error = '';

$isFound = $item['item_type'] === 'found';

$typeLabel = $isFound ? 'Found' : 'Lost';

// Initialize form values from database
$values = [
    'item_name' => $item['item_name'],
    'description' => $item['description'],
    'category_id' => $item['category_id'],
    'location_id' => $item['location_id'],
    'date_lost_found' => $item['date_lost_found']
];

// Escape dynamic output
function edit_e($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}


// =========================================
// Process Update
// =========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Preserve submitted values
    $validInput = true;

    foreach (array_keys($values) as $field) {

        if (!isset($_POST[$field]) || !is_string($_POST[$field])) {

            $validInput = false;

        } else {

            $values[$field] = trim($_POST[$field]);

        }
    }

    $token = $_POST['csrf_token'] ?? null;

    if (!is_string($token) || !verify_csrf_token($token)) {

        $error = 'Your session token expired. Refresh and try again.';

    } elseif (!$validInput) {

        $error = 'Invalid form data.';

    } else {

        $name = $values['item_name'];

        $description = $values['description'];

        $categoryId = filter_var(
            $values['category_id'],
            FILTER_VALIDATE_INT
        );

        $locationId = filter_var(
            $values['location_id'],
            FILTER_VALIDATE_INT
        );

        $date = $values['date_lost_found'];

        // Validate date
        $validDate =
            preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) &&
            checkdate(
                (int) substr($date, 5, 2),
                (int) substr($date, 8, 2),
                (int) substr($date, 0, 4)
            ) &&
            $date <= date('Y-m-d');

        // Validate submitted information
        if ($name === '' || mb_strlen($name) > 150) {

            $error = 'Enter a valid item name (maximum 150 characters).';

        } elseif (
            $description === '' ||
            mb_strlen($description) > 5000
        ) {

            $error = 'Enter a valid description (maximum 5000 characters).';

        } elseif (
            !$categoryId || $categoryId < 1 ||
            !$locationId || $locationId < 1
        ) {

            $error = 'Choose a valid category and location.';

        } elseif (!$validDate) {

            $error = 'Choose a valid date that is not in the future.';

        } else {

            $imagePath = null;

            try {

                // Verify selected category
                $stmt = $pdo->prepare(
                    'SELECT 1 FROM categories WHERE category_id = ?'
                );

                $stmt->execute([$categoryId]);

                $categoryExists = $stmt->fetchColumn();

                // Verify selected location
                $stmt = $pdo->prepare(
                    'SELECT 1 FROM locations WHERE location_id = ?'
                );

                $stmt->execute([$locationId]);

                $locationExists = $stmt->fetchColumn();

                if (!$categoryExists || !$locationExists) {

                    $error = 'Choose a valid category and location.';

                } else {

                    // Upload replacement image if provided
                    if (
                        isset($_FILES['image']) &&
                        ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE)
                            !== UPLOAD_ERR_NO_FILE
                    ) {

                        $imagePath = uploadItemImage($_FILES['image']);

                    }

                    // Update report
                    $saved = $model->updateOwned(
                        (int) $id,
                        (int) $user['user_id'],
                        [
                            'category_id' => $categoryId,
                            'location_id' => $locationId,
                            'item_name' => $name,
                            'description' => $description,
                            'date_lost_found' => $date,
                            'image_path' => $imagePath
                        ]
                    );

                    if (!$saved) {

                        throw new RuntimeException(
                            'The report is no longer editable.'
                        );

                    }

                    // Remove the previous managed upload only after the DB update succeeds.
                    $oldImagePath = (string) ($item['image_path'] ?? '');
                    if (
                        $imagePath !== null &&
                        $oldImagePath !== '' &&
                        $oldImagePath !== $imagePath &&
                        preg_match('~^uploads/items/[a-f0-9]{32}\\.(jpg|jpeg|png|webp)$~D', $oldImagePath)
                    ) {
                        $oldImageFile = dirname(__DIR__) . '/' . $oldImagePath;
                        if (is_file($oldImageFile)) {
                            unlink($oldImageFile);
                        }
                    }

                    // Return to item details
                    header('Location: item-detail.php?id=' . (int) $id);
                    exit;
                }

            } catch (Throwable $e) {

                // Remove newly uploaded image if update fails
                if (
                    $imagePath &&
                    preg_match(
                        '~^uploads/items/[a-f0-9]{32}\.(jpg|jpeg|png|webp)$~D',
                        $imagePath
                    )
                ) {

                    $uploadedFile = dirname(__DIR__) . '/' . $imagePath;

                    if (is_file($uploadedFile)) {

                        unlink($uploadedFile);

                    }
                }

                error_log('Item update failed: ' . $e->getMessage());

                $error = 'The report could not be updated. Please try again.';
            }
        }
    }
}


// =========================================
// Load Categories and Locations
// =========================================

$stmt = $pdo->prepare(
    'SELECT category_id, category_name
     FROM categories
     ORDER BY category_name'
);

$stmt->execute();

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    'SELECT location_id, location_name
     FROM locations
     ORDER BY location_name'
);

$stmt->execute();

$locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Edit Report | Campus Lost &amp; Found</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/forms.css">
    <link rel="stylesheet" href="assets/css/app.css">

    <style>

        .edit-wrapper {
            max-width: 850px;
            margin: 0 auto;
        }

        .edit-back {
            display: inline-block;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .edit-intro {
            margin-bottom: 24px;
        }

        .edit-intro h2 {
            margin: 12px 0 6px;
        }

        .edit-intro p {
            color: #64748b;
        }

        .edit-section {
            padding-bottom: 24px;
            margin-bottom: 24px;
            border-bottom: 1px solid #e2e8f0;
        }

        .edit-section h3 {
            font-size: 16px;
            margin-bottom: 18px;
        }

        .edit-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .edit-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }

        .edit-field label {
            font-size: 13px;
            font-weight: 600;
        }

        .edit-field small {
            color: #64748b;
            font-size: 12px;
        }

        .edit-full {
            grid-column: 1 / -1;
        }

        /* Current image and upload */

        .edit-image-grid {
            display: grid;
            grid-template-columns: 200px minmax(0, 1fr);
            gap: 20px;
            align-items: stretch;
        }

        .edit-current-image {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px;
            text-align: center;
        }

        .edit-current-image img {
            display: block;
            width: 100%;
            height: 150px;
            object-fit: contain;
            border-radius: 6px;
        }

        .edit-current-image p {
            color: #64748b;
            font-size: 12px;
            margin: 10px 0 0;
        }

        .edit-no-image {
            min-height: 150px;
            display: grid;
            place-items: center;
            color: #64748b;
            font-size: 13px;
        }

        .edit-upload {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            padding: 20px;
        }

        .edit-upload label {
            font-size: 14px;
            font-weight: 600;
        }

        .edit-upload p {
            font-size: 13px;
            color: #64748b;
            margin: 8px 0 15px;
        }

        .edit-upload input[type="file"] {
            width: 100%;
            background: white;
            cursor: pointer;
        }

        .edit-upload input::file-selector-button {
            background: #eff6ff;
            color: #2563eb;
            border: 0;
            border-radius: 5px;
            padding: 8px 12px;
            margin-right: 8px;
            cursor: pointer;
        }

        .edit-upload small {
            color: #64748b;
            font-size: 12px;
        }

        .edit-preview {
            display: block;
            max-width: 100%;
            max-height: 180px;
            object-fit: contain;
            border-radius: 8px;
            margin-top: 15px;
        }

        .edit-preview[hidden] {
            display: none;
        }

        .edit-notice {
            padding: 12px 16px;
            background: #eff6ff;
            color: #1d4ed8;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 22px;
        }

        .edit-error {
            padding: 12px 16px;
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 22px;
        }

        .edit-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 12px;
        }

        @media (max-width: 600px) {

            .edit-grid,
            .edit-image-grid {
                grid-template-columns: 1fr;
            }

            .edit-wrapper .app-panel {
                padding: 18px;
            }

            .edit-actions {
                flex-direction: column;
            }

            .edit-actions .app-btn {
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

            <div class="app-brand">

                <div class="app-logo">LF</div>

                <div>

                    <h1>Campus Lost &amp; Found</h1>

                    <p>Dong-Eui University</p>

                </div>

            </div>

            <div class="app-user">

                <span>
                    <?= edit_e($user['full_name']) ?>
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

            </div>

        </div>

        <nav class="app-nav" aria-label="Main navigation">

            <a href="listings.php">All Items</a>

            <a href="listings.php?type=lost">Lost Items</a>

            <a href="listings.php?type=found">Found Items</a>

            <?php if ($editActor['role_name'] === 'user'): ?>
<a href="my-claims.php">My Claims</a>
<?php endif; ?>

            <?php if ($editActor['role_name'] === 'user'): ?>
<a href="report-lost.php">+ Report Lost</a>
<?php endif; ?>

            <a href="report-found.php"
               class="app-nav-primary">

                + Report Found

            </a>

        </nav>
<?php if (in_array($editActor['role_name'], ['staff', 'admin'], true)): ?>
    <nav class="app-nav" aria-label="Staff management">
        <a href="staff/claims.php">Staff Claims</a>
        <a href="staff/items.php">Returns &amp; Expiry</a>
        <a href="staff/activity-logs.php">Activity Logs</a>
    </nav>
<?php endif; ?>


    </div>

</header>

<!-- ================= MAIN CONTENT ================= -->

<main class="app-container app-main">

    <div class="edit-wrapper">

        <a href="item-detail.php?id=<?= (int) $id ?>"
           class="edit-back">

            &larr; Back to item details

        </a>

        <div class="edit-intro">

            <div class="app-badges">

                <span class="app-badge app-badge-<?=
                    $isFound ? 'found' : 'lost'
                ?>">

                    <?= $typeLabel ?> Item

                </span>

                <span class="app-badge">Active</span>

            </div>

            <h2>Edit your report</h2>

            <p>
                Update the information and photograph of your
                existing <?= strtolower($typeLabel) ?> item report.
            </p>

        </div>

        <section class="app-panel">

            <div class="edit-notice">

                Editing report #<?= str_pad(
                    (string) $id,
                    3,
                    '0',
                    STR_PAD_LEFT
                ) ?>

                &middot;

                <?= edit_e($item['item_name']) ?>

            </div>

            <?php if ($error !== ''): ?>

                <div class="edit-error" role="alert">

                    <?= edit_e($error) ?>

                </div>

            <?php endif; ?>

            <form method="post"
                  enctype="multipart/form-data"
                  action="edit-item.php?id=<?= (int) $id ?>">

                <?= csrf_field() ?>

                <!-- ================= ITEM INFORMATION ================= -->

                <section class="edit-section">

                    <h3>1. Item information</h3>

                    <div class="edit-grid">

                        <div class="edit-field">

                            <label for="item_name">

                                Item name
                                <span class="required">*</span>

                            </label>

                            <input
                                type="text"
                                id="item_name"
                                name="item_name"
                                maxlength="150"
                                value="<?= edit_e($values['item_name']) ?>"
                                required
                            >

                        </div>

                        <div class="edit-field">

                            <label for="category_id">

                                Category
                                <span class="required">*</span>

                            </label>

                            <select
                                id="category_id"
                                name="category_id"
                                required
                            >

                                <option value="">Select category</option>

                                <?php foreach ($categories as $category): ?>

                                    <option
                                        value="<?= (int) $category['category_id'] ?>"

                                        <?= (string) $category['category_id'] ===
                                            (string) $values['category_id']
                                            ? 'selected' : '' ?>
                                    >

                                        <?= edit_e($category['category_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="edit-field edit-full">

                            <label for="description">

                                Description
                                <span class="required">*</span>

                            </label>

                            <textarea
                                id="description"
                                name="description"
                                rows="5"
                                maxlength="5000"
                                required
                            ><?= edit_e($values['description']) ?></textarea>

                            <small>
                                Describe the item clearly without
                                exposing sensitive personal information.
                            </small>

                        </div>

                    </div>

                </section>

                <!-- ================= DATE AND LOCATION ================= -->

                <section class="edit-section">

                    <h3>2. Where and when</h3>

                    <div class="edit-grid">

                        <div class="edit-field">

                            <label for="date_lost_found">

                                Date <?= strtolower($typeLabel) ?>
                                <span class="required">*</span>

                            </label>

                            <input
                                type="date"
                                id="date_lost_found"
                                name="date_lost_found"
                                max="<?= date('Y-m-d') ?>"
                                value="<?= edit_e(
                                    $values['date_lost_found']
                                ) ?>"
                                required
                            >

                        </div>

                        <div class="edit-field">

                            <label for="location_id">

                                <?= $isFound
                                    ? 'Location found'
                                    : 'Location lost' ?>

                                <span class="required">*</span>

                            </label>

                            <select
                                id="location_id"
                                name="location_id"
                                required
                            >

                                <option value="">Select location</option>

                                <?php foreach ($locations as $location): ?>

                                    <option
                                        value="<?= (int) $location['location_id'] ?>"

                                        <?= (string) $location['location_id'] ===
                                            (string) $values['location_id']
                                            ? 'selected' : '' ?>
                                    >

                                        <?= edit_e($location['location_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>

                </section>

                <!-- ================= PHOTOGRAPH ================= -->

                <section class="edit-section">

                    <h3>3. Item photograph</h3>

                    <div class="edit-image-grid">

                        <!-- Current photograph -->

                        <div class="edit-current-image">

                            <?php if (!empty($item['image_path'])): ?>

                                <img
                                    src="image.php?file=<?= rawurlencode(
                                        basename($item['image_path'])
                                    ) ?>"
                                    alt="<?= edit_e($item['item_name']) ?>"
                                >

                                <p>Current photograph</p>

                            <?php else: ?>

                                <div class="edit-no-image">

                                    No photograph available

                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- Replacement photograph -->

                        <div class="edit-upload">

                            <label for="image">
                                Replace photograph (optional)
                            </label>

                            <p>
                                Choose a new photograph to replace
                                the existing one.
                            </p>

                            <input
                                type="file"
                                id="image"
                                name="image"
                                accept="image/jpeg,image/png,image/webp"
                            >

                            <p>

                                <small>
                                    JPG, PNG or WEBP.
                                    Maximum file size: 5MB.
                                </small>

                            </p>

                            <small>
                                Leave empty to keep your current photograph.
                            </small>

                            <img
                                id="image-preview"
                                class="edit-preview"
                                alt="New photograph preview"
                                hidden
                            >

                        </div>

                    </div>

                </section>

                <!-- ================= FORM ACTIONS ================= -->

                <div class="edit-actions">

                    <a href="item-detail.php?id=<?= (int) $id ?>"
                       class="app-btn app-btn-secondary">

                        Cancel

                    </a>

                    <button type="submit" class="app-btn">

                        Save changes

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

<!-- ================= IMAGE PREVIEW ================= -->

<script>

    const imageInput = document.getElementById('image');

    const imagePreview = document.getElementById('image-preview');

    let previewUrl = null;

    imageInput.addEventListener('change', function () {

        if (previewUrl) {

            URL.revokeObjectURL(previewUrl);

            previewUrl = null;

        }

        imagePreview.hidden = true;

        imagePreview.removeAttribute('src');

        const file = imageInput.files[0];

        if (!file) {
            return;
        }

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!allowedTypes.includes(file.type)) {

            alert('Please select a JPG, PNG or WEBP image.');

            imageInput.value = '';

            return;
        }

        if (file.size > 5 * 1024 * 1024) {

            alert('The image must not exceed 5MB.');

            imageInput.value = '';

            return;
        }

        previewUrl = URL.createObjectURL(file);

        imagePreview.src = previewUrl;

        imagePreview.hidden = false;

    });

</script>

</body>
</html>