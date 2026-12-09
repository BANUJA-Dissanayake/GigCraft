<?php
require_once "../includes/auth.php";
requireBackendRole(["client"]);

$clientId = (int) currentUser()["id"];
$cid = (int) ($_POST["contract_id"] ?? 0);
$action = $_POST["action"] ?? "release";
$method = $_POST["payment_method"] ?? "card";
if (!in_array($method, ["card", "bank_transfer", "paypal", "wallet"], true)) {
    $method = "card";
}

$res = Database::search("SELECT * FROM contracts WHERE id = $cid AND client_id = $clientId LIMIT 1");
$ct = $res ? $res->fetch_assoc() : null;
if (!$ct) {
    jsonResponse("error", "Contract not found.");
}

$freelancerId = (int) $ct["freelancer_id"];
$amount = (float) $ct["agreed_amount"];
$fee = round($amount * 0.10, 2);
$net = round($amount - $fee, 2);

if ($action === "fund") {
    $chk = Database::search("SELECT id FROM payments WHERE contract_id = $cid");
    if ($chk && $chk->num_rows > 0) {
        jsonResponse("error", "Payment already exists for this contract.");
    }
    $txnRef = "TXN-" . date("YmdHis") . "-" . rand(100, 999);
    Database::iud("INSERT INTO payments (contract_id, client_id, freelancer_id, amount, platform_fee, net_amount, payment_method, transaction_ref, status)
        VALUES ($cid, $clientId, $freelancerId, $amount, $fee, $net, '$method', '$txnRef', 'escrow')");
    jsonResponse("success", "Escrow funded ($txnRef).");
}

// Release payment and mark contract completed
$payRes = Database::search("SELECT * FROM payments WHERE contract_id = $cid AND status = 'escrow' LIMIT 1");
$pay = $payRes ? $payRes->fetch_assoc() : null;
if (!$pay) {
    jsonResponse("error", "No escrow payment found to release.");
}

Database::beginTransaction();
try {
    Database::iud("UPDATE payments SET status = 'released', released_at = NOW() WHERE id = " . (int)$pay["id"]);
    Database::iud("UPDATE contracts SET status = 'completed', completed_at = NOW() WHERE id = $cid");
    if (!empty($ct["project_id"])) {
        Database::iud("UPDATE projects SET status = 'completed' WHERE id = " . (int)$ct["project_id"]);
    }
    Database::iud("UPDATE freelancer_profiles SET total_earned = total_earned + " . (float)$pay["net_amount"] . " WHERE user_id = $freelancerId");

    Database::commit();
    jsonResponse("success", "Payment released to freelancer and contract completed!");
} catch (Throwable $e) {
    Database::rollback();
    jsonResponse("error", "Failed to release payment.");
}
?>
