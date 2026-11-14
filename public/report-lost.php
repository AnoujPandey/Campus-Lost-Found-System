
<?php
require_once __DIR__ . '/../includes/item-form-data.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Report Lost Item - Campus Lost &amp; Found</title>
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/forms.css">
</head>

<body>

    <header>
        <div class="header-inner">
            <a class="logo" href="index.html" aria-label="Campus Lost and Found home">
                <svg viewBox="0 0 48 48" aria-hidden="true">
                    <circle cx="21" cy="21" r="13" fill="#eaf2ff" stroke="#1a73e8" stroke-width="4" />
                    <path d="M31 31l9 9" stroke="#e84c1a" stroke-width="5" stroke-linecap="round" />
                    <circle cx="21" cy="21" r="4" fill="#1a73e8" />
                </svg>
                <span class="logo-text">Campus Lost <strong>&amp; Found</strong></span>
            </a>
            <nav>
                <ul>
                    <li><a href="index.html">Home</a></li>
                    <li><a href="listings.html">Items</a></li>
                    <li><a href="report-lost.php" class="active">Report Lost</a></li>
                    <li><a href="report-found.php">Report Found</a></li>
                    <li><a href="contact.html">Contact</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="form-page">

        <section class="page-title-section">
            <h1>Report a Lost Item</h1>
            <p>Fill in as much detail as possible. The more information you provide, the easier it is to reunite you
                with your belongings.</p>
        </section>

        <section class="form-section">
            <form action="#" method="POST" enctype="multipart/form-data" class="report-form">

                <input type="hidden" name="item_type" value="lost">

                <!-- Personal Information -->
                <fieldset>
                    <legend>Your Information</legend>
                    <ul class="form-list">
                        <li>
                            <label for="full-name">Full Name <span class="required">*</span></label>
                            <input type="text" id="full-name" name="full_name"
                                placeholder="e.g. Anish Kafle" required maxlength="100">
                        </li>
                        <li>
                            <label for="student-id">Student ID <span class="required">*</span></label>
                            <input type="text" id="student-id" name="student_id"
                                placeholder="e.g. 20250000" required maxlength="20">
                        </li>
                        <li>
                            <label for="email">Email Address <span class="required">*</span></label>
                            <input type="email" id="email" name="email"
                                placeholder="e.g. abcdefg@gmail.com" required>
                        </li>
                        <li>
                            <label for="phone">Contact Number</label>
                            <input type="tel" id="phone" name="phone"
                                placeholder="e.g. 010-1234-5678">
                        </li>
                    </ul>
                </fieldset>

                <!-- Item Information -->
                <fieldset>
                    <legend>Item Details</legend>
                    <ul class="form-list">
                        <li>
                            <label for="item-name">Item Name <span class="required">*</span></label>
                            <input type="text" id="item-name" name="item_name"
                                placeholder="e.g. Black Backpack" required maxlength="150">
                        </li>

                        <li>
                            <label for="category">Item Category <span class="required">*</span></label>
                            <select id="category" name="category_id" required>
                                <option value="">-- Select a category --</option>

                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['category_id'] ?>">
                                        <?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </li>

                        <li>
                            <label for="description">Description <span class="required">*</span></label>
                            <textarea id="description" name="description" rows="5"
                                placeholder="Describe the item in detail: color, brand, size, any identifying marks..."
                                required></textarea>
                        </li>
                    </ul>
                </fieldset>

                <!-- Loss Information -->
                <fieldset>
                    <legend>Where &amp; When</legend>
                    <ul class="form-list">
                        <li>
                            <label for="date-lost">Date Lost <span class="required">*</span></label>
                            <input type="date" id="date-lost" name="date_lost_found" required>
                        </li>

                        <li>
                            <label for="location">Location Lost <span class="required">*</span></label>
                            <select id="location" name="location_id" required>
                                <option value="">-- Select a location --</option>

                                <?php foreach ($locations as $location): ?>
                                    <option value="<?= (int) $location['location_id'] ?>">
                                        <?= htmlspecialchars($location['location_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </li>
                    </ul>
                </fieldset>

                <!-- Upload & Consent -->
                <fieldset>
                    <legend>Image &amp; Consent</legend>
                    <ul class="form-list">
                        <li>
                            <label for="image">Upload Item Image</label>
                            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                            <small>Optional. Accepted formats: JPG, PNG, WEBP. Max 5MB.</small>
                        </li>

                        <li class="checkbox-item">
                            <label class="checkbox-label">
                                <input type="checkbox" name="consent" value="yes" required>
                                I confirm that this information is accurate and I agree to be contacted by campus staff
                                or the finder. <span class="required">*</span>
                            </label>
                        </li>
                    </ul>
                </fieldset>

                <div class="form-actions">
                    <button type="reset" class="btn-secondary">Clear Form</button>
                    <button type="submit" class="btn-primary">Submit Lost Item Report</button>
                </div>

            </form>
        </section>

    </main>

    <footer>
        <div class="footer-inner">
            <div class="footer-col">
                <h3>Campus Lost &amp; Found</h3>
                <p>Helping the Dong-Eui University community recover lost belongings since 2026.</p>
            </div>
            <div class="footer-col">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.html">Home</a></li>
                    <li><a href="listings.html">Browse Items</a></li>
                    <li><a href="report-lost.php">Report Lost</a></li>
                    <li><a href="report-found.php">Report Found</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3>Contact</h3>
                <p>Student Affairs Office<br>
                    Building A, Room 101<br>
                    <a href="mailto:lostandfound@deu.ac.kr">lostandfound@deu.ac.kr</a>
                </p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 Campus Lost &amp; Found - Dong-Eui University. All rights reserved.</p>
        </div>
    </footer>

</body>
</html>
