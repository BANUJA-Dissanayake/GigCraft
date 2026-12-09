<?php
require_once "../includes/auth.php";
requireBackendRole(["freelancer"]);

$fid = (int) currentUser()["id"];
$sid = (int) ($_POST["service_id"] ?? 0);

$res = Database::search("SELECT status FROM services WHERE id = $sid AND freelancer_id = $fid");
$row = $res ? $res->fetch_assoc() : null;
if (!$row) {
    jsonResponse("error", "Service not found.");
}

$newStatus = $row["status"] === "active" ? "paused" : "active";
Database::iud("UPDATE services SET status = '$newStatus' WHERE id = $sid");
jsonResponse("success", "Service is now " . $newStatus . ".");
?>
