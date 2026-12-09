<?php
$pageTitle = "Sign In | GigCraft";
require_once "includes/header.php";

if (isLoggedIn()) {
    header("Location: " . dashboardUrlForRole(currentRole()));
    exit;
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card stat-card p-4">
                <h4 class="fw-bold mb-1">Sign In</h4>
                <p class="text-muted small mb-4">Enter your email and password to continue.</p>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Email</label>
                    <input type="email" id="loginEmail" class="form-control" placeholder="you@example.com">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Password</label>
                    <input type="password" id="loginPassword" class="form-control" placeholder="Password">
                </div>
                <button type="button" onclick="login()" class="btn btn-primary w-100 fw-semibold">
                    Login
                </button>

                <div class="text-center mt-3 small">
                    New here? <a href="register.php" class="fw-semibold text-decoration-none">Create an account</a>
                </div>

                <hr class="my-3">
                <div class="text-center">
                    <a class="small text-muted text-decoration-none" data-bs-toggle="collapse" href="#testAccounts">
                        Show test accounts
                    </a>
                </div>
                <div class="collapse mt-2" id="testAccounts">
                    <div class="d-grid gap-1">
                        <button type="button" onclick="quickLogin('client@aifreelance.com','123456')" class="btn btn-light border btn-sm text-start">
                            Client: client@aifreelance.com / 123456
                        </button>
                        <button type="button" onclick="quickLogin('freelancer@aifreelance.com','123456')" class="btn btn-light border btn-sm text-start">
                            Freelancer: freelancer@aifreelance.com / 123456
                        </button>
                        <button type="button" onclick="quickLogin('admin@aifreelance.com','123456')" class="btn btn-light border btn-sm text-start">
                            Admin: admin@aifreelance.com / 123456
                        </button>
                        <button type="button" onclick="quickLogin('manager@aifreelance.com','123456')" class="btn btn-light border btn-sm text-start">
                            Manager: manager@aifreelance.com / 123456
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
