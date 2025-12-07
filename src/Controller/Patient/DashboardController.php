<?php

namespace App\Controller\Patient;

use App\Entity\User;
use App\Repository\AppointmentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/patient')]
class DashboardController extends AbstractController
{
    public function __construct(private AppointmentRepository $appointmentRepository)
    {
    }

    #[Route('/dashboard', name: 'patient_dashboard', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();
        $stats = [
            'upcoming' => 0,
            'completed' => 0,
            'cancelled' => 0,
            'total' => 0,
        ];

        if ($user instanceof User && $user->getPatient()) {
            $patient = $user->getPatient();
            
            // Total appointments
            $stats['total'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->select('COUNT(a.id)')
                ->andWhere('a.patient = :patient')
                ->setParameter('patient', $patient)
                ->getQuery()
                ->getSingleScalarResult();
            
            // Upcoming appointments
            $stats['upcoming'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->select('COUNT(a.id)')
                ->leftJoin('a.timeSlot', 't')
                ->andWhere('a.patient = :patient')
                ->andWhere('t.startTime > :now')
                ->andWhere('a.status NOT IN (:statuses)')
                ->setParameter('patient', $patient)
                ->setParameter('now', new \DateTime())
                ->setParameter('statuses', ['completed', 'cancelled', 'pending', 'rejected'])
                ->getQuery()
                ->getSingleScalarResult();
            
            // Completed appointments
            $stats['completed'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->select('COUNT(a.id)')
                ->andWhere('a.patient = :patient')
                ->andWhere('a.status = :completed')
                ->setParameter('patient', $patient)
                ->setParameter('completed', 'completed')
                ->getQuery()
                ->getSingleScalarResult();
            
            // Cancelled appointments
            $stats['cancelled'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->select('COUNT(a.id)')
                ->andWhere('a.patient = :patient')
                ->andWhere('a.status = :cancelled')
                ->setParameter('patient', $patient)
                ->setParameter('cancelled', 'cancelled')
                ->getQuery()
                ->getSingleScalarResult();
        }

        return $this->render('patient/dashboard.html.twig', [
            'stats' => $stats,
        ]);
    }
}
