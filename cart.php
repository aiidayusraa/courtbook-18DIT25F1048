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

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Booking Cart';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$statusMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_index'])) {
    $removeIndex = filter_input(INPUT_POST, 'remove_index', FILTER_VALIDATE_INT);
    if ($removeIndex !== false && $removeIndex !== null && isset($_SESSION['cart'][$removeIndex])) {
        array_splice($_SESSION['cart'], $removeIndex, 1);
        $statusMessage = 'Booking removed from cart.';
    }
}

if (filter_input(INPUT_GET, 'added', FILTER_UNSAFE_RAW) === '1') {
    $statusMessage = 'Booking added to cart.';
}

$totalFee = 0.0;
foreach ($_SESSION['cart'] as $booking) {
    $totalFee += (float)$booking['fee'];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-3">
    <a href="booking_form.php" class="btn btn-dark btn-sm">+ Add Another Booking</a>
</div>

<?php if ($statusMessage !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if (empty($_SESSION['cart'])): ?>
    <div class="alert alert-info">Your cart is empty. <a href="booking_form.php">Book a court now</a>.</div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Court</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th class="text-center">Hours</th>
                    <th class="text-end">Fee (RM)</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($_SESSION['cart'] as $index => $booking): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($booking['courtId'] . ' - ' . $booking['courtName'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($booking['date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($booking['startTime'] . ' - ' . $booking['endTime'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center"><?= (int)$booking['hours'] ?></td>
                        <td class="text-end">RM <?= number_format((float)$booking['fee'], 2) ?></td>
                        <td class="text-center">
                            <form method="POST" action="cart.php" class="d-inline">
                                <input type="hidden" name="remove_index" value="<?= $index ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-light fw-bold">
                    <td colspan="5" class="text-end">Total Fee:</td>
                    <td class="text-end">RM <?= number_format($totalFee, 2) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
