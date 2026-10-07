<?php
/**
 * نموذج الملفات (File)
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

    public function getAllByClass($class_id)
    {
        $query = "SELECT f.id, f.file_name, f.file_url, f.created_at,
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

    public function getAllByParent($parent_id)
    {
        $query = "SELECT DISTINCT f.id, f.file_name, f.file_url, f.created_at,
                         s.name AS subject_name, u.full_name AS uploaded_by_name,
                         st.full_name AS student_name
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
}
