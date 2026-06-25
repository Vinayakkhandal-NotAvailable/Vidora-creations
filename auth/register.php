<?php
// auth/register.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuditLogService.php';
require_once __DIR__ . '/../services/MailService.php';

session_name('creator_session');
session_start();

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if ($name && $email && $password) {
        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            // Generate OTP
            $otp = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

            $insertStmt = $db->prepare("INSERT INTO users (name, email, password_hash, verification_code) VALUES (?, ?, ?, ?)");
            if ($insertStmt->execute([$name, $email, $hash, $otp])) {
                $userId = $db->lastInsertId();
                AuditLogService::log('user', $userId, 'register', 'user', $userId);
                
                // Send OTP via Email
                MailService::sendVerificationOTP($email, $name, $otp);

                // Log them in unverified
                session_regenerate_id(true);
                $_SESSION['creator'] = [
                    'id' => $userId,
                    'name' => $name,
                    'email' => $email,
                    'verified' => false
                ];

                header('Location: verify.php');
                exit;
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
$pageTitle = 'Apply as Creator - Vidora';
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-bg min-vh-100 d-flex align-items-center justify-content-center p-3 p-md-0">
    <div class="auth-card p-5 rounded-4 text-center">
        <div class="mb-4">
            <h1 class="text-white fw-bold mb-1"><i class="fa-solid fa-play text-gradient"></i> Vidora</h1>
            <p class="text-white-50">Join the elite creator network.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger bg-danger text-white border-0 glass-card p-3 mb-4" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="text-start">
            <div class="mb-3">
                <label class="form-label text-white-50 small fw-bold">Full Name</label>
                <input type="text" name="name" class="form-control form-control-custom bg-transparent text-white border-secondary" required placeholder="Alex Creator">
            </div>
            
            <div class="mb-3">
                <label class="form-label text-white-50 small fw-bold">Email Address</label>
                <input type="email" name="email" class="form-control form-control-custom bg-transparent text-white border-secondary" required placeholder="alex@example.com">
            </div>
            
            <div class="mb-4">
                <label class="form-label text-white-50 small fw-bold">Password</label>
                <input type="password" name="password" class="form-control form-control-custom bg-transparent text-white border-secondary" required placeholder="••••••••">
            </div>

            <button type="submit" class="btn btn-brand w-100 mb-4 py-3 fs-6">Apply Now</button>
            
            <p class="text-center text-white-50 small mb-0">
                Already part of the network? <a href="login.php" class="text-white fw-bold text-decoration-none">Sign In</a>
            </p>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
