<?php
function audit_log(mysqli $conn, string $actor_type, int $actor_id, string $actor_name, string $action, string $target = '', string $details = ''): void {
    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $first = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        $ip = filter_var($first, FILTER_VALIDATE_IP) ? $first : $remoteAddr;
    } else {
        $ip = $remoteAddr;
    }
    $stmt = $conn->prepare(
        'INSERT INTO activity_log (actor_type, actor_id, actor_name, action, target, details, ip_address)
         VALUES (?,?,?,?,?,?,?)'
    );
    $stmt->bind_param('sisssss', $actor_type, $actor_id, $actor_name, $action, $target, $details, $ip);
    $stmt->execute();
    $stmt->close();
}
