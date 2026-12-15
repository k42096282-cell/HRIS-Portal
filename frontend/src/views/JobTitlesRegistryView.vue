<template>
  <div class="p-6 space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between flex-wrap gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">قائمة المسميات الوظيفية / Job Titles Registry</h1>
        <p class="text-sm text-slate-500 mt-0.5">Manage the taxonomy of job titles, hierarchy, and job description specs across all subsidiaries.</p>
      </div>
      <div class="flex items-center gap-2.5">
        <button
          @click="showAddCompanyModal = true"
          class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold shadow-xs cursor-pointer transition"
        >
          <Building2 class="w-4 h-4 text-[#365895]" />
          <span class="hidden sm:inline">Add Company</span>
        </button>
        <button
          @click="showCsvModal = true"
          class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold shadow-xs cursor-pointer transition"
        >
          <FileSpreadsheet class="w-4 h-4 text-emerald-600" />
          <span class="hidden sm:inline">Import CSV</span>
        </button>
        <button
          @click="openAddModal"
          class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#365895] hover:bg-blue-800 text-white text-sm font-semibold shadow-xs cursor-pointer transition"
        >
          <Plus class="w-4 h-4" />
          Add Job Title
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="flex items-center gap-3 flex-wrap">
      <select v-model="filterCompanyId" @change="fetchTitles(1)" class="rounded-xl border border-gray-200 px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-[#365895] focus:outline-none">
        <option value="">All Companies (جميع الشركات)</option>
        <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
      <div class="relative flex-1 min-w-52">
        <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" />
        <input
          v-model="search"
          @input="onSearch"
          type="text"
          placeholder="Search title, department, or division..."
          class="w-full rounded-xl border border-gray-200 pl-9 pr-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none"
        />
      </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
      <div class="bg-white rounded-2xl p-4 border border-gray-200/80 shadow-xs hover:shadow-sm transition-shadow">
        <div class="flex items-center justify-between mb-2">
          <Briefcase class="w-5 h-5 text-[#365895] opacity-70" />
        </div>
        <div class="text-2xl font-bold text-[#365895]">{{ titles.length }}</div>
        <div class="text-xs text-slate-500 mt-0.5 font-medium">Total Titles</div>
      </div>
      <div class="bg-white rounded-2xl p-4 border border-gray-200/80 shadow-xs hover:shadow-sm transition-shadow">
        <div class="flex items-center justify-between mb-2">
          <FileText class="w-5 h-5 text-amber-500 opacity-70" />
        </div>
        <div class="text-2xl font-bold text-amber-600">{{ withPdfCount }}</div>
        <div class="text-xs text-slate-500 mt-0.5 font-medium">JD Specs Uploaded</div>
      </div>
      <div class="bg-white rounded-2xl p-4 border border-gray-200/80 shadow-xs hover:shadow-sm transition-shadow">
        <div class="flex items-center justify-between mb-2">
          <Building2 class="w-5 h-5 text-emerald-500 opacity-70" />
        </div>
        <div class="text-2xl font-bold text-emerald-600">{{ companies.length }}</div>
        <div class="text-xs text-slate-500 mt-0.5 font-medium">Companies</div>
      </div>
      <div class="bg-white rounded-2xl p-4 border border-gray-200/80 shadow-xs hover:shadow-sm transition-shadow">
        <div class="flex items-center justify-between mb-2">
          <Layers class="w-5 h-5 text-slate-400 opacity-70" />
        </div>
        <div class="text-2xl font-bold text-slate-700">{{ uniqueDivisions }}</div>
        <div class="text-xs text-slate-500 mt-0.5 font-medium">Unique Divisions</div>
      </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
      <div v-if="loading" class="p-12 flex items-center justify-center">
        <div class="w-8 h-8 rounded-full border-2 border-[#365895] border-t-transparent animate-spin"></div>
      </div>
      <div v-else-if="titles.length === 0" class="p-12 text-center text-slate-400">
        <Briefcase class="w-12 h-12 mx-auto mb-3 opacity-30" />
        <p class="font-medium text-slate-600">No job titles found.</p>
        <p class="text-sm mt-1">Click "Add Job Title" or import a CSV to populate the taxonomy.</p>
      </div>
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-sm whitespace-nowrap">
          <thead class="bg-slate-50/75 text-xs uppercase text-slate-500 border-b border-gray-200/80">
            <tr>
              <th class="px-6 py-4 font-semibold">Job Title (EN / AR)</th>
              <th class="px-6 py-4 font-semibold">Company</th>
              <th class="px-6 py-4 font-semibold">Division (الإدارة)</th>
              <th class="px-6 py-4 font-semibold">Dept / Section / Unit</th>
              <th class="px-6 py-4 font-semibold">Grade</th>
              <th class="px-6 py-4 font-semibold">JD File</th>
              <th class="px-6 py-4 text-right font-semibold">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-for="t in titles" :key="t.id" class="hover:bg-slate-50/60 transition-colors group">
              <td class="px-6 py-3.5">
                <div class="font-semibold text-slate-900">{{ t.job_title_en }}</div>
                <div v-if="t.job_title_ar" class="text-xs text-slate-500 font-medium mt-0.5" dir="rtl">{{ t.job_title_ar }}</div>
              </td>
              <td class="px-6 py-3.5">
                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-xs font-medium">
                  {{ t.company?.name || '—' }}
                </span>
              </td>
              <td class="px-6 py-3.5">
                <div class="text-slate-800 font-medium text-xs">{{ t.division || '—' }}</div>
              </td>
              <td class="px-6 py-3.5">
                <div class="text-slate-700 text-xs font-medium">{{ t.department || '—' }}</div>
                <div v-if="t.section || t.unit" class="text-[11px] text-slate-400 mt-0.5">
                  {{ [t.section, t.unit].filter(Boolean).join(' › ') }}
                </div>
              </td>
              <td class="px-6 py-3.5">
                <span v-if="t.job_level" class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 text-xs font-semibold">{{ t.job_level }}</span>
                <span v-else class="text-slate-400 text-xs">—</span>
              </td>
              <td class="px-6 py-3.5">
                <a
                  v-if="t.jd_file_url"
                  :href="t.jd_file_url"
                  target="_blank"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition"
                >
                  <FileText class="w-3.5 h-3.5" />
                  <span>{{ t.jd_file_name || 'View PDF' }}</span>
                </a>
                <span v-else class="text-xs text-slate-400">No PDF</span>
              </td>
              <td class="px-6 py-3.5 text-right">
                <div class="inline-flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                  <button @click="openEditModal(t)" class="p-1.5 text-slate-500 hover:text-[#365895] hover:bg-blue-50 rounded-lg transition cursor-pointer" title="Edit">
                    <Edit3 class="w-4 h-4" />
                  </button>
                  <button @click="confirmDelete(t)" class="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer" title="Delete">
                    <Trash2 class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ============================
         Add/Edit Job Title Modal
         ============================ -->
    <div v-if="showModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4 overflow-y-auto">
      <div class="bg-white rounded-2xl w-full max-w-2xl shadow-xl border border-slate-200 my-8 overflow-hidden">
        <!-- Modal Header -->
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-[#365895]/5 to-transparent">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-[#365895]/10 flex items-center justify-center">
              <Briefcase class="w-5 h-5 text-[#365895]" />
            </div>
            <div>
              <h3 class="text-base font-bold text-slate-900">{{ editingEntry ? 'Edit Job Title' : 'Add New Job Title' }}</h3>
              <p class="text-xs text-slate-500">Configure position taxonomy, hierarchy, and attach job description PDF</p>
            </div>
          </div>
          <button @click="showModal = false" class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer transition">
            <X class="w-5 h-5" />
          </button>
        </div>
        <form @submit.prevent="submitForm" class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Company -->
            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label class="block text-xs font-bold text-slate-700">Company (الشركة) <span class="text-rose-500">*</span></label>
                <button type="button" @click="showAddCompanyModal = true" class="text-[11px] text-[#365895] font-semibold hover:underline">
                  + Add New
                </button>
              </div>
              <select v-model="form.company_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-[#365895] focus:outline-none">
                <option value="" disabled>Select Company</option>
                <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>

            <!-- Job Title EN -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">Job Title (English) <span class="text-rose-500">*</span></label>
              <input v-model="form.job_title_en" required type="text" placeholder="e.g. Senior Operations Specialist" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" />
            </div>

            <!-- Job Title AR -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">Job Title (Arabic / المسمى بالعربي)</label>
              <input v-model="form.job_title_ar" type="text" dir="rtl" placeholder="مثال: أخصائي عمليات رئيسي" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" />
            </div>

            <!-- Division -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">Division (الإدارة)</label>
              <input v-model="form.division" type="text" placeholder="e.g. Operations Division" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" />
            </div>

            <!-- Department -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">Department (القسم)</label>
              <input v-model="form.department" type="text" placeholder="e.g. Fleet Management Department" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" />
            </div>

            <!-- Section -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">Section (الشعبة)</label>
              <input v-model="form.section" type="text" placeholder="e.g. Dispatch Section" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" />
            </div>

            <!-- Unit -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">Unit (الوحدة)</label>
              <input v-model="form.unit" type="text" placeholder="e.g. Route Tracking Unit" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" />
            </div>

            <!-- Job Level / Grade -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">Job Grade / Level (الدرجة الوظيفية)</label>
              <input v-model="form.job_level" type="text" placeholder="e.g. G4, Executive, Specialist" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none" />
            </div>

            <!-- PDF Upload for Vacancy JD -->
            <div class="col-span-1 md:col-span-2 bg-slate-50 border border-dashed border-slate-300 rounded-xl p-4">
              <label class="block text-xs font-bold text-slate-800 mb-1.5 flex items-center gap-1.5">
                <UploadCloud class="w-4 h-4 text-[#365895]" />
                Job Description Document / ملف التوصيف الوظيفي (PDF)
              </label>
              <p class="text-xs text-slate-500 mb-3">Upload the official PDF file containing the full Job Description for this vacancy.</p>
              
              <div v-if="editingEntry && editingEntry.jd_file_url && !selectedPdfFile" class="flex items-center justify-between p-2.5 rounded-lg bg-white border border-slate-200 mb-3">
                <div class="flex items-center gap-2 text-xs font-medium text-slate-700">
                  <FileText class="w-4 h-4 text-rose-600" />
                  <span>Current: {{ editingEntry.jd_file_name || 'Uploaded PDF' }}</span>
                </div>
                <a :href="editingEntry.jd_file_url" target="_blank" class="text-xs text-[#365895] font-semibold hover:underline">
                  View
                </a>
              </div>

              <input
                type="file"
                accept="application/pdf"
                @change="handlePdfUpload"
                class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-[#365895] hover:file:bg-blue-100 cursor-pointer"
              />
              <span v-if="selectedPdfFile" class="block text-[11px] text-emerald-600 font-semibold mt-1.5">
                ✓ Selected: {{ selectedPdfFile.name }} ({{ (selectedPdfFile.size / 1024).toFixed(1) }} KB)
              </span>
            </div>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl border border-gray-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">Cancel</button>
            <button type="submit" :disabled="saving" class="px-5 py-2 rounded-xl bg-[#365895] hover:bg-blue-800 text-white text-sm font-semibold shadow-xs disabled:opacity-50 cursor-pointer flex items-center gap-2 transition">
              <span v-if="saving" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span>{{ saving ? 'Saving...' : (editingEntry ? 'Update Title' : 'Create Title') }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- ============================
         CSV Import Modal
         ============================ -->
    <div v-if="showCsvModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl w-full max-w-lg shadow-xl border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-emerald-500/5 to-transparent">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-emerald-50 flex items-center justify-center">
              <FileSpreadsheet class="w-5 h-5 text-emerald-600" />
            </div>
            <div>
              <h3 class="text-base font-bold text-slate-900">Import Job Titles via CSV</h3>
              <p class="text-xs text-slate-500">Bulk-upload job title entries from a spreadsheet</p>
            </div>
          </div>
          <button @click="showCsvModal = false" class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer transition">
            <X class="w-5 h-5" />
          </button>
        </div>
        <div class="p-6 space-y-5">
          <!-- Expected columns info -->
          <div class="bg-slate-50 rounded-xl border border-slate-200 p-4">
            <p class="text-xs font-bold text-slate-700 mb-2.5 flex items-center gap-1.5">
              <Info class="w-3.5 h-3.5 text-[#365895]" />
              Required CSV Column Headers
            </p>
            <div class="flex flex-wrap gap-1.5">
              <span v-for="col in csvColumns" :key="col" class="inline-block px-2 py-0.5 rounded-md bg-white border border-slate-200 text-xs font-mono font-medium text-slate-700">{{ col }}</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-2.5">Column names are case-insensitive. "Company" should match an existing company name.</p>
          </div>

          <!-- Download template -->
          <button
            @click="downloadCsvTemplate"
            class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-dashed border-[#365895]/40 hover:border-[#365895] text-[#365895] text-sm font-semibold hover:bg-[#365895]/5 cursor-pointer transition"
          >
            <Download class="w-4 h-4" />
            Download Blank Template
          </button>

          <!-- File picker -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Select CSV File</label>
            <input
              ref="csvInputRef"
              type="file"
              accept=".csv,text/csv"
              @change="handleCsvSelect"
              class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer"
            />
            <span v-if="csvFile" class="block text-[11px] text-emerald-600 font-semibold mt-1.5">
              ✓ {{ csvFile.name }} ({{ (csvFile.size / 1024).toFixed(1) }} KB)
            </span>
          </div>

          <!-- Import result -->
          <div v-if="csvResult" class="rounded-xl p-3.5 border text-sm" :class="csvResult.success ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'">
            <p class="font-semibold">{{ csvResult.message }}</p>
            <p v-if="csvResult.imported" class="text-xs mt-1">{{ csvResult.imported }} titles imported successfully.</p>
          </div>

          <div class="flex items-center justify-end gap-3 pt-1">
            <button @click="showCsvModal = false; csvFile = null; csvResult = null" class="px-4 py-2 rounded-xl border border-gray-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">Close</button>
            <button
              @click="submitCsvImport"
              :disabled="!csvFile || importingCsv"
              class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-xs disabled:opacity-50 cursor-pointer flex items-center gap-2 transition"
            >
              <span v-if="importingCsv" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span>{{ importingCsv ? 'Importing...' : 'Import Now' }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- ============================
         Quick Add Company Modal
         ============================ -->
    <div v-if="showAddCompanyModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl w-full max-w-md shadow-xl border border-slate-200 p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-[#365895]/10 flex items-center justify-center">
              <Building2 class="w-4 h-4 text-[#365895]" />
            </div>
            <h3 class="font-bold text-slate-900 text-base">Add New Company</h3>
          </div>
          <button @click="showAddCompanyModal = false" class="text-slate-400 hover:text-slate-600 hover:bg-slate-100 p-1 rounded-lg cursor-pointer transition">
            <X class="w-5 h-5" />
          </button>
        </div>
        <form @submit.prevent="submitAddCompany" class="space-y-3.5">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Company Name (اسم الشركة) <span class="text-rose-500">*</span></label>
            <input
              v-model="newCompanyName"
              required
              type="text"
              placeholder="e.g. The Bridge Marine Services"
              class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#365895] focus:outline-none"
            />
          </div>
          <div class="flex items-center justify-end gap-2.5 pt-2">
            <button type="button" @click="showAddCompanyModal = false" class="px-3.5 py-2 rounded-xl border border-gray-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
              Cancel
            </button>
            <button type="submit" :disabled="savingCompany" class="px-4 py-2 rounded-xl bg-[#365895] hover:bg-blue-800 text-white text-xs font-semibold cursor-pointer disabled:opacity-50 flex items-center gap-2 transition">
              <span v-if="savingCompany" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span>Save Company</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- ============================
         Delete Confirmation Modal
         ============================ -->
    <div v-if="showDeleteConfirm" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl w-full max-w-sm shadow-xl border border-slate-200 p-6 space-y-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center flex-shrink-0">
            <AlertTriangle class="w-5 h-5 text-rose-600" />
          </div>
          <div>
            <h3 class="font-bold text-slate-900">Delete Job Title?</h3>
            <p class="text-sm text-slate-500 mt-0.5">{{ deletingEntry?.job_title_en }}</p>
          </div>
        </div>
        <p class="text-sm text-slate-600">This action cannot be undone. The title and any attached JD PDF will be permanently removed.</p>
        <div class="flex items-center justify-end gap-3">
          <button @click="showDeleteConfirm = false" class="px-4 py-2 rounded-xl border border-gray-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">Cancel</button>
          <button @click="executeDelete" :disabled="saving" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold cursor-pointer disabled:opacity-50 flex items-center gap-2 transition">
            <span v-if="saving" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <span>Delete</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import apiClient from '@/services/api'
import { useToast } from '@/composables/useToast'
import { useDebounce } from '@/composables/useDebounce'
import { Plus, Edit3, Trash2, X, Briefcase, AlertTriangle, Building2, UploadCloud, FileText, FileSpreadsheet, Search, Download, Info, Layers } from 'lucide-vue-next'

const { showSuccess, showError } = useToast()

const titles = ref([])
const companies = ref([])
const loading = ref(false)
const saving = ref(false)
const savingCompany = ref(false)
const search = ref('')
const filterCompanyId = ref('')
const debouncedSearch = useDebounce(search, 300)

const showModal = ref(false)
const showAddCompanyModal = ref(false)
const showDeleteConfirm = ref(false)
const showCsvModal = ref(false)
const editingEntry = ref(null)
const deletingEntry = ref(null)
const selectedPdfFile = ref(null)
const newCompanyName = ref('')

// CSV import state
const csvFile = ref(null)
const csvInputRef = ref(null)
const importingCsv = ref(false)
const csvResult = ref(null)
const csvColumns = ['Job Title', 'Company', 'Division', 'Department', 'Section', 'Unit', 'Job Grade']

const form = reactive({
  company_id: '',
  job_title_en: '',
  job_title_ar: '',
  division: '',
  department: '',
  section: '',
  unit: '',
  job_level: '',
  default_direct_manager_title_id: null,
})

const withPdfCount = computed(() => titles.value.filter(t => !!t.jd_file_url).length)
const uniqueDivisions = computed(() => new Set(titles.value.map(t => t.division).filter(Boolean)).size)

const fetchTitles = async (page = 1) => {
  loading.value = true
  try {
    const params = { page }
    if (filterCompanyId.value) params.company_id = filterCompanyId.value
    if (search.value) params.search = search.value
    const res = await apiClient.get('/job-titles-registry', { params })
    titles.value = res.data?.data || res.data || []
  } catch (err) {
    showError('Failed to load job titles.')
  } finally {
    loading.value = false
  }
}

const fetchCompanies = async () => {
  try {
    const res = await apiClient.get('/companies')
    companies.value = res.data?.data || res.data || []
  } catch {}
}

watch(debouncedSearch, () => {
  fetchTitles(1)
})

const onSearch = () => {
  // debouncedSearch automatically triggers fetchTitles
}

const handlePdfUpload = (e) => {
  const file = e.target.files?.[0]
  if (file) {
    if (file.type !== 'application/pdf') {
      showError('Please upload a valid PDF document.')
      return
    }
    selectedPdfFile.value = file
  }
}

const resetForm = () => {
  selectedPdfFile.value = null
  Object.assign(form, {
    company_id: companies.value[0]?.id || '',
    job_title_en: '',
    job_title_ar: '',
    division: '',
    department: '',
    section: '',
    unit: '',
    job_level: '',
    default_direct_manager_title_id: null,
  })
}

const openAddModal = () => {
  editingEntry.value = null
  resetForm()
  showModal.value = true
}

const openEditModal = (t) => {
  editingEntry.value = t
  selectedPdfFile.value = null
  Object.assign(form, {
    company_id: t.company_id || t.company?.id || '',
    job_title_en: t.job_title_en || '',
    job_title_ar: t.job_title_ar || '',
    division: t.division || '',
    department: t.department || '',
    section: t.section || '',
    unit: t.unit || '',
    job_level: t.job_level || '',
    default_direct_manager_title_id: t.default_direct_manager_title_id || null,
  })
  showModal.value = true
}

const submitForm = async () => {
  saving.value = true
  try {
    const formData = new FormData()
    formData.append('company_id', form.company_id)
    formData.append('job_title_en', form.job_title_en)
    if (form.job_title_ar) formData.append('job_title_ar', form.job_title_ar)
    if (form.division) formData.append('division', form.division)
    if (form.department) formData.append('department', form.department)
    if (form.section) formData.append('section', form.section)
    if (form.unit) formData.append('unit', form.unit)
    if (form.job_level) formData.append('job_level', form.job_level)
    if (selectedPdfFile.value) {
      formData.append('jd_pdf', selectedPdfFile.value)
    }

    if (editingEntry.value) {
      formData.append('_method', 'PUT')
      await apiClient.post(`/job-titles-registry/${editingEntry.value.id}`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' }
      })
      showSuccess('Job title updated successfully.')
    } else {
      await apiClient.post('/job-titles-registry', formData, {
        headers: { 'Content-Type': 'multipart/form-data' }
      })
      showSuccess('Job title created successfully.')
    }
    showModal.value = false
    fetchTitles(1)
  } catch (err) {
    showError(err.response?.data?.message || Object.values(err.response?.data?.errors || {})[0]?.[0] || 'Failed to save.')
  } finally {
    saving.value = false
  }
}

const submitAddCompany = async () => {
  if (!newCompanyName.value.trim()) return
  savingCompany.value = true
  try {
    const res = await apiClient.post('/companies', { name: newCompanyName.value.trim() })
    showSuccess('Company added successfully.')
    newCompanyName.value = ''
    showAddCompanyModal.value = false
    await fetchCompanies()
    if (res.data?.data?.id) {
      form.company_id = res.data.data.id
    }
  } catch (err) {
    showError(err.response?.data?.message || 'Failed to add company.')
  } finally {
    savingCompany.value = false
  }
}

const confirmDelete = (t) => {
  deletingEntry.value = t
  showDeleteConfirm.value = true
}

const executeDelete = async () => {
  saving.value = true
  try {
    await apiClient.delete(`/job-titles-registry/${deletingEntry.value.id}`)
    showSuccess('Job title deleted.')
    showDeleteConfirm.value = false
    fetchTitles(1)
  } catch (err) {
    showError('Failed to delete.')
  } finally {
    saving.value = false
  }
}

// ── CSV Import ──────────────────────────────────────────────
const handleCsvSelect = (e) => {
  const file = e.target.files?.[0]
  if (file) {
    csvFile.value = file
    csvResult.value = null
  }
}

const downloadCsvTemplate = () => {
  const header = csvColumns.join(',')
  const example = '"Senior Operations Manager","The Bridge Holding","Operations Division","Fleet Dept","Dispatch Section","Route Unit","G5"'
  const blob = new Blob([header + '\n' + example], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = 'job_titles_import_template.csv'
  a.click()
  URL.revokeObjectURL(url)
}

const submitCsvImport = async () => {
  if (!csvFile.value) return
  importingCsv.value = true
  csvResult.value = null
  try {
    const formData = new FormData()
    formData.append('csv_file', csvFile.value)
    const res = await apiClient.post('/job-titles-registry/import-csv', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    const data = res.data
    csvResult.value = {
      success: true,
      message: data.message || 'Import completed.',
      imported: data.imported ?? data.count ?? null,
    }
    showSuccess(csvResult.value.message)
    csvFile.value = null
    if (csvInputRef.value) csvInputRef.value.value = ''
    fetchTitles(1)
  } catch (err) {
    const msg = err.response?.data?.message || 'CSV import failed. Please check the file and try again.'
    csvResult.value = { success: false, message: msg }
    showError(msg)
  } finally {
    importingCsv.value = false
  }
}

onMounted(() => {
  fetchCompanies()
  fetchTitles(1)
})
</script>
