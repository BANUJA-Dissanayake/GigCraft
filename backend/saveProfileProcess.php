<?php
require_once "../includes/auth.php";
requireBackendRole(["freelancer"]);

$fid = (int) currentUser()["id"];
$headline = trim($_POST["headline"] ?? "");
$rate = (float) ($_POST["hourly_rate"] ?? 35);
$exp = (int) ($_POST["experience_years"] ?? 1);
$availability = ($_POST["availability"] ?? "available") === "busy" ? "busy" : "available";
$portfolio = trim($_POST["portfolio_url"] ?? "");
$github = trim($_POST["github_url"] ?? "");
$bio = trim($_POST["bio"] ?? "");
$skills = $_POST["skills"] ?? [];

if ($headline === "") {
    jsonResponse("error", "Headline is required.");
}

$escHead = Database::escape($headline);
$escPort = Database::escape($portfolio);
$escGit = Database::escape($github);
$escBio = Database::escape($bio);

Database::beginTransaction();
try {
    $chk = Database::search("SELECT id FROM freelancer_profiles WHERE user_id = $fid");
    if ($chk && $chk->num_rows > 0) {
        Database::iud("UPDATE freelancer_profiles
            SET headline='$escHead', bio='$escBio', hourly_rate=$rate, experience_years=$exp,
                portfolio_url='$escPort', github_url='$escGit', availability='$availability'
            WHERE user_id = $fid");
    } else {
        Database::iud("INSERT INTO freelancer_profiles (user_id, headline, bio, hourly_rate, experience_years, portfolio_url, github_url, availability)
            VALUES ($fid, '$escHead', '$escBio', $rate, $exp, '$escPort', '$escGit', '$availability')");
    }

    Database::iud("DELETE FROM freelancer_skills WHERE freelancer_id = $fid");
    if (is_array($skills)) {
        foreach ($skills as $sid) {
            $skillId = (int) $sid;
            if ($skillId > 0) {
                Database::iud("INSERT IGNORE INTO freelancer_skills (freelancer_id, skill_id, proficiency) VALUES ($fid, $skillId, 'Expert')");
            }
        }
    }

    Database::commit();
    jsonResponse("success", "Profile & skills updated!");
} catch (Throwable $e) {
    Database::rollback();
    jsonResponse("error", "Failed to save profile.");
}
?>
