<?php
require_once "../includes/auth.php";
requireBackendRole(["admin"]);

$targetId = (int) ($_POST["user_id"] ?? 0);
$status = $_POST["status"] ?? "";

if (!in_array($status, ["active", "suspended", "pending"], true)) {
    jsonResponse("error", "Invalid status.");
}
if ($targetId === (int)currentUser()["id"]) {
    jsonResponse("error", "You cannot change your own status.");
}

Database::iud("UPDATE users SET status = '$status' WHERE id = $targetId");
jsonResponse("success", "User account status updated to " . $status . ".");
?>
