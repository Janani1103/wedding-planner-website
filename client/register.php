<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['client_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validations
    if (empty($full_name)) $errors[] = 'Full name is required.';
    elseif (!preg_match('/^[a-zA-Z\s]+$/', $full_name)) $errors[] = 'Full name can only contain letters and spaces.';

    if (empty($email)) $errors[] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';

    if (empty($phone)) $errors[] = 'Phone number is required.';
    elseif (!preg_match('/^\d{10}$/', preg_replace('/\s+/', '', $phone))) $errors[] = 'Phone must be 10 digits (e.g., Sri Lanka).';

    if (empty($password)) $errors[] = 'Password is required.';
    elseif (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) $errors[] = 'Password must include both letters and numbers.';

    if ($password !== $confirm_password) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id FROM clients WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $errors[] = 'Email already registered.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO clients (full_name, email, phone, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $full_name, $email, $phone, $hashed);
            if ($stmt->execute()) {
                $success = true;
                header('Location: login.php?registered=1');
                exit;
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
        $stmt->close();
        $conn->close();
    }
}

$page_title = 'Client Registration';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="auth-container">
        <h1>Create Account</h1>
        <?php foreach ($errors as $e): ?>
            <div class="error-msg mb-2"><?php echo htmlspecialchars($e); ?></div>
        <?php endforeach; ?>
        <form method="POST" id="register-form">
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" required pattern="[A-Za-z\s]+" 
                    value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required 
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="tel" id="phone" name="phone" required pattern="\d{10}" maxlength="10" 
                    placeholder="10 digits"
                    value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" required minlength="6">
                <div class="password-strength" id="strength-container">
                    <div class="password-strength-bar" id="strength-bar"></div>
                </div>
                <small class="text-muted">Min 6 chars, letters & numbers</small>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
                <span id="match-msg" class="error-msg"></span>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%">Register</button>
        </form>
        <p class="text-center mt-2">Already have an account? <a href="login.php">Login</a></p>
    </div>
</div>

<script>
document.getElementById('password').addEventListener('input', function() {
    const val = this.value;
    let strength = 0;
    if (val.length >= 6) strength++;
    if (/[a-zA-Z]/.test(val) && /[0-9]/.test(val)) strength++;
    if (val.length >= 8) strength++;
    const container = document.getElementById('strength-container');
    container.className = 'password-strength';
    if (strength >= 2) container.classList.add('strong');
    else if (strength >= 1) container.classList.add('medium');
    else if (val.length) container.classList.add('weak');
});

document.getElementById('confirm_password').addEventListener('input', function() {
    const msg = document.getElementById('match-msg');
    if (this.value && this.value !== document.getElementById('password').value) {
        msg.textContent = 'Passwords do not match';
    } else {
        msg.textContent = '';
    }
});

document.getElementById('register-form').addEventListener('submit', function(e) {
    const pw = document.getElementById('password').value;
    const cpw = document.getElementById('confirm_password').value;
    if (pw.length < 6) { e.preventDefault(); alert('Password must be at least 6 characters.'); return false; }
    if (!/[A-Za-z]/.test(pw) || !/[0-9]/.test(pw)) { e.preventDefault(); alert('Password must include letters and numbers.'); return false; }
    if (pw !== cpw) { e.preventDefault(); alert('Passwords do not match.'); return false; }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
