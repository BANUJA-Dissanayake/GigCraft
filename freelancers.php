<?php
$pageTitle = "Sellers | GigCraft";
require_once "includes/header.php";

$q = trim($_GET["q"] ?? "");
$skillFilter = (int) ($_GET["skill"] ?? 0);

$sql = "SELECT DISTINCT u.id, u.full_name, u.country, fp.*
        FROM users u
        JOIN freelancer_profiles fp ON fp.user_id = u.id
        LEFT JOIN freelancer_skills fs ON fs.freelancer_id = u.id
        WHERE u.role = 'freelancer' AND u.status = 'active'";

if ($skillFilter > 0) {
    $sql .= " AND fs.skill_id = " . $skillFilter;
}
if ($q !== "") {
    $escQ = Database::escape($q);
    $sql .= " AND (u.full_name LIKE '%$escQ%' OR fp.headline LIKE '%$escQ%' OR fp.bio LIKE '%$escQ%')";
}
$sql .= " ORDER BY fp.rating_avg DESC, fp.total_earned DESC";

$freelancers = Database::search($sql);
$skills = Database::search("SELECT * FROM skills ORDER BY name ASC");
?>

<div class="container py-4">
    <h3 class="fw-bold mb-1">AI Sellers</h3>
    <p class="text-muted small mb-4">Find top sellers by skill or specialty.</p>

    <form method="GET" class="card stat-card p-3 mb-4">
        <div class="row g-2">
            <div class="col-md-5">
                <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Search by name or bio...">
            </div>
            <div class="col-md-4">
                <select name="skill" class="form-select">
                    <option value="0">All Skills</option>
                    <?php while ($sk = $skills->fetch_assoc()): ?>
                        <option value="<?= (int)$sk['id'] ?>" <?= $skillFilter === (int)$sk['id'] ? 'selected' : '' ?>>
                            <?= e($sk['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1">Search</button>
                <a href="freelancers.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="row g-3">
        <?php if ($freelancers && $freelancers->num_rows > 0): ?>
            <?php while ($fl = $freelancers->fetch_assoc()):
                $fid = (int)$fl['user_id'];
                $flSkills = Database::search("SELECT s.name FROM freelancer_skills fs JOIN skills s ON fs.skill_id = s.id WHERE fs.freelancer_id = $fid");
            ?>
                <div class="col-md-4">
                    <div class="card stat-card card-hover h-100 p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="avatar-circle"><?= e(strtoupper(substr($fl['full_name'], 0, 1))) ?></div>
                            <div>
                                <h5 class="fw-bold mb-0"><?= e($fl['full_name']) ?></h5>
                                <small class="text-muted"><?= e($fl['country']) ?> &bull; $<?= number_format($fl['hourly_rate'], 0) ?>/hr</small>
                            </div>
                        </div>
                        <div class="fw-semibold text-primary small mb-2"><?= e($fl['headline']) ?></div>
                        <p class="text-muted small mb-3"><?= e(mb_strimwidth($fl['bio'], 0, 110, "...")) ?></p>
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <?php while ($fsk = $flSkills->fetch_assoc()): ?>
                                <span class="badge skill-badge"><?= e($fsk['name']) ?></span>
                            <?php endwhile; ?>
                        </div>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                            <span class="small text-warning fw-semibold">
                                <i class="bi bi-star-fill"></i> <?= number_format($fl['rating_avg'], 1) ?> (<?= (int)$fl['total_reviews'] ?>)
                            </span>
                            <a href="freelancer_profile.php?id=<?= $fid ?>" class="btn btn-outline-primary btn-sm">View Profile</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="card stat-card p-5 text-center text-muted">No freelancers found.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
