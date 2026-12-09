<?php
require_once "../includes/auth.php";
requireBackendRole(["client", "freelancer"]);

$uid = (int) currentUser()["id"];
$cid = (int) ($_POST["contract_id"] ?? 0);
$reason = trim($_POST["reason"] ?? "");
$desc = trim($_POST["description"] ?? "");

if ($reason === "" || $desc === "") {
    jsonResponse("error", "Please provide a reason and description for the dispute.");
}

$res = Database::search("SELECT * FROM contracts WHERE id = $cid AND (client_id = $uid OR freelancer_id = $uid)");
$ct = $res ? $res->fetch_assoc() : null;
if (!$ct) {
    jsonResponse("error", "Contract not found.");
}

$escReason = Database::escape($reason);
$escDesc = Database::escape($desc);

Database::beginTransaction();
try {
    Database::iud("INSERT INTO disputes (contract_id, raised_by, reason, description, status)
        VALUES ($cid, $uid, '$escReason', '$escDesc', 'open')");
    Database::iud("UPDATE contracts SET status = 'disputed' WHERE id = $cid");
    if (!empty($ct["project_id"])) {
        Database::iud("UPDATE projects SET status = 'disputed' WHERE id = " . (int)$ct["project_id"]);
    }
    Database::commit();
    jsonResponse("success", "Dispute submitted to Admin for resolution.");
} catch (Throwable $e) {
    Database::rollback();
    jsonResponse("error", "Failed to open dispute.");
}
?>
