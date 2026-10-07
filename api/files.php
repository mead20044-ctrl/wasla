<?php
/**
 * API: الملفات
 * POST → رفع ملف جديد (الإدارة أو المعلمة) - يستقبل multipart/form-data
 * GET  → عرض الملفات
 *        - admin/teacher: يحتاج ?class_id=X
 *        - parent: يرجع تلقائيًا ملفات كل أبنائه
 * الرابط: /wasla/api/files.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/FileModel.php';
require_once '../middleware/auth_middleware.php';

$current_user = verifyToken();

$database = new Database();
$db = $database->connect();
$file = new FileModel($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    verifyRole($current_user, ['admin', 'teacher']);

    // هذا الـ API يستقبل بيانات النموذج (form-data) مو JSON، لأن فيه ملف مرفق
    // Postman: تبويب Body -> form-data، وليس raw/JSON
    if (empty($_POST['class_id']) || empty($_FILES['file'])) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد الفصل وإرفاق ملف"]);
        exit();
    }

    $uploaded_file = $_FILES['file'];

    // حد أقصى بسيط لحجم الملف: 10 ميجا
    if ($uploaded_file['size'] > 10 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(["message" => "حجم الملف كبير جدًا (الحد الأقصى 10 ميجا)"]);
        exit();
    }

    // نولّد اسم ملف فريد عشان ما يصير تعارض بين ملفين بنفس الاسم
    $original_name = basename($uploaded_file['name']);
    $extension = pathinfo($original_name, PATHINFO_EXTENSION);
    $unique_name = uniqid('file_', true) . '.' . $extension;

    $upload_dir = '../uploads/';
    $destination = $upload_dir . $unique_name;

    if (!move_uploaded_file($uploaded_file['tmp_name'], $destination)) {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء رفع الملف"]);
        exit();
    }

    $file->class_id = $_POST['class_id'];
    $file->subject_id = $_POST['subject_id'] ?? null;
    $file->uploaded_by = $current_user->id;
    $file->file_name = $original_name;
    $file->file_url = 'uploads/' . $unique_name;

    if ($file->create()) {
        http_response_code(201);
        echo json_encode([
            "message" => "تم رفع الملف بنجاح",
            "file" => [
                "id" => $file->id,
                "file_name" => $file->file_name,
                "file_url" => $file->file_url
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء حفظ بيانات الملف"]);
    }

} elseif ($method === 'GET') {

    if ($current_user->role === 'parent') {
        $files = $file->getAllByParent($current_user->id);
    } else {
        if (empty($_GET['class_id'])) {
            http_response_code(400);
            echo json_encode(["message" => "الرجاء تحديد class_id"]);
            exit();
        }
        $files = $file->getAllByClass($_GET['class_id']);
    }

    http_response_code(200);
    echo json_encode(["files" => $files]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}
