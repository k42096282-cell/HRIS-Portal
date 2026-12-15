<template>
  <div class="space-y-6">
    <!-- Header with Subsidiary Filter, Employee JD Download, Builder Actions, and Controls -->
    <div class="bg-white p-6 rounded-2xl border border-gray-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight flex items-center gap-2">
          <span>🏢</span> {{ $t('orgChart.title') }}
        </h1>
        <p class="text-sm text-gray-500 mt-1">
          محرر وبناء الهيكل التنظيمي المؤسسي — تعديل المسميات مباشرة، ربط الصناديق، وإرفاق واستعراض ملفات التوصيف الوظيفي كاملة
        </p>
      </div>

      <div class="flex items-center gap-2.5 flex-wrap">
        <!-- Subsidiary Filter -->
        <div class="flex items-center gap-2">
          <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider hidden sm:inline">الكيان:</span>
          <select
            v-model="selectedCompany"
            @change="fetchLiveOrgChart"
            class="px-3 py-2 rounded-xl border border-gray-300 text-sm font-medium bg-white focus:outline-none focus:ring-2 focus:ring-[#365895] text-gray-700"
          >
            <option value="all">{{ $t('orgChart.allCompanies') }}</option>
            <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
        </div>

        <!-- Employee Quick Download My JD PDF Button -->
        <button
          @click="downloadEmployeeOwnJd"
          :disabled="downloadingOwnJd"
          class="px-3.5 py-2 rounded-xl bg-linear-to-r from-blue-700 to-[#365895] hover:from-blue-800 hover:to-indigo-900 text-white text-sm font-semibold shadow-xs transition cursor-pointer flex items-center gap-1.5 disabled:opacity-50"
          title="تحميل التوصيف الوظيفي الخاص بي كملف PDF"
        >
          <FileText class="w-4 h-4" />
          <span>{{ downloadingOwnJd ? 'جاري التحميل...' : 'تحميل وصفي الوظيفي (PDF)' }}</span>
        </button>

        <!-- Add Box (Builder Action) -->
        <button
          v-if="canManage"
          @click="openAddPositionModal(null)"
          class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-xs transition cursor-pointer flex items-center gap-1.5"
        >
          <Plus class="w-4 h-4" />
          <span>إضافة صندوق وظيفي</span>
        </button>

        <!-- Save Structure (Builder Action) -->
        <button
          v-if="canManage"
          @click="saveCurrentStructure"
          :disabled="savingStructure"
          class="px-3.5 py-2 rounded-xl bg-[#365895] hover:bg-blue-800 text-white text-sm font-semibold shadow-xs transition cursor-pointer flex items-center gap-1.5 disabled:opacity-50"
        >
          <Save class="w-4 h-4" />
          <span>{{ savingStructure ? 'جاري الحفظ...' : 'حفظ الهيكل' }}</span>
        </button>

        <!-- Auto-Layout / Tree Realignment -->
        <button
          @click="reorganizeTreeLayout"
          :disabled="reorganizing"
          class="px-3.5 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold shadow-xs transition cursor-pointer flex items-center gap-1.5 disabled:opacity-50"
          title="إعادة توزيع وترتيب الصناديق بشكل شجري متناسق بدون تداخل"
        >
          <Sparkles class="w-4 h-4 text-amber-500" />
          <span>{{ reorganizing ? 'جاري الترتيب...' : 'ترتيب شجري' }}</span>
        </button>

        <!-- Visio / PDF Org Chart Converter Upload -->
        <button
          v-if="canManage"
          @click="showUploadModal = true"
          class="px-3 py-2 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 text-sm font-semibold transition cursor-pointer flex items-center gap-1.5"
        >
          <UploadCloud class="w-4 h-4 text-[#365895]" />
          <span>استيراد Visio/PDF</span>
        </button>

        <button
          @click="resetHierarchyView"
          class="px-3 py-2 rounded-xl border border-gray-200 bg-gray-50 text-gray-700 text-sm font-semibold hover:bg-gray-100 transition cursor-pointer flex items-center gap-1.5"
        >
          <span>🎯</span> {{ $t('orgChart.resetView') }}
        </button>
      </div>
    </div>

    <!-- Interactive Org Chart Canvas Container -->
    <div class="relative bg-slate-50 border border-gray-200 rounded-2xl h-[720px] overflow-hidden shadow-inner flex flex-col">
      <!-- Status Legend & Builder Controls Hint -->
      <div class="absolute top-4 start-4 z-10 bg-white/95 backdrop-blur-xs border border-gray-200 px-3.5 py-2 rounded-xl shadow-xs text-xs flex items-center gap-3">
        <div class="flex items-center gap-1.5">
          <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
          <span class="font-medium text-gray-700">موظف مسكن</span>
        </div>
        <div class="flex items-center gap-1.5">
          <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
          <span class="font-medium text-gray-700">منصب شاغر</span>
        </div>
        <div class="flex items-center gap-1.5 border-s border-gray-200 ps-2.5 text-slate-500">
          <span>إجمالي الصناديق: <strong>{{ nodes.length }}</strong></span>
        </div>
      </div>

      <!-- Quick Hint Bar on bottom left -->
      <div class="absolute bottom-4 start-4 z-10 bg-white/90 backdrop-blur-xs border border-gray-200 px-3 py-1.5 rounded-xl shadow-xs text-[11px] text-slate-600 flex items-center gap-2">
        <span>💡</span>
        <span>انقر مرتين على المسمى لتعديله مباشرة، اسحب لربط الصناديق، أو انقر على <strong>📄 الملف</strong> لاستعراض المستند بالكامل.</span>
      </div>

      <!-- Canvas Flow -->
      <div class="flex-1 w-full h-full">
        <VueFlow
          v-model:nodes="nodes"
          v-model:edges="chartEdges"
          :default-viewport="{ zoom: 0.8, x: 80, y: 30 }"
          :min-zoom="0.1"
          :max-zoom="1.8"
          fit-view-on-init
          class="bg-pattern"
          @node-click="handleNodeClick"
          @connect="onConnect"
        >
          <Background pattern-color="#CBD5E1" :gap="20" />
          <Controls position="bottom-right" />

          <!-- Custom Node Template with Inline Title Editing, Handles & Attached File Status -->
          <template #node-custom="{ data, id }">
            <div
              :class="[
                'w-76 bg-white rounded-2xl shadow-md border transition-all duration-200 cursor-pointer overflow-hidden group select-none relative',
                isSelected(data.id) ? 'ring-2 ring-[#365895] border-[#365895] shadow-xl' : 'border-gray-200/90 hover:border-[#365895]/60 hover:shadow-lg'
              ]"
            >
              <!-- Top Target Handle (Incoming Reporting Line from Manager) -->
              <Handle
                type="target"
                :position="Position.Top"
                class="!w-3.5 !h-3.5 !bg-[#365895] !border-2 !border-white shadow-sm hover:scale-125 transition-transform"
              />

              <!-- Top Accent Header Bar -->
              <div
                :class="[
                  'h-2.5 w-full',
                  isExecutive(data.title) ? 'bg-gradient-to-r from-blue-900 to-indigo-800' : (data.companyId === 1 ? 'bg-[#365895]' : 'bg-indigo-600')
                ]"
              ></div>

              <div class="p-3.5 space-y-2.5">
                <!-- Entity Badge & ID -->
                <div class="flex items-center justify-between">
                  <span
                    :class="[
                      'text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded-md truncate max-w-[170px]',
                      data.companyId === 1 ? 'bg-[#365895]/10 text-[#365895]' : 'bg-indigo-50 text-indigo-700'
                    ]"
                  >
                    {{ data.companyName }}
                  </span>
                  <div class="flex items-center gap-1.5">
                    <span v-if="data.file_url" class="text-[10px] text-emerald-600 font-bold bg-emerald-50 px-1.5 py-0.5 rounded" title="ملف التوصيف مرفق">
                      📄 PDF
                    </span>
                    <span class="text-[11px] text-gray-400 font-mono">#{{ data.id }}</span>
                  </div>
                </div>

                <!-- Position Job Title with Direct Inline Editing -->
                <div class="space-y-1">
                  <!-- Inline Edit Mode -->
                  <div v-if="editingTitleId === data.id" class="flex items-center gap-1.5" @click.stop>
                    <input
                      v-model="inlineTitleValue"
                      @keydown.enter.prevent="saveDirectTitle(data.id)"
                      @keydown.esc="cancelDirectTitle"
                      type="text"
                      class="flex-1 px-2.5 py-1 border-2 border-[#365895] rounded-lg text-xs font-bold text-gray-900 bg-blue-50/40 focus:outline-none"
                    />
                    <button
                      @click.stop="saveDirectTitle(data.id)"
                      class="p-1 rounded-md bg-[#365895] text-white hover:bg-blue-800 cursor-pointer"
                      title="حفظ المسمى"
                    >
                      <Check class="w-3.5 h-3.5" />
                    </button>
                    <button
                      @click.stop="cancelDirectTitle"
                      class="p-1 rounded-md bg-gray-200 text-gray-700 hover:bg-gray-300 cursor-pointer"
                      title="إلغاء"
                    >
                      <X class="w-3.5 h-3.5" />
                    </button>
                  </div>

                  <!-- Normal Display Mode -->
                  <div v-else class="flex items-start justify-between gap-1 group/title">
                    <h3
                      @dblclick.stop="startDirectTitleEdit(data)"
                      class="font-bold text-gray-900 text-sm leading-snug group-hover:text-[#365895] transition-colors"
                      title="انقر مرتين لتعديل المسمى مباشرة"
                    >
                      {{ data.title }}
                    </h3>
                    <button
                      v-if="canManage"
                      @click.stop="startDirectTitleEdit(data)"
                      class="opacity-0 group-hover/title:opacity-100 p-1 text-gray-400 hover:text-[#365895] transition cursor-pointer shrink-0"
                      title="تعديل المسمى الوظيفي مباشرة"
                    >
                      <Pencil class="w-3 h-3" />
                    </button>
                  </div>

                  <p class="text-xs text-gray-500 mt-0.5 flex items-center gap-1 truncate">
                    <span>🏢</span> {{ data.department }}
                  </p>
                </div>

                <!-- Assigned Employee / Occupant Pill -->
                <div class="pt-2 border-t border-gray-100 flex items-center justify-between text-xs">
                  <div class="flex items-center gap-1.5 truncate max-w-[160px]">
                    <span
                      class="w-2 h-2 rounded-full shrink-0"
                      :class="data.holderName && data.holderName !== 'Vacant Position' ? 'bg-emerald-500' : 'bg-amber-400'"
                    ></span>
                    <span class="text-gray-700 font-medium truncate text-[11px]">
                      {{ data.holderName && data.holderName !== 'Vacant Position' ? data.holderName : 'منصب شاغر' }}
                    </span>
                  </div>
                  <span class="text-[10px] font-mono text-gray-400">
                    {{ data.holderEmployeeId || ('VAC-' + data.id) }}
                  </span>
                </div>

                <!-- Card Quick Actions Bar -->
                <div class="pt-2 border-t border-gray-100/80 flex items-center justify-between gap-1 text-[11px]">
                  <!-- Add Subordinate Box -->
                  <button
                    v-if="canManage"
                    @click.stop="openAddPositionModal(data.id)"
                    class="px-2 py-1 rounded-lg bg-blue-50 text-[#365895] hover:bg-blue-100 font-semibold transition cursor-pointer flex items-center gap-1"
                    title="إضافة صندوق وظيفي يتبع لهذا المنصب"
                  >
                    <Plus class="w-3 h-3" />
                    <span>مرؤوس</span>
                  </button>

                  <!-- View Full Attached Document & Workspace -->
                  <button
                    @click.stop="openWorkspaceDrawer(data)"
                    class="px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-[#365895] hover:text-white text-gray-700 font-semibold transition cursor-pointer flex items-center gap-1"
                    title="استعراض وإرفاق ملف التوصيف الوظيفي كاملاً"
                  >
                    <FileText class="w-3 h-3" />
                    <span>{{ data.file_url ? 'استعراض الملف' : 'إرفاق ملف' }}</span>
                  </button>

                  <!-- Delete Box -->
                  <button
                    v-if="canManage"
                    @click.stop="confirmDeletePosition(data)"
                    class="p-1 rounded-lg hover:bg-rose-50 text-gray-400 hover:text-rose-600 transition cursor-pointer"
                    title="حذف الصندوق الوظيفي"
                  >
                    <Trash2 class="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>

              <!-- Bottom Source Handle (Outgoing Reporting Line to Subordinates) -->
              <Handle
                type="source"
                :position="Position.Bottom"
                class="!w-3.5 !h-3.5 !bg-[#365895] !border-2 !border-white shadow-sm hover:scale-125 transition-transform"
              />
            </div>
          </template>
        </VueFlow>
      </div>
    </div>

    <!-- Visio / PDF Org Chart Auto-Converter Modal -->
    <div v-if="showUploadModal" class="fixed inset-0 z-50 overflow-hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl w-full max-w-lg shadow-2xl border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
          <div>
            <h3 class="font-bold text-slate-900 text-base">تحويل الهيكل التنظيمي التلقائي / Org Chart Converter</h3>
            <p class="text-xs text-slate-500">Upload a Visio (.vsdx, .vsd) or PDF organizational chart</p>
          </div>
          <button @click="showUploadModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
        </div>

        <form @submit.prevent="submitUploadChart" class="p-6 space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Company / Entity (الشركة التابعة)</label>
            <select v-model="uploadCompanyId" class="w-full px-3 py-2 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895] bg-white">
              <option value="">All Companies / الشركة القابضة والتابعة</option>
              <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
          </div>

          <div class="border-2 border-dashed border-slate-300 hover:border-[#365895] rounded-2xl p-6 text-center transition cursor-pointer bg-slate-50">
            <UploadCloud class="w-10 h-10 mx-auto text-[#365895] mb-2 opacity-80" />
            <p class="text-xs font-bold text-slate-700">اختر ملف الهيكل التنظيمي (Visio أو PDF)</p>
            <p class="text-[11px] text-slate-400 mt-1">Supports: .vsdx, .vsd, .pdf (Max: 20MB)</p>
            <input
              type="file"
              accept=".vsdx,.vsd,.pdf"
              @change="onFileSelected"
              required
              class="mt-3 block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#365895] file:text-white hover:file:bg-blue-800 cursor-pointer"
            />
            <span v-if="selectedFile" class="block text-xs text-emerald-600 font-semibold mt-2">
              ✓ تم اختيار: {{ selectedFile.name }}
            </span>
          </div>

          <div class="p-3 bg-blue-50 border border-blue-200/80 rounded-xl text-xs text-blue-900 leading-relaxed">
            ⚡ <strong>التحويل التلقائي:</strong> يقوم النظام باستخراج الصناديق وربط خطوط التبعية وتوليد التوصيف الوظيفي تلقائياً في قاعدة البيانات.
          </div>

          <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
            <button type="button" @click="showUploadModal = false" class="px-4 py-2 border border-slate-300 rounded-xl text-xs font-semibold text-slate-700">إلغاء</button>
            <button type="submit" :disabled="uploading" class="px-5 py-2 bg-[#365895] hover:bg-blue-800 text-white rounded-xl text-xs font-semibold flex items-center gap-2 shadow-xs cursor-pointer disabled:opacity-50">
              <span v-if="uploading" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span>{{ uploading ? 'جاري التحليل والتحويل...' : 'تحويل وإنشاء المخطط' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal: Add New Organizational Box (Node) -->
    <div v-if="showAddModal" class="fixed inset-0 z-50 overflow-hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl w-full max-w-xl shadow-2xl border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
          <div>
            <h3 class="font-bold text-slate-900 text-base">إضافة صندوق وظيفي جديد في الهيكل</h3>
            <p class="text-xs text-slate-500">إنشاء صندوق وظيفي جديد وربط تبعيته الإدارية وشاغل المنصب</p>
          </div>
          <button @click="showAddModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
        </div>

        <form @submit.prevent="submitCreatePosition" class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">المسمى الوظيفي *</label>
            <input
              v-model="newPosForm.title"
              type="text"
              required
              placeholder="مثال: Senior Financial Analyst"
              class="w-full px-3 py-2 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895]"
            />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">الشركة التابعة *</label>
              <select v-model="newPosForm.company_id" required class="w-full px-3 py-2 border border-gray-300 rounded-xl text-sm bg-white focus:ring-2 focus:ring-[#365895]">
                <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">القسم / الإدارة *</label>
              <input
                v-model="newPosForm.department_name"
                type="text"
                required
                placeholder="مثال: Finance & Accounting"
                class="w-full px-3 py-2 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-[#365895]"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">المدير المباشر (يتبع إلى)</label>
              <select v-model="newPosForm.reports_to_position_id" class="w-full px-3 py-2 border border-gray-300 rounded-xl text-sm bg-white focus:ring-2 focus:ring-[#365895]">
                <option :value="null">(منصب تنفيذي أعلى - لا يتبع لأحد)</option>
                <option v-for="p in allPositionsList" :key="p.id" :value="p.id">
                  {{ p.title }} (#{{ p.id }})
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">شاغل المنصب (الموظف)</label>
              <select v-model="newPosForm.user_id" class="w-full px-3 py-2 border border-gray-300 rounded-xl text-sm bg-white focus:ring-2 focus:ring-[#365895]">
                <option :value="null">(منصب شاغر - غير مسكن)</option>
                <option v-for="u in activeUsersList" :key="u.id" :value="u.id">
                  {{ u.name }} ({{ u.employee_id }})
                </option>
              </select>
            </div>
          </div>

          <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
            <button type="button" @click="showAddModal = false" class="px-4 py-2 border border-slate-300 rounded-xl text-xs font-semibold text-slate-700">إلغاء</button>
            <button type="submit" :disabled="creatingPosition" class="px-5 py-2 bg-[#365895] hover:bg-blue-800 text-white rounded-xl text-xs font-semibold flex items-center gap-2 shadow-xs cursor-pointer disabled:opacity-50">
              <span v-if="creatingPosition" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span>{{ creatingPosition ? 'جاري الإنشاء...' : 'إضافة الصندوق' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Attached Document & Position Details Workspace Drawer (Recognizes & Displays File in its Entirety) -->
    <div
      v-if="drawerOpen"
      class="fixed inset-0 z-50 overflow-hidden bg-black/40 backdrop-blur-xs flex justify-end transition-opacity"
      @click.self="closeDrawer"
    >
      <div class="w-full max-w-4xl bg-white h-full shadow-2xl flex flex-col transform transition-transform">
        
        <!-- Drawer Header -->
        <div class="p-5 bg-slate-50 border-b border-gray-200">
          <div class="flex items-start justify-between">
            <div class="flex-1">
              <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#365895]/10 text-[#365895]">
                  {{ selectedNode?.companyName || 'The Bridge Holding Co.' }}
                </span>
                <span class="text-xs text-gray-500 font-mono">#{{ selectedNode?.id }}</span>
                <span v-if="selectedNode?.file_url" class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-100 text-emerald-800">
                  ✓ ملف التوصيف معتمد ومرفق
                </span>
              </div>

              <!-- Direct Header Title Edit -->
              <div class="flex items-center gap-2 mt-1">
                <h2 v-if="!editingDrawerTitle" class="text-xl font-bold text-gray-900 tracking-tight flex items-center gap-2">
                  <span>{{ editForm.title || selectedNode?.title }}</span>
                  <button
                    v-if="canManage"
                    @click="editingDrawerTitle = true"
                    class="p-1 text-gray-400 hover:text-[#365895] transition cursor-pointer"
                    title="تعديل المسمى الوظيفي"
                  >
                    <Pencil class="w-4 h-4" />
                  </button>
                </h2>
                <div v-else class="flex items-center gap-2 flex-1 max-w-md">
                  <input
                    v-model="editForm.title"
                    type="text"
                    class="w-full px-3 py-1.5 border-2 border-[#365895] rounded-xl text-sm font-bold text-gray-900 bg-white focus:outline-none"
                  />
                  <button
                    @click="saveDrawerTitleOnly"
                    class="px-3 py-1.5 bg-[#365895] hover:bg-blue-800 text-white rounded-xl text-xs font-bold cursor-pointer"
                  >
                    حفظ
                  </button>
                  <button
                    @click="editingDrawerTitle = false"
                    class="px-2.5 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-xl text-xs font-bold cursor-pointer"
                  >
                    إلغاء
                  </button>
                </div>
              </div>

              <div class="flex items-center gap-4 mt-2 text-xs text-gray-500 flex-wrap">
                <span>🏢 {{ editForm.department || selectedNode?.department }}</span>
                <span>👤 شاغل المنصب: <strong>{{ editForm.holderName !== 'Vacant Position' ? editForm.holderName : 'شاغر' }}</strong></span>
              </div>
            </div>

            <button
              @click="closeDrawer"
              class="h-9 w-9 rounded-xl bg-white border border-gray-200 text-gray-500 hover:text-gray-800 flex items-center justify-center text-sm shadow-xs cursor-pointer shrink-0"
            >
              ✕
            </button>
          </div>
        </div>

        <!-- Drawer Body -->
        <div class="flex-1 overflow-y-auto p-6 space-y-6">
          
          <!-- Loading State -->
          <div v-if="jdLoading" class="py-16 text-center space-y-3">
            <div class="inline-block animate-spin h-8 w-8 border-4 border-[#365895] border-t-transparent rounded-full"></div>
            <p class="text-sm text-gray-500 font-medium">{{ $t('common.loading') }}</p>
          </div>

          <!-- 403 Policy Alert -->
          <div v-else-if="jdDenied" class="p-6 rounded-2xl bg-rose-50 border border-rose-200 text-center space-y-4">
            <div class="h-14 w-14 mx-auto rounded-full bg-rose-100 text-rose-600 flex items-center justify-center text-2xl font-bold shadow-xs">
              🛡️
            </div>
            <div>
              <h3 class="text-base font-bold text-rose-900">{{ $t('orgChart.deniedTitle') }}</h3>
              <p class="text-sm text-rose-700 mt-1 font-medium">
                {{ $t('orgChart.deniedDesc') }}
              </p>
            </div>
          </div>

          <!-- Workspace: Attached File Display & Management -->
          <div v-else class="space-y-6">
            
            <!-- Quick Linking & Manager Assignment Bar -->
            <div v-if="canManage" class="bg-slate-50 border border-slate-200 rounded-xl p-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">
                  التبعية الإدارية / المدير المباشر (Reports To)
                </label>
                <select
                  v-model="editForm.reportsToId"
                  @change="onReportingLineChange"
                  class="w-full px-3 py-1.5 border border-gray-300 rounded-xl text-xs bg-white focus:ring-2 focus:ring-[#365895]"
                >
                  <option :value="null">(منصب تنفيذي أعلى - لا يتبع لأحد)</option>
                  <option
                    v-for="p in allPositionsList.filter(x => x.id !== selectedNode?.id)"
                    :key="p.id"
                    :value="p.id"
                  >
                    {{ p.title }} (#{{ p.id }})
                  </option>
                </select>
                <span class="text-[10px] text-slate-400 mt-0.5 block">تغيير المدير المباشر يعيد رسم خط التبعية فوراً.</span>
              </div>

              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">
                  تسكين شاغل المنصب (Incumbent Employee)
                </label>
                <select
                  v-model="editForm.userId"
                  @change="onIncumbentChange"
                  class="w-full px-3 py-1.5 border border-gray-300 rounded-xl text-xs bg-white focus:ring-2 focus:ring-[#365895]"
                >
                  <option :value="null">(منصب شاغر - غير مسكن)</option>
                  <option v-for="u in activeUsersList" :key="u.id" :value="u.id">
                    {{ u.name }} ({{ u.employee_id }})
                  </option>
                </select>
                <span class="text-[10px] text-slate-400 mt-0.5 block">تحديد الموظف يربطه بالمنصب في دليل الحسابات.</span>
              </div>
            </div>

            <!-- Attached File Viewer: Displays Document in its Entirety -->
            <div v-if="editForm.fileUrl" class="space-y-3">
              <div class="flex items-center justify-between bg-white border border-gray-200 rounded-xl p-3 shadow-xs">
                <div class="flex items-center gap-2.5">
                  <span class="p-2 rounded-lg bg-rose-50 text-rose-600">
                    <FileText class="w-5 h-5" />
                  </span>
                  <div>
                    <h4 class="text-xs font-bold text-gray-900">{{ editForm.fileName || 'Job_Description.pdf' }}</h4>
                    <p class="text-[11px] text-emerald-600 font-medium">ملف التوصيف الوظيفي المعتمد للمنصب</p>
                  </div>
                </div>

                <div class="flex items-center gap-2">
                  <!-- Download Link -->
                  <a
                    :href="editForm.fileUrl"
                    download
                    target="_blank"
                    class="px-3 py-1.5 bg-[#365895] hover:bg-blue-800 text-white rounded-lg text-xs font-semibold shadow-xs flex items-center gap-1.5 transition"
                  >
                    <span>تحميل كملف PDF</span>
                  </a>

                  <!-- Replace File Trigger -->
                  <label v-if="canManage" class="px-3 py-1.5 border border-gray-300 hover:bg-gray-50 text-gray-700 rounded-lg text-xs font-semibold cursor-pointer transition flex items-center gap-1">
                    <span>استبدال الملف</span>
                    <input type="file" accept=".pdf" @change="onFileAttachSelected" class="hidden" />
                  </label>
                </div>
              </div>

              <!-- Embedded PDF Viewer (Displays File in its Entirety) -->
              <div class="rounded-2xl border border-gray-300 overflow-hidden shadow-inner bg-slate-100">
                <iframe
                  :src="editForm.fileUrl"
                  class="w-full h-[640px] border-0"
                  title="Full Job Description Document"
                ></iframe>
              </div>
            </div>

            <!-- Empty State: No File Attached Yet -> Immediate Drag & Drop Uploader -->
            <div v-else class="space-y-4">
              <div class="border-2 border-dashed border-slate-300 hover:border-[#365895] rounded-2xl p-10 text-center transition bg-slate-50">
                <FileText class="w-12 h-12 mx-auto text-[#365895] mb-3 opacity-80" />
                <h4 class="text-sm font-bold text-slate-800">لم يتم إرفاق ملف توصيف وظيفي رسمي لهذا الصندوق بعد</h4>
                <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                  ارفع ملف التوصيف الوظيفي المعتمد (PDF) ليقوم النظام بالتعرف عليه وعرضه بالكامل داخل هذا الصندوق.
                </p>

                <div v-if="canManage" class="mt-5 max-w-sm mx-auto space-y-3">
                  <input
                    type="file"
                    accept=".pdf"
                    @change="onFileAttachSelected"
                    class="block w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#365895] file:text-white hover:file:bg-blue-800 cursor-pointer"
                  />
                  <button
                    v-if="selectedAttachFile"
                    @click="uploadAttachedFile"
                    :disabled="attachingFile"
                    class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer flex items-center justify-center gap-2 transition disabled:opacity-50"
                  >
                    <span v-if="attachingFile" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                    <span>{{ attachingFile ? 'جاري رفع الملف...' : 'تثبيت وعرض الملف بالكامل' }}</span>
                  </button>
                </div>
              </div>
            </div>

          </div>

        </div>

        <!-- Drawer Footer Actions -->
        <div class="p-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between">
          <button
            @click="closeDrawer"
            class="px-4 py-2 rounded-xl border border-gray-300 bg-white text-gray-700 text-xs font-semibold hover:bg-gray-100 transition cursor-pointer"
          >
            {{ $t('common.close') }}
          </button>

          <div v-if="canManage" class="flex items-center gap-2">
            <button
              @click="confirmDeletePosition(selectedNode)"
              class="px-3 py-2 border border-rose-300 text-rose-700 hover:bg-rose-50 text-xs font-semibold rounded-xl cursor-pointer transition"
            >
              حذف الصندوق
            </button>
          </div>
        </div>

      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { VueFlow, useVueFlow, Handle, Position } from '@vue-flow/core'
import { Background } from '@vue-flow/background'
import { Controls } from '@vue-flow/controls'
import { Plus, Save, Sparkles, UploadCloud, Trash2, Pencil, FileText, Check, X } from 'lucide-vue-next'
import apiClient from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import '@vue-flow/core/dist/style.css'
import '@vue-flow/core/dist/theme-default.css'
import '@vue-flow/controls/dist/style.css'

const authStore = useAuthStore()
const { showSuccess, showError } = useToast()
const { fitView } = useVueFlow()

const canManage = computed(() => authStore.isSuperAdmin || authStore.isHrAdmin)

const selectedCompany = ref('all')
const companies = ref([])
const activeUsersList = ref([])
const allPositionsList = ref([])

const nodes = ref([])
const chartEdges = ref([])

const drawerOpen = ref(false)
const selectedNode = ref(null)
const jdLoading = ref(false)
const jdDenied = ref(false)
const editingDrawerTitle = ref(false)

const editingTitleId = ref(null)
const inlineTitleValue = ref('')

const showUploadModal = ref(false)
const uploadCompanyId = ref('')
const selectedFile = ref(null)
const uploading = ref(false)

const showAddModal = ref(false)
const creatingPosition = ref(false)
const savingStructure = ref(false)
const reorganizing = ref(false)
const downloadingOwnJd = ref(false)

const selectedAttachFile = ref(null)
const attachingFile = ref(false)

const newPosForm = ref({
  title: '',
  company_id: 1,
  department_name: '',
  reports_to_position_id: null,
  user_id: null,
})

const editForm = ref({
  title: '',
  companyId: 1,
  companyName: '',
  department: '',
  reportsToId: null,
  userId: null,
  holderName: '',
  fileUrl: null,
  fileName: null,
})

const isExecutive = (title = '') => {
  const t = title.toLowerCase()
  return t.includes('chief') || t.includes('ceo') || t.includes('cfo') || t.includes('coo') || t.includes('director') || t.includes('advisor')
}

const isSelected = (id) => selectedNode.value?.id === id

// Fetch metadata lists
const fetchMetadata = async () => {
  try {
    const [compRes, usersRes, posRes] = await Promise.all([
      apiClient.get('/companies').catch(() => ({ data: [] })),
      apiClient.get('/users', { params: { per_page: 200 } }).catch(() => ({ data: [] })),
      apiClient.get('/positions').catch(() => ({ data: [] })),
    ])

    companies.value = compRes.data?.data || compRes.data || []
    activeUsersList.value = usersRes.data?.data || usersRes.data || []
    allPositionsList.value = posRes.data || []
  } catch {}
}

// Fetch live org chart
const fetchLiveOrgChart = async () => {
  try {
    const params = {}
    if (selectedCompany.value && selectedCompany.value !== 'all') {
      params.company_id = selectedCompany.value
    }
    const res = await apiClient.get('/org-chart', { params })

    if (res.data?.converted_nodes && res.data.converted_nodes.length > 0) {
      nodes.value = res.data.converted_nodes.map(n => ({
        ...n,
        type: 'custom',
      }))

      chartEdges.value = (res.data.converted_edges || []).map(e => ({
        ...e,
        sourceHandle: 'bottom',
        targetHandle: 'top',
        type: 'smoothstep',
        style: { stroke: '#365895', strokeWidth: 2 }
      }))

      setTimeout(() => fitView({ padding: 0.2, duration: 500 }), 100)
    }
  } catch (err) {
    showError('فشل تحميل الهيكل التنظيمي')
  }
}

// Interactive connection drag handler (Establishing connections)
const onConnect = (params) => {
  if (params.source === params.target) return

  const sourceId = Number(params.source)
  const targetId = Number(params.target)

  const targetNode = nodes.value.find(n => n.id === params.target)
  if (targetNode) {
    targetNode.data.reportsToId = sourceId
  }

  chartEdges.value = chartEdges.value.filter(e => e.target !== params.target)

  chartEdges.value.push({
    id: `e-${sourceId}-${targetId}`,
    source: params.source,
    target: params.target,
    sourceHandle: 'bottom',
    targetHandle: 'top',
    type: 'smoothstep',
    style: { stroke: '#365895', strokeWidth: 2 }
  })

  // Synchronize backend reporting line
  apiClient.put(`/positions/${targetId}`, { reports_to_position_id: sourceId }).catch(() => {})

  showSuccess('تم توصيل خط التبعية الإدارية بنجاح')
}

// Node click opens the Drawer Workspace
const handleNodeClick = (event) => {
  openWorkspaceDrawer(event.node.data)
}

// Direct Inline Title Editing on the Node Card
const startDirectTitleEdit = (nodeData) => {
  editingTitleId.value = nodeData.id
  inlineTitleValue.value = nodeData.title
}

const cancelDirectTitle = () => {
  editingTitleId.value = null
  inlineTitleValue.value = ''
}

const saveDirectTitle = async (positionId) => {
  const newTitle = inlineTitleValue.value.trim()
  if (!newTitle) return

  try {
    await apiClient.put(`/positions/${positionId}`, { title: newTitle })
    
    // Update node reactively
    const target = nodes.value.find(n => n.id === String(positionId))
    if (target) {
      target.data.title = newTitle
    }
    if (selectedNode.value && selectedNode.value.id === positionId) {
      selectedNode.value.title = newTitle
      editForm.value.title = newTitle
    }

    showSuccess('تم تحديث المسمى الوظيفي مباشرة')
    editingTitleId.value = null
    inlineTitleValue.value = ''
    await fetchMetadata()
  } catch (err) {
    showError('فشل تحديث المسمى الوظيفي')
  }
}

// Open Workspace Drawer to view/attach full document
const openWorkspaceDrawer = async (nodeData) => {
  selectedNode.value = nodeData
  drawerOpen.value = true
  jdLoading.value = true
  jdDenied.value = false
  editingDrawerTitle.value = false
  selectedAttachFile.value = null

  editForm.value.title = nodeData.title || ''
  editForm.value.companyId = nodeData.companyId || 1
  editForm.value.companyName = nodeData.companyName || ''
  editForm.value.department = nodeData.department || ''
  editForm.value.reportsToId = nodeData.reportsToId || null
  editForm.value.userId = nodeData.holderUserId || null
  editForm.value.holderName = nodeData.holderName || 'Vacant Position'
  editForm.value.fileUrl = nodeData.file_url || null
  editForm.value.fileName = nodeData.file_name || null

  try {
    const positionId = nodeData.id
    const response = await apiClient.get(`/job-descriptions/by-position/${positionId}`)
    const jd = response.data?.job_description
    if (jd) {
      if (jd.file_url) {
        editForm.value.fileUrl = jd.file_url
        editForm.value.fileName = jd.file_name
        nodeData.file_url = jd.file_url
      }
    }
  } catch (error) {
    if (error.response && error.response.status === 403) {
      jdDenied.value = true
    }
  } finally {
    jdLoading.value = false
  }
}

const saveDrawerTitleOnly = async () => {
  if (!selectedNode.value) return
  await saveDirectTitle(selectedNode.value.id)
  editingDrawerTitle.value = false
}

// Re-linking Manager from Drawer Dropdown
const onReportingLineChange = async () => {
  if (!selectedNode.value) return
  const positionId = selectedNode.value.id
  const parentId = editForm.value.reportsToId

  try {
    await apiClient.put(`/positions/${positionId}`, { reports_to_position_id: parentId })

    // Update node & edge in canvas
    const targetNode = nodes.value.find(n => n.id === String(positionId))
    if (targetNode) {
      targetNode.data.reportsToId = parentId
    }

    chartEdges.value = chartEdges.value.filter(e => e.target !== String(positionId))
    if (parentId) {
      chartEdges.value.push({
        id: `e-${parentId}-${positionId}`,
        source: String(parentId),
        target: String(positionId),
        sourceHandle: 'bottom',
        targetHandle: 'top',
        type: 'smoothstep',
        style: { stroke: '#365895', strokeWidth: 2 }
      })
    }

    showSuccess('تم تحديث خط التبعية الإدارية بنجاح')
  } catch (err) {
    showError('فشل تحديث التبعية')
  }
}

// Changing Incumbent from Drawer Dropdown
const onIncumbentChange = async () => {
  if (!selectedNode.value) return
  const positionId = selectedNode.value.id

  try {
    await apiClient.put(`/positions/${positionId}`, { user_id: editForm.value.userId })

    const targetNode = nodes.value.find(n => n.id === String(positionId))
    const assignedUser = activeUsersList.value.find(u => u.id === editForm.value.userId)

    if (assignedUser) {
      editForm.value.holderName = assignedUser.name
      if (targetNode) {
        targetNode.data.holderName = assignedUser.name
        targetNode.data.holderEmployeeId = assignedUser.employee_id
        targetNode.data.holderUserId = assignedUser.id
      }
    } else {
      editForm.value.holderName = 'Vacant Position'
      if (targetNode) {
        targetNode.data.holderName = 'Vacant Position'
        targetNode.data.holderEmployeeId = 'VAC-' + positionId
        targetNode.data.holderUserId = null
      }
    }

    showSuccess('تم تحديث تسكين شاغل المنصب')
  } catch (err) {
    showError('فشل تحديث شاغل المنصب')
  }
}

// File Attachment handling
const onFileAttachSelected = (e) => {
  const f = e.target.files?.[0]
  if (f) selectedAttachFile.value = f
}

const uploadAttachedFile = async () => {
  if (!selectedAttachFile.value || !selectedNode.value) return
  attachingFile.value = true

  try {
    const formData = new FormData()
    formData.append('file', selectedAttachFile.value)

    const res = await apiClient.post(`/positions/${selectedNode.value.id}/attach-file`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })

    editForm.value.fileUrl = res.data.file_url
    editForm.value.fileName = res.data.file_name

    // Update node reactively
    const targetNode = nodes.value.find(n => n.id === String(selectedNode.value.id))
    if (targetNode) {
      targetNode.data.file_url = res.data.file_url
      targetNode.data.file_name = res.data.file_name
      targetNode.data.has_file = true
    }

    showSuccess('تم إرفاق ملف التوصيف الوظيفي وعرضه بنجاح')
    selectedAttachFile.value = null
  } catch (err) {
    showError(err.response?.data?.message || 'فشل رفع الملف')
  } finally {
    attachingFile.value = false
  }
}

// Download Current Employee's Own JD as PDF
const downloadEmployeeOwnJd = async () => {
  downloadingOwnJd.value = true
  try {
    const res = await apiClient.get('/job-descriptions/my/download')
    if (res.data?.file_url) {
      window.open(res.data.file_url, '_blank')
      showSuccess('تم فتح وتحميل ملف التوصيف الوظيفي الخاص بك')
    } else if (res.data?.job_description) {
      // If text exists, print formatted window
      const jd = res.data.job_description
      const printWin = window.open('', '_blank')
      printWin.document.write(`
        <html dir="rtl">
          <head>
            <title>${jd.position_title} - Job Description</title>
            <style>
              body { font-family: sans-serif; padding: 40px; color: #1e293b; }
              .header { border-bottom: 2px solid #365895; padding-bottom: 15px; margin-bottom: 25px; }
              h1 { color: #365895; margin: 0; font-size: 22px; }
              .meta { font-size: 13px; color: #64748b; margin-top: 5px; }
              .badge { display: inline-block; background: #e0e7ff; color: #365895; padding: 3px 10px; border-radius: 6px; font-weight: bold; font-size: 12px; }
              .section-title { font-size: 15px; font-weight: bold; margin-top: 20px; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; }
              ul { line-height: 1.8; font-size: 13px; }
            </style>
          </head>
          <body>
            <div class="header">
              <span class="badge">The Bridge Holding Co. - بطاقة توصيف وظيفي رسمي</span>
              <h1>${jd.position_title}</h1>
              <div class="meta">${jd.department_name || 'العمليات'} | ${jd.company_name || 'شركة الجسر القابضة'}</div>
            </div>
            <div class="section-title">الغرض العام من المنصب</div>
            <p>${jd.content_markdown || '—'}</p>
            <div class="section-title">المسؤوليات والمهام الرئيسية</div>
            <ul>
              ${(jd.key_responsibilities || []).map(r => `<li>${r}</li>`).join('')}
            </ul>
            <div class="section-title">الجدارات والمهارات المطلوبة</div>
            <ul>
              ${(jd.required_skills || []).map(s => `<li>${s}</li>`).join('')}
            </ul>
          </body>
        </html>
      `)
      printWin.document.close()
      printWin.print()
      showSuccess('تم إنشاء وثيقة التوصيف الوظيفي للطباعة والحفظ كملف PDF')
    } else {
      showError('لم يتم إرفاق توصيف وظيفي خاص بمنصبك بعد')
    }
  } catch (err) {
    showError(err.response?.data?.message || 'لا يوجد منصب مسكن لحسابك حالياً')
  } finally {
    downloadingOwnJd.value = false
  }
}

// Add New Position Modal
const openAddPositionModal = (parentPosId = null) => {
  newPosForm.value = {
    title: '',
    company_id: selectedCompany.value !== 'all' ? selectedCompany.value : 1,
    department_name: '',
    reports_to_position_id: parentPosId,
    user_id: null,
  }
  showAddModal.value = true
}

const submitCreatePosition = async () => {
  creatingPosition.value = true
  try {
    const payload = {
      title: newPosForm.value.title,
      company_id: newPosForm.value.company_id,
      department_name: newPosForm.value.department_name,
      reports_to_position_id: newPosForm.value.reports_to_position_id,
      user_id: newPosForm.value.user_id,
    }

    await apiClient.post('/positions', payload)
    showSuccess('تمت إضافة الصندوق الوظيفي الجديد بنجاح')
    showAddModal.value = false

    await reorganizeTreeLayout()
    await fetchMetadata()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل إنشاء الصندوق الوظيفي')
  } finally {
    creatingPosition.value = false
  }
}

// Delete Position
const confirmDeletePosition = async (nodeData) => {
  if (!nodeData) return
  if (!confirm(`هل أنت متأكد من حذف صندوق "${nodeData.title}"؟ سيتم نقل تبعية مرؤوسيه إلى المستوى الإداري الأعلى.`)) {
    return
  }

  try {
    await apiClient.delete(`/positions/${nodeData.id}`)
    showSuccess('تم حذف الصندوق الوظيفي وتحديث خطوط التبعية')
    if (drawerOpen.value && selectedNode.value?.id === nodeData.id) {
      closeDrawer()
    }
    await reorganizeTreeLayout()
    await fetchMetadata()
  } catch (err) {
    showError('فشل حذف الصندوق')
  }
}

// Save Full Structure to backend
const saveCurrentStructure = async () => {
  savingStructure.value = true
  try {
    await apiClient.post('/org-chart/save', {
      company_id: selectedCompany.value,
      nodes: nodes.value,
      edges: chartEdges.value,
    })
    showSuccess('تم حفظ الهيكل التنظيمي وروابط التبعية بنجاح')
  } catch (err) {
    showError('فشل حفظ الهيكل')
  } finally {
    savingStructure.value = false
  }
}

// Reorganize Tree Layout
const reorganizeTreeLayout = async () => {
  reorganizing.value = true
  try {
    const res = await apiClient.post('/org-chart/reset-layout', {
      company_id: selectedCompany.value
    })

    if (res.data?.converted_nodes) {
      nodes.value = res.data.converted_nodes.map(n => ({
        ...n,
        type: 'custom',
      }))
      chartEdges.value = (res.data.converted_edges || []).map(e => ({
        ...e,
        sourceHandle: 'bottom',
        targetHandle: 'top',
        type: 'smoothstep',
        style: { stroke: '#365895', strokeWidth: 2 }
      }))

      setTimeout(() => fitView({ padding: 0.2, duration: 500 }), 100)
      showSuccess('تمت إعادة ترتيب الهيكل التنظيمي بشكل شجري متناسق')
    }
  } catch (err) {
    showError('فشل إعادة تنظيم الهيكل')
  } finally {
    reorganizing.value = false
  }
}

const resetHierarchyView = () => {
  fitView({ padding: 0.2, duration: 600 })
}

const closeDrawer = () => {
  drawerOpen.value = false
  selectedNode.value = null
  selectedAttachFile.value = null
}

const onFileSelected = (e) => {
  const f = e.target.files?.[0]
  if (f) selectedFile.value = f
}

const submitUploadChart = async () => {
  if (!selectedFile.value) return
  uploading.value = true
  try {
    const formData = new FormData()
    formData.append('chart_file', selectedFile.value)
    if (uploadCompanyId.value) {
      formData.append('company_id', uploadCompanyId.value)
    }

    const res = await apiClient.post('/org-chart/upload', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })

    showSuccess(res.data.message || 'تم تحويل الهيكل بنجاح.')
    showUploadModal.value = false
    selectedFile.value = null

    if (res.data.converted_nodes?.length > 0) {
      nodes.value = res.data.converted_nodes.map(n => ({ ...n, type: 'custom' }))
      chartEdges.value = (res.data.converted_edges || []).map(e => ({
        ...e,
        sourceHandle: 'bottom',
        targetHandle: 'top',
        type: 'smoothstep',
        style: { stroke: '#365895', strokeWidth: 2 }
      }))
      setTimeout(() => fitView({ padding: 0.2, duration: 600 }), 100)
    }

    await fetchMetadata()
  } catch (err) {
    showError(err.response?.data?.message || 'فشل تحويل ملف الهيكل.')
  } finally {
    uploading.value = false
  }
}

onMounted(async () => {
  await fetchMetadata()
  await fetchLiveOrgChart()
})
</script>

<style scoped>
.bg-pattern {
  background-color: #f8fafc;
  background-image: radial-gradient(#cbd5e1 1.2px, transparent 1.2px);
  background-size: 24px 24px;
}
</style>
