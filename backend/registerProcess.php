<?php
require_once "../includes/auth.php";

$fullName = trim($_POST["full_name"] ?? "");
$email = trim($_POST["email"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$country = trim($_POST["country"] ?? "Global");
$role = $_POST["role"] ?? "client";
$password = $_POST["password"] ?? "";
$cpassword = $_POST["cpassword"] ?? "";

if ($fullName === "" || $email === "" || $password === "") {
    jsonResponse("error", "Name, email, and password are required.");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse("error", "Please enter a valid email address.");
}
if (strlen($password) < 6) {
    jsonResponse("error", "Password must be at least 6 characters.");
}
if ($password !== $cpassword) {
    jsonResponse("error", "Passwords do not match.");
}
if (!in_array($role, ["client", "freelancer"], true)) {
    $role = "client";
}

$escEmail = Database::escape($email);
$dup = Database::search("SELECT id FROM users WHERE email = '$escEmail'");
if ($dup && $dup->num_rows > 0) {
    jsonResponse("error", "This email is already registered.");
}

$hash = Database::escape(password_hash($password, PASSWORD_DEFAULT));
$escName = Database::escape($fullName);
$escPhone = Database::escape($phone);
$escCountry = Database::escape($country ?: "Global");

Database::beginTransaction();
try {
    Database::iud("INSERT INTO users (full_name, email, password, role, phone, country, status)
        VALUES ('$escName', '$escEmail', '$hash', '$role', '$escPhone', '$escCountry', 'active')");
    $uid = Database::insertId();

    if ($role === "freelancer") {
        Database::iud("INSERT INTO freelancer_profiles (user_id, headline, bio, hourly_rate, experience_years)
            VALUES ($uid, 'AI Engineer & Developer', 'Ready to deliver machine learning and AI projects.', 35.00, 1)");
    }

    Database::commit();

    $uRes = Database::search("SELECT * FROM users WHERE id = $uid");
    $_SESSION["u"] = $uRes->fetch_assoc();

    jsonResponse("success", "Account created successfully!", [
        "redirect" => dashboardUrlForRole($role)
    ]);
} catch (Throwable $e) {
    Database::rollback();
    jsonResponse("error", "Registration failed. Please try again.");
}
?>
