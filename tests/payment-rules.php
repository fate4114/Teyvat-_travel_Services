<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('Asia/Manila');
require __DIR__ . '/../includes/pricing.php';
function check_case(bool $ok, string $name): void {
    if (!$ok) { fwrite(STDERR, "FAIL: $name\n"); exit(1); }
    echo "PASS: $name\n";
}
$now = new DateTimeImmutable('2026-12-20 10:00:00');
foreach ([0 => 5000, 2000 => 3000, 5000 => 0, 7000 => 0] as $paid => $expected) {
    check_case(first_payment_remaining(['amount_due_now'=>'5000.00','amount_paid'=>$paid]) === (float)$expected, "Paid $paid, first payment outstanding $expected");
}
check_case(first_payment_deadline('2026-12-21', $now)->format('Y-m-d H:i:s') === '2026-12-20 23:59:59', 'Tomorrow departure has a future cutoff');
check_case(first_payment_deadline('2027-02-01', $now)->format('Y-m-d H:i:s') === '2026-12-23 10:00:00', '72-hour payment window');
check_case(array_keys(payment_options('2026-12-30', $now)[0]) === ['full'], 'Short notice allows full payment only');
check_case(!isset(payment_options('2027-01-22', $now)[0]['downpayment']), 'Balance cannot fall on first payment date');
check_case(isset(payment_options('2027-01-23', $now)[0]['downpayment']), 'Later balance date permits deposit');
check_case(payment_options('2027-02-23', $now)[1] === [], 'Reject installment due on departure');
check_case(payment_options('2027-02-24', $now)[1] === [3], 'Three installments fit');
check_case(payment_options('2027-06-01', $now)[1] === [3,4,5,6], 'All four terms fit');
$quote = build_quote(['price_per_pax'=>12500,'title'=>'Test'],['departure_date'=>'2027-02-01'],2,[],'downpayment',null,$now);
check_case($quote['amount_due_now'] === 5000.0 && $quote['payment_deadline'] === '2026-12-23 10:00:00', 'Quote uses the same cutoff');
echo "All 13 checks passed. No database changes.\n";
