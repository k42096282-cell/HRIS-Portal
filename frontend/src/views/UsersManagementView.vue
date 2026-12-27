<template>
  <div class="space-y-6">
    <!-- Page Header -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-[#1E293B]">{{ $t('users.title') }}</h1>
        <p class="text-slate-500 text-sm mt-1">{{ $t('users.subtitle') }}</p>
      </div>
      <div class="flex items-center gap-3">
        <button
          @click="openAddModal"
          class="inline-flex items-center gap-2 bg-[#365895] hover:bg-blue-800 text-white px-4 py-2.5 rounded-xl font-semibold text-sm shadow-xs transition-colors cursor-pointer"
        >
          <UserPlus class="w-4 h-4" />
          <span>{{ $t('users.addEmployee') }}</span>
        </button>
      </div>
    </div>

    <!-- Top Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-blue-50 text-[#365895] flex items-center justify-center font-bold">
          <Users class="w-6 h-6" />
        </div>
        <div>
          <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">{{ $t('users.totalEmployees') }}</span>
          <span class="text-2xl font-bold text-slate-900">{{ statTotalEmployees }}</span>
        </div>
      </div>

      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
          <UserCheck class="w-6 h-6" />
        </div>
        <div>
          <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">{{ $t('users.activeAccounts') }}</span>
          <span class="text-2xl font-bold text-emerald-700">{{ statActiveAccounts }}</span>
        </div>
      </div>

      <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold">
          <CalendarPlus class="w-6 h-6" />
        </div>
        <div>
          <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">{{ $t('users.newThisMonth') }}</span>
          <span class="text-2xl font-bold text-purple-700">{{ statNewThisMonth }}</span>
        </div>
      </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-4">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
        <!-- Search input -->
        <div class="md:col-span-5 relative">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 rtl:left-auto rtl:right-3.5" />
          <input
            v-model="searchQuery"
            @input="onSearchInput"
            type="text"
            :placeholder="$t('users.searchPlaceholder')"
            class="w-full ps-10 pe-4 py-2 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#365895] focus:border-[#365895] rtl:ps-4 rtl:pe-10"
          />
        </div>

        <!-- Filter by Company -->
        <div class="md:col-span-3">
          <select
            v-model="selectedCompany"
            @change="fetchUsers(1)"
            class="w-full py-2 px-3 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white text-slate-700"
          >
            <option value="">{{ $t('users.allCompanies') }}</option>
            <option v-for="c in companies" :key="c.id" :value="c.id">
              {{ c.name }}
            </option>
          </select>
        </div>

        <!-- Filter by Status -->
        <div class="md:col-span-3">
          <select
            v-model="selectedStatus"
            @change="fetchUsers(1)"
            class="w-full py-2 px-3 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white text-slate-700"
          >
            <option value="">{{ $t('users.allStatuses') }}</option>
            <option value="active">{{ $t('users.active') }}</option>
            <option value="inactive">{{ $t('users.inactive') }}</option>
            <option value="on_leave">{{ $t('users.onLeave') }}</option>
          </select>
        </div>

        <!-- Refresh / Reset -->
        <div class="md:col-span-1 flex justify-end">
          <button
            @click="resetFilters"
            class="p-2 text-slate-500 hover:text-[#365895] hover:bg-slate-50 rounded-xl transition cursor-pointer"
            title="Reset Filters"
          >
            <RotateCcw class="w-4 h-4" />
          </button>
        </div>
      </div>
    </div>

    <!-- Employee Table Section -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
      <!-- Loading indicator -->
      <div v-if="loading" class="p-12 flex flex-col items-center justify-center gap-3">
        <div class="w-8 h-8 rounded-full border-2 border-[#365895] border-t-transparent animate-spin"></div>
        <span class="text-sm text-slate-500 font-medium">{{ $t('common.loading') }}</span>
      </div>

      <!-- Empty state -->
      <div v-else-if="users.length === 0" class="p-12 text-center text-slate-400">
        <Users class="w-12 h-12 mx-auto mb-3 opacity-40" />
        <p class="font-medium text-slate-600">No employees found matching the criteria.</p>
      </div>

      <!-- Table -->
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-sm whitespace-nowrap rtl:text-right">
          <thead class="bg-slate-50/75 text-xs uppercase text-slate-500 border-b border-gray-200/80">
            <tr>
              <th class="px-6 py-4">{{ $t('users.employeeName') }}</th>
              <th class="px-6 py-4">{{ $t('users.employeeId') }}</th>
              <th class="px-6 py-4">{{ $t('users.company') }}</th>
              <th class="px-6 py-4">{{ $t('users.position') }}</th>
              <th class="px-6 py-4">{{ $t('users.role') }}</th>
              <th class="px-6 py-4">{{ $t('users.status') }}</th>
              <th class="px-6 py-4">{{ $t('users.hireDate') }}</th>
              <th class="px-6 py-4 text-right rtl:text-left">{{ $t('users.quickActions') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-for="u in users" :key="u.id" class="hover:bg-slate-50/60 transition-colors group">
              <!-- Name & Avatar -->
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-[#365895] to-blue-500 text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-xs">
                    {{ u.name?.charAt(0) || 'U' }}
                  </div>
                  <div>
                    <div class="font-bold text-slate-900 flex items-center gap-1.5">
                      {{ u.name }}
                      <span v-if="u.is_bus_supervisor" class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200" title="مشرف حافلة معتمد">
                        مشرف باص
                      </span>
                    </div>
                    <div class="text-xs text-slate-400">{{ u.email }}</div>
                  </div>
                </div>
              </td>

              <!-- ID Badge -->
              <td class="px-6 py-4">
                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-mono text-xs font-semibold">
                  {{ u.employee_id }}
                </span>
              </td>

              <!-- Company -->
              <td class="px-6 py-4 text-slate-700 font-medium">
                {{ u.company?.name || '—' }}
              </td>

              <!-- Position -->
              <td class="px-6 py-4">
                <div class="font-medium text-slate-800">{{ u.position?.title || '—' }}</div>
                <div v-if="u.position?.department?.name" class="text-xs text-slate-400">{{ u.position.department.name }}</div>
              </td>

              <!-- Role Badge -->
              <td class="px-6 py-4">
                <span
                  class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold"
                  :class="getRoleBadgeClass(u.role?.name)"
                >
                  {{ u.role?.name || 'Staff' }}
                </span>
              </td>

              <!-- Status Badge -->
              <td class="px-6 py-4">
                <span
                  class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold"
                  :class="getStatusBadgeClass(u.status)"
                >
                  <span class="w-1.5 h-1.5 rounded-full me-1.5" :class="getStatusDotClass(u.status)"></span>
                  {{ formatStatus(u.status) }}
                </span>
              </td>

              <!-- Hire Date -->
              <td class="px-6 py-4 text-slate-500 text-xs font-medium">
                {{ u.hire_date || '—' }}
              </td>

              <!-- Quick Actions -->
              <td class="px-6 py-4 text-right rtl:text-left">
                <div class="inline-flex items-center gap-1.5">
                  <!-- 360 Dossier Button -->
                  <button
                    @click="openDossierDrawer(u)"
                    class="p-1.5 text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition cursor-pointer"
                    title="الملف الشامل 360°"
                  >
                    <FolderOpen class="w-4 h-4" />
                  </button>

                  <!-- Edit Button -->
                  <button
                    @click="openEditModal(u)"
                    class="p-1.5 text-slate-500 hover:text-[#365895] hover:bg-blue-50 rounded-lg transition cursor-pointer"
                    :title="$t('users.editEmployee')"
                  >
                    <Edit3 class="w-4 h-4" />
                  </button>

                  <!-- Reset Password Button -->
                  <button
                    @click="openResetPasswordModal(u)"
                    class="p-1.5 text-slate-500 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition cursor-pointer"
                    :title="$t('users.resetPassword')"
                  >
                    <KeyRound class="w-4 h-4" />
                  </button>

                  <!-- Toggle Deactivate / Activate Button -->
                  <button
                    @click="confirmToggleStatus(u)"
                    class="p-1.5 rounded-lg transition cursor-pointer"
                    :class="u.status === 'active' ? 'text-slate-500 hover:text-rose-600 hover:bg-rose-50' : 'text-slate-500 hover:text-emerald-600 hover:bg-emerald-50'"
                    :title="u.status === 'active' ? $t('users.confirmDeactivate') : 'Activate Account'"
                  >
                    <UserX v-if="u.status === 'active'" class="w-4 h-4" />
                    <UserCheck v-else class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination Footer -->
      <div v-if="pagination.total > pagination.per_page" class="p-4 border-t border-gray-200/80 bg-slate-50/50 flex items-center justify-between">
        <div class="text-xs text-slate-500 font-medium">
          Showing <span class="font-bold text-slate-800">{{ (pagination.current_page - 1) * pagination.per_page + 1 }}</span> to <span class="font-bold text-slate-800">{{ Math.min(pagination.current_page * pagination.per_page, pagination.total) }}</span> of <span class="font-bold text-slate-800">{{ pagination.total }}</span> employees
        </div>
        <div class="flex items-center gap-1">
          <button
            @click="fetchUsers(pagination.current_page - 1)"
            :disabled="pagination.current_page <= 1"
            class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-semibold bg-white text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
          >
            Previous
          </button>
          <span class="px-3 py-1.5 text-xs font-bold text-[#365895] bg-blue-50 rounded-lg">
            {{ pagination.current_page }} / {{ pagination.last_page }}
          </span>
          <button
            @click="fetchUsers(pagination.current_page + 1)"
            :disabled="pagination.current_page >= pagination.last_page"
            class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-semibold bg-white text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
          >
            Next
          </button>
        </div>
      </div>
    </div>

    <!-- ================= ADD EMPLOYEE MODAL ================= -->
    <div v-if="showAddModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4 overflow-y-auto">
      <div class="bg-white rounded-2xl w-full max-w-2xl shadow-xl flex flex-col border border-slate-200 my-8 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-[#365895]/5 to-transparent">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-[#365895]/10 flex items-center justify-center">
              <UserPlus class="w-5 h-5 text-[#365895]" />
            </div>
            <div>
              <h3 class="text-base font-bold text-slate-900">{{ $t('users.addEmployee') }}</h3>
              <p class="text-xs text-slate-500">{{ $t('users.subtitle') }}</p>
            </div>
          </div>
          <button @click="showAddModal = false" class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>

        <form @submit.prevent="submitAddUser" class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Full Name -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.employeeName') }} <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="addForm.name"
                type="text"
                required
                placeholder="Mohammed Al-Otaibi"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
              />
            </div>

            <!-- Email -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                Email Address <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="addForm.email"
                type="email"
                required
                placeholder="m.otaibi@thebridgeholding.com"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
              />
            </div>

            <!-- Employee ID with Auto-Generate -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="block text-xs font-bold text-slate-700">
                  {{ $t('users.employeeId') }} <span class="text-rose-500">*</span>
                </label>
                <button
                  type="button"
                  @click="generateEmployeeId"
                  class="text-[11px] font-bold text-[#365895] hover:underline cursor-pointer flex items-center gap-1"
                >
                  <Sparkles class="w-3 h-3" />
                  {{ $t('users.generateId') }}
                </button>
              </div>
              <input
                v-model="addForm.employee_id"
                type="text"
                required
                placeholder="TBH-1042"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm font-mono focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
              />
            </div>

            <!-- Initial Password with Generate Button -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="block text-xs font-bold text-slate-700">
                  {{ $t('users.password') }} <span class="text-rose-500">*</span>
                </label>
                <button
                  type="button"
                  @click="generateTempPassword"
                  class="text-[11px] font-bold text-[#365895] hover:underline cursor-pointer flex items-center gap-1"
                >
                  <KeyRound class="w-3 h-3" />
                  Auto-Generate
                </button>
              </div>
              <input
                v-model="addForm.password"
                type="text"
                required
                minlength="8"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm font-mono focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
              />
            </div>

            <!-- Company Cascading Dropdown -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.company') }} <span class="text-rose-500">*</span>
              </label>
              <select
                v-model="addForm.company_id"
                @change="onAddCompanyChange"
                required
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              >
                <option value="" disabled>Select Company</option>
                <option v-for="c in companies" :key="c.id" :value="c.id">
                  {{ c.name }}
                </option>
              </select>
            </div>

            <!-- Position Dropdown (Job Titles Registry) -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.position') }} <span class="text-rose-500">*</span>
              </label>
              <select
                v-model="addForm.position_id"
                @change="onPositionSelect"
                required
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              >
                <option value="" disabled>Select Position / المسمى الوظيفي</option>
                <option v-for="p in availablePositionOptions" :key="p.id" :value="p.id">
                  {{ p.title }}
                </option>
              </select>
            </div>

            <!-- Linked Hierarchy Auto-Populated Fields -->
            <div class="col-span-1 md:col-span-2 bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-3">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-[#365895]"></span>
                  الهيكل الإداري والوظيفي المرتبط / Linked Administrative Hierarchy
                </span>
                <span class="text-[11px] text-slate-400">Auto-filled based on selected Job Title</span>
              </div>
              <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                <div>
                  <label class="block text-[11px] font-bold text-slate-600 mb-1">الإدارة / Division</label>
                  <input
                    v-model="addForm.administration"
                    type="text"
                    placeholder="—"
                    class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white text-slate-800 font-medium focus:ring-2 focus:ring-[#365895] focus:outline-none"
                  />
                </div>
                <div>
                  <label class="block text-[11px] font-bold text-slate-600 mb-1">القسم / Department</label>
                  <input
                    v-model="addForm.department"
                    type="text"
                    placeholder="—"
                    class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white text-slate-800 font-medium focus:ring-2 focus:ring-[#365895] focus:outline-none"
                  />
                </div>
                <div>
                  <label class="block text-[11px] font-bold text-slate-600 mb-1">الشعبة / Section</label>
                  <input
                    v-model="addForm.section"
                    type="text"
                    placeholder="—"
                    class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white text-slate-800 font-medium focus:ring-2 focus:ring-[#365895] focus:outline-none"
                  />
                </div>
                <div>
                  <label class="block text-[11px] font-bold text-slate-600 mb-1">الوحدة / Unit</label>
                  <input
                    v-model="addForm.unit"
                    type="text"
                    placeholder="—"
                    class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white text-slate-800 font-medium focus:ring-2 focus:ring-[#365895] focus:outline-none"
                  />
                </div>
                <div>
                  <label class="block text-[11px] font-bold text-slate-600 mb-1">المرتبة / Job Grade</label>
                  <input
                    v-model="addForm.job_grade"
                    type="text"
                    placeholder="—"
                    class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white text-[#365895] font-bold focus:ring-2 focus:ring-[#365895] focus:outline-none"
                  />
                </div>
              </div>
            </div>

            <!-- Role Dropdown -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.role') }} <span class="text-rose-500">*</span>
              </label>
              <select
                v-model="addForm.role_id"
                required
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              >
                <option value="" disabled>Select System Role</option>
                <option v-for="r in roles" :key="r.id" :value="r.id">
                  {{ r.name }}
                </option>
              </select>
            </div>

            <!-- Basic Salary & Currency -->
            <div class="grid grid-cols-3 gap-2">
              <div class="col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">
                  {{ $t('users.salary') }} <span class="text-rose-500">*</span>
                </label>
                <input
                  v-model.number="addForm.basic_salary"
                  type="number"
                  min="0"
                  step="0.01"
                  required
                  placeholder="15000"
                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
                />
              </div>
              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">
                  {{ $t('currency.label') }}
                </label>
                <select
                  v-model="addForm.currency"
                  class="w-full rounded-xl border border-gray-300 px-2.5 py-2 text-sm focus:ring-2 focus:ring-[#365895] bg-white focus:outline-none font-semibold text-slate-700"
                >
                  <option value="USD">$ USD</option>
                  <option value="SYP">SYP</option>
                </select>
              </div>
            </div>

            <!-- Hire Date -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.hireDate') }} <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="addForm.hire_date"
                type="date"
                required
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              />
            </div>

            <!-- Phone Number -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.phone') }}
              </label>
              <input
                v-model="addForm.phone"
                type="tel"
                placeholder="+963 9xx xxx xxx"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
              />
            </div>

            <!-- Birth Date -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.birthDate') }}
              </label>
              <input
                v-model="addForm.birth_date"
                type="date"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              />
            </div>

            <!-- Biometric User ID -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.biometricUserId') }}
              </label>
              <input
                v-model="addForm.biometric_user_id"
                type="text"
                placeholder="FP-10024"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none font-mono"
              />
            </div>

            <!-- Status -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.status') }}
              </label>
              <select
                v-model="addForm.status"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              >
                <option value="active">{{ $t('users.active') }}</option>
                <option value="inactive">{{ $t('users.inactive') }}</option>
                <option value="on_leave">{{ $t('users.onLeave') }}</option>
              </select>
            </div>

            <!-- Direct Manager -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.directManager') }}
              </label>
              <select
                v-model="addForm.direct_manager_id"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              >
                <option value="">— None / لا يوجد —</option>
                <option v-for="u in users" :key="u.id" :value="u.id">
                  {{ u.name }} ({{ u.employee_id }})
                </option>
              </select>
            </div>

            <!-- Bus Route -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.busRoute') }}
              </label>
              <input
                v-model="addForm.bus_route"
                type="text"
                placeholder="مسار المزة - أوتوستراد"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
              />
            </div>
          </div>

          <!-- Bus Supervisor Designation (Super Admin) -->
          <div v-if="authStore.isSuperAdmin" class="p-3 bg-blue-50/60 rounded-xl border border-blue-200/80 flex items-center justify-between">
            <div>
              <span class="text-xs font-bold text-[#365895] block">تعيين كمشرف باص / حافلة</span>
              <span class="text-[11px] text-slate-500">يمنح الموظف صلاحية تقديم تقارير تأخر الحافلة لركاب الخط</span>
            </div>
            <label class="relative inline-flex items-center cursor-pointer">
              <input type="checkbox" v-model="addForm.is_bus_supervisor" class="sr-only peer">
              <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-[#365895]"></div>
            </label>
          </div>

          <!-- Address -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">
              {{ $t('users.address') }}
            </label>
            <input
              v-model="addForm.address"
              type="text"
              placeholder="دمشق - المزة فيلات غربية"
              class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
            />
          </div>

          <!-- Emergency Contact Information Group -->
          <div class="bg-rose-50/40 border border-rose-200/70 rounded-2xl p-4 space-y-3">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-rose-900 flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                {{ $t('users.emergencyContact') }} (بيانات الطوارئ)
              </span>
              <span class="text-[11px] text-rose-500 font-medium">مهم للسلامة وإجراءات الطوارئ</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                  {{ $t('users.emergencyName') }}
                </label>
                <input
                  v-model="addForm.emergency_contact.name"
                  type="text"
                  placeholder="محمد الأحمد"
                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#365895] focus:outline-none"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                  {{ $t('users.emergencyRelationship') }}
                </label>
                <input
                  v-model="addForm.emergency_contact.relationship"
                  type="text"
                  placeholder="أخ / والد / زوجة"
                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#365895] focus:outline-none"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                  {{ $t('users.emergencyPhone') }}
                </label>
                <input
                  v-model="addForm.emergency_contact.phone"
                  type="tel"
                  placeholder="+963 9xx xxx xxx"
                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#365895] focus:outline-none font-mono"
                />
              </div>
            </div>
          </div>

          <!-- Work Conditions & Shift Options -->
          <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3.5 flex flex-wrap items-center gap-6 text-xs text-slate-700">
            <label class="flex items-center gap-2 cursor-pointer font-semibold">
              <input
                v-model="addForm.is_hazardous_remote_duty"
                type="checkbox"
                class="rounded border-gray-300 text-[#365895] focus:ring-[#365895] w-4 h-4"
              />
              <span>{{ $t('users.isHazardousRemoteDuty') }}</span>
            </label>

            <label class="flex items-center gap-2 cursor-pointer font-semibold">
              <input
                v-model="addForm.is_managerial_shift"
                type="checkbox"
                class="rounded border-gray-300 text-[#365895] focus:ring-[#365895] w-4 h-4"
              />
              <span>{{ $t('users.isManagerialShift') }}</span>
            </label>
          </div>

          <!-- Dynamic Role Delegation & Permission Matrix -->
          <div v-if="authStore.isSuperAdmin" class="border border-slate-200 rounded-xl p-4 space-y-3 bg-slate-50/50">
            <h4 class="font-bold text-slate-800 text-xs flex items-center gap-2">
              <Sparkles class="w-4 h-4 text-[#365895]" />
              {{ $t('permissions.title') }}
            </h4>

            <!-- Universal Base Modules (Non-Removable) -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/80">
              <p class="text-xs font-bold text-slate-700 mb-1 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                {{ $t('permissions.universalTitle') }}
              </p>
              <p class="text-[11px] text-slate-500 mb-2.5">{{ $t('permissions.universalDesc') }}</p>
              <div class="grid grid-cols-2 gap-1.5">
                <div v-for="perm in universalPermissionsList" :key="perm.key" class="flex items-center gap-1.5 text-xs text-slate-700 font-medium">
                  <Check class="w-3.5 h-3.5 text-emerald-600 flex-shrink-0" />
                  <span>{{ $t(`permissions.${perm.label}`) }}</span>
                </div>
              </div>
            </div>

            <!-- Additional Granular Permissions -->
            <div class="space-y-3">
              <div>
                <p class="text-xs font-bold text-slate-700 mb-1">{{ $t('permissions.additionalTitle') }}</p>
                <p class="text-[11px] text-slate-500 mb-2">{{ $t('permissions.additionalDesc') }}</p>
              </div>
              <div v-for="(perms, category) in groupedAdditionalPermissions" :key="category" class="bg-white/80 p-2.5 rounded-xl border border-slate-200">
                <span class="text-[11px] font-bold text-[#365895] uppercase tracking-wider block mb-1.5">{{ category }}</span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                  <label v-for="perm in perms" :key="perm.key"
                    class="flex items-center gap-2 text-xs cursor-pointer p-1 rounded-md hover:bg-slate-50 transition">
                    <input type="checkbox" :value="perm.key"
                      v-model="addForm.individual_permissions_json"
                      class="rounded border-slate-300 text-[#365895] focus:ring-[#365895]" />
                    <span class="text-slate-800 font-medium">{{ perm.name }}</span>
                  </label>
                </div>
              </div>
            </div>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <button
              type="button"
              @click="showAddModal = false"
              class="px-4 py-2 rounded-xl border border-gray-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
            >
              {{ $t('common.cancel') }}
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="px-5 py-2 rounded-xl bg-[#365895] hover:bg-blue-800 text-white text-sm font-semibold shadow-xs disabled:opacity-50 cursor-pointer flex items-center gap-2"
            >
              <span v-if="saving" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span>{{ saving ? $t('common.saving') : $t('users.addEmployee') }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- ================= EDIT EMPLOYEE MODAL ================= -->
    <div v-if="showEditModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4 overflow-y-auto">
      <div class="bg-white rounded-2xl w-full max-w-2xl shadow-xl flex flex-col border border-slate-200 my-8 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-[#365895]/5 to-transparent">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-[#365895]/10 flex items-center justify-center">
              <Edit3 class="w-5 h-5 text-[#365895]" />
            </div>
            <div>
              <h3 class="text-base font-bold text-slate-900">{{ $t('users.editEmployee') }}</h3>
              <p class="text-xs text-slate-500 font-mono">{{ editingUser?.name }} &bull; {{ editingUser?.employee_id }}</p>
            </div>
          </div>
          <button @click="showEditModal = false" class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>

        <form @submit.prevent="submitEditUser" class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Full Name -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.employeeName') }}
              </label>
              <input
                v-model="editForm.name"
                type="text"
                required
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
              />
            </div>

            <!-- Email -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                Email Address
              </label>
              <input
                v-model="editForm.email"
                type="email"
                required
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
              />
            </div>

            <!-- Company -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.company') }}
              </label>
              <select
                v-model="editForm.company_id"
                required
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              >
                <option v-for="c in companies" :key="c.id" :value="c.id">
                  {{ c.name }}
                </option>
              </select>
            </div>

            <!-- Position Title -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.position') }}
              </label>
              <select
                v-model="editForm.position_id"
                @change="onEditPositionSelect"
                required
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              >
                <option v-for="p in availablePositionOptions" :key="p.id" :value="p.id">
                  {{ p.title }}
                </option>
              </select>
            </div>

            <!-- Linked Hierarchy Auto-Populated Fields for Edit -->
            <div class="col-span-1 md:col-span-2 bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-3">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-[#365895]"></span>
                  الهيكل الإداري والوظيفي المرتبط / Linked Administrative Hierarchy
                </span>
                <span class="text-[11px] text-slate-400">Auto-filled based on selected Job Title</span>
              </div>
              <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                <div>
                  <label class="block text-[11px] font-bold text-slate-600 mb-1">الإدارة / Division</label>
                  <input
                    v-model="editForm.administration"
                    type="text"
                    placeholder="—"
                    class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white text-slate-800 font-medium focus:ring-2 focus:ring-[#365895] focus:outline-none"
                  />
                </div>
                <div>
                  <label class="block text-[11px] font-bold text-slate-600 mb-1">القسم / Department</label>
                  <input
                    v-model="editForm.department"
                    type="text"
                    placeholder="—"
                    class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white text-slate-800 font-medium focus:ring-2 focus:ring-[#365895] focus:outline-none"
                  />
                </div>
                <div>
                  <label class="block text-[11px] font-bold text-slate-600 mb-1">الشعبة / Section</label>
                  <input
                    v-model="editForm.section"
                    type="text"
                    placeholder="—"
                    class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white text-slate-800 font-medium focus:ring-2 focus:ring-[#365895] focus:outline-none"
                  />
                </div>
                <div>
                  <label class="block text-[11px] font-bold text-slate-600 mb-1">الوحدة / Unit</label>
                  <input
                    v-model="editForm.unit"
                    type="text"
                    placeholder="—"
                    class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white text-slate-800 font-medium focus:ring-2 focus:ring-[#365895] focus:outline-none"
                  />
                </div>
                <div>
                  <label class="block text-[11px] font-bold text-slate-600 mb-1">المرتبة / Job Grade</label>
                  <input
                    v-model="editForm.job_grade"
                    type="text"
                    placeholder="—"
                    class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs bg-white text-[#365895] font-bold focus:ring-2 focus:ring-[#365895] focus:outline-none"
                  />
                </div>
              </div>
            </div>

            <!-- Role Dropdown -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.role') }}
              </label>
              <select
                v-model="editForm.role_id"
                required
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              >
                <option v-for="r in roles" :key="r.id" :value="r.id">
                  {{ r.name }}
                </option>
              </select>
            </div>

            <!-- Basic Salary & Currency (Locked for HR Admin, editable for Super Admin) -->
            <div class="grid grid-cols-3 gap-2">
              <div class="col-span-2">
                <div class="flex items-center justify-between mb-1">
                  <label class="block text-xs font-bold text-slate-700">
                    {{ $t('users.salary') }}
                  </label>
                  <span v-if="!authStore.isSuperAdmin" class="text-[10px] text-amber-600 font-semibold flex items-center gap-1">
                    <Lock class="w-3 h-3" /> Protected
                  </span>
                </div>
                <input
                  v-model.number="editForm.basic_salary"
                  type="number"
                  min="0"
                  step="0.01"
                  :disabled="!authStore.isSuperAdmin"
                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none disabled:bg-slate-100 disabled:text-slate-500"
                />
              </div>
              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">
                  {{ $t('currency.label') }}
                </label>
                <select
                  v-model="editForm.currency"
                  class="w-full rounded-xl border border-gray-300 px-2.5 py-2 text-sm focus:ring-2 focus:ring-[#365895] bg-white focus:outline-none font-semibold text-slate-700"
                >
                  <option value="USD">$ USD</option>
                  <option value="SYP">SYP</option>
                </select>
              </div>
            </div>

            <!-- Account Status -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.status') }}
              </label>
              <select
                v-model="editForm.status"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              >
                <option value="active">{{ $t('users.active') }}</option>
                <option value="inactive">{{ $t('users.inactive') }}</option>
                <option value="on_leave">{{ $t('users.onLeave') }}</option>
              </select>
            </div>

            <!-- Phone Number -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.phone') }}
              </label>
              <input
                v-model="editForm.phone"
                type="tel"
                placeholder="+963 9xx xxx xxx"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
              />
            </div>

            <!-- Birth Date -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.birthDate') }}
              </label>
              <input
                v-model="editForm.birth_date"
                type="date"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              />
            </div>

            <!-- Biometric User ID -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.biometricUserId') }}
              </label>
              <input
                v-model="editForm.biometric_user_id"
                type="text"
                placeholder="FP-10024"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none font-mono"
              />
            </div>

            <!-- Direct Manager -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.directManager') }}
              </label>
              <select
                v-model="editForm.direct_manager_id"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] bg-white focus:outline-none"
              >
                <option value="">— None / لا يوجد —</option>
                <option v-for="u in users" :key="u.id" :value="u.id" :disabled="editingUser && u.id === editingUser.id">
                  {{ u.name }} ({{ u.employee_id }})
                </option>
              </select>
            </div>

            <!-- Bus Route -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                {{ $t('users.busRoute') }}
              </label>
              <input
                v-model="editForm.bus_route"
                type="text"
                placeholder="مسار المزة - أوتوستراد"
                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
              />
            </div>
          </div>

          <!-- Bus Supervisor Designation (Super Admin) -->
          <div v-if="authStore.isSuperAdmin" class="p-3 bg-blue-50/60 rounded-xl border border-blue-200/80 flex items-center justify-between">
            <div>
              <span class="text-xs font-bold text-[#365895] block">تعيين كمشرف باص / حافلة</span>
              <span class="text-[11px] text-slate-500">يمنح الموظف صلاحية تقديم تقارير تأخر الحافلة لركاب الخط</span>
            </div>
            <label class="relative inline-flex items-center cursor-pointer">
              <input type="checkbox" v-model="editForm.is_bus_supervisor" class="sr-only peer">
              <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-[#365895]"></div>
            </label>
          </div>

          <!-- Address -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">
              {{ $t('users.address') }}
            </label>
            <input
              v-model="editForm.address"
              type="text"
              class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none"
            />
          </div>

          <!-- Emergency Contact Information Group (Edit) -->
          <div class="bg-rose-50/40 border border-rose-200/70 rounded-2xl p-4 space-y-3">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-rose-900 flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                {{ $t('users.emergencyContact') }} (بيانات الطوارئ)
              </span>
              <span class="text-[11px] text-rose-500 font-medium">مهم للسلامة وإجراءات الطوارئ</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                  {{ $t('users.emergencyName') }}
                </label>
                <input
                  v-model="editForm.emergency_contact.name"
                  type="text"
                  placeholder="محمد الأحمد"
                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#365895] focus:outline-none"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                  {{ $t('users.emergencyRelationship') }}
                </label>
                <input
                  v-model="editForm.emergency_contact.relationship"
                  type="text"
                  placeholder="أخ / والد / زوجة"
                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#365895] focus:outline-none"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                  {{ $t('users.emergencyPhone') }}
                </label>
                <input
                  v-model="editForm.emergency_contact.phone"
                  type="tel"
                  placeholder="+963 9xx xxx xxx"
                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs bg-white text-slate-800 focus:ring-2 focus:ring-[#365895] focus:outline-none font-mono"
                />
              </div>
            </div>
          </div>

          <!-- Work Conditions & Shift Options (Edit) -->
          <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3.5 flex flex-wrap items-center gap-6 text-xs text-slate-700">
            <label class="flex items-center gap-2 cursor-pointer font-semibold">
              <input
                v-model="editForm.is_hazardous_remote_duty"
                type="checkbox"
                class="rounded border-gray-300 text-[#365895] focus:ring-[#365895] w-4 h-4"
              />
              <span>{{ $t('users.isHazardousRemoteDuty') }}</span>
            </label>

            <label class="flex items-center gap-2 cursor-pointer font-semibold">
              <input
                v-model="editForm.is_managerial_shift"
                type="checkbox"
                class="rounded border-gray-300 text-[#365895] focus:ring-[#365895] w-4 h-4"
              />
              <span>{{ $t('users.isManagerialShift') }}</span>
            </label>
          </div>

          <!-- Dynamic Role Delegation & Permission Matrix -->
          <div v-if="authStore.isSuperAdmin" class="border border-slate-200 rounded-xl p-4 space-y-3 bg-slate-50/50">
            <h4 class="font-bold text-slate-800 text-xs flex items-center gap-2">
              <Sparkles class="w-4 h-4 text-[#365895]" />
              {{ $t('permissions.title') }}
            </h4>

            <!-- Universal Base Modules (Non-Removable) -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/80">
              <p class="text-xs font-bold text-slate-700 mb-1 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                {{ $t('permissions.universalTitle') }}
              </p>
              <p class="text-[11px] text-slate-500 mb-2.5">{{ $t('permissions.universalDesc') }}</p>
              <div class="grid grid-cols-2 gap-1.5">
                <div v-for="perm in universalPermissionsList" :key="perm.key" class="flex items-center gap-1.5 text-xs text-slate-700 font-medium">
                  <Check class="w-3.5 h-3.5 text-emerald-600 flex-shrink-0" />
                  <span>{{ $t(`permissions.${perm.label}`) }}</span>
                </div>
              </div>
            </div>

            <!-- Additional Granular Permissions -->
            <div class="space-y-3">
              <div>
                <p class="text-xs font-bold text-slate-700 mb-1">{{ $t('permissions.additionalTitle') }}</p>
                <p class="text-[11px] text-slate-500 mb-2">{{ $t('permissions.additionalDesc') }}</p>
              </div>
              <div v-for="(perms, category) in groupedAdditionalPermissions" :key="category" class="bg-white/80 p-2.5 rounded-xl border border-slate-200">
                <span class="text-[11px] font-bold text-[#365895] uppercase tracking-wider block mb-1.5">{{ category }}</span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                  <label v-for="perm in perms" :key="perm.key"
                    class="flex items-center gap-2 text-xs cursor-pointer p-1 rounded-md hover:bg-slate-50 transition">
                    <input type="checkbox" :value="perm.key"
                      v-model="editForm.individual_permissions_json"
                      class="rounded border-slate-300 text-[#365895] focus:ring-[#365895]" />
                    <span class="text-slate-800 font-medium">{{ perm.name }}</span>
                  </label>
                </div>
              </div>
            </div>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <button
              type="button"
              @click="showEditModal = false"
              class="px-4 py-2 rounded-xl border border-gray-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
            >
              {{ $t('common.cancel') }}
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="px-5 py-2 rounded-xl bg-[#365895] hover:bg-blue-800 text-white text-sm font-semibold shadow-xs disabled:opacity-50 cursor-pointer flex items-center gap-2"
            >
              <span v-if="saving" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span>{{ saving ? $t('common.saving') : $t('common.save') }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- ================= RESET PASSWORD MODAL ================= -->
    <div v-if="showResetModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl w-full max-w-md shadow-xl flex flex-col border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-amber-50 to-transparent">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-amber-100 flex items-center justify-center">
              <KeyRound class="w-4 h-4 text-amber-600" />
            </div>
            <h3 class="text-base font-bold text-slate-900">{{ $t('users.resetPassword') }}</h3>
          </div>
          <button @click="showResetModal = false" class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="p-6">
          <!-- Step 1: Pre-reset confirmation -->
          <div v-if="!generatedTempPassword" class="space-y-4">
            <p class="text-sm text-slate-600">
              Reset temporary password for <strong class="text-slate-900">{{ targetResetUser?.name }}</strong> ({{ targetResetUser?.employee_id }}).
            </p>
            <div class="bg-amber-50 rounded-xl p-3 border border-amber-200 text-xs text-amber-800">
              This will revoke all active sessions for this employee and generate a random temporary password.
            </div>

            <div class="flex items-center justify-end gap-3 pt-3">
              <button
                type="button"
                @click="showResetModal = false"
                class="px-4 py-2 rounded-xl border border-gray-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                {{ $t('common.cancel') }}
              </button>
              <button
                type="button"
                @click="executeResetPassword"
                :disabled="saving"
                class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold shadow-xs disabled:opacity-50 cursor-pointer flex items-center gap-2"
              >
                <span v-if="saving" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                <span>{{ saving ? $t('common.saving') : $t('users.resetPassword') }}</span>
              </button>
            </div>
          </div>

          <!-- Step 2: Post-reset copy password screen -->
          <div v-else class="space-y-4">
            <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 text-center relative">
              <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-2">
                <Check class="w-5 h-5" />
              </div>
              <h4 class="font-bold text-emerald-900 text-sm mb-1">{{ $t('users.resetPasswordSuccess') }}</h4>
              <p class="text-xs text-emerald-700 mb-3">Copy and deliver this password to the employee securely.</p>
              
              <div class="flex items-center justify-center gap-2 bg-white px-3 py-2 rounded-lg border border-emerald-200 text-sm font-mono font-bold text-slate-800 select-all">
                <span>{{ generatedTempPassword }}</span>
                <button
                  @click="copyToClipboard(generatedTempPassword)"
                  class="p-1 hover:bg-emerald-50 rounded text-emerald-700 transition cursor-pointer"
                  :title="$t('users.copyPassword')"
                >
                  <Copy class="w-4 h-4" />
                </button>
              </div>
            </div>

            <button
              @click="showResetModal = false"
              class="w-full px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-semibold text-sm transition cursor-pointer"
            >
              {{ $t('common.close') }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- ================= CONFIRM DEACTIVATE / ACTIVATE MODAL ================= -->
    <div v-if="showConfirmStatusModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl w-full max-w-md shadow-xl flex flex-col border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
          <div class="flex items-center gap-2.5">
            <AlertTriangle v-if="targetStatusUser?.status === 'active'" class="w-5 h-5 text-rose-600" />
            <UserCheck v-else class="w-5 h-5 text-emerald-600" />
            <h3 class="text-lg font-bold text-slate-900">
              {{ targetStatusUser?.status === 'active' ? $t('users.confirmDeactivate') : 'Activate Employee Account' }}
            </h3>
          </div>
          <button @click="showConfirmStatusModal = false" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg">
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="p-6 space-y-4">
          <p class="text-sm text-slate-600">
            Are you sure you want to change the status of <strong class="text-slate-900">{{ targetStatusUser?.name }}</strong>?
          </p>

          <div v-if="targetStatusUser?.status === 'active'" class="bg-rose-50 rounded-xl p-3 border border-rose-200 text-xs text-rose-800">
            {{ $t('users.deactivateWarning') }}
          </div>

          <div class="flex items-center justify-end gap-3 pt-3">
            <button
              type="button"
              @click="showConfirmStatusModal = false"
              class="px-4 py-2 rounded-xl border border-gray-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer"
            >
              {{ $t('common.cancel') }}
            </button>
            <button
              type="button"
              @click="executeToggleStatus"
              :disabled="saving"
              class="px-5 py-2 rounded-xl text-white text-sm font-semibold shadow-xs disabled:opacity-50 cursor-pointer flex items-center gap-2"
              :class="targetStatusUser?.status === 'active' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700'"
            >
              <span v-if="saving" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span>{{ saving ? $t('common.saving') : (targetStatusUser?.status === 'active' ? 'Deactivate' : 'Activate') }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- ============================================================ -->
    <!--  360° EMPLOYEE DOSSIER DRAWER                                -->
    <!-- ============================================================ -->
    <Teleport to="body">
      <div
        v-if="showDossierDrawer"
        class="fixed inset-0 z-[60] flex"
        @click.self="closeDossierDrawer"
      >
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs" @click="closeDossierDrawer"></div>

        <!-- Drawer panel (slides from right) -->
        <div class="relative ml-auto w-full max-w-3xl h-full bg-white shadow-2xl flex flex-col overflow-hidden">
          <!-- Drawer Header -->
          <div class="bg-gradient-to-r from-[#1E293B] to-[#365895] p-6 text-white flex items-start justify-between shrink-0">
            <div class="flex items-center gap-4">
              <div class="w-14 h-14 rounded-2xl bg-white/15 backdrop-blur-sm border border-white/20 flex items-center justify-center text-2xl font-black shadow-inner">
                {{ dossierUser?.name?.charAt(0) || '?' }}
              </div>
              <div>
                <h2 class="text-xl font-black tracking-tight">{{ dossierUser?.name }}</h2>
                <p class="text-sm text-blue-200 font-medium mt-0.5">
                  {{ dossierUser?.position?.title || 'بدون مسمى وظيفي' }}
                  <span class="mx-2 opacity-50">|</span>
                  <span class="font-mono text-xs bg-white/15 px-2 py-0.5 rounded-full">{{ dossierUser?.employee_id }}</span>
                </p>
                <p class="text-xs text-blue-300 mt-1">{{ dossierUser?.company?.name }}</p>
              </div>
            </div>
            <button @click="closeDossierDrawer" class="text-white/70 hover:text-white p-1.5 hover:bg-white/10 rounded-xl transition cursor-pointer">
              <X class="w-5 h-5" />
            </button>
          </div>

          <!-- Tab Navigation -->
          <div class="flex border-b border-gray-200 bg-white shrink-0">
            <button
              @click="dossierActiveTab = 'profile'"
              class="flex items-center gap-2 px-5 py-3.5 text-sm font-semibold transition border-b-2 cursor-pointer"
              :class="dossierActiveTab === 'profile' ? 'border-[#365895] text-[#365895] bg-blue-50/50' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-50'"
            >
              <Shield class="w-4 h-4" />
              البيانات الشخصية والوظيفية
            </button>
            <button
              @click="dossierActiveTab = 'documents'"
              class="flex items-center gap-2 px-5 py-3.5 text-sm font-semibold transition border-b-2 cursor-pointer"
              :class="dossierActiveTab === 'documents' ? 'border-[#365895] text-[#365895] bg-blue-50/50' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-50'"
            >
              <FileText class="w-4 h-4" />
              أرشيف المستندات
            </button>
            <button
              @click="dossierActiveTab = 'medical'"
              class="flex items-center gap-2 px-5 py-3.5 text-sm font-semibold transition border-b-2 cursor-pointer"
              :class="dossierActiveTab === 'medical' ? 'border-[#365895] text-[#365895] bg-blue-50/50' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-50'"
            >
              <Heart class="w-4 h-4" />
              الملف الطبي الصحي
            </button>
          </div>

          <!-- Tab Content (scrollable) -->
          <div class="flex-1 overflow-y-auto">

            <!-- ── Tab 1: Profile 360 ── -->
            <div v-if="dossierActiveTab === 'profile'" class="p-6 space-y-5">
              <div v-if="dossierLoading" class="flex items-center justify-center py-16">
                <div class="w-8 h-8 rounded-full border-2 border-[#365895] border-t-transparent animate-spin"></div>
              </div>
              <template v-else>
                <!-- Identity -->
                <div class="bg-white rounded-2xl border border-gray-200 p-5">
                  <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
                    <Shield class="w-4 h-4 text-[#365895]" />
                    البيانات الشخصية والوظيفية الرسمية
                  </h3>
                  <div class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div><span class="text-slate-500 text-xs font-medium block">الاسم الكامل</span><span class="font-bold text-slate-900">{{ dossierData?.user?.name }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">البريد الإلكتروني</span><span class="font-bold text-slate-900">{{ dossierData?.user?.email }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">الرقم الوظيفي</span><span class="font-mono font-bold text-[#365895]">{{ dossierData?.user?.employee_id }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">تاريخ التعيين</span><span class="font-bold text-slate-900">{{ dossierData?.user?.hire_date || '—' }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">تاريخ الميلاد</span><span class="font-bold text-slate-900">{{ dossierData?.user?.birth_date || '—' }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">رقم الهاتف</span><span class="font-bold text-slate-900">{{ dossierData?.user?.phone || '—' }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">المسمى الوظيفي</span><span class="font-bold text-slate-900">{{ dossierData?.user?.position?.title || '—' }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">الإدارة / القسم</span><span class="font-bold text-slate-900">{{ dossierData?.user?.position?.department?.name || '—' }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">الشركة</span><span class="font-bold text-slate-900">{{ dossierData?.user?.company?.name || '—' }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">المشرف المباشر</span><span class="font-bold text-slate-900">{{ dossierData?.user?.direct_manager?.name || '—' }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">الدرجة الوظيفية</span><span class="font-bold text-slate-900">{{ dossierData?.user?.job_grade || '—' }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">العنوان</span><span class="font-bold text-slate-900">{{ dossierData?.user?.address || '—' }}</span></div>
                  </div>
                </div>

                <!-- Emergency Contact -->
                <div class="bg-rose-50/50 rounded-2xl border border-rose-200/70 p-5">
                  <h3 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                    <Heart class="w-4 h-4 text-rose-500" />
                    جهة الاتصال في حالات الطوارئ
                  </h3>
                  <div class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div><span class="text-slate-500 text-xs font-medium block">الاسم</span><span class="font-bold text-slate-900">{{ dossierData?.user?.emergency_contact?.name || '—' }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">صلة القرابة</span><span class="font-bold text-slate-900">{{ dossierData?.user?.emergency_contact?.relationship || '—' }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">رقم الهاتف</span><span class="font-bold text-slate-900">{{ dossierData?.user?.emergency_contact?.phone || '—' }}</span></div>
                    <div><span class="text-slate-500 text-xs font-medium block">ملاحظات</span><span class="font-bold text-slate-900">{{ dossierData?.user?.emergency_contact?.notes || '—' }}</span></div>
                  </div>
                </div>
              </template>
            </div>

            <!-- ── Tab 2: Documents ── -->
            <div v-if="dossierActiveTab === 'documents'" class="p-6 space-y-5">
              <!-- Upload New Document -->
              <div class="bg-blue-50/60 border border-blue-200/70 rounded-2xl p-5">
                <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
                  <Upload class="w-4 h-4 text-[#365895]" />
                  رفع مستند جديد إلى ملف الموظف
                </h3>
                <form @submit.prevent="uploadDocument" class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1">اسم المستند *</label>
                    <input v-model="docUploadForm.title" required type="text" placeholder="مثال: جواز السفر / شهادة الميلاد" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:border-[#365895] focus:outline-none" />
                  </div>
                  <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1">نوع المستند *</label>
                    <select v-model="docUploadForm.document_type" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-[#365895] focus:outline-none">
                      <option value="id_card">بطاقة هوية / إقامة</option>
                      <option value="passport">جواز سفر</option>
                      <option value="birth_certificate">شهادة ميلاد</option>
                      <option value="education_certificate">شهادة تعليمية</option>
                      <option value="work_permit">إذن عمل / تصريح</option>
                      <option value="medical_report">تقرير طبي</option>
                      <option value="contract">عقد عمل</option>
                      <option value="other">أخرى</option>
                    </select>
                  </div>
                  <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1">تاريخ الانتهاء (اختياري)</label>
                    <input v-model="docUploadForm.expiry_date" type="date" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" />
                  </div>
                  <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1">الملف *</label>
                    <input type="file" @change="onDocFileChange" required class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-100 file:text-[#365895] hover:file:bg-blue-200 cursor-pointer" />
                  </div>
                  <div class="col-span-2">
                    <label class="text-xs font-bold text-slate-700 block mb-1">ملاحظات</label>
                    <textarea v-model="docUploadForm.notes" rows="2" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" placeholder="أي ملاحظات مهمة على المستند..."></textarea>
                  </div>
                  <div class="col-span-2 flex justify-end">
                    <button type="submit" :disabled="uploadingDoc" class="px-5 py-2 bg-[#365895] hover:bg-blue-800 text-white rounded-xl text-xs font-bold flex items-center gap-2 cursor-pointer disabled:opacity-50 transition">
                      <span v-if="uploadingDoc" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                      <span v-else>رفع المستند وحفظه في الملف</span>
                    </button>
                  </div>
                </form>
              </div>

              <!-- Documents List -->
              <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
                <div class="p-4 border-b border-gray-100 bg-slate-50/70">
                  <h3 class="text-sm font-bold text-slate-900">المستندات المحفوظة في الملف</h3>
                </div>
                <div v-if="dossierLoading" class="p-8 flex justify-center">
                  <div class="w-6 h-6 rounded-full border-2 border-[#365895] border-t-transparent animate-spin"></div>
                </div>
                <div v-else-if="dossierData?.documents?.length === 0" class="p-8 text-center text-slate-400">
                  <FileText class="w-10 h-10 mx-auto mb-2 opacity-30" />
                  <p class="text-sm">لم يتم رفع أي مستندات بعد</p>
                </div>
                <div v-else class="divide-y divide-gray-100">
                  <div
                    v-for="doc in dossierData?.documents"
                    :key="doc.id"
                    class="flex items-center justify-between p-4 hover:bg-slate-50/60 transition"
                  >
                    <div class="flex items-center gap-3">
                      <div class="w-9 h-9 rounded-xl bg-blue-100 flex items-center justify-center">
                        <FileText class="w-4 h-4 text-[#365895]" />
                      </div>
                      <div>
                        <div class="font-bold text-slate-800 text-sm">{{ doc.title }}</div>
                        <div class="text-xs text-slate-400">{{ doc.document_type }} • {{ doc.file_size }} • رُفع بواسطة {{ doc.uploader?.name }}</div>
                        <div v-if="doc.expiry_date" class="text-xs text-amber-600 font-semibold mt-0.5">تنتهي صلاحيته: {{ doc.expiry_date }}</div>
                      </div>
                    </div>
                    <div class="flex items-center gap-2">
                      <a :href="doc.file_path" target="_blank" class="p-1.5 text-slate-500 hover:text-[#365895] hover:bg-blue-50 rounded-lg transition cursor-pointer" title="عرض المستند">
                        <Eye class="w-4 h-4" />
                      </a>
                      <button @click="deleteDocument(doc.id)" class="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer" title="حذف المستند">
                        <Trash2 class="w-4 h-4" />
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- ── Tab 3: Medical Profile ── -->
            <div v-if="dossierActiveTab === 'medical'" class="p-6 space-y-5">
              <div class="bg-rose-50/50 border border-rose-200/70 rounded-2xl p-1">
                <div class="bg-white rounded-xl p-5">
                  <h3 class="text-sm font-bold text-slate-900 mb-5 flex items-center gap-2">
                    <Heart class="w-4 h-4 text-rose-500" />
                    الملف الطبي والحالة الصحية للموظف
                  </h3>
                  <form @submit.prevent="saveMedicalRecord" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                      <div>
                        <label class="text-xs font-bold text-slate-700 block mb-1.5">فصيلة الدم</label>
                        <select v-model="medicalForm.blood_group" class="w-full rounded-xl border border-gray-300 px-3 py-2.5 text-sm bg-white focus:ring-2 focus:ring-rose-400 focus:border-rose-400 focus:outline-none font-bold">
                          <option value="">غير محدد</option>
                          <option v-for="bg in bloodGroups" :key="bg" :value="bg">{{ bg }}</option>
                        </select>
                      </div>
                      <div>
                        <label class="text-xs font-bold text-slate-700 block mb-1.5">اسم جهة الاتصال الطبية</label>
                        <input v-model="medicalForm.emergency_contact_name" type="text" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-rose-400 focus:outline-none" placeholder="اسم قريب / طبيب طارئ" />
                      </div>
                      <div>
                        <label class="text-xs font-bold text-slate-700 block mb-1.5">هاتف الاتصال الطبي الطارئ</label>
                        <input v-model="medicalForm.emergency_contact_phone" type="tel" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-rose-400 focus:outline-none" placeholder="+963 9xx xxx xxx" />
                      </div>
                      <div>
                        <label class="text-xs font-bold text-slate-700 block mb-1.5">صلة قرابة جهة الاتصال الطبية</label>
                        <input v-model="medicalForm.emergency_contact_relation" type="text" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-rose-400 focus:outline-none" placeholder="أب / أم / زوج / أخ..." />
                      </div>
                    </div>

                    <div>
                      <label class="text-xs font-bold text-slate-700 block mb-1.5">الأمراض المزمنة والحالات الصحية الدائمة</label>
                      <textarea v-model="medicalForm.chronic_diseases" rows="2" class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-rose-400 focus:outline-none" placeholder="مثال: داء السكري من النوع 2، ضغط الدم المرتفع..."></textarea>
                    </div>

                    <div>
                      <label class="text-xs font-bold text-slate-700 block mb-1.5">الحساسية والمواد المحظور تناولها</label>
                      <textarea v-model="medicalForm.allergies" rows="2" class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-rose-400 focus:outline-none" placeholder="مثال: حساسية البنسلين، اللاتكس، المكسرات..."></textarea>
                    </div>

                    <div>
                      <label class="text-xs font-bold text-slate-700 block mb-1.5">الأدوية المنتظمة</label>
                      <textarea v-model="medicalForm.regular_medications" rows="2" class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-rose-400 focus:outline-none" placeholder="أسماء الأدوية والجرعات اليومية المنتظمة..."></textarea>
                    </div>

                    <div>
                      <label class="text-xs font-bold text-slate-700 block mb-1.5">ملاحظات طبية إضافية</label>
                      <textarea v-model="medicalForm.medical_notes" rows="2" class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-rose-400 focus:outline-none" placeholder="أي معلومات طبية أخرى تستوجب الإشارة..."></textarea>
                    </div>

                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-xs text-amber-800 flex items-start gap-2">
                      <Shield class="w-4 h-4 shrink-0 text-amber-600 mt-0.5" />
                      <span>هذه البيانات سرية للغاية ولا يمكن الاطلاع عليها إلا من قِبل الإدارة المصرح لها. جميع التعديلات مسجلة في سجل التدقيق.</span>
                    </div>

                    <div class="flex justify-end">
                      <button type="submit" :disabled="savingMedical" class="px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-xs flex items-center gap-2 cursor-pointer disabled:opacity-50 transition">
                        <span v-if="savingMedical" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                        <span v-else>حفظ الملف الطبي</span>
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useAuthStore } from '@/stores/auth'
import { useI18n } from 'vue-i18n'
import { useDebounce } from '@/composables/useDebounce'
import {
  Users, UserPlus, UserCheck, CalendarPlus, Search, RotateCcw,
  Edit3, KeyRound, UserX, X, Sparkles, Copy, Check, AlertTriangle, Lock,
  FolderOpen, FileText, Upload, Trash2, Heart, Shield, ChevronDown, ChevronRight, Eye, Download
} from 'lucide-vue-next'

const { showSuccess, showError, showWarning } = useToast()
const authStore = useAuthStore()
const { t } = useI18n()

// Data states
const users = ref([])
const companies = ref([])
const departments = ref([])
const positions = ref([])
const roles = ref([])

// Universal Base Permissions & Additional Delegated Matrix lists
const universalPermissionsList = [
  { key: 'attendance.view_self', label: 'attendance' },
  { key: 'leaves.apply', label: 'leaves' },
  { key: 'advances.apply', label: 'advances' },
  { key: 'resignations.file', label: 'resignations' },
  { key: 'kudos.send', label: 'kudos' },
  { key: 'assets.view_self', label: 'profile' },
  { key: 'announcements.view', label: 'announcements' },
  { key: 'tickets.create', label: 'tickets' },
]

const additionalPermissionsList = [
  // Leaves
  { key: 'leaves.view_all', label: 'leaves_view_all', name: 'Leaves — View All Requests', category: 'Leaves' },
  { key: 'leaves.create', label: 'leaves_create', name: 'Leaves — Create on Behalf', category: 'Leaves' },
  { key: 'leaves.approve', label: 'leaves_approve', name: 'Leaves — Approve & Reject', category: 'Leaves' },
  { key: 'leaves.delete', label: 'leaves_delete', name: 'Leaves — Cancel & Delete', category: 'Leaves' },

  // Financial Advances
  { key: 'advances.view_all', label: 'advances_view_all', name: 'Advances — View All Applications', category: 'Advances' },
  { key: 'advances.create', label: 'advances_create', name: 'Advances — Issue New Request', category: 'Advances' },
  { key: 'advances.approve', label: 'advances_approve', name: 'Advances — Approve / Reject', category: 'Advances' },
  { key: 'advances.delete', label: 'advances_delete', name: 'Advances — Delete Application', category: 'Advances' },

  // Payroll
  { key: 'payroll.view_all', label: 'payroll_view_all', name: 'Payroll — View All Payslips', category: 'Payroll' },
  { key: 'payroll.run', label: 'payroll_run', name: 'Payroll — Run Monthly Processing', category: 'Payroll' },
  { key: 'payroll.edit', label: 'payroll_edit', name: 'Payroll — Adjust Calculations & Slips', category: 'Payroll' },
  { key: 'payroll.delete', label: 'payroll_delete', name: 'Payroll — Delete / Rollback Runs', category: 'Payroll' },

  // Recruitment ATS
  { key: 'ats.view_all', label: 'ats_view_all', name: 'ATS — View Candidate Pipeline', category: 'Recruitment ATS' },
  { key: 'ats.create', label: 'ats_create', name: 'ATS — Add New Candidate Profile', category: 'Recruitment ATS' },
  { key: 'ats.edit', label: 'ats_edit', name: 'ATS — Update Candidate Status', category: 'Recruitment ATS' },
  { key: 'ats.convert', label: 'ats_convert', name: 'ATS — 1-Click Convert to Employee', category: 'Recruitment ATS' },
  { key: 'ats.delete', label: 'ats_delete', name: 'ATS — Remove Candidate Record', category: 'Recruitment ATS' },

  // Documents & QR
  { key: 'documents.view_all', label: 'documents_view_all', name: 'Documents — View All Requests', category: 'Documents & QR' },
  { key: 'documents.approve', label: 'documents_approve', name: 'Documents — Approve & Issue QR', category: 'Documents & QR' },
  { key: 'documents.delete', label: 'documents_delete', name: 'Documents — Revoke & Delete Certificate', category: 'Documents & QR' },

  // Asset Management
  { key: 'assets.view_all', label: 'assets_view_all', name: 'Assets — View Master Asset Ledger', category: 'Asset Management' },
  { key: 'assets.assign', label: 'assets_assign', name: 'Assets — Assign Custody to Staff', category: 'Asset Management' },
  { key: 'assets.delete', label: 'assets_delete', name: 'Assets — Decommission Asset Record', category: 'Asset Management' },

  // Announcements
  { key: 'announcements.publish', label: 'announcements_publish', name: 'Announcements — Author & Publish', category: 'Announcements' },
  { key: 'announcements.edit', label: 'announcements_edit', name: 'Announcements — Edit Active Announcements', category: 'Announcements' },
  { key: 'announcements.delete', label: 'announcements_delete', name: 'Announcements — Archive & Remove Notice', category: 'Announcements' },

  // Helpdesk
  { key: 'tickets.manage', label: 'tickets_manage', name: 'Helpdesk — View All Department Tickets', category: 'Helpdesk' },
  { key: 'tickets.reply', label: 'tickets_reply', name: 'Helpdesk — Submit Official Support Reply', category: 'Helpdesk' },
  { key: 'tickets.resolve', label: 'tickets_resolve', name: 'Helpdesk — Mark Tickets Resolved / Closed', category: 'Helpdesk' },

  // Administration & Governance
  { key: 'users.manage', label: 'users_manage', name: 'User Directory — Create & Edit Accounts', category: 'Governance' },
  { key: 'attendance.manage', label: 'attendance_manage', name: 'Attendance — Biometric Sync & Bus Waivers', category: 'Governance' },
  { key: 'analytics.view', label: 'analytics_view', name: 'Executive Analytics — KPI Dashboards', category: 'Governance' },
  { key: 'audit_logs.view', label: 'audit_logs', name: 'Audit Trail — Security & Event Logging', category: 'Governance' },
  { key: 'rbac.manage', label: 'rbac_manage', name: 'Dynamic RBAC — Role & Permission Control', category: 'Governance' },
]

const groupedAdditionalPermissions = computed(() => {
  const groups = {}
  for (const perm of additionalPermissionsList) {
    if (!groups[perm.category]) groups[perm.category] = []
    groups[perm.category].push(perm)
  }
  return groups
})

const loading = ref(false)
const saving = ref(false)

// Filter & search states
const searchQuery = ref('')
const debouncedSearchQuery = useDebounce(searchQuery, 300)
const selectedCompany = ref('')
const selectedStatus = ref('')

// Pagination
const pagination = reactive({
  current_page: 1,
  last_page: 1,
  per_page: 20,
  total: 0
})

// Top Stat cards computed
const statTotalEmployees = computed(() => pagination.total || users.value.length)
const statActiveAccounts = computed(() => {
  return users.value.filter(u => u.status === 'active').length
})
const statNewThisMonth = computed(() => {
  const now = new Date()
  const currentYearMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`
  return users.value.filter(u => {
    if (!u.hire_date) return false
    return u.hire_date.startsWith(currentYearMonth)
  }).length
})

// Modals
const showAddModal = ref(false)
const showEditModal = ref(false)
const showResetModal = ref(false)
const showConfirmStatusModal = ref(false)

// Target user helpers
const editingUser = ref(null)
const targetResetUser = ref(null)
const generatedTempPassword = ref('')
const targetStatusUser = ref(null)

// Add Form
const addFormDepartmentId = ref('')
const addForm = reactive({
  name: '',
  email: '',
  employee_id: '',
  password: '',
  company_id: '',
  position_id: '',
  job_title_registry_id: null,
  administration: '',
  department: '',
  section: '',
  unit: '',
  job_grade: '',
  role_id: '',
  basic_salary: 10000,
  currency: 'USD',
  individual_permissions_json: [],
  hire_date: new Date().toISOString().split('T')[0],
  phone: '',
  birth_date: '',
  biometric_user_id: '',
  bus_route: '',
  is_bus_supervisor: false,
  is_hazardous_remote_duty: false,
  is_managerial_shift: false,
  address: '',
  emergency_contact: {
    name: '',
    relationship: '',
    phone: '',
    notes: '',
  },
  status: 'active',
  direct_manager_id: '',
})

// Edit Form
const editForm = reactive({
  name: '',
  email: '',
  company_id: '',
  position_id: '',
  job_title_registry_id: null,
  administration: '',
  department: '',
  section: '',
  unit: '',
  job_grade: '',
  role_id: '',
  basic_salary: 0,
  currency: 'USD',
  individual_permissions_json: [],
  phone: '',
  birth_date: '',
  biometric_user_id: '',
  bus_route: '',
  is_bus_supervisor: false,
  is_hazardous_remote_duty: false,
  is_managerial_shift: false,
  address: '',
  emergency_contact: {
    name: '',
    relationship: '',
    phone: '',
    notes: '',
  },
  status: 'active',
  direct_manager_id: '',
})

// Job Titles Registry data for cascading and auto-population
const registryTitles = ref([])

const availablePositionOptions = computed(() => {
  const regByPosId = {}
  const regByTitle = {}
  registryTitles.value.forEach(t => {
    if (t.position_id) regByPosId[t.position_id] = t
    const cleanEn = (t.job_title_en || '').trim().toLowerCase()
    const cleanAr = (t.job_title_ar || '').trim().toLowerCase()
    if (cleanEn) regByTitle[cleanEn] = t
    if (cleanAr) regByTitle[cleanAr] = t
  })

  const options = []
  const seenPosIds = new Set()

  positions.value.forEach(p => {
    const cleanTitle = (p.title || '').trim().toLowerCase()
    const reg = regByPosId[p.id] || regByTitle[cleanTitle]
    seenPosIds.add(p.id)

    options.push({
      id: p.id,
      positionId: p.id,
      registryId: reg ? reg.id : null,
      title: reg && reg.job_title_ar ? `${p.title} (${reg.job_title_ar})` : p.title,
      rawTitle: p.title,
      companyId: p.department?.company_id || reg?.company_id || null,
      division: reg?.division || p.department?.name || 'الإدارة العامة',
      department: reg?.department || p.department?.name || 'العمليات',
      section: reg?.section || 'القسم العام',
      unit: reg?.unit || 'الوحدة العامة',
      grade: reg?.job_level || reg?.grade || 'Officer',
      direct_manager_id: reg?.default_direct_manager_title_id || p.reports_to_position_id || null,
    })
  })

  registryTitles.value.forEach(t => {
    if (t.position_id && seenPosIds.has(t.position_id)) return
    const cleanEn = (t.job_title_en || '').trim().toLowerCase()
    if (regByTitle[cleanEn] && seenPosIds.has(regByTitle[cleanEn].position_id)) return

    options.push({
      id: t.position_id || `reg-${t.id}`,
      positionId: t.position_id || null,
      registryId: t.id,
      title: t.job_title_ar ? `${t.job_title_en} (${t.job_title_ar})` : t.job_title_en,
      rawTitle: t.job_title_en,
      companyId: t.company_id || null,
      division: t.division || '',
      department: t.department || '',
      section: t.section || '',
      unit: t.unit || '',
      grade: t.job_level || '',
      direct_manager_id: t.default_direct_manager_title_id || null,
    })
  })

  return options
})

const onPositionSelect = () => {
  const selected = availablePositionOptions.value.find(p => String(p.id) === String(addForm.position_id) || String(p.positionId) === String(addForm.position_id))
  if (selected) {
    addForm.administration = selected.division || ''
    addForm.department = selected.department || ''
    addForm.section = selected.section || ''
    addForm.unit = selected.unit || ''
    addForm.job_grade = selected.grade || ''
    addForm.job_title_registry_id = selected.registryId || null
    if (selected.companyId && !addForm.company_id) {
      addForm.company_id = selected.companyId
    }
    if (selected.direct_manager_id && !addForm.direct_manager_id) {
      addForm.direct_manager_id = selected.direct_manager_id
    }
  }
}

const onEditPositionSelect = () => {
  const selected = availablePositionOptions.value.find(p => String(p.id) === String(editForm.position_id) || String(p.positionId) === String(editForm.position_id))
  if (selected) {
    editForm.administration = selected.division || ''
    editForm.department = selected.department || ''
    editForm.section = selected.section || ''
    editForm.unit = selected.unit || ''
    editForm.job_grade = selected.grade || ''
    editForm.job_title_registry_id = selected.registryId || null
  }
}

// Cascading filters for Add Modal
const filteredAddDepartments = computed(() => {
  if (!addForm.company_id) return departments.value
  return departments.value.filter(d => String(d.company_id) === String(addForm.company_id))
})

const filteredAddPositions = computed(() => {
  if (!addFormDepartmentId.value) return positions.value
  return positions.value.filter(p => String(p.department_id) === String(addFormDepartmentId.value))
})

const onAddCompanyChange = () => {
  addFormDepartmentId.value = ''
  addForm.position_id = ''
}

const onAddDepartmentChange = () => {
  addForm.position_id = ''
}

// Fetch Users with pagination and filters
const fetchUsers = async (page = 1) => {
  loading.value = true
  try {
    const params = { page }
    if (searchQuery.value) params.search = searchQuery.value
    if (selectedCompany.value) params.company_id = selectedCompany.value
    if (selectedStatus.value) params.status = selectedStatus.value

    const res = await apiClient.get('/users', { params })
    
    // Check if paginated or plain array
    if (res.data?.data && Array.isArray(res.data.data)) {
      users.value = res.data.data
      pagination.current_page = res.data.meta?.current_page || res.data.current_page || page
      pagination.last_page = res.data.meta?.last_page || res.data.last_page || 1
      pagination.per_page = res.data.meta?.per_page || res.data.per_page || 20
      pagination.total = res.data.meta?.total ?? res.data.total ?? res.data.data.length
    } else if (Array.isArray(res.data)) {
      users.value = res.data
      pagination.total = res.data.length
    }
  } catch (err) {
    showError(err.response?.data?.message || 'Failed to load employees')
  } finally {
    loading.value = false
  }
}

// Search debounce watcher
watch(debouncedSearchQuery, () => {
  fetchUsers(1)
})

const onSearchInput = () => {
  // debouncedSearchQuery handles dispatching fetchUsers
}

const resetFilters = () => {
  searchQuery.value = ''
  selectedCompany.value = ''
  selectedStatus.value = ''
  fetchUsers(1)
}

// Dropdown data loaders
const fetchDropdownData = async () => {
  try {
    const [cRes, dRes, pRes, rRes, regRes] = await Promise.all([
      apiClient.get('/companies').catch(() => ({ data: [] })),
      apiClient.get('/departments').catch(() => ({ data: [] })),
      apiClient.get('/positions').catch(() => ({ data: [] })),
      apiClient.get('/rbac/roles').catch(() => ({ data: [] })),
      apiClient.get('/job-titles-registry-cascade').catch(() => ({ data: { titles: [] } })),
    ])
    companies.value = cRes.data?.data || cRes.data || []
    departments.value = dRes.data || []
    positions.value = pRes.data || []
    roles.value = rRes.data || []
    registryTitles.value = regRes.data?.titles || []
  } catch (err) {
    console.error('Failed to load auxiliary entities', err)
  }
}

// Sequential Employee ID generator (non-random)
const generateEmployeeId = () => {
  let prefix = 'TBH'
  if (addForm.company_id) {
    const comp = companies.value.find(c => String(c.id) === String(addForm.company_id))
    if (comp?.name?.toLowerCase().includes('logistics') || comp?.name?.toLowerCase().includes('tbl')) {
      prefix = 'TBL'
    }
  }
  const existingNums = (users.value || [])
    .map(u => String(u.employee_id || ''))
    .filter(id => id.startsWith(`${prefix}-`))
    .map(id => parseInt(id.replace(`${prefix}-`, ''), 10))
    .filter(n => !Number.isNaN(n))
  const nextNum = existingNums.length ? Math.max(...existingNums) + 1 : 1
  addForm.employee_id = `${prefix}-${String(nextNum).padStart(4, '0')}`
}

const generateTempPassword = () => {
  const chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$'
  let pwd = ''
  for (let i = 0; i < 12; i++) {
    pwd += chars.charAt(Math.floor(Math.random() * chars.length))
  }
  addForm.password = pwd
}

// Modal open handlers
const openAddModal = () => {
  addForm.name = ''
  addForm.email = ''
  addForm.employee_id = ''
  addForm.password = ''
  addForm.company_id = companies.value[0]?.id || ''
  addFormDepartmentId.value = ''
  addForm.position_id = ''
  addForm.job_title_registry_id = null
  addForm.administration = ''
  addForm.department = ''
  addForm.section = ''
  addForm.unit = ''
  addForm.job_grade = ''
  addForm.role_id = roles.value.find(r => r.slug === 'employee')?.id || roles.value[0]?.id || ''
  addForm.basic_salary = 12000
  addForm.currency = 'USD'
  addForm.individual_permissions_json = []
  addForm.hire_date = new Date().toISOString().split('T')[0]
  addForm.phone = ''
  addForm.birth_date = ''
  addForm.biometric_user_id = ''
  addForm.bus_route = ''
  addForm.is_bus_supervisor = false
  addForm.is_hazardous_remote_duty = false
  addForm.is_managerial_shift = false
  addForm.address = ''
  addForm.emergency_contact = {
    name: '',
    relationship: '',
    phone: '',
    notes: '',
  }
  addForm.status = 'active'
  addForm.direct_manager_id = ''
  
  generateEmployeeId()
  generateTempPassword()
  showAddModal.value = true
}

const openEditModal = (u) => {
  editingUser.value = u
  editForm.name = u.name
  editForm.email = u.email
  editForm.company_id = u.company_id || u.company?.id || ''
  editForm.position_id = u.position_id || u.position?.id || ''
  editForm.job_title_registry_id = u.job_title_registry_id || null
  editForm.administration = u.administration || ''
  editForm.department = u.department || ''
  editForm.section = u.section || ''
  editForm.unit = u.unit || ''
  editForm.job_grade = u.job_grade || ''
  editForm.role_id = u.role_id || u.role?.id || ''
  editForm.basic_salary = u.basic_salary || 0
  editForm.currency = u.currency || 'USD'
  editForm.individual_permissions_json = Array.isArray(u.individual_permissions_json) ? [...u.individual_permissions_json] : []
  editForm.phone = u.phone || ''
  editForm.birth_date = u.birth_date ? u.birth_date.substring(0, 10) : ''
  editForm.biometric_user_id = u.biometric_user_id || ''
  editForm.bus_route = u.bus_route || ''
  editForm.is_bus_supervisor = Boolean(u.is_bus_supervisor)
  editForm.is_hazardous_remote_duty = Boolean(u.is_hazardous_remote_duty)
  editForm.is_managerial_shift = Boolean(u.is_managerial_shift)
  editForm.address = u.address || ''
  editForm.emergency_contact = u.emergency_contact && typeof u.emergency_contact === 'object'
    ? {
        name: u.emergency_contact.name || '',
        relationship: u.emergency_contact.relationship || '',
        phone: u.emergency_contact.phone || '',
        notes: u.emergency_contact.notes || '',
      }
    : { name: '', relationship: '', phone: '', notes: '' }
  editForm.status = u.status || 'active'
  editForm.direct_manager_id = u.direct_manager_id || ''

  // If hierarchy fields are empty on user record, try to populate from registry
  if (!editForm.administration && !editForm.department && editForm.position_id) {
    onEditPositionSelect()
  }

  showEditModal.value = true
}

const openResetPasswordModal = (u) => {
  targetResetUser.value = u
  generatedTempPassword.value = ''
  showResetModal.value = true
}

const confirmToggleStatus = (u) => {
  targetStatusUser.value = u
  showConfirmStatusModal.value = true
}

// Form submissions
const submitAddUser = async () => {
  saving.value = true
  try {
    const payload = { ...addForm }
    await apiClient.post('/users', payload)
    showSuccess(t('users.createSuccess'))
    showAddModal.value = false
    fetchUsers(1)
  } catch (err) {
    const errorMsg = err.response?.data?.message || Object.values(err.response?.data?.errors || {})[0]?.[0] || 'Failed to create employee.'
    showError(errorMsg)
  } finally {
    saving.value = false
  }
}

const submitEditUser = async () => {
  if (!editingUser.value) return
  saving.value = true
  try {
    const payload = {
      name: editForm.name,
      email: editForm.email,
      company_id: editForm.company_id,
      position_id: editForm.position_id,
      job_title_registry_id: editForm.job_title_registry_id,
      administration: editForm.administration,
      department: editForm.department,
      section: editForm.section,
      unit: editForm.unit,
      job_grade: editForm.job_grade,
      role_id: editForm.role_id,
      phone: editForm.phone,
      birth_date: editForm.birth_date || null,
      biometric_user_id: editForm.biometric_user_id || null,
      bus_route: editForm.bus_route || null,
      is_bus_supervisor: editForm.is_bus_supervisor,
      is_hazardous_remote_duty: editForm.is_hazardous_remote_duty,
      is_managerial_shift: editForm.is_managerial_shift,
      address: editForm.address,
      emergency_contact: editForm.emergency_contact,
      status: editForm.status,
      direct_manager_id: editForm.direct_manager_id || null,
      currency: editForm.currency,
      individual_permissions_json: editForm.individual_permissions_json,
    }
    if (authStore.isSuperAdmin) {
      payload.basic_salary = editForm.basic_salary
    }
    await apiClient.put(`/users/${editingUser.value.id}`, payload)
    showSuccess(t('users.updateSuccess'))
    showEditModal.value = false
    fetchUsers(pagination.current_page)
  } catch (err) {
    const errorMsg = err.response?.data?.message || Object.values(err.response?.data?.errors || {})[0]?.[0] || 'Failed to update employee.'
    showError(errorMsg)
  } finally {
    saving.value = false
  }
}

const executeResetPassword = async () => {
  if (!targetResetUser.value) return
  saving.value = true
  try {
    const res = await apiClient.post(`/users/${targetResetUser.value.id}/reset-password`)
    generatedTempPassword.value = res.data?.temporary_password || 'TempPass#2026'
    showSuccess(t('users.resetPasswordSuccess'))
  } catch (err) {
    showError(err.response?.data?.message || 'Failed to reset password.')
  } finally {
    saving.value = false
  }
}

const executeToggleStatus = async () => {
  if (!targetStatusUser.value) return
  saving.value = true
  const newStatus = targetStatusUser.value.status === 'active' ? 'inactive' : 'active'
  try {
    await apiClient.put(`/users/${targetStatusUser.value.id}`, { status: newStatus })
    showSuccess(newStatus === 'inactive' ? t('users.deactivateSuccess') : 'Account activated successfully.')
    showConfirmStatusModal.value = false
    fetchUsers(pagination.current_page)
  } catch (err) {
    showError(err.response?.data?.message || 'Failed to update status.')
  } finally {
    saving.value = false
  }
}

// Clipboard
const copyToClipboard = async (text) => {
  try {
    await navigator.clipboard.writeText(text)
    showSuccess('Copied to clipboard!')
  } catch (e) {
    showWarning('Failed to copy automatically. Please select and copy manually.')
  }
}

// Badges and formatters
const formatStatus = (status) => {
  if (status === 'active') return t('users.active')
  if (status === 'inactive') return t('users.inactive')
  if (status === 'on_leave') return t('users.onLeave')
  return status || 'Active'
}

const getStatusBadgeClass = (status) => {
  if (status === 'active') return 'bg-emerald-50 text-emerald-700 border border-emerald-200/60'
  if (status === 'inactive') return 'bg-rose-50 text-rose-700 border border-rose-200/60'
  if (status === 'on_leave') return 'bg-amber-50 text-amber-700 border border-amber-200/60'
  return 'bg-slate-100 text-slate-700'
}

const getStatusDotClass = (status) => {
  if (status === 'active') return 'bg-emerald-500'
  if (status === 'inactive') return 'bg-rose-500'
  if (status === 'on_leave') return 'bg-amber-500'
  return 'bg-slate-400'
}

const getRoleBadgeClass = (roleName) => {
  const r = (roleName || '').toLowerCase()
  if (r.includes('super admin')) return 'bg-purple-100 text-purple-700'
  if (r.includes('hr admin')) return 'bg-blue-100 text-[#365895]'
  if (r.includes('manager')) return 'bg-amber-100 text-amber-800'
  return 'bg-slate-100 text-slate-600'
}

onMounted(() => {
  fetchDropdownData()
  fetchUsers(1)
})

// ============================================================
//  360° EMPLOYEE DOSSIER DRAWER
// ============================================================
const showDossierDrawer = ref(false)
const dossierUser = ref(null)
const dossierData = ref(null)
const dossierLoading = ref(false)
const dossierActiveTab = ref('profile')

const dossierTabs = [
  { key: 'profile', label: 'البيانات الشخصية والوظيفية', icon: Shield },
  { key: 'documents', label: 'أرشيف المستندات', icon: FileText },
  { key: 'medical', label: 'الملف الطبي الصحي', icon: Heart },
]

// Document Upload form
const docUploadForm = reactive({
  title: '',
  document_type: 'id_card',
  expiry_date: '',
  notes: '',
})
const docFile = ref(null)
const uploadingDoc = ref(false)

// Medical record form
const medicalForm = reactive({
  blood_group: '',
  chronic_diseases: '',
  allergies: '',
  regular_medications: '',
  emergency_contact_name: '',
  emergency_contact_phone: '',
  emergency_contact_relation: '',
  medical_notes: '',
})
const savingMedical = ref(false)

const bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']

const openDossierDrawer = async (user) => {
  dossierUser.value = user
  dossierActiveTab.value = 'profile'
  showDossierDrawer.value = true
  dossierLoading.value = true
  dossierData.value = null

  try {
    const res = await apiClient.get(`/employees/${user.id}/dossier`)
    dossierData.value = res.data

    // Pre-fill medical form
    const med = res.data?.medical_record
    if (med) {
      medicalForm.blood_group = med.blood_group || ''
      medicalForm.chronic_diseases = med.chronic_diseases || ''
      medicalForm.allergies = med.allergies || ''
      medicalForm.regular_medications = med.regular_medications || ''
      medicalForm.emergency_contact_name = med.emergency_contact_name || ''
      medicalForm.emergency_contact_phone = med.emergency_contact_phone || ''
      medicalForm.emergency_contact_relation = med.emergency_contact_relation || ''
      medicalForm.medical_notes = med.medical_notes || ''
    } else {
      Object.keys(medicalForm).forEach(k => { medicalForm[k] = '' })
    }
  } catch (err) {
    showError(err.response?.data?.message || 'تعذر تحميل بيانات الملف الشامل للموظف.')
  } finally {
    dossierLoading.value = false
  }
}

const closeDossierDrawer = () => {
  showDossierDrawer.value = false
  dossierUser.value = null
  dossierData.value = null
}

const onDocFileChange = (e) => {
  docFile.value = e.target.files[0]
}

const uploadDocument = async () => {
  if (!docFile.value) {
    showError('يرجى اختيار ملف للرفع.')
    return
  }
  uploadingDoc.value = true
  try {
    const fd = new FormData()
    fd.append('title', docUploadForm.title)
    fd.append('document_type', docUploadForm.document_type)
    fd.append('file', docFile.value)
    if (docUploadForm.expiry_date) fd.append('expiry_date', docUploadForm.expiry_date)
    if (docUploadForm.notes) fd.append('notes', docUploadForm.notes)

    const res = await apiClient.post(`/employees/${dossierUser.value.id}/dossier/documents`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })

    showSuccess('تم رفع المستند وحفظه في ملف الموظف بنجاح.')

    // Refresh dossier documents list
    if (dossierData.value) {
      dossierData.value.documents = [...(dossierData.value.documents || []), res.data.document]
    }

    // Reset form
    docUploadForm.title = ''
    docUploadForm.document_type = 'id_card'
    docUploadForm.expiry_date = ''
    docUploadForm.notes = ''
    docFile.value = null
  } catch (err) {
    showError(err.response?.data?.message || 'فشل رفع المستند.')
  } finally {
    uploadingDoc.value = false
  }
}

const deleteDocument = async (docId) => {
  if (!confirm('هل أنت متأكد من حذف هذا المستند من ملف الموظف؟')) return
  try {
    await apiClient.delete(`/employees/${dossierUser.value.id}/dossier/documents/${docId}`)
    showSuccess('تم حذف المستند بنجاح.')
    if (dossierData.value?.documents) {
      dossierData.value.documents = dossierData.value.documents.filter(d => d.id !== docId)
    }
  } catch (err) {
    showError('فشل حذف المستند.')
  }
}

const saveMedicalRecord = async () => {
  savingMedical.value = true
  try {
    const res = await apiClient.post(`/employees/${dossierUser.value.id}/dossier/medical-record`, { ...medicalForm })
    showSuccess('تم تحديث الملف الطبي للموظف بنجاح.')
    if (dossierData.value) {
      dossierData.value.medical_record = res.data.medical_record
    }
  } catch (err) {
    showError(err.response?.data?.message || 'فشل حفظ الملف الطبي.')
  } finally {
    savingMedical.value = false
  }
}
</script>
