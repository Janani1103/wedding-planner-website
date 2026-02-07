<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['client_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id, full_name, password FROM clients WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['client_id'] = $row['id'];
                $_SESSION['client_name'] = $row['full_name'];
                header('Location: dashboard.php');
                exit;
            }
        }
        $stmt->close();
        $conn->close();
        $error = 'Invalid email or password.';
    }
}

$page_title = 'Client Login';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="auth-container">
        <h1>Client Login</h1>
        <?php if (isset($_GET['registered'])): ?>
            <div class="success-msg mb-2">Registration successful! Please log in.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error-msg mb-2"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required 
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%">Login</button>
        </form>
        <p class="text-center mt-2">Don't have an account? <a href="register.php">Register</a></p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
