<?php
/**
 * نموذج الإعلانات (Announcement)
 * يتعامل مع جدول Announcements بقاعدة البيانات
 */

class Announcement
{
    private $conn;
    private $table = "Announcements";

    public $id;
    public $class_id;
    public $subject_id;
    public $created_by;
    public $title;
    public $content;
    public $is_urgent;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * إنشاء إعلان جديد
     */
    public function create()
    {
        $query = "INSERT INTO " . $this->table . "
                  (class_id, subject_id, created_by, title, content, is_urgent)
                  VALUES (:class_id, :subject_id, :created_by, :title, :content, :is_urgent)";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->content = htmlspecialchars(strip_tags($this->content));

        $stmt->bindParam(":class_id", $this->class_id);
        $stmt->bindParam(":subject_id", $this->subject_id);
        $stmt->bindParam(":created_by", $this->created_by);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":is_urgent", $this->is_urgent, PDO::PARAM_BOOL);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * جلب كل إعلانات فصل معين، مع اسم المادة (لو موجودة) واسم من نشر الإعلان
     */
    public function getAllByClass($class_id)
    {
        $query = "SELECT a.id, a.title, a.content, a.is_urgent, a.created_at,
                         s.name AS subject_name, u.full_name AS created_by_name
                  FROM " . $this->table . " a
                  LEFT JOIN Subjects s ON s.id = a.subject_id
                  JOIN Users u ON u.id = a.created_by
                  WHERE a.class_id = :class_id
                  ORDER BY a.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":class_id", $class_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * جلب كل الإعلانات الخاصة بأبناء ولي أمر معين (عبر كل فصولهم)
     */
    public function getAllByParent($parent_id)
    {
        $query = "SELECT DISTINCT a.id, a.title, a.content, a.is_urgent, a.created_at,
                         s.name AS subject_name, u.full_name AS created_by_name,
                         st.full_name AS student_name
                  FROM " . $this->table . " a
                  JOIN Students st ON st.class_id = a.class_id
                  JOIN StudentGuardians sg ON sg.student_id = st.id
                  LEFT JOIN Subjects s ON s.id = a.subject_id
                  JOIN Users u ON u.id = a.created_by
                  WHERE sg.parent_id = :parent_id
                  ORDER BY a.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":parent_id", $parent_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
