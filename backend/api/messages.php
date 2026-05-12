<?php
// ============================================================
//  backend/api/messages.php
//  GET  → contacts list OR conversation with ?with=id
//  POST → send message {receiver_id, message}
// ============================================================
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../config/helpers.php';
require_once '../config/db.php';

$user = requireAuth();
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {

    // Single conversation
    if (!empty($_GET['with'])) {

        $otherId = (int)$_GET['with'];

        // Mark received messages as read
        $stmt = $db->prepare(
            'UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?'
        );
        $stmt->bind_param('ii', $otherId, $user['id']);
        $stmt->execute();
        $stmt->close();

        // Fetch conversation
        $stmt = $db->prepare(
            'SELECT 
                m.*,
                u.name AS sender_name,
                u.photo AS sender_photo
             FROM messages m
             JOIN users u ON m.sender_id = u.id
             WHERE 
                (m.sender_id = ? AND m.receiver_id = ?)
                OR
                (m.sender_id = ? AND m.receiver_id = ?)
             ORDER BY m.sent_at ASC'
        );

        $stmt->bind_param(
            'iiii',
            $user['id'],
            $otherId,
            $otherId,
            $user['id']
        );

        $stmt->execute();
        $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        respond(true, 'OK', $messages);
    }

    // ========================================================
    // CONTACT LIST
    // ========================================================

    $id = $user['id'];

    // Teacher: show ALL students, even if no conversation exists
    if ($user['role'] === 'teacher') {

        $stmt = $db->prepare(
            "SELECT
                u.id,
                u.name,
                u.email,
                u.photo,
                u.role,
                u.department,
                u.semester,

                (
                    SELECT message
                    FROM messages
                    WHERE 
                        (sender_id = ? AND receiver_id = u.id)
                        OR
                        (sender_id = u.id AND receiver_id = ?)
                    ORDER BY sent_at DESC
                    LIMIT 1
                ) AS last_msg,

                (
                    SELECT sent_at
                    FROM messages
                    WHERE 
                        (sender_id = ? AND receiver_id = u.id)
                        OR
                        (sender_id = u.id AND receiver_id = ?)
                    ORDER BY sent_at DESC
                    LIMIT 1
                ) AS last_time,

                (
                    SELECT COUNT(*)
                    FROM messages
                    WHERE sender_id = u.id
                    AND receiver_id = ?
                    AND is_read = 0
                ) AS unread

             FROM users u
             WHERE u.role = 'student'
             AND u.is_active = 1
             ORDER BY 
                last_time DESC,
                u.name ASC"
        );

        $stmt->bind_param(
            'iiiii',
            $id,
            $id,
            $id,
            $id,
            $id
        );

        $stmt->execute();
        $contacts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        respond(true, 'OK', $contacts);
    }

    // Student: show ALL teachers, even if no conversation exists
    if ($user['role'] === 'student') {

        $stmt = $db->prepare(
            "SELECT
                u.id,
                u.name,
                u.email,
                u.photo,
                u.role,
                u.department,
                u.semester,

                (
                    SELECT message
                    FROM messages
                    WHERE 
                        (sender_id = ? AND receiver_id = u.id)
                        OR
                        (sender_id = u.id AND receiver_id = ?)
                    ORDER BY sent_at DESC
                    LIMIT 1
                ) AS last_msg,

                (
                    SELECT sent_at
                    FROM messages
                    WHERE 
                        (sender_id = ? AND receiver_id = u.id)
                        OR
                        (sender_id = u.id AND receiver_id = ?)
                    ORDER BY sent_at DESC
                    LIMIT 1
                ) AS last_time,

                (
                    SELECT COUNT(*)
                    FROM messages
                    WHERE sender_id = u.id
                    AND receiver_id = ?
                    AND is_read = 0
                ) AS unread

             FROM users u
             WHERE u.role = 'teacher'
             AND u.is_active = 1
             ORDER BY 
                last_time DESC,
                u.name ASC"
        );

        $stmt->bind_param(
            'iiiii',
            $id,
            $id,
            $id,
            $id,
            $id
        );

        $stmt->execute();
        $contacts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        respond(true, 'OK', $contacts);
    }

    // Admin or other role: show users with existing conversations only
    $stmt = $db->prepare(
        "SELECT DISTINCT 
            u.id,
            u.name,
            u.email,
            u.photo,
            u.role,
            u.department,
            u.semester,

            (
                SELECT message
                FROM messages
                WHERE 
                    (sender_id = ? AND receiver_id = u.id)
                    OR
                    (sender_id = u.id AND receiver_id = ?)
                ORDER BY sent_at DESC
                LIMIT 1
            ) AS last_msg,

            (
                SELECT sent_at
                FROM messages
                WHERE 
                    (sender_id = ? AND receiver_id = u.id)
                    OR
                    (sender_id = u.id AND receiver_id = ?)
                ORDER BY sent_at DESC
                LIMIT 1
            ) AS last_time,

            (
                SELECT COUNT(*)
                FROM messages
                WHERE sender_id = u.id
                AND receiver_id = ?
                AND is_read = 0
            ) AS unread

         FROM users u
         JOIN messages m 
            ON (m.sender_id = u.id AND m.receiver_id = ?)
            OR (m.sender_id = ? AND m.receiver_id = u.id)

         WHERE u.id != ?
         ORDER BY last_time DESC"
    );

    $stmt->bind_param(
        'iiiiiiii',
        $id,
        $id,
        $id,
        $id,
        $id,
        $id,
        $id,
        $id
    );

    $stmt->execute();
    $contacts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    respond(true, 'OK', $contacts);
}

if ($method === 'POST') {

    $body = getBody();

    $receiverId = (int)($body['receiver_id'] ?? 0);
    $message = clean($body['message'] ?? '');

    if (!$receiverId || !$message) {
        respond(false, 'receiver_id and message required.');
    }

    if ($receiverId === (int)$user['id']) {
        respond(false, 'Cannot message yourself.');
    }

    $stmt = $db->prepare(
        'INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)'
    );

    $stmt->bind_param(
        'iis',
        $user['id'],
        $receiverId,
        $message
    );

    if (!$stmt->execute()) {
        respond(false, 'Failed to send message.');
    }

    $messageId = $stmt->insert_id;
    $stmt->close();

    respond(true, 'Sent.', [
        'id' => $messageId,
        'sender_id' => $user['id'],
        'receiver_id' => $receiverId,
        'message' => $message,
        'sent_at' => date('Y-m-d H:i:s')
    ]);
}

respond(false, 'Invalid request.');
