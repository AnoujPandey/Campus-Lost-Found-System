
<?php

require_once __DIR__ . '/../config/db.php';

// Get all item categories
$categories = $pdo->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name"
)->fetchAll();

// Get all campus locations
$locations = $pdo->query(
    "SELECT location_id, location_name
     FROM locations
     ORDER BY location_name"
)->fetchAll();
