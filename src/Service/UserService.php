<?php

namespace App\Service;

use App\Entity\Doctor;
use App\Entity\Patient;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function registerDoctor(array $data = []): ?User
    {
        $user = new User();
        $user->setEmail($data['email'] ?? '');
        $user->setFirstName($data['firstName'] ?? '');
        $user->setLastName($data['lastName'] ?? '');
        $user->setRoles(['ROLE_DOCTOR']);
        $user->setCreatedAt(new \DateTimeImmutable());
        $user->setPassword($this->passwordHasher->hashPassword($user, $data['password'] ?? 'password'));

        $doctor = new Doctor();
        $doctor->setUser($user);

        $this->entityManager->persist($user);
        $this->entityManager->persist($doctor);
        $this->entityManager->flush();

        return $user;
    }

    public function registerPatient(array $data = []): ?User
    {
        $user = new User();
        $user->setEmail($data['email'] ?? '');
        $user->setFirstName($data['firstName'] ?? '');
        $user->setLastName($data['lastName'] ?? '');
        $user->setRoles(['ROLE_PATIENT']);
        $user->setCreatedAt(new \DateTimeImmutable());
        $user->setPassword($this->passwordHasher->hashPassword($user, $data['password'] ?? 'password'));

        $patient = new Patient();
        $patient->setUser($user);
        if (isset($data['age'])) {
            $patient->setAge((int) $data['age']);
        }
        if (isset($data['gender'])) {
            $patient->setGender((string) $data['gender']);
        }

        $this->entityManager->persist($user);
        $this->entityManager->persist($patient);
        $this->entityManager->flush();

        return $user;
    }
}
