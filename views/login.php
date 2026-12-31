<?php
require_once '../config/database.php';
require_once '../classes/Petugas.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    cekCsrf();
    $username = trim($_POST['username']);
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi';
    } else {
        try {
            $petugas = new Petugas();
            $user = $petugas->login($username, $password);
            
            if ($user) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id_petugas'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_petugas'] = $user['nama_petugas'];
                $_SESSION['level'] = $user['level'];
                $_SESSION['logged_in'] = true;
                
                header('Location: ../index.php');
                exit;
            } else {
                $error = 'Username atau password salah';
            }
        } catch (Exception $e) {
            error_log($e->getMessage());
            $error = 'Terjadi kesalahan. Coba lagi nanti.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h2><?php echo SITE_NAME; ?></h2>
            <p>Silakan masuk untuk melanjutkan</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" id="loginForm">
            <?php echo csrfField(); ?>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" required 
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary w-100">Login</button>
            </div>
        </form>
        
        <div class="text-center mt-3">
            <small class="text-muted">
                Demo Login: <br>
                Username: <strong>admin</strong><br>
                Password: <strong>admin123</strong>
            </small>
        </div>
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            if (!validateForm('loginForm')) {
                e.preventDefault();
            }
        });
        
        // Auto focus on username field
        document.getElementById('username').focus();
    </script>
</body>
</html>