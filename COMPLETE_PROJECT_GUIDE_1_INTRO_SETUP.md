# 🏥 CAREPOINT - COMPLETE PROJECT DOCUMENTATION
## PART 1: INTRODUCTION & SETUP GUIDE

---

## TABLE OF CONTENTS
1. **Project Overview**
2. **What is CarePoint?**
3. **Technology Stack**
4. **Installation & Setup**
5. **Project Structure**
6. **Running the Application**

---

## 1. PROJECT OVERVIEW

### 🎯 WHAT IS CAREPOINT?
CarePoint is a **Medical Appointment Management System** built with **Symfony 7.3** and **MySQL**. It allows:

- **Patients**: Register, browse doctors by speciality, book appointments, manage bookings
- **Doctors**: Register, set availability (working hours), manage appointments, approve/reject bookings
- **Admins**: Manage medical specialities and services

### 🌟 KEY FEATURES
- Multi-step appointment booking flow (5 steps)
- Doctor availability scheduling (weekly basis)
- Appointment status tracking (pending → confirmed → completed)
- Role-based access control (Patient, Doctor, Admin)
- Real-time time slot generation (30-minute intervals)
- Secure authentication with session-based login

---

## 2. TECHNOLOGY STACK EXPLAINED

### **Backend**
```
Symfony 7.3
├── Twig (Template Engine)
├── Doctrine ORM (Database)
├── Security Component (Authentication)
└── Forms (Data Binding)
```

### **Database**
```
MySQL
├── Storage: Tables (user, doctor, patient, appointment, etc.)
├── Relationships: Foreign Keys, Many-to-Many
└── Migrations: Doctrine handles schema changes
```

### **Frontend**
```
HTML/CSS/JavaScript
├── Twig Templates (Dynamic HTML)
├── Bootstrap/Custom CSS (Styling)
└── Vanilla JS (Interactivity)
```

### **PHP Concepts Used**
- **OOP**: Classes, inheritance, interfaces
- **PDO/Doctrine**: Database abstraction
- **Sessions**: Store user login state
- **Hashing**: Secure password storage (bcrypt)
- **Namespaces**: Organize code

---

## 3. INSTALLATION & SETUP

### **STEP 1: Prerequisites**
Before starting, ensure you have:
```
✓ PHP 8.1+ (Symfony 7 requirement)
✓ MySQL 5.7+ or MariaDB
✓ Composer (PHP package manager)
✓ Symfony CLI (optional but helpful)
```

**Check PHP Version:**
```bash
php --version
```

**Check MySQL Version:**
```bash
mysql --version
```

**Check Composer:**
```bash
composer --version
```

---

### **STEP 2: Clone/Download the Project**
If you have a Git repository:
```bash
git clone https://github.com/your-repo/carepoint.git
cd carepoint
```

Or if you have a ZIP file:
```
1. Extract the ZIP
2. Open terminal in the extracted folder
3. cd CarePoint
```

---

### **STEP 3: Install Dependencies**
All PHP packages are listed in `composer.json`. Install them:
```bash
composer install
```

**What this does:**
- Downloads all libraries from `composer.json`
- Creates `vendor/` folder with dependencies
- Updates `composer.lock` (lock file for exact versions)

---

### **STEP 4: Configure Environment**

**Create `.env.local` file** (for local overrides - never committed):
```bash
cp .env .env.local
```

**Edit `.env.local` with your database credentials:**
```dotenv
APP_ENV=dev
APP_SECRET=any_random_string_here
DATABASE_URL="mysql://root:PASSWORD@127.0.0.1:3306/carepoint"
```

**Explanation:**
- `APP_ENV=dev` → Development mode (shows errors)
- `APP_SECRET` → Encryption key for sessions
- `DATABASE_URL` → Where MySQL is running + database name
  - Format: `mysql://USERNAME:PASSWORD@HOST:PORT/DATABASE`
  - `root` = default MySQL user
  - `PASSWORD` = your MySQL password (empty if no password)
  - `127.0.0.1` = localhost (your computer)
  - `carepoint` = database name (create it or Doctrine will)

---

### **STEP 5: Create Database**
```bash
php bin/console doctrine:database:create
```

**What this does:**
- Creates `carepoint` database in MySQL
- Reads `DATABASE_URL` from `.env.local`

---

### **STEP 6: Run Database Migrations**
```bash
php bin/console doctrine:migrations:migrate
```

**What this does:**
- Creates all database tables (users, doctors, patients, appointments, etc.)
- Runs all migration files in `migrations/` folder
- Sets up relationships and constraints

**Expected Output:**
```
 1/1 Version202410281020.php
 [notice] finished in 145ms, used 20M memory
```

---

### **STEP 7: Load Sample Data (Optional)**
If you have a `carepoint.sql` file with sample data:
```bash
mysql -u root carepoint < carepoint.sql
```

This loads pre-populated doctors, patients, services, specialities for testing.

---

### **STEP 8: Start the Development Server**
```bash
symfony server:start
```

Or if you don't have Symfony CLI:
```bash
php -S localhost:8000 -t public
```

