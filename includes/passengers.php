<?php
const GENDERS = ['unspecified' => 'Prefer not to say', 'female' => 'Female', 'male' => 'Male', 'other' => 'Other'];

function validate_passenger(array $raw): array
{
    $s = fn($k, $max) => is_string($raw[$k] ?? null) ? mb_substr(trim($raw[$k]), 0, $max) : '';
    $row = [
        'full_name'        => $s('full_name', 100),
        'birth_date'       => $s('birth_date', 10),
        'gender'           => $s('gender', 12),
        'nationality'      => $s('nationality', 50),
        'id_number'        => $s('id_number', 30),
        'special_requests' => $s('special_requests', 255),
    ];
    $errors = [];
    if (!valid_name($row['full_name'])) {
        $errors[] = 'full name is required (letters, spaces, . \' - only)';
    }
    if (!valid_date($row['birth_date']) || $row['birth_date'] >= date('Y-m-d') || $row['birth_date'] < '1900-01-01') {
        $errors[] = 'birth date must be a real past date';
    }
    if (!array_key_exists($row['gender'], GENDERS)) {
        $row['gender'] = 'unspecified';
    }
    if ($row['nationality'] !== '' && !preg_match("/^[\p{L} \-]{2,50}$/u", $row['nationality'])) {
        $errors[] = 'nationality may contain letters only';
    }
    if ($row['id_number'] !== '' && !preg_match('/^[A-Za-z0-9\-]{4,30}$/', $row['id_number'])) {
        $errors[] = 'passport/ID number may contain letters, digits and dashes only (4-30)';
    }
    foreach (['nationality', 'id_number', 'special_requests'] as $k) {
        if ($row[$k] === '') {
            $row[$k] = null;
        }
    }
    return [$row, $errors];
}

function passenger_fields(int $i, array $p, bool $isLead): string
{
    $name = fn($k) => 'passengers[' . $i . '][' . $k . ']';
    $id = fn($k) => 'p' . $i . '_' . $k;
    $val = fn($k) => e($p[$k] ?? '');
    $opts = '';
    foreach (GENDERS as $k => $label) {
        $opts .= '<option value="' . e($k) . '"' . (($p['gender'] ?? 'unspecified') === $k ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    $hidden = isset($p['passenger_id']) ? '<input type="hidden" name="' . $name('passenger_id') . '" value="' . (int)$p['passenger_id'] . '">' : '';
    return '<fieldset class="passenger-row" data-index="' . $i . '">'
        . '<legend>Passenger <span class="pnum">' . ($i + 1) . '</span>' . ($isLead ? ' (lead traveler)' : '') . '</legend>'
        . $hidden
        . '<div class="grid-3">'
        . '<label for="' . $id('full_name') . '">Full name<input id="' . $id('full_name') . '" name="' . $name('full_name') . '" required maxlength="100" value="' . $val('full_name') . '"></label>'
        . '<label for="' . $id('birth_date') . '">Birth date<input type="date" id="' . $id('birth_date') . '" name="' . $name('birth_date') . '" required max="' . date('Y-m-d') . '" value="' . $val('birth_date') . '"></label>'
        . '<label for="' . $id('gender') . '">Gender<select id="' . $id('gender') . '" name="' . $name('gender') . '">' . $opts . '</select></label>'
        . '<label for="' . $id('nationality') . '">Nationality<input id="' . $id('nationality') . '" name="' . $name('nationality') . '" maxlength="50" value="' . $val('nationality') . '"></label>'
        . '<label for="' . $id('id_number') . '">Passport / ID no. (optional)<input id="' . $id('id_number') . '" name="' . $name('id_number') . '" maxlength="30" value="' . $val('id_number') . '"></label>'
        . '<label for="' . $id('special_requests') . '">Special requests<input id="' . $id('special_requests') . '" name="' . $name('special_requests') . '" maxlength="255" value="' . $val('special_requests') . '"></label>'
        . '</div></fieldset>';
}
