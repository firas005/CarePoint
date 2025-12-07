<?php

namespace App\Controller\Patient;

use App\Repository\DoctorRepository;
use App\Repository\SpecialityRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Patient-facing doctor directory and detail pages.
 * Supports filtering doctors by speciality and viewing doctor profiles.
 */
#[Route('/patient/doctors')]
class DoctorController extends AbstractController
{
    public function __construct(
        private DoctorRepository $doctorRepository,
        private SpecialityRepository $specialityRepository
    ) {
    }

    #[Route('', name: 'patient_doctor_list', methods: ['GET'])]
    public function list(Request $request): Response
    {
        $specialityId = $request->query->getInt('speciality', 0);
        $doctors = [];
        $specialities = $this->specialityRepository->findAll();
        $selectedSpeciality = null;

        if ($specialityId > 0) {
            $selectedSpeciality = $this->specialityRepository->find($specialityId);
            if ($selectedSpeciality) {
                $doctors = $selectedSpeciality->getDoctors()->toArray();
            }
        } else {
            $doctors = $this->doctorRepository->findAll();
        }

        return $this->render('patient/doctors.html.twig', [
            'doctors' => $doctors,
            'specialities' => $specialities,
            'selectedSpeciality' => $selectedSpeciality,
        ]);
    }

    #[Route('/{id}', name: 'patient_doctor_view', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function view(int $id): Response
    {
        $doctor = $this->doctorRepository->find($id);
        if (!$doctor) {
            $this->addFlash('error', 'Doctor not found.');

            return $this->redirectToRoute('patient_doctor_list');
        }

        return $this->render('patient/view_doctor.html.twig', [
            'doctor' => $doctor,
        ]);
    }
}
