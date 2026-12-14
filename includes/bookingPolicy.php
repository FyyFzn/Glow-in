<?php
const BOOKING_PLATFORM_FEE_BPS = 550;
const BOOKING_SPECIALIST_RESPONSE_HOURS = 24;
const BOOKING_PAYMENT_WINDOW_MINUTES = 30;
const BOOKING_MIN_LEAD_TIME_MINUTES = 180;
const BOOKING_MAX_PRICE = 1000000000;

function calculatePlatformFee(int $price): int
{
    if ($price < 1 || $price > BOOKING_MAX_PRICE) {
        throw new InvalidArgumentException('Harga booking di luar batas yang diizinkan.');
    }

    return max(1, intdiv(($price * BOOKING_PLATFORM_FEE_BPS) + 9999, 10000));
}

function canSimulateBookingPayment(array $booking, int $userId, string $role): bool
{
    return $role === 'postinger'
        && (int)($booking['postinger_id'] ?? 0) === $userId
        && ($booking['status'] ?? '') === 'pending_payment'
        && ($booking['payment_status'] ?? '') === 'pending'
        && (int)($booking['payment_window_open'] ?? 0) === 1;
}

function expirePendingBookings(PDO $pdo): void
{
    $pdo->beginTransaction();
    try {
        $pdo->exec("UPDATE bookings
            SET payment_status = 'expired', status = 'expired'
            WHERE status = 'pending_payment' AND payment_deadline IS NOT NULL
              AND payment_deadline <= NOW()");
        $pdo->exec("UPDATE bookings
            SET status = 'expired'
            WHERE status = 'pending_specialist' AND specialist_response_deadline IS NOT NULL
              AND specialist_response_deadline <= NOW()");

        $pdo->exec("UPDATE schedules s
            SET status = 'available'
            WHERE s.status = 'held'
              AND NOT EXISTS (
                SELECT 1 FROM bookings b
                WHERE b.schedule_id = s.id
                  AND b.status IN ('pending_specialist', 'pending_payment', 'confirmed', 'cancellation_requested')
              )");
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}