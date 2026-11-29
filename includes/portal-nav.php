<?php
declare(strict_types=1);

// Common Role-Based Navigation
require_once __DIR__ . '/auth.php';


// Get navigation links according to account role
function portal_nav_links(string $role): array
{
    switch ($role) {

        // Student navigation
        case 'user':

            return [
                'Listings' => 'listings.php',
                'Report Lost' => 'report-lost.php',
                'Report Found' => 'report-found.php',
                'My Reports' => 'my-reports.php',
                'My Claims' => 'my-claims.php',
                'Notifications' => 'notifications.php',
                'Contact' => 'contact.php',
                'Profile' => 'profile.php'
            ];


        // Staff navigation
        case 'staff':

            return [
                'Staff Dashboard' => 'staff/dashboard.php',
                'Listings' => 'listings.php',
                'Verify Found Reports' => 'staff/verify-found.php',
                'Receive Found Item' => 'staff/receive-found.php',
                'Walk-in Claims' => 'staff/walk-in-claims.php',
                'Manage Claims' => 'staff/claims.php',
                'Returns & Expiry' => 'staff/items.php',
                'Activity Logs' => 'staff/activity-logs.php',
                'Profile' => 'profile.php'
            ];


        // Administrator navigation
        case 'admin':

            return [
                'Admin Dashboard' => 'admin/dashboard.php',
                'Manage Accounts' => 'admin/users.php',
                'Browse Reports' => 'listings.php',
                'Claims' => 'staff/claims.php',
                'Verify Found Reports' => 'staff/verify-found.php',
                'Receive Found Item' => 'staff/receive-found.php',
                'Activity Logs' => 'staff/activity-logs.php',
                'Profile' => 'profile.php'
            ];


        // Guest navigation
        default:

            return [
                'Listings' => 'listings.php',
                'Contact' => 'contact.php',
                'Login' => 'login.php',
                'Register' => 'register.php'
            ];
    }
}


//  Display navigation menu
function render_portal_nav(
    string $prefix = '',
    string $currentPage = ''
): void {

    $user = current_user();

    $role = $user['role'] ?? 'guest';

    $links = portal_nav_links($role);

    echo '<nav class="app-nav" aria-label="Main navigation">';

    foreach ($links as $label => $page) {

        // Always render the complete role menu on every page.
        // Do not let the current page or file-existence checks shrink
        // the navigation when moving between Listings and report forms.

        // Highlight current page
        $isActive = $currentPage === $page;

        $class = $isActive ? 'active' : '';

        $url = htmlspecialchars(
            $prefix . $page,
            ENT_QUOTES,
            'UTF-8'
        );

        $safeLabel = htmlspecialchars(
            $label,
            ENT_QUOTES,
            'UTF-8'
        );

        echo '<a href="' . $url . '" class="' . $class . '"';

        if ($isActive) {
            echo ' aria-current="page"';
        }

        echo '>' . $safeLabel . '</a>';
    }

    echo '</nav>';
}
?>