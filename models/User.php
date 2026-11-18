<?php
/**
 * نموذج المستخدمين (User)
 * يتعامل مع جدول Users بقاعدة البيانات
 */

class User
{
    private $conn;
    private $table = "Users";

    // خصائص المستخدم
    public $id;
    public $school_id;
    public $full_name;
    public $email;
    public $phone;
    public $password_hash;
    public $role;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * إنشاء مستخدم جديد
     */
    public function create()
    {
        $query = "INSERT INTO " . $this->table . "
                  (school_id, full_name, email, phone, password_hash, role)
                  VALUES (:school_id, :full_name, :email, :phone, :password_hash, :role)";

        $stmt = $this->conn->prepare($query);

        // تنظيف البيانات قبل إدخالها (حماية بسيطة إضافية)
        $this->full_name = htmlspecialchars(strip_tags($this->full_name));
        $this->email = htmlspecialchars(strip_tags($this->email));

        // ربط القيم بالاستعلام
        $stmt->bindParam(":school_id", $this->school_id);
        $stmt->bindParam(":full_name", $this->full_name);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":password_hash", $this->password_hash);
        $stmt->bindParam(":role", $this->role);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    /**
     * البحث عن مستخدم عن طريق البريد الإلكتروني
     * (نستخدمه وقت تسجيل الدخول)
     */
    public function findByEmail($email)
    {
        $query = "SELECT id, school_id, full_name, email, phone, password_hash, role
                  FROM " . $this->table . "
                  WHERE email = :email
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * جلب مستخدم عن طريق الـ ID (بدون كلمة المرور)
     */
    public function findById($id)
    {
        $query = "SELECT id, school_id, full_name, email, phone, role
                  FROM " . $this->table . "
                  WHERE id = :id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * جلب نسخة كلمة المرور المشفرة (نحتاجها للتحقق قبل التغيير)
     */
    public function getPasswordHash($id)
    {
        $query = "SELECT password_hash FROM " . $this->table . "
                  WHERE id = :id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $row['password_hash'] : null;
    }

    /**
     * تحديث كلمة مرور مستخدم
     */
    public function updatePassword($id, $password_hash)
    {
        $query = "UPDATE " . $this->table . "
                  SET password_hash = :password_hash
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":password_hash", $password_hash);
        $stmt->bindParam(":id", $id);

        return $stmt->execute();
    }
}