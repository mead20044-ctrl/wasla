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

// نجيب مكتبة JWT اللي حملناها بـ Composer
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
// نستخدم password_verify() لأن كلمة المرور مخزنة مشفرة (ما نقدر نقارنها مباشرة)
if (!$found_user || !password_verify($data->password, $found_user['password_hash'])) {
    http_response_code(401); // 401 = غير مصرح
    echo json_encode(["message" => "البريد الإلكتروني أو كلمة المرور غير صحيحة"]);
    exit();
}

// ========================================
// مفتاح سري نستخدمه لتوقيع الـ Token
// مهم جدًا: هذا المفتاح لازم يبقى سري ولا يتشارك مع أحد
// ========================================
$secret_key = "wasla_secret_key_2026_change_this_later";

// نحدد وقت انتهاء صلاحية الـ Token (بعد 24 ساعة من الآن)
$issued_at = time();
$expiration_time = $issued_at + (60 * 60 * 24); // 24 ساعة

// البيانات اللي بنحطها جوه الـ Token (Payload)
$payload = [
    "iat" => $issued_at,           // وقت الإصدار
    "exp" => $expiration_time,     // وقت الانتهاء
    "data" => [
        "id" => $found_user['id'],
        "full_name" => $found_user['full_name'],
        "role" => $found_user['role'],
        "school_id" => $found_user['school_id']
    ]
];

// ننشئ التوكن ونوقعه بالمفتاح السري
$jwt = JWT::encode($payload, $secret_key, 'HS256');

// نرجع التوكن + بيانات المستخدم الأساسية للواجهة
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
