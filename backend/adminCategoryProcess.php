<?php
require_once "../includes/auth.php";
requireBackendRole(["admin"]);

$action = $_POST["action"] ?? "create";

if ($action === "toggle") {
    $catId = (int) ($_POST["category_id"] ?? 0);
    $res = Database::search("SELECT status FROM categories WHERE id = $catId");
    $cat = $res ? $res->fetch_assoc() : null;
    if (!$cat) {
        jsonResponse("error", "Category not found.");
    }
    $newStatus = $cat["status"] === "active" ? "inactive" : "active";
    Database::iud("UPDATE categories SET status = '$newStatus' WHERE id = $catId");
    jsonResponse("success", "Category status updated to " . $newStatus . ".");
}

$name = trim($_POST["name"] ?? "");
$desc = trim($_POST["description"] ?? "");
$icon = trim($_POST["icon"] ?? "bi-cpu");
if ($name === "") {
    jsonResponse("error", "Category name is required.");
}

$slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
$escName = Database::escape($name);
$escSlug = Database::escape($slug);
$escDesc = Database::escape($desc);
$escIcon = Database::escape($icon ?: "bi-cpu");

$ok = Database::iud("INSERT INTO categories (name, slug, description, icon, status)
    VALUES ('$escName', '$escSlug', '$escDesc', '$escIcon', 'active')");

if ($ok) {
    jsonResponse("success", "AI category added!");
}
jsonResponse("error", "Category already exists or could not be added.");
?>
