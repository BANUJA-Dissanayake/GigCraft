<?php
require_once "../includes/auth.php";
requireBackendRole(["freelancer"]);

$freelancerId = (int) currentUser()["id"];
$projectId = (int) ($_POST["project_id"] ?? 0);
$bidAmount = (float) ($_POST["bid_amount"] ?? 0);
$deliveryDays = (int) ($_POST["delivery_days"] ?? 0);
$coverLetter = trim($_POST["cover_letter"] ?? "");

if ($projectId <= 0 || $bidAmount <= 0 || $deliveryDays <= 0 || $coverLetter === "") {
    jsonResponse("error", "Please enter bid amount, delivery days, and cover letter.");
}

$pRes = Database::search("SELECT status FROM projects WHERE id = $projectId");
$proj = $pRes ? $pRes->fetch_assoc() : null;
if (!$proj || $proj["status"] !== "open") {
    jsonResponse("error", "This project is no longer open for proposals.");
}

$dup = Database::search("SELECT id FROM proposals WHERE project_id = $projectId AND freelancer_id = $freelancerId");
if ($dup && $dup->num_rows > 0) {
    jsonResponse("error", "You already submitted a proposal for this project.");
}

$escCover = Database::escape($coverLetter);
$ok = Database::iud("INSERT INTO proposals (project_id, freelancer_id, cover_letter, bid_amount, delivery_days, status)
    VALUES ($projectId, $freelancerId, '$escCover', $bidAmount, $deliveryDays, 'pending')");

if ($ok) {
    jsonResponse("success", "Proposal submitted to client!");
}
jsonResponse("error", "Could not submit proposal.");
?>
