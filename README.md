# Portal HRIS — The Bridge Holding Co.

نظام متكامل لإدارة الموارد البشرية (HRIS) مبني بهندسة فصل كامل بين الواجهة البرمجية (REST API) وواجهة المستخدم (SPA)، وجاهز للتشغيل والنشر عبر **Docker** على سيرفرات الإنتاج (مثل Hostinger VPS KVM2).

---

## المعمارية والتقنيات

| الطبقة | التقنية |
|--------|---------|
| **Backend** | Laravel 11 · PHP 8.2 · Sanctum · Action/Service Pattern |
| **Frontend** | Vue 3 · Vite 8 · Pinia · Vue Router · Tailwind CSS · PrimeVue · i18n (AR/EN) |
| **Database** | MySQL 8.4 (Docker) / MariaDB 13 (Local) |
| **Infrastructure** | Docker Compose · Nginx (Reverse Proxy + FastCGI) · Supervisord |

---

## أبرز الوحدات والمزايا

- **إدارة الموظفين والهيكل التنظيمي (Org Chart & Users):** بطاقة الموظف الكاملة، الصلاحيات الديناميكية (RBAC)، وتعيين **مشرف الباص** من السوبر أدمن.
- **الحضور والانصراف (Attendance):** تتبع الورديات، احتساب التأخيرات، وبلاغات تأخر الحافلة لمشرفي الباص.
- **الإجازات والأرصدة (Leaves):** احتساب الأرصدة ومسارات الاعتماد الإداري.
- **ساعات العمل الإضافي (Overtime):**
  - حد أدنى **ساعتان** للطلب.
  - مسار اعتماد متعدد المستويات: الموظف ← المسؤول المباشر ← المدير الأعلى (عند تقديم المدير) ← الموارد البشرية.
  - خيار الموارد البشرية للتسوية: **صرف نقدي** أو **إضافة لرصيد الإجازات السنوية**.
- **الرواتب والسُلف والعهد (Payroll, Advances, Custodies).**
- **عزل بوابة السوبر أدمن:**
  - بوابة الموظفين والمدراء: `/login` (`/api/v1/auth/login`) — ترفض دخول السوبر أدمن نهائياً.
  - بوابة السوبر أدمن المعزولة: `/sys-ctrl-99x` (`/api/v1/sys-ctrl-99x/auth`).

---

## التشغيل السريع عبر Docker (الإنتاج / VPS)

```bash
# 1. استنساخ المستودع
git clone https://github.com/k42096282-cell/HRIS-Portal.git
cd HRIS-Portal

# 2. تجهيز ملف البيئة
cp .env.docker .env.docker.local
# عدّل .env.docker.local وأدخل APP_KEY وكلمات مرور قاعدة البيانات

# 3. البناء والتشغيل
make build
make up
```

لإدارة الحاويات:
```bash
make ps        # حالة الحاويات
make logs      # متابعة السجلات
make migrate   # تشغيل الترحيلات
make down      # إيقاف الخدمات
```

---

## التشغيل المحلي للتطوير

### Backend (Laravel)
```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8080
```

### Frontend (Vue 3)
```bash
cd frontend
npm install
npm run dev
```

---

## الأمان والملفات المحمية

تأكد دائماً من عدم رفع الملفات التالية إلى GitHub (محمية تلقائياً عبر `.gitignore`):
- `backend/.env` و `.env.docker.local`
- `database_data/`
- `backend/vendor/` و `frontend/node_modules/`
