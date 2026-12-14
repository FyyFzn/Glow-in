<?php
require_once "middleware.php";
require_once "../includes/bookingPolicy.php";

$user = checkApiKey();
$method = $_SERVER["REQUEST_METHOD"];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

function scheduleResponse(int $statusCode, array $response): void
{
    http_response_code($statusCode);
    echo json_encode($response);
    exit;
}

function scheduleInput(): array
{
    $input = json_decode(file_get_contents("php://input"), true);
    if (!is_array($input)) {
        scheduleResponse(400, ["error" => "Permintaan harus berupa JSON yang valid."]);
    }
    return $input;
}

function validateScheduleInput(array $input): array
{
    $date = $input['available_date'] ?? '';
    $start = $input['start_time'] ?? '';
    $end = $input['end_time'] ?? '';
    $price = filter_var($input['price_amount'] ?? null, FILTER_VALIDATE_INT);

    if (!is_string($date) || !is_string($start) || !is_string($end)) {
        scheduleResponse(422, ["error" => "Tanggal dan waktu jadwal tidak valid."]);
    }

    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $parsedStart = DateTimeImmutable::createFromFormat('!H:i', $start);
    $parsedEnd = DateTimeImmutable::createFromFormat('!H:i', $end);
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date
        || !$parsedStart || $parsedStart->format('H:i') !== $start
        || !$parsedEnd || $parsedEnd->format('H:i') !== $end
        || $start >= $end || !$price || $price < 1 || $price > BOOKING_MAX_PRICE) {
        scheduleResponse(422, ["error" => "Tanggal, rentang waktu, atau harga jadwal tidak valid."]);
    }

    return [$date, $start, $end, $price];
}

