<?php
/**
 * API: الملفات
 * POST   → رفع ملف (الإدارة أو المعلم، والمعلم لفصوله ومواده فقط)
 *          multipart/form-data: file, class_id, subject_id (اختياري)
 *          بعد الرفع يوصل إشعار لأولياء أمور الفصل
 * GET    → عرض الملفات
 *          - parent: ملفات فصول أبنائه
 *          - admin/teacher: ?class_id=X (والمعلم لفصوله فقط)
 * DELETE → حذف ملف ?id=X (الإدارة، أو المعلم الذي رفعه)
 * التحميل يتم من file_download.php بعد فحص الصلاحيات
 * الرابط: /wasla/api/files.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/FileModel.php';
require_once '../models/Notification.php';
require_once '../middleware/auth_middleware.php';
require_once '../middleware/permissions.php';

$current_user = verifyToken();

$database = new Database();
$db = $database->connect();
$fileModel = new FileModel($db);

$method = $_SERVER['REQUEST_METHOD'];

// الحد الأقصى لحجم الملف: 10 ميجابايت
$max_size = 10 * 1024 * 1024;

// الامتدادات المسموحة وأنواع المحتوى المقبولة لكل واحد
$office_zip_types = ['application/zip', 'application/octet-stream'];

$allowed_types = [
    'pdf' => ['application/pdf'],
    'png' => ['image/png'],
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'txt' => ['text/plain'],
    'docx' => array_merge(
        ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        $office_zip_types
    ),
    'xlsx' => array_merge(
        ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        $office_zip_types
    ),
    'pptx' => array_merge(
        ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        $office_zip_types
    ),
];

if ($method === 'POST') {
    verifyRole($current_user, ['admin', 'teacher']);

    if (empty($_POST['class_id'])) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد الفصل"]);
        exit();
    }

    $class_id = $_POST['class_id'];
    $subject_id = !empty($_POST['subject_id']) ? $_POST['subject_id'] : null;

    // الفصل والمادة لازم يكونون من مدرسته، والمعلم لازم يدرّسهم
    verifyPublishAccess($db, $current_user, $class_id, $subject_id, false);

    if (!isset($_FILES['file'])) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء اختيار ملف"]);
        exit();
    }

    $upload = $_FILES['file'];

    if ($upload['error'] !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => "حجم الملف أكبر من المسموح (10 ميجابايت)",
            UPLOAD_ERR_FORM_SIZE => "حجم الملف أكبر من المسموح (10 ميجابايت)",
            UPLOAD_ERR_NO_FILE => "الرجاء اختيار ملف",
        ];

        http_response_code(400);
        echo json_encode([
            "message" => $messages[$upload['error']] ?? "فشل رفع الملف، حاول مرة أخرى"
        ]);
        exit();
    }

    if ($upload['size'] > $max_size) {
        http_response_code(400);
        echo json_encode(["message" => "حجم الملف أكبر من المسموح (10 ميجابايت)"]);
        exit();
    }

    if (!is_uploaded_file($upload['tmp_name'])) {
        http_response_code(400);
        echo json_encode(["message" => "ملف غير صالح"]);
        exit();
    }

    // نتحقق من الامتداد
    $ext = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));

    if (!isset($allowed_types[$ext])) {
        http_response_code(400);
        echo json_encode([
            "message" => "نوع الملف غير مسموح. المسموح: " . implode(', ', array_keys($allowed_types))
        ]);
        exit();
    }

    // ونتحقق من محتوى الملف الحقيقي، مو بس اسمه
    if (!class_exists('finfo')) {
        http_response_code(500);
        echo json_encode(["message" => "إعدادات الخادم ناقصة (fileinfo)"]);
        exit();
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($upload['tmp_name']);

    if (!in_array($mime, $allowed_types[$ext], true)) {
        http_response_code(400);
        echo json_encode(["message" => "محتوى الملف لا يطابق نوعه"]);
        exit();
    }

    $upload_dir = __DIR__ . '/../uploads/';

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    // الاسم المحفوظ عشوائي، فما أحد يقدر يخمنه ولا يرفع اسم خطير
    $stored_name = bin2hex(random_bytes(16)) . '.' . $ext;

    if (!move_uploaded_file($upload['tmp_name'], $upload_dir . $stored_name)) {
        http_response_code(500);
        echo json_encode(["message" => "تعذر حفظ الملف على الخادم"]);
        exit();
    }

    // الاسم الذي يظهر للمستخدمين: نبقي الحروف والأرقام والمسافات و . _ ( ) -
    $display_name = pathinfo($upload['name'], PATHINFO_BASENAME);
    $display_name = preg_replace('/[^\p{L}\p{N}\s._()\-]+/u', '', $display_name) ?? '';
    $display_name = trim(mb_substr($display_name, 0, 150));

    if ($display_name === '') {
        $display_name = 'file.' . $ext;
    }

    $fileModel->class_id = $class_id;
    $fileModel->subject_id = $subject_id;
    $fileModel->uploaded_by = $current_user->id;
    $fileModel->file_name = $display_name;
    $fileModel->file_url = $stored_name;

    if ($fileModel->create()) {
        // إشعار لأولياء أمور الفصل. لو فشل ما نفشّل الرفع نفسه
        try {
            $notification = new Notification($db);
            $notification->notifyClassParents($class_id, 'file', $fileModel->id);
        } catch (Throwable $e) {
            error_log("File notification failed: " . $e->getMessage());
        }

        http_response_code(201);
        echo json_encode([
            "message" => "تم رفع الملف بنجاح",
            "file" => [
                "id" => $fileModel->id,
                "file_name" => $display_name
            ]
        ]);
    } else {
        unlink($upload_dir . $stored_name);

        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء حفظ الملف"]);
    }

} elseif ($method === 'GET') {

    if ($current_user->role === 'parent') {
        $files = $fileModel->getAllByParent($current_user->id);
    } else {
        if (empty($_GET['class_id'])) {
            http_response_code(400);
            echo json_encode(["message" => "الرجاء تحديد class_id"]);
            exit();
        }

        verifyClassAccess($db, $current_user, $_GET['class_id']);
        $files = $fileModel->getAllByClass($_GET['class_id']);
    }

    http_response_code(200);
    echo json_encode(["files" => $files]);

} elseif ($method === 'DELETE') {
    verifyRole($current_user, ['admin', 'teacher']);

    if (empty($_GET['id'])) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد id الملف"]);
        exit();
    }

    $row = $fileModel->findById($_GET['id']);

    if (!$row || $row['school_id'] != $current_user->school_id) {
        http_response_code(404);
        echo json_encode(["message" => "الملف غير موجود"]);
        exit();
    }

    if ($current_user->role === 'teacher' && $row['uploaded_by'] != $current_user->id) {
        http_response_code(403);
        echo json_encode(["message" => "يمكنك حذف الملفات التي رفعتها فقط"]);
        exit();
    }

    $path = __DIR__ . '/../uploads/' . basename($row['file_url']);

    if (is_file($path)) {
        unlink($path);
    }

    if ($fileModel->delete($row['id'])) {
        http_response_code(200);
        echo json_encode(["message" => "تم حذف الملف"]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء حذف الملف"]);
    }

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}
