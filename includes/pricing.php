<?php
declare(strict_types=1);

const GROUP_DISCOUNT_MIN_PAX = 5;
const GROUP_DISCOUNT_RATE    = 0.10;
const DOWNPAYMENT_RATE       = 0.20;
const PAYMENT_WINDOW_HOURS   = 72;
const BALANCE_DUE_DAYS       = 30;
const PASSENGER_EDIT_CUTOFF  = 3;
const MAX_PAX                = 20;

const PAYMENT_PLANS = [
    'full'        => 'Full Payment (100%)',
    'downpayment' => 'Down Payment (20%)',
    'installment' => 'Installment (3-6 months)',
];

const BOOKING_STATUSES = ['pending', 'confirmed', 'cancelled', 'completed'];
const PAYMENT_STATUSES = ['unpaid', 'partial', 'paid', 'refunded'];
const NATIONS = ['Mondstadt', 'Liyue', 'Inazuma', 'Sumeru', 'Fontaine', 'Natlan', 'Snezhnaya'];
const TIER_LIMIT = 15000;

function tier_of($price): string
{
    return (float)$price <= TIER_LIMIT ? 'Standard' : 'Expedition';
}

// Credit payments toward the first obligation
function first_payment_remaining(array $booking): float
{
    return max(0.0, round((float)$booking['amount_due_now'] - (float)$booking['amount_paid'], 2));
}

function first_payment_deadline(string $departure, DateTimeImmutable $now): DateTimeImmutable
{
    $window = $now->modify('+' . PAYMENT_WINDOW_HOURS . ' hours');
    $cutoff = (new DateTimeImmutable($departure . ' 23:59:59', $now->getTimezone()))->modify('-1 day');
    return $window < $cutoff ? $window : $cutoff;
}

// Match the invoice's monthly schedule
function installment_due(DateTimeImmutable $first, int $offset): DateTimeImmutable
{
    return $first->modify('+' . $offset . ' month');
}

// Offer only schedules that fit
function payment_options(string $departure, DateTimeImmutable $now): array
{
    $first = first_payment_deadline($departure, $now);
    $plans = [];
    $terms = [];
    if ($first > $now) {
        $plans['full'] = PAYMENT_PLANS['full'];
        if ($first->format('Y-m-d') < balance_due_date($departure)) {
            $plans['downpayment'] = PAYMENT_PLANS['downpayment'];
        }
        for ($n = 3; $n <= 6; $n++) {
            if (installment_due($first, $n - 1)->format('Y-m-d') < $departure) {
                $terms[] = $n;
            }
        }
        if ($terms) $plans['installment'] = 'Monthly installments';
    }
    return [$plans, $terms];
}

function build_quote(array $package, array $departure, int $pax, array $addons,
                     string $plan, ?int $months, ?DateTimeImmutable $now = null): array
{
    $now = $now ?? new DateTimeImmutable('now');
    $price = round((float)$package['price_per_pax'], 2);
    $fare = round($price * $pax, 2);
    $items = [[
        'item_type'   => 'package',
        'addon_id'    => null,
        'description' => $package['title'] . ' (' . date('d M Y', strtotime($departure['departure_date'])) . ')',
        'quantity'    => $pax,
        'unit_price'  => $price,
        'line_total'  => $fare,
    ]];

    $discount = 0.0;
    // Apply group discounts to fares only
    if ($pax >= GROUP_DISCOUNT_MIN_PAX) {
        $discount = round($fare * GROUP_DISCOUNT_RATE, 2);
        $items[] = [
            'item_type'   => 'discount',
            'addon_id'    => null,
            'description' => 'Group discount (10% off fare, 5+ pax)',
            'quantity'    => 1,
            'unit_price'  => -$discount,
            'line_total'  => -$discount,
        ];
    }

    $addonTotal = 0.0;
    foreach ($addons as $a) {
        $qty = (int)$a['is_per_pax'] === 1 ? $pax : 1;
        $line = round((float)$a['price'] * $qty, 2);
        $addonTotal += $line;
        $items[] = [
            'item_type'   => 'addon',
            'addon_id'    => (int)$a['addon_id'],
            'description' => $a['name'],
            'quantity'    => $qty,
            'unit_price'  => round((float)$a['price'], 2),
            'line_total'  => $line,
        ];
    }

    $subtotal = round($fare + $addonTotal, 2);
    $total = round($subtotal - $discount, 2);

    if ($plan === 'downpayment') {
        $dueNow = round($total * DOWNPAYMENT_RATE, 2);
        $months = null;
    } elseif ($plan === 'installment') {
        $months = max(3, min(6, (int)$months));
        $dueNow = round($total / $months, 2);
    } else {
        $plan = 'full';
        $dueNow = $total;
        $months = null;
    }

    $deadline = first_payment_deadline($departure['departure_date'], $now);

    return [
        'items'              => $items,
        'pax'                => $pax,
        'payment_plan'       => $plan,
        'installment_months' => $months,
        'subtotal'           => $subtotal,
        'discount_amount'    => $discount,
        'total_amount'       => $total,
        'amount_due_now'     => $dueNow,
        'payment_deadline'   => $deadline->format('Y-m-d H:i:s'),
    ];
}

function balance_due_date(string $departureDate): string
{
    return date('Y-m-d', strtotime($departureDate . ' -' . BALANCE_DUE_DAYS . ' days'));
}

function installment_schedule(array $booking): array
{
    if ($booking['payment_plan'] !== 'installment' || !$booking['installment_months']) {
        return [];
    }
    $months = (int)$booking['installment_months'];
    $each = round((float)$booking['total_amount'] / $months, 2);
    $rows = [];
    $first = new DateTimeImmutable($booking['payment_deadline']);
    $paid = (float)$booking['amount_paid'];
    for ($i = 0; $i < $months; $i++) {
        $amount = $i === $months - 1 ? round((float)$booking['total_amount'] - $each * ($months - 1), 2) : $each;
        $due = installment_due($first, $i);
        $isPaid = $paid + 0.001 >= $amount;
        $paid = max(0, $paid - $amount);
        $rows[] = ['no' => $i + 1, 'due' => $due->format('Y-m-d H:i:s'), 'amount' => $amount, 'paid' => $isPaid];
    }
    return $rows;
}

function status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}
