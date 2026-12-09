<?php
require_once "../includes/auth.php";
requireBackendRole(["freelancer"]);

$fid = (int) currentUser()["id"];
$cid = (int) ($_POST["contract_id"] ?? 0);
$link = trim($_POST["deliverable_link"] ?? "");
$notes = trim($_POST["deliverable_notes"] ?? "");

if ($link === "" && $notes === "") {
    jsonResponse("error", "Please provide a deliverable link or summary notes.");
}

$res = Database::search("SELECT id, status FROM contracts WHERE id = $cid AND freelancer_id = $fid");
$ct = $res ? $res->fetch_assoc() : null;
if (!$ct || !in_array($ct["status"], ["active", "submitted"], true)) {
    jsonResponse("error", "Contract cannot accept deliverables right now.");
}

$escLink = Database::escape($link);
$escNotes = Database::escape($notes);
Database::iud("UPDATE contracts
    SET deliverable_link = '$escLink', deliverable_notes = '$escNotes', status = 'submitted', submitted_at = NOW()
    WHERE id = $cid");

jsonResponse("success", "Deliverable submitted for client approval!");
?>
