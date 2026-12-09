<?php
require_once "../includes/auth.php";
requireBackendRole(["client"]);

$clientId = (int) currentUser()["id"];
$title = trim($_POST["title"] ?? "");
$catId = (int) ($_POST["category_id"] ?? 0);
$skills = trim($_POST["required_skills"] ?? "");
$budgetMin = (float) ($_POST["budget_min"] ?? 0);
$budgetMax = (float) ($_POST["budget_max"] ?? 0);
$deadline = trim($_POST["deadline"] ?? "");
$desc = trim($_POST["description"] ?? "");

if ($title === "" || $catId <= 0 || $desc === "" || $budgetMin <= 0 || $budgetMax < $budgetMin) {
    jsonResponse("error", "Please complete all fields with valid budget values.");
}

$escTitle = Database::escape($title);
$escSkills = Database::escape($skills);
$escDesc = Database::escape($desc);
$deadlineVal = $deadline !== "" ? "'" . Database::escape($deadline) . "'" : "NULL";

$ok = Database::iud("INSERT INTO projects (client_id, category_id, title, description, required_skills, budget_min, budget_max, deadline, status)
    VALUES ($clientId, $catId, '$escTitle', '$escDesc', '$escSkills', $budgetMin, $budgetMax, $deadlineVal, 'open')");

if ($ok) {
    jsonResponse("success", "AI project published successfully!");
}
jsonResponse("error", "Failed to publish project.");
?>
