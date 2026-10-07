<?php
/**
 * نموذج الرسائل (Message)
 * يتعامل مع جدول Messages
 */

class Message
{
    private $conn;
    private $table = "Messages";

    public $id;
    public $conversation_id;
    public $sender_id;
    public $content;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * إرسال رسالة جديدة
     */
    public function create()
    {
        $query = "INSERT INTO " . $this->table . " (conversation_id, sender_id, content)
                  VALUES (:conversation_id, :sender_id, :content)";

        $stmt = $this->conn->prepare($query);

        $this->content = htmlspecialchars(strip_tags($this->content));

        $stmt->bindParam(":conversation_id", $this->conversation_id);
        $stmt->bindParam(":sender_id", $this->sender_id);
        $stmt->bindParam(":content", $this->content);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * جلب كل رسائل محادثة (من الأقدم للأحدث)
     */
    public function getAllByConversation($conversation_id)
    {
        $query = "SELECT m.id, m.sender_id, u.full_name AS sender_name,
                         m.content, m.is_read, m.created_at
                  FROM " . $this->table . " m
                  JOIN Users u ON u.id = m.sender_id
                  WHERE m.conversation_id = :conversation_id
                  ORDER BY m.created_at ASC, m.id ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":conversation_id", $conversation_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * نحدد رسائل الطرف الثاني كمقروءة (لما أفتح المحادثة)
     */
    public function markAsRead($conversation_id, $reader_id)
    {
        $query = "UPDATE " . $this->table . "
                  SET is_read = 1
                  WHERE conversation_id = :conversation_id
                  AND sender_id != :reader_id
                  AND is_read = 0";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":conversation_id", $conversation_id);
        $stmt->bindParam(":reader_id", $reader_id);

        return $stmt->execute();
    }
}
