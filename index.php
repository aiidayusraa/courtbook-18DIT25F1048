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
$courts = require_once __DIR__ . '/data/courts.php';

use App\Booking\FeeCalculator;

$pageTitle = 'Available Courts';

$previewFee = null;
$previewError = '';
$previewCourtId = $_GET['court_id'] ?? 'C01';
$previewStartTime = $_GET['start_time'] ?? '16:00';
$previewHours = isset($_GET['hours']) ? (int)$_GET['hours'] : 3;

if (isset($_GET['calculate'])) {
    try {
        $calculator = new FeeCalculator($courts);
        $previewFee = $calculator->calculateBookingFee($previewCourtId, $previewStartTime, $previewHours);
    } catch (InvalidArgumentException $e) {
        error_log('[FeeCalculator Error] ' . $e->getMessage());
        $previewError = 'Invalid court selection, start time, or duration. Please check your inputs.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<p class="text-muted">
    Operating hours: <strong>08:00 &ndash; 22:00</strong> (1 to 4 full hours).
    Peak rate applies from <strong>17:00 to 22:00</strong>.
    Bookings of <strong>3 hours or more receive a 10% discount</strong>.
</p>

<div class="table-responsive mb-4">
    <table class="table table-bordered table-striped align-middle">
        <thead class="table-dark">
            <tr>
                <th>Court ID</th>
                <th>Court Name</th>
                <th>Type</th>
                <th class="text-end">Normal Rate (RM/hr)</th>
                <th class="text-end">Peak Rate (RM/hr)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($courts as $court): ?>
                <tr>
                    <td><?= htmlspecialchars($court['id'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($court['name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($court['type'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="text-end">RM <?= number_format((float)$court['normalRate'], 2) ?></td>
                    <td class="text-end">RM <?= number_format((float)$court['peakRate'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Fee Calculator Preview for Q1(a) -->
<div class="card">
    <div class="card-header fw-bold">Booking Fee Calculator</div>
    <div class="card-body">
        <form method="GET" action="index.php" class="row g-3 align-items-end">
            <input type="hidden" name="calculate" value="1">
            <div class="col-md-4">
                <label for="court_id" class="form-label">Court</label>
                <select name="court_id" id="court_id" class="form-select">
                    <?php foreach ($courts as $court): ?>
                        <option value="<?= htmlspecialchars($court['id'], ENT_QUOTES, 'UTF-8') ?>" <?= $previewCourtId === $court['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($court['id'] . ' - ' . $court['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="start_time" class="form-label">Start Time</label>
                <input type="text" name="start_time" id="start_time" class="form-control" value="<?= htmlspecialchars($previewStartTime, ENT_QUOTES, 'UTF-8') ?>" placeholder="16:00">
            </div>
            <div class="col-md-3">
                <label for="hours" class="form-label">Hours (1&ndash;4)</label>
                <input type="number" name="hours" id="hours" class="form-control" value="<?= $previewHours ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-dark w-100">Calculate Fee</button>
            </div>
        </form>

        <?php if ($previewError !== ''): ?>
            <div class="alert alert-danger mt-3 mb-0"><?= htmlspecialchars($previewError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php elseif ($previewFee !== null): ?>
            <div class="alert alert-success mt-3 mb-0">
                <strong>Calculated Booking Fee:</strong> RM <?= number_format($previewFee, 2) ?>
                (Court: <?= htmlspecialchars($previewCourtId, ENT_QUOTES, 'UTF-8') ?>,
                Start: <?= htmlspecialchars($previewStartTime, ENT_QUOTES, 'UTF-8') ?>,
                Duration: <?= $previewHours ?> hour(s)<?= $previewHours >= 3 ? ' &mdash; includes 10% discount' : '' ?>)
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
