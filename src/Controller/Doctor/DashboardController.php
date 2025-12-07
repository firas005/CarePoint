<?php

namespace App\Controller\Doctor;

use App\Entity\User;
use App\Repository\AppointmentRepository;
use App\Repository\PatientRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/doctor')]
class DashboardController extends AbstractController
{
    public function __construct(
        private AppointmentRepository $appointmentRepository,
        private PatientRepository $patientRepository
    ) {
    }

    #[Route('/dashboard', name: 'doctor_dashboard', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();
        $stats = [
            'total_appointments' => 0,
            'total_patients' => 0,
            'this_month' => 0,
            'upcoming' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ];

        if ($user instanceof User && $user->getDoctor()) {
            $doctor = $user->getDoctor();

            // Total appointments
            $stats['total_appointments'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->andWhere('a.doctor = :doctor')
                ->setParameter('doctor', $doctor)
                ->getQuery()
                ->getScalarResult();
            $stats['total_appointments'] = count($stats['total_appointments']);

            // Appointments this month
            $now = new \DateTimeImmutable();
            $monthStart = $now->modify('first day of this month');
            $monthEnd = $now->modify('last day of this month');

            $stats['this_month'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->leftJoin('a.timeSlot', 't')
                ->andWhere('a.doctor = :doctor')
                ->andWhere('t.startTime >= :start')
                ->andWhere('t.startTime <= :end')
                ->setParameter('doctor', $doctor)
                ->setParameter('start', $monthStart)
                ->setParameter('end', $monthEnd)
                ->getQuery()
                ->getScalarResult();
            $stats['this_month'] = count($stats['this_month']);

            // Unique patients
            $stats['total_patients'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->select('COUNT(DISTINCT a.patient)')
                ->andWhere('a.doctor = :doctor')
                ->setParameter('doctor', $doctor)
                ->getQuery()
                ->getSingleScalarResult();

            // Upcoming appointments
            $stats['upcoming'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->leftJoin('a.timeSlot', 't')
                ->andWhere('a.doctor = :doctor')
                ->andWhere('t.startTime > :now')
                ->andWhere('a.status NOT IN (:statuses)')
                ->setParameter('doctor', $doctor)
                ->setParameter('now', new \DateTime())
                ->setParameter('statuses', ['completed', 'cancelled', 'pending', 'rejected'])
                ->getQuery()
                ->getScalarResult();
            $stats['upcoming'] = count($stats['upcoming']);

            // Completed appointments
            $stats['completed'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->andWhere('a.doctor = :doctor')
                ->andWhere('a.status = :status')
                ->setParameter('doctor', $doctor)
                ->setParameter('status', 'completed')
                ->getQuery()
                ->getScalarResult();
            $stats['completed'] = count($stats['completed']);

            // Cancelled appointments
            $stats['cancelled'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->andWhere('a.doctor = :doctor')
                ->andWhere('a.status = :status')
                ->setParameter('doctor', $doctor)
                ->setParameter('status', 'cancelled')
                ->getQuery()
                ->getScalarResult();
            $stats['cancelled'] = count($stats['cancelled']);
        }

        return $this->render('doctor/dashboard.html.twig', [
            'stats' => $stats,
        ]);
    }
}
