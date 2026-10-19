<?php
/**
 * API: المستخدمون (للإدارة فقط)
 * GET  → عرض معلمي أو أولياء أمور المدرسة (?role=teacher أو ?role=parent)
 * POST → إنشاء حساب جديد لمعلم أو ولي أمر
 * الرابط: /wasla/api/users.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/User.php';
require_once '../middleware/auth_middleware.php';

$current_user = verifyToken();
verifyRole($current_user, ['admin']);

// المدرسة تؤخذ من توكن الإدارة، مو من الطلب
if (empty($current_user->school_id)) {
    http_response_code(400);
    echo json_encode(["message" => "حساب الإدارة غير مرتبط بمدرسة"]);
    exit();
}

$database = new Database();
$db = $database->connect();

$method = $_SERVER['REQUEST_METHOD'];
$allowed_roles = ['teacher', 'parent'];

if ($method === 'GET') {
    $role = $_GET['role'] ?? '';

    if ($role !== '' && !in_array($role, $allowed_roles)) {
        http_response_code(400);
        echo json_encode(["message" => "الدور المحدد غير صحيح"]);
        exit();
    }

    if ($role !== '') {
        $query = "SELECT id, full_name, email, phone, role, created_at
                  FROM Users
                  WHERE school_id = :school_id AND role = :role
                  ORDER BY full_name ASC";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":role", $role);
    } else {
        $query = "SELECT id, full_name, email, phone, role, created_at
                  FROM Users
                  WHERE school_id = :school_id AND role IN ('teacher', 'parent')
                  ORDER BY full_name ASC";
        $stmt = $db->prepare($query);
    }

    $stmt->bindParam(":school_id", $current_user->school_id);
    $stmt->execute();

    http_response_code(200);
    echo json_encode(["users" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    if (
        empty($data->full_name) ||
        empty($data->email) ||
        empty($data->password) ||
        empty($data->role)
    ) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تعبئة جميع الحقول المطلوبة"]);
        exit();
    }

    if (!in_array($data->role, $allowed_roles)) {
        http_response_code(400);
        echo json_encode(["message" => "الدور المحدد غير صحيح"]);
        exit();
    }

    if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(["message" => "البريد الإلكتروني غير صحيح"]);
        exit();
    }

    if (mb_strlen($data->password) < 8) {
        http_response_code(400);
        echo json_encode(["message" => "كلمة المرور يجب أن تكون 8 أحرف على الأقل"]);
        exit();
    }

    $user = new User($db);

    if ($user->findByEmail($data->email)) {
        http_response_code(409);
        echo json_encode(["message" => "هذا البريد الإلكتروني مستخدم من قبل"]);
        exit();
    }

    $user->school_id = $current_user->school_id;
    $user->full_name = $data->full_name;
    $user->email = $data->email;
    $user->phone = $data->phone ?? null;
    $user->role = $data->role;
    $user->password_hash = password_hash($data->password, PASSWORD_BCRYPT);

    if ($user->create()) {
        $created = $user->findByEmail($data->email);

        http_response_code(201);
        echo json_encode([
            "message" => "تم إنشاء الحساب بنجاح",
            "user" => [
                "id" => $created['id'],
                "full_name" => $created['full_name'],
                "email" => $created['email'],
                "role" => $created['role']
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء إنشاء الحساب"]);
    }

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}