<?php
function addNotification(
    mysqli $conn,
    int    $user_id,
    string $type,
    string $message,
    ?int   $related_id    = null,
    bool   $user_visible  = true,
    bool   $admin_visible = false
): bool {
    $uv = (int)$user_visible;
    $av = (int)$admin_visible;
    $ri = $related_id;
    $stmt = $conn->prepare(
        'INSERT INTO notifications
           (user_id, type, message, related_id, user_visible, admin_visible, user_viewed, admin_viewed, created_at)
         VALUES (?, ?, ?, ?, ?, ?, 0, 0, NOW())'
    );
    $stmt->bind_param('isssii', $user_id, $type, $message, $ri, $uv, $av);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function getUnreadCount(mysqli $conn, int $user_id, string $role = 'user'): int {
    if ($role === 'admin') {
        $r = $conn->query('SELECT COUNT(*) FROM notifications WHERE admin_visible=1 AND admin_viewed=0');
        return (int)$r->fetch_row()[0];
    }
    $stmt = $conn->prepare(
        'SELECT COUNT(*) FROM notifications WHERE user_id=? AND user_visible=1 AND user_viewed=0'
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    return (int)$count;
}

function getNotifications(mysqli $conn, int $user_id, int $limit = 50, string $role = 'user'): array {
    if ($role === 'admin') {
        $stmt = $conn->prepare(
            'SELECT n.*, u.name AS related_user
             FROM notifications n
             LEFT JOIN users u ON n.user_id = u.id
             WHERE n.admin_visible=1
             ORDER BY n.created_at DESC LIMIT ?'
        );
        $stmt->bind_param('i', $limit);
    } else {
        $stmt = $conn->prepare(
            'SELECT * FROM notifications
             WHERE user_id=? AND user_visible=1
             ORDER BY created_at DESC LIMIT ?'
        );
        $stmt->bind_param('ii', $user_id, $limit);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function markAsRead(mysqli $conn, int $notification_id, int $user_id, string $role = 'user'): bool {
    if ($role === 'admin') {
        $stmt = $conn->prepare('UPDATE notifications SET admin_viewed=1 WHERE id=? AND admin_visible=1');
        $stmt->bind_param('i', $notification_id);
    } else {
        $stmt = $conn->prepare('UPDATE notifications SET user_viewed=1 WHERE id=? AND user_id=? AND user_visible=1');
        $stmt->bind_param('ii', $notification_id, $user_id);
    }
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function markAllAsRead(mysqli $conn, int $user_id, string $role = 'user'): bool {
    if ($role === 'admin') {
        $stmt = $conn->prepare('UPDATE notifications SET admin_viewed=1 WHERE admin_visible=1 AND admin_viewed=0');
    } else {
        $stmt = $conn->prepare('UPDATE notifications SET user_viewed=1 WHERE user_id=? AND user_visible=1 AND user_viewed=0');
        $stmt->bind_param('i', $user_id);
    }
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'Just now';
    if ($diff < 3600)   return floor($diff / 60) . ' min ago';
    if ($diff < 86400)  return floor($diff / 3600) . ' hour' . (floor($diff / 3600) > 1 ? 's' : '') . ' ago';
    if ($diff < 604800) return floor($diff / 86400) . ' day' . (floor($diff / 86400) > 1 ? 's' : '') . ' ago';
    return date('M d, Y', strtotime($datetime));
}
