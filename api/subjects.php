<?php
/**
 * API: المواد الدراسية
 * POST → إضافة مادة جديدة (الإدارة بس)
 * GET  → عرض كل المواد
 * الرابط: /wasla/api/subjects.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/Subject.php';
require_once '../middleware/auth_middleware.php';

$current_user = verifyToken();

$database = new Database();
$db = $database->connect();
$subject = new Subject($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    verifyRole($current_user, ['admin']);

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->name)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء إدخال اسم المادة"]);
        exit();
    }

    $subject->name = $data->name;
    $subject->school_id = $current_user->school_id;

    if ($subject->create()) {
        http_response_code(201);
        echo json_encode([
            "message" => "تم إضافة المادة بنجاح",
            "subject" => [
                "id" => $subject->id,
                "name" => $subject->name
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء إضافة المادة"]);
    }

} elseif ($method === 'GET') {
    $subjects = $subject->getAllBySchool($current_user->school_id);

    http_response_code(200);
    echo json_encode(["subjects" => $subjects]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}
