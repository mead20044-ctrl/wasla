<?php
/**
 * ملف اختبار: نتأكد إن الاتصال بقاعدة البيانات شغال
 * هذا الملف مؤقت للاختبار بس، بنحذفه بعدين
 */

// نجيب ملف الاتصال بقاعدة البيانات
require_once 'config/database.php';

// نجيب ملف الـ Model
require_once 'models/User.php';

// ننشئ اتصال بقاعدة البيانات
$database = new Database();
$db = $database->connect();

if ($db) {
    echo "✅ الاتصال بقاعدة البيانات نجح!<br>";

    // نجرب نسوي عملية بسيطة: نعد كم مستخدم موجود بالجدول (المفروض 0 لأنه جدول فاضي لسا)
    $user = new User($db);

    $query = "SELECT COUNT(*) as total FROM Users";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    echo "عدد المستخدمين الحالي بقاعدة البيانات: " . $result['total'];
} else {
    echo "❌ فشل الاتصال بقاعدة البيانات";
}
