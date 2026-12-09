<?php
require_once "../includes/auth.php";
requireBackendRole(["client", "freelancer"]);

$uid = (int) currentUser()["id"];
$cid = (int) ($_POST["contract_id"] ?? 0);
$msg = trim($_POST["message"] ?? "");

if ($msg === "") {
    jsonResponse("error", "Message cannot be empty.");
}

$chk = Database::search("SELECT id FROM contracts WHERE id = $cid AND (client_id = $uid OR freelancer_id = $uid)");
if (!$chk || $chk->num_rows === 0) {
    jsonResponse("error", "Contract not found.");
}

$escMsg = Database::escape($msg);
Database::iud("INSERT INTO messages (contract_id, sender_id, message) VALUES ($cid, $uid, '$escMsg')");
jsonResponse("success", "Message sent.");
?>
