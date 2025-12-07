# 📂 CarePoint Project Structure

This document explains the purpose of each essential file and directory in the CarePoint project.

## 📁 Root Files

### `compose.yaml` & `compose.override.yaml`
**Purpose:** Docker Compose configuration files
- `compose.yaml` - Main Docker services (MySQL database, PHP container)
- `compose.override.yaml` - Local development overrides (port mappings, volumes)
- **When to use:** Run `docker-compose up -d` to start the application in containers

### `composer.json`
**Purpose:** PHP dependency management
- Lists all PHP packages required (Symfony bundles, Doctrine, Twig, etc.)
- Defines autoloading rules (PSR-4 for `App\` namespace)
- Scripts for testing, linting, and deployment
- **When to modify:** Adding new PHP packages via `composer require`

### `importmap.php`
**Purpose:** AssetMapper JavaScript dependency configuration
- Maps JavaScript packages for Stimulus and Turbo
- Manages frontend dependencies without Node.js/npm
- **When to modify:** Adding new JavaScript libraries

### `phpunit.dist.xml`
**Purpose:** PHPUnit testing configuration
- Defines test suite locations (`tests/` directory)
- Sets PHP environment variables for testing
- **When to use:** Run tests with `php bin/phpunit`

---

## 📁 `assets/` - Frontend Assets

### `assets/app.js`
**Purpose:** Main JavaScript entry point
- Imports Stimulus bootstrap for interactive controllers
- Loaded in every page via `base.html.twig`
- **Note:** CSS is loaded directly via `<link>` tag, not imported here

### `assets/styles/app.css`
**Purpose:** Global CSS design system (608 lines)
- **Lines 6-49:** CSS Variables (colors, spacing, shadows, border radius)
- **Lines 54-95:** Base styles (body, links, headings)
- **Lines 100-132:** Layout components (`.card`, `.page`, `.grid-2`)
- **Lines 137-176:** Form elements (inputs, selects, textareas)
- **Lines 181-260:** Button system (`.btn.primary`, `.btn.secondary`, `.btn-logout`)
- **Lines 265-350:** UI components (`.pill`, `.alert`, `.role-box`, tables)
- **Lines 395-527:** Dashboard components (`.stat-card`, `.action-card`, `.dashboard-header`)
- **Lines 532-555:** Animations (slideDown, slideUp, fadeIn)
- **Lines 560-608:** Responsive breakpoints (mobile/tablet)
- **When to modify:** Changing colors, spacing, adding new reusable components

### `assets/controllers/`
**Purpose:** Stimulus JavaScript controllers
- **`hello_controller.js`** - Example Stimulus controller (can be removed)
- **`csrf_protection_controller.js`** - CSRF token handling for forms
- **controllers.json** - Maps Stimulus controllers to HTML elements

---

## 📁 `bin/` - Executable Scripts

### `bin/console`
**Purpose:** Symfony command-line interface
- **Usage:** `php bin/console [command]`
- **Common commands:**
  - `doctrine:migrations:migrate` - Run database migrations
  - `cache:clear` - Clear application cache
  - `debug:router` - List all routes
  - `make:entity` - Generate new entity

### `bin/phpunit`
**Purpose:** PHPUnit test runner
- **Usage:** `php bin/phpunit`
- Runs all tests in `tests/` directory

---

## 📁 `config/` - Application Configuration

### `config/bundles.php`
**Purpose:** Registers all Symfony bundles
- Auto-generated when installing packages
- Each bundle provides features (Doctrine for database, Twig for templates, etc.)

### `config/services.yaml`
**Purpose:** Dependency injection configuration
- Autowiring enabled (automatic service injection)
- Auto-configuration for controllers, commands, event subscribers
- Defines service container settings

### `config/routes.yaml`
**Purpose:** Main routing configuration
- Imports route annotations from controllers
- Defines global route prefixes

### `config/packages/`
**Purpose:** Bundle-specific configurations

#### `doctrine.yaml`
- Database connection settings (URL from `.env`)
- ORM mapping configuration (annotations)
- Naming strategy (underscored table/column names)

#### `security.yaml`
- **Critical file** for authentication and authorization
- Password hashing algorithm (auto)
- Firewall rules (main firewall requires authentication)
- Access control:
  - `/patient/*` - Requires `ROLE_PATIENT`
  - `/doctor/*` - Requires `ROLE_DOCTOR`
- Login/logout routes

#### `framework.yaml`
- Session handling (cookies)
- CSRF protection
- Form configuration
- HTTP client settings

#### `twig.yaml`
- Template paths
- Global variables available in all templates
- Form themes

#### `asset_mapper.yaml`
- Asset management configuration
- Maps `assets/` directory to public URLs
- Excluded patterns (unused CSS files)

#### `messenger.yaml`
- Async message handling (not heavily used in this project)

#### `monolog.yaml`
- Logging configuration
- Log levels (debug/info/error)
- Log file locations (`var/log/`)

---

## 📁 `migrations/` - Database Migrations

### `Version20251120204042.php` (example)
**Purpose:** Database schema changes
- Generated with `php bin/console make:migration`
- Contains SQL to create/alter tables
- **Run with:** `php bin/console doctrine:migrations:migrate`
- **Never edit manually** - generate new migrations instead

---

## 📁 `public/` - Web Root

### `public/index.php`
**Purpose:** Front controller (entry point)
- All HTTP requests go through this file
- Loads Symfony kernel
- **Never modify** unless you know what you're doing

---

## 📁 `src/` - Application Source Code

### `src/Kernel.php`
**Purpose:** Symfony kernel initialization
- Loads bundles
- Configures container
- **Auto-generated** - rarely needs changes

---

## 📁 `src/Controller/` - Request Handlers

### **Patient Controllers**

#### `PatientController.php`
**Purpose:** Patient profile management (CRUD)
- **Routes:**
  - `GET /patient` - List all patients (admin view)
  - `GET /patient/new` - Create patient form
  - `POST /patient/new` - Save new patient
  - `GET /patient/{id}` - View patient details
  - `GET /patient/{id}/edit` - Edit patient form
  - `POST /patient/{id}/edit` - Update patient
  - `POST /patient/{id}` - Delete patient
- **Key Method:** `dashboard()` - Displays patient dashboard with appointment stats
  - Calculates total, upcoming, completed, cancelled appointments
  - Passes data to `patient/dashboard.html.twig`

### **Doctor Controllers**

#### `DoctorController.php`
**Purpose:** Doctor profile management (CRUD)
- **Routes:** Same pattern as `PatientController`
- **Key Method:** `dashboard()` - Displays doctor dashboard
  - Counts pending appointments (requiring approval)
  - Shows today's appointments
  - Calculates upcoming and completed appointments
  - Passes stats to `doctor/dashboard.html.twig`

#### `AvailabilityController.php`
**Purpose:** Doctor working hours management
- **Routes:**
  - `GET /availability` - List all availabilities
  - `GET /availability/new` - Create availability form
  - `POST /availability/new` - Save availability
  - `GET /availability/{id}/edit` - Edit availability
  - `DELETE /availability/{id}` - Delete availability
- **Key Logic:** When doctor sets availability (e.g., Monday 9:00-17:00), system auto-generates 30-minute time slots

#### `TimeSlotController.php`
**Purpose:** Time slot management
- **Routes:** CRUD for time slots
- **Auto-generated** from availability
- Each slot is 30 minutes (e.g., 9:00-9:30, 9:30-10:00)
- **Status:** Free, Booked, Cancelled

### **Appointment Controllers**

#### `AppointmentController.php`
**Purpose:** Appointment booking and management
- **Routes:**
  - `GET /appointment` - List all appointments
  - `GET /appointment/new` - Create appointment (direct booking)
  - **Patient Booking Flow (3 steps):**
    - `GET /patient/book-appointment/step1` - Select speciality
    - `GET /patient/book-appointment/step2/{specialityId}` - Choose doctor
    - `GET /patient/book-appointment/step3/{doctorId}` - Pick time slot
    - `POST /patient/book-appointment/confirm` - Confirm booking
  - **Doctor Actions:**
    - `POST /appointment/{id}/approve` - Approve pending appointment
    - `POST /appointment/{id}/reject` - Reject pending appointment
- **Appointment Status Flow:**
  1. Patient books → Status: `pending`
  2. Doctor approves → Status: `confirmed`
  3. Appointment happens → Status: `completed`
  4. Patient cancels → Status: `cancelled`

### **Service & Speciality Controllers**

#### `ServiceController.php`
**Purpose:** Medical service management
- Doctor creates services they offer (e.g., "General Consultation", "Blood Test")
- Used during appointment booking

#### `SpecialityController.php`
**Purpose:** Medical speciality management (CRUD)
- Defines doctor categories (Cardiology, Dermatology, Neurology, etc.)
- Used in booking flow Step 1

---

## 📁 `src/Entity/` - Database Models

### **User Entities**

#### `User.php`
**Purpose:** Base authentication entity
- **Fields:**
  - `email` (unique)
  - `password` (hashed)
  - `roles` (array: `ROLE_PATIENT` or `ROLE_DOCTOR`)
  - `firstName`, `lastName`
- **Relationships:**
  - OneToOne with `Patient` (if user is a patient)
  - OneToOne with `Doctor` (if user is a doctor)

#### `Patient.php`
**Purpose:** Patient profile data
- **Fields:**
  - `phoneNumber`
  - `address`
  - `dateOfBirth`
- **Relationships:**
  - OneToOne with `User` (stores authentication data)
  - OneToMany with `Appointment` (patient's bookings)

#### `Doctor.php`
**Purpose:** Doctor profile data
- **Fields:**
  - `phoneNumber`
  - `qualifications`
  - `experience` (years)
- **Relationships:**
  - OneToOne with `User`
  - ManyToOne with `Speciality` (doctor's field)
  - ManyToMany with `Service` (services offered)
  - OneToMany with `Availability` (working hours)
  - OneToMany with `Appointment` (doctor's appointments)

### **Medical Entities**

#### `Speciality.php`
**Purpose:** Medical field categorization
- **Fields:**
  - `name` (e.g., "Cardiology")
  - `description`
- **Relationships:**
  - OneToMany with `Doctor` (doctors in this speciality)

#### `Service.php`
**Purpose:** Medical services offered
- **Fields:**
  - `name` (e.g., "General Consultation")
  - `description`
  - `duration` (minutes)
  - `price`
- **Relationships:**
  - ManyToMany with `Doctor` (which doctors offer this)
  - OneToMany with `Appointment` (bookings for this service)

### **Scheduling Entities**

#### `Availability.php`
**Purpose:** Doctor working hours
- **Fields:**
  - `dayOfWeek` (Monday-Sunday)
  - `startTime` (e.g., 09:00)
  - `endTime` (e.g., 17:00)
- **Relationships:**
  - ManyToOne with `Doctor`
  - OneToMany with `TimeSlot` (auto-generated slots)

#### `TimeSlot.php`
**Purpose:** 30-minute appointment slots
- **Fields:**
  - `startTime` (e.g., 2025-01-15 09:00:00)
  - `endTime` (e.g., 2025-01-15 09:30:00)
  - `status` (free, booked, cancelled)
- **Relationships:**
  - ManyToOne with `Availability` (which working period)
  - OneToOne with `Appointment` (booking for this slot)

#### `Appointment.php`
**Purpose:** Patient-Doctor booking
- **Fields:**
  - `appointmentDate` (date of appointment)
  - `status` (pending, confirmed, completed, cancelled)
  - `notes` (patient's reason for visit)
- **Relationships:**
  - ManyToOne with `Patient` (who booked)
  - ManyToOne with `Doctor` (who sees patient)
  - OneToOne with `TimeSlot` (which time)
  - ManyToOne with `Service` (what service)

---

## 📁 `src/Form/` - Symfony Forms

### Purpose of Form Types
Form types define form fields, validation, and rendering for create/edit pages.

### Key Form Files

#### `DoctorType.php`
- Fields: firstName, lastName, email, password, speciality, phoneNumber, qualifications, experience
- **Important:** Uses `choice_label: 'name'` for speciality dropdown

#### `AppointmentType.php`
- Fields: patient, doctor, timeSlot, service, notes
- Used in appointment booking forms

#### `AvailabilityType.php`
- Fields: dayOfWeek, startTime, endTime
- Used when doctor sets working hours

---

## 📁 `src/Repository/` - Database Queries

### Purpose
Repositories contain custom database queries using Doctrine Query Builder.

### Key Repositories

#### `AppointmentRepository.php`
- **Custom queries:**
  - `findUpcomingAppointments()` - Appointments in the future
  - `findPendingAppointments()` - Status = pending
  - `countByStatus()` - Statistics for dashboard

#### `TimeSlotRepository.php`
- **Custom queries:**
  - `findAvailableSlots($doctorId, $date)` - Free slots for booking
  - `findByDoctor($doctorId)` - All slots for a doctor

#### `DoctorRepository.php`
- **Custom queries:**
  - `findBySpeciality($specialityId)` - Doctors in a medical field

---

## 📁 `templates/` - Twig Views

### `base.html.twig`
**Purpose:** Master layout template
- **Contains:**
  - `<head>` with CSS link: `<link rel="stylesheet" href="{{ asset('styles/app.css') }}">`
  - `<body>` with `{% block body %}` for content
  - JavaScript imports
- **All other templates extend this**

### `templates/home/`

#### `index.html.twig`
**Purpose:** Public landing page
- Hero with login/sign-up CTAs, About link, inline CarePoint logo
- Stats row for services, patients, reviews
- Services strip with concise cards and CTA copy

#### `about.html.twig`
**Purpose:** Public About page
- Leads with "Why CarePoint" value props
- Highlights services grid and process steps

### `templates/patient/`

#### `dashboard.html.twig`
**Purpose:** Patient homepage after login
- **Displays:**
  - Welcome message with first name
  - 4 stat cards: Total, Upcoming, Completed, Cancelled appointments
  - Quick action cards: Book Appointment, View Appointments, Manage Profile
- **Layout:** Uses `.dashboard-header` with inline flex styles to position logout button on right

#### `book_appointment/step1_speciality.html.twig`
**Purpose:** Booking flow - Select medical field
- Lists all specialities in cards
- Clicking a card goes to Step 2

#### `book_appointment/step2_doctor.html.twig`
**Purpose:** Booking flow - Choose doctor
- Shows doctors in selected speciality
- Displays qualifications and experience
- Clicking "Select" goes to Step 3

#### `book_appointment/step3_time_slot.html.twig`
**Purpose:** Booking flow - Pick time and service
- Date filter buttons (Today, Tomorrow, Next 7 Days)
- Time slot grid (free slots shown in green)
- Service dropdown
- Notes textarea
- "Confirm Appointment" button

### `templates/doctor/`

#### `dashboard.html.twig`
**Purpose:** Doctor homepage after login
- **Displays:**
  - Welcome message
  - 4 stat cards: Pending Approvals, Today's Appointments, Upcoming, Completed
  - Quick action cards: Manage Availability, View Appointments, Approve Requests, Manage Services
- **Same layout** as patient dashboard with inline flex styles

#### `availability.html.twig`
**Purpose:** Set working hours
- Form to choose single or multiple days
- Start time and end time pickers
- "Generate Time Slots" button

---

## 📁 `tests/` - Automated Tests

### `bootstrap.php`
**Purpose:** Test suite initialization
- Loads Composer autoloader
- Clears test cache
- **Run tests with:** `php bin/phpunit`

---

## 📁 `var/` - Runtime Files (Auto-generated)

### `var/cache/`
**Purpose:** Compiled configuration and templates
- **Clear with:** `php bin/console cache:clear`
- Automatically recreated

### `var/log/`
**Purpose:** Application logs
- `dev.log` - Development environment logs
- `prod.log` - Production logs

---

## 📁 `vendor/` - PHP Dependencies

### **Auto-generated by Composer**
- Contains all installed PHP packages (Symfony, Doctrine, Twig, etc.)
- **Never edit files here**
- **Never commit to Git** (included in `.gitignore`)
- Recreate with `composer install`

---

## 🔑 Key Files Not in Repository (Local Only)

### `.env.local`
**Purpose:** Local environment variables
- Database credentials (overrides `.env`)
- APP_ENV (dev/prod)
- APP_SECRET (encryption key)
- **Never commit** (contains secrets)

---

## 🎯 Most Important Files to Understand

### For Frontend Changes:
1. `assets/styles/app.css` - All styling
2. `templates/base.html.twig` - Master layout
3. `templates/patient/dashboard.html.twig` - Patient UI
4. `templates/doctor/dashboard.html.twig` - Doctor UI

### For Backend Logic:
1. `src/Entity/Appointment.php` - Booking data model
2. `src/Controller/AppointmentController.php` - Booking logic
3. `config/packages/security.yaml` - Authentication rules

### For Database:
1. `config/packages/doctrine.yaml` - Connection settings
2. `migrations/` - Schema changes
3. `src/Entity/` - All data models

---

## 📝 Common Development Tasks

### Add a New Entity
```bash
php bin/console make:entity
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### Add a New Controller
```bash
php bin/console make:controller
```

### Clear Cache
```bash
php bin/console cache:clear
```

### View Routes
```bash
php bin/console debug:router
```

### Run Tests
```bash
php bin/phpunit
```

---

**This structure follows Symfony best practices and MVC architecture.**
