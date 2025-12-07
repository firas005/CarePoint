<?php

namespace App\Controller\Doctor;

use App\Repository\SpecialityRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Doctor profile management (name, description, specialities).
 * Updates User and Doctor entities; enforces at least one speciality.
 */
#[Route('/doctor/profile')]
#[IsGranted('ROLE_DOCTOR')]
class ProfileController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SpecialityRepository $specialityRepository
    ) {
    }

    #[Route('', name: 'doctor_profile', methods: ['GET', 'POST'])]
    public function view(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException();
        }

        $doctor = $user->getDoctor();

        if ($request->isMethod('POST')) {
            $firstName = $request->request->get('firstName');
            $lastName = $request->request->get('lastName');
            $description = $request->request->get('description');
            
            // Get all form data to check for specialities
            $allData = $request->request->all();
            $specialityIds = $allData['specialities'] ?? [];

            // Ensure we always iterate over an array
            if (!is_array($specialityIds)) {
                $specialityIds = !empty($specialityIds) ? [$specialityIds] : [];
            }

            // Filter and validate speciality IDs
            $specialityIds = array_values(array_unique(array_filter(array_map('intval', $specialityIds))));

            $validSpecialities = [];
            if (!empty($specialityIds)) {
                $validSpecialities = $this->specialityRepository->findBy(['id' => $specialityIds]);
            }

            if (count($validSpecialities) === 0) {
                $this->addFlash('error', 'Please select at least one valid speciality.');
                return $this->redirectToRoute('doctor_profile');
            }

            if (!$firstName || !$lastName) {
                $this->addFlash('error', 'First name and last name are required.');
                return $this->redirectToRoute('doctor_profile');
            }

            $user->setFirstName($firstName);
            $user->setLastName($lastName);
            $doctor->setDescription($description);

            // Get all specialities that the doctor currently has
            $currentSpecialities = $doctor->getSpecialities()->toArray();
            
            // Remove specialities that are NOT in the form submission
            // We need to update from the owning side (Speciality)
            foreach ($currentSpecialities as $currentSpec) {
                if (!in_array($currentSpec, $validSpecialities, true)) {
                    // Speciality is not in the new list, so remove the doctor from it
                    $currentSpec->removeDoctor($doctor);
                }
            }
            
            // Add specialities from the form
            foreach ($validSpecialities as $speciality) {
                $speciality->addDoctor($doctor);
            }

            $this->entityManager->flush();
            $this->addFlash('success', 'Profile updated successfully.');

            return $this->redirectToRoute('doctor_profile');
        }

        $allSpecialities = $this->specialityRepository->findBy([], ['name' => 'ASC']);

        return $this->render('doctor/profile.html.twig', [
            'user' => $user,
            'doctor' => $doctor,
            'allSpecialities' => $allSpecialities,
        ]);
    }
}