**Expected Output:**
```
[OK] Server running on http://127.0.0.1:8000
     Listening on the following addresses:
     - http://127.0.0.1:8000
```

**Access the application:**
- Open browser → `http://localhost:8000`
- You should see the CarePoint homepage

---

## 4. PROJECT STRUCTURE (File & Folder Layout)

```
CarePoint/
│
├── 📁 bin/
│   └── console                    # Command-line tool (run: php bin/console)
│
├── 📁 config/
│   ├── bundles.php               # Symfony bundle registration
│   ├── services.yaml             # Dependency injection config
│   ├── routes.yaml               # Route loading config
│   └── 📁 packages/              # Bundle-specific configs
│       ├── doctrine.yaml         # Database connection
│       ├── security.yaml         # Authentication rules (IMPORTANT!)
│       ├── framework.yaml        # Twig, sessions, forms
│       └── ...
│
├── 📁 migrations/
│   └── Version*.php              # Database schema changes
│
├── 📁 public/
│   ├── index.php                 # Front controller (entry point)
│   └── css/, js/, images/        # Static assets
│
├── 📁 src/
│   ├── 📁 Controller/            # Request handlers (routes logic)
│   │   ├── PatientController.php
│   │   ├── DoctorController.php
│   │   ├── AppointmentController.php
│   │   ├── RegistrationController.php
│   │   ├── 📁 Patient/           # Patient-specific routes
│   │   │   └── AppointmentController.php
│   │   ├── 📁 Doctor/            # Doctor-specific routes
│   │   │   ├── AppointmentController.php
│   │   │   └── AvailabilityController.php
│   │   └── ...
│   │
│   ├── 📁 Entity/                # Database models (ORM)
│   │   ├── User.php              # Base user (email, password, roles)
│   │   ├── Patient.php           # Patient profile (age, gender)
│   │   ├── Doctor.php            # Doctor profile (description, specialities)
│   │   ├── Appointment.php       # Appointment booking
│   │   ├── Availability.php      # Doctor working hours
│   │   ├── TimeSlot.php          # 30-minute appointment slots
│   │   ├── Service.php           # Medical services (e.g., consultation)
│   │   ├── Speciality.php        # Doctor categories (e.g., cardiology)
│   │   └── ...
│   │
│   ├── 📁 Form/                  # Symfony form types (data binding)
│   │   ├── PatientType.php
│   │   ├── DoctorType.php
│   │   └── ...
│   │
│   ├── 📁 Repository/            # Database queries (Doctrine)
│   │   ├── UserRepository.php    # Custom queries for User
│   │   ├── AppointmentRepository.php
│   │   └── ...
│   │
│   ├── 📁 Service/               # Business logic (reusable)
│   │   ├── AppointmentService.php     # Booking, cancelling logic
│   │   ├── AvailabilityService.php    # Working hours logic
│   │   ├── TimeSlotService.php        # Slot management
│   │   └── ...
│   │
│   └── 📁 Security/              # Authentication logic
│       ├── AppCustomAuthenticator.php
│       └── ...
│
├── 📁 templates/                 # Twig templates (HTML views)
│   ├── base.html.twig            # Master layout (header, footer)
│   ├── 📁 patient/               # Patient pages
│   │   ├── dashboard.html.twig   # Patient dashboard
│   │   ├── my_appointments.html.twig
│   │   ├── 📁 book_appointment/  # Multi-step booking
│   │   │   ├── step1_speciality.html.twig
│   │   │   ├── step2_doctor.html.twig
│   │   │   ├── step3_time_slot.html.twig
│   │   │   └── step4_confirm.html.twig
│   │   └── ...
│   │
│   ├── 📁 doctor/                # Doctor pages
│   │   ├── dashboard.html.twig
│   │   ├── availability.html.twig
│   │   ├── appointments.html.twig
│   │   └── ...
│   │
│   ├── 📁 registration/          # Registration pages
│   │   ├── register.html.twig
│   │   └── ...
│   │
│   └── ...
│
├── 📁 assets/
│   ├── app.js                    # Main JavaScript
│   ├── 📁 styles/
│   │   └── app.css               # All CSS (styling)
│   └── 📁 controllers/           # Stimulus JS controllers
│
├── 📁 var/                       # Auto-generated (cache, logs)
│   ├── cache/
│   └── log/
│
├── 📁 vendor/                    # PHP libraries (composer install)
│
├── .env                          # Environment variables (default)
├── .env.local                    # Environment variables (local override)
├── .env.test                     # Environment variables (test)
├── .gitignore                    # Files Git ignores
├── composer.json                 # PHP dependencies list
├── composer.lock                 # PHP dependencies lock file
│
└── 📁 migrations/
    └── Version*.php              # Database schema versions

```

---

## 5. UNDERSTANDING MVC ARCHITECTURE

CarePoint follows **Model-View-Controller (MVC)** pattern:

### **MODEL** (Database & Logic)
Located in: `src/Entity/` + `src/Service/` + `src/Repository/`

