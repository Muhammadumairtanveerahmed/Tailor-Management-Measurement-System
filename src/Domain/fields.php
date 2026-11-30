<?php
declare(strict_types=1);

/**
 * Measurement catalogue for a Shalwar Kameez order.
 *
 * Keys are stored as JSON in measurements.data so values can be recorded
 * exactly as spoken: "40", "40.5", "39 1/2", "101.6 cm", etc.
 */

const MEASUREMENT_METHODS = [
    'body' => 'Body Measurement',
    'suit' => 'Existing Stitched Suit Measurement',
];

const MEASUREMENT_UNITS = [
    'in' => 'Inches',
    'cm' => 'Centimeters',
];

const MEASUREMENT_FITTINGS = ['Regular', 'Slim', 'Loose', 'Custom'];

function measurement_groups(): array
{
    $in = 'in';

    return [
        'kameez' => [
            'label' => 'Kameez / Shirt',
            'hint' => 'For body measurements, take the round first and record the ease separately. For an existing suit, lay the garment flat and measure the stitched piece — no ease is added.',
            'fields' => [
                ['kameez_length', 'Length', 'Shoulder seam to hem', $in],
                ['shoulder', 'Shoulder (Teera)', 'One shoulder seam to the other', $in],
                ['chest', 'Chest', 'Armpit to armpit', $in],
                ['waist', 'Waist', 'Narrowest part of the body / shirt', $in],
                ['hip', 'Hip', 'Widest part of the body / shirt', $in],
                ['daman', 'Daman', 'Full hem width, corner to corner', $in],
                ['sleeve', 'Sleeve Length', 'Shoulder seam to cuff', $in],
                ['sleeve_opening', 'Sleeve Opening', 'Sleeve cuff opening', $in],
                ['armhole', 'Armhole', 'Around the armhole seam', $in],
                ['bicep', 'Bicep', 'Around the upper arm', $in],
                ['neck_width', 'Neck Width', 'Front neck opening', $in],
                ['neck_front', 'Front Neck Depth', 'Below the shoulder seam', $in],
                ['neck_back', 'Back Neck Depth', 'Back neckline', $in],
                ['collar', 'Collar Size', 'Band or collar size', $in],
                ['chaak', 'Side Slit / Chaak', 'Hip seam to slit end', $in],
            ],
        ],
        'shalwar' => [
            'label' => 'Shalwar / Trouser',
            'hint' => 'For body measurements, measure from the waist to the ankle. For an existing suit, measure the stitched garment flat.',
            'fields' => [
                ['sw_length', 'Length', 'Waistband to bottom hem', $in],
                ['sw_waist', 'Waist', 'Waistband / belt round', $in],
                ['paincha', 'Paincha', 'Bottom opening width', $in],
                ['aasan', 'Aasan / Crotch', 'Belt to the centre crotch seam', $in],
                ['thigh', 'Thigh', 'Width at the thigh', $in],
                ['knee', 'Knee', 'Width at the knee', $in],
                ['sw_hip', 'Hip / Seat', 'Hip or seat width', $in],
            ],
        ],
        'extra' => [
            'label' => 'Style / Notes',
            'hint' => 'Record special instructions such as neckline, pockets, pleats or embroidery.',
            'fields' => [
                ['style', 'Style Instructions', 'Neckline, pockets, pleats, embroidery', 'text'],
                ['fabric', 'Fabric', 'Lawn, cotton, linen, etc.', 'text'],
                ['other', 'Any Other Measurement / Note', 'Any other measurement', 'text'],
            ],
        ],
    ];
}

/** All measurement field keys in one flat array. */
function measurement_keys(): array
{
    $keys = [];
    foreach (measurement_groups() as $g) {
        foreach ($g['fields'] as $f) {
            $keys[] = $f[0];
        }
    }
    return $keys;
}

/** field key => label (for printing) */
function measurement_labels(): array
{
    $labels = [];
    foreach (measurement_groups() as $g) {
        foreach ($g['fields'] as $f) {
            $labels[$f[0]] = $f[1];
        }
    }
    return $labels;
}

/** Map legacy keys from older records onto the current catalogue. */
function measurement_normalize_values(array $data): array
{
    $map = [
        'cuff' => 'sleeve_opening',
        'nefa' => 'sw_waist',
    ];
    foreach ($map as $old => $new) {
        if (!isset($data[$new]) && isset($data[$old])) {
            $data[$new] = $data[$old];
        }
    }
    return $data;
}

/** Validate a single entered value. Returns an error string or empty string. */
function measurement_value_error(string $key, string $value): string
{
    if ($value === '') {
        return '';
    }
    // Text fields accept anything reasonable.
    if (in_array($key, ['style', 'fabric', 'other'], true)) {
        return strlen($value) > 720 ? 'Too long (max 240 characters)' : '';
    }
    // Numeric fields: 40, 40.5, 39 1/2, 101.6, or values with a unit suffix.
    $clean = str_replace(['″', '"', 'cm', ' '], '', strtolower($value));
    if (!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/', $clean) && !preg_match('/^\d{1,3}\s+\d{1,2}\/\d{1,2}$/', $value)) {
        return 'Enter a number (e.g. 40, 40.5 or 39 1/2)';
    }
    return '';
}

/** Collect and validate measurement values from $_POST. */
function measurement_collect(array $raw, array &$errors): array
{
    $out = [];
    foreach (measurement_keys() as $k) {
        $v = trim((string) ($raw[$k] ?? ''));
        if ($v === '') {
            continue;
        }
        $err = measurement_value_error($k, $v);
        if ($err !== '') {
            $errors[$k] = $err;
        } else {
            $out[$k] = $v;
        }
    }
    return $out;
}

const ORDER_TYPES = [
    'Shalwar Kameez (2 pc)',
    '3 pc Suit (Shirt + Shalwar + Waistcoat)',
    'Shirt only',
    'Shalwar / Trouser only',
    'Shirt + Trouser',
    'Kurta / Tunic',
    'Waistcoat',
    'Alteration / Repair',
    'Other',
];

const ORDER_STATUSES = ['Pending', 'Cutting', 'Stitching', 'Ready', 'Delivered', 'Cancelled'];

const ORDER_STATUS_STEPS = ['Pending', 'Cutting', 'Stitching', 'Ready', 'Delivered'];
