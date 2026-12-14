<?php
require_once "middleware.php";
$user = checkApiKey();

// Admin-only endpoints
if (($user['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(["error" => "Admin only"]);
    exit;
}

$method = $_SERVER["REQUEST_METHOD"];
$action = $_GET["action"] ?? null;
$id = $_GET["id"] ?? null;

try {
    if ($method === "GET") {
        // Default: fetch reports with details (join content)
        $stmt = $pdo->query("
            SELECT r.*, 
                u.username as reporter_username,
                u.profile_pic as reporter_avatar,
                CASE 
                    WHEN r.reported_type = 'user' THEN target_u.username
                    WHEN r.reported_type = 'post' THEN LEFT(p.content, 100)
                    WHEN r.reported_type = 'comment' THEN c.comment_text
                END as reported_content
            FROM reports r
            LEFT JOIN users u ON r.reporter_id = u.id
            LEFT JOIN users target_u ON r.reported_type = 'user' AND r.reported_id = target_u.id
            LEFT JOIN posts p ON r.reported_type = 'post' AND r.reported_id = p.id
            LEFT JOIN comments c ON r.reported_type = 'comment' AND r.reported_id = c.id
            ORDER BY r.created_at DESC
        ");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($data);
    } 
    elseif ($method === "POST") {
        $input = json_decode(file_get_contents("php://input"), true) ?: $_POST;
        $keys = array_keys($input);
        $fields = implode(", ", $keys);
        $placeholders = implode(", ", array_fill(0, count($keys), "?"));
        $stmt = $pdo->prepare("INSERT INTO reports ($fields) VALUES ($placeholders)");
        $stmt->execute(array_values($input));
        echo json_encode(["success" => true, "message" => "Data created", "id" => $pdo->lastInsertId()]);
    }
    elseif ($method === "PUT") {
        if (!$id) throw new Exception("ID required for PUT");
        $input = json_decode(file_get_contents("php://input"), true);
        $sets = [];
        $values = [];
        foreach ($input as $key => $val) {
            $sets[] = "$key = ?";
            $values[] = $val;
        }
        $values[] = $id;
        $stmt = $pdo->prepare("UPDATE reports SET " . implode(", ", $sets) . " WHERE id = ?");
        $stmt->execute($values);
        echo json_encode(["success" => true, "message" => "Data updated"]);
    }
    elseif ($method === "DELETE") {
        if (!$id) throw new Exception("ID required for DELETE");
        $stmt = $pdo->prepare("DELETE FROM reports WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(["success" => true, "message" => "Data deleted"]);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(["error" => $e->getMessage()]);
}
?>