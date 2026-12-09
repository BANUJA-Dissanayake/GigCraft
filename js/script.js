// Shared toast helper
function showToast(message, isError) {
    var toastEl = document.getElementById("appToast");
    var bodyEl = document.getElementById("appToastBody");
    if (!toastEl || !bodyEl) {
        alert(message);
        return;
    }
    toastEl.classList.remove("text-bg-success", "text-bg-danger");
    toastEl.classList.add(isError ? "text-bg-danger" : "text-bg-success");
    bodyEl.textContent = message;
    var toast = new bootstrap.Toast(toastEl, { delay: 3200 });
    toast.show();
}

// Core PHP -> JS -> PHP Backend helper using XMLHttpRequest
function sendToBackend(endpoint, formData, onSuccess) {
    var xhr = new XMLHttpRequest();
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var res = JSON.parse(xhr.responseText);
                    if (res.status === "success") {
                        showToast(res.message, false);
                        if (typeof onSuccess === "function") {
                            onSuccess(res);
                        }
                    } else {
                        showToast(res.message || "Request failed.", true);
                    }
                } catch (e) {
                    showToast("Unexpected server response.", true);
                }
            } else {
                showToast("Server error (" + xhr.status + "). Please try again.", true);
            }
        }
    };
    xhr.open("POST", endpoint, true);
    xhr.send(formData);
}

// 1. Auth: Login & Register
function login() {
    var form = new FormData();
    form.append("email", document.getElementById("loginEmail").value);
    form.append("password", document.getElementById("loginPassword").value);

    sendToBackend("backend/loginProcess.php", form, function (res) {
        setTimeout(function () {
            window.location.href = res.redirect || "index.php";
        }, 500);
    });
}

function quickLogin(email, password) {
    document.getElementById("loginEmail").value = email;
    document.getElementById("loginPassword").value = password;
    login();
}

function registerUser() {
    var form = new FormData();
    form.append("full_name", document.getElementById("regName").value);
    form.append("email", document.getElementById("regEmail").value);
    form.append("phone", document.getElementById("regPhone").value);
    form.append("country", document.getElementById("regCountry").value);
    form.append("role", document.getElementById("regRole").value);
    form.append("password", document.getElementById("regPassword").value);
    form.append("cpassword", document.getElementById("regCpassword").value);

    sendToBackend("backend/registerProcess.php", form, function (res) {
        setTimeout(function () {
            window.location.href = res.redirect || "index.php";
        }, 600);
    });
}

// 2. Client: Post AI Project
function postProject() {
    var form = new FormData();
    form.append("title", document.getElementById("projTitle").value);
    form.append("category_id", document.getElementById("projCategory").value);
    form.append("required_skills", document.getElementById("projSkills").value);
    form.append("budget_min", document.getElementById("projBudgetMin").value);
    form.append("budget_max", document.getElementById("projBudgetMax").value);
    form.append("deadline", document.getElementById("projDeadline").value);
    form.append("description", document.getElementById("projDescription").value);

    sendToBackend("backend/postProjectProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 700);
    });
}

// 3. Freelancer: Send Proposal to a Project
function sendProposal() {
    var form = new FormData();
    form.append("project_id", document.getElementById("propProjectId").value);
    form.append("bid_amount", document.getElementById("propBidAmount").value);
    form.append("delivery_days", document.getElementById("propDeliveryDays").value);
    form.append("cover_letter", document.getElementById("propCoverLetter").value);

    sendToBackend("backend/sendProposalProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 700);
    });
}

// 4. Client: Hire Freelancer from Proposal
function hireFreelancer(proposalId) {
    if (!confirm("Accept this proposal and create an active contract?")) return;
    var form = new FormData();
    form.append("proposal_id", proposalId);
    form.append("payment_method", "card");

    sendToBackend("backend/hireFreelancerProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 700);
    });
}

// 5. Client: Order AI Service directly
function orderService(serviceId) {
    if (!confirm("Order this AI service and fund escrow?")) return;
    var methodEl = document.getElementById("servicePayMethod_" + serviceId);
    var form = new FormData();
    form.append("service_id", serviceId);
    form.append("payment_method", methodEl ? methodEl.value : "card");

    sendToBackend("backend/orderServiceProcess.php", form, function () {
        setTimeout(function () { window.location.href = "client_dashboard.php"; }, 700);
    });
}

// 6. Freelancer: Save Profile & Skills
function saveFreelancerProfile() {
    var form = new FormData();
    form.append("headline", document.getElementById("fpHeadline").value);
    form.append("hourly_rate", document.getElementById("fpRate").value);
    form.append("experience_years", document.getElementById("fpExp").value);
    form.append("availability", document.getElementById("fpAvailability").value);
    form.append("portfolio_url", document.getElementById("fpPortfolio").value);
    form.append("github_url", document.getElementById("fpGithub").value);
    form.append("bio", document.getElementById("fpBio").value);

    document.querySelectorAll(".skill-checkbox:checked").forEach(function (cb) {
        form.append("skills[]", cb.value);
    });

    sendToBackend("backend/saveProfileProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 700);
    });
}

// 7. Freelancer: Add or Toggle Service (with Gig Image upload)
function previewGigImage(input) {
    var preview = document.getElementById("srvImagePreview");
    if (!preview) return;
    if (input.files && input.files[0]) {
        preview.src = URL.createObjectURL(input.files[0]);
        preview.style.display = "block";
    } else {
        preview.style.display = "none";
    }
}

