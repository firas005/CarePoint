<?php

namespace App\Service;

use App\Entity\TimeSlot;
use App\Repository\TimeSlotRepository;
use Doctrine\ORM\EntityManagerInterface;

class TimeSlotService
{
    public function __construct(
        private TimeSlotRepository $timeSlotRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Return available slots for a doctor within the next N days.
     */
    public function getAvailableSlots(int $doctorId, int $days = 30, bool $includeBooked = false): array
    {
        $now = new \DateTimeImmutable();
        $end = $now->modify("+{$days} days");

        $qb = $this->timeSlotRepository
            ->createQueryBuilder('t')
            ->innerJoin('t.availability', 'a')
            ->innerJoin('a.doctor', 'd')
            ->andWhere('d.id = :doctorId')
            ->andWhere('t.startTime >= :now')
            ->andWhere('t.startTime < :end')
            ->setParameter('doctorId', $doctorId)
            ->setParameter('now', $now)
            ->setParameter('end', $end)
            ->orderBy('t.startTime', 'ASC');

        if (!$includeBooked) {
            $qb->andWhere('t.isBooked = false');
        }

        // Clear the UnitOfWork to ensure fresh data from database
        $this->entityManager->clear();
        
        return $qb->getQuery()->getResult();
    }

    public function markAsBooked(int $timeSlotId): bool
    {
        /** @var TimeSlot|null $slot */
        $slot = $this->timeSlotRepository->find($timeSlotId);
        if (!$slot || $slot->isBooked()) {
            return false;
        }

        $slot->setIsBooked(true);
        $this->entityManager->flush();

        return true;
    }
}
