<?php
declare(strict_types=1);

// Shared navigation for every page.
require_once __DIR__ . '/auth.php';

/**
 * Return the same ordered navigation for each page within a role.
 * Only the links available to that role are shown.
 */
function portal_nav_links(string $role): array
{
    $links = [
        'All Items' => 'listings.php',
        'Lost Items' => 'listings.php?type=lost',
        'Found Items' => 'listings.php?type=found',
    ];

    switch ($role) {
        case 'user':
            return $links + [
                'Report Lost' => 'report-lost.php',
                'Report Found' => 'report-found.php',
                'My Claims' => 'my-claims.php',
                'Contact' => 'contact.php',
                'My Profile' => 'profile.php',
            ];

        case 'staff':
            return $links + [
                'Staff Claims' => 'staff/claims.php',
                'Returns & Expiry' => 'staff/items.php',
                'Activity Logs' => 'staff/activity-logs.php',
                'Contact' => 'contact.php',
                'My Profile' => 'profile.php',
            ];

        case 'admin':
            return $links + [
                'Admin Dashboard' => 'admin/dashboard.php',
                'Manage Accounts' => 'admin/users.php',
                'Staff Claims' => 'staff/claims.php',
                'Returns & Expiry' => 'staff/items.php',
                'Activity Logs' => 'staff/activity-logs.php',
                'Contact' => 'contact.php',
                'My Profile' => 'profile.php',
            ];

        default:
            return $links + [
                'Report Lost' => 'report-lost.php',
                'Report Found' => 'report-found.php',
                'Contact' => 'contact.php',
                'Log in' => 'login.php',
                'Register' => 'register.php',
            ];
    }
}

/**
 * Render the shared navigation. Query-string links are compared exactly
 * so All Items, Lost Items, and Found Items get the correct active state.
 */
function render_portal_nav(
    string $prefix = '',
    string $currentPage = ''
): void {
    $user = current_user();
    $role = $user['role'] ?? 'guest';
    $links = portal_nav_links($role);

    $currentPath = (string) (parse_url($currentPage, PHP_URL_PATH) ?: $currentPage);
    $currentQuery = (string) (parse_url($currentPage, PHP_URL_QUERY) ?: '');

    echo '<nav class="app-nav" aria-label="Main navigation">';

    foreach ($links as $label => $page) {
        $linkPath = (string) (parse_url($page, PHP_URL_PATH) ?: $page);
        $linkQuery = (string) (parse_url($page, PHP_URL_QUERY) ?: '');

        // Hide links whose destination page is not implemented.
        $filePath = __DIR__ . '/../public/' . $linkPath;
        if (!is_file($filePath)) {
            continue;
        }

        $isActive = $currentPath === $linkPath
            && $currentQuery === $linkQuery;

        $url = htmlspecialchars($prefix . $page, ENT_QUOTES, 'UTF-8');
        $safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $class = $isActive ? 'active' : '';

        echo '<a href="' . $url . '" class="' . $class . '"';
        if ($isActive) {
            echo ' aria-current="page"';
        }
        echo '>' . $safeLabel . '</a>';
    }

    echo '</nav>';
}
