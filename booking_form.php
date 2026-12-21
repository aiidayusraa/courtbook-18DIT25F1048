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
$courts = require_once __DIR__ . '/data/courts.php';

use App\Booking\FeeCalculator;

$pageTitle = 'Book a Court';

// Select preferred_court cookie automatically if present
$preferredCourt = filter_input(INPUT_COOKIE, 'preferred_court', FILTER_UNSAFE_RAW);
$selectedCourtId = is_string($preferredCourt) && isset($courts[$preferredCourt]) ? $preferredCourt : '';
$bookingDate = date('Y-m-d');
$startTime = '';
$hoursInput = '';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedCourtId = trim((string)filter_input(INPUT_POST, 'court_id', FILTER_UNSAFE_RAW));
    $bookingDate     = trim((string)filter_input(INPUT_POST, 'booking_date', FILTER_UNSAFE_RAW));
    $startTime       = trim((string)filter_input(INPUT_POST, 'start_time', FILTER_UNSAFE_RAW));
    $hoursInput      = trim((string)filter_input(INPUT_POST, 'hours', FILTER_UNSAFE_RAW));

    // Validate court
    if ($selectedCourtId === '' || !isset($courts[$selectedCourtId])) {
        $errors[] = 'Please choose a valid court.';
    }

    // Validate date (must not be in the past)
    if ($bookingDate === '') {
        $errors[] = 'Booking date is required.';
    } else {
        $dateObj = DateTimeImmutable::createFromFormat('Y-m-d', $bookingDate);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (
            $dateObj === false ||
            ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
        ) {
            $errors[] = 'Please enter a valid booking date.';
        } else {
            $today = new DateTimeImmutable('today');
            if ($dateObj < $today) {
                $errors[] = 'Booking date must not be in the past.';
            }
        }
    }

    // Validate start time (full hours starting from 08:00)
    $startHour = null;
    if ($startTime === '' || !preg_match('/^([01]\d|2[0-3]):00$/', $startTime, $matches)) {
        $errors[] = 'Start time must be in full hours (e.g., 08:00 to 21:00).';
    } else {
        $startHour = (int)$matches[1];
        if ($startHour < 8 || $startHour > 21) {
            $errors[] = 'Start time must be between 08:00 and 21:00.';
        }
    }

    // Validate number of hours (1 to 4 hours, ending by 22:00)
    $validatedHours = filter_var($hoursInput, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4],
    ]);

    if ($validatedHours === false) {
        $errors[] = 'Number of hours must be between 1 and 4.';
    } elseif ($startHour !== null && ($startHour + $validatedHours) > 22) {
        $errors[] = 'Every booking must end by 22:00.';
    }

    if (empty($errors) && $validatedHours !== false) {
        try {
            $calculator = new FeeCalculator($courts);
            $fee = $calculator->calculateBookingFee($selectedCourtId, $startTime, $validatedHours);

            if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

            $endHour = (int)substr($startTime, 0, 2) + $validatedHours;
            $endTime = sprintf('%02d:00', $endHour);

            $_SESSION['cart'][] = [
                'courtId'   => $selectedCourtId,
                'courtName' => $courts[$selectedCourtId]['name'],
                'date'      => $bookingDate,
                'startTime' => $startTime,
                'endTime'   => $endTime,
                'hours'     => $validatedHours,
                'fee'       => $fee,
            ];

            // Store last court chosen in cookie named preferred_court (30 days, HttpOnly, SameSite=Lax)
            setcookie(
                'preferred_court',
                $selectedCourtId,
                [
                    'expires'  => time() + (30 * 24 * 60 * 60),
                    'path'     => '/',
                    'domain'   => '',
                    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]
            );

            header('Location: cart.php?added=1');
            exit;
        } catch (InvalidArgumentException $e) {
            error_log('[Booking Form Exception] ' . $e->getMessage());
            $errors[] = 'Unable to calculate booking fee. Please check your booking details.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="booking_form.php" class="card p-4 shadow-sm" novalidate>
            <div class="mb-3">
                <label for="court_id" class="form-label">Court</label>
                <select class="form-select" id="court_id" name="court_id" required>
                    <option value="">-- Select a Court --</option>
                    <?php foreach ($courts as $court): ?>
                        <option
                            value="<?= htmlspecialchars($court['id'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= $selectedCourtId === $court['id'] ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($court['id'] . ' - ' . $court['name'], ENT_QUOTES, 'UTF-8') ?>
                            (Normal: RM<?= number_format((float)$court['normalRate'], 2) ?>/hr,
                            Peak: RM<?= number_format((float)$court['peakRate'], 2) ?>/hr)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="booking_date" class="form-label">Date</label>
                <input
                    type="date"
                    class="form-control"
                    id="booking_date"
                    name="booking_date"
                    value="<?= htmlspecialchars($bookingDate, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="start_time" class="form-label">Start Time (08:00 &ndash; 21:00)</label>
                    <input
                        type="text"
                        class="form-control"
                        id="start_time"
                        name="start_time"
                        placeholder="e.g. 16:00"
                        list="startTimeOptions"
                        value="<?= htmlspecialchars($startTime, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                    <datalist id="startTimeOptions">
                        <?php for ($h = 8; $h <= 21; $h++): ?>
                            <option value="<?= sprintf('%02d:00', $h) ?>">
                        <?php endfor; ?>
                    </datalist>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="hours" class="form-label">Number of Hours (1 &ndash; 4)</label>
                    <input
                        type="number"
                        class="form-control"
                        id="hours"
                        name="hours"
                        placeholder="1 to 4"
                        value="<?= htmlspecialchars($hoursInput, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>
            </div>

            <div class="d-flex justify-content-between">
                <a href="cart.php" class="btn btn-outline-secondary">View Cart</a>
                <button type="submit" class="btn btn-dark">Add to Cart</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
