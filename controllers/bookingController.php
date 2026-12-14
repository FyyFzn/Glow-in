<?php
require_once "middleware.php";
require_once "../includes/bookingPolicy.php";

$user = checkApiKey();
$method = $_SERVER["REQUEST_METHOD"];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

function bookingResponse(int $statusCode, array $response): void
{
    http_response_code($statusCode);
    echo json_encode($response);
    exit;
}

function bookingInput(): array
{
    $input = json_decode(file_get_contents("php://input"), true);
    if (!is_array($input)) {
        bookingResponse(400, ["error" => "Permintaan harus berupa JSON yang valid."]);
    }
    return $input;
}

try {
    expirePendingBookings($pdo);

    if ($method === 'GET') {
        $conditions = [];
        $values = [];
        if ($user['role'] === 'postinger') {
            $conditions[] = 'b.postinger_id = ?';
            $values[] = $user['id'];
        } elseif ($user['role'] === 'spesialis') {
            $conditions[] = 's.spesialis_id = ?';
            $values[] = $user['id'];
        } elseif ($user['role'] !== 'admin') {
            bookingResponse(403, ["error" => "Akses booking tidak diizinkan."]);
        }

        if (isset($_GET['id'])) {
            if (!$id || $id < 1) {
                bookingResponse(400, ["error" => "ID booking tidak valid."]);
            }
            $conditions[] = 'b.id = ?';
            $values[] = $id;
        }

        $query = "SELECT b.*, u.name AS postinger_name, u.profile_pic AS postinger_pic,
                         s.spesialis_id AS spesialis_id,
                         s.available_date AS schedule_date, s.start_time, s.end_time,
                         sp.name AS spesialis_name, sp.profile_pic AS spesialis_pic
                  FROM bookings b
                  JOIN users u ON b.postinger_id = u.id
                  JOIN schedules s ON b.schedule_id = s.id
                  JOIN users sp ON s.spesialis_id = sp.id";
        if ($conditions) {
            $query .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $query .= ' ORDER BY b.created_at DESC';

        $stmt = $pdo->prepare($query);
        $stmt->execute($values);
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (isset($_GET['id'])) {
            if (!$bookings) {
                bookingResponse(404, ["error" => "Booking tidak ditemukan."]);
            }
            bookingResponse(200, $bookings[0]);
        }
        bookingResponse(200, $bookings);
    }

    if ($method === 'POST') {
        if ($user['role'] !== 'postinger') {
            bookingResponse(403, ["error" => "Hanya postinger yang dapat membuat booking."]);
        }

        $input = bookingInput();
        $scheduleId = filter_var($input['schedule_id'] ?? null, FILTER_VALIDATE_INT);
        if (isset($input['notes']) && !is_string($input['notes'])) {
            bookingResponse(400, ["error" => "Catatan booking harus berupa teks."]);
        }
        $notes = trim((string)($input['notes'] ?? ''));
        if (!$scheduleId || $scheduleId < 1 || strlen($notes) > 5000) {
            bookingResponse(400, ["error" => "Jadwal atau catatan booking tidak valid."]);
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT s.*,
                    TIMESTAMP(s.available_date, s.start_time) AS start_datetime,
                    DATE_SUB(TIMESTAMP(s.available_date, s.start_time), INTERVAL 1 HOUR) AS latest_response,
                    TIMESTAMP(s.available_date, s.start_time) >= DATE_ADD(NOW(), INTERVAL " . BOOKING_MIN_LEAD_TIME_MINUTES . " MINUTE) AS is_bookable
                FROM schedules s WHERE s.id = ? FOR UPDATE");
        $stmt->execute([$scheduleId]);
        $schedule = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$schedule || $schedule['status'] !== 'available' || (int)$schedule['is_bookable'] !== 1) {
            $pdo->rollBack();
            bookingResponse(409, ["error" => "Jadwal tidak tersedia atau sudah terlalu dekat dengan waktu konsultasi."]);
        }
        if ($schedule['start_time'] >= $schedule['end_time']) {
            $pdo->rollBack();
            bookingResponse(409, ["error" => "Rentang waktu jadwal tidak valid."]);
        }

        $price = (int)$schedule['price_amount'];
        $fee = calculatePlatformFee($price);
        $total = $price + $fee;

        $stmt = $pdo->prepare("INSERT INTO bookings
                (postinger_id, schedule_id, status, payment_status, price_amount,
                 platform_fee_rate_bps, platform_fee_amount, total_amount,
                 specialist_response_deadline, notes)
            VALUES (?, ?, 'pending_specialist', 'unpaid', ?, ?, ?, ?,
                    LEAST(DATE_ADD(NOW(), INTERVAL " . BOOKING_SPECIALIST_RESPONSE_HOURS . " HOUR), ?), ?)");
        $stmt->execute([
            $user['id'], $scheduleId, $price, BOOKING_PLATFORM_FEE_BPS,
            $fee, $total, $schedule['latest_response'], $notes
        ]);
        $bookingId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare("UPDATE schedules SET status = 'held' WHERE id = ? AND status = 'available'");
        $stmt->execute([$scheduleId]);
        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();
            bookingResponse(409, ["error" => "Jadwal baru saja dipesan pengguna lain."]);
        }

        $stmt = $pdo->prepare('SELECT specialist_response_deadline FROM bookings WHERE id = ?');
        $stmt->execute([$bookingId]);
        $responseDeadline = $stmt->fetchColumn();

        $pdo->commit();
        bookingResponse(201, [
            "success" => true,
            "booking_id" => $bookingId,
            "status" => "pending_specialist",
            "payment_status" => "unpaid",
            "platform_fee_rate_bps" => BOOKING_PLATFORM_FEE_BPS,
            "price_amount" => $price,
            "platform_fee_amount" => $fee,
            "total_amount" => $total,
            "specialist_response_deadline" => $responseDeadline,
            "message" => "Permintaan booking dikirim. Slot ditahan sambil menunggu respons spesialis."
        ]);
    }

    if ($method === 'PUT') {
        if (!$id || $id < 1) {
            bookingResponse(400, ["error" => "ID booking tidak valid."]);
        }
        $input = bookingInput();
        $action = $input['status'] ?? '';

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT b.*, s.spesialis_id, s.status AS schedule_status,
                    s.available_date, s.start_time,
                    b.specialist_response_deadline > NOW() AS response_window_open,
                    b.payment_deadline > NOW() AS payment_window_open
                FROM bookings b JOIN schedules s ON b.schedule_id = s.id
                WHERE b.id = ? FOR UPDATE");
        $stmt->execute([$id]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$booking) {
            $pdo->rollBack();
            bookingResponse(404, ["error" => "Booking tidak ditemukan."]);
        }

        if ($user['role'] === 'spesialis' && (int)$booking['spesialis_id'] === (int)$user['id']) {
            if ($action === 'complete' && $booking['status'] === 'confirmed') {
                $stmt = $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = ? AND status = 'confirmed'");
                $stmt->execute([$id]);
                $response = ["success" => true, "status" => "completed", "message" => "Booking ditandai selesai."];
            } elseif ($booking['status'] !== 'pending_specialist' || (int)$booking['response_window_open'] !== 1) {
                $pdo->rollBack();
                bookingResponse(409, ["error" => "Permintaan booking ini tidak lagi menunggu keputusan."]);
            } elseif ($action === 'accept') {
                $stmt = $pdo->prepare("UPDATE bookings
                    SET status = 'pending_payment', payment_status = 'pending',
                        payment_deadline = LEAST(DATE_ADD(NOW(), INTERVAL " . BOOKING_PAYMENT_WINDOW_MINUTES . " MINUTE),
                            DATE_SUB(TIMESTAMP(?, ?), INTERVAL 15 MINUTE))
                    WHERE id = ? AND status = 'pending_specialist'");
                $stmt->execute([$booking['available_date'], $booking['start_time'], $id]);
                $response = ["success" => true, "status" => "pending_payment", "message" => "Booking diterima. Postinger memiliki waktu terbatas untuk membayar."];
            } elseif ($action === 'reject') {
                $stmt = $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ? AND status = 'pending_specialist'");
                $stmt->execute([$id]);
                $release = $pdo->prepare("UPDATE schedules SET status = 'available' WHERE id = ? AND status = 'held'");
                $release->execute([$booking['schedule_id']]);
                $response = ["success" => true, "status" => "rejected", "message" => "Booking ditolak dan slot dibuka kembali."];
            } else {
                $pdo->rollBack();
                bookingResponse(400, ["error" => "Aksi spesialis tidak valid."]);
            }
        } elseif ($user['role'] === 'postinger' && (int)$booking['postinger_id'] === (int)$user['id']) {
            if ($action === 'simulate_payment') {
                if (!canSimulateBookingPayment($booking, (int)$user['id'], $user['role'])) {
                    $pdo->rollBack();
                    bookingResponse(409, ["error" => "Pembayaran simulasi hanya tersedia untuk booking yang menunggu pembayaran dan belum melewati tenggat."]);
                }

                $stmt = $pdo->prepare("UPDATE bookings
                    SET status = 'confirmed', payment_status = 'paid', payment_deadline = NULL
                    WHERE id = ? AND status = 'pending_payment' AND payment_status = 'pending'
                      AND payment_deadline > NOW()");
                $stmt->execute([$id]);
                if ($stmt->rowCount() !== 1) {
                    $pdo->rollBack();
                    bookingResponse(409, ["error" => "Tenggat pembayaran telah berakhir atau booking sudah berubah."]);
                }

                $stmt = $pdo->prepare("UPDATE schedules SET status = 'booked' WHERE id = ? AND status = 'held'");
                $stmt->execute([$booking['schedule_id']]);
                if ($stmt->rowCount() !== 1) {
                    $pdo->rollBack();
                    bookingResponse(409, ["error" => "Slot booking tidak lagi tersedia."]);
                }
                $response = [
                    "success" => true,
                    "status" => "confirmed",
                    "payment_status" => "paid",
                    "payment_mode" => "mock",
                    "spesialis_id" => (int)$booking['spesialis_id'],
                    "message" => "Simulasi pembayaran berhasil. Booking terkonfirmasi dan chat spesialis tersedia."
                ];
            } elseif ($action === 'cancel' && in_array($booking['status'], ['pending_specialist', 'pending_payment'], true)) {
                $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled', payment_status = 'cancelled', payment_deadline = NULL
                    WHERE id = ? AND status IN ('pending_specialist', 'pending_payment')");
                $stmt->execute([$id]);
                $release = $pdo->prepare("UPDATE schedules SET status = 'available' WHERE id = ? AND status = 'held'");
                $release->execute([$booking['schedule_id']]);
                $response = ["success" => true, "status" => "cancelled", "message" => "Booking dibatalkan dan slot dibuka kembali."];
            } else {
                $pdo->rollBack();
                bookingResponse(409, ["error" => "Booking ini tidak dapat dibatalkan melalui alur otomatis."]);
            }
        } else {
            $pdo->rollBack();
            bookingResponse(403, ["error" => "Anda tidak berhak mengubah booking ini."]);
        }

        $pdo->commit();
        bookingResponse(200, $response);
    }

    bookingResponse(405, ["error" => "Metode permintaan tidak didukung."]);
} catch (InvalidArgumentException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    bookingResponse(422, ["error" => $exception->getMessage()]);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($exception->getMessage());
    bookingResponse(500, ["error" => "Terjadi kesalahan saat memproses booking."]);
}