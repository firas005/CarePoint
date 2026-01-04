# 🏥 CAREPOINT - COMPLETE PROJECT DOCUMENTATION
## PART 2: DATABASE SCHEMA & ENTITIES (Data Models)

---

## TABLE OF CONTENTS
1. **Database Overview**
2. **Entity Relationships Diagram**
3. **User Entity (Authentication)**
4. **Patient Entity**
5. **Doctor Entity**
6. **Appointment Entity (Core)**
7. **Availability Entity**
8. **TimeSlot Entity**
9. **Service Entity**
10. **Speciality Entity**
11. **Database Queries (Repositories)**

---

## 1. DATABASE OVERVIEW

### **What is a Database?**
A database is like an **organized filing system**:
- Each table = a filing cabinet
- Each row = a file folder
- Each column = a label on the folder

### **CarePoint Database Structure**
```
MySQL Database: carepoint
│
├── Table: user (users who can log in)
├── Table: patient (patient profiles)
├── Table: doctor (doctor profiles)
├── Table: appointment (bookings)
├── Table: availability (doctor working hours)
├── Table: time_slot (30-minute appointment slots)
├── Table: service (medical services offered)
├── Table: speciality (doctor categories like Cardiology)
└── Table: doctor_speciality (junction table - links doctors to specialities)
```

---

## 2. ENTITY RELATIONSHIPS DIAGRAM

### **Visual Relationship Map**
```
                          ┌─────────────┐
                          │    User     │  (email, password, roles)
                          │   id (PK)   │
                          └──────┬──────┘
                                 │
                    ┌────────────┼────────────┐
                    │            │            │
                    ▼            ▼            ▼
            ┌─────────────┐ ┌──────────┐ ┌────────┐
            │  Patient    │ │  Doctor  │ │  Admin │
            │  (1-to-1)   │ │(1-to-1)  │ │(Future)│
            └──────┬──────┘ └────┬─────┘ └────────┘
                   │             │
                   │             ├──────────────┐
                   │             │              │
                   ▼             ▼              ▼
            ┌──────────────┐ ┌────────────┐ ┌─────────────┐
            │  Appointment │ │Availability│ │ Speciality  │
            │(1-to-Many)   │ │(1-to-Many) │ │(Many-to-Many)
            └──────┬───────┘ └────┬───────┘ └─────────────┘
                   │             │              
                   ▼             ▼              
            ┌──────────────┐ ┌──────────────┐  
            │  TimeSlot    │ │   Service    │  
            │(1-to-1)      │ │(Many-to-Many)│  
            └──────────────┘ └──────────────┘  

Legend:
- (1-to-1) = One user has exactly one patient
- (1-to-Many) = One doctor has many appointments
- (Many-to-Many) = One doctor has many specialities
- (PK) = Primary Key (unique identifier)
```

---

## 3. USER ENTITY - Authentication Base

### **File Location**
```
src/Entity/User.php
```

### **Database Table**
```sql
CREATE TABLE user (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(180) UNIQUE NOT NULL,
    roles JSON NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(255) NOT NULL,
    last_name VARCHAR(255) NOT NULL,
    created_at DATETIME IMMUTABLE NOT NULL
);
```

### **Entity Code**
```php
#[ORM\Entity(repositoryClass: UserRepository::class)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;                    // Auto-incrementing primary key

    #[ORM\Column(length: 180)]
    private ?string $email = null;              // User email (unique)

    #[ORM\Column]
    private array $roles = [];                  // Roles: ['ROLE_PATIENT'] or ['ROLE_DOCTOR']

    #[ORM\Column]
    private ?string $password = null;           // Hashed password (bcrypt)

    #[ORM\Column(length: 255)]
    private ?string $firstName = null;          // First name

    #[ORM\Column(length: 255)]
    private ?string $lastName = null;           // Last name

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;  // Registration timestamp

    // Relationships
    #[ORM\OneToOne(mappedBy: 'user', cascade: ['persist', 'remove'])]
    private ?Patient $patient = null;           // If user is a patient

    #[ORM\OneToOne(mappedBy: 'user', cascade: ['persist', 'remove'])]
    private ?Doctor $doctor = null;             // If user is a doctor
}
```

### **What Each Field Does**

| Field | Type | Purpose | Example |
|-------|------|---------|---------|
| `id` | INT | Unique identifier | 1, 2, 3 |
| `email` | VARCHAR(180) | Login email (unique) | user@example.com |
| `roles` | JSON | User permissions array | ["ROLE_PATIENT"] |
| `password` | VARCHAR(255) | Hashed password (not plain text!) | $2y$13$... |
| `firstName` | VARCHAR(255) | First name | "Ahmed" |
| `lastName` | VARCHAR(255) | Last name | "Ali" |
| `createdAt` | DATETIME | When user registered | 2024-01-04 10:30:00 |

### **How Passwords Work**
```
1. User enters password: "MySecurePass123"
                ↓
2. Symfony hashes it with bcrypt: $2y$13$aB7cDeFg...
                ↓
3. Stores hash in database (NOT plain password!)
                ↓
4. User logs in with password: "MySecurePass123"
                ↓
5. Symfony hashes it again and compares hashes
                ↓
6. If hashes match → Login successful!
                ↓
7. Creates session for user
```

### **Relationships Explained**
- **OneToOne with Patient**: If user's role is ROLE_PATIENT, there's exactly one Patient profile
- **OneToOne with Doctor**: If user's role is ROLE_DOCTOR, there's exactly one Doctor profile
- **cascade: ['persist', 'remove']**: Deleting user also deletes patient/doctor profile

---

## 4. PATIENT ENTITY - Patient Profile

### **File Location**
```
src/Entity/Patient.php
```

### **Database Table**
```sql
CREATE TABLE patient (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    age INT NOT NULL,
    gender VARCHAR(10) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES user(id)
);
```

### **Entity Code**
```php
#[ORM\Entity(repositoryClass: PatientRepository::class)]
class Patient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;                    // Auto-incrementing PK

    #[ORM\OneToOne(inversedBy: 'patient', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;                 // Link to User (REQUIRED)

    #[ORM\Column]
    private ?int $age = null;                   // Patient age

    #[ORM\Column(length: 10)]
    private ?string $gender = null;             // Gender: "Male" or "Female"

    #[ORM\OneToMany(targetEntity: Appointment::class, mappedBy: 'patient')]
    private Collection $appointments;           // All appointments for this patient
}
```

### **What Each Field Does**

| Field | Type | Purpose | Example |
|-------|------|---------|---------|
| `id` | INT | Unique identifier | 1 |
| `user_id` | INT | Foreign key to User | 5 (references user with id=5) |
| `age` | INT | Patient age | 28 |
| `gender` | VARCHAR(10) | Gender | "Male" or "Female" |

### **How It Links to User**
```
User Table:              Patient Table:
id    email             id    user_id    age    gender
1     john@ex.com       1     1          28     Male
2     jane@ex.com       2     2          35     Female

Patient with id=1 belongs to User with id=1 (john@ex.com)
```

### **Appointment Relationship**
- **OneToMany**: One patient can have MANY appointments
- Example: Patient #1 can book 10 appointments with different doctors

---

## 5. DOCTOR ENTITY - Doctor Profile

### **File Location**
```
src/Entity/Doctor.php
```

### **Database Table**
```sql
CREATE TABLE doctor (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    description TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES user(id)
);
```

### **Entity Code**
```php
#[ORM\Entity(repositoryClass: DoctorRepository::class)]
class Doctor
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;                    // Auto-incrementing PK

    #[ORM\OneToOne(inversedBy: 'doctor', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;                 // Link to User (REQUIRED)

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;        // Bio/qualification text

    #[ORM\OneToMany(targetEntity: Availability::class, mappedBy: 'doctor')]
    private Collection $availabilities;         // Doctor's working hours

    #[ORM\ManyToMany(targetEntity: Speciality::class, mappedBy: 'doctors')]
    private Collection $specialities;           // Medical specialities

    #[ORM\OneToMany(targetEntity: Appointment::class, mappedBy: 'doctor', orphanRemoval: true)]
    private Collection $appointments;           // All appointments with this doctor
}
```

### **What Each Field Does**

| Field | Type | Purpose | Example |
|-------|------|---------|---------|
| `id` | INT | Unique identifier | 1 |
| `user_id` | INT | Foreign key to User | 2 |
| `description` | TEXT | Biography | "Cardiologist with 10 years experience" |

### **Relationships**
- **OneToOne with User**: Every doctor is a user
- **OneToMany with Availability**: Doctor has many working hour schedules
- **ManyToMany with Speciality**: Doctor has multiple specialities (Cardiology, Surgery, etc.)
- **OneToMany with Appointment**: Doctor has many appointments

### **Example: Doctor Entity in Use**
```php
$doctor = $doctorRepository->find(1);

// Get doctor's user info
$email = $doctor->getUser()->getEmail();      // "dr.smith@hospital.com"

// Get doctor's specialities
foreach ($doctor->getSpecialities() as $spec) {
    echo $spec->getName();                     // "Cardiology", "Neurology"
}

// Get doctor's appointments
foreach ($doctor->getAppointments() as $appt) {
    echo $appt->getStatus();                   // "pending", "confirmed", etc.
}
```

---

## 6. APPOINTMENT ENTITY - The Core Booking

### **File Location**
```
src/Entity/Appointment.php
```

### **Database Table**
```sql
CREATE TABLE appointment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    time_slot_id INT UNIQUE NOT NULL,
    status VARCHAR(20) NOT NULL,
    service_id INT NOT NULL,
    doctor_id INT NOT NULL,
    cancellation_reason TEXT NULL,
    delay_minutes INT NULL,
    delay_reason VARCHAR(50) NULL,
    FOREIGN KEY (patient_id) REFERENCES patient(id),
    FOREIGN KEY (time_slot_id) REFERENCES time_slot(id),
    FOREIGN KEY (service_id) REFERENCES service(id),
    FOREIGN KEY (doctor_id) REFERENCES doctor(id)
);
```

### **Entity Code (IMPORTANT!)**
```php
#[ORM\Entity(repositoryClass: AppointmentRepository::class)]
class Appointment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;                        // Unique identifier

    #[ORM\ManyToOne(inversedBy: 'appointments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Patient $patient = null;               // REQUIRED: Which patient

    #[ORM\OneToOne(inversedBy: 'appointment', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?TimeSlot $timeSlot = null;             // REQUIRED: Which time slot

    #[ORM\Column(length: 20)]
    private ?string $status = null;                 // Status: pending, confirmed, completed, etc.

    #[ORM\ManyToOne(inversedBy: 'appointments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Service $service = null;               // REQUIRED: Which service

    #[ORM\ManyToOne(inversedBy: 'appointments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Doctor $doctor = null;                 // REQUIRED: Which doctor

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $cancellationReason = null;     // Optional: Why cancelled?

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $delayMinutes = null;              // Optional: Delay in minutes

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $delayReason = null;            // Optional: Why delayed?
}
```

### **What Each Field Does**

