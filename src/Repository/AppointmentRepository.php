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