function addService() {
    var form = new FormData();
    form.append("title", document.getElementById("srvTitle").value);
    form.append("category_id", document.getElementById("srvCategory").value);
    form.append("price", document.getElementById("srvPrice").value);
    form.append("delivery_days", document.getElementById("srvDays").value);
    form.append("tech_stack", document.getElementById("srvTech").value);
    form.append("description", document.getElementById("srvDesc").value);

    var imgInput = document.getElementById("srvImage");
    if (imgInput && imgInput.files && imgInput.files[0]) {
        form.append("image", imgInput.files[0]);
    }

    sendToBackend("backend/addServiceProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 700);
    });
}

function toggleSaveGig(btn, gigId) {
    var saved = JSON.parse(localStorage.getItem("saved_gigs") || "[]");
    var idx = saved.indexOf(gigId);
    if (idx === -1) {
        saved.push(gigId);
        btn.classList.add("saved");
        showToast("Saved gig to favorites.", false);
    } else {
        saved.splice(idx, 1);
        btn.classList.remove("saved");
        showToast("Removed from favorites.", false);
    }
    localStorage.setItem("saved_gigs", JSON.stringify(saved));
}

document.addEventListener("DOMContentLoaded", function () {
    var saved = JSON.parse(localStorage.getItem("saved_gigs") || "[]");
    document.querySelectorAll(".gig-heart-btn").forEach(function (btn) {
        var gid = parseInt(btn.getAttribute("data-gig-id"), 10);
        if (saved.indexOf(gid) !== -1) {
            btn.classList.add("saved");
        }
    });
});

function toggleService(serviceId) {
    var form = new FormData();
    form.append("service_id", serviceId);
    sendToBackend("backend/toggleServiceProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 500);
    });
}

// 8. Freelancer: Submit Work for Contract
function submitContractWork(contractId) {
    var form = new FormData();
    form.append("contract_id", contractId);
    form.append("deliverable_link", document.getElementById("delivLink_" + contractId).value);
    form.append("deliverable_notes", document.getElementById("delivNotes_" + contractId).value);

    sendToBackend("backend/submitWorkProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 700);
    });
}

// 9. Client: Fund Escrow or Release Payment
function payContract(contractId, action) {
    var msg = action === "release"
        ? "Confirm work is complete and release payment to freelancer?"
        : "Fund escrow for this contract now?";
    if (!confirm(msg)) return;

    var methodEl = document.getElementById("payMethod_" + contractId);
    var form = new FormData();
    form.append("contract_id", contractId);
    form.append("action", action);
    form.append("payment_method", methodEl ? methodEl.value : "card");

    sendToBackend("backend/payContractProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 700);
    });
}

// 10. Client: Leave Review
function leaveReview(contractId) {
    var form = new FormData();
    form.append("contract_id", contractId);
    form.append("rating", document.getElementById("revRating_" + contractId).value);
    form.append("comment", document.getElementById("revComment_" + contractId).value);

    sendToBackend("backend/leaveReviewProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 700);
    });
}

// 11. Client / Freelancer: Open Dispute
function openDispute(contractId) {
    var form = new FormData();
    form.append("contract_id", contractId);
    form.append("reason", document.getElementById("dispReason_" + contractId).value);
    form.append("description", document.getElementById("dispDesc_" + contractId).value);

    sendToBackend("backend/openDisputeProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 700);
    });
}

// 12. Contract Messages
function sendContractMessage(contractId) {
    var input = document.getElementById("msgInput_" + contractId);
    if (!input || !input.value.trim()) {
        showToast("Please type a message.", true);
        return;
    }
    var form = new FormData();
    form.append("contract_id", contractId);
    form.append("message", input.value);

    sendToBackend("backend/sendMessageProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 500);
    });
}

// 13. Admin Actions
function adminUpdateUser(userId, status) {
    var form = new FormData();
    form.append("user_id", userId);
    form.append("status", status);

    sendToBackend("backend/adminUserProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 500);
    });
}

function adminAddCategory() {
    var form = new FormData();
    form.append("action", "create");
    form.append("name", document.getElementById("catName").value);
    form.append("description", document.getElementById("catDesc").value);
    form.append("icon", document.getElementById("catIcon").value);

    sendToBackend("backend/adminCategoryProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 600);
    });
}

function adminToggleCategory(catId) {
    var form = new FormData();
    form.append("action", "toggle");
    form.append("category_id", catId);

    sendToBackend("backend/adminCategoryProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 500);
    });
}

function adminPaymentAction(paymentId, action) {
    if (!confirm("Are you sure you want to mark this payment as " + action + "?")) return;
    var form = new FormData();
    form.append("payment_id", paymentId);
    form.append("action", action);

    sendToBackend("backend/adminPaymentProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 600);
    });
}

function adminResolveDispute(disputeId) {
    var form = new FormData();
    form.append("dispute_id", disputeId);
    form.append("status", document.getElementById("dispStatus_" + disputeId).value);
    form.append("admin_note", document.getElementById("dispNote_" + disputeId).value);

    sendToBackend("backend/adminDisputeProcess.php", form, function () {
        setTimeout(function () { window.location.reload(); }, 700);
    });
}
