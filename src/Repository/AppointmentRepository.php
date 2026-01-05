<?php

namespace App\Repository;

use App\Entity\Appointment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Appointment>
 */
class AppointmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Appointment::class);
    }

    /**
     * Find appointments by patient email (SQL Injection Safe)
     * 
     * Uses parameterized query - user input never directly in SQL
     * 
     * @param string $email
     * @return Appointment[]
     */
    public function findByPatientEmail(string $email): array
    {
        return $this->createQueryBuilder('a')
            ->join('a.patient', 'p')
            ->andWhere('p.email = :email')
            ->setParameter('email', $email)  // Parameterized - prevents SQL injection
            ->orderBy('a.appointmentDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find upcoming appointments for a specific doctor (SQL Injection Safe)
     * 
     * @param int $doctorId
     * @return Appointment[]
     */
    public function findUpcomingByDoctor(int $doctorId): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.doctor = :doctor')
            ->andWhere('a.appointmentDate >= :now')
            ->andWhere('a.status = :status')
            ->setParameter('doctor', $doctorId)
            ->setParameter('now', new \DateTime())
            ->setParameter('status', 'confirmed')
            ->orderBy('a.appointmentDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find pending appointments for a doctor (SQL Injection Safe)
     * 
     * @param int $doctorId
     * @return Appointment[]
     */
    public function findPendingByDoctor(int $doctorId): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.doctor = :doctor')
            ->andWhere('a.status = :status')
            ->setParameter('doctor', $doctorId)
            ->setParameter('status', 'pending')
            ->orderBy('a.appointmentDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all appointments for a patient (SQL Injection Safe)
     * 
     * @param int $patientId
     * @return Appointment[]
     */
    public function findByPatientId(int $patientId): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.patient = :patient')
            ->setParameter('patient', $patientId)
            ->orderBy('a.appointmentDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Search appointments by status (SQL Injection Safe)
     * 
     * Only allows specific statuses to prevent injection
     * 
     * @param string $status
     * @return Appointment[]
     */
    public function findByStatus(string $status): array
    {
        // Validate status to prevent any injection attempts
        $allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled', 'no-show', 'rejected'];
        
        if (!in_array($status, $allowedStatuses)) {
            throw new \InvalidArgumentException('Invalid status: ' . $status);
        }

        return $this->createQueryBuilder('a')
            ->andWhere('a.status = :status')
            ->setParameter('status', $status)
            ->orderBy('a.appointmentDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Breakdown of appointments by status.
     *
     * @return array<int, array{status: string, count: int}>
     */
    public function getStatusBreakdown(): array
    {
        return $this->createQueryBuilder('a')
            ->select('a.status AS status', 'COUNT(a.id) AS count')
            ->groupBy('a.status')
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Counts of appointments per day for a given date range, based on the associated time slot start time.
     *
     * @param \DateTimeImmutable $start Inclusive start date
     * @param \DateTimeImmutable $end   Exclusive end date
     *
     * @return array<int, array{date: string, count: int}> Date format: Y-m-d
     */
    public function getCountsByDay(\DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        // Use native SQL for portable DATE grouping
        $conn = $this->getEntityManager()->getConnection();

        // Use positional parameters to avoid driver differences with named placeholders
        $sql = <<<SQL
            SELECT DATE(t.start_time) AS day_key, COUNT(a.id) AS count
            FROM appointment a
            INNER JOIN time_slot t ON t.id = a.time_slot_id
            WHERE t.start_time >= ? AND t.start_time < ?
            GROUP BY DATE(t.start_time)
            ORDER BY DATE(t.start_time) ASC
        SQL;

        $result = $conn->executeQuery($sql, [
            $start->format('Y-m-d 00:00:00'),
            $end->format('Y-m-d 00:00:00'),
        ]);

        return $result->fetchAllAssociative();
    }

//    /**
//     * EXAMPLE OF UNSAFE CODE - NEVER DO THIS:
//     * 
//     * public function unsafeFind($status): array
//     * {
//     *     // ❌ DANGEROUS - SQL Injection vulnerability!
//     *     $query = "SELECT * FROM appointment WHERE status = '" . $status . "'";
//     *     return $this->getEntityManager()->getConnection()->executeQuery($query)->fetchAllAssociative();
//     * }
//     */
}
