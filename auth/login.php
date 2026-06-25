<?php
// auth/login.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuditLogService.php';

session_name('creator_session');
session_start();

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['creator'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'verified' => !empty($user['email_verified_at'])
            ];
            AuditLogService::log('user', $user['id'], 'login', 'user', $user['id']);
            header('Location: /creator/dashboard.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
$pageTitle = 'Creator Login - Vidora';
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-bg min-vh-100 d-flex align-items-center justify-content-center p-3 p-md-0">
    <div class="auth-card p-5 rounded-4 text-center">
        <div class="mb-4">
            <h1 class="text-white fw-bold mb-1"><i class="fa-solid fa-play text-gradient"></i> Vidora</h1>
            <p class="text-white-50">Welcome back, Creator.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger bg-danger text-white border-0 glass-card p-3 mb-4" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="text-start">
            <div class="mb-4">
                <label class="form-label text-white-50 small fw-bold">Email Address</label>
                <input type="email" name="email" class="form-control form-control-custom bg-transparent text-white border-secondary" required placeholder="creator@example.com">
            </div>
            
            <div class="mb-5">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label text-white-50 small fw-bold mb-0">Password</label>
                </div>
                <input type="password" name="password" class="form-control form-control-custom bg-transparent text-white border-secondary mt-2" required placeholder="••••••••">
            </div>

            <button type="submit" class="btn btn-brand w-100 mb-4 py-3 fs-6">Sign In</button>
            
            <p class="text-center text-white-50 small mb-0">
                Don't have an account? <a href="register.php" class="text-white fw-bold text-decoration-none">Apply Now</a>
            </p>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
