# CarePoint Project Setup Guide

## Project Overview

CarePoint is a comprehensive web-based medical appointment management system built with **Symfony 7.3** and **MySQL 8.0**. It streamlines the scheduling process between patients and doctors with a modern, responsive interface.

### Technology Stack
- **Backend:** Symfony 7.3.7
- **Language:** PHP 8.2+
- **Database:** MySQL 8.0
- **ORM:** Doctrine ORM
- **Frontend:** Twig, CSS, Vanilla JavaScript with Stimulus
- **Asset Management:** Symfony AssetMapper

---

## Setup Process Completed

### Step 1: Resolved PHP Version Compatibility Issue

**Problem:**
The initial `composer install` failed because the lock file contained PHPUnit packages requiring PHP 8.3, but the environment had PHP 8.2.12.

**Error Message:**
```
phpunit/phpunit 12.4.3 requires php >=8.3 -> your php version (8.2.12) does not satisfy that requirement
```

**Solution:**
Installed dependencies without development packages:
```bash
composer install --no-dev
```

This skipped the PHPUnit testing framework while keeping all production dependencies.

---

### Step 2: Fixed Development Bundle Configuration

**Problem:**
After installation, console commands failed because the bundles configuration referenced dev-only bundles (DebugBundle, WebProfilerBundle, MakerBundle) that weren't installed.

**Error:**
```
Attempted to load class "DebugBundle" from namespace "Symfony\Bundle\DebugBundle"
```

**Solution:**
Modified `config/bundles.php` to comment out dev-only bundles since they weren't installed:
- Commented out `DebugBundle`
- Commented out `WebProfilerBundle`
- Commented out `MakerBundle`

Also disabled related configuration files:
- Renamed `config/packages/debug.yaml` → `debug.yaml.bak`
- Renamed `config/packages/web_profiler.yaml` → `web_profiler.yaml.bak`
- Renamed `config/routes/web_profiler.yaml` → `web_profiler.yaml.bak`

---

### Step 3: Created Database Configuration

**Problem:**
The project needed a `.env.local` file with database credentials for the local environment.

**Solution:**
Created `.env.local` with MySQL connection settings:
```env
DATABASE_URL="mysql://root:@127.0.0.1:3306/carepoint"
```

Configured for local development with:
- **Username:** root
- **Password:** (empty)
- **Host:** 127.0.0.1
- **Port:** 3306
- **Database:** carepoint

---

### Step 4: Created Database and Tables

**Problem:**
MySQL command-line tool (`mysql.exe`) was not accessible from PowerShell PATH.

**Solution:**
Used the full path to MySQL from XAMPP installation:
```bash
& "C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS carepoint;"
```

Then ran Doctrine migrations to create all tables:
```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

This executed 4 migrations creating:
- Users table (base for patients and doctors)
- Patients table
- Doctors table
- Appointments, Availability, TimeSlots, Services, Specialties tables

---

### Step 5: Installed JavaScript Dependencies

**Problem:**
The application failed with the error: `The "@hotwired/stimulus" vendor asset is missing. Try running the "importmap:install" command.`

**Error:**
```
HTTP 500 Internal Server Error in base.html.twig at line 12
```

**Solution:**
Installed JavaScript vendor packages via Symfony's importmap:
```bash
php bin/console importmap:install
```

This downloaded 2 packages into `assets/vendor/`:
- `@hotwired/stimulus`
- Other required JavaScript dependencies

---

### Step 6: Compiled Assets

**Problem:**
After starting the server, static assets (CSS, JavaScript) returned 404 errors.

**Error Messages:**
```
[404]: GET /assets/styles/app-RZSpGfz.css
[404]: GET /assets/app-ympKFPq.js
[404]: GET /assets/@symfony/stimulus-bundle/loader-V1GtHuK.js
```

**Solution:**
Compiled the asset map to generate fingerprinted files:
```bash
php bin/console asset-map:compile
```

This compiled 11 assets and generated:
- `public/assets/manifest.json` - Maps original files to hashed versions
- `public/assets/importmap.json` - Import map configuration
- Entrypoint metadata for the app

---

### Step 7: Started Development Server

**Final Step:**
Started the PHP built-in development server:
```bash
php -S localhost:8000 -t public
```

The application is now accessible at: **http://localhost:8000**

---

## Key Files Modified/Created

| File | Action | Purpose |
|------|--------|---------|
| `.env.local` | Created | Database connection configuration |
| `config/bundles.php` | Modified | Removed dev-only bundle references |
| `config/packages/debug.yaml` | Renamed | Disabled debug bundle config |
| `config/packages/web_profiler.yaml` | Renamed | Disabled web profiler config |
| `config/routes/web_profiler.yaml` | Renamed | Disabled web profiler routes |
| `public/assets/` | Generated | Compiled asset files |

---

## Current Setup Status

✅ **All dependencies installed**
- 95 production packages installed
- Dev dependencies skipped (PHP 8.2 compatibility)

✅ **Database configured and initialized**
- MySQL database created
- 4 migrations executed
- All tables created

✅ **Assets compiled**
- JavaScript imports resolved
- CSS files compiled
- 11 assets fingerprinted

✅ **Development server running**
- Accessible at http://localhost:8000
- Ready for development

---

## Using the Application

### For Patients:
1. Navigate to http://localhost:8000
2. Click "Register" → Select "Patient" role
3. Fill in your details and create account
4. Login to access the patient dashboard
5. Book appointments by selecting speciality → doctor → time slot

### For Doctors:
1. Navigate to http://localhost:8000
2. Click "Register" → Select "Doctor" role
3. Choose your medical speciality
4. Login to access the doctor dashboard
5. Manage availability and review appointment requests

---

## Troubleshooting

### Server Won't Start
If `php -S localhost:8000 -t public` fails:
- Ensure PHP 8.2+ is installed
- Check port 8000 is not in use
- Verify you're in the project root directory

### Database Connection Error
If you get database connection errors:
- Verify MySQL is running
- Check credentials in `.env.local`
- Ensure `carepoint` database exists

### Assets Not Loading
If CSS/JS files return 404:
- Run `php bin/console asset-map:compile` again
- Clear browser cache (Ctrl+Shift+Delete)
- Check `public/assets/manifest.json` exists

### Class Not Found Errors
If you see "Class not found" errors:
- Run `composer install --no-dev` to ensure dependencies are installed
- Check `config/bundles.php` has dev bundles commented out

---

## Next Steps

1. **Import Sample Data (Optional)**
   ```bash
   mysql -u root carepoint < "carepoint (4).sql"
   ```
   This loads pre-populated doctors, patients, and appointments for testing.

2. **Development**
   - Modify templates in `templates/`
   - Update controllers in `src/Controller/`
   - Create/modify entities in `src/Entity/`
   - Add new routes in `config/routes.yaml`

3. **Production Deployment**
   - Install with dev dependencies for full development
   - Set `APP_ENV=prod` in `.env.local`
   - Run asset compilation in production mode
   - Set up proper database backups

---

## Summary

The CarePoint project is now fully operational with:
- ✅ All dependencies properly installed
- ✅ Database created and initialized with schema
- ✅ Asset pipeline configured and compiled
- ✅ Development server running and accessible

The setup resolved PHP version compatibility issues, dev-only bundle references, missing JavaScript dependencies, and uncompiled assets to achieve a fully functional local development environment.
