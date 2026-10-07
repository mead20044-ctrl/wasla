<?php
/**
 * نموذج الواجبات (Assignment)
 * يتعامل مع جدول Assignments بقاعدة البيانات
 */

class Assignment
{
    private $conn;
    private $table = "Assignments";

    public $id;
    public $class_id;
    public $subject_id;
    public $created_by;
    public $title;
    public $description;
    public $due_date;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function create()
    {
        $query = "INSERT INTO " . $this->table . "
                  (class_id, subject_id, created_by, title, description, due_date)
                  VALUES (:class_id, :subject_id, :created_by, :title, :description, :due_date)";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));

        $stmt->bindParam(":class_id", $this->class_id);
        $stmt->bindParam(":subject_id", $this->subject_id);
        $stmt->bindParam(":created_by", $this->created_by);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":due_date", $this->due_date);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function getAllByClass($class_id)
    {
        $query = "SELECT a.id, a.title, a.description, a.due_date, a.created_at,
                         s.name AS subject_name, u.full_name AS created_by_name
                  FROM " . $this->table . " a
                  JOIN Subjects s ON s.id = a.subject_id
                  JOIN Users u ON u.id = a.created_by
                  WHERE a.class_id = :class_id
                  ORDER BY a.due_date ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":class_id", $class_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllByParent($parent_id)
    {
        $query = "SELECT DISTINCT a.id, a.title, a.description, a.due_date, a.created_at,
                         s.name AS subject_name, u.full_name AS created_by_name,
                         st.full_name AS student_name
                  FROM " . $this->table . " a
                  JOIN Students st ON st.class_id = a.class_id
                  JOIN StudentGuardians sg ON sg.student_id = st.id
                  JOIN Subjects s ON s.id = a.subject_id
                  JOIN Users u ON u.id = a.created_by
                  WHERE sg.parent_id = :parent_id
                  ORDER BY a.due_date ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":parent_id", $parent_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
