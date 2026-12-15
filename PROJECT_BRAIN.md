# SYSTEM BRAIN & MASTER ARCHITECTURAL SPECIFICATION (v3.0)
## Project: The Bridge Holding Co. — Enterprise HR & Org Portal

---

## 1. System Identity & Corporate Context
* **Client**: The Bridge Holding Co. (Parent) & Subsidiaries (including The Bridge Logistics & Transportation)[cite: 4].
* **System Identity**: Unified Multi-Company HR Operations & Governance Portal.
* **Lead Architect**: Karam Mehrez (Talent Management & OD Supervisor).
* **Role of Antigravity**: Autonomous Full-Stack AI Engineer & Executor. Must adhere 100% to clean code, SOLID principles, zero-trust security policies, and brand guidelines.

---

## 2. Brand Identity & UI/UX Standards
1. **Color Palette**:
   - Primary Corporate Blue: `#3C5896` (Pantone 287 U / RGB 60, 88, 150 / CMYK 87, 72, 13, 2)[cite: 9].
   - Primary Tints: 80%, 65%, 50%, 35%, 20%, 8% opacity shades[cite: 9].
   - Secondary Accent: `#000000` (Process Black)[cite: 10] & Slate Dark `#1E293B`.
   - Surface Neutral: `#F8FAFC` background, `#FFFFFF` cards.
2. **Typography**:
   - English Body & UI: `Open Sans` (Regular, SemiBold, Bold)[cite: 13].
   - Arabic Body & UI: `Helvetica Neue LT Arabic` (Regular, Medium, Bold)[cite: 13].
3. **Logo Standards**:
   - Clear Space: Minimum 1/3 of logo height clear space on all sides[cite: 5].
   - Background Rules: Logo only rendered in Primary Blue, White, or Black[cite: 5] on clean backgrounds[cite: 7, 8].
4. **Bilingual & Ergonomic UX Rules**:
   - Dynamic Language Switcher: Seamless toggle between Arabic (RTL) and English (LTR).
   - 3-Click Navigation Rule: Minimal cognitive load, clean cards, responsive mobile & desktop UI.

---

## 3. Technical Architecture & Clean Code Standards
1. **Decoupled Architecture (100% Separation)**:
   - **Backend**: Pure RESTful APIs with Laravel 11. No Blade/Inertia views.
   - **Frontend**: Vue 3 Single Page Application (SPA) using Composition API (`<script setup>`).
2. **Backend Architectural Pattern**:
   - Action / Service-Repository Pattern (`app/Actions`, `app/Services`, `app/Repositories`).
   - Form Requests for strict input validation.
   - API Resources (`JsonResource`) for standardized JSON payloads.
3. **Frontend Architectural Pattern**:
   - Modular Vue Structure (`src/modules/*`).
   - Pinia Stores for state management (`useAuthStore`, `useOrgChartStore`, `usePayrollStore`).
   - PrimeVue UI Components + Tailwind CSS styling.
4. **Database & Relational Integrity**:
   - MySQL 8.0 local database engine with InnoDB, foreign keys, and indexes.
   - Multi-tenant dynamic filtering using `company_id` Global Scopes.

---

## 4. Non-Negotiable Security Policies
1. **Strict Job Description (JD) Isolation**:
   - Non-administrative employees can ONLY view the job description associated with their exact `user.position_id`.
   - Unauthorized attempts return HTTP `403 Forbidden` and create a record in `audit_logs`.
   - HR Admins and Super Admins have full read/write permissions across all positions.
2. **Profile Locked Fields Enforcement**:
   - Immutable employee attributes: `employee_id`, `full_name`, `basic_salary`, `hire_date`, `position_id`, `company_id`, and `email`.
   - These fields CANNOT be updated via the employee profile API. Modifications require explicit HR Admin / Super Admin actions.
   - Editable employee fields: `phone`, `address`, `emergency_contact`, `avatar`, and `password`.
3. **Dynamic Super Admin RBAC**:
   - System permissions are stored as structured JSON in `roles.permissions_json`.
   - Granular functional toggles across all 20 modules from the Super Admin Dashboard.

---

## 5. Master Suite of 20 Functional Modules
1. **Auth & User Management**: Sanctum token auth, password reset workflows, profile locked fields.
2. **Interactive Org Chart & Isolated JDs**: Canvas visual tree for Parent/Subsidiaries with strict JD policy enforcement.
3. **Leaves & Balances**: Automated accruals, multi-level approvals (Line Manager -> HR Admin).
4. **Financial Advances & Loans**: Application, installment scheduling, automated payroll deduction hooks.
5. **Payroll & Digital Payslips**: Automated monthly payroll run, private encrypted PDF payslips.
6. **Attendance & Shift Tracking**: Biometric sync (ZK Teco), shift rosters, overtime multipliers.
7. **Offboarding & Clearance**: Notice period tracking, digital clearance checklist across departments, EOSG calculator.
8. **Performance Appraisals & KPIs**: Probation (90 days) & annual reviews, self-assessments, OKRs.
9. **Announcements & Policies**: Centralized policy library with mandatory Read Receipts acknowledgement.
10. **ATS Recruitment Integration**: External recruitment webhooks, One-Click Candidate Onboarding.
11. **Asset & Equipment Management**: Custody tracking for laptops, vehicles, and logistics equipment.
12. **Self-Service Document Requests**: Salary certificates & service letters with dynamic QR verification.
13. **Immutable System Audit Logs**: Complete CRUD change-history logging for auditability.
14. **Business Trips & Travel Expenses**: Travel requests, per-diem calculations, receipt attachments.
15. **Skills Matrix & LMS Tracking**: Position competency mapping, training course assignments, skill gap analysis.
16. **HR Helpdesk & Ticketing**: Internal grievance and HR query tickets with SLA tracking.
17. **Health Insurance & EHS Alignment**: Insurance tiers, EHS incident logs compliant with ISO 45001/9001 standards.
18. **Kudos & Recognition Wall**: Peer-to-peer appreciation cards tied to company core values.
19. **AI Policy Assistant Bot**: Context-aware natural language Q&A bot trained on company policy documents.
20. **Executive HR Analytics**: Executive dashboard for Turnover, Headcount, and Payroll Burn Rate.

---

## 6. Antigravity Sequential Execution Protocol
* **Phase 1**: Backend API Baseline (Laravel 11, Migrations, Models, Actions, Services, Policies, Resources).
* **Phase 2**: Authentication, Security Policies Verification, and ATS Integrations.
* **Phase 3**: Frontend SPA Baseline (Vue 3, Pinia, Tailwind CSS with Brand Toolkit Theme, Bilingual i18n, RTL Layouts).
* **Phase 4**: Module Implementation (Org Chart, Payroll, Leaves, Performance, All 20 Modules).
* **Phase 5**: Automated Feature Testing, Integration Validation, and Final Handover.