<?php
/**
 * ملف التحقق من التوكن (JWT Middleware)
 * نستخدمه بأول أي API يحتاج المستخدم يكون مسجل دخول
 */

require_once __DIR__ . '/../vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// نفس المفتاح السري المستخدم بملف login.php
// لازم يكون نفس المفتاح بالضبط بالمكانين
define('JWT_SECRET_KEY', 'wasla_secret_key_2026_change_this_later');

/**
 * دالة تتحقق من التوكن المرسل مع الطلب
 * ترجع بيانات المستخدم لو التوكن صحيح، أو توقف الطلب لو مو صحيح
 */
function verifyToken()
{
    // التوكن يُرسل عادة بهيدر اسمه Authorization بالشكل: Bearer xxxxxxx
    $headers = getallheaders();

    if (!isset($headers['Authorization'])) {
        http_response_code(401);
        echo json_encode(["message" => "لم يتم إرسال التوكن، الرجاء تسجيل الدخول"]);
        exit();
    }

    // نفصل كلمة "Bearer" عن التوكن نفسه
    $auth_header = $headers['Authorization'];
    $token = str_replace('Bearer ', '', $auth_header);

    try {
        // نفك تشفير التوكن ونتأكد إنه صحيح وما انتهت صلاحيته
        $decoded = JWT::decode($token, new Key(JWT_SECRET_KEY, 'HS256'));

        // نرجع بيانات المستخدم المخزنة جوه التوكن
        return $decoded->data;

    } catch (Exception $e) {
        http_response_code(401);
        echo json_encode(["message" => "التوكن غير صالح أو منتهي الصلاحية"]);
        exit();
    }
}

/**
 * دالة تتأكد إن المستخدم عنده دور معين (صلاحية)
 * مثال: verifyRole($user, ['admin']) تتأكد إنه مدير بس
 */
function verifyRole($user, $allowed_roles)
{
    if (!in_array($user->role, $allowed_roles)) {
        http_response_code(403); // 403 = ممنوع (Forbidden)
        echo json_encode(["message" => "ليس لديك صلاحية للقيام بهذا الإجراء"]);
        exit();
    }
}
