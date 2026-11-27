<?php
/**
 * API: تحميل ملف
 * GET ?id=X → يرسل الملف بعد فحص الصلاحيات
 *   - ولي الأمر: لو عنده ابن بفصل الملف
 *   - المعلم: لو يدرّس فصل الملف
 *   - الإدارة: أي ملف بمدرستها
 * الرابط: /wasla/api/file_download.php
 */

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Expose-Headers: Content-Disposition");
// هذا للرسائل (الأخطاء)، ونغيّره قبل إرسال الملف نفسه
header("Content-Type: application/json; charset=UTF-8");

require_once '../config/database.php';
require_once '../models/FileModel.php';
require_once '../middleware/auth_middleware.php';
require_once '../middleware/permissions.php';

$current_user = verifyToken();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
    exit();
}

if (empty($_GET['id'])) {
    http_response_code(400);
    echo json_encode(["message" => "الرجاء تحديد id الملف"]);
    exit();
}

$database = new Database();
$db = $database->connect();
$fileModel = new FileModel($db);

$row = $fileModel->findById($_GET['id']);

if (!$row) {
    denyAccess(404, "الملف غير موجود");
}

// فحص الصلاحيات
if ($current_user->role === 'parent') {
    $query = "SELECT sg.id
              FROM StudentGuardians sg
              JOIN Students st ON st.id = sg.student_id
              WHERE sg.parent_id = :parent_id AND st.class_id = :class_id
              LIMIT 1";

    $stmt = $db->prepare($query);
    $stmt->bindParam(":parent_id", $current_user->id);
    $stmt->bindParam(":class_id", $row['class_id']);
    $stmt->execute();

    if (!$stmt->fetch()) {
        denyAccess(403, "ليس لديك صلاحية لهذا الملف");
    }
} else {
    if ($row['school_id'] != $current_user->school_id) {
        denyAccess(403, "ليس لديك صلاحية لهذا الملف");
    }

    if (
        $current_user->role === 'teacher' &&
        !teacherHasClass($db, $current_user->id, $row['class_id'])
    ) {
        denyAccess(403, "هذا الملف ليس من فصولك");
    }
}

$path = __DIR__ . '/../uploads/' . basename($row['file_url']);

if (!is_file($path)) {
    denyAccess(404, "ملف التخزين غير موجود");
}

// نوع المحتوى من الامتداد (مو من اللي أرسله المستخدم)
$content_types = [
    'pdf' => 'application/pdf',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'txt' => 'text/plain; charset=UTF-8',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
];

$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$content_type = $content_types[$ext] ?? 'application/octet-stream';

// اسم احتياطي بحروف إنجليزية، والاسم الأصلي بصيغة UTF-8 للمتصفحات الحديثة
$download_name = $row['file_name'];
$fallback_name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $download_name);

if ($fallback_name === '' || $fallback_name === null || trim($fallback_name, '_.') === '') {
    $fallback_name = 'file.' . $ext;
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header("Content-Type: " . $content_type);
header("Content-Length: " . filesize($path));
header("Content-Disposition: attachment; filename=\"" . $fallback_name . "\"; filename*=UTF-8''" . rawurlencode($download_name));
header("X-Content-Type-Options: nosniff");

readfile($path);
exit();