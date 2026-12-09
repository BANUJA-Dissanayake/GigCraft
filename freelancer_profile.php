<?php
$pageTitle = "Seller Profile | GigCraft";
require_once "includes/header.php";

$fid = (int) ($_GET["id"] ?? 0);
$res = Database::search("SELECT u.*, fp.* FROM users u
    JOIN freelancer_profiles fp ON fp.user_id = u.id
    WHERE u.id = $fid AND u.role = 'freelancer'");
$fl = $res ? $res->fetch_assoc() : null;

if (!$fl) {
    echo '<div class="container py-5"><div class="alert alert-danger">Freelancer profile not found.</div></div>';
    require_once "includes/footer.php";
    exit;
}

$skills = Database::search("SELECT s.name, fs.proficiency FROM freelancer_skills fs JOIN skills s ON fs.skill_id = s.id WHERE fs.freelancer_id = $fid");
$services = Database::search("SELECT s.*, c.name AS category_name, u.full_name AS freelancer_name, fp.rating_avg, fp.total_reviews
    FROM services s
    JOIN categories c ON s.category_id = c.id
    JOIN users u ON s.freelancer_id = u.id
    LEFT JOIN freelancer_profiles fp ON fp.user_id = u.id
    WHERE s.freelancer_id = $fid AND s.status='active' ORDER BY s.created_at DESC");
$reviews = Database::search("SELECT r.*, u.full_name AS client_name, ct.title AS contract_title
    FROM reviews r
    JOIN users u ON r.client_id = u.id
    JOIN contracts ct ON r.contract_id = ct.id
    WHERE r.freelancer_id = $fid
    ORDER BY r.created_at DESC");
?>

<div class="container py-4">
    <a href="freelancers.php" class="text-decoration-none small fw-semibold">&larr; Back to Sellers</a>

    <div class="row g-4 mt-1">
        <div class="col-lg-4">
            <div class="card stat-card p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="avatar-circle" style="width:56px;height:56px;font-size:1.3rem;">
                        <?= e(strtoupper(substr($fl['full_name'], 0, 1))) ?>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0"><?= e($fl['full_name']) ?></h4>
                        <small class="text-muted"><?= e($fl['country']) ?></small>
                    </div>
                </div>
                <p class="fw-semibold text-primary mb-2"><?= e($fl['headline']) ?></p>
                <p class="small text-muted mb-3"><?= e($fl['bio']) ?></p>

                <div class="border-top pt-3 small d-grid gap-2">
                    <div class="d-flex justify-content-between"><span>Hourly Rate</span><strong>$<?= number_format($fl['hourly_rate'], 2) ?>/hr</strong></div>
                    <div class="d-flex justify-content-between"><span>Experience</span><strong><?= (int)$fl['experience_years'] ?> years</strong></div>
                    <div class="d-flex justify-content-between"><span>Rating</span><strong class="text-warning"><i class="bi bi-star-fill"></i> <?= number_format($fl['rating_avg'], 1) ?> (<?= (int)$fl['total_reviews'] ?>)</strong></div>
                    <div class="d-flex justify-content-between"><span>Total Earned</span><strong class="text-success">$<?= number_format($fl['total_earned'], 2) ?></strong></div>
                    <div class="d-flex justify-content-between"><span>Status</span><span class="badge <?= statusBadgeClass($fl['availability'] === 'available' ? 'active' : 'paused') ?>"><?= e(ucfirst($fl['availability'])) ?></span></div>
                </div>

                <?php if ($fl['portfolio_url'] || $fl['github_url']): ?>
                    <div class="mt-3 d-flex gap-2">
                        <?php if ($fl['portfolio_url']): ?>
                            <a href="<?= e($fl['portfolio_url']) ?>" target="_blank" class="btn btn-outline-dark btn-sm flex-grow-1">Portfolio</a>
                        <?php endif; ?>
                        <?php if ($fl['github_url']): ?>
                            <a href="<?= e($fl['github_url']) ?>" target="_blank" class="btn btn-outline-dark btn-sm flex-grow-1"><i class="bi bi-github"></i> GitHub</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <hr>
                <h6 class="fw-bold small text-uppercase text-muted">Skills</h6>
                <div class="d-flex flex-wrap gap-1">
                    <?php while ($sk = $skills->fetch_assoc()): ?>
                        <span class="badge skill-badge"><?= e($sk['name']) ?></span>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card stat-card p-4 mb-4">
                <h5 class="fw-bold mb-3">Seller's Gigs</h5>
                <?php if ($services && $services->num_rows > 0): ?>
                    <div class="row g-3">
                        <?php while ($srv = $services->fetch_assoc()): ?>
                            <div class="col-md-6">
                                <?php renderGigCard($srv); ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">No active gigs listed.</p>
                <?php endif; ?>
            </div>

            <div class="card stat-card p-4">
                <h5 class="fw-bold mb-3">Reviews</h5>
                <?php if ($reviews && $reviews->num_rows > 0): ?>
                    <div class="d-grid gap-3">
                        <?php while ($rev = $reviews->fetch_assoc()): ?>
                            <div class="border rounded-3 p-3 bg-light">
                                <div class="d-flex justify-content-between">
                                    <strong><?= e($rev['client_name']) ?></strong>
                                    <span class="text-warning fw-semibold">
                                        <?= str_repeat("★", (int)$rev['rating']) ?><?= str_repeat("☆", 5 - (int)$rev['rating']) ?>
                                    </span>
                                </div>
                                <div class="small text-muted mb-1"><?= e($rev['contract_title']) ?></div>
                                <p class="small mb-0"><?= e($rev['comment']) ?></p>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">No reviews yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
