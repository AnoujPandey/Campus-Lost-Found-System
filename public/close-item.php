<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Item.php';
require_once __DIR__ . '/../includes/claim-access.php';

$actor = claim_require($pdo);

claim_post();

try {
    $itemId = claim_id($_POST['item_id'] ?? null);
    $userId = (int) $actor['user_id'];

    $itemModel = new Item($pdo);

    if (!$itemModel->closeOwned($itemId, $userId)) {
        http_response_code(403);
        exit('You cannot close this item.');
    }

    claim_redirect('listings.php?closed=1');

} catch (InvalidArgumentException $e) {
    http_response_code(400);
    exit(claim_e($e->getMessage()));

} catch (DomainException $e) {
    http_response_code(409);
    exit(claim_e($e->getMessage()));

} catch (Throwable $e) {
    http_response_code(500);
    exit(claim_e(claim_error($e)));
}