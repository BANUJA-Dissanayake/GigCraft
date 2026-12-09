<?php
$pageTitle = "Buyer Request | GigCraft";
require_once "includes/header.php";

$projectId = (int) ($_GET["id"] ?? 0);
$res = Database::search("SELECT p.*, c.name AS category_name, u.full_name AS client_name, u.country AS client_country
    FROM projects p
    JOIN categories c ON p.category_id = c.id
    JOIN users u ON p.client_id = u.id
    WHERE p.id = " . $projectId);

$project = $res ? $res->fetch_assoc() : null;
if (!$project) {
    echo '<div class="container py-5"><div class="alert alert-danger">Project not found.</div></div>';
    require_once "includes/footer.php";
    exit;
}

$proposals = Database::search("SELECT pr.*, u.full_name AS freelancer_name, fp.headline, fp.rating_avg
    FROM proposals pr
    JOIN users u ON pr.freelancer_id = u.id
    LEFT JOIN freelancer_profiles fp ON fp.user_id = u.id
    WHERE pr.project_id = $projectId
    ORDER BY pr.created_at DESC");

$user = currentUser();
$isOwner = $user && (int)$user["id"] === (int)$project["client_id"];
$alreadyBid = false;
if ($user && $user["role"] === "freelancer") {
    $chk = Database::search("SELECT id FROM proposals WHERE project_id = $projectId AND freelancer_id = " . (int)$user["id"]);
    $alreadyBid = $chk && $chk->num_rows > 0;
}
?>

<div class="container py-4">
    <a href="projects.php" class="text-decoration-none small fw-semibold">&larr; Back to Buyer Requests</a>

    <div class="row g-4 mt-1">
        <div class="col-lg-8">
            <div class="card stat-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="cat-pill"><?= e($project['category_name']) ?></span>
                    <span class="badge <?= statusBadgeClass($project['status']) ?>"><?= e(strtoupper($project['status'])) ?></span>
                </div>
                <h3 class="fw-bold mb-3"><?= e($project['title']) ?></h3>
                <p class="text-secondary" style="white-space: pre-line;"><?= e($project['description']) ?></p>

                <?php if (!empty($project['required_skills'])): ?>
                    <div class="mt-3">
                        <div class="small fw-semibold text-muted mb-1">Required Skills</div>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach (explode(",", $project['required_skills']) as $sk): ?>
                                <span class="badge skill-badge"><?= e(trim($sk)) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card stat-card p-4">
                <h5 class="fw-bold mb-3">Proposals (<?= $proposals ? $proposals->num_rows : 0 ?>)</h5>
                <?php if ($proposals && $proposals->num_rows > 0): ?>
                    <div class="d-grid gap-3">
                        <?php while ($prop = $proposals->fetch_assoc()): ?>
                            <div class="border rounded-3 p-3 bg-light">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                    <div>
                                        <a href="freelancer_profile.php?id=<?= (int)$prop['freelancer_id'] ?>" class="fw-bold text-decoration-none">
                                            <?= e($prop['freelancer_name']) ?>
                                        </a>
                                        <div class="small text-muted">
                                            <?= e($prop['headline'] ?? 'Developer') ?>
                                            &bull; <i class="bi bi-star-fill text-warning"></i> <?= number_format((float)($prop['rating_avg'] ?? 0), 1) ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold text-success">$<?= number_format($prop['bid_amount'], 2) ?></div>
                                        <small class="text-muted"><?= (int)$prop['delivery_days'] ?> days</small>
                                    </div>
                                </div>

                                <?php if ($isOwner || ($user && (int)$user['id'] === (int)$prop['freelancer_id']) || currentRole() === 'admin'): ?>
                                    <p class="small mt-2 mb-2"><?= e($prop['cover_letter']) ?></p>
                                <?php else: ?>
                                    <p class="small text-muted fst-italic mt-2 mb-2">Proposal details are only visible to the client.</p>
                                <?php endif; ?>

                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge <?= statusBadgeClass($prop['status']) ?>"><?= e(ucfirst($prop['status'])) ?></span>
                                    <?php if ($isOwner && $project['status'] === 'open' && $prop['status'] === 'pending'): ?>
                                        <button type="button" onclick="hireFreelancer(<?= (int)$prop['id'] ?>)" class="btn btn-success btn-sm">
                                            Hire Freelancer
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">No proposals yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card stat-card p-4 mb-4">
                <h6 class="fw-bold text-muted text-uppercase small mb-3">Project Info</h6>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Budget</span>
                    <span class="fw-bold text-success">$<?= number_format($project['budget_min'], 0) ?> - $<?= number_format($project['budget_max'], 0) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Deadline</span>
                    <span class="fw-semibold"><?= e($project['deadline'] ?: 'Flexible') ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Client</span>
                    <span class="fw-semibold"><?= e($project['client_name']) ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Country</span>
                    <span><?= e($project['client_country']) ?></span>
                </div>
            </div>

            <?php if ($project['status'] === 'open' && $user && $user['role'] === 'freelancer'): ?>
                <div class="card stat-card p-4">
                    <h5 class="fw-bold mb-3">Send Proposal</h5>
                    <?php if ($alreadyBid): ?>
                        <div class="alert alert-info small mb-0">You already sent a proposal for this project.</div>
                    <?php else: ?>
                        <input type="hidden" id="propProjectId" value="<?= (int)$project['id'] ?>">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Bid Amount ($)</label>
                            <input type="number" id="propBidAmount" class="form-control" value="<?= (int)$project['budget_min'] ?>">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Delivery Days</label>
                            <input type="number" id="propDeliveryDays" class="form-control" value="7">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Cover Letter</label>
                            <textarea id="propCoverLetter" rows="4" class="form-control" placeholder="Explain how you will complete this project..."></textarea>
                        </div>
                        <button type="button" onclick="sendProposal()" class="btn btn-primary w-100 fw-semibold">
                            Submit Proposal
                        </button>
                    <?php endif; ?>
                </div>
            <?php elseif (!$user): ?>
                <div class="card stat-card p-4 text-center">
                    <p class="small text-muted mb-2">Want to apply for this project?</p>
                    <a href="login.php" class="btn btn-primary btn-sm">Login as Freelancer</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
