<?php
/**
 * API: بيانات المستخدم الحالي (محمي بالتوكن)
 * الطريقة: GET
 * الرابط: /wasla/api/me.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once '../middleware/auth_middleware.php';

// أول خطوة بأي API محمي: نتأكد إن المستخدم مسجل دخول
// لو التوكن غلط أو ناقص، الدالة نفسها توقف الطلب وترجع رسالة خطأ
$current_user = verifyToken();

// لو وصلنا هذا السطر، معناها التوكن صحيح والمستخدم معروف
http_response_code(200);
echo json_encode([
    "message" => "هذي بياناتك الحالية (محمية بالتوكن)",
    "user" => [
        "id" => $current_user->id,
        "full_name" => $current_user->full_name,
        "role" => $current_user->role
    ]
]);
