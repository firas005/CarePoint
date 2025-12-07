<?php

namespace App\Service;

use App\Entity\Availability;
use App\Entity\Doctor;
use App\Entity\TimeSlot;
use App\Repository\AvailabilityRepository;
use App\Repository\TimeSlotRepository;
use Doctrine\ORM\EntityManagerInterface;

class AvailabilityService
{
    public function __construct(
        private AvailabilityRepository $availabilityRepository,
        private TimeSlotRepository $timeSlotRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    public function createAvailability(Doctor $doctor, string $dayOfWeek, \DateTimeImmutable $start, \DateTimeImmutable $end): Availability
    {
        $availability = new Availability();
        $availability->setDoctor($doctor);
        $availability->setDayOfWeek($dayOfWeek);
        $availability->setStartTime($start);
        $availability->setEndTime($end);

        $this->entityManager->persist($availability);
        $this->entityManager->flush();

        return $availability;
    }

    /**
     * Generate 30 days of slots for the given availability. Slots are 30 minutes by default.
     */
    public function generateTimeSlots(int $availabilityId, int $days = 30, int $slotMinutes = 30): array
    {
        $availability = $this->availabilityRepository->find($availabilityId);
        if (!$availability) {
            return [];
        }

        $created = [];
        $today = new \DateTimeImmutable('today');
        $targetDayName = strtolower($availability->getDayOfWeek());

        for ($i = 0; $i < $days; $i++) {
            $currentDay = $today->modify("+{$i} day");
            if (strtolower($currentDay->format('l')) !== $targetDayName) {
                continue;
            }

            $dayDate = $currentDay->format('Y-m-d');
            $windowStart = new \DateTimeImmutable($dayDate . ' ' . $availability->getStartTime()->format('H:i'));
            $windowEnd = new \DateTimeImmutable($dayDate . ' ' . $availability->getEndTime()->format('H:i'));

            $cursor = $windowStart;
            while ($cursor < $windowEnd) {
                $endCursor = $cursor->modify("+{$slotMinutes} minutes");
                if ($endCursor > $windowEnd) {
                    break;
                }

                $slot = new TimeSlot();
                $slot->setAvailability($availability);
                $slot->setStartTime($cursor);
                $slot->setEndTime($endCursor);
                $slot->setIsBooked(false);

                $this->entityManager->persist($slot);
                $created[] = $slot;

                $cursor = $endCursor;
            }
        }

        $this->entityManager->flush();

        return $created;
    }

    public function blockTimeSlot(int $timeSlotId): bool
    {
        $slot = $this->timeSlotRepository->find($timeSlotId);
        if (!$slot) {
            return false;
        }

        $slot->setIsBooked(true);
        $this->entityManager->flush();

        return true;
    }
}
