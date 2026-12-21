<?php
/*
 * Full Name: NUR AIDA YUSRA BINTI ADIDAN
 * Student Reg. Number: 18DIT25F1048
 * Class: DIT4C
 * Track & Group: SOFTWARE SW4_G2
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
$users = require_once __DIR__ . '/data/users.php';

if (isset($_SESSION['user_email'])) {
    header('Location: booking_form.php');
    exit;
}

$pageTitle = 'Log In';

const MAX_LOGIN_ATTEMPTS = 3;
const LOCKOUT_DURATION = 300; // 5 minutes

if (!isset($_SESSION['failed_attempts'])) {
    $_SESSION['failed_attempts'] = 0;
}
if (!isset($_SESSION['lockout_until'])) {
    $_SESSION['lockout_until'] = 0;
}

$errorMessage = '';
$infoMessage = '';
$emailInput = '';

$status = filter_input(INPUT_GET, 'status', FILTER_UNSAFE_RAW);
if ($status === 'timeout') {
    $infoMessage = 'Your session has expired due to 10 minutes of inactivity. Please log in again.';
} elseif ($status === 'logged_out') {
    $infoMessage = 'You have been logged out successfully.';
}

// Clear lockout once 5 minutes have elapsed
if ($_SESSION['lockout_until'] > 0 && time() >= $_SESSION['lockout_until']) {
    $_SESSION['failed_attempts'] = 0;
    $_SESSION['lockout_until'] = 0;
}

$isLockedOut = ($_SESSION['lockout_until'] > time());
$remainingSeconds = $isLockedOut ? ($_SESSION['lockout_until'] - time()) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = trim((string)filter_input(INPUT_POST, 'email', FILTER_UNSAFE_RAW));
    $passwordInput = (string)filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);

    if ($isLockedOut) {
        $minutes = (int)floor($remainingSeconds / 60);
        $seconds = $remainingSeconds % 60;
        $errorMessage = sprintf(
            'Login is blocked after 3 consecutive failed attempts. Please wait %d minute(s) and %02d second(s).',
            $minutes,
            $seconds
        );
    } else {
        $authenticatedUser = null;
        $validEmail = filter_var($emailInput, FILTER_VALIDATE_EMAIL);

        if ($validEmail !== false) {
            foreach ($users as $user) {
                if (strcasecmp($user['email'], $validEmail) === 0) {
                    if (password_verify($passwordInput, $user['passwordHash'])) {
                        $authenticatedUser = $user;
                    }
                    break;
                }
            }
        }

        if ($authenticatedUser !== null) {
            $_SESSION['failed_attempts'] = 0;
            $_SESSION['lockout_until'] = 0;

            session_regenerate_id(true);

            $_SESSION['user_email'] = $authenticatedUser['email'];
            $_SESSION['user_name'] = $authenticatedUser['name'];
            $_SESSION['last_activity'] = time();

            header('Location: booking_form.php');
            exit;
        } else {
            $_SESSION['failed_attempts']++;
            error_log('[Login Failure] Attempt #' . $_SESSION['failed_attempts'] . ' for email: ' . $emailInput);

            if ($_SESSION['failed_attempts'] >= MAX_LOGIN_ATTEMPTS) {
                $_SESSION['lockout_until'] = time() + LOCKOUT_DURATION;
                $isLockedOut = true;
                $remainingSeconds = LOCKOUT_DURATION;
                $errorMessage = 'Too many failed login attempts. Login is blocked for 5 minutes (5 minute(s) and 00 second(s) remaining).';
            } else {
                // Generic message that does not reveal whether the account exists
                $errorMessage = 'Invalid email or password.';
            }
        }
    }
}

if ($isLockedOut && $errorMessage === '') {
    $minutes = (int)floor($remainingSeconds / 60);
    $seconds = $remainingSeconds % 60;
    $errorMessage = sprintf(
        'Login is blocked after 3 consecutive failed attempts. Remaining waiting time: %d minute(s) and %02d second(s).',
        $minutes,
        $seconds
    );
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <?php if ($infoMessage !== ''): ?>
            <div class="alert alert-warning"><?= htmlspecialchars($infoMessage, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="card p-4 shadow-sm" novalidate>
            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input
                    type="email"
                    class="form-control"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($emailInput, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input
                    type="password"
                    class="form-control"
                    id="password"
                    name="password"
                    required
                >
            </div>
            <button type="submit" class="btn btn-dark w-100">Log In</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
