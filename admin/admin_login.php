<?php
// admin/admin_login.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuditLogService.php';

session_name('admin_session');
session_start();

$error = null;

// Basic rate limiting placeholder
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_SESSION['login_attempts'] >= 5) {
        $error = 'Too many failed login attempts. Please try again later.';
    } else {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if ($email && $password) {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT * FROM admins WHERE email = ?");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['login_attempts'] = 0;
                
                $_SESSION['admin'] = [
                    'id' => $admin['id'],
                    'name' => $admin['name'],
                    'email' => $admin['email'],
                    'role' => $admin['role']
                ];

                AuditLogService::log('admin', $admin['id'], 'login', 'admin', $admin['id']);

                header('Location: /admin/dashboard.php');
                exit;
            } else {
                $_SESSION['login_attempts']++;
                $error = 'Invalid email or password.';
            }
        } else {
            $error = 'Please fill in all fields.';
        }
    }
}
$pageTitle = 'Admin Portal - Vidora';
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-bg min-vh-100 d-flex align-items-center justify-content-center p-3 p-md-0">
    <div class="auth-card p-5 rounded-4 text-center">
        <div class="mb-4">
            <h1 class="text-white fw-bold mb-1"><i class="fa-solid fa-shield-halved text-gradient"></i> Vidora Admin</h1>
            <p class="text-white-50">Secure Control Panel.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger bg-danger text-white border-0 glass-card p-3 mb-4" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="text-start">
            <div class="mb-4">
                <label class="form-label text-white-50 small fw-bold">Admin Email</label>
                <input type="email" name="email" class="form-control form-control-custom bg-transparent text-white border-secondary" required placeholder="admin@vidora.com">
            </div>
            
            <div class="mb-5">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label text-white-50 small fw-bold mb-0">Password</label>
                </div>
                <input type="password" name="password" class="form-control form-control-custom bg-transparent text-white border-secondary mt-2" required placeholder="••••••••">
            </div>

            <button type="submit" class="btn btn-brand w-100 mb-2 py-3 fs-6">Access Portal</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
