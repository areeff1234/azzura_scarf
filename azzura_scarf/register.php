<?php
require_once 'includes/config.php';
if (isLoggedIn()) redirect('/');
$pageTitle = 'Daftar Akun';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($_POST['name'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $phone    = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!$name || !$email || !$password) {
        flashMessage('danger', 'Semua field wajib diisi.');
    } elseif (strlen($password) < 6) {
        flashMessage('danger', 'Password minimal 6 karakter.');
    } elseif ($password !== $confirm) {
        flashMessage('danger', 'Konfirmasi password tidak sesuai.');
    } else {
        $db = getDB();
        $exists = $db->prepare("SELECT id FROM users WHERE email = ?");
        $exists->execute([$email]);
        if ($exists->fetch()) {
            flashMessage('danger', 'Email sudah terdaftar. Silakan login.');
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare("INSERT INTO users (name, email, phone, password) VALUES (?,?,?,?)")->execute([$name, $email, $phone, $hash]);
            $userId = $db->lastInsertId();
            $_SESSION['user_id']   = $userId;
            $_SESSION['user_name'] = $name;
            $_SESSION['role']      = 'customer';
            flashMessage('success', 'Akun berhasil dibuat. Selamat belanja, ' . $name . '!');
            redirect('/');
        }
    }
}
include 'includes/header.php';
?>
<meta name="app-url" content="<?= APP_URL ?>">
<div class="auth-wrapper">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="auth-card">
                    <div class="auth-logo text-center">
                        <div style="font-family:'Cormorant Garamond',serif;font-size:2rem;color:var(--primary);letter-spacing:2px">Azzura</div>
                        <div style="font-size:0.7rem;letter-spacing:5px;color:var(--accent);font-weight:600">SCARF</div>
                    </div>
                    <h2 class="auth-title text-center">Buat Akun Baru</h2>
                    <p class="auth-subtitle text-center mb-4">Bergabung dan nikmati pengalaman belanja terbaik</p>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap *</label>
                            <input type="text" class="form-control" name="name" required placeholder="Nama Anda" value="<?= sanitize($_POST['name'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" required placeholder="nama@email.com" value="<?= sanitize($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No. HP</label>
                            <input type="tel" class="form-control" name="phone" placeholder="08xxxxxxxxxx" value="<?= sanitize($_POST['phone'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password *</label>
                            <input type="password" class="form-control" name="password" required placeholder="Min. 6 karakter">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Konfirmasi Password *</label>
                            <input type="password" class="form-control" name="confirm_password" required placeholder="Ulangi password">
                        </div>
                        <button type="submit" class="btn btn-auth mb-3">Buat Akun</button>
                        <p class="text-center text-muted" style="font-size:0.9rem">
                            Sudah punya akun? <a href="<?= APP_URL ?>/login.php" style="color:var(--accent);font-weight:600">Masuk</a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
