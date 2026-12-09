<?php
require_once "../includes/auth.php";
requireBackendRole(["client"]);

$clientId = (int) currentUser()["id"];
$cid = (int) ($_POST["contract_id"] ?? 0);
$rating = (int) ($_POST["rating"] ?? 5);
$comment = trim($_POST["comment"] ?? "");

if ($rating < 1 || $rating > 5) {
    jsonResponse("error", "Rating must be between 1 and 5.");
}

$res = Database::search("SELECT * FROM contracts WHERE id = $cid AND client_id = $clientId AND status = 'completed'");
$ct = $res ? $res->fetch_assoc() : null;
if (!$ct) {
    jsonResponse("error", "You can only review completed contracts.");
}

$dup = Database::search("SELECT id FROM reviews WHERE contract_id = $cid");
if ($dup && $dup->num_rows > 0) {
    jsonResponse("error", "You have already reviewed this contract.");
}

$freelancerId = (int) $ct["freelancer_id"];
$escComment = Database::escape($comment);

Database::beginTransaction();
try {
    Database::iud("INSERT INTO reviews (contract_id, client_id, freelancer_id, rating, comment)
        VALUES ($cid, $clientId, $freelancerId, $rating, '$escComment')");

    $agg = Database::search("SELECT AVG(rating) AS avg_r, COUNT(*) AS cnt_r FROM reviews WHERE freelancer_id = $freelancerId")->fetch_assoc();
    $avg = round((float)$agg["avg_r"], 2);
    $cnt = (int) $agg["cnt_r"];

    Database::iud("UPDATE freelancer_profiles SET rating_avg = $avg, total_reviews = $cnt WHERE user_id = $freelancerId");
    Database::commit();
    jsonResponse("success", "Thank you! Review published.");
} catch (Throwable $e) {
    Database::rollback();
    jsonResponse("error", "Failed to save review.");
}
?>
