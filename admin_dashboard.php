<?php
$pageTitle = "Admin Panel | GigCraft";
require_once "includes/header.php";
requireRole(["admin"]);

$stats = Database::search("SELECT
    (SELECT COUNT(*) FROM users) AS total_users,
    (SELECT COUNT(*) FROM categories WHERE status='active') AS active_categories,
    (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='escrow') AS escrow_volume,
    (SELECT COUNT(*) FROM disputes WHERE status IN ('open','under_review')) AS open_disputes")->fetch_assoc();

$users = Database::search("SELECT * FROM users ORDER BY created_at DESC");
$categories = Database::search("SELECT c.*, (SELECT COUNT(*) FROM projects p WHERE p.category_id = c.id) AS project_count FROM categories c ORDER BY c.id ASC");
$payments = Database::search("SELECT pay.*, ct.title AS contract_title, uc.full_name AS client_name, uf.full_name AS freelancer_name
    FROM payments pay
    JOIN contracts ct ON pay.contract_id = ct.id
    JOIN users uc ON pay.client_id = uc.id
    JOIN users uf ON pay.freelancer_id = uf.id
    ORDER BY pay.paid_at DESC");
$disputes = Database::search("SELECT d.*, ct.title AS contract_title, ct.agreed_amount, ur.full_name AS raised_by_name
    FROM disputes d
    JOIN contracts ct ON d.contract_id = ct.id
    JOIN users ur ON d.raised_by = ur.id
    ORDER BY FIELD(d.status,'open','under_review','resolved_client','resolved_freelancer','closed'), d.created_at DESC");
?>

<div class="container py-4">
    <div class="mb-4">
        <h3 class="fw-bold mb-0">Admin Panel</h3>
        <small class="text-muted">Manage user accounts, categories, payments, and disputes.</small>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Total Users</small>
                <div class="fs-4 fw-bold"><?= (int)$stats['total_users'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Active Categories</small>
                <div class="fs-4 fw-bold text-primary"><?= (int)$stats['active_categories'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Escrow Balance</small>
                <div class="fs-4 fw-bold text-success">$<?= number_format($stats['escrow_volume'], 2) ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Open Disputes</small>
                <div class="fs-4 fw-bold text-danger"><?= (int)$stats['open_disputes'] ?></div>
            </div>
        </div>
    </div>

    <ul class="nav nav-pills mb-3 gap-2" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tabUsers">Accounts</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabCategories">Categories</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabPayments">Payments</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabDisputes">Disputes (<?= (int)$stats['open_disputes'] ?>)</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tabUsers">
            <div class="card stat-card p-4">
                <h5 class="fw-bold mb-3">Accounts</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr class="small text-muted">
                                <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Country</th><th>Status</th><th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($u = $users->fetch_assoc()): ?>
                                <tr>
                                    <td class="small">#<?= (int)$u['id'] ?></td>
                                    <td class="fw-semibold small"><?= e($u['full_name']) ?></td>
                                    <td class="small"><?= e($u['email']) ?></td>
                                    <td><span class="badge bg-secondary-subtle text-dark"><?= e(ucfirst($u['role'])) ?></span></td>
                                    <td class="small"><?= e($u['country']) ?></td>
                                    <td><span class="badge <?= statusBadgeClass($u['status']) ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                                    <td>
                                        <?php if ((int)$u['id'] !== (int)currentUser()['id']): ?>
                                            <?php if ($u['status'] === 'active'): ?>
                                                <button onclick="adminUpdateUser(<?= (int)$u['id'] ?>, 'suspended')" class="btn btn-outline-danger btn-sm">Suspend</button>
                                            <?php else: ?>
                                                <button onclick="adminUpdateUser(<?= (int)$u['id'] ?>, 'active')" class="btn btn-outline-success btn-sm">Activate</button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="small text-muted">You</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tabCategories">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card stat-card p-4">
                        <h5 class="fw-bold mb-3">Add Category</h5>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Name</label>
                            <input type="text" id="catName" class="form-control" placeholder="e.g. Reinforcement Learning">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Icon Class</label>
                            <input type="text" id="catIcon" class="form-control" value="bi-cpu">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Description</label>
                            <textarea id="catDesc" rows="3" class="form-control" placeholder="Short description..."></textarea>
                        </div>
                        <button type="button" onclick="adminAddCategory()" class="btn btn-primary w-100">Add Category</button>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="card stat-card p-4">
                        <h5 class="fw-bold mb-3">Categories</h5>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr class="small text-muted">
                                        <th>Name</th><th>Projects</th><th>Status</th><th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($c = $categories->fetch_assoc()): ?>
                                        <tr>
                                            <td class="small">
                                                <i class="bi <?= e($c['icon']) ?> text-primary me-1"></i>
                                                <strong><?= e($c['name']) ?></strong>
                                                <div class="text-muted"><?= e($c['description']) ?></div>
                                            </td>
                                            <td class="small"><?= (int)$c['project_count'] ?></td>
                                            <td><span class="badge <?= statusBadgeClass($c['status']) ?>"><?= e(ucfirst($c['status'])) ?></span></td>
                                            <td>
                                                <button onclick="adminToggleCategory(<?= (int)$c['id'] ?>)" class="btn btn-outline-secondary btn-sm">
                                                    <?= $c['status'] === 'active' ? 'Disable' : 'Enable' ?>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tabPayments">
            <div class="card stat-card p-4">
                <h5 class="fw-bold mb-3">Payments</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr class="small text-muted">
                                <th>Ref</th><th>Contract</th><th>Client &rarr; Freelancer</th><th>Amount</th><th>Fee (10%)</th><th>Net</th><th>Status</th><th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($pay = $payments->fetch_assoc()): ?>
                                <tr>
                                    <td class="small"><code><?= e($pay['transaction_ref']) ?></code></td>
                                    <td class="small fw-semibold"><?= e($pay['contract_title']) ?></td>
                                    <td class="small"><?= e($pay['client_name']) ?> &rarr; <?= e($pay['freelancer_name']) ?></td>
                                    <td class="small fw-bold">$<?= number_format($pay['amount'], 2) ?></td>
                                    <td class="small text-muted">$<?= number_format($pay['platform_fee'], 2) ?></td>
                                    <td class="small text-success fw-bold">$<?= number_format($pay['net_amount'], 2) ?></td>
                                    <td><span class="badge <?= statusBadgeClass($pay['status']) ?>"><?= e(ucfirst($pay['status'])) ?></span></td>
                                    <td>
                                        <?php if ($pay['status'] === 'escrow'): ?>
                                            <div class="d-flex gap-1">
                                                <button onclick="adminPaymentAction(<?= (int)$pay['id'] ?>, 'released')" class="btn btn-success btn-sm">Release</button>
                                                <button onclick="adminPaymentAction(<?= (int)$pay['id'] ?>, 'refunded')" class="btn btn-outline-danger btn-sm">Refund</button>
                                            </div>
                                        <?php else: ?>
                                            <span class="small text-muted">Done</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tabDisputes">
            <div class="card stat-card p-4">
                <h5 class="fw-bold mb-3">Disputes</h5>
                <?php if ($disputes && $disputes->num_rows > 0): ?>
                    <div class="d-grid gap-3">
                        <?php while ($d = $disputes->fetch_assoc()):
                            $did = (int)$d['id'];
                        ?>
                            <div class="border rounded-3 p-3 bg-light">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                    <div>
                                        <h6 class="fw-bold mb-0">#<?= $did ?>: <?= e($d['reason']) ?></h6>
                                        <small class="text-muted">Contract: <?= e($d['contract_title']) ?> ($<?= number_format($d['agreed_amount'], 2) ?>) &bull; Raised by <?= e($d['raised_by_name']) ?></small>
                                    </div>
                                    <span class="badge <?= statusBadgeClass($d['status']) ?>"><?= e(strtoupper(str_replace('_', ' ', $d['status']))) ?></span>
                                </div>
                                <p class="small mb-3"><?= e($d['description']) ?></p>

                                <div class="row g-2 align-items-center">
                                    <div class="col-md-4">
                                        <select id="dispStatus_<?= $did ?>" class="form-select form-select-sm">
                                            <option value="under_review" <?= $d['status'] === 'under_review' ? 'selected' : '' ?>>Under Review</option>
                                            <option value="resolved_client" <?= $d['status'] === 'resolved_client' ? 'selected' : '' ?>>Refund Client</option>
                                            <option value="resolved_freelancer" <?= $d['status'] === 'resolved_freelancer' ? 'selected' : '' ?>>Release to Freelancer</option>
                                            <option value="closed" <?= $d['status'] === 'closed' ? 'selected' : '' ?>>Close</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text" id="dispNote_<?= $did ?>" class="form-control form-control-sm" value="<?= e($d['admin_note'] ?? '') ?>" placeholder="Admin note...">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" onclick="adminResolveDispute(<?= $did ?>)" class="btn btn-dark btn-sm w-100">Save</button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">No disputes found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
