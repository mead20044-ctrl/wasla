<?php
/**
 * API: كلمة المرور
 * POST → تغيير كلمة المرور
 *   - المستخدم لنفسه:   { "current_password": "...", "new_password": "..." }
 *   - الإدارة لمستخدم:  { "user_id": 5, "new_password": "..." }
 *                       (معلم أو ولي أمر بنفس المدرسة)
 * الرابط: /wasla/api/password.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/User.php';
require_once '../middleware/auth_middleware.php';

$current_user = verifyToken();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));

if (empty($data->new_password) || mb_strlen($data->new_password) < 8) {
    http_response_code(400);
    echo json_encode(["message" => "كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل"]);
    exit();
}

$database = new Database();
$db = $database->connect();
$user = new User($db);

if (!empty($data->user_id)) {
    // إعادة تعيين كلمة مرور مستخدم آخر: للإدارة فقط
    verifyRole($current_user, ['admin']);

    if (empty($current_user->school_id)) {
        http_response_code(400);
        echo json_encode(["message" => "حساب الإدارة غير مرتبط بمدرسة"]);
        exit();
    }

    $target = $user->findById($data->user_id);

    // لازم يكون معلم أو ولي أمر، ومن نفس مدرسة الإدارة
    if (
        !$target ||
        $target['school_id'] != $current_user->school_id ||
        !in_array($target['role'], ['teacher', 'parent'])
    ) {
        http_response_code(404);
        echo json_encode(["message" => "المستخدم غير موجود بهذه المدرسة"]);
        exit();
    }

    $new_hash = password_hash($data->new_password, PASSWORD_BCRYPT);

    if ($user->updatePassword($target['id'], $new_hash)) {
        http_response_code(200);
        echo json_encode(["message" => "تمت إعادة تعيين كلمة المرور"]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء تحديث كلمة المرور"]);
    }

} else {
    // المستخدم يغيّر كلمة مروره هو
    if (empty($data->current_password)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء إدخال كلمة المرور الحالية"]);
        exit();
    }

    $current_hash = $user->getPasswordHash($current_user->id);

    // نستخدم 400 مو 401، لأن الواجهة تعتبر 401 انتهاء جلسة وتخرج المستخدم
    if (!$current_hash || !password_verify($data->current_password, $current_hash)) {
        http_response_code(400);
        echo json_encode(["message" => "كلمة المرور الحالية غير صحيحة"]);
        exit();
    }

    if ($data->current_password === $data->new_password) {
        http_response_code(400);
        echo json_encode(["message" => "كلمة المرور الجديدة يجب أن تختلف عن الحالية"]);
        exit();
    }

    $new_hash = password_hash($data->new_password, PASSWORD_BCRYPT);

    if ($user->updatePassword($current_user->id, $new_hash)) {
        http_response_code(200);
        echo json_encode(["message" => "تم تغيير كلمة المرور بنجاح"]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء تحديث كلمة المرور"]);
    }
}