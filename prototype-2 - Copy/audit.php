<?php
require 'database.php';
if (session_status() === PHP_SESSION_NONE) session_start();

function log_audit($pdo, $user_id, $event_type, $target_table = null, $target_id = null, $message = null, $details = null) {
  try {
    $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, event_type, target_table, target_id, message, details) VALUES (:user_id, :event_type, :target_table, :target_id, :message, :details)');
    $stmt->execute([
      'user_id' => $user_id,
      'event_type' => $event_type,
      'target_table' => $target_table,
      'target_id' => $target_id,
      'message' => $message,
      'details' => $details ? json_encode($details) : null,
    ]);
  } catch (Exception $e) {
    // best-effort: ignore logging failures to avoid breaking primary flows
  }
}

?>
