<?php

namespace App\Controller\Doctor;

use App\Repository\AppointmentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Doctor-facing patient list and history.
 * Shows unique patients seen by the doctor and their appointment history.
 */
#[Route('/doctor/patients')]
#[IsGranted('ROLE_DOCTOR')]
class PatientController extends AbstractController
{
    public function __construct(private AppointmentRepository $appointmentRepository)
    {
    }

    #[Route('', name: 'doctor_patients', methods: ['GET'])]
    public function list(): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException();
        }

        $doctor = $user->getDoctor();

        // Get distinct patients for this doctor
        $appointments = $this->appointmentRepository
            ->createQueryBuilder('a')
            ->select('a, p, pu')
            ->leftJoin('a.patient', 'p')
            ->leftJoin('p.user', 'pu')
            ->where('a.doctor = :doctor')
            ->setParameter('doctor', $doctor)
            ->orderBy('pu.firstName', 'ASC')
            ->addOrderBy('pu.lastName', 'ASC')
            ->getQuery()
            ->getResult();

        // Extract unique patients from appointments
        $patients = [];
        $patientIds = [];
        foreach ($appointments as $appointment) {
            $patient = $appointment->getPatient();
            if ($patient && !in_array($patient->getId(), $patientIds)) {
                $patients[] = $patient;
                $patientIds[] = $patient->getId();
            }
        }

        return $this->render('doctor/patients.html.twig', [
            'patients' => $patients,
        ]);
    }

    #[Route('/{id}', name: 'doctor_patient_history', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function history(int $id): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException();
        }

        $doctor = $user->getDoctor();

        // Fetch appointments for this patient from this doctor
        $appointments = $this->appointmentRepository
            ->createQueryBuilder('a')
            ->select('a, t, s')
            ->leftJoin('a.timeSlot', 't')
            ->leftJoin('a.service', 's')
            ->where('a.patient = :patientId')
            ->andWhere('a.doctor = :doctor')
            ->setParameter('patientId', $id)
            ->setParameter('doctor', $doctor)
            ->orderBy('t.startTime', 'DESC')
            ->getQuery()
            ->getResult();

        if (empty($appointments)) {
            $this->addFlash('error', 'Patient not found or no appointments.');
            return $this->redirectToRoute('doctor_patients');
        }

        // Get patient from first appointment
        $patient = $appointments[0]->getPatient();

        return $this->render('doctor/patient_history.html.twig', [
            'patient' => $patient,
            'appointments' => $appointments,
        ]);
    }
}
