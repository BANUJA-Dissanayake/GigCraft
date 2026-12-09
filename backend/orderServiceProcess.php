<?php
require_once "../includes/auth.php";
requireBackendRole(["client"]);

$clientId = (int) currentUser()["id"];
$serviceId = (int) ($_POST["service_id"] ?? 0);
$method = $_POST["payment_method"] ?? "card";
if (!in_array($method, ["card", "bank_transfer", "paypal", "wallet"], true)) {
    $method = "card";
}

$res = Database::search("SELECT * FROM services WHERE id = $serviceId AND status = 'active' LIMIT 1");
$srv = $res ? $res->fetch_assoc() : null;

if (!$srv) {
    jsonResponse("error", "Service not found or inactive.");
}

$freelancerId = (int) $srv["freelancer_id"];
$amount = (float) $srv["price"];
$fee = round($amount * 0.10, 2);
$net = round($amount - $fee, 2);
$escTitle = Database::escape($srv["title"]);
$txnRef = "TXN-" . date("YmdHis") . "-" . rand(100, 999);

Database::beginTransaction();
try {
    Database::iud("INSERT INTO contracts (service_id, client_id, freelancer_id, title, agreed_amount, status)
        VALUES ($serviceId, $clientId, $freelancerId, '$escTitle', $amount, 'active')");
    $contractId = Database::insertId();

    Database::iud("INSERT INTO payments (contract_id, client_id, freelancer_id, amount, platform_fee, net_amount, payment_method, transaction_ref, status)
        VALUES ($contractId, $clientId, $freelancerId, $amount, $fee, $net, '$method', '$txnRef', 'escrow')");

    Database::commit();
    jsonResponse("success", "Service ordered and escrow funded ($txnRef)!");
} catch (Throwable $e) {
    Database::rollback();
    jsonResponse("error", "Failed to order service.");
}
?>
