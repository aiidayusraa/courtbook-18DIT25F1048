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

namespace App\Booking;

use InvalidArgumentException;

class FeeCalculator
{
    /** @var array<string, array<string, mixed>> */
    private array $courts;

    /**
     * @param array<string, array<string, mixed>> $courts
     */
    public function __construct(array $courts)
    {
        $this->courts = $courts;
    }

    public function calculateBookingFee(string $courtId, string $startTime, int $hours): float
    {
        // Validate court ID
        $selectedCourt = null;
        if (isset($this->courts[$courtId])) {
            $selectedCourt = $this->courts[$courtId];
        } else {
            foreach ($this->courts as $court) {
                if (($court['id'] ?? '') === $courtId) {
                    $selectedCourt = $court;
                    break;
                }
            }
        }

        if ($selectedCourt === null) {
            throw new InvalidArgumentException("Invalid court ID: {$courtId}");
        }

        // Validate number of hours (1 to 4 hours)
        if ($hours < 1 || $hours > 4) {
            throw new InvalidArgumentException("Invalid number of hours ({$hours}). Must be between 1 and 4.");
        }

        // Validate full-hour format and 08:00–22:00 operating window
        if (!preg_match('/^([01]\d|2[0-3]):00$/', $startTime, $matches)) {
            throw new InvalidArgumentException("Invalid start time format: {$startTime}");
        }

        $startHour = (int)$matches[1];
        $endHour = $startHour + $hours;

        if ($startHour < 8 || $endHour > 22) {
            throw new InvalidArgumentException("Booking window ({$startTime} for {$hours} hours) must be within 08:00 to 22:00.");
        }

        // Compute hourly charges (17:00 to 22:00 = peak rate)
        $totalFee = 0.0;
        for ($h = $startHour; $h < $endHour; $h++) {
            if ($h >= 17 && $h < 22) {
                $totalFee += (float)$selectedCourt['peakRate'];
            } else {
                $totalFee += (float)$selectedCourt['normalRate'];
            }
        }

        // Apply 10% discount for bookings of 3 hours or more
        if ($hours >= 3) {
            $totalFee *= 0.90;
        }

        return round($totalFee, 2);
    }
}
