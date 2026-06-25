<?php
// auth/verify.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

session_name('creator_session');
session_start();

if (!isset($_SESSION['creator']['id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['creator']['verified']) {
    header('Location: /creator/dashboard.php');
    exit;
}

$db = Database::getConnection();
$stmt = $db->prepare("SELECT verification_code FROM users WHERE id = ?");
$stmt->execute([$_SESSION['creator']['id']]);
$user = $stmt->fetch();
$currentCode = $user['verification_code'] ?? 'None';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    
    if ($code === $currentCode) {
        $updateStmt = $db->prepare("UPDATE users SET email_verified_at = NOW(), verification_code = NULL WHERE id = ?");
        if ($updateStmt->execute([$_SESSION['creator']['id']])) {
            $_SESSION['creator']['verified'] = true;
            header('Location: /creator/dashboard.php');
            exit;
        } else {
            $error = 'Failed to verify. Database error.';
        }
    } else {
        $error = 'Invalid verification code. Please try again.';
    }
}

$pageTitle = 'Verify Email - Vidora';
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-bg min-vh-100 d-flex align-items-center justify-content-center p-3 p-md-0">
    <div class="auth-card p-5 rounded-4 text-center">
        <div class="mb-4">
            <h1 class="text-white fw-bold mb-1"><i class="fa-solid fa-envelope-circle-check text-gradient"></i> Verify Email</h1>
            <p class="text-white-50">Please enter the 6-digit code sent to <?= htmlspecialchars($_SESSION['creator']['email']) ?>.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger bg-danger text-white border-0 glass-card p-3 mb-4" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>


        
        <form method="POST" class="text-start">
            <div class="mb-4">
                <label class="form-label text-white-50 small fw-bold text-center w-100">Verification Code</label>
                <input type="text" name="code" class="form-control form-control-custom bg-transparent text-white border-secondary text-center fs-3 letter-spacing-2" required placeholder="••••••" maxlength="6" autocomplete="off">
            </div>

            <button type="submit" class="btn btn-brand w-100 mb-3 py-3 fs-6">Verify Account</button>
            <a href="login.php" class="btn btn-outline-secondary w-100 py-3 fs-6 text-white">Back to Login</a>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
