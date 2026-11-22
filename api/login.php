<?php
/**
 * API: تسجيل الدخول
 * الطريقة: POST
 * الرابط: /wasla/api/login.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once '../vendor/autoload.php';
use Firebase\JWT\JWT;

require_once '../config/database.php';
require_once '../models/User.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مسموحة، استخدم POST"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));

if (empty($data->email) || empty($data->password)) {
    http_response_code(400);
    echo json_encode(["message" => "الرجاء إدخال البريد الإلكتروني وكلمة المرور"]);
    exit();
}

$database = new Database();
$db = $database->connect();

$user = new User($db);

// نجيب بيانات المستخدم بالبريد الإلكتروني
$found_user = $user->findByEmail($data->email);

// نتأكد إن المستخدم موجود، وإن كلمة المرور صحيحة
if (!$found_user || !password_verify($data->password, $found_user['password_hash'])) {
    http_response_code(401);
    echo json_encode(["message" => "البريد الإلكتروني أو كلمة المرور غير صحيحة"]);
    exit();
}

// المفتاح السري يجي من ملف .env
$secret_key = jwtSecret();

// صلاحية التوكن: 24 ساعة
$issued_at = time();
$expiration_time = $issued_at + (60 * 60 * 24);

$payload = [
    "iat" => $issued_at,
    "exp" => $expiration_time,
    "data" => [
        "id" => $found_user['id'],
        "full_name" => $found_user['full_name'],
        "role" => $found_user['role'],
        "school_id" => $found_user['school_id']
    ]
];

$jwt = JWT::encode($payload, $secret_key, 'HS256');

http_response_code(200);
echo json_encode([
    "message" => "تم تسجيل الدخول بنجاح",
    "token" => $jwt,
    "user" => [
        "id" => $found_user['id'],
        "full_name" => $found_user['full_name'],
        "email" => $found_user['email'],
        "role" => $found_user['role']
    ]
]);