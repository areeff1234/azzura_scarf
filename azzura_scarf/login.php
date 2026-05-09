<?php
require_once 'includes/config.php';
if (isLoggedIn()) redirect('/');
$pageTitle = 'Masuk';
$loginAs = sanitize($_GET['as'] ?? ''); // 'admin' atau 'user'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role']      = $user['role'];
        flashMessage('success', 'Selamat datang kembali, ' . $user['name'] . '!');
        redirect(isAdmin() ? '/admin/' : '/');
    } else {
        flashMessage('danger', 'Email atau password salah.');
    }
}
include 'includes/header.php';
?>
<meta name="app-url" content="<?= APP_URL ?>">
<div class="auth-wrapper">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="auth-card">
                    <!-- Logo -->
                    <div class="auth-logo text-center">
                        <?php if ($loginAs === 'admin'): ?>
                        <div style="width:60px;height:60px;background:linear-gradient(135deg,var(--primary),var(--rose));border-radius:18px;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:1.6rem;color:white">
                            <i class="bi bi-speedometer2"></i>
                        </div>
                        <div style="font-family:'Cormorant Garamond',serif;font-size:1.1rem;color:var(--primary)">Admin Panel</div>
                        <div style="font-size:0.7rem;letter-spacing:4px;color:var(--accent);font-weight:600">AZZURA SCARF</div>
                        <?php else: ?>
                        <div style="font-family:'Cormorant Garamond',serif;font-size:2rem;color:var(--primary);letter-spacing:2px">Azzura</div>
                        <div style="font-size:0.7rem;letter-spacing:5px;color:var(--accent);font-weight:600">SCARF</div>
                        <?php endif; ?>
                    </div>

                    <h2 class="auth-title text-center" style="font-size:1.5rem">
                        <?= $loginAs === 'admin' ? 'Login Admin' : 'Selamat Datang' ?>
                    </h2>
                    <p class="auth-subtitle text-center mb-4">
                        <?= $loginAs === 'admin' ? 'Masuk ke panel admin Azzura Scarf' : 'Masuk ke akun Azzura Scarf Anda' ?>
                    </p>

                    <?php if ($loginAs === 'admin'): ?>
                    <div class="mb-4 p-3 rounded-3 text-center" style="background:#fce4ec;border:1px solid var(--border)">
                        <i class="bi bi-shield-lock me-2" style="color:var(--rose)"></i>
                        <span style="font-size:0.83rem;color:var(--text-muted)">Akses terbatas untuk administrator</span>
                    </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" required placeholder="nama@email.com" value="<?= sanitize($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Password</label>
                            <div class="position-relative">
                                <input type="password" class="form-control" name="password" required id="pwdInput" placeholder="••••••••">
                                <button type="button" class="btn btn-sm position-absolute end-0 top-50 translate-middle-y me-2 border-0 bg-transparent text-muted" onclick="togglePwd()">
                                    <i class="bi bi-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-auth mb-3">
                            <i class="bi bi-box-arrow-in-right me-2"></i>
                            <?= $loginAs === 'admin' ? 'Masuk ke Admin' : 'Masuk' ?>
                        </button>
                        <?php if ($loginAs !== 'admin'): ?>
                        <p class="text-center text-muted" style="font-size:0.9rem">
                            Belum punya akun? <a href="<?= APP_URL ?>/register.php" style="color:var(--accent);font-weight:600">Daftar Gratis</a>
                        </p>
                        <?php endif; ?>
                        <hr>
                        <p class="text-center text-muted" style="font-size:0.78rem">
                            <?php if ($loginAs === 'admin'): ?>
                            Demo admin: <strong>admin@azzura-scarf.com</strong> / password
                            <?php else: ?>
                            Demo user: <strong>siti@example.com</strong> / 123456
                            <?php endif; ?>
                        </p>
                        <?php if ($loginAs): ?>
                        <p class="text-center mt-2">
                            <a href="<?= APP_URL ?>/login.php" class="text-muted" style="font-size:0.8rem">← Kembali ke pilihan login</a>
                        </p>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function togglePwd() {
    const i = document.getElementById('pwdInput');
    const e = document.getElementById('eyeIcon');
    i.type = i.type === 'password' ? 'text' : 'password';
    e.className = i.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
</script>
<?php include 'includes/footer.php'; ?>
