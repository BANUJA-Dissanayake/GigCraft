<?php
require_once "../includes/auth.php";

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    jsonResponse("error", "Please enter both email and password.");
}

$escEmail = Database::escape($email);
$rs = Database::search("SELECT * FROM users WHERE email = '$escEmail' LIMIT 1");

if ($rs && $rs->num_rows === 1) {
    $user = $rs->fetch_assoc();
    if (password_verify($password, $user["password"])) {
        if ($user["status"] !== "active") {
            jsonResponse("error", "Your account is currently " . $user["status"] . ". Contact Admin.");
        }
        $_SESSION["u"] = $user;
        jsonResponse("success", "Welcome back, " . $user["full_name"] . "!", [
            "redirect" => dashboardUrlForRole($user["role"])
        ]);
    }
}

jsonResponse("error", "Invalid email or password.");
?>
