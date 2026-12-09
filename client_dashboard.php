<?php
$pageTitle = "Buyer Dashboard | GigCraft";
require_once "includes/header.php";
requireRole(["client"]);

$clientId = (int) currentUser()["id"];

$categories = Database::search("SELECT * FROM categories WHERE status='active' ORDER BY name ASC");
$myProjects = Database::search("SELECT p.*, c.name AS category_name,
    (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.id) AS proposal_count
    FROM projects p
    JOIN categories c ON p.category_id = c.id
    WHERE p.client_id = $clientId
    ORDER BY p.created_at DESC");

$myContracts = Database::search("SELECT ct.*, u.full_name AS freelancer_name,
    pay.status AS payment_status, pay.amount AS paid_amount, pay.transaction_ref,
    rev.id AS review_id, rev.rating AS review_rating
    FROM contracts ct
    JOIN users u ON ct.freelancer_id = u.id
    LEFT JOIN payments pay ON pay.contract_id = ct.id
    LEFT JOIN reviews rev ON rev.contract_id = ct.id
    WHERE ct.client_id = $clientId
    ORDER BY ct.started_at DESC");

$stats = Database::search("SELECT
    (SELECT COUNT(*) FROM projects WHERE client_id = $clientId) AS total_projects,
    (SELECT COUNT(*) FROM contracts WHERE client_id = $clientId AND status IN ('active','submitted')) AS active_contracts,
    (SELECT COUNT(*) FROM contracts WHERE client_id = $clientId AND status = 'completed') AS completed_contracts,
    (SELECT COALESCE(SUM(amount),0) FROM payments WHERE client_id = $clientId AND status IN ('escrow','released')) AS total_spent")->fetch_assoc();
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Client Dashboard</h3>
            <small class="text-muted">Post projects, review proposals, pay freelancers, and leave reviews.</small>
        </div>
        <a href="services.php" class="btn btn-outline-primary btn-sm">Browse Services</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">My Projects</small>
                <div class="fs-4 fw-bold"><?= (int)$stats['total_projects'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Active Contracts</small>
                <div class="fs-4 fw-bold text-primary"><?= (int)$stats['active_contracts'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Completed</small>
                <div class="fs-4 fw-bold text-success"><?= (int)$stats['completed_contracts'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Total Spent</small>
                <div class="fs-4 fw-bold text-dark">$<?= number_format($stats['total_spent'], 2) ?></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card stat-card p-4">
                <h5 class="fw-bold mb-3">Post a Project</h5>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Project Title</label>
                    <input type="text" id="projTitle" class="form-control" placeholder="e.g. Receipt OCR model">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Category</label>
                    <select id="projCategory" class="form-select">
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Required Skills</label>
                    <input type="text" id="projSkills" class="form-control" placeholder="Python, PyTorch, OpenCV">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Min Budget ($)</label>
                        <input type="number" id="projBudgetMin" class="form-control" value="500">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Max Budget ($)</label>
                        <input type="number" id="projBudgetMax" class="form-control" value="1200">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Deadline</label>
                    <input type="date" id="projDeadline" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea id="projDescription" rows="4" class="form-control" placeholder="Describe what you need built..."></textarea>
                </div>
                <button type="button" onclick="postProject()" class="btn btn-primary w-100 fw-semibold">Post Project</button>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card stat-card p-4 mb-4">
                <h5 class="fw-bold mb-3">My Projects &amp; Proposals</h5>
                <?php if ($myProjects && $myProjects->num_rows > 0): ?>
                    <div class="d-grid gap-3">
                        <?php while ($p = $myProjects->fetch_assoc()):
                            $pid = (int)$p['id'];
                            $props = Database::search("SELECT pr.*, u.full_name AS freelancer_name, fp.rating_avg
                                FROM proposals pr
                                JOIN users u ON pr.freelancer_id = u.id
                                LEFT JOIN freelancer_profiles fp ON fp.user_id = u.id
                                WHERE pr.project_id = $pid ORDER BY pr.created_at DESC");
                        ?>
                            <div class="border rounded-3 p-3">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                    <div>
                                        <a href="project_details.php?id=<?= $pid ?>" class="fw-bold text-decoration-none"><?= e($p['title']) ?></a>
                                        <div class="small text-muted">
                                            <?= e($p['category_name']) ?> &bull; $<?= number_format($p['budget_min'], 0) ?> - $<?= number_format($p['budget_max'], 0) ?>
                                        </div>
                                    </div>
                                    <span class="badge <?= statusBadgeClass($p['status']) ?>"><?= e(strtoupper($p['status'])) ?></span>
                                </div>

                                <?php if ($props && $props->num_rows > 0): ?>
                                    <div class="mt-3 pt-2 border-top d-grid gap-2">
                                        <div class="small fw-semibold text-muted">Proposals (<?= $props->num_rows ?>)</div>
                                        <?php while ($pr = $props->fetch_assoc()): ?>
                                            <div class="bg-light rounded p-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                <div class="small">
                                                    <a href="freelancer_profile.php?id=<?= (int)$pr['freelancer_id'] ?>" class="fw-semibold text-decoration-none">
                                                        <?= e($pr['freelancer_name']) ?>
                                                    </a>
                                                    (<i class="bi bi-star-fill text-warning"></i> <?= number_format((float)$pr['rating_avg'], 1) ?>)
                                                    : <strong>$<?= number_format($pr['bid_amount'], 0) ?></strong> in <?= (int)$pr['delivery_days'] ?>d
                                                    <div class="text-muted"><?= e(mb_strimwidth($pr['cover_letter'], 0, 90, "...")) ?></div>
                                                </div>
                                                <div>
                                                    <?php if ($p['status'] === 'open' && $pr['status'] === 'pending'): ?>
                                                        <button type="button" onclick="hireFreelancer(<?= (int)$pr['id'] ?>)" class="btn btn-success btn-sm">Hire</button>
                                                    <?php else: ?>
                                                        <span class="badge <?= statusBadgeClass($pr['status']) ?>"><?= e(ucfirst($pr['status'])) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="small text-muted mt-2">No proposals yet.</div>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">You have not posted any projects yet.</p>
                <?php endif; ?>
            </div>

            <div class="card stat-card p-4">
                <h5 class="fw-bold mb-3">My Contracts</h5>
                <?php if ($myContracts && $myContracts->num_rows > 0): ?>
                    <div class="d-grid gap-3">
                        <?php while ($ct = $myContracts->fetch_assoc()):
                            $cid = (int)$ct['id'];
                            $msgs = Database::search("SELECT m.*, u.full_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.contract_id = $cid ORDER BY m.created_at ASC");
                        ?>
                            <div class="border rounded-3 p-3">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                    <div>
                                        <h6 class="fw-bold mb-0"><?= e($ct['title']) ?></h6>
                                        <small class="text-muted">Freelancer: <?= e($ct['freelancer_name']) ?> &bull; Amount: <strong>$<?= number_format($ct['agreed_amount'], 2) ?></strong></small>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <span class="badge <?= statusBadgeClass($ct['status']) ?>"><?= e(ucfirst($ct['status'])) ?></span>
                                        <?php if ($ct['payment_status']): ?>
                                            <span class="badge <?= statusBadgeClass($ct['payment_status']) ?>">Payment: <?= e(ucfirst($ct['payment_status'])) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if (!empty($ct['deliverable_link']) || !empty($ct['deliverable_notes'])): ?>
                                    <div class="alert alert-info py-2 px-3 small mb-2">
                                        <strong>Submitted Work:</strong>
                                        <?php if ($ct['deliverable_link']): ?>
                                            <a href="<?= e($ct['deliverable_link']) ?>" target="_blank" class="fw-semibold"><?= e($ct['deliverable_link']) ?></a><br>
                                        <?php endif; ?>
                                        <?= e($ct['deliverable_notes']) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                    <?php if (!$ct['payment_status']): ?>
                                        <select id="payMethod_<?= $cid ?>" class="form-select form-select-sm w-auto">
                                            <option value="card">Card</option>
                                            <option value="paypal">PayPal</option>
                                            <option value="bank_transfer">Bank Transfer</option>
                                        </select>
                                        <button type="button" onclick="payContract(<?= $cid ?>, 'fund')" class="btn btn-primary btn-sm">
                                            Pay Escrow ($<?= number_format($ct['agreed_amount'], 0) ?>)
                                        </button>
                                    <?php elseif ($ct['payment_status'] === 'escrow' && in_array($ct['status'], ['active', 'submitted'], true)): ?>
                                        <button type="button" onclick="payContract(<?= $cid ?>, 'release')" class="btn btn-success btn-sm">
                                            Approve &amp; Release Payment
                                        </button>
                                    <?php endif; ?>

                                    <?php if (in_array($ct['status'], ['active', 'submitted'], true)): ?>
                                        <button class="btn btn-outline-danger btn-sm" data-bs-toggle="collapse" data-bs-target="#disputeBox_<?= $cid ?>">
                                            Report Issue
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <?php if ($ct['status'] === 'completed' && !$ct['review_id']): ?>
                                    <div class="bg-light rounded p-3 mt-2">
                                        <div class="small fw-bold mb-2">Leave a Review</div>
                                        <div class="row g-2">
                                            <div class="col-md-3">
                                                <select id="revRating_<?= $cid ?>" class="form-select form-select-sm">
                                                    <option value="5">5 ★</option>
                                                    <option value="4">4 ★</option>
                                                    <option value="3">3 ★</option>
                                                    <option value="2">2 ★</option>
                                                    <option value="1">1 ★</option>
                                                </select>
                                            </div>
                                            <div class="col-md-7">
                                                <input type="text" id="revComment_<?= $cid ?>" class="form-control form-control-sm" placeholder="Write a short review...">
                                            </div>
                                            <div class="col-md-2">
                                                <button type="button" onclick="leaveReview(<?= $cid ?>)" class="btn btn-dark btn-sm w-100">Post</button>
                                            </div>
                                        </div>
                                    </div>
                                <?php elseif ($ct['review_id']): ?>
                                    <div class="small text-warning fw-semibold mt-1">
                                        Your rating: <?= str_repeat("★", (int)$ct['review_rating']) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="collapse mt-2" id="disputeBox_<?= $cid ?>">
                                    <div class="bg-danger-subtle rounded p-3">
                                        <div class="small fw-bold text-danger mb-2">Open Dispute</div>
                                        <input type="text" id="dispReason_<?= $cid ?>" class="form-control form-control-sm mb-2" placeholder="Reason">
                                        <textarea id="dispDesc_<?= $cid ?>" rows="2" class="form-control form-control-sm mb-2" placeholder="Describe the issue..."></textarea>
                                        <button type="button" onclick="openDispute(<?= $cid ?>)" class="btn btn-danger btn-sm">Submit Dispute</button>
                                    </div>
                                </div>

                                <div class="mt-2 pt-2 border-top">
                                    <div class="small fw-semibold text-muted mb-1">Messages</div>
                                    <?php if ($msgs && $msgs->num_rows > 0): ?>
                                        <div class="small mb-2 d-grid gap-1">
                                            <?php while ($m = $msgs->fetch_assoc()): ?>
                                                <div><strong><?= e($m['full_name']) ?>:</strong> <?= e($m['message']) ?></div>
                                            <?php endwhile; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="input-group input-group-sm">
                                        <input type="text" id="msgInput_<?= $cid ?>" class="form-control" placeholder="Write a message...">
                                        <button type="button" onclick="sendContractMessage(<?= $cid ?>)" class="btn btn-outline-secondary">Send</button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">No active contracts yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