| Field | Type | Purpose | Example |
|-------|------|---------|---------|
| `id` | INT | Unique identifier | 1 |
| `patient_id` | INT | Which patient booked | 5 (references patient #5) |
| `time_slot_id` | INT | Which 30-min slot | 127 (references timeslot #127) |
| `status` | VARCHAR(20) | Current state | "pending", "confirmed" |
| `service_id` | INT | Medical service | 3 (references service #3) |
| `doctor_id` | INT | Which doctor | 2 (references doctor #2) |
| `cancellation_reason` | TEXT | Why cancelled (optional) | "Emergency came up" |
| `delay_minutes` | INT | How late (optional) | 15 (15 minutes late) |
| `delay_reason` | VARCHAR(50) | Why late (optional) | "Traffic jam" |

### **Appointment Status Flow (IMPORTANT!)**
```
1. Patient books appointment
   Status = "pending"
   (Waiting for doctor approval)
         ↓
2a. Doctor approves
   Status = "confirmed"
   (Doctor agreed to the appointment)
         ↓
3a. Appointment happens
   Status = "completed"
   (Patient visited doctor)

OR

2b. Doctor rejects
   Status = "rejected"
   (Doctor declined)

OR

2c. Patient cancels
   Status = "cancelled"
   (Patient changed mind)

OR

3b. Appointment missed
   Status = "no-show"
   (Patient didn't show up)
```

### **Example: Creating an Appointment**
```php
$patient = $patientRepository->find(1);
$doctor = $doctorRepository->find(2);
$service = $serviceRepository->find(3);
$slot = $timeSlotRepository->find(127);

// Create appointment
$appointment = new Appointment();
$appointment->setPatient($patient);
$appointment->setDoctor($doctor);
$appointment->setService($service);
$appointment->setTimeSlot($slot);
$appointment->setStatus('pending');  // Initially pending

$entityManager->persist($appointment);
$entityManager->flush();

// After booking is saved:
echo "Appointment ID: " . $appointment->getId();  // 1, 2, 3, etc.
```

---

## 7. AVAILABILITY ENTITY - Doctor Working Hours

### **File Location**
```
src/Entity/Availability.php
```

### **Database Table**
```sql
CREATE TABLE availability (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    day_of_week VARCHAR(10) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    FOREIGN KEY (doctor_id) REFERENCES doctor(id)
);
```

### **Entity Code**
```php
#[ORM\Entity(repositoryClass: AvailabilityRepository::class)]
class Availability
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;                        // Unique identifier

    #[ORM\ManyToOne(inversedBy: 'availabilities')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Doctor $doctor = null;                 // Which doctor

    #[ORM\Column(length: 10)]
    private ?string $dayOfWeek = null;              // Monday, Tuesday, etc.

    #[ORM\Column(type: Types::TIME_IMMUTABLE)]
    private ?\DateTimeImmutable $startTime = null;  // Start time (e.g., 09:00)

    #[ORM\Column(type: Types::TIME_IMMUTABLE)]
    private ?\DateTimeImmutable $endTime = null;    // End time (e.g., 17:00)

    #[ORM\OneToMany(targetEntity: TimeSlot::class, mappedBy: 'availability')]
    private Collection $timeSlots;                  // Generated 30-min slots
}
```

### **What Each Field Does**

| Field | Type | Purpose | Example |
|-------|------|---------|---------|
| `id` | INT | Unique identifier | 1 |
| `doctor_id` | INT | Which doctor | 2 |
| `dayOfWeek` | VARCHAR(10) | Day of week | "Monday", "Tuesday" |
| `startTime` | TIME | Work start | "09:00" (9 AM) |
| `endTime` | TIME | Work end | "17:00" (5 PM) |

### **How It Works**
```
Doctor sets availability:
"I work Monday 9:00 AM to 5:00 PM"

Availability record:
{
  doctor_id: 2,
  day_of_week: "Monday",
  start_time: "09:00",
  end_time: "17:00"
}

System auto-generates TimeSlots:
For next 7 Mondays:
- 09:00-09:30
- 09:30-10:00
- 10:00-10:30
- ... (continues until 17:00)

Each TimeSlot is available for booking!
```

### **Example: Doctor Sets Availability**
```php
$doctor = $doctorRepository->find(2);

// Create availability for Monday
$availability = new Availability();
$availability->setDoctor($doctor);
$availability->setDayOfWeek('Monday');
$availability->setStartTime(new \DateTimeImmutable('09:00'));
$availability->setEndTime(new \DateTimeImmutable('17:00'));

$entityManager->persist($availability);
$entityManager->flush();

// System auto-generates 30-minute slots for the next 7 Mondays
$availabilityService->generateTimeSlots($availability->getId());
```

---

## 8. TIMESLOT ENTITY - 30-Minute Appointment Slots

### **File Location**
```
src/Entity/TimeSlot.php
```

### **Database Table**
```sql
CREATE TABLE time_slot (
    id INT AUTO_INCREMENT PRIMARY KEY,
    availability_id INT NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    is_booked BOOLEAN NOT NULL DEFAULT false,
    FOREIGN KEY (availability_id) REFERENCES availability(id)
);
```

### **Entity Code**
```php
#[ORM\Entity(repositoryClass: TimeSlotRepository::class)]
class TimeSlot
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;                            // Unique identifier

    #[ORM\ManyToOne(inversedBy: 'timeSlots')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Availability $availability = null;        // Which availability

    #[ORM\Column]
    private ?\DateTimeImmutable $startTime = null;      // Slot start (e.g., 09:00)

    #[ORM\Column]
    private ?\DateTimeImmutable $endTime = null;        // Slot end (e.g., 09:30)

    #[ORM\Column]
    private ?bool $isBooked = null;                     // true = booked, false = available

    #[ORM\OneToOne(mappedBy: 'timeSlot', cascade: ['persist', 'remove'])]
    private ?Appointment $appointment = null;           // If booked, which appointment
}
```

### **What Each Field Does**

| Field | Type | Purpose | Example |
|-------|------|---------|---------|
| `id` | INT | Unique identifier | 1 |
| `availability_id` | INT | Which availability window | 5 |
| `startTime` | DATETIME | Slot start | 2024-01-15 09:00:00 |
| `endTime` | DATETIME | Slot end | 2024-01-15 09:30:00 |
| `isBooked` | BOOLEAN | Is slot taken? | false (available) |
| `appointment_id` | INT | If booked, which appointment | 42 |

### **How It Works**
```
Available Slots:
┌─────────────────────────────────┐
│ TimeSlot #1: 09:00-09:30        │ is_booked = false ✓ Available
├─────────────────────────────────┤
│ TimeSlot #2: 09:30-10:00        │ is_booked = false ✓ Available
├─────────────────────────────────┤
│ TimeSlot #3: 10:00-10:30        │ is_booked = true  ✗ Booked
├─────────────────────────────────┤
│ TimeSlot #4: 10:30-11:00        │ is_booked = false ✓ Available
└─────────────────────────────────┘

Patient can only book slots where is_booked = false
```

### **Booking a Slot**
```php
$slot = $timeSlotRepository->find(1);

if (!$slot->isBooked()) {  // If available
    // Create appointment and mark slot as booked
    $slot->setIsBooked(true);
    $appointment = new Appointment();
    // ... set appointment details ...
    $slot->setAppointment($appointment);
    
    $entityManager->flush();
}
```

---

## 9. SERVICE ENTITY - Medical Services

### **File Location**
```
src/Entity/Service.php
```

### **Database Table**
```sql
CREATE TABLE service (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    price FLOAT NOT NULL,
    description TEXT NULL
);
```

### **Entity Code**
```php
#[ORM\Entity(repositoryClass: ServiceRepository::class)]
class Service
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;                            // Unique identifier

    #[ORM\Column(length: 255)]
    private ?string $name = null;                       // Service name

    #[ORM\Column]
    private ?float $price = null;                       // Service cost

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;                // Service description

    #[ORM\OneToMany(targetEntity: Appointment::class, mappedBy: 'service', orphanRemoval: true)]
    private Collection $appointments;                   // Appointments using this service
}
```

### **What Each Field Does**

| Field | Type | Purpose | Example |
|-------|------|---------|---------|
| `id` | INT | Unique identifier | 1 |
| `name` | VARCHAR(255) | Service name | "General Consultation" |
| `price` | FLOAT | Cost in currency | 50.00 (50 dollars/euros) |
| `description` | TEXT | Details (optional) | "Initial check-up and diagnosis" |

### **Example Services**
```
Service #1: "General Consultation" - $50
Service #2: "Blood Test" - $25
Service #3: "Surgery" - $500
Service #4: "Follow-up Visit" - $30
```

### **How Appointment Uses Service**
```php
// When booking, patient selects:
// - Doctor
// - Time Slot
// - Service (what they want)

$appointment = new Appointment();
$appointment->setDoctor($doctor);        // Dr. Smith
$appointment->setTimeSlot($slot);        // Monday 2 PM
$appointment->setService($service);      // General Consultation ($50)
$appointment->setPatient($patient);      // Patient John

// Invoice would show:
// General Consultation @ Dr. Smith - $50
```

---

## 10. SPECIALITY ENTITY - Doctor Categories

### **File Location**
```
src/Entity/Speciality.php
```

### **Database Table**
```sql
CREATE TABLE speciality (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL
);

-- Junction table for Many-to-Many relationship
CREATE TABLE doctor_speciality (
    doctor_id INT NOT NULL,
    speciality_id INT NOT NULL,
    PRIMARY KEY (doctor_id, speciality_id),
    FOREIGN KEY (doctor_id) REFERENCES doctor(id),
    FOREIGN KEY (speciality_id) REFERENCES speciality(id)
);
```

### **Entity Code**
```php
#[ORM\Entity(repositoryClass: SpecialityRepository::class)]
class Speciality
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;                        // Unique identifier

    #[ORM\Column(length: 255)]
    private ?string $name = null;                   // Speciality name

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;            // Details

    #[ORM\ManyToMany(targetEntity: Doctor::class, inversedBy: 'specialities')]
    private Collection $doctors;                    // Doctors with this speciality
}
```

### **What Each Field Does**

| Field | Type | Purpose | Example |
|-------|------|---------|---------|
| `id` | INT | Unique identifier | 1 |
| `name` | VARCHAR(255) | Speciality name | "Cardiology" |
| `description` | TEXT | Details (optional) | "Heart and blood vessel diseases" |

### **Many-to-Many Relationship**
```
One Speciality can have MANY Doctors:

Speciality "Cardiology" has doctors:
- Dr. Smith
- Dr. Johnson
- Dr. Williams

One Doctor can have MANY Specialities:

Dr. Smith specializes in:
- Cardiology
- Internal Medicine
```

### **How Booking Uses Speciality**
```php
// Step 1: Patient selects speciality
$speciality = $specialityRepository->find(1);  // Cardiology

// Step 2: System shows doctors with this speciality
$doctors = $speciality->getDoctors();
// Results:
// - Dr. Smith (Cardiologist)
// - Dr. Johnson (Cardiologist)

// Step 3: Patient picks a doctor and completes booking
```

### **Example: Assign Speciality to Doctor**
```php
$doctor = $doctorRepository->find(1);
$speciality = $specialityRepository->find(2);

// Add speciality to doctor
$doctor->addSpeciality($speciality);
$speciality->addDoctor($doctor);

$entityManager->flush();

// Doctor now shows in Cardiology list
```

---

## 11. DATABASE QUERIES (REPOSITORIES)

### **What is a Repository?**
A Repository is a class that holds **database query methods**.

Instead of writing raw SQL, repositories provide PHP methods:

```php
// Instead of:
$sql = "SELECT * FROM doctor WHERE id = 1";
$result = mysqli_query($connection, $sql);

// You use Repository:
$doctor = $doctorRepository->find(1);
```

### **Common Repository Methods**

#### **Find Single Record**
```php
// By primary key
$doctor = $doctorRepository->find(1);           // Returns Doctor object or null

// By field
$user = $userRepository->findOneBy(['email' => 'john@example.com']);
```

#### **Find Multiple Records**
```php
// All records
$allDoctors = $doctorRepository->findAll();

// With conditions
$doctors = $doctorRepository->findBy(['gender' => 'Male']);

// With sorting
$doctors = $doctorRepository->findBy([], ['name' => 'ASC']);
```

#### **Count Records**
```php
$count = $appointmentRepository->count(['status' => 'pending']);
```

#### **Complex Queries (Query Builder)**
```php
$appointments = $appointmentRepository
    ->createQueryBuilder('a')
    ->where('a.status = :status')
    ->andWhere('a.doctor = :doctor')
    ->setParameter('status', 'pending')
    ->setParameter('doctor', $doctor)
    ->orderBy('a.startTime', 'ASC')
    ->getQuery()
    ->getResult();
```

### **CarePoint Custom Repository Methods**

#### **AppointmentRepository.php**
```php
// Get appointments for a patient
public function findByPatientId(int $patientId): array
{
    return $this->findBy(['patient' => $patientId]);
}

// Get pending appointments for a doctor
public function findPendingByDoctor(Doctor $doctor): array
{
    return $this->findBy([
        'doctor' => $doctor,
        'status' => 'pending'
    ]);
}

// Get upcoming appointments (future and not cancelled)
public function findUpcomingByDoctor(Doctor $doctor): array
{
    return $this->createQueryBuilder('a')
        ->leftJoin('a.timeSlot', 't')
        ->where('a.doctor = :doctor')
        ->andWhere('t.startTime >= :now')
        ->andWhere('a.status NOT IN (:statuses)')
        ->setParameter('doctor', $doctor)
        ->setParameter('now', new \DateTimeImmutable())
        ->setParameter('statuses', ['completed', 'cancelled'])
        ->orderBy('t.startTime', 'ASC')
        ->getQuery()
        ->getResult();
}
```

#### **DoctorRepository.php**
```php
// Find doctors by speciality
public function findBySpeciality(Speciality $speciality): array
{
    return $speciality->getDoctors()->toArray();
}
```

---

## 12. KEY CONCEPTS

### **Primary Key (PK)**
- Unique identifier for each record
- In CarePoint: `id` field (auto-incrementing integer)
- Example: User #1, User #2, User #3

### **Foreign Key (FK)**
- References primary key from another table
- Links related data
- Example: `patient_id` in appointment links to `id` in patient table

### **Cascade Delete**
- When parent record deleted, child records also deleted
- Example: Delete user → Also deletes patient profile

### **Relationships**
- **One-to-One**: User ↔ Patient (one user has max one patient)
- **One-to-Many**: Doctor → Appointments (one doctor, many appointments)
- **Many-to-Many**: Doctor ↔ Specialities (junction table needed)

### **Timestamps**
- Records when data created/updated
- Example: `createdAt` in User entity
- Used for sorting, filtering, auditing

---

## 13. SUMMARY TABLE

| Entity | Purpose | Key Fields | Relationships |
|--------|---------|-----------|----------------|
| **User** | Authentication | email, password, roles | 1-1 Patient/Doctor |
| **Patient** | Patient profile | age, gender | 1-1 User, 1-M Appointment |
| **Doctor** | Doctor profile | description | 1-1 User, 1-M Availability, M-M Speciality |
| **Appointment** | Booking | status, patient, doctor, slot | M-1 Patient/Doctor/Service, 1-1 TimeSlot |
| **Availability** | Working hours | dayOfWeek, startTime, endTime | M-1 Doctor, 1-M TimeSlot |
| **TimeSlot** | 30-min slots | startTime, endTime, isBooked | M-1 Availability, 1-1 Appointment |
| **Service** | Medical service | name, price, description | 1-M Appointment |
| **Speciality** | Doctor category | name, description | M-M Doctor |

---

## END OF PART 2
**Next Step:** Open `COMPLETE_PROJECT_GUIDE_3_AUTHENTICATION_REGISTRATION.md`
