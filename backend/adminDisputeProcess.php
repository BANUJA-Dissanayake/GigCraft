<?php
require_once "../includes/auth.php";
requireBackendRole(["admin"]);

$adminId = (int) currentUser()["id"];
$disputeId = (int) ($_POST["dispute_id"] ?? 0);
$status = $_POST["status"] ?? "under_review";
$note = trim($_POST["admin_note"] ?? "");

if (!in_array($status, ["open", "under_review", "resolved_client", "resolved_freelancer", "closed"], true)) {
    jsonResponse("error", "Invalid dispute status.");
}

$res = Database::search("SELECT * FROM disputes WHERE id = $disputeId LIMIT 1");
$disp = $res ? $res->fetch_assoc() : null;
if (!$disp) {
    jsonResponse("error", "Dispute not found.");
}

$cid = (int) $disp["contract_id"];
$escNote = Database::escape($note);
$resolvedAtSql = in_array($status, ["resolved_client", "resolved_freelancer", "closed"], true) ? "NOW()" : "NULL";

Database::beginTransaction();
try {
    Database::iud("UPDATE disputes SET status = '$status', admin_note = '$escNote', resolved_by = $adminId, resolved_at = $resolvedAtSql WHERE id = $disputeId");

    if ($status === "resolved_client") {
        Database::iud("UPDATE payments SET status = 'refunded' WHERE contract_id = $cid AND status = 'escrow'");
        Database::iud("UPDATE contracts SET status = 'cancelled' WHERE id = $cid");
    } elseif ($status === "resolved_freelancer") {
        $pRes = Database::search("SELECT id, freelancer_id, net_amount FROM payments WHERE contract_id = $cid AND status = 'escrow' LIMIT 1");
        if ($pRes && $pRes->num_rows > 0) {
            $pRow = $pRes->fetch_assoc();
            Database::iud("UPDATE payments SET status = 'released', released_at = NOW() WHERE id = " . (int)$pRow["id"]);
            Database::iud("UPDATE freelancer_profiles SET total_earned = total_earned + " . (float)$pRow["net_amount"] . " WHERE user_id = " . (int)$pRow["freelancer_id"]);
        }
        Database::iud("UPDATE contracts SET status = 'completed', completed_at = NOW() WHERE id = $cid");
    }

    Database::commit();
    jsonResponse("success", "Dispute updated successfully.");
} catch (Throwable $e) {
    Database::rollback();
    jsonResponse("error", "Failed to update dispute.");
}
?>
