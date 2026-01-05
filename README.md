# 🏥 CarePoint - Medical Appointment Management System

A comprehensive web-based appointment management system built with Symfony 7.3, designed to streamline the scheduling process between patients and doctors.

![Symfony](https://img.shields.io/badge/Symfony-7.3-000000?style=for-the-badge&logo=symfony)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql)

## 📋 Table of Contents

- [Features](#-features)
- [Screenshots](#-screenshots)
- [Tech Stack](#-tech-stack)
- [Installation](#-installation)
- [Usage](#-usage)
- [Admin Access](#-admin-access)
- [Project Structure](#-project-structure)
- [Database Schema](#-database-schema)
- [Security Features](#-security-features)
- [Future Security Enhancements](#-future-security-enhancements)
- [Run Tests](#-run-tests)
- [Troubleshooting](#-troubleshooting)
- [Contributing](#-contributing)
- [Deploy to Production](#-deploy-to-production)


## ✨ Features

### For Patients
- 🔐 **Secure Authentication** - Register and login with email verification
- 📅 **Easy Appointment Booking** - 3-step booking process:
  1. Select medical speciality
  2. Choose doctor
  3. Pick time slot and service
- 📊 **Dashboard** - View appointment statistics (total, upcoming, completed, cancelled)
- 📋 **Appointment Management** - View, filter, and cancel appointments
- 👨‍⚕️ **Doctor Search** - Browse doctors by speciality
- ⚙️ **Profile Management** - Update personal information

### For Doctors
- 📆 **Availability Management** - Set working hours for single or multiple days
- ⏰ **Time Slot Generation** - Automatic 30-minute time slot creation
- 📊 **Dashboard** - Track pending, upcoming, and completed appointments
- ✅ **Appointment Approval** - Approve or reject patient appointment requests
- 👥 **Patient Management** - View patient list and history
- 💊 **Service Management** - Create and manage offered medical services
- 📈 **Statistics** - View appointment metrics and trends

### System Features
- 🎨 **Modern UI** - Clean, responsive design with smooth animations
- 🌙 **Dark Theme** - Eye-friendly dark color scheme
- 📱 **Responsive** - Works perfectly on desktop, tablet, and mobile
- 🔔 **Status Tracking** - Real-time appointment status updates (pending, confirmed, completed, cancelled)
- 🔍 **Search & Filter** - Advanced filtering for appointments and slots
- ⚡ **Performance** - Optimized asset loading with AssetMapper
- 🔒 **Role-based Access** - Separate interfaces for patients and doctors

## 📸 Screenshots

### Patient Dashboard
> *Add screenshot here*
> Shows appointment statistics and quick action cards

### Doctor Dashboard
> *Add screenshot here*
> Displays pending approvals and practice statistics

### Booking Flow - Step 1: Select Speciality
> *Add screenshot here*
> Grid of medical specialities with search functionality

### Booking Flow - Step 2: Choose Doctor
> *Add screenshot here*
> List of available doctors with their information

### Booking Flow - Step 3: Select Time Slot
> *Add screenshot here*
> Calendar view with available time slots

### Doctor Availability Management
> *Add screenshot here*
> Interface for setting working hours and time slots

## 🛠️ Tech Stack

### Backend
- **Framework:** Symfony 7.3.7
- **PHP:** 8.2+
- **Database:** MySQL 8.0
- **ORM:** Doctrine ORM
- **Authentication:** Symfony Security Component

### Frontend
- **Template Engine:** Twig
- **CSS:** Custom CSS with CSS Variables (Design System)
- **JavaScript:** Vanilla JS with Stimulus
- **Asset Management:** Symfony AssetMapper
- **Icons:** Emoji-based (no external dependencies)

### Tools
- **Version Control:** Git & GitHub
- **Web Server:** Symfony CLI / Apache / Nginx
- **Development:** Symfony CLI, Composer

## 🚀 Installation

### Prerequisites
- PHP 8.2 or higher
- Composer
- MySQL 8.0 or higher
- Symfony CLI (recommended)

### Installation Steps

1. **Clone the repository**
   ```bash
   git clone https://github.com/firas005/CarePoint.git
   cd CarePoint
   ```

2. **Install dependencies**
   ```bash
   composer install
   ```

3. **Configure database**
   - Copy `.env` to `.env.local`
   - Update `DATABASE_URL` with your MySQL credentials
   ```env
   DATABASE_URL="mysql://user:password@127.0.0.1:3306/carepoint?serverVersion=8.0"
   ```

4. **Set up the database**

   **Option A: Import Sample Database (Recommended for Testing)**
   ```bash
   # Create empty database
   php bin/console doctrine:database:create
   
   # Import the sample data with pre-populated doctors, patients, and appointments
   mysql -u your_username -p carepoint < "carepoint (4).sql"
   
   # For XAMPP/WAMP users (no password)
   mysql -u root carepoint < "carepoint (4).sql"
   ```
   
   **Option B: Start Fresh with Migrations**
   ```bash
   # Create database and run migrations
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   ```

5. **Start the Symfony server**
   ```bash
   symfony server:start
   # Or use PHP built-in server
   php -S localhost:8000 -t public
   ```

6. **Access the application**
   - Open your browser and navigate to `http://localhost:8000`

## 📖 Usage

### Creating Users

1. **Register as a Patient:**
   - Go to `/register`
   - Fill in your details
   - Select "Patient" role
   - Click "Register"

2. **Register as a Doctor:**
   - Go to `/register`
   - Fill in your details
   - Select "Doctor" role
   - Choose your medical speciality
   - Click "Register"

### Patient Workflow

1. **Login** → Patient Dashboard
2. **Book Appointment:**
   - Click "Book an Appointment"
   - Select speciality → Choose doctor → Pick time slot
   - Select service → Confirm
3. **View Appointments:** Check status (Pending, Confirmed, Completed)
4. **Cancel if needed:** Cancel pending/confirmed appointments

### Doctor Workflow

1. **Login** → Doctor Dashboard
2. **Set Availability:**
   - Go to "Manage Availability"
   - Choose single or multiple days
   - Set start/end times
   - System auto-generates 30-min slots
3. **Manage Appointments:**
   - View pending requests
   - Approve or reject appointments
   - Track upcoming appointments
4. **Manage Services:** Add/edit medical services you offer

### Admin Access

- **Dashboard:** `/admin` shows overview cards (status breakdown, recent users/appointments, 7-day sign-up percentages).
- **Users page:** `/admin/users` read-only list with promote/delete actions (self-delete prevented).
- **Appointments page:** `/admin/appointments` read-only list of latest appointments with status and timing.
- **Roles needed:** `ROLE_ADMIN`.
- **Create/promote admin via CLI:**
  ```bash
  php bin/console app:create-admin admin@example.com MyStrongP@ss First Last
  ```
  Grants `ROLE_ADMIN` (and `ROLE_USER`) to an existing user or creates a new one with the provided credentials.

## 📁 Project Structure

```
CarePoint/
├── assets/                    # Frontend assets
│   ├── app.js                # Main JavaScript entry point
│   ├── styles/
│   │   └── app.css           # Global CSS with design system
│   └── controllers/          # Stimulus controllers
│       └── ...
├── config/                    # Symfony configuration
│   ├── packages/             # Bundle configurations
│   └── routes/               # Route definitions
├── migrations/                # Database migrations
│   └── Version*.php
├── public/                    # Web server document root
│   └── index.php             # Front controller
├── src/
│   ├── Controller/           # Application controllers
│   │   ├── PatientController.php      # Patient CRUD
│   │   ├── DoctorController.php       # Doctor CRUD
│   │   ├── AppointmentController.php  # Appointment CRUD
│   │   ├── AvailabilityController.php # Doctor availability
│   │   ├── TimeSlotController.php     # Time slot management
│   │   ├── ServiceController.php      # Medical services
│   │   └── SpecialityController.php   # Medical specialities
│   ├── Entity/               # Doctrine entities (database models)
│   │   ├── User.php          # Base user entity
│   │   ├── Patient.php       # Patient profile
│   │   ├── Doctor.php        # Doctor profile
│   │   ├── Appointment.php   # Appointment bookings
│   │   ├── Availability.php  # Doctor working hours
│   │   ├── TimeSlot.php      # 30-min appointment slots
│   │   ├── Service.php       # Medical services
│   │   └── Speciality.php    # Medical specialities
│   ├── Form/                 # Symfony forms
│   │   └── ...Type.php
│   └── Repository/           # Doctrine repositories
│       └── ...Repository.php
├── templates/                # Twig templates
│   ├── base.html.twig        # Base layout
│   ├── home/                 # Public landing pages
│   │   ├── index.html.twig   # Homepage hero/CTA/stats
│   │   └── about.html.twig   # About page layout
│   ├── patient/              # Patient views
│   │   ├── dashboard.html.twig
│   │   └── book_appointment/ # 3-step booking flow
│   ├── doctor/               # Doctor views
│   │   ├── dashboard.html.twig
│   │   └── availability.html.twig
│   └── ...
├── composer.json             # PHP dependencies
└── README.md                 # This file
```

See [PROJECT_STRUCTURE.md](PROJECT_STRUCTURE.md) for detailed documentation of each file.

## 🗄️ Database Schema

### Core Entities

- **User** - Base authentication (email, password, roles)
- **Patient** - Patient profile (linked to User)
- **Doctor** - Doctor profile (linked to User + Speciality)
- **Speciality** - Medical specialities (Cardiology, Dermatology, etc.)
- **Service** - Medical services offered by doctors
- **Availability** - Doctor working hours (day, start time, end time)
- **TimeSlot** - 30-minute appointment slots (auto-generated from availability)
- **Appointment** - Bookings (Patient + Doctor + TimeSlot + Service + Status)

### Relationships

```
User (1) ←→ (1) Patient
User (1) ←→ (1) Doctor
Doctor (N) ←→ (1) Speciality
Doctor (N) ←→ (N) Service
Doctor (1) ←→ (N) Availability
Availability (1) ←→ (N) TimeSlot
Appointment (N) ←→ (1) Patient
Appointment (N) ←→ (1) Doctor
Appointment (N) ←→ (1) TimeSlot
Appointment (N) ←→ (1) Service
```

## 🔒 Security Features

### Current Implementation

CarePoint implements multiple security layers as part of the *Développement des Applications Sécurisées* module:

#### 1. **Authentication & Authorization**
- ✅ **Password Hashing:** Automatic password hashing using Symfony's PasswordHasher (bcrypt/argon2)
- ✅ **Role-Based Access Control (RBAC):** Three distinct roles with strict access controls
  - `ROLE_PATIENT` - Access to patient dashboard and booking features
  - `ROLE_DOCTOR` - Access to doctor dashboard and appointment management
  - `ROLE_ADMIN` - Future administrative access
- ✅ **Session Management:** Secure session handling with Symfony Security component
- ✅ **Remember Me:** Optional persistent authentication with secure cookie storage

#### 2. **CSRF Protection**
- ✅ **Form Protection:** All forms protected with CSRF tokens
- ✅ **Stateless Tokens:** CSRF tokens for forms, authentication, and logout
- ✅ **Token Validation:** Automatic token verification on form submissions

#### 3. **Data Validation**
- ✅ **Form Validation:** Symfony Validator component for input validation
- ✅ **Entity Constraints:** Database-level constraints (unique emails, required fields)
- ✅ **Type Safety:** PHP 8.2 strict types for type-safe code

#### 4. **Access Control**
- ✅ **Route Protection:** URL-based access control via `security.yaml`
- ✅ **Controller Guards:** `#[IsGranted('ROLE_X')]` attributes on sensitive actions
- ✅ **Ownership Verification:** Users can only access their own appointments/data

## 🛡️ Future Security Enhancements

As part of ongoing development in the *Développement des Applications Sécurisées* module, the following security features are planned:

### Phase 1: Advanced Authentication
- 🔜 **Two-Factor Authentication (2FA):**
  - Email-based OTP verification
  - Authenticator app support (TOTP)
  - SMS verification for critical actions
- 🔜 **Account Security:**
  - Login attempt rate limiting
  - Account lockout after failed attempts
  - Password strength requirements
  - Password reset with secure tokens
  - Email verification for new accounts

### Phase 2: Data Security
- 🔜 **Encryption:**
  - End-to-end encryption for sensitive medical data
  - Database field encryption for patient information
  - Secure storage of medical records
- 🔜 **GDPR Compliance:**
  - Data anonymization features
  - Right to be forgotten implementation
  - Data export functionality
  - Privacy policy and consent management

### Phase 3: API Security
- 🔜 **API Authentication:**
  - JWT (JSON Web Tokens) for API access
  - OAuth2 integration for third-party services
  - API rate limiting
  - API key management
- 🔜 **Security Headers:**
  - Content Security Policy (CSP)
  - X-Frame-Options
  - Strict-Transport-Security (HSTS)
  - X-Content-Type-Options

### Phase 4: Monitoring & Auditing
- 🔜 **Security Logging:**
  - Audit trail for all critical actions
  - Login/logout tracking
  - Failed authentication attempts logging
  - Data modification history
- 🔜 **Intrusion Detection:**
  - Suspicious activity monitoring
  - Automated alerts for security events
  - IP-based access control
  - Brute-force attack prevention

### Phase 5: Application Security
- 🔜 **Input Sanitization:**
  - XSS (Cross-Site Scripting) prevention
  - SQL Injection protection (via Doctrine ORM)
  - HTML purification for user inputs
  - File upload validation and scanning
- 🔜 **Secure Communication:**
  - HTTPS enforcement in production
  - Secure cookie flags (HttpOnly, Secure, SameSite)
  - TLS/SSL certificate management

### Phase 6: Medical Data Compliance
- 🔜 **HIPAA Compliance** (if applicable):
  - Patient data access logging
  - Secure messaging between patients and doctors
  - Medical record encryption
  - Access control auditing
- 🔜 **Data Retention Policies:**
  - Automated data cleanup
  - Secure deletion of expired data
  - Backup and recovery procedures

### Development Timeline
These security features will be implemented progressively throughout the semester as part of the secure application development curriculum, with each phase building upon the previous security foundation.

## ✅ Run Tests

```bash
php bin/phpunit
```

Common options:
- `--filter MyTest` to run a single test
- `--stop-on-failure` to exit on first failure

## 🛟 Troubleshooting

- **Cache issues**: `php bin/console cache:clear` then reload.
- **Migrations out of sync**: `php bin/console doctrine:migrations:migrate` (or `diff` then `migrate`).
- **Missing env vars**: copy `.env` → `.env.local` and set `DATABASE_URL`.
- **Assets not updating**: ensure CSS is loaded via `<link rel="stylesheet" href="{{ asset('styles/app.css') }}">`; clear browser cache.
- **Login redirects unexpectedly**: verify roles in `security.yaml` and user roles in DB (`ROLE_DOCTOR`, `ROLE_PATIENT`).

## 🚢 Deploy to Production

Minimal checklist for a safe release:

1) **Set env vars**: copy `.env` → `.env.local` and set `APP_ENV=prod`, `APP_DEBUG=0`, and correct `DATABASE_URL`.
2) **Install prod deps**: `composer install --no-dev --optimize-autoloader`.
3) **Migrate DB**: `php bin/console doctrine:migrations:migrate --no-interaction --env=prod`.
4) **Build assets**: if using AssetMapper, run `php bin/console asset-map:compile --env=prod`; otherwise run your chosen build step.
5) **Warm cache**: `php bin/console cache:clear --env=prod` then `php bin/console cache:warmup --env=prod`.
6) **File permissions**: ensure web server can write to `var/cache` and `var/log`.
7) **Web server docroot**: point Nginx/Apache to `public/`.
8) **Health check**: hit `/` and `/login` after deploy; verify a sample DB query via `php bin/console doctrine:query:sql "SELECT 1"`.

## 🤝 Contributing

Contributions are welcome! Please follow these steps:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request



## 👨‍💻 Author

**Mohamed Firas Ben Hmida**  
<br>
**Rym Ben Attia**  
<br>
**Kawther Ben Salah**  
<br>
**Houssem Eddine Ben Chaabene**
## 🙏 Acknowledgments

- Symfony framework and community
- All contributors and testers
- Medical professionals for domain insights

---


