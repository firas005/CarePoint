<?php

namespace App\Controller\Doctor;

use App\Entity\User;
use App\Repository\AvailabilityRepository;
use App\Repository\TimeSlotRepository;
use App\Service\AvailabilityService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Doctor availability management.
 * Creates availability windows and generates time slots for future bookings.
 */
#[Route('/doctor/availability')]
class AvailabilityController extends AbstractController
{
    public function __construct(
        private AvailabilityRepository $availabilityRepository,
        private TimeSlotRepository $timeSlotRepository,
        private AvailabilityService $availabilityService,
        private EntityManagerInterface $entityManager
    ) {
    }

    #[Route('', name: 'doctor_availability', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $user = $this->getUser();
        $availabilities = [];
        $slots = [];

        if ($request->isMethod('POST')) {
            if ($user instanceof User && $user->getDoctor()) {
                $dayOfWeek = (string) $request->request->get('day_of_week');
                $startTime = (string) $request->request->get('start_time');
                $endTime = (string) $request->request->get('end_time');

                if (!$dayOfWeek || !$startTime || !$endTime) {
                    $this->addFlash('error', 'All fields are required.');
                } else {
                    try {
                        $start = new \DateTimeImmutable('2000-01-01 ' . $startTime);
                        $end = new \DateTimeImmutable('2000-01-01 ' . $endTime);

                        if ($end <= $start) {
                            $this->addFlash('error', 'End time must be after start time.');
                        } else {
                            $this->availabilityService->createAvailability($user->getDoctor(), $dayOfWeek, $start, $end);
                            $this->availabilityService->generateTimeSlots($this->availabilityRepository->createQueryBuilder('a')->select('MAX(a.id)')->getQuery()->getSingleScalarResult(), 30, 30);
                            $this->addFlash('success', 'Availability added successfully!');
                        }
                    } catch (\Exception $e) {
                        $this->addFlash('error', 'Failed to add availability: ' . $e->getMessage());
                    }
                }
            }

            return $this->redirectToRoute('doctor_availability');
        }

        if ($user instanceof User && $user->getDoctor()) {
            $availabilities = $this->availabilityRepository
                ->createQueryBuilder('a')
                ->andWhere('a.doctor = :doctor')
                ->setParameter('doctor', $user->getDoctor())
                ->orderBy('a.dayOfWeek', 'ASC')
                ->getQuery()
                ->getResult();

            $slots = $this->timeSlotRepository
                ->createQueryBuilder('t')
                ->select('t')
                ->leftJoin('t.availability', 'a')
                ->andWhere('a.doctor = :doctor')
                ->andWhere('t.startTime >= :now')
                ->setParameter('doctor', $user->getDoctor())
                ->setParameter('now', new \DateTimeImmutable())
                ->orderBy('t.startTime', 'ASC')
                ->setMaxResults(100)
                ->getQuery()
                ->getResult();
        }

        return $this->render('doctor/availability.html.twig', [
            'availabilities' => $availabilities,
            'slots' => $slots,
        ]);
    }

    #[Route('/add-multiple', name: 'doctor_add_availability_multi', methods: ['POST'])]
    public function addMultiple(Request $request): Response
    {
        $user = $this->getUser();
        
        if ($user instanceof User && $user->getDoctor()) {
            $days = $request->request->all()['days'] ?? [];
            $startTime = (string) $request->request->get('start_time_multi');
            $endTime = (string) $request->request->get('end_time_multi');

            if (empty($days) || !$startTime || !$endTime) {
                $this->addFlash('error', 'Please select at least one day and set times.');
            } else {
                try {
                    $start = new \DateTimeImmutable('2000-01-01 ' . $startTime);
                    $end = new \DateTimeImmutable('2000-01-01 ' . $endTime);

                    if ($end <= $start) {
                        $this->addFlash('error', 'End time must be after start time.');
                    } else {
                        foreach ($days as $day) {
                            $this->availabilityService->createAvailability($user->getDoctor(), $day, $start, $end);
                        }
                        $this->availabilityService->generateTimeSlots($this->availabilityRepository->createQueryBuilder('a')->select('MAX(a.id)')->getQuery()->getSingleScalarResult(), 30, 30);
                        $this->addFlash('success', 'Availability added for ' . count($days) . ' days!');
                    }
                } catch (\Exception $e) {
                    $this->addFlash('error', 'Failed to add availability: ' . $e->getMessage());
                }
            }
        }

        return $this->redirectToRoute('doctor_availability');
    }

    #[Route('/{id}/edit', name: 'doctor_edit_availability', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request): Response
    {
        $user = $this->getUser();
        $availability = $this->availabilityRepository->find($id);

        if (!$availability || !($user instanceof User) || $availability->getDoctor()?->getId() !== $user->getDoctor()?->getId()) {
            $this->addFlash('error', 'Availability not found.');
            return $this->redirectToRoute('doctor_availability');
        }

        if ($request->isMethod('POST')) {
            try {
                $startTime = (string) $request->request->get('start_time');
                $endTime = (string) $request->request->get('end_time');

                $start = new \DateTimeImmutable('2000-01-01 ' . $startTime);
                $end = new \DateTimeImmutable('2000-01-01 ' . $endTime);

                if ($end <= $start) {
                    $this->addFlash('error', 'End time must be after start time.');
                } else {
                    $availability->setStartTime($start);
                    $availability->setEndTime($end);
                    $this->entityManager->flush();

                    // Regenerate time slots for this availability
                    $this->timeSlotRepository->createQueryBuilder('t')
                        ->delete()
                        ->andWhere('t.availability = :availability')
                        ->setParameter('availability', $availability)
                        ->getQuery()
                        ->execute();

                    $this->availabilityService->generateTimeSlots($id, 30, 30);
                    $this->addFlash('success', 'Availability updated successfully!');
                }
            } catch (\Exception $e) {
                $this->addFlash('error', 'Failed to update availability: ' . $e->getMessage());
            }

            return $this->redirectToRoute('doctor_availability');
        }

        return $this->render('doctor/edit_availability.html.twig', [
            'availability' => $availability,
        ]);
    }

    #[Route('/{id}/delete', name: 'doctor_delete_availability', methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $user = $this->getUser();
        $availability = $this->availabilityRepository->find($id);

        if ($availability && ($user instanceof User) && $availability->getDoctor()?->getId() === $user->getDoctor()?->getId()) {
            $this->entityManager->remove($availability);
            $this->entityManager->flush();
            $this->addFlash('success', 'Availability deleted successfully!');
        }

        return $this->redirectToRoute('doctor_availability');
    }
}
