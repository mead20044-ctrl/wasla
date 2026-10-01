<?php
/**
 * API: الفصول الدراسية
 * POST → إضافة فصل جديد (الإدارة بس)
 * GET  → عرض كل الفصول
 * الرابط: /wasla/api/classes.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/ClassModel.php';
require_once '../middleware/auth_middleware.php';

// كل الطلبات هنا لازم تكون من مستخدم مسجل دخول
$current_user = verifyToken();

$database = new Database();
$db = $database->connect();
$classModel = new ClassModel($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    // إضافة فصل جديد → بس الإدارة تقدر تسوي هذا
    verifyRole($current_user, ['admin']);

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->name)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء إدخال اسم الفصل"]);
        exit();
    }

    $classModel->name = $data->name;
    $classModel->school_id = $current_user->school_id;

    if ($classModel->create()) {
        http_response_code(201);
        echo json_encode([
            "message" => "تم إضافة الفصل بنجاح",
            "class" => [
                "id" => $classModel->id,
                "name" => $classModel->name
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء إضافة الفصل"]);
    }

} elseif ($method === 'GET') {
    // عرض الفصول → أي مستخدم مسجل دخول يقدر يشوفها
    $classes = $classModel->getAllBySchool($current_user->school_id);

    http_response_code(200);
    echo json_encode(["classes" => $classes]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}
