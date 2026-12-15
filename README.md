# The Bridge Holding Co. — Enterprise HRIS Portal

An enterprise-grade Human Resource Information System (HRIS) engineered with a decoupled RESTful API backend and a reactive Single-Page Application (SPA) frontend. Designed for multi-tier organizational governance, automated payroll compliance, workforce operations, and containerized production deployment.

---

## Architecture Overview

| Layer | Stack & Standards |
| :--- | :--- |
| **Backend API** | Laravel 11 · PHP 8.2 · Laravel Sanctum · Action / Service / Repository Pattern |
| **Frontend SPA** | Vue 3 (Composition API) · Vite 8 · Pinia · Vue Router · Tailwind CSS · PrimeVue · Vue I18n (AR/EN) |
| **Database** | MySQL 8.4 (Production / Docker) · InnoDB · UTF8MB4 |
| **Infrastructure** | Docker Compose · Nginx (Reverse Proxy & FastCGI) · PHP-FPM · Supervisord |

---

## Core Functional Modules

### 1. Authentication, Isolation & Dynamic RBAC
- **Role-Based Access Control (RBAC):** Granular permission matrix managed centrally, supporting role-level and individual user permission overrides.
- **Isolated Super Admin Gate:** Complete separation between the standard employee/manager portal (`/login`) and the dedicated administrative control gate (`/sys-ctrl-99x`), enforced at both the API authentication layer and frontend routing guards.
- **Session & Audit Governance:** Active session tracking, IP/device logging, and immutable audit trails across all sensitive state transitions.

### 2. Organization Structure & Employee Lifecycle
- **Multi-Company & Department Hierarchy:** Interactive organizational chart (`Org Chart`) with reporting lines, administrations, departments, sections, and units.
- **Employee Dossier & Job Descriptions:** Comprehensive employee profiles with locked HR-governed fields, job title registry, and position-bound job descriptions.
- **ATS & Onboarding:** Applicant tracking workflow with one-click conversion from candidate to active employee.
- **Offboarding & Resignations:** Structured resignation filing, clearance workflows, and End-of-Service Gratuity (EOSG) calculation.

### 3. Time, Attendance & Bus Operations
- **Biometric & Shift Tracking:** Daily attendance logs, grace-pool calculations, and tiered lateness/absence deduction rules.
- **Bus Supervisor Operations:** Super Admin designation of `Bus Supervisor` status on employee records, enabling authorized supervisors to submit bus delay reports that automatically waive passenger tardiness deductions.

### 4. Overtime Management
- **Minimum Threshold Enforcement:** Requests require a minimum of **2 hours** (validated on both client and server).
- **Multi-Level Approval Workflow:**
  - **Employee Submission:** Employee → Direct Manager → Human Resources.
  - **Manager Submission:** Manager (on behalf of subordinate) → Higher-Level Manager → Human Resources.
- **HR Settlement Options:** Final HR approval supports either **Cash Compensation** (calculated against basic salary and day/holiday multipliers) or **Annual Leave Balance Credit**.

### 5. Leave Management & Financial Operations
- **Leave Accrual & Approvals:** Automated annual leave accrual tiers, balance tracking, and multi-stage approval routing.
- **Payroll Engine:** Automated monthly payroll runs incorporating basic salary, allowances, approved overtime, attendance deductions, and advance recoveries, with encrypted payslip distribution.
- **Financial Advances, Custodies & Travel:** End-to-end request, approval, and settlement workflows for salary advances, petty cash custodies, official travel missions, and service vehicle dispatch.

### 6. Corporate Governance, Documents & Engagement
- **Official Documents & QR Verification:** Automated generation of HR letters/certificates with public QR-code authenticity verification (`/verify/:token`).
- **Employee Relations & Disciplinary Memos:** Internal memo tracking and policy-aligned disciplinary records.
- **Performance, LMS & Engagement:** Appraisal cycles, skill-gap assessments, internal helpdesk ticketing, EHS/insurance incident logging, corporate announcements, and peer recognition (Kudos Wall).

---

## Project Structure

```text
HRIS-Portal/
├── backend/                 # Laravel 11 REST API
│   ├── app/
│   │   ├── Actions/         # Single-responsibility business actions
│   │   ├── Http/            # Controllers, FormRequests, Resources, Middleware
│   │   ├── Models/          # Eloquent models & relationships
│   │   └── Services/        # Domain services (Payroll, Overtime, Attendance, Audit)
│   ├── database/            # Migrations & seeders
│   ├── routes/api.php       # Versioned API routes (/api/v1)
│   └── Dockerfile           # Multi-stage PHP 8.2-FPM production image
├── frontend/                # Vue 3 SPA
│   ├── src/
│   │   ├── layouts/         # 3-tier navigation shell (ESS, Operations, Super Admin)
│   │   ├── locales/         # Arabic (RTL) & English (LTR) translations
│   │   ├── router/          # Route definitions & permission guards
│   │   ├── stores/          # Pinia state management
│   │   └── views/           # Feature modules
│   └── Dockerfile           # Multi-stage Node build -> Nginx static image
├── docker/                  # Nginx, PHP, OPcache, MySQL, Supervisord configs & entrypoint
├── docker-compose.yml       # Production multi-container orchestration
├── Makefile                 # Operational CLI shortcuts
└── .env.docker              # Environment template for containerized deployment
```

---

## Production Deployment (Docker)

### Prerequisites
- Docker Engine 24+ & Docker Compose v2+
- `make` utility (optional, for convenience commands)

### Quick Start

```bash
# 1. Clone the repository
git clone https://github.com/k42096282-cell/HRIS-Portal.git
cd HRIS-Portal

# 2. Configure environment variables
cp .env.docker .env.docker.local
# Generate an application key:
docker run --rm php:8.2-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
# Edit .env.docker.local and set APP_URL, APP_KEY, and database credentials

# 3. Build and launch all containers
make build
make up
```

On first boot, the backend container entrypoint automatically waits for MySQL readiness, executes pending database migrations, runs initial seeders, caches configuration/routes, and starts PHP-FPM alongside Laravel queue workers.

### Common Operations

```bash
make ps        # Check container status
make logs      # Stream container logs
make migrate   # Run database migrations
make shell     # Open an interactive shell in the backend container
make down      # Stop all services
```

---

## Local Development Setup

### Backend
```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8080
```

### Frontend
```bash
cd frontend
npm install
npm run dev
```

### Running Tests
```bash
cd backend
php artisan test
```

---

## Security & Repository Hygiene

Sensitive configuration files, local database directories, and dependency caches are excluded via `.gitignore`:
- `backend/.env` and `.env.docker.local`
- `database_data/`
- `backend/vendor/` and `frontend/node_modules/`
