<?php
/**
 * نموذج الملفات (FileModel)
 * يتعامل مع جدول Files بقاعدة البيانات
 */

class FileModel
{
    private $conn;
    private $table = "Files";

    public $id;
    public $class_id;
    public $subject_id;
    public $uploaded_by;
    public $file_name;
    public $file_url;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * حفظ سجل ملف جديد
     * file_name: الاسم الذي يظهر للمستخدم
     * file_url: الاسم الداخلي للملف داخل uploads (ما نعرضه للمستخدمين)
     */
    public function create()
    {
        $query = "INSERT INTO " . $this->table . "
                  (class_id, subject_id, uploaded_by, file_name, file_url)
                  VALUES (:class_id, :subject_id, :uploaded_by, :file_name, :file_url)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":class_id", $this->class_id);
        $stmt->bindParam(":subject_id", $this->subject_id);
        $stmt->bindParam(":uploaded_by", $this->uploaded_by);
        $stmt->bindParam(":file_name", $this->file_name);
        $stmt->bindParam(":file_url", $this->file_url);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * جلب ملف واحد مع مدرسة فصله (نحتاجها لفحص الصلاحيات)
     */
    public function findById($id)
    {
        $query = "SELECT f.id, f.class_id, f.subject_id, f.uploaded_by,
                         f.file_name, f.file_url, f.created_at, c.school_id
                  FROM " . $this->table . " f
                  JOIN Classes c ON c.id = f.class_id
                  WHERE f.id = :id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * ملفات فصل معين (للإدارة والمعلم)
     */
    public function getAllByClass($class_id)
    {
        $query = "SELECT f.id, f.file_name, f.created_at, f.uploaded_by,
                         s.name AS subject_name, u.full_name AS uploaded_by_name
                  FROM " . $this->table . " f
                  LEFT JOIN Subjects s ON s.id = f.subject_id
                  JOIN Users u ON u.id = f.uploaded_by
                  WHERE f.class_id = :class_id
                  ORDER BY f.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":class_id", $class_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * ملفات فصول أبناء ولي أمر معين
     */
    public function getAllByParent($parent_id)
    {
        $query = "SELECT DISTINCT f.id, f.file_name, f.created_at,
                         s.name AS subject_name, u.full_name AS uploaded_by_name,
                         st.id AS student_id, st.full_name AS student_name
                  FROM " . $this->table . " f
                  JOIN Students st ON st.class_id = f.class_id
                  JOIN StudentGuardians sg ON sg.student_id = st.id
                  LEFT JOIN Subjects s ON s.id = f.subject_id
                  JOIN Users u ON u.id = f.uploaded_by
                  WHERE sg.parent_id = :parent_id
                  ORDER BY f.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":parent_id", $parent_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * حذف سجل ملف
     */
    public function delete($id)
    {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);

        return $stmt->execute();
    }
}