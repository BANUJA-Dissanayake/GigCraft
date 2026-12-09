<?php
require_once "../includes/auth.php";
requireBackendRole(["freelancer"]);

$fid = (int) currentUser()["id"];
$title = trim($_POST["title"] ?? "");
$catId = (int) ($_POST["category_id"] ?? 0);
$price = (float) ($_POST["price"] ?? 0);
$days = (int) ($_POST["delivery_days"] ?? 0);
$tech = trim($_POST["tech_stack"] ?? "");
$desc = trim($_POST["description"] ?? "");

if ($title === "" || $catId <= 0 || $price <= 0 || $days <= 0 || $desc === "") {
    jsonResponse("error", "Please fill in all gig details.");
}

$imageUrl = "uploads/gigs/gig_rag_chatbot.png";

if (isset($_FILES["image"]) && $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
        jsonResponse("error", "Image upload failed.");
    }
    if ($_FILES["image"]["size"] > 5 * 1024 * 1024) {
        jsonResponse("error", "Image must be smaller than 5MB.");
    }

    $ext = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
    $allowed = ["jpg", "jpeg", "png", "webp", "gif"];
    if (!in_array($ext, $allowed, true)) {
        jsonResponse("error", "Only JPG, PNG, WEBP, or GIF images are allowed.");
    }

    $uploadDir = dirname(__DIR__) . "/uploads/gigs";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $fileName = "gig_" . $fid . "_" . time() . "_" . rand(100, 999) . "." . $ext;
    $targetPath = $uploadDir . "/" . $fileName;
    if (!move_uploaded_file($_FILES["image"]["tmp_name"], $targetPath)) {
        jsonResponse("error", "Could not save uploaded image.");
    }
    $imageUrl = "uploads/gigs/" . $fileName;
}

$escTitle = Database::escape($title);
$escTech = Database::escape($tech);
$escDesc = Database::escape($desc);
$escImg = Database::escape($imageUrl);

$ok = Database::iud("INSERT INTO services (freelancer_id, category_id, title, description, price, delivery_days, tech_stack, image_url, status)
    VALUES ($fid, $catId, '$escTitle', '$escDesc', $price, $days, '$escTech', '$escImg', 'active')");

if ($ok) {
    jsonResponse("success", "Gig published!");
}
jsonResponse("error", "Failed to publish gig.");
?>
