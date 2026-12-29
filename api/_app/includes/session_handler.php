<?php
/*
 * session_handler.php - Saves login sessions in the DATABASE instead of files
 * ---------------------------------------------------------------------------
 * On Vercel every request can run on a different server, so normal PHP session
 * files would be lost and users would be logged out all the time.
 * This class tells PHP to keep session data in the "sessions" table instead.
 */
class DbSessionHandler implements SessionHandlerInterface
{
    private $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    public function open($path, $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    // Load the saved data of this session (empty string if new)
    public function read($id): string|false
    {
        $stmt = $this->db->prepare("SELECT data FROM sessions WHERE id = ?");
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? $row['data'] : '';
    }

    // Save (insert or update) the session data
    public function write($id, $data): bool
    {
        $now  = time();
        $stmt = $this->db->prepare(
            "INSERT INTO sessions (id, data, updated_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)"
        );
        $stmt->bind_param('ssi', $id, $data, $now);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    // Delete a session (logout / new session id after login)
    public function destroy($id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM sessions WHERE id = ?");
        $stmt->bind_param('s', $id);
        $stmt->execute();
        $stmt->close();
        return true;
    }

    // Remove old sessions that were not used for a long time
    public function gc($maxLifetime): int|false
    {
        $limit = time() - $maxLifetime;
        $stmt  = $this->db->prepare("DELETE FROM sessions WHERE updated_at < ?");
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $deleted = $stmt->affected_rows;
        $stmt->close();
        return $deleted;
    }
}
