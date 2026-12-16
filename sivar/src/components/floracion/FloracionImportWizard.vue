<template>
  <div v-if="isOpen" class="fixed inset-0 flex items-center justify-center bg-slate-900/60 z-[100] transition-opacity duration-300">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-5xl mx-4 overflow-hidden border border-slate-100 flex flex-col max-h-[92vh]">
      <!-- Header -->
      <div class="flex justify-between items-center border-b border-slate-100 p-5 bg-slate-50 shrink-0">
        <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wide flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-cenicana" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
          </svg>
          Importación Inteligente de Floración
        </h4>
        <button @click="close" class="text-slate-400 hover:text-slate-600 text-2xl font-bold leading-none">&times;</button>
      </div>

      <!-- Stepper Header -->
      <div class="bg-white border-b border-slate-100 shrink-0">
        <div class="flex items-center px-6 py-4 justify-between">
          <div v-for="s in [1, 2, 3, 4]" :key="s" class="flex items-center gap-2" :class="{ 'opacity-50': step < s }">
            <div :class="[
              'w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold text-white transition-all',
              step === s ? 'bg-cenicana ring-4 ring-cenicana/20' : (step > s ? 'bg-emerald-500' : 'bg-slate-300')
            ]">
              <span v-if="step > s">✓</span>
              <span v-else>{{ s }}</span>
            </div>
            <span class="text-xs font-bold text-slate-600 uppercase" :class="{'text-cenicana': step === s}">
              {{ stepTitles[s-1] }}
            </span>
            <div v-if="s < 4" class="w-8 h-[1px] bg-slate-200 mx-2 hidden sm:block"></div>
          </div>
        </div>
      </div>

      <!-- Content -->
      <div class="p-6 flex-1 bg-slate-50/50 overflow-y-auto">
        
        <!-- STEP 1: Seleccionar Archivo y Hoja -->
        <div v-show="step === 1" class="space-y-6">
          <div class="bg-blue-50 p-4 rounded-xl border border-blue-100">
            <h5 class="text-sm font-bold text-blue-800 mb-1">Paso 1: Seleccione el Archivo de Flores</h5>
            <p class="text-xs text-blue-600 leading-relaxed">
              Suba su archivo Excel (.xlsx/.xls) o ingrese el enlace de Google Sheets. El sistema analizará la estructura y detectará automáticamente qué viveros contiene.
            </p>
          </div>

          <div class="bg-white p-8 rounded-xl border-2 border-dashed border-slate-300 flex flex-col items-center justify-center text-center hover:bg-slate-50 transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 text-slate-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <h5 class="text-sm font-bold text-slate-700 mb-2">Seleccione o arrastre su archivo Excel</h5>
            <p class="text-xs text-slate-500 mb-6 max-w-md">El archivo debe contener el registro de flores con vivero, parcela, variedad, % polen y fecha.</p>
            
            <input type="file" ref="fileInput" accept=".xlsx,.xls" class="hidden" @change="onFileSelected" />
            <button @click="$refs.fileInput.click()" class="bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold uppercase tracking-wider py-2.5 px-6 rounded-lg transition-colors shadow-md">
              Examinar Archivo
            </button>
            <div v-if="file" class="mt-4 text-xs font-bold text-emerald-600 bg-emerald-50 px-3 py-1.5 rounded-lg border border-emerald-100 flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
              {{ file.name }} ({{ (file.size / 1024).toFixed(1) }} KB)
            </div>
          </div>
          
          <div class="flex items-center gap-4 my-4">
            <div class="h-px bg-slate-200 flex-1"></div>
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">O Importar desde Google Sheets</span>
            <div class="h-px bg-slate-200 flex-1"></div>
          </div>

          <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col gap-3">
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Enlace del Google Sheet (Público)</label>
            <div class="flex gap-3">
              <input v-model="googleSheetsUrl" type="url" placeholder="https://docs.google.com/spreadsheets/d/..." class="flex-1 rounded-lg border-slate-300 text-sm focus:border-cenicana focus:ring-cenicana shadow-sm px-4 py-2 outline-none border" />
              <button @click="downloadFromGoogleSheets" :disabled="isDownloadingSheet || !googleSheetsUrl" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold uppercase tracking-wider py-2 px-6 rounded-lg transition-colors shadow-md disabled:opacity-50 flex items-center gap-2">
                <svg v-if="isDownloadingSheet" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                {{ isDownloadingSheet ? 'Descargando...' : 'Descargar' }}
              </button>
            </div>
            <p class="text-xs text-slate-400">Recuerda configurar el documento de Sheets con permisos de "Cualquier usuario que tenga el vínculo puede leer".</p>
          </div>

          <div v-if="sheets.length > 0" class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-3">Seleccione la pestaña (Hoja) del archivo <span class="text-red-500">*</span></label>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
              <button
                v-for="s in sheets"
                :key="s"
                @click="selectedSheet = s"
                :class="[
                  'py-2.5 px-4 rounded-lg text-xs font-bold border transition-all truncate text-left',
                  selectedSheet === s ? 'bg-cenicana text-white border-cenicana shadow-md' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                ]"
                :title="s"
              >
                📄 {{ s }}
              </button>
            </div>
          </div>
        </div>

        <!-- STEP 2: Diagnóstico y Resolución de Viveros -->
        <div v-show="step === 2" class="space-y-6">
          <div class="bg-indigo-50 p-4 rounded-xl border border-indigo-100 flex justify-between items-center">
            <div>
              <h5 class="text-sm font-bold text-indigo-900 mb-1">Paso 2: Diagnóstico de Viveros en el Archivo</h5>
              <p class="text-xs text-indigo-700 leading-relaxed">
                El sistema analizó la pestaña <span class="font-bold underline">{{ selectedSheet }}</span> y encontró los siguientes viveros. Confirme que cada vivero esté correctamente vinculado o use la creación rápida para los que no existan.
              </p>
            </div>
            <button
              @click="scanViveros"
              :disabled="isScanning"
              class="px-3 py-1.5 bg-white border border-indigo-200 text-indigo-700 hover:bg-indigo-100/50 rounded-lg text-xs font-bold shadow-sm flex items-center gap-1.5 shrink-0"
            >
              <svg class="w-4 h-4" :class="{'animate-spin': isScanning}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
              </svg>
              Re-escanear
            </button>
          </div>

          <div v-if="isScanning" class="flex flex-col items-center justify-center py-16">
            <svg class="animate-spin h-10 w-10 text-cenicana mb-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <h5 class="text-sm font-bold text-slate-700">Escaneando viveros y verificando en SIVAR...</h5>
          </div>

          <div v-else-if="detectedViveros.length === 0" class="text-center py-12 bg-white rounded-xl border border-slate-200">
            <p class="text-sm text-slate-500">No se encontraron nombres de viveros en esta hoja.</p>
          </div>

          <div v-else class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                  <th class="px-4 py-3 font-bold text-slate-600 uppercase tracking-wider">Vivero en Excel</th>
                  <th class="px-3 py-3 font-bold text-slate-600 uppercase tracking-wider text-center">Flores</th>
                  <th class="px-3 py-3 font-bold text-slate-600 uppercase tracking-wider">Estado en SIVAR</th>
                  <th class="px-4 py-3 font-bold text-slate-600 uppercase tracking-wider">Vivero Vinculado (Destino)</th>
                  <th class="px-3 py-3 font-bold text-slate-600 uppercase tracking-wider text-right">Acción</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-for="v in detectedViveros" :key="v.excel_name" class="hover:bg-slate-50/70 transition-colors">
                  <!-- Nombre Excel -->
                  <td class="px-4 py-3.5">
                    <div class="font-bold text-slate-800 text-sm font-mono">{{ v.excel_name }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5" v-if="v.caracteres && v.caracteres.length">
                      Caracteres: {{ v.caracteres.join(', ') }}
                    </div>
                  </td>

                  <!-- Conteo Flores -->
                  <td class="px-3 py-3.5 text-center">
                    <span class="inline-block bg-slate-100 font-bold px-2 py-0.5 rounded-full text-slate-700">
                      {{ v.count }}
                    </span>
                  </td>

                  <!-- Estado Badge -->
                  <td class="px-3 py-3.5">
                    <span v-if="viverosMapping[v.excel_name]" class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-1 rounded-md border border-emerald-200">
                      <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Vinculado
                    </span>
                    <span v-else class="inline-flex items-center gap-1 text-[11px] font-bold text-red-700 bg-red-50 px-2 py-1 rounded-md border border-red-200">
                      <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> No Existe en BD
                    </span>
                  </td>

                  <!-- Selector de Vivero -->
                  <td class="px-4 py-3.5">
                    <select
                      v-model="viverosMapping[v.excel_name]"
                      class="w-full bg-white border border-slate-300 text-slate-800 text-xs rounded-lg px-2.5 py-1.5 focus:ring-2 focus:ring-cenicana focus:border-cenicana outline-none"
                    >
                      <option :value="null">-- Ignorar flores de este vivero --</option>
                      <option v-for="sv in allSivarViveros" :key="sv.id" :value="sv.id">
                        {{ sv.identificador_unico }} ({{ sv.hacienda || 'Sin Hda' }} - Lote {{ sv.suerte || '?' }})
                      </option>
                    </select>
                  </td>

                  <!-- Botón Crear Rápido -->
                  <td class="px-3 py-3.5 text-right">
                    <button
                      v-if="!viverosMapping[v.excel_name]"
                      @click="openQuickCreate(v)"
                      class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg text-[11px] shadow-sm flex items-center gap-1 ml-auto transition-colors"
                      title="Crear vivero rápidamente con sus parcelas"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                      </svg>
                      Crear Rápido
                    </button>
                    <span v-else class="text-[10px] text-slate-400 font-medium">Listo</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- STEP 3: Mapeo de Columnas -->
        <div v-show="step === 3" class="space-y-6">
          <div class="bg-amber-50 p-4 rounded-xl border border-amber-100">
            <h5 class="text-sm font-bold text-amber-800 mb-1">Paso 3: Mapeo de Columnas del Archivo</h5>
            <p class="text-xs text-amber-700 leading-relaxed">
              Confirme qué columna de su archivo Excel corresponde a cada campo requerido. Las columnas fueron detectadas automáticamente.
            </p>
          </div>
          
          <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <table class="w-full text-left text-sm">
              <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                  <th class="px-5 py-3 text-[10px] font-bold text-slate-500 uppercase tracking-wider w-1/3">Campo del Sistema</th>
                  <th class="px-5 py-3 text-[10px] font-bold text-slate-500 uppercase tracking-wider w-2/3">Columna en el Archivo</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-for="(label, key) in mappingConfig" :key="key" class="hover:bg-slate-50/50">
                  <td class="px-5 py-3 font-semibold text-slate-700 text-xs flex items-center gap-2">
                    <span v-if="label.required" class="text-red-500 font-bold">*</span>
                    {{ label.title }}
                  </td>
                  <td class="px-5 py-3">
                    <select
                      v-model="mapping[key]"
                      class="w-full bg-white border border-slate-300 text-slate-800 text-xs rounded-lg px-3 py-2 focus:ring-2 focus:ring-cenicana focus:border-cenicana outline-none"
                    >
                      <option value="">-- Ignorar / No Mapear --</option>
                      <option v-for="(col, colIdx) in excelColumns" :key="colIdx + '_' + col" :value="col">{{ col }}</option>
                    </select>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- STEP 4: Validaciones & Finalizar -->
        <div v-show="step === 4" class="space-y-6">
          <div v-if="isValidating" class="flex flex-col items-center justify-center py-16">
            <svg class="animate-spin h-10 w-10 text-cenicana mb-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <h5 class="text-sm font-bold text-slate-700">Analizando y Validando Flores contra Viveros...</h5>
            <p class="text-xs text-slate-500 mt-2">Aplicando reglas de integridad a parcelas, variedades y verificación de duplicados</p>
          </div>
          
          <div v-else-if="validationErrors.length > 0" class="space-y-4">
            <div class="bg-red-50 p-5 rounded-xl border border-red-200 flex items-start gap-4">
              <div class="text-red-600 mt-1 shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
              </div>
              <div>
                <h5 class="text-base font-bold text-red-800">Se encontraron {{ validationErrors.length }} inconsistencias</h5>
                <p class="text-sm text-red-600 mt-1">La importación se ha detenido para proteger la pureza genética de la base de datos. Corrija los datos en su archivo o registre las parcelas faltantes.</p>
              </div>
            </div>
            
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden max-h-80 overflow-y-auto">
              <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 sticky top-0">
                  <tr>
                    <th class="px-4 py-3 font-bold text-slate-500 uppercase w-16 text-center">Fila</th>
                    <th class="px-4 py-3 font-bold text-slate-500 uppercase">Descripción de la Inconsistencia</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <tr v-for="(err, i) in validationErrors" :key="i" class="hover:bg-red-50/30">
                    <td class="px-4 py-3 text-center font-bold text-slate-400 bg-slate-50/50">#{{ err.row }}</td>
                    <td class="px-4 py-3 text-slate-700 font-medium">{{ err.message }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
          
          <!-- Confirmación de Variedades, Proyectos o Caracteres -->
          <div v-else-if="varietyConflicts.length > 0 || projectConflicts.length > 0 || caracterConflicts.length > 0" class="space-y-4">
            <div class="bg-amber-50 p-4 rounded-xl border border-amber-200 flex items-center justify-between">
              <div>
                <h5 class="text-sm font-bold text-amber-800">Confirmación de Nombres</h5>
                <p class="text-xs text-amber-700 mt-0.5">El Excel tiene nombres que difieren o no coinciden exactamente con SIVAR. Seleccione el nombre correcto:</p>
              </div>
              <button
                type="button"
                @click="performValidation"
                :disabled="hasUnresolvedConflicts"
                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold rounded-lg shadow-sm transition-colors shrink-0"
              >
                Confirmar y Validar
              </button>
            </div>

            <!-- Proyectos no reconocidos -->
            <div v-if="projectConflicts.length > 0" class="max-h-48 overflow-y-auto border border-slate-200 rounded-xl">
              <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 sticky top-0">
                  <tr>
                    <th class="px-4 py-2 text-[11px] font-bold text-slate-600 uppercase">Proyecto en Excel</th>
                    <th class="px-4 py-2 text-[11px] font-bold text-slate-600 uppercase">Reemplazar por Proyecto en SIVAR</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                  <tr v-for="p in projectConflicts" :key="p.key" class="hover:bg-slate-50">
                    <td class="px-4 py-2 font-semibold text-rose-700">{{ p.excel_name }}</td>
                    <td class="px-4 py-2">
                      <select
                        v-model="projectResolutions[p.key]"
                        class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-slate-700 bg-white focus:border-emerald-500 focus:outline-none"
                      >
                        <option value="">-- Seleccione proyecto válido --</option>
                        <option v-for="validP in allValidProjects" :key="validP" :value="validP">{{ validP }}</option>
                      </select>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Caracteres no reconocidos -->
            <div v-if="caracterConflicts.length > 0" class="overflow-visible border border-slate-200 rounded-xl">
              <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200">
                  <tr>
                    <th class="px-4 py-2 text-[11px] font-bold text-slate-600 uppercase">Carácter en Excel</th>
                    <th class="px-4 py-2 text-[11px] font-bold text-slate-600 uppercase">Reemplazar por Carácter en SIVAR</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                  <tr v-for="c in caracterConflicts" :key="c.key" class="hover:bg-slate-50">
                    <td class="px-4 py-2 font-semibold text-rose-700">{{ c.excel_name }}</td>
                    <td class="px-4 py-2">
                      <div class="relative">
                        <input
                          type="text"
                          v-model="caracterResolutions[c.key]"
                          @focus="openCaracterDropdown = c.key"
                          @input="openCaracterDropdown = c.key"
                          @blur="closeCaracterDropdownDelayed"
                          placeholder="Escriba o seleccione carácter válido..."
                          class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-slate-700 bg-white focus:border-emerald-500 focus:outline-none"
                        />
                        <ul
                          v-if="openCaracterDropdown === c.key"
                          class="absolute left-0 right-0 top-full mt-1 max-h-48 overflow-y-auto bg-white border border-slate-200 rounded-lg shadow-lg z-50 divide-y divide-slate-100"
                        >
                          <li
                            v-for="validC in filteredCaracteres(caracterResolutions[c.key])"
                            :key="validC"
                            @mousedown.prevent="selectCaracter(c.key, validC)"
                            class="px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 cursor-pointer"
                          >
                            {{ validC }}
                          </li>
                          <li
                            v-if="!allValidCaracteres.some(v => v.toLowerCase() === (caracterResolutions[c.key] || c.excel_name).trim().toLowerCase())"
                            @mousedown.prevent="selectCaracter(c.key, (caracterResolutions[c.key] || c.excel_name).trim())"
                            class="px-3 py-2 text-xs font-bold text-emerald-700 bg-emerald-50/70 hover:bg-emerald-100 cursor-pointer"
                          >
                            + Crear nuevo carácter: "{{ (caracterResolutions[c.key] || c.excel_name).trim() }}"
                          </li>
                        </ul>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Variedades con diferencias -->
            <div v-if="varietyConflicts.length > 0" class="max-h-64 overflow-y-auto border border-slate-200 rounded-xl">
              <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 sticky top-0">
                  <tr>
                    <th class="px-4 py-2 text-[11px] font-bold text-slate-600 uppercase">Vivero / Parcela</th>
                    <th class="px-4 py-2 text-[11px] font-bold text-slate-600 uppercase">Excel</th>
                    <th class="px-4 py-2 text-[11px] font-bold text-slate-600 uppercase">SIVAR</th>
                    <th class="px-4 py-2 text-[11px] font-bold text-slate-600 uppercase">Usar nombre</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                  <tr v-for="c in varietyConflicts" :key="c.key" class="hover:bg-slate-50">
                    <td class="px-4 py-2 font-semibold text-slate-700">{{ c.vivero }} (P. {{ c.parcela }})</td>
                    <td class="px-4 py-2 text-slate-600">{{ c.excel_variedad }}</td>
                    <td class="px-4 py-2 font-bold text-emerald-700">{{ c.sivar_variedad }}</td>
                    <td class="px-4 py-2">
                      <select
                        v-model="varietyResolutions[c.key]"
                        class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-slate-700 bg-white focus:border-emerald-500 focus:outline-none"
                      >
                        <option :value="c.sivar_variedad">SIVAR: {{ c.sivar_variedad }}</option>
                        <option :value="c.excel_variedad">Excel: {{ c.excel_variedad }}</option>
                      </select>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div v-else-if="validationSuccess" class="bg-emerald-50 p-8 rounded-xl border border-emerald-200 text-center flex flex-col items-center">
            <div class="h-16 w-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mb-4 shadow-sm">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
            </div>
            <h5 class="text-lg font-bold text-emerald-800 mb-2">¡Validación Completada con Éxito!</h5>
            <p class="text-sm text-emerald-700 max-w-lg">
              Se escanearon <span class="font-bold">{{ totalRowsCount }}</span> filas en la pestaña. De estas, <span class="font-bold text-emerald-900">{{ validRowsCount }}</span> flores pertenecen a los viveros vinculados y pasaron todas las pruebas de integridad.
            </p>
            <p v-if="ignoredRowsCount > 0" class="text-xs text-amber-700 bg-amber-50 px-4 py-2 rounded-lg mt-3 border border-amber-200">
              <span class="font-bold">Aviso:</span> Se saltaron silenciosamente <span class="font-bold">{{ ignoredRowsCount }}</span> filas (duplicados de fechas previas o viveros desmarcados).
            </p>
            <div v-if="missingPlotsSummary.length > 0" class="mt-4 w-full max-w-xl text-left bg-blue-50 border border-blue-200 rounded-xl p-3.5 text-xs text-blue-900">
              <p class="font-bold mb-1.5">Estructura de parcelas a completar automáticamente al importar:</p>
              <ul class="list-disc pl-5 space-y-1 text-[11px] text-blue-800">
                <li v-for="mp in missingPlotsSummary" :key="mp.vivero_id">
                  <span class="font-bold">{{ mp.vivero }}</span>: se completará la secuencia <span class="font-mono font-bold">1..{{ mp.new_total }}</span> (tenía {{ mp.current_total }} registradas; {{ mp.new_plots_count }} parcelas nuevas con floración en este archivo).
                </li>
              </ul>
            </div>
            <label class="mt-4 inline-flex items-center gap-2 text-xs font-semibold text-slate-700 bg-slate-50 px-4 py-2.5 rounded-lg border border-slate-200 cursor-pointer hover:bg-slate-100 transition-colors">
              <input
                type="checkbox"
                v-model="overwriteDuplicates"
                @change="performValidation"
                class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
              />
              <span>Sobrescribir registros existentes en las mismas fechas (borrar los viejos y cargar los nuevos)</span>
            </label>
            <div class="mt-6 bg-white px-8 py-3.5 rounded-xl border border-emerald-200 shadow-sm font-mono font-bold text-slate-800 text-base">
              🌸 {{ validRowsCount }} flores listas para ingresar al inventario
            </div>
          </div>
        </div>

      </div>

      <!-- Footer Buttons -->
      <div class="bg-slate-50 p-5 border-t border-slate-100 flex justify-between items-center shrink-0">
        <button
          v-if="step > 1 && !validationSuccess"
          @click="step--"
          class="px-5 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-600 text-xs font-bold uppercase tracking-wider hover:bg-slate-50 transition-colors"
        >
          Anterior
        </button>
        <div v-else></div>

        <div class="flex gap-3">
          <button
            @click="close"
            class="px-5 py-2.5 rounded-lg border border-transparent text-slate-500 text-xs font-bold uppercase tracking-wider hover:text-slate-700 transition-colors"
          >
            Cancelar
          </button>
          
          <!-- Botón Siguiente -->
          <button
            v-if="step < 4"
            @click="nextStep"
            :disabled="!canProceed"
            class="px-6 py-2.5 rounded-lg bg-cenicana text-white text-xs font-bold uppercase tracking-wider hover:bg-cenicana-800 transition-all shadow-md disabled:opacity-50 disabled:cursor-not-allowed"
          >
            Siguiente
          </button>
          
          <!-- Botón Importar -->
          <button
            v-if="step === 4 && validationSuccess"
            @click="submitImport"
            :disabled="isSubmitting"
            class="px-8 py-2.5 rounded-lg bg-emerald-600 text-white text-xs font-bold uppercase tracking-wider hover:bg-emerald-700 transition-all shadow-md flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <svg v-if="isSubmitting" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ isSubmitting ? 'Importando...' : 'Confirmar Importación' }}
          </button>
        </div>
      </div>
    </div>

    <!-- SUBMODAL: Creación Rápida de Vivero -->
    <div v-if="showQuickCreateModal" class="fixed inset-0 z-[120] flex items-center justify-center bg-slate-900/70 p-4">
      <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden border border-slate-100 flex flex-col max-h-[90vh]">
        <div class="p-5 bg-emerald-700 text-white flex justify-between items-center">
          <div>
            <h4 class="text-sm font-bold uppercase tracking-wider">Crear Vivero Rápido</h4>
            <p class="text-xs text-emerald-100 mt-0.5">Auto-poblando parcelas desde el archivo</p>
          </div>
          <button @click="showQuickCreateModal = false" class="text-white hover:text-emerald-200 text-2xl font-bold leading-none">&times;</button>
        </div>

        <div class="p-6 overflow-y-auto space-y-4 text-xs">
          <div>
            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Identificador del Vivero <span class="text-red-500">*</span></label>
            <input v-model="quickViveroForm.identificador_unico" type="text" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono font-bold focus:border-cenicana outline-none" />
          </div>

          <div>
            <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Proyecto de Investigación <span class="text-red-500">*</span></label>
            <select v-model="quickViveroForm.proyecto_id" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs focus:border-cenicana outline-none">
              <option :value="null">-- Seleccionar Proyecto --</option>
              <option v-for="p in allProyectos" :key="p.id_prycto" :value="p.id_prycto">
                {{ p.cd_cntble }} - {{ p.nm_prycto }}
              </option>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Ingenio</label>
              <input v-model="quickViveroForm.ingenio" type="text" placeholder="MY" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs focus:border-cenicana outline-none" />
            </div>
            <div>
              <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Hacienda</label>
              <input v-model="quickViveroForm.hacienda" type="text" placeholder="La Aurora" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs focus:border-cenicana outline-none" />
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Suerte / Lote</label>
              <input v-model="quickViveroForm.suerte" type="text" placeholder="2B" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs focus:border-cenicana outline-none" />
            </div>
            <div>
              <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Consecutivo Vivero (N°)</label>
              <input v-model="quickViveroForm.consecutivo" type="text" placeholder="41" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs focus:border-cenicana outline-none" />
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Total Parcelas (1..N)</label>
              <input v-model.number="quickViveroForm.total_parcelas" type="number" min="1" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-semibold focus:border-cenicana outline-none" />
              <span v-if="quickViveroTarget?.max_parcela" class="text-[10px] text-slate-500 mt-0.5 block">
                Máx. en Excel: #{{ quickViveroTarget.max_parcela }} ({{ quickViveroTarget.distinct_parcelas_count || 0 }} con flor)
              </span>
            </div>
            <div>
              <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Capacidad Máx. Lote</label>
              <input v-model.number="quickViveroForm.capacidad_maxima" type="number" min="1" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-semibold focus:border-cenicana outline-none" />
              <span class="text-[10px] text-slate-500 mt-0.5 block">Viveros permitidos si el lote es nuevo</span>
            </div>
          </div>

          <div v-if="quickViveroTarget?.sample_origen" class="bg-emerald-50/70 p-2.5 rounded-lg border border-emerald-200 text-[11px] text-emerald-800">
            <strong>ID Plot Origen detectado:</strong> <span class="font-mono">{{ quickViveroTarget.sample_origen }}</span>
          </div>

          <!-- Confirmación si el lote está lleno o el vivero ya existe con datos -->
          <div v-if="quickCreatePendingConfirm" class="p-3.5 rounded-xl bg-amber-50 border border-amber-300 space-y-2.5">
            <p class="text-xs font-semibold text-amber-900 leading-relaxed">
              {{ quickCreatePendingConfirm.message }}
            </p>
            <div class="flex justify-end gap-2">
              <button
                type="button"
                @click="quickCreatePendingConfirm = null"
                class="px-3 py-1.5 rounded-lg border border-amber-300 bg-white text-amber-800 font-bold text-[11px] hover:bg-amber-100"
              >
                No, editar datos
              </button>
              <button
                type="button"
                @click="submitQuickCreate(quickCreatePendingConfirm.action)"
                :disabled="isCreatingVivero"
                class="px-3.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold text-[11px] shadow-sm disabled:opacity-50"
              >
                Sí, confirmar y proceder
              </button>
            </div>
          </div>

          <!-- Muestra de parcelas detectadas -->
          <div class="bg-slate-50 p-3 rounded-lg border border-slate-200 mt-2">
            <span class="font-bold text-slate-600 block mb-1">Parcelas detectadas en el Excel:</span>
            <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto">
              <span v-for="s in quickViveroTarget?.samples || []" :key="s.parcela" class="bg-white border border-slate-200 px-2 py-0.5 rounded text-[10px] text-slate-700">
                Plot #{{ s.parcela }}: <strong>{{ s.variedad }}</strong>
              </span>
            </div>
          </div>
        </div>

        <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
          <button @click="showQuickCreateModal = false" class="px-4 py-2 text-slate-600 font-bold uppercase text-xs hover:bg-slate-200 rounded-lg">Cancelar</button>
          <button
            v-if="!quickCreatePendingConfirm"
            @click="submitQuickCreate()"
            :disabled="isCreatingVivero || !quickViveroForm.proyecto_id || !quickViveroForm.identificador_unico"
            class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold uppercase text-xs rounded-lg shadow-md flex items-center gap-1.5 disabled:opacity-50"
          >
            <svg v-if="isCreatingVivero" class="animate-spin h-3.5 w-3.5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            {{ isCreatingVivero ? 'Creando...' : 'Crear y Asignar' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import axios from 'axios';
import api from '@/services/api';
import urls from '@/services/urls';
import { useUserStore } from '@/stores/user';
import { useToast } from 'vue-toastification';
import * as ExcelJS from 'exceljs';
import _ from 'lodash';

const props = defineProps({
  isOpen: { type: Boolean, default: false }
});

const emit = defineEmits(['close', 'imported']);
const toast = useToast();

const step = ref(1);
const stepTitles = ["Archivo", "Viveros", "Mapeo", "Validación"];

// Step 1: Archivo & Sheets
const file = ref<File | null>(null);
const fileInput = ref<any>(null);
const workbook = ref<ExcelJS.Workbook | null>(null);
const sheets = ref<string[]>([]);
const selectedSheet = ref<string>("");
const googleSheetsUrl = ref('');
const isDownloadingSheet = ref(false);

const downloadFromGoogleSheets = async () => {
  if (!googleSheetsUrl.value) return;
  isDownloadingSheet.value = true;
  try {
    const userStore = useUserStore();
    const response = await axios.post(
      `${urls.API_URL}siembra-campo/floracion/download-sheets`,
      { url: googleSheetsUrl.value },
      {
        responseType: 'blob',
        headers: userStore.token ? { Authorization: `Bearer ${userStore.token}` } : {}
      }
    );
    const downloadedFile = new File([response.data], "google_sheets_import.xlsx", { type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" });
    file.value = downloadedFile;

    const arrayBuffer = await downloadedFile.arrayBuffer();
    const wb = new ExcelJS.Workbook();
    await wb.xlsx.load(arrayBuffer);
    workbook.value = wb;

    sheets.value = [];
    wb.eachSheet((worksheet) => {
      sheets.value.push(worksheet.name);
    });

    if (sheets.value.length > 0) {
      selectedSheet.value = sheets.value[0];
    }
    toast.success("¡Documento de Google Sheets descargado exitosamente!");
  } catch (error: any) {
    console.error(error);
    toast.error("Error al descargar el Google Sheet. Asegúrese de que el enlace sea público.");
  } finally {
    isDownloadingSheet.value = false;
  }
};

const onFileSelected = async (e: any) => {
  const selectedFile = e.target.files[0];
  if (!selectedFile) return;
  file.value = selectedFile;
  
  try {
    const arrayBuffer = await file.value.arrayBuffer();
    const wb = new ExcelJS.Workbook();
    await wb.xlsx.load(arrayBuffer);
    workbook.value = wb;
    
    sheets.value = [];
    wb.eachSheet((worksheet) => {
      sheets.value.push(worksheet.name);
    });
    
    if (sheets.value.length > 0) {
      selectedSheet.value = sheets.value[0];
    }
  } catch(error) {
    toast.error("Error leyendo archivo Excel.");
    console.error(error);
  }
};

// Step 2: Diagnóstico y Resolución de Viveros
const isScanning = ref(false);
const detectedViveros = ref<any[]>([]);
const allSivarViveros = ref<any[]>([]);
const allProyectos = ref<any[]>([]);
const viverosMapping = ref<Record<string, number | null>>({});

const scanViveros = async () => {
  if (!file.value || !selectedSheet.value) return;
  isScanning.value = true;
  detectedViveros.value = [];

  try {
    const formData = new FormData();
    formData.append('file', file.value as File);
    formData.append('sheet_name', selectedSheet.value);

    const [response, error] = await api.postWithImages(urls.API_FLORACION_SCAN, formData);
    if (error) throw error;

    detectedViveros.value = response.data.viveros || [];
    allSivarViveros.value = response.data.sivar_viveros || [];
    allProyectos.value = response.data.proyectos || [];

    // Prellenar mapeos sugeridos
    const mappingObj: Record<string, number | null> = {};
    for (const v of detectedViveros.value) {
      if (v.matched_vivero_id) {
        mappingObj[v.excel_name] = v.matched_vivero_id;
      } else {
        mappingObj[v.excel_name] = null;
      }
    }
    viverosMapping.value = mappingObj;

  } catch (error: any) {
    console.error("Error escaneando viveros:", error);
    toast.error(error?.response?.data?.error || "Error al escanear los viveros del archivo.");
  } finally {
    isScanning.value = false;
  }
};

// Submodal Creación Rápida
const showQuickCreateModal = ref(false);
const isCreatingVivero = ref(false);
const quickViveroTarget = ref<any>(null);
const quickCreatePendingConfirm = ref<{ action: string; message: string } | null>(null);
const quickViveroForm = ref({
  identificador_unico: '',
  proyecto_id: null as number | null,
  ingenio: 'MY',
  hacienda: 'La Aurora',
  suerte: '',
  consecutivo: '',
  total_parcelas: 10,
  capacidad_maxima: 1,
  fecha_siembra: new Date().toISOString().substring(0, 10)
});

const openQuickCreate = (v: any) => {
  quickViveroTarget.value = v;
  quickCreatePendingConfirm.value = null;

  const ing = v.suggested_ingenio || (v.excel_name.includes('EESA') ? 'CN' : 'MY');
  const hda = v.suggested_hacienda || (v.excel_name.includes('EESA') ? 'EESA' : 'La Aurora');
  const suerte = v.suggested_suerte || (v.excel_name.includes('EESA') ? '2' : '2B');
  let consecutivo = v.suggested_consecutivo || '1';

  const parts = String(v.excel_name || '').split('-');
  if (!v.suggested_consecutivo && parts.length > 1) {
    const last = parts[parts.length - 1];
    if (/^\d+$/.test(last)) {
      consecutivo = last;
    }
  }

  // Construir identificador limpio oficial si viene sin guion entre hacienda y suerte (ej. CN2025-EESA2-37 -> CN2025-EESA-2-37)
  const yearMatch = String(v.excel_name || '').match(/^[A-Za-z]{2}(\d{4})/);
  const yearStr = yearMatch ? yearMatch[1] : new Date().getFullYear().toString();
  const hdaSlug = hda === '620' ? 'La_Aurora' : hda.replace(/\s+/g, '_');
  const cleanId = `${ing}${yearStr}-${hdaSlug}-${suerte}-${consecutivo}`;

  const defaultProy = v.suggested_proyecto_id
    || (allProyectos.value.length ? allProyectos.value[0].id_prycto : null);

  const todayIso = new Date().toISOString().substring(0, 10);
  const defaultFechaSiembra = yearStr !== todayIso.substring(0, 4) ? `${yearStr}-${todayIso.substring(5)}` : todayIso;

  quickViveroForm.value = {
    identificador_unico: cleanId,
    proyecto_id: defaultProy,
    ingenio: ing,
    hacienda: hda,
    suerte: suerte,
    consecutivo: consecutivo,
    total_parcelas: Number(v.max_parcela) > 0 ? Number(v.max_parcela) : 10,
    capacidad_maxima: 1,
    fecha_siembra: defaultFechaSiembra
  };

  showQuickCreateModal.value = true;
};

watch(
  [
    () => quickViveroForm.value.ingenio,
    () => quickViveroForm.value.hacienda,
    () => quickViveroForm.value.suerte,
    () => quickViveroForm.value.consecutivo
  ],
  ([ing, hda, suerte, cons]) => {
    if (!showQuickCreateModal.value) return;
    quickCreatePendingConfirm.value = null;
    const yearMatch = String(quickViveroForm.value.identificador_unico || quickViveroTarget.value?.excel_name || '').match(/^[A-Za-z]{2}(\d{4})/);
    const yearStr = yearMatch ? yearMatch[1] : new Date().getFullYear().toString();
    const hdaSlug = hda === '620' ? 'La_Aurora' : String(hda || '').trim().replace(/\s+/g, '_');
    if (ing && hdaSlug && suerte && cons) {
      quickViveroForm.value.identificador_unico = `${String(ing).trim().toUpperCase()}${yearStr}-${hdaSlug}-${String(suerte).trim()}-${String(cons).trim()}`;
    }
  }
);

const submitQuickCreate = async (confirmAction?: string) => {
  if (!quickViveroForm.value.identificador_unico || !quickViveroForm.value.proyecto_id) {
    toast.warning("Debe ingresar el Identificador y seleccionar el Proyecto.");
    return;
  }

  isCreatingVivero.value = true;
  try {
    const formData = new FormData();
    formData.append('file', file.value as File);
    formData.append('sheet_name', selectedSheet.value);
    formData.append('excel_vivero_name', quickViveroTarget.value.excel_name);
    formData.append('identificador_unico', quickViveroForm.value.identificador_unico);
    formData.append('proyecto_id', quickViveroForm.value.proyecto_id.toString());
    formData.append('ingenio', quickViveroForm.value.ingenio);
    formData.append('hacienda', quickViveroForm.value.hacienda);
    formData.append('suerte', quickViveroForm.value.suerte);
    formData.append('consecutivo', quickViveroForm.value.consecutivo);
    formData.append('total_parcelas', String(quickViveroForm.value.total_parcelas || 1));
    formData.append('capacidad_maxima', String(quickViveroForm.value.capacidad_maxima || 1));
    formData.append('fecha_siembra', quickViveroForm.value.fecha_siembra);
    if (confirmAction) {
      formData.append('confirm_action', confirmAction);
    }

    const [response, error] = await api.postWithImages(urls.API_FLORACION_QUICK_CREATE, formData);
    if (error) throw error;

    const newVivero = response.data.vivero;
    const existingIdx = allSivarViveros.value.findIndex((sv: any) => sv.id === newVivero.id);
    if (existingIdx >= 0) {
      allSivarViveros.value[existingIdx] = newVivero;
    } else {
      allSivarViveros.value.unshift(newVivero);
    }
    viverosMapping.value[quickViveroTarget.value.excel_name] = newVivero.id;

    toast.success(response.data.message || "Vivero y parcelas creados exitosamente.");
    quickCreatePendingConfirm.value = null;
    showQuickCreateModal.value = false;
  } catch (error: any) {
    const respData = error?.response?.data;
    if (error?.response?.status === 409 && respData?.requires_confirmation) {
      quickCreatePendingConfirm.value = {
        action: respData.confirm_action,
        message: respData.message
      };
    } else {
      console.error("Error creando vivero:", error);
      toast.error(respData?.message || "Ocurrió un error al crear el vivero.");
    }
  } finally {
    isCreatingVivero.value = false;
  }
};

// Step 3: Mapeo de Columnas
const excelColumns = ref<string[]>([]);
const mappingConfig = {
  vivero: { title: "Vivero / Identificador", required: true, auto: ['vivero', 'id vivero', 'origen'] },
  id_plot_origen: { title: "ID Plot Origen", required: false, auto: ['origen', 'id plot origen', 'id_plot_origen'] },
  parcela: { title: "Parcela / Plot", required: true, auto: ['parcela', 'plot', 'numero parcela', 'no parcela'] },
  variedad: { title: "Variedad", required: true, auto: ['variedad', 'variedadmadre', 'clon', 'vrdad'] },
  proyecto: { title: "Proyecto", required: false, auto: ['proyecto'] },
  caracter: { title: "Carácter", required: false, auto: ['caracter', 'caracter madre', 'crcter'] },
  polen: { title: "% Polen / Viabilidad", required: true, auto: ['%polen', 'polen', 'viabilidad'] },
  sexo: { title: "Sexo Botánico", required: false, auto: ['sexo', 'flor'] },
  flores: { title: "Cantidad de Flores", required: false, auto: ['flores', 'cantidad', 'flor'] },
  floracion: { title: "Tipo Floración (Nat/Ind)", required: false, auto: ['floracion', 'tipo', 'tipo floracion'] },
  fecha: { title: "Fecha de Evaluación", required: true, auto: ['fecha', 'fecha_programacion'] }
};
const mapping = ref<Record<string, string>>({});

watch(selectedSheet, (newSheet) => {
  if (!newSheet || !workbook.value) return;
  const ws = workbook.value.getWorksheet(newSheet);
  if (!ws) return;
  
  const headerRow = ws.getRow(1);
  excelColumns.value = [];
  headerRow.eachCell((cell) => {
    if (cell.value) {
      excelColumns.value.push(cell.value.toString().trim());
    }
  });
  
  for (const [key, config] of Object.entries(mappingConfig)) {
    mapping.value[key] = "";
    for (const col of excelColumns.value) {
      if (config.auto.some(a => col.toLowerCase().includes(a))) {
        mapping.value[key] = col;
        break;
      }
    }
  }
});

// Step 4: Validaciones & Finalizar
const isValidating = ref(false);
const validationErrors = ref<any[]>([]);
const varietyConflicts = ref<any[]>([]);
const varietyResolutions = ref<Record<string, string>>({});
const projectConflicts = ref<any[]>([]);
const projectResolutions = ref<Record<string, string>>({});
const allValidProjects = ref<string[]>([]);
const caracterConflicts = ref<any[]>([]);
const caracterResolutions = ref<Record<string, string>>({});
const openCaracterDropdown = ref<string | null>(null);

const filteredCaracteres = (query?: string) => {
  const q = (query || "").trim().toLowerCase();
  if (!q) return allValidCaracteres.value;
  return allValidCaracteres.value.filter((item) => item.toLowerCase().includes(q));
};

const selectCaracter = (key: string, value: string) => {
  caracterResolutions.value[key] = value;
  openCaracterDropdown.value = null;
};

const closeCaracterDropdownDelayed = () => {
  setTimeout(() => {
    openCaracterDropdown.value = null;
  }, 150);
};
const allValidCaracteres = ref<string[]>([]);
const missingPlotsSummary = ref<any[]>([]);
const validationSuccess = ref(false);
const validRowsCount = ref(0);
const ignoredRowsCount = ref(0);
const overwriteDuplicates = ref(false);
const totalRowsCount = ref(0);

const performValidation = async () => {
  isValidating.value = true;
  validationErrors.value = [];
  validationSuccess.value = false;
  
  try {
    const formData = new FormData();
    formData.append('file', file.value as File);
    formData.append('sheet_name', selectedSheet.value);
    formData.append('mapping', JSON.stringify(mapping.value));
    formData.append('viveros_mapping', JSON.stringify(viverosMapping.value));
    formData.append('overwrite_duplicates', overwriteDuplicates.value ? '1' : '0');
    formData.append('variety_resolutions', JSON.stringify(varietyResolutions.value));
    formData.append('project_resolutions', JSON.stringify(projectResolutions.value));
    formData.append('caracter_resolutions', JSON.stringify(caracterResolutions.value));
    
    const [response, error] = await api.postWithImages(urls.API_FLORACION_VALIDATE, formData);
    if (error) throw error;
    
    if (response.data.errors && response.data.errors.length > 0) {
      validationErrors.value = response.data.errors;
    } else if (
      (response.data.varietyConflicts && response.data.varietyConflicts.length > 0) ||
      (response.data.projectConflicts && response.data.projectConflicts.length > 0) ||
      (response.data.caracterConflicts && response.data.caracterConflicts.length > 0)
    ) {
      varietyConflicts.value = response.data.varietyConflicts || [];
      projectConflicts.value = response.data.projectConflicts || [];
      caracterConflicts.value = response.data.caracterConflicts || [];
      missingPlotsSummary.value = response.data.missingPlotsSummary || [];
      allValidProjects.value = response.data.allProjects || [];
      allValidCaracteres.value = response.data.allCaracteres || [];

      const resMap: Record<string, string> = { ...varietyResolutions.value };
      for (const c of varietyConflicts.value) {
        if (!resMap[c.key]) resMap[c.key] = c.sivar_variedad;
      }
      varietyResolutions.value = resMap;

      const pMap: Record<string, string> = { ...projectResolutions.value };
      for (const p of projectConflicts.value) {
        if (pMap[p.key] === undefined) pMap[p.key] = "";
      }
      projectResolutions.value = pMap;

      const cMap: Record<string, string> = { ...caracterResolutions.value };
      for (const c of caracterConflicts.value) {
        if (cMap[c.key] === undefined) cMap[c.key] = "";
      }
      caracterResolutions.value = cMap;
    } else {
      varietyConflicts.value = [];
      projectConflicts.value = [];
      caracterConflicts.value = [];
      missingPlotsSummary.value = response.data.missingPlotsSummary || [];
      validationSuccess.value = true;
      validRowsCount.value = response.data.validCount;
      ignoredRowsCount.value = response.data.ignoredCount || 0;
      totalRowsCount.value = response.data.totalRows || response.data.validCount;
    }
  } catch (error: any) {
    console.error("Validation error:", error);
    toast.error("Ocurrió un error en el servidor al intentar validar el archivo.");
  } finally {
    isValidating.value = false;
  }
};

const isSubmitting = ref(false);
const submitImport = async () => {
  isSubmitting.value = true;
  try {
    const formData = new FormData();
    formData.append('file', file.value as File);
    formData.append('sheet_name', selectedSheet.value);
    formData.append('mapping', JSON.stringify(mapping.value));
    formData.append('viveros_mapping', JSON.stringify(viverosMapping.value));
    formData.append('overwrite_duplicates', overwriteDuplicates.value ? '1' : '0');
    formData.append('variety_resolutions', JSON.stringify(varietyResolutions.value));
    formData.append('project_resolutions', JSON.stringify(projectResolutions.value));
    formData.append('caracter_resolutions', JSON.stringify(caracterResolutions.value));
    
    const [response, error] = await api.postWithImages(urls.API_FLORACION_EXECUTE, formData);
    if (error) throw error;
    
    toast.success(`¡${validRowsCount.value} flores importadas exitosamente!`);
    emit('imported');
    close();
  } catch (error) {
    console.error("Import error:", error);
    toast.error("Ocurrió un error guardando los datos.");
  } finally {
    isSubmitting.value = false;
  }
};

const canProceed = computed(() => {
  if (step.value === 1) return !!file.value && !!selectedSheet.value;
  if (step.value === 2) {
    // Al menos un vivero debe estar mapeado a un vivero de SIVAR
    return Object.values(viverosMapping.value).some(id => id !== null);
  }
  if (step.value === 3) {
    for (const [key, config] of Object.entries(mappingConfig)) {
      if (config.required && !mapping.value[key]) return false;
    }
    return true;
  }
  return false;
});

const nextStep = () => {
  if (step.value === 1) {
    step.value = 2;
    scanViveros();
  } else if (step.value === 2) {
    step.value = 3;
  } else if (step.value === 3) {
    step.value = 4;
    performValidation();
  }
};

const hasUnresolvedConflicts = computed(() => {
  for (const p of projectConflicts.value) {
    if (!projectResolutions.value[p.key]) return true;
  }
  for (const c of caracterConflicts.value) {
    if (!caracterResolutions.value[c.key]) return true;
  }
  for (const v of varietyConflicts.value) {
    if (!varietyResolutions.value[v.key]) return true;
  }
  return false;
});

const close = () => {
  step.value = 1;
  file.value = null;
  selectedSheet.value = "";
  detectedViveros.value = [];
  viverosMapping.value = {};
  validationErrors.value = [];
  varietyConflicts.value = [];
  varietyResolutions.value = {};
  projectConflicts.value = [];
  projectResolutions.value = {};
  caracterConflicts.value = [];
  caracterResolutions.value = {};
  missingPlotsSummary.value = [];
  overwriteDuplicates.value = false;
  validationSuccess.value = false;
  emit('close');
};

watch(() => props.isOpen, (newVal) => {
  if (newVal) {
    step.value = 1;
  }
});
</script>
