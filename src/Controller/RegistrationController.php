<?php

namespace App\Controller;

use App\Entity\Doctor;
use App\Entity\Patient;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Repository\SpecialityRepository;
use App\Security\AppCustomAuthenticator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Handles multi-step registration for patients and doctors.
 * Step 1: Create User with email/password and role.
 * Step 2: Complete role-specific profile (doctor selects specialities, patient sets age/gender).
 * Uses session keys to track the pending user between steps.
 */
class RegistrationController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private Security $security,
        private UserRepository $userRepository,
        private SpecialityRepository $specialityRepository
    ) {
    }

    /**
     * Step 1: Register base user (email/password/names/role) and store pending user in session.
     * Validates uniqueness of email and required fields.
     */
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $email = (string) $request->request->get('email');
            $password = (string) $request->request->get('password');
            $firstName = (string) $request->request->get('firstName');
            $lastName = (string) $request->request->get('lastName');
            $role = (string) $request->request->get('role');

            if (!$email || !$password || !$firstName || !$lastName || !in_array($role, ['patient', 'doctor'], true)) {
                $this->addFlash('error', 'All fields and role selection are required.');

                return $this->redirectToRoute('app_register');
            }

            if ($this->userRepository->findOneBy(['email' => $email])) {
                $this->addFlash('error', 'This email is already registered.');

                return $this->redirectToRoute('app_register');
            }

            $user = new User();
            $user->setEmail($email);
            $user->setFirstName($firstName);
            $user->setLastName($lastName);
            $user->setCreatedAt(new \DateTimeImmutable());
            $user->setRoles([$role === 'doctor' ? 'ROLE_DOCTOR' : 'ROLE_PATIENT']);
            $user->setPassword($this->passwordHasher->hashPassword($user, $password));

            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $session = $request->getSession();
            $session->set('pending_registration_user_id', $user->getId());
            $session->set('pending_registration_role', $role);

            if ($role === 'doctor') {
                return $this->redirectToRoute('app_register_complete_doctor');
            }

            return $this->redirectToRoute('app_register_complete_patient');
        }

        return $this->render('registration/register.html.twig');
    }

    /** Shows role selection screen (optional helper view) */
    #[Route('/register/select-role', name: 'app_register_select_role', methods: ['GET'])]
    public function selectRole(): Response
    {
        return $this->render('registration/select_role.html.twig');
    }

    /**
     * Step 2 (doctor): Complete doctor profile and assign selected specialities.
     * Requires pending user data in session; logs the doctor in after completion.
     */
    #[Route('/register/complete/doctor', name: 'app_register_complete_doctor', methods: ['GET', 'POST'])]
    public function completeDoctor(Request $request): Response
    {
        $session = $request->getSession();
        $userId = $session->get('pending_registration_user_id');
        $pendingRole = $session->get('pending_registration_role');

        if (!$userId || $pendingRole !== 'doctor') {
            $this->addFlash('error', 'Start from registration to complete your doctor profile.');

            return $this->redirectToRoute('app_register');
        }

        $user = $this->userRepository->find($userId);
        if (!$user) {
            $this->addFlash('error', 'User not found, please register again.');

            return $this->redirectToRoute('app_register');
        }

        if ($request->isMethod('POST')) {
            $description = (string) $request->request->get('description');
            $specialityIds = $request->request->all()['specialities'] ?? $request->request->get('specialities');

            if (!is_array($specialityIds)) {
                $specialityIds = $specialityIds !== null && $specialityIds !== '' ? [$specialityIds] : [];
            }

            $specialityIds = array_values(array_unique(array_map('intval', $specialityIds)));

            $validSpecialities = [];
            if ($specialityIds) {
                $validSpecialities = $this->specialityRepository->findBy(['id' => $specialityIds]);
            }

            if (count($validSpecialities) === 0) {
                $this->addFlash('error', 'Please select at least one valid speciality.');
                return $this->redirectToRoute('app_register_complete_doctor');
            }

            $doctor = new Doctor();
            $doctor->setUser($user);
            $doctor->setDescription($description ?: null);

            foreach ($validSpecialities as $speciality) {
                $doctor->addSpeciality($speciality);
            }

            $this->entityManager->persist($doctor);
            $this->entityManager->flush();

            $session->remove('pending_registration_user_id');
            $session->remove('pending_registration_role');

            return $this->security->login($user, AppCustomAuthenticator::class, 'main');
        }

        $allSpecialities = $this->specialityRepository->findBy([], ['name' => 'ASC']);

        return $this->render('registration/complete_profile.html.twig', [
            'role' => 'doctor',
            'allSpecialities' => $allSpecialities,
        ]);
    }

    /**
     * Step 2 (patient): Complete patient profile (age/gender) and log the user in.
     * Requires pending user data in session.
     */
    #[Route('/register/complete/patient', name: 'app_register_complete_patient', methods: ['GET', 'POST'])]
    public function completePatient(Request $request): Response
    {
        $session = $request->getSession();
        $userId = $session->get('pending_registration_user_id');
        $pendingRole = $session->get('pending_registration_role');

        if (!$userId || $pendingRole !== 'patient') {
            $this->addFlash('error', 'Start from registration to complete your patient profile.');

            return $this->redirectToRoute('app_register');
        }

        $user = $this->userRepository->find($userId);
        if (!$user) {
            $this->addFlash('error', 'User not found, please register again.');

            return $this->redirectToRoute('app_register');
        }

        if ($request->isMethod('POST')) {
            $age = $request->request->getInt('age');
            $gender = (string) $request->request->get('gender');

            $patient = new Patient();
            $patient->setUser($user);
            if ($age > 0) {
                $patient->setAge($age);
            }
            if ($gender) {
                $patient->setGender($gender);
            }

            $this->entityManager->persist($patient);
            $this->entityManager->flush();

            $session->remove('pending_registration_user_id');
            $session->remove('pending_registration_role');

            return $this->security->login($user, AppCustomAuthenticator::class, 'main');
        }

        return $this->render('registration/complete_profile.html.twig', [
            'role' => 'patient',
        ]);
    }
}