**Entities (Models):**
- `User.php` - Authentication data
- `Patient.php` - Patient profile
- `Doctor.php` - Doctor profile
- `Appointment.php` - Bookings
- `TimeSlot.php` - 30-min slots
- `Availability.php` - Working hours
- `Service.php` - Medical services
- `Speciality.php` - Doctor categories

**Repositories (Database Access):**
- Custom methods to query database (e.g., find doctor by ID)
- Example: `AppointmentRepository::findByPatientId()`

**Services (Business Logic):**
- Reusable logic not in controllers
- Example: `AppointmentService::bookAppointment()`

---

### **VIEW** (HTML & Display)
Located in: `templates/` folder

**Twig Templates:**
- HTML files with dynamic content
- Example: `templates/patient/dashboard.html.twig`
- Uses `{{ variable }}` to display data from controller
- Uses `{% if condition %}...{% endif %}` for logic

---

### **CONTROLLER** (Request Handler)
Located in: `src/Controller/` folder

**Controllers:**
- Receive HTTP requests (GET, POST, etc.)
- Call Services/Repositories to get data
- Return Views (rendered templates) or redirects
- Example: `PatientController::dashboard()`

---

## 6. HTTP REQUEST FLOW (How a Request Works)

```
1. User visits: http://localhost:8000/patient
                ↓
2. Symfony router matches URL to route (defined in Controller with #[Route])
                ↓
3. Correct Controller method is called (e.g., PatientController::dashboard())
                ↓
4. Controller:
   - Gets current user from session
   - Calls Repository to fetch data from database
   - Passes data to Service for processing
   - Returns rendered template with variables
                ↓
5. Twig renders HTML:
   - Receives variables from controller
   - Generates final HTML
   - Browser displays the page
                ↓
6. User sees the page with data
```

---

## 7. RUNNING THE APPLICATION - COMMANDS REFERENCE

### **Development**
```bash
# Start development server
symfony server:start

# Or without Symfony CLI:
php -S localhost:8000 -t public

# View all available routes
php bin/console debug:router

# View specific route
php bin/console debug:router app_patient_dashboard
```

### **Database Operations**
```bash
# Create database
php bin/console doctrine:database:create

# Drop database (WARNING: deletes data!)
php bin/console doctrine:database:drop --force

# Run migrations
php bin/console doctrine:migrations:migrate

# Create new migration
php bin/console doctrine:migrations:generate

# View migration status
php bin/console doctrine:migrations:status
```

### **Cache & Debug**
```bash
# Clear cache
php bin/console cache:clear

# Show Symfony info
php bin/console about

# Run tests
php bin/phpunit
```

---

## 8. KEY CONCEPTS FOR BEGINNERS

### **Sessions**
- Server-side storage for logged-in user
- Persists across requests
- Stores: `user_id`, `roles`, etc.
- Secured with session ID in cookie

### **Authentication**
- Process of verifying user identity
- In CarePoint: email + password
- Uses custom authenticator: `AppCustomAuthenticator.php`

### **Authorization**
- Checking if authenticated user has permission
- In CarePoint: Role-based (ROLE_PATIENT, ROLE_DOCTOR)
- Configured in: `config/packages/security.yaml`

### **CSRF Protection**
- Security feature to prevent cross-site attacks
- Tokens in forms ensure requests come from your site
- Symfony handles automatically for form types

### **Entity Relationships**
- **One-to-One**: User ↔ Patient (one user = one patient)
- **One-to-Many**: Doctor → Appointments (one doctor, many appointments)
- **Many-to-Many**: Doctor ↔ Specialities (doctors have many specialities)

---

## 9. FIRST TEST: IS IT WORKING?

1. **Start server:**
   ```bash
   symfony server:start
   ```

2. **Open browser:**
   ```
   http://localhost:8000
   ```

3. **You should see:**
   - CarePoint homepage
   - Navigation menu (Login, Register)
   - Hero section with "Book an Appointment" CTA

4. **Test registration:**
   - Click "Register"
   - Fill form (email, password, name)
   - Select role (Patient or Doctor)
   - Complete profile
   - You're now logged in!

---

## 10. TROUBLESHOOTING

### **Error: "SQLSTATE[HY000]: General error: 1030"**
- Database doesn't exist
- **Fix:** `php bin/console doctrine:database:create`

### **Error: "Table doesn't exist"**
- Migrations haven't run
- **Fix:** `php bin/console doctrine:migrations:migrate`

### **Error: "Class not found"**
- Composer dependencies missing
- **Fix:** `composer install`

### **Error: "Port 8000 already in use"**
- Another process using port 8000
- **Fix:** `symfony server:start -p 8001` (use port 8001)

### **Error: "CSRF token invalid"**
- Session expired or token mismatch
- **Fix:** Clear cookies, log out, log in again

---

## 11. WHAT'S NEXT?
Read **PART 2: DATABASE SCHEMA & ENTITIES** to understand:
- All database tables
- Entity relationships
- Field types and validations
- How data is organized

---

## END OF PART 1
**Next Step:** Open `COMPLETE_PROJECT_GUIDE_2_DATABASE_ENTITIES.md`
