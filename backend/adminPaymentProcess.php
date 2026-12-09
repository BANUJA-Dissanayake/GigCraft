<?php
require_once "../includes/auth.php";
requireBackendRole(["admin"]);

$paymentId = (int) ($_POST["payment_id"] ?? 0);
$action = $_POST["action"] ?? "";

if (!in_array($action, ["released", "refunded"], true)) {
    jsonResponse("error", "Invalid payment action.");
}

$res = Database::search("SELECT * FROM payments WHERE id = $paymentId AND status = 'escrow' LIMIT 1");
$pay = $res ? $res->fetch_assoc() : null;
if (!$pay) {
    jsonResponse("error", "Escrow payment not found.");
}

$cid = (int) $pay["contract_id"];
$fid = (int) $pay["freelancer_id"];

Database::beginTransaction();
try {
    if ($action === "released") {
        Database::iud("UPDATE payments SET status = 'released', released_at = NOW() WHERE id = $paymentId");
        Database::iud("UPDATE contracts SET status = 'completed', completed_at = NOW() WHERE id = $cid");
        Database::iud("UPDATE freelancer_profiles SET total_earned = total_earned + " . (float)$pay["net_amount"] . " WHERE user_id = $fid");
    } else {
        Database::iud("UPDATE payments SET status = 'refunded' WHERE id = $paymentId");
        Database::iud("UPDATE contracts SET status = 'cancelled' WHERE id = $cid");
    }
    Database::commit();
    jsonResponse("success", "Payment marked as " . $action . ".");
} catch (Throwable $e) {
    Database::rollback();
    jsonResponse("error", "Failed to update payment.");
}
?>
