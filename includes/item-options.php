<?php
declare(strict_types=1);

// Shared category/location helpers for reporting and editing.
// Custom names use the existing normalized lookup tables and foreign keys.
function item_is_other(string $name): bool
{
    return in_array(strtolower(trim($name)), ['other', 'others'], true);
}

function item_custom_name($value, int $limit, string $label): string
{
    if (!is_string($value)) {
        throw new InvalidArgumentException('Enter a valid ' . $label . '.');
    }
    $name = trim($value);
    if ($name === '' || item_is_other($name) ||
        preg_match('/[\p{C}<>]/u', $name) !== 0 ||
        mb_strlen($name, 'UTF-8') > $limit) {
        throw new InvalidArgumentException(
            'Specify a valid ' . $label . ' (maximum ' . $limit . ' characters).'
        );
    }
    return preg_replace('/ +/', ' ', $name);
}

// Must be called inside the transaction that saves the report.
function item_resolve_choice(PDO $db, string $kind, $choice, $custom): int
{
    if ($kind === 'category') {
        $selectId = 'SELECT category_name FROM categories WHERE category_id = ?';
        $insert = 'INSERT INTO categories (category_name) VALUES (?)
                   ON DUPLICATE KEY UPDATE category_id = LAST_INSERT_ID(category_id)';
        $limit = 100;
    } elseif ($kind === 'location') {
        $selectId = 'SELECT location_name FROM locations WHERE location_id = ?';
        $insert = 'INSERT INTO locations (location_name) VALUES (?)
                   ON DUPLICATE KEY UPDATE location_id = LAST_INSERT_ID(location_id)';
        $limit = 150;
    } else {
        throw new InvalidArgumentException('Invalid report field.');
    }

    if ($choice === 'other') {
        $name = item_custom_name($custom, $limit, $kind);
        $stmt = $db->prepare($insert);
        $stmt->execute([$name]);
        return (int) $db->lastInsertId();
    }

    $id = filter_var($choice, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        throw new InvalidArgumentException('Choose a valid ' . $kind . '.');
    }
    $stmt = $db->prepare($selectId);
    $stmt->execute([$id]);
    $name = $stmt->fetchColumn();
    if ($name === false || item_is_other((string) $name)) {
        throw new InvalidArgumentException('Choose a valid ' . $kind . ' or specify Other.');
    }
    return (int) $id;
}

// Render the same options and manual entry on all three forms.
// Legacy database rows named Other/Others are represented by one option.
function item_choice_field(string $id, string $kind, array $rows, string $selected, string $custom = ''): void
{
    $key = $kind . '_id';
    $nameKey = $kind . '_name';
    foreach ($rows as $row) {
        if ((string) $row[$key] === $selected && item_is_other($row[$nameKey])) {
            $selected = 'other';
        }
    }
    $escape = static function ($value): string {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };
    $limit = $kind === 'category' ? 100 : 150;
    ?>
    <select id="<?= $escape($id) ?>" name="<?= $escape($key) ?>" data-custom-choice required>
        <option value="">Select <?= $escape($kind) ?></option>
        <?php foreach ($rows as $row): ?>
            <?php if (item_is_other($row[$nameKey])) continue; ?>
            <option value="<?= (int) $row[$key] ?>"
                <?= $selected === (string) $row[$key] ? 'selected' : '' ?>>
                <?= $escape($row[$nameKey]) ?>
            </option>
        <?php endforeach; ?>
        <option value="other" <?= $selected === 'other' ? 'selected' : '' ?>>Other (specify)</option>
    </select>
    <div id="custom_<?= $escape($kind) ?>_field" style="margin-top: 10px;">
        <label for="custom_<?= $escape($kind) ?>">Specify <?= $escape($kind) ?></label>
        <input type="text" id="custom_<?= $escape($kind) ?>" name="custom_<?= $escape($kind) ?>"
               value="<?= $escape($custom) ?>" maxlength="<?= $limit ?>"
               placeholder="Enter a <?= $escape($kind) ?>">
        <small>Only used when Other is selected. This name appears in shared listings and filters; do not enter personal information.</small>
    </div>
    <?php
}
