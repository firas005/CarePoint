<?php

namespace App\Controller\Patient;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Patient profile management (update name, age, gender).
 * Requires ROLE_PATIENT and updates both User and Patient entities.
 */
#[Route('/patient/profile')]
#[IsGranted('ROLE_PATIENT')]
class ProfileController extends AbstractController
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[Route('', name: 'patient_profile', methods: ['GET', 'POST'])]
    public function view(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException();
        }

        $patient = $user->getPatient();

        if ($request->isMethod('POST')) {
            $firstName = $request->request->get('firstName');
            $lastName = $request->request->get('lastName');
            $age = $request->request->get('age');
            $gender = $request->request->get('gender');

            if (!$firstName || !$lastName || !$age || !$gender) {
                $this->addFlash('error', 'All fields are required.');
                return $this->redirectToRoute('patient_profile');
            }

            $user->setFirstName($firstName);
            $user->setLastName($lastName);
            $patient->setAge((int)$age);
            $patient->setGender($gender);

            $this->entityManager->flush();
            $this->addFlash('success', 'Profile updated successfully.');

            return $this->redirectToRoute('patient_profile');
        }

        return $this->render('patient/profile.html.twig', [
            'user' => $user,
            'patient' => $patient,
        ]);
    }
}

