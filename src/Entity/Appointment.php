<?php

namespace App\Entity;

use App\Repository\AppointmentRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Appointment Entity - Core booking system model
 * 
 * Represents a patient's appointment booking with a doctor.
 * 
 * BOOKING FLOW:
 * 1. Patient selects speciality → doctor → time slot → service
 * 2. Appointment created with status='confirmed' (no doctor approval required by default)
 * 3. Appointment happens → status='completed'
 * 4. Or patient cancels → status='cancelled'
 * 
 * RELATIONSHIPS:
 * - Appointment (N) ←→ (1) Patient     (many appointments per patient)
 * - Appointment (N) ←→ (1) Doctor      (many appointments per doctor)
 * - Appointment (1) ←→ (1) TimeSlot    (one appointment per time slot)
 * - Appointment (N) ←→ (1) Service     (many appointments use same service)
 * 
 * STATUS VALUES:
 * - 'pending'   : Optional holding state (not used by default)
 * - 'confirmed' : Active and scheduled
 * - 'completed' : Appointment finished
 * - 'cancelled' : Patient or doctor cancelled
 * - 'rejected'  : Doctor rejected the request (optional)
 * 
 * DATABASE TABLE: appointment
 */
#[ORM\Entity(repositoryClass: AppointmentRepository::class)]
class Appointment
{
    /** Primary key - Auto-incrementing ID */
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** 
     * Patient who booked this appointment
     * Required - cannot be null
     */
    #[ORM\ManyToOne(inversedBy: 'appointments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Patient $patient = null;

    /**
     * Time slot for this appointment (30-minute window)
     * One-to-one relationship - each slot can only have one appointment
     * Cascade persist/remove - deleting appointment also deletes the slot
     */
    #[ORM\OneToOne(inversedBy: 'appointment', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?TimeSlot $timeSlot = null;

    /**
     * Appointment status
     * Possible values: pending, confirmed, completed, cancelled, rejected
     * Max length: 20 characters
     */
    #[ORM\Column(length: 20)]
    private ?string $status = null;

    /**
     * Medical service being provided in this appointment
     * (e.g., "General Consultation", "Blood Test")
     * Required field
     */
    #[ORM\ManyToOne(inversedBy: 'appointments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Service $service = null;

    /**
     * Doctor providing the service
     * Required field
     */
    #[ORM\ManyToOne(inversedBy: 'appointments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Doctor $doctor = null;

    /**
     * Reason for cancellation (optional)
     * Only filled if status='cancelled'
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $cancellationReason = null;

    /**
     * Appointment delay in minutes (optional)
     * If doctor is running late, this stores the delay amount
     */
    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $delayMinutes = null;

    /**
     * Reason for the delay (optional)
     * Short explanation (max 50 chars)
     */
    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $delayReason = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPatient(): ?Patient
    {
        return $this->patient;
    }

    public function setPatient(?Patient $patient): static
    {
        $this->patient = $patient;

        return $this;
    }

    public function getTimeSlot(): ?TimeSlot
    {
        return $this->timeSlot;
    }

    public function setTimeSlot(TimeSlot $timeSlot): static
    {
        $this->timeSlot = $timeSlot;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getService(): ?Service
    {
        return $this->service;
    }

    public function setService(?Service $service): static
    {
        $this->service = $service;

        return $this;
    }

    public function getDoctor(): ?Doctor
    {
        return $this->doctor;
    }

    public function setDoctor(?Doctor $doctor): static
    {
        $this->doctor = $doctor;

        return $this;
    }

    public function getCancellationReason(): ?string
    {
        return $this->cancellationReason;
    }

    public function setCancellationReason(?string $cancellationReason): static
    {
        $this->cancellationReason = $cancellationReason;

        return $this;
    }

    public function getDelayMinutes(): ?int
    {
        return $this->delayMinutes;
    }

    public function setDelayMinutes(?int $delayMinutes): static
    {
        $this->delayMinutes = $delayMinutes;

        return $this;
    }

    public function getDelayReason(): ?string
    {
        return $this->delayReason;
    }

    public function setDelayReason(?string $delayReason): static
    {
        $this->delayReason = $delayReason;

        return $this;
    }
}