try {
    expirePendingBookings($pdo);

    if ($method === 'GET') {
        $conditions = [];
        $values = [];
        if ($user['role'] === 'postinger') {
            $conditions[] = "s.status = 'available'";
            $conditions[] = 's.price_amount > 0';
            $conditions[] = 'TIMESTAMP(s.available_date, s.start_time) >= DATE_ADD(NOW(), INTERVAL ' . BOOKING_MIN_LEAD_TIME_MINUTES . ' MINUTE)';
        } elseif ($user['role'] === 'spesialis') {
            $conditions[] = 's.spesialis_id = ?';
            $values[] = $user['id'];
        } elseif ($user['role'] !== 'admin') {
            scheduleResponse(403, ["error" => "Akses jadwal tidak diizinkan."]);
        }

        if (isset($_GET['id'])) {
            if (!$id || $id < 1) {
                scheduleResponse(400, ["error" => "ID jadwal tidak valid."]);
            }
            $conditions[] = 's.id = ?';
            $values[] = $id;
        }

        $query = 'SELECT s.*, u.name AS spesialis_name FROM schedules s JOIN users u ON u.id = s.spesialis_id';
        if ($conditions) {
            $query .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $query .= ' ORDER BY s.available_date ASC, s.start_time ASC';
        $stmt = $pdo->prepare($query);
        $stmt->execute($values);
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($schedules as &$schedule) {
            $schedule['platform_fee_rate_bps'] = BOOKING_PLATFORM_FEE_BPS;
        }
        unset($schedule);

        if (isset($_GET['id'])) {
            if (!$schedules) {
                scheduleResponse(404, ["error" => "Jadwal tidak ditemukan atau tidak dapat diakses."]);
            }
            scheduleResponse(200, $schedules[0]);
        }
        scheduleResponse(200, $schedules);
    }

    if ($method === 'POST' || $method === 'PUT') {
        if ($user['role'] !== 'spesialis') {
            scheduleResponse(403, ["error" => "Hanya spesialis yang dapat mengelola jadwal."]);
        }
        if ($method === 'PUT' && (!$id || $id < 1)) {
            scheduleResponse(400, ["error" => "ID jadwal tidak valid."]);
        }

        [$date, $start, $end, $price] = validateScheduleInput(scheduleInput());
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'spesialis' FOR UPDATE");
        $stmt->execute([$user['id']]);
        if (!$stmt->fetchColumn()) {
            $pdo->rollBack();
            scheduleResponse(403, ["error" => "Akun spesialis tidak ditemukan."]);
        }

        if ($method === 'PUT') {
            $stmt = $pdo->prepare("SELECT id FROM schedules WHERE id = ? AND spesialis_id = ? AND status = 'available' FOR UPDATE");
            $stmt->execute([$id, $user['id']]);
            if (!$stmt->fetchColumn()) {
                $pdo->rollBack();
                scheduleResponse(404, ["error" => "Jadwal tidak ditemukan atau sedang dipesan."]);
            }
            $stmt = $pdo->prepare('SELECT id FROM bookings WHERE schedule_id = ? LIMIT 1');
            $stmt->execute([$id]);
            if ($stmt->fetchColumn()) {
                $pdo->rollBack();
                scheduleResponse(409, ["error" => "Jadwal dengan riwayat booking tidak dapat diubah."]);
            }
        }

        $stmt = $pdo->prepare("SELECT id FROM schedules
            WHERE spesialis_id = ? AND available_date = ?
              AND status IN ('available', 'held', 'booked')
              AND start_time < ? AND end_time > ?" . ($method === 'PUT' ? ' AND id <> ?' : '') . ' FOR UPDATE');
        $overlapValues = [$user['id'], $date, $end, $start];
        if ($method === 'PUT') {
            $overlapValues[] = $id;
        }
        $stmt->execute($overlapValues);
        if ($stmt->fetchColumn()) {
            $pdo->rollBack();
            scheduleResponse(409, ["error" => "Jadwal bertabrakan dengan slot lain milik Anda."]);
        }

        $stmt = $pdo->prepare('SELECT TIMESTAMP(?, ?) >= DATE_ADD(NOW(), INTERVAL ' . BOOKING_MIN_LEAD_TIME_MINUTES . ' MINUTE)');
        $stmt->execute([$date, $start]);
        if ((int)$stmt->fetchColumn() !== 1) {
            $pdo->rollBack();
            scheduleResponse(422, ["error" => "Jadwal harus dimulai setidaknya tiga jam dari sekarang."]);
        }

        if ($method === 'POST') {
            $stmt = $pdo->prepare("INSERT INTO schedules (spesialis_id, available_date, start_time, end_time, price_amount, status)
                VALUES (?, ?, ?, ?, ?, 'available')");
            $stmt->execute([$user['id'], $date, $start, $end, $price]);
            $scheduleId = (int)$pdo->lastInsertId();
        } else {
            $stmt = $pdo->prepare("UPDATE schedules SET available_date = ?, start_time = ?, end_time = ?, price_amount = ?
                WHERE id = ? AND spesialis_id = ? AND status = 'available'");
            $stmt->execute([$date, $start, $end, $price, $id, $user['id']]);
            $scheduleId = $id;
        }

        $pdo->commit();
        scheduleResponse($method === 'POST' ? 201 : 200, [
            "success" => true,
            "schedule_id" => $scheduleId,
            "message" => $method === 'POST' ? "Jadwal berhasil ditambahkan." : "Jadwal berhasil diperbarui."
        ]);
    }

    if ($method === 'DELETE') {
        if ($user['role'] !== 'spesialis') {
            scheduleResponse(403, ["error" => "Hanya spesialis yang dapat menghapus jadwal."]);
        }
        if (!$id || $id < 1) {
            scheduleResponse(400, ["error" => "ID jadwal tidak valid."]);
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT id FROM schedules WHERE id = ? AND spesialis_id = ? AND status = 'available' FOR UPDATE");
        $stmt->execute([$id, $user['id']]);
        if (!$stmt->fetchColumn()) {
            $pdo->rollBack();
            scheduleResponse(404, ["error" => "Jadwal tidak ditemukan atau sedang dipesan."]);
        }
        $stmt = $pdo->prepare('SELECT id FROM bookings WHERE schedule_id = ? LIMIT 1');
        $stmt->execute([$id]);
        if ($stmt->fetchColumn()) {
            $pdo->rollBack();
            scheduleResponse(409, ["error" => "Jadwal dengan riwayat booking tidak dapat dihapus."]);
        }
        $stmt = $pdo->prepare("DELETE FROM schedules WHERE id = ? AND spesialis_id = ? AND status = 'available'");
        $stmt->execute([$id, $user['id']]);
        $pdo->commit();
        scheduleResponse(200, ["success" => true, "message" => "Jadwal berhasil dihapus."]);
    }

    scheduleResponse(405, ["error" => "Metode permintaan tidak didukung."]);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($exception->getMessage());
    scheduleResponse(500, ["error" => "Terjadi kesalahan saat memproses jadwal."]);
}