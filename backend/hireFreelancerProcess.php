<?php
require_once "../includes/auth.php";
requireBackendRole(["client"]);

$clientId = (int) currentUser()["id"];
$proposalId = (int) ($_POST["proposal_id"] ?? 0);
$method = $_POST["payment_method"] ?? "card";
if (!in_array($method, ["card", "bank_transfer", "paypal", "wallet"], true)) {
    $method = "card";
}

$res = Database::search("SELECT pr.*, p.client_id, p.title, p.status AS project_status
    FROM proposals pr
    JOIN projects p ON pr.project_id = p.id
    WHERE pr.id = $proposalId LIMIT 1");
$prop = $res ? $res->fetch_assoc() : null;

if (!$prop || (int)$prop["client_id"] !== $clientId) {
    jsonResponse("error", "Proposal not found or unauthorized.");
}
if ($prop["project_status"] !== "open" || $prop["status"] !== "pending") {
    jsonResponse("error", "This proposal cannot be accepted.");
}

$projectId = (int) $prop["project_id"];
$freelancerId = (int) $prop["freelancer_id"];
$amount = (float) $prop["bid_amount"];
$fee = round($amount * 0.10, 2);
$net = round($amount - $fee, 2);
$escTitle = Database::escape($prop["title"]);
$txnRef = "TXN-" . date("YmdHis") . "-" . rand(100, 999);

Database::beginTransaction();
try {
    Database::iud("UPDATE proposals SET status = 'accepted' WHERE id = $proposalId");
    Database::iud("UPDATE proposals SET status = 'rejected' WHERE project_id = $projectId AND id != $proposalId AND status = 'pending'");
    Database::iud("UPDATE projects SET status = 'in_progress' WHERE id = $projectId");

    Database::iud("INSERT INTO contracts (project_id, proposal_id, client_id, freelancer_id, title, agreed_amount, status)
        VALUES ($projectId, $proposalId, $clientId, $freelancerId, '$escTitle', $amount, 'active')");
    $contractId = Database::insertId();

    Database::iud("INSERT INTO payments (contract_id, client_id, freelancer_id, amount, platform_fee, net_amount, payment_method, transaction_ref, status)
        VALUES ($contractId, $clientId, $freelancerId, $amount, $fee, $net, '$method', '$txnRef', 'escrow')");

    Database::commit();
    jsonResponse("success", "Freelancer hired and escrow payment funded ($txnRef)!");
} catch (Throwable $e) {
    Database::rollback();
    jsonResponse("error", "Failed to hire freelancer.");
}
?>
