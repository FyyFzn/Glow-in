<?php
require_once "middleware.php";

$user = checkApiKey();
$method = $_SERVER["REQUEST_METHOD"];
$id = isset($_GET["id"]) ? $_GET["id"] : null;

if ($method == "GET") {
    if ($id != null) {
        $stmt = $pdo->prepare("
            SELECT b.*, 
                   u.name as postinger_name, u.profile_pic as postinger_pic,
                   s.available_date as schedule_date, s.start_time, s.end_time,
                   sp.name as spesialis_name, sp.profile_pic as spesialis_pic
            FROM bookings b
            LEFT JOIN users u ON b.postinger_id = u.id
            LEFT JOIN schedules s ON b.schedule_id = s.id
            LEFT JOIN users sp ON s.spesialis_id = sp.id
            WHERE b.id = ?
        ");
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->query("
            SELECT b.*, 
                   u.name as postinger_name, u.profile_pic as postinger_pic,
                   s.available_date as schedule_date, s.start_time, s.end_time,
                   sp.name as spesialis_name, sp.profile_pic as spesialis_pic
            FROM bookings b
            LEFT JOIN users u ON b.postinger_id = u.id
            LEFT JOIN schedules s ON b.schedule_id = s.id
            LEFT JOIN users sp ON s.spesialis_id = sp.id
            ORDER BY b.created_at DESC
        ");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode($data);
} 
else if ($method == "POST") {
    $input = json_decode(file_get_contents("php://input"), true);

    $postinger_id = $input['postinger_id'];
    $schedule_id = $input['schedule_id'];
    $status = isset($input['status']) ? $input['status'] : 'pending';
    $notes = isset($input['notes']) ? $input['notes'] : '';

    $query = "INSERT INTO bookings (postinger_id, schedule_id, status, notes) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$postinger_id, $schedule_id, $status, $notes]);

    echo json_encode(["success" => true, "message" => "Booking created successfully"]);
} 
else if ($method == "PUT") {
    $input = json_decode(file_get_contents("php://input"), true);

    $status = $input['status'];
    $notes = isset($input['notes']) ? $input['notes'] : '';

    $query = "UPDATE bookings SET status = ?, notes = ? WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$status, $notes, $id]);

    // Update schedule status when accepted/rejected
    if ($status === 'approved' || $status === 'cancelled') {
        $getSched = $pdo->prepare("SELECT schedule_id FROM bookings WHERE id = ?");
        $getSched->execute([$id]);
        $booking = $getSched->fetch(PDO::FETCH_ASSOC);
        if ($booking) {
            $schedStatus = ($status === 'approved') ? 'booked' : 'available';
            $updateSched = $pdo->prepare("UPDATE schedules SET status = ? WHERE id = ?");
            $updateSched->execute([$schedStatus, $booking['schedule_id']]);
        }
    }

    echo json_encode(["success" => true, "message" => "Status updated successfully"]);
} 
else if ($method == "DELETE") {
    $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(["success" => true, "message" => "Booking deleted/cancelled"]);
}
?>