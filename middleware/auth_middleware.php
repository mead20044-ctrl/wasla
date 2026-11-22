<?php
/**
 * ملف التحقق من التوكن (JWT Middleware)
 * نستخدمه بأول أي API يحتاج المستخدم يكون مسجل دخول
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/env.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * دالة تتحقق من التوكن المرسل مع الطلب
 * ترجع بيانات المستخدم لو التوكن صحيح، أو توقف الطلب لو مو صحيح
 */
function verifyToken()
{
    // أسماء الهيدرز ما تفرق بين الحروف الكبيرة والصغيرة
    $headers = array_change_key_case(getallheaders(), CASE_LOWER);

    if (!isset($headers['authorization'])) {
        http_response_code(401);
        echo json_encode(["message" => "لم يتم إرسال التوكن، الرجاء تسجيل الدخول"]);
        exit();
    }

    $auth_header = $headers['authorization'];
    $token = str_replace('Bearer ', '', $auth_header);

    try {
        $decoded = JWT::decode($token, new Key(jwtSecret(), 'HS256'));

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
        http_response_code(403);
        echo json_encode(["message" => "ليس لديك صلاحية للقيام بهذا الإجراء"]);
        exit();
    }
}
