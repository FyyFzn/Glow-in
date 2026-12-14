<?php
require_once "middleware.php";
$user = checkApiKey();
$method = $_SERVER["REQUEST_METHOD"];

function messageError(int $statusCode, string $message): void
{
    http_response_code($statusCode);
    echo json_encode(["error" => $message]);
    exit;
}

function canMessageUser(PDO $pdo, int $userId, int $targetId): bool
{
    if ($targetId < 1 || $targetId === $userId) {
        return false;
    }

    $stmt = $pdo->prepare("SELECT (
        EXISTS(SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ?) OR
        EXISTS(SELECT 1 FROM bookings b JOIN schedules s ON s.id = b.schedule_id
            WHERE b.postinger_id = ? AND s.spesialis_id = ?
              AND b.status IN ('confirmed', 'completed') AND b.payment_status = 'paid') OR
        EXISTS(SELECT 1 FROM bookings b JOIN schedules s ON s.id = b.schedule_id
            WHERE b.postinger_id = ? AND s.spesialis_id = ?
              AND b.status IN ('confirmed', 'completed') AND b.payment_status = 'paid')
    ) AS can_message");
    $stmt->execute([$userId, $targetId, $userId, $targetId, $targetId, $userId]);
    return (int)$stmt->fetchColumn() === 1;
}

try {
    if ($method === "GET") {
        if (($_GET['action'] ?? '') === 'contacts') {
            $stmt = $pdo->prepare("SELECT DISTINCT u.id, u.username, u.name, u.profile_pic,
                    IF(pb.postinger_id IS NULL, 0, 1) AS is_booking_contact
                FROM users u
                LEFT JOIN (
                    SELECT b.postinger_id, s.spesialis_id
                    FROM bookings b JOIN schedules s ON s.id = b.schedule_id
                    WHERE b.status IN ('confirmed', 'completed') AND b.payment_status = 'paid'
                ) pb ON (pb.postinger_id = ? AND pb.spesialis_id = u.id)
                    OR (pb.postinger_id = u.id AND pb.spesialis_id = ?)
                WHERE u.id IN (SELECT following_id FROM follows WHERE follower_id = ?)
                    OR pb.postinger_id IS NOT NULL
                ORDER BY u.name, u.username");
            $stmt->execute([$user['id'], $user['id'], $user['id']]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            exit;
        }

        $chatWith = $_GET['chat_with'] ?? null;

        if ($chatWith) {
            $chatWith = filter_var($chatWith, FILTER_VALIDATE_INT);
            if (!$chatWith) {
                messageError(400, "ID kontak tidak valid.");
            }
            if (!canMessageUser($pdo, (int)$user['id'], (int)$chatWith)) {
                messageError(403, "Chat hanya tersedia untuk kontak yang diikuti atau booking yang sudah terbayar.");
            }
            $stmt = $pdo->prepare("SELECT m.*, u.username, u.profile_pic FROM messages m JOIN users u ON m.sender_id = u.id WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?) ORDER BY m.created_at ASC");
            $stmt->execute([$user['id'], $chatWith, $chatWith, $user['id']]);
        } else {

            $stmt = $pdo->prepare("SELECT m.*, u.username, u.profile_pic FROM messages m JOIN users u ON (m.sender_id = u.id AND m.sender_id != ?) OR (m.receiver_id = u.id AND m.receiver_id != ?) WHERE m.receiver_id = ? OR m.sender_id = ? ORDER BY m.created_at DESC");
            $stmt->execute([$user['id'], $user['id'], $user['id'], $user['id']]);
        }
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($data);
    } 
    elseif ($method === "POST") {
        $input = json_decode(file_get_contents("php://input"), true);
        $receiverId = filter_var($input['receiver_id'] ?? null, FILTER_VALIDATE_INT);
        $message = trim((string)($input['message'] ?? ''));
        if (!$receiverId || $message === '' || strlen($message) > 5000) {
            messageError(400, "Kontak atau isi pesan tidak valid.");
        }
        if (!canMessageUser($pdo, (int)$user['id'], (int)$receiverId)) {
            messageError(403, "Chat hanya tersedia untuk kontak yang diikuti atau booking yang sudah terbayar.");
        }

        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$user['id'], $receiverId, $message]);
        echo json_encode(["success" => true, "message" => "Message sent"]);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
