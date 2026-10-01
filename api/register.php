<?php
/**
 * API: تسجيل مستخدم جديد
 * الطريقة: POST
 * الرابط: /wasla/api/register.php
 */

// نسمح بالتواصل من أي مصدر (مهم لاحقًا لما React يتواصل معنا)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once '../config/database.php';
require_once '../models/User.php';

// نتأكد إن الطلب فعلاً POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مسموحة، استخدم POST"]);
    exit();
}

// نستقبل البيانات المرسلة على شكل JSON
$data = json_decode(file_get_contents("php://input"));

// نتأكد إن كل الحقول المطلوبة موجودة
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

// نتأكد إن الدور (role) قيمة صحيحة ومسموحة
$allowed_roles = ["admin", "teacher", "parent"];
if (!in_array($data->role, $allowed_roles)) {
    http_response_code(400);
    echo json_encode(["message" => "الدور المحدد غير صحيح"]);
    exit();
}

$database = new Database();
$db = $database->connect();

$user = new User($db);

// نتأكد إن البريد الإلكتروني مو مستخدم من قبل
$existing_user = $user->findByEmail($data->email);
if ($existing_user) {
    http_response_code(409); // 409 = تعارض بالبيانات
    echo json_encode(["message" => "هذا البريد الإلكتروني مستخدم من قبل"]);
    exit();
}

// نجهز بيانات المستخدم الجديد
$user->full_name = $data->full_name;
$user->email = $data->email;
$user->phone = $data->phone ?? null;
$user->role = $data->role;
$user->school_id = $data->school_id ?? null;

// أهم خطوة أمنية: نشفر كلمة المرور قبل ما نخزنها
// أبدًا ما نخزن كلمة المرور كما هي
$user->password_hash = password_hash($data->password, PASSWORD_BCRYPT);

// نحاول ننشئ المستخدم
if ($user->create()) {
    http_response_code(201); // 201 = تم الإنشاء بنجاح
    echo json_encode(["message" => "تم إنشاء المستخدم بنجاح"]);
} else {
    http_response_code(500);
    echo json_encode(["message" => "حدث خطأ أثناء إنشاء المستخدم"]);
}
