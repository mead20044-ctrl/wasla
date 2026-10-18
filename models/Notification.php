<?php
/**
 * نموذج الإشعارات (Notification)
 * يتعامل مع جدول Notifications بقاعدة البيانات
 */

class Notification
{
    private $conn;
    private $table = "Notifications";

    public $id;
    public $user_id;
    public $content_type;
    public $content_id;
    public $is_read;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * إنشاء إشعار لمستخدم واحد
     */
    public function create()
    {
        $query = "INSERT INTO " . $this->table . " (user_id, content_type, content_id)
                  VALUES (:user_id, :content_type, :content_id)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":content_type", $this->content_type);
        $stmt->bindParam(":content_id", $this->content_id);

        return $stmt->execute();
    }

    /**
     * إنشاء إشعار لكل أولياء أمور فصل معين دفعة وحدة
     */
    public function notifyClassParents($class_id, $content_type, $content_id)
    {
        $query = "SELECT DISTINCT sg.parent_id
                  FROM StudentGuardians sg
                  JOIN Students s ON s.id = sg.student_id
                  WHERE s.class_id = :class_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":class_id", $class_id);
        $stmt->execute();

        $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $insert_query = "INSERT INTO " . $this->table . " (user_id, content_type, content_id)
                          VALUES (:user_id, :content_type, :content_id)";
        $insert_stmt = $this->conn->prepare($insert_query);

        foreach ($parents as $parent) {
            $insert_stmt->bindParam(":user_id", $parent['parent_id']);
            $insert_stmt->bindParam(":content_type", $content_type);
            $insert_stmt->bindParam(":content_id", $content_id);
            $insert_stmt->execute();
        }
    }

    /**
     * جلب إشعارات مستخدم مع عنوان المحتوى (للعرض بالواجهة)
     * لإشعار الرسالة: العنوان هو اسم المرسل، ونرجع رقم المحادثة للانتقال لها
     */
    public function getAllByUserDetailed($user_id)
    {
        $query = "SELECT n.id, n.content_type, n.content_id, n.is_read, n.created_at,
                         CASE n.content_type
                             WHEN 'announcement' THEN a.title
                             WHEN 'assignment' THEN s.title
                             WHEN 'exam' THEN e.title
                             WHEN 'file' THEN f.file_name
                             WHEN 'message' THEN u.full_name
                         END AS title,
                         m.conversation_id AS conversation_id
                  FROM " . $this->table . " n
                  LEFT JOIN Announcements a ON n.content_type = 'announcement' AND a.id = n.content_id
                  LEFT JOIN Assignments s ON n.content_type = 'assignment' AND s.id = n.content_id
                  LEFT JOIN Exams e ON n.content_type = 'exam' AND e.id = n.content_id
                  LEFT JOIN Files f ON n.content_type = 'file' AND f.id = n.content_id
                  LEFT JOIN Messages m ON n.content_type = 'message' AND m.id = n.content_id
                  LEFT JOIN Users u ON u.id = m.sender_id
                  WHERE n.user_id = :user_id
                  ORDER BY n.created_at DESC, n.id DESC
                  LIMIT 50";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * تحديد إشعار معين كمقروء
     */
    public function markAsRead($id, $user_id)
    {
        $query = "UPDATE " . $this->table . "
                  SET is_read = 1
                  WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->bindParam(":user_id", $user_id);

        return $stmt->execute();
    }

    /**
     * تحديد كل إشعارات المستخدم كمقروءة
     */
    public function markAllAsRead($user_id)
    {
        $query = "UPDATE " . $this->table . "
                  SET is_read = 1
                  WHERE user_id = :user_id AND is_read = 0";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);

        return $stmt->execute();
    }

    /**
     * لما المستخدم يفتح محادثة، نحدد إشعارات رسائلها كمقروءة
     */
    public function markConversationMessagesAsRead($user_id, $conversation_id)
    {
        $query = "UPDATE " . $this->table . " n
                  JOIN Messages m ON m.id = n.content_id
                  SET n.is_read = 1
                  WHERE n.user_id = :user_id
                  AND n.content_type = 'message'
                  AND m.conversation_id = :conversation_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":conversation_id", $conversation_id);

        return $stmt->execute();
    }
}