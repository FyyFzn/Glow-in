<?php
require_once __DIR__ . '/../includes/bookingPolicy.php';

function assertSameValue($expected, $actual, $message)
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ': expected ' . $expected . ', got ' . $actual);
    }
}

assertSameValue(550, BOOKING_PLATFORM_FEE_BPS, 'Default commission rate');
assertSameValue(24, BOOKING_SPECIALIST_RESPONSE_HOURS, 'Specialist response window');
assertSameValue(30, BOOKING_PAYMENT_WINDOW_MINUTES, 'Payment window');
assertSameValue(8250, calculatePlatformFee(150000), 'Fee for a Rp150,000 session');
assertSameValue(13751, calculatePlatformFee(250001), 'Fee rounding');
assertSameValue(1, calculatePlatformFee(1), 'Minimum fee for a positive price');

$payableBooking = [
    'postinger_id' => 12,
    'status' => 'pending_payment',
    'payment_status' => 'pending',
    'payment_window_open' => 1
];
assertSameValue(true, canSimulateBookingPayment($payableBooking, 12, 'postinger'), 'Booking owner can simulate payment');
assertSameValue(false, canSimulateBookingPayment($payableBooking, 13, 'postinger'), 'Other users cannot simulate payment');
assertSameValue(false, canSimulateBookingPayment($payableBooking, 12, 'spesialis'), 'Specialists cannot simulate payment');
assertSameValue(false, canSimulateBookingPayment(array_merge($payableBooking, ['payment_window_open' => 0]), 12, 'postinger'), 'Expired payment window cannot be paid');
assertSameValue(false, canSimulateBookingPayment(array_merge($payableBooking, ['status' => 'confirmed']), 12, 'postinger'), 'Confirmed booking cannot be paid again');

$invalidPriceRejected = false;
try {
    calculatePlatformFee(0);
} catch (InvalidArgumentException $exception) {
    $invalidPriceRejected = true;
}

assertSameValue(true, $invalidPriceRejected, 'Zero-priced bookings are rejected');
echo "Booking policy tests passed.\n";