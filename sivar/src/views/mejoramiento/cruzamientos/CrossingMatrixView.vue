<template>
<div>
  <div class="space-y-6 w-full max-w-[98%] mx-auto px-2 sm:px-4 pt-4">
    <router-link :to="{ name: 'crossing_weighted.show' }">
      <button
        type="button"
        class="flex items-center px-4 py-2 text-xs font-bold text-slate-600 bg-white border border-slate-200 rounded-xl shadow-sm hover:bg-slate-50 transition-all duration-200"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
        </svg>
        Atrás
      </button>
    </router-link>
    <!-- Encabezado con Indicador de Progreso -->
    <div class="border-b border-slate-100 pb-4">
      <div class="flex items-center justify-between mb-3">
        <h1 class="text-2xl font-extrabold text-slate-800 flex items-center">
          <div class="p-1.5 bg-emerald-50 text-cenicana rounded-lg mr-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"
              />
            </svg>
          </div>
          Programación de Cruzamientos
        </h1>
        <span class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 bg-emerald-100 text-emerald-800 rounded-full">
          Paso 3 de 3: Matriz de Cruzamientos
        </span>
      </div>
      <div class="flex flex-wrap items-center justify-between ml-9 text-xs text-slate-500">
        <span>Seleccione las combinaciones viables en la cuadrícula para programar la polinización.</span>
        <span class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-100 mt-1 sm:mt-0">
          Proyecto: {{ selectedCdCntble }}
        </span>
      </div>
    </div>

    <!-- Contenedor de la Matriz (Fluido y Balanceado sin Scrollbar Horizontal) -->
    <div class="bg-white border border-slate-100 rounded-xl p-3 sm:p-4 shadow-premium relative min-h-[250px]">
      <!-- Estado de Procesamiento / Cargando -->
      <div
        v-if="isLoading"
        class="absolute inset-0 bg-white/95 rounded-xl z-30 flex flex-col items-center justify-center space-y-4 transition-all duration-300"
      >
        <div class="relative w-14 h-14">
          <!-- Círculo de base -->
          <div class="absolute inset-0 rounded-full border-4 border-emerald-50"></div>
          <!-- Círculo giratorio -->
          <div class="absolute inset-0 rounded-full border-4 border-t-cenicana animate-spin"></div>
        </div>
        <div class="flex flex-col items-center text-center px-4 max-w-md">
          <span class="text-sm font-bold text-slate-750 animate-pulse leading-relaxed">
            Cruzando progenitores, calculando valores de mérito, calculando viabilidad y calculando matriz de distancia genética...
          </span>
        </div>
      </div>


      <!-- Ayuda del Índice Combinado -->
      <div v-if="tipoMapaCalor === 'ic'" class="mb-4 mt-2 no-print">
        <button
          @click="showICHelp = !showICHelp"
          class="flex items-center space-x-1.5 px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 hover:text-indigo-800 text-xs font-semibold rounded-md shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:ring-offset-1"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <span>{{ showICHelp ? "Ocultar explicación del IC" : "💡 ¿Cómo se calcula el Índice Combinado (IC)?" }}</span>
        </button>

        <div
          v-if="showICHelp"
          class="bg-indigo-50 border border-indigo-100 rounded-lg p-3 mt-2 flex items-start space-x-3 text-xs text-indigo-900 shadow-sm transition-all animate-fade-in-up"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-indigo-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <div>
            <strong class="font-bold block text-sm mb-1 text-indigo-800">¿Cómo se calcula el Índice Combinado (IC)?</strong>
            <p class="mb-1">
              El IC es un puntaje de <strong>0 a 100</strong> que balancea un <strong>60% del Valor de Mérito (VM)</strong> y un
              <strong>40% de la Distancia Genética (DG)</strong>.
            </p>
            <ul class="list-disc pl-4 space-y-1 mb-2 text-indigo-800/80">
              <li>
                <strong>VM (Valor de Mérito):</strong> El sistema usa una escala invertida de 1 a 9 (1 es excelente, 9 es malo). Se "voltea" a puntaje usando la
                fórmula: <code>((9.0 - VM) / 8.0) * 100</code>.
                <em>(Nota: Se divide sobre 8 porque es la amplitud o tamaño total de la escala, es decir: 9 - 1 = 8)</em>.
              </li>
              <li><strong>DG (Distancia Genética):</strong> Se asume que 0.70 o superior es el techo ideal. Su puntaje es: <code>(DG / 0.70) * 100</code></li>
            </ul>
            <p class="font-mono text-[10px] bg-white/60 p-1.5 rounded text-indigo-700">
              <strong>Ejemplo:</strong> Si el VM es 3.0 (75 pts) y la DG es 0.50 (71.4 pts). El IC será = (75 x 0.6) + (71.4 x 0.4) = 45 + 28.5 =
              <strong>73.5 pts</strong>.
            </p>
          </div>
        </div>
      </div>


      
      <!-- Pestañas (Tabs) -->
      <div class="flex border-b border-slate-200 mb-6 space-x-6">
        <button
          @click="activeTab = 'matriz'"
          :class="activeTab === 'matriz' ? 'border-emerald-500 text-emerald-700 border-b-2' : 'border-transparent text-slate-500 hover:text-slate-700'"
          class="py-2 px-1 text-sm font-extrabold transition-all uppercase tracking-wide flex items-center"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
          Matriz de Cruzamientos
        </button>
        <button
          @click="activeTab = 'estadisticas'"
          :class="activeTab === 'estadisticas' ? 'border-emerald-500 text-emerald-700 border-b-2' : 'border-transparent text-slate-500 hover:text-slate-700'"
          class="py-2 px-1 text-sm font-extrabold transition-all uppercase tracking-wide flex items-center"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
          Estadísticas de Filtros
        </button>
      </div>

      <!-- Contenido Matriz -->
      <div v-show="activeTab === 'matriz'">

        <!-- Leyenda informativa y Botón de Filtro -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3 border-b border-slate-100 pb-3">
        <div class="flex flex-wrap gap-3 text-[11px] font-semibold text-slate-500">
          <span class="flex items-center">
            <span class="w-3 h-3 bg-blue-100 border border-blue-200 rounded mr-1"></span>
            Cruce Viable / Seguro
          </span>
          <span v-if="!ocultarInviables" class="flex items-center">
            <span class="w-3 h-3 bg-slate-100 border border-slate-200 rounded mr-1"></span>
            Cruce Inviable / Veto
          </span>
          <span class="flex items-center">
            <span class="font-bold text-slate-700 mr-0.5">VM:</span>
            Valor de Mérito
          </span>
          <span class="flex items-center">
            <span class="font-bold text-slate-700 mr-0.5">DG:</span>
            Distancia Genética
          </span>
          <span class="flex items-center text-rose-700">
            <span class="font-bold mr-0.5">K:</span>
            Parentesco (Kinship)
          </span>
        </div>

        <!-- Botones de Acción y Filtro -->
        <div class="flex items-center space-x-2 justify-end">
          <button
            @click="showFlexibilizarPanel = !showFlexibilizarPanel"
            class="flex items-center px-3 py-1 text-[11px] font-bold rounded-lg transition-all duration-200 border cursor-pointer"
            :class="
              relaxedRules.size > 0
                ? 'bg-amber-500 border-amber-500 text-white shadow-sm hover:bg-amber-600'
                : showFlexibilizarPanel
                  ? 'bg-amber-50 border-amber-300 text-amber-800'
                  : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'
            "
          >
            <span>Flexibilizar Filtros</span>
            <span v-if="relaxedRules.size > 0" class="ml-1.5 px-1.5 py-0.2 bg-white/25 rounded-full text-[10px]">
              {{ relaxedRules.size }}
            </span>
          </button>
          <button
            @click="isExternalFlowersModalOpen = true"
            class="flex items-center px-3 py-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg shadow-sm transition-all duration-200 cursor-pointer"
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 mr-1 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            💼 Flores de Bolsa Común
          </button>
          <button
            @click="ocultarInviables = !ocultarInviables"
            class="flex items-center px-3 py-1 text-[11px] font-bold rounded-lg transition-all duration-200 border cursor-pointer"
            :class="
              !ocultarInviables
                ? 'bg-emerald-600 border-emerald-600 text-white shadow-sm hover:bg-emerald-700'
                : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'
            "
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2.5"
                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
              />
            </svg>
            {{ ocultarInviables ? "Ver Inviables" : "Ocultar Inviables" }}
          </button>
        </div>
      </div>

      <!-- Panel de Flexibilización de Filtros -->
      <div v-if="showFlexibilizarPanel" class="mb-4 p-4 rounded-xl bg-amber-50/70 border border-amber-200 space-y-3">
        <div class="flex items-center justify-between">
          <div>
            <h4 class="text-xs font-bold text-amber-900 uppercase tracking-wide">Flexibilizar Restricciones de Viabilidad</h4>
            <p class="text-[11px] text-amber-700 mt-0.5">Marca las reglas que deseas ignorar temporalmente para habilitar más cruces en la matriz:</p>
          </div>
          <button
            v-if="relaxedRules.size > 0"
            type="button"
            @click="resetRelaxedRules"
            class="px-2.5 py-1 text-[11px] font-bold text-amber-800 bg-white hover:bg-amber-100 border border-amber-300 rounded-lg transition-colors cursor-pointer"
          >
            Restaurar estrictos
          </button>
        </div>
        <div v-if="availableVetoRules.length === 0" class="text-xs text-amber-700">
          No hay restricciones activas que flexibilizar en esta matriz.
        </div>
        <div v-else class="flex flex-wrap gap-2">
          <label
            v-for="rule in availableVetoRules"
            :key="rule.causa"
            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer transition-colors"
            :class="
              relaxedRules.has(rule.causa)
                ? 'bg-amber-600 text-white border-amber-600 shadow-sm'
                : 'bg-white text-slate-700 border-slate-200 hover:border-amber-300'
            "
          >
            <input
              type="checkbox"
              :checked="relaxedRules.has(rule.causa)"
              @change="toggleRelaxedRule(rule.causa)"
              class="h-3.5 w-3.5 rounded border-slate-300 text-amber-600 focus:ring-amber-500"
            />
            <span>{{ rule.causa }}</span>
            <span class="text-[10px] opacity-75">({{ rule.count }})</span>
          </label>
        </div>
      </div>

      <!-- Alerta si no hay ningún cruce viable en modo limpio -->
      <div
        v-if="
          ocultarInviables &&
          MatrixCrossingStore.matrixCrossingsFilter.viabilidad &&
          MatrixCrossingStore.matrixCrossingsFilter.viabilidad.length > 0 &&
          !hasAnyViableCrossing
        "
        class="flex flex-col items-center justify-center py-10 text-center text-slate-400 space-y-2 bg-slate-50/50 rounded-xl border border-slate-100"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-slate-350" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="1.5"
            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
          />
        </svg>
        <span class="text-xs font-semibold text-slate-500">No se encontraron cruzamientos viables en la configuración actual.</span>
        <span class="text-[11px] text-slate-400">Haga clic en "Ver Inviables" para ver todas las combinaciones o modifique los pesos en el paso anterior.</span>
      </div>

      <!-- Cuadrícula -->
      <div v-else class="overflow-hidden border border-slate-100 rounded-xl shadow-sm">
        <div class="max-h-[500px] overflow-x-auto overflow-y-auto scrollbar-custom">
          <table class="table-auto w-full divide-y divide-slate-150">
            <thead class="bg-slate-50">
              <tr>
                <th
                  class="px-2 py-2 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500 bg-slate-50 border-r border-slate-100 sticky top-0 left-0 z-20 shadow-[2px_0_5px_rgba(0,0,0,0.02)] min-w-[110px]"
                >
                  PARENTALES
                </th>
                <!-- Envoltura <template> para evaluar v-if en el scope correcto de Vue 3 -->
                <template v-for="(flor, indexCol) in MatrixCrossingStore.matrixCrossingsFilter.flores || []" :key="flor.vrdad">
                  <th
                    v-if="!ocultarInviables || isColumnViable(indexCol)"
                    :class="['px-2 py-2 text-center text-[11px] font-bold uppercase tracking-wider border-r border-slate-100 sticky top-0 z-10 min-w-[75px]', flor.sxo === 'Hembra' || isEmasculatedLocal(flor.vrdad) ? 'bg-rose-50/80 text-rose-900' : 'bg-sky-50/80 text-sky-900']"
                  >
                    <span
                      class="block font-extrabold text-slate-800 leading-tight cursor-pointer hover:underline hover:text-emerald-700 transition-colors"
                      @click="openVarietyProfile(flor.vrdad)"
                    >
                      {{ flor.vrdad }}
                    </span>
                    <span
                      v-if="MatrixCrossingStore.matrixCrossingsFilter.viabilidad?.[0]?.[indexCol]?.vm2 !== undefined"
                      class="inline-flex items-center mt-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-50 text-slate-500 border border-slate-100"
                    >
                      VM: {{ MatrixCrossingStore.matrixCrossingsFilter.viabilidad[0][indexCol].vm2 ?? "N/D" }}
                    </span>
                    <span class="block text-[9px] text-slate-400 font-semibold mt-0.5 mb-0.5">Polen: {{ flor.polen }} ({{ flor.sxo }}) | Flores: {{ flor.cantidad_flores || 0 }}</span>
                    <button 
                      v-if="flor.sxo === 'Macho' && !isEmasculatedLocal(flor.vrdad)"
                      @click="promptEmasculate(flor.vrdad)"
                      class="mt-1 bg-rose-100 hover:bg-rose-200 text-rose-700 text-[8px] font-bold py-0.5 px-1.5 rounded uppercase mx-auto block"
                    >
                      Emascular
                    </button>
                    <span v-else-if="isEmasculatedLocal(flor.vrdad)" class="mt-1 flex flex-col items-center">
                      <span class="text-rose-600 text-[8px] font-black uppercase block">[EMASCULADA]</span>
                      <button @click.stop="revertEmasculate(flor.vrdad)" class="mt-0.5 text-[8px] underline text-slate-500 hover:text-slate-700">Deshacer</button>
                    </span>
                  </th>
                </template>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
              <!-- Envoltura <template> para evaluar v-if en el scope correcto de Vue 3 -->
              <template v-for="(viabilidadRow, indexRow) in viabilidadPaginada" :key="indexRow">
                <tr v-if="!ocultarInviables || isRowViable(viabilidadRow)" class="hover:bg-slate-50/40 transition-colors">
                  <!-- Celda Madre Fija a la izquierda -->
                  <td
                    :class="['whitespace-nowrap px-2 py-2 text-center text-[11px] font-bold border-r border-slate-100 sticky left-0 z-10 shadow-[2px_0_5px_rgba(0,0,0,0.02)] min-w-[110px]', viabilidadRow[0].sxo === 'Hembra' || isEmasculatedLocal(viabilidadRow[0].varA) ? 'bg-rose-50/60 text-rose-900' : 'bg-sky-50/60 text-sky-900']"
                  >
                    <span
                      class="block font-extrabold text-slate-800 leading-tight cursor-pointer hover:underline hover:text-emerald-700 transition-colors"
                      @click="openVarietyProfile(viabilidadRow[0].varA)"
                      >{{ viabilidadRow[0].varA }}</span
                    >
                    <span class="inline-flex items-center mt-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-50 text-slate-500 border border-slate-100">
                      VM: {{ getRowVm(viabilidadRow) }}
                    </span>
                    <span class="block text-[9px] text-slate-400 mt-0.5 font-semibold">Polen: {{ viabilidadRow[0].polen }} ({{ viabilidadRow[0].sxo }}) | Flores: {{ viabilidadRow[0].cantidad_flores || 0 }}</span>
                    <button 
                      v-if="viabilidadRow[0].sxo === 'Macho' && !isEmasculatedLocal(viabilidadRow[0].varA)"
                      @click="promptEmasculate(viabilidadRow[0].varA)"
                      class="mt-1 bg-rose-100 hover:bg-rose-200 text-rose-700 text-[8px] font-bold py-0.5 px-1.5 rounded uppercase mx-auto block"
                    >
                      Emascular
                    </button>
                    <span v-else-if="isEmasculatedLocal(viabilidadRow[0].varA)" class="mt-1 flex flex-col items-center">
                      <span class="text-rose-600 text-[8px] font-black uppercase block">[EMASCULADA]</span>
                      <button @click.stop="revertEmasculate(viabilidadRow[0].varA)" class="mt-0.5 text-[8px] underline text-slate-500 hover:text-slate-700">Deshacer</button>
                    </span>
                  </td>

                  <!-- Celdas de la matriz filtradas por columna -->
                  <template v-for="(car, indexCol) in viabilidadRow" :key="indexCol">
                    <td
                      v-if="!ocultarInviables || isColumnViable(indexCol)"
                      :class="[
                        car?.viabilidad
                          ? 'bg-blue-50/50 hover:bg-blue-100/50 border-r border-blue-100/50 text-blue-800'
                          : 'bg-slate-50/50 hover:bg-slate-100/50 border-r border-slate-100 text-slate-400 opacity-60'
                      ]"
                      class="p-1.5 text-center border-b border-slate-100 transition-all duration-200 min-w-[75px]"
                    >
                      <div class="flex flex-col items-center justify-center space-y-1">
                        <input
                          type="checkbox"
                          :checked="!!car?.viabilidad"
                          :disabled="car.varA === car.varB"
                          @click="toggleCruzamiento(car, $event)"
                          class="h-3.5 w-3.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-100 transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed disabled:bg-slate-200"
                        />
                        <div v-if="car?.viabilidad && !car?.emasculado && (Number(car?.polen2) <= 20 || Number(car?.polen) > 20) && car?.varA !== car?.varB" class="mb-1">
                          <span class="bg-indigo-100 text-indigo-700 text-[8px] font-bold px-1.5 py-0.5 rounded shadow-sm" title="Cruce Recíproco (Sexos Invertidos)">🔄 Recíproco</span>
                        </div>
                        <div class="flex flex-col items-center justify-center w-full border-t border-slate-100/50 pt-1.5 mt-1 space-y-1">
                          <span class="text-[9px] font-extrabold tracking-tight leading-none text-slate-700 text-center">
                            DG: {{ getDistancia(car?.varA, car?.varB) || "NA" }}
                          </span>
                          <span class="text-[8.5px] font-extrabold tracking-tight leading-none text-rose-700 text-center mt-0.5">
                            K: {{ car?.kinship_score !== undefined && car?.kinship_score !== null ? Number(car?.kinship_score).toFixed(3) : "NA" }}
                          </span>
                          <span v-if="car?.emasculado" class="text-[7.5px] font-black text-rose-600 block text-center uppercase mt-0.5 leading-none">
                            [EMASCULADA]
                          </span>
                          <!-- Botón Comparador Lado a Lado -->
                          <button
                            @click.stop="openParentComparator(car?.varA, car?.varB, car?.viabilidad, car?.causa_veto)"
                            class="text-[8px] font-bold px-1.5 py-0.5 bg-slate-100 hover:bg-emerald-50 text-slate-650 hover:text-emerald-700 rounded border border-slate-200/60 hover:border-emerald-200 transition-all duration-150 flex items-center justify-center space-x-0.5"
                            title="Comparar Progenitores Lado a Lado"
                          >
                            <i class="fa fa-balance-scale"></i>
                            <span>VS</span>
                          </button>
                        </div>
                      </div>
                    </td>
                  </template>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
        <!-- Barra de Paginación de la Matriz -->
        <div v-if="totalPaginasMatriz > 1" class="flex items-center justify-between px-4 py-2.5 bg-slate-50 border-t border-slate-200 text-xs">
          <span class="text-slate-600 font-semibold">
            Mostrando parentales {{ (paginaMatriz - 1) * filasPorPaginaMatriz + 1 }} a {{ Math.min(paginaMatriz * filasPorPaginaMatriz, filasFiltradasMatriz.length) }} de {{ filasFiltradasMatriz.length }}
          </span>
          <div class="flex items-center space-x-2">
            <button
              @click="paginaMatriz--"
              :disabled="paginaMatriz <= 1"
              class="px-2.5 py-1 rounded border bg-white text-slate-700 font-bold disabled:opacity-40 cursor-pointer hover:bg-slate-100 transition-colors"
            >
              Anterior
            </button>
            <span class="font-bold text-slate-700">Página {{ paginaMatriz }} de {{ totalPaginasMatriz }}</span>
            <button
              @click="paginaMatriz++"
              :disabled="paginaMatriz >= totalPaginasMatriz"
              class="px-2.5 py-1 rounded border bg-white text-slate-700 font-bold disabled:opacity-40 cursor-pointer hover:bg-slate-100 transition-colors"
            >
              Siguiente
            </button>
          </div>
        </div>
      </div>

    </div>

    
      </div> <!-- Fin Contenido Matriz -->

      <!-- Contenido Estadisticas -->
      <div v-if="activeTab === 'estadisticas'" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex flex-col items-center justify-center">
            <span class="text-3xl font-black text-slate-800">{{ statsResumen.totalCruces }}</span>
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider mt-1">Cruces Totales Evaluados</span>
          </div>
          <div class="bg-emerald-50 p-6 rounded-2xl border border-emerald-100 shadow-sm flex flex-col items-center justify-center">
            <span class="text-3xl font-black text-emerald-700">{{ statsResumen.totalViables }}</span>
            <span class="text-xs font-bold text-emerald-600/80 uppercase tracking-wider mt-1">Cruces Viables</span>
            <span class="text-[10px] font-bold text-emerald-500 mt-0.5">({{ ((statsResumen.totalViables / statsResumen.totalCruces) * 100 || 0).toFixed(1) }}%)</span>
          </div>
          <div class="bg-rose-50 p-6 rounded-2xl border border-rose-100 shadow-sm flex flex-col items-center justify-center">
            <span class="text-3xl font-black text-rose-700">{{ statsResumen.totalInviables }}</span>
            <span class="text-xs font-bold text-rose-600/80 uppercase tracking-wider mt-1">Cruces Descartados (Vetados)</span>
            <span class="text-[10px] font-bold text-rose-500 mt-0.5">({{ ((statsResumen.totalInviables / statsResumen.totalCruces) * 100 || 0).toFixed(1) }}%)</span>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden mt-6">
          <div class="px-6 py-4 bg-slate-50 border-b border-slate-100">
            <h3 class="text-sm font-black text-slate-700 uppercase tracking-wide">Razones de Descarte (Veto Biológico y Sanitario)</h3>
            <p class="text-[11px] text-slate-500 mt-1 font-semibold">Cuantificación de las reglas de negocio que bloquearon los cruces inviables.</p>
          </div>
          <table class="w-full text-left table-auto">
            <thead>
              <tr class="bg-white border-b border-slate-100">
                <th class="px-6 py-3 text-xs font-bold text-slate-400 uppercase tracking-wider">Causa de Inviabilidad</th>
                <th class="px-6 py-3 text-xs font-bold text-slate-400 uppercase tracking-wider text-right w-32">Cruces Afectados</th>
                <th class="px-6 py-3 text-xs font-bold text-slate-400 uppercase tracking-wider w-48">Impacto</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
              <tr v-for="item in statsResumen.sortedCausas" :key="item.causa" class="hover:bg-slate-50/50 transition-colors">
                <td class="px-6 py-3 text-sm font-semibold text-slate-700 flex items-center">
                  <span class="w-2 h-2 rounded-full mr-2" :class="item.causa.includes('sexo') ? 'bg-indigo-400' : 'bg-rose-400'"></span>
                  {{ item.causa }}
                </td>
                <td class="px-6 py-3 text-sm font-black text-slate-800 text-right">
                  {{ item.count }}
                </td>
                <td class="px-6 py-3">
                  <div class="w-full bg-slate-100 rounded-full h-2">
                    <div class="bg-rose-500 h-2 rounded-full" :style="`width: ${(item.count / statsResumen.totalInviables) * 100}%`"></div>
                  </div>
                  <div class="text-[9px] font-bold text-slate-400 text-right mt-1">{{ ((item.count / statsResumen.totalInviables) * 100).toFixed(1) }}% de los vetos</div>
                </td>
              </tr>
              <tr v-if="statsResumen.sortedCausas.length === 0">
                <td colspan="3" class="px-6 py-8 text-center text-slate-400 text-sm font-semibold">No hay cruces descartados en esta configuración.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Fin Contenido Estadisticas -->

    <!-- Botones de Navegación -->
    <div class="flex justify-between items-center pt-2">
      <div class="text-[11px] font-bold text-slate-600 bg-emerald-50/80 px-3 py-1.5 rounded-lg border border-emerald-100 flex items-center shadow-sm">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-emerald-600 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        Seleccionados: <span class="text-emerald-700 font-black ml-1 text-sm">{{ countSelectedCrossings }}</span>
      </div>
      <button
        @click="submitCruzamientos"
        :disabled="isNavigating"
        class="flex items-center px-5 py-2 text-xs font-bold text-white bg-cenicana hover:bg-cenicana-800 disabled:opacity-75 disabled:cursor-wait rounded-xl shadow-md transition-all duration-200 cursor-pointer"
      >
        <svg v-if="isNavigating" class="animate-spin -ml-1 mr-2 h-3.5 w-3.5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <span>{{ isNavigating ? "Preparando sugerencias..." : "Programar Cruzamientos" }}</span>
        <svg v-if="!isNavigating" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 ml-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
        </svg>
      </button>
    </div>
  </div>
  <input type="hidden" v-model="selectedCdCntble" id="proyecto_id_modal" />
  <input type="hidden" v-model="selectedVariety" id="variedad" />
  <input type="hidden" v-model="selectedMegaAmbiente" id="ambiente" />

  <!-- Drawer de Hoja de Vida de la Variedad (Quick Drawer) -->
  <VarietyProfileDrawer v-model:isOpen="isDrawerOpen" :varietyName="selectedVarietyForDrawer" />

  <!-- Modal de Comparación Lado a Lado -->
  <ParentComparatorModal
    v-model:isOpen="isComparatorOpen"
    :motherName="comparatorMother"
    :fatherName="comparatorFather"
    :initiallyViable="comparatorInitiallyViable"
    :causaVeto="comparatorCausa"
  />

  <!-- Modal de Flores de Otros Proyectos / Bolsa Común -->
  <ExternalFlowersModal
    v-model:isOpen="isExternalFlowersModalOpen"
    :currentProject="selectedCdCntble"
    @flowerAssigned="handleFlowerAssigned"
  />

    <!-- Modal HTML de Emasculación -->
    <div v-if="showEmasculateModal" class="relative z-[9999]" aria-labelledby="modal-title" role="dialog" aria-modal="true">
      <div class="fixed inset-0 bg-slate-900/60 transition-opacity"></div>
      <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
          <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
            <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
              <div class="sm:flex sm:items-start">
                <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-rose-100 sm:mx-0 sm:h-10 sm:w-10">
                  <svg class="h-6 w-6 text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                  </svg>
                </div>
                <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left">
                  <h3 class="text-lg font-black leading-6 text-slate-900" id="modal-title">Atención: Incompatibilidad de Sexo</h3>
                  <div class="mt-2">
                    <p class="text-sm text-slate-500 font-medium">
                      Estás seleccionando un cruce entre dos variedades masculinas. Para que sea biológicamente viable, debes elegir cuál de las dos actuará como <strong>Hembra (Receptora)</strong>.
                    </p>
                    <div class="mt-4 bg-slate-50 border border-slate-100 rounded-lg p-3">
                      <p class="text-sm text-slate-700 font-bold mb-3 text-center">
                        ¿A cuál de los dos deseas Emascular?
                      </p>
                      <div class="flex flex-col space-y-2 sm:flex-row sm:space-y-0 sm:space-x-3 justify-center">
                         <button @click="confirmEmasculateAction(emasculateTargetCar?.varA)" type="button" class="inline-flex w-full justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-indigo-500">
                           {{ emasculateTargetCar?.varA || emasculateTargetVar }} (Fila)
                         </button>
                         <button v-if="emasculateTargetCar?.varB" @click="confirmEmasculateAction(emasculateTargetCar?.varB)" type="button" class="inline-flex w-full justify-center rounded-lg bg-rose-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-rose-500">
                           {{ emasculateTargetCar?.varB }} (Columna)
                         </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="bg-slate-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
              <button @click="cancelEmasculateAction" type="button" class="mt-3 inline-flex w-full justify-center rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 hover:bg-slate-50 sm:mt-0 sm:w-auto">Cancelar</button>
            </div>
          </div>
        </div>
      </div>

    </div>
</div>
</template>

<script setup lang="ts">
import { ref, watch, onMounted, computed } from "vue";
import { useRouter } from "vue-router";
import { useMatrixCrossingStore } from "@/stores/crossingmatrix";
import { useToast } from "vue-toastification";
import type { CruzamientoSeleccionado } from "@/services/types";
import VarietyProfileDrawer from "@/components/VarietyProfileDrawer.vue";
import ParentComparatorModal from "@/components/ParentComparatorModal.vue";
import ExternalFlowersModal from "@/components/ExternalFlowersModal.vue";
const showEmasculateModal = ref(false);
const emasculateTargetVar = ref("");
const emasculateTargetCar = ref<any>(null);

const emasculadasLocales = ref(new Set<string>());
const emasculadasOriginalData = ref(new Map<string, any>());

const isEmasculatedLocal = (varName: string) => {
  return emasculadasLocales.value.has(varName);
};

const promptEmasculate = (varName: string) => {
  emasculateTargetVar.value = varName;
  // Usamos el mismo modal pero sin "emasculateTargetCar", indicando que es global para la variedad
  emasculateTargetCar.value = null; 
  showEmasculateModal.value = true;
};


const confirmGlobalEmasculate = () => {
  const varName = emasculateTargetVar.value;
  emasculadasLocales.value.add(varName);

  // Guardar datos originales
  const flores = MatrixCrossingStore.matrixCrossingsFilter.flores || [];
  const flor = flores.find((f: any) => f.vrdad === varName);
  if (flor) {
    if (!emasculadasOriginalData.value.has(varName)) {
      emasculadasOriginalData.value.set(varName, { polen: flor.polen, sxo: flor.sxo });
    }
    flor.polen = 0;
    flor.sxo = 'Hembra'; // <- Ahora dice Hembra
  }

  recalculateMatrixViability();
  
  localStorage.setItem(emasculadasKey.value, JSON.stringify(Array.from(emasculadasLocales.value)));
  
  toast.success('Variedad ' + varName + ' emasculada. Matriz recalculada.');
  showEmasculateModal.value = false;
};

const revertEmasculate = (varName: string) => {
  emasculadasLocales.value.delete(varName);
  
  const flores = MatrixCrossingStore.matrixCrossingsFilter.flores || [];
  const flor = flores.find((f: any) => f.vrdad === varName);
  if (flor) {
    const orig = emasculadasOriginalData.value.get(varName);
    if (orig) {
      flor.polen = orig.polen;
      flor.sxo = orig.sxo;
    }
  }

  recalculateMatrixViability();
  
  localStorage.setItem(emasculadasKey.value, JSON.stringify(Array.from(emasculadasLocales.value)));
  
  toast.info('Variedad ' + varName + ' restaurada a su estado original.');
};

const recalculateMatrixViability = () => {
  const viabilidades = MatrixCrossingStore.matrixCrossingsFilter.viabilidad || [];
  viabilidades.forEach((row: any) => {
    row.forEach((cell: any) => {
      if (!cell || !cell.varA || !cell.varB) return;
      
      const motherEmasc = emasculadasLocales.value.has(cell.varA);
      const fatherEmasc = emasculadasLocales.value.has(cell.varB);
      
      if (motherEmasc) {
          cell.polen = 0;
          cell.sxo = 'Hembra';
      } else {
          const origA = emasculadasOriginalData.value.get(cell.varA);
          if (origA) {
              cell.polen = origA.polen;
              cell.sxo = origA.sxo;
          }
      }
      
      if (fatherEmasc) {
          cell.polen2 = 0;
          cell.sxo2 = 'Hembra';
      } else {
          const origB = emasculadasOriginalData.value.get(cell.varB);
          if (origB) {
              cell.polen2 = origB.polen;
              cell.sxo2 = origB.sxo;
          }
      }

      const motherSex = cell.sxo;
      const fatherSex = cell.sxo2;

      // Restablecer el veto primero, borrando vetos previos inyectados por emasculacion o desemasculacion
      if (cell.causa_veto) {
        cell.causa_veto = cell.causa_veto.replace(/\s*\|?\s*Incompatibilidad de sexo \(Ambos son Macho\)/g, '');
        cell.causa_veto = cell.causa_veto.replace(/\s*\|?\s*Incompatibilidad de sexo \(Amb[oa]s son Hembra\)/g, '');
        cell.causa_veto = cell.causa_veto.replace(/^[\s|]+|[\s|]+$/g, '');
        if (
          cell.causa_veto === 'Incompatibilidad de sexo (Ambos son Macho)' ||
          cell.causa_veto === 'Incompatibilidad de sexo (Ambos son Hembra)' ||
          cell.causa_veto === 'Incompatibilidad de sexo (Ambas son Hembra)' ||
          cell.causa_veto === 'Cruce viable'
        ) {
          cell.causa_veto = '';
        }
      }

      // Re-aplicar vetos (respetando siempre autogamia en la diagonal)
      if (cell.varA === cell.varB) {
        cell.viabilidad = false;
        cell.emasculado = false;
      } else if (motherSex === 'Macho' && fatherSex === 'Macho') {
         cell.viabilidad = false;
         cell.emasculado = false;
         cell.causa_veto = (cell.causa_veto && cell.causa_veto !== '' ? cell.causa_veto + ' | ' : '') + 'Incompatibilidad de sexo (Ambos son Macho)';
      } else if (motherSex === 'Hembra' && fatherSex === 'Hembra') {
         cell.viabilidad = false;
         cell.emasculado = false;
         cell.causa_veto = (cell.causa_veto && cell.causa_veto !== '' ? cell.causa_veto + ' | ' : '') + 'Incompatibilidad de sexo (Ambos son Hembra)';
      } else if (motherSex === 'Macho' && fatherSex === 'Hembra') {
         cell.viabilidad = false;
         cell.emasculado = false;
         cell.causa_veto = (cell.causa_veto && cell.causa_veto !== '' ? cell.causa_veto + ' | ' : '') + 'Incompatibilidad de sexo (Ambos son Macho)';
      } else {
         if (!cell.causa_veto || cell.causa_veto.trim() === '') {
            cell.viabilidad = true;
            if (motherEmasc) cell.emasculado = true;
            else cell.emasculado = false;
            cell.causa_veto = 'Cruce viable';
         } else {
            cell.viabilidad = false;
            cell.emasculado = false;
         }
      }
    });
  });
};




const confirmEmasculateAction = (targetVar = null) => {
  if (!emasculateTargetCar.value && typeof confirmGlobalEmasculate === 'function') {
    return confirmGlobalEmasculate();
  }

  if (emasculateTargetCar.value) {
    let carToActivate = emasculateTargetCar.value;
    
    // Si eligieron al Padre (Columna) en lugar de la Madre (Fila), activamos la celda recíproca
    
    if (typeof emasculadasLocales !== 'undefined') {
      emasculadasLocales.value.add(targetVar);
      localStorage.setItem(emasculadasKey.value, JSON.stringify(Array.from(emasculadasLocales.value)));
    }
    if (typeof emasculatedVarieties !== 'undefined') {
      emasculatedVarieties.value.add(targetVar);
      localStorage.setItem(emasculadasKey.value, JSON.stringify(Array.from(emasculatedVarieties.value)));
    }
    if (targetVar === carToActivate.varB) {
       let found = false;
       
       if (typeof viabilidadesMatriz !== 'undefined') {
         const rows = viabilidadesMatriz.value || [];
         for (const row of rows) {
           if (row && Array.isArray(row)) {
             for (const cell of row) {
               if (cell && cell.varA === carToActivate.varB && cell.varB === carToActivate.varA) {
                 carToActivate = cell;
                 found = true;
                 break;
               }
             }
           }
           if (found) break;
         }
       } else if (typeof MatrixCrossingStore !== 'undefined') {
         const viabilidades = MatrixCrossingStore.matrixCrossingsFilter.viabilidad || [];
         for (const row of viabilidades) {
           if (row && Array.isArray(row)) {
             for (const cell of row) {
               if (cell && cell.varA === carToActivate.varB && cell.varB === carToActivate.varA) {
                 carToActivate = cell;
                 found = true;
                 break;
               }
             }
           }
           if (found) break;
         }
       }
       
       if (found) {
         toast.success(`Cruce recíproco activado: ${carToActivate.varA} (Hembra) x ${carToActivate.varB} (Macho)`);
       }
    }

    carToActivate.emasculado = true;
    carToActivate.viabilidad = true;
    if (carToActivate.flores_madre !== undefined) {
      carToActivate.flores_madre = 1;
      carToActivate.flores_padre = 1;
    }
    
    // Save draft
    if (typeof draftKey !== 'undefined') {
       const savedState = [];
       if (typeof viabilidadesMatriz !== 'undefined') {
         const rows = viabilidadesMatriz.value || [];
         rows.forEach((row) => {
           if (row && Array.isArray(row)) {
             row.forEach((c) => {
               if (c && c.varA && c.varB) {
                 savedState.push({ varA: c.varA.trim(), varB: c.varB.trim(), viabilidad: !!c.viabilidad, emasculado: !!c.emasculado });
               }
             });
           }
         });
       } else if (typeof MatrixCrossingStore !== 'undefined') {
         const viabilidades = MatrixCrossingStore.matrixCrossingsFilter.viabilidad || [];
         viabilidades.forEach((row) => {
           if (row && Array.isArray(row)) {
             row.forEach((c) => {
               if (c && c.varA && c.varB) {
                 savedState.push({ varA: c.varA.trim(), varB: c.varB.trim(), viabilidad: !!c.viabilidad, emasculado: !!c.emasculado });
               }
             });
           }
         });
       }
       localStorage.setItem(draftKey.value, JSON.stringify(savedState));
    }
  }
  showEmasculateModal.value = false;
  emasculateTargetCar.value = null;
  if (typeof recalculateMatrixViability === 'function') recalculateMatrixViability();
};

const cancelEmasculateAction = () => {
  emasculateTargetCar.value = null;
  showEmasculateModal.value = false;
};


const MatrixCrossingStore = useMatrixCrossingStore();
const toast = useToast();
const router = useRouter();

const selectedVariety = ref("");
const selectedMegaAmbiente = ref("");
const selectedCdCntble = ref("");
const ocultarInviables = ref(true); // Vista compacta limpia por defecto (Madres en filas x Padres en columnas)
const isLoading = ref(false);
const showICHelp = ref(false);
const tipoMapaCalor = ref("");
const activeTab = ref('matriz');

const statsResumen = computed(() => {
  const viabilidad = MatrixCrossingStore.matrixCrossingsFilter.viabilidad || [];
  let totalCruces = 0;
  let totalViables = 0;
  let totalInviables = 0;
  const causasCount = {};

  viabilidad.forEach(row => {
    row.forEach(car => {
      if (!car || !car.varA || !car.varB) return;
      totalCruces++;
      if (car.viabilidad) {
        totalViables++;
      } else {
        totalInviables++;
        let causa = car.causa_veto || "Desconocida";
        if (causa.startsWith(" | ")) causa = causa.substring(3);
        if (causa.endsWith(" | ")) causa = causa.substring(0, causa.length - 3);
        const causas = causa.split(" | ");
        causas.forEach(c => {
          const clean = c.trim();
          if (!clean) return;
          if (!causasCount[clean]) causasCount[clean] = 0;
          causasCount[clean]++;
        });
      }
    });
  });

  const sortedCausas = Object.keys(causasCount).map(key => ({
    causa: key,
    count: causasCount[key]
  })).sort((a, b) => b.count - a.count);

  return {
    totalCruces,
    totalViables,
    totalInviables,
    sortedCausas
  };
});

// State for Flexibilizar Filtros
const showFlexibilizarPanel = ref(false);
const relaxedRules = ref<Set<string>>(new Set());

const availableVetoRules = computed(() => {
  const viabilidad = MatrixCrossingStore.matrixCrossingsFilter.viabilidad;
  if (!viabilidad || !Array.isArray(viabilidad)) return [];
  const counts: Record<string, number> = {};
  viabilidad.forEach((row: any) => {
    row.forEach((car: any) => {
      if (!car || !car.varA || !car.varB) return;
      const origV = car._orig_viabilidad !== undefined ? car._orig_viabilidad : car.viabilidad;
      const origC = car._orig_causa !== undefined ? car._orig_causa : car.causa_veto;
      if (origV || !origC) return;
      origC.split(" | ").forEach((c: string) => {
        const clean = c.trim();
        if (!clean) return;
        counts[clean] = (counts[clean] || 0) + 1;
      });
    });
  });
  return Object.entries(counts)
    .map(([causa, count]) => ({ causa, count }))
    .sort((a, b) => b.count - a.count);
});

const applyRelaxedRules = () => {
  const viabilidad = MatrixCrossingStore.matrixCrossingsFilter.viabilidad;
  if (!viabilidad || !Array.isArray(viabilidad)) return;
  viabilidad.forEach((row: any) => {
    row.forEach((car: any) => {
      if (!car) return;
      if (car._orig_viabilidad === undefined) {
        car._orig_viabilidad = !!car.viabilidad;
        car._orig_causa = car.causa_veto || "";
      }
      if (car._orig_viabilidad) return;
      const remaining = String(car._orig_causa || "")
        .split(" | ")
        .map((s: string) => s.trim())
        .filter((s: string) => s && !relaxedRules.value.has(s));
      if (remaining.length === 0) {
        car.viabilidad = true;
        car.causa_veto = "";
      } else {
        car.viabilidad = false;
        car.causa_veto = remaining.join(" | ");
      }
    });
  });
};

const toggleRelaxedRule = (causa: string) => {
  const next = new Set(relaxedRules.value);
  if (next.has(causa)) next.delete(causa);
  else next.add(causa);
  relaxedRules.value = next;
  applyRelaxedRules();
};

const resetRelaxedRules = () => {
  relaxedRules.value = new Set();
  applyRelaxedRules();
};

// State for ExternalFlowersModal
const isExternalFlowersModalOpen = ref(false);

const restoreMatrixLocalState = (activeProj: string, activeAmb: string) => {
  // 1. Restaurar variedades emasculadas antes de aplicar el borrador de celdas
  emasculadasLocales.value.clear();
  emasculadasOriginalData.value.clear();
  const storedEmasc = localStorage.getItem(`sivarcc_draft_emasculadas_${activeProj}_${activeAmb}`);
  if (storedEmasc) {
    try {
      const parsedEmasc = JSON.parse(storedEmasc);
      if (Array.isArray(parsedEmasc) && parsedEmasc.length > 0) {
        const flores = MatrixCrossingStore.matrixCrossingsFilter.flores || [];
        parsedEmasc.forEach((varName: string) => {
          if (!varName) return;
          emasculadasLocales.value.add(varName);
          const flor = flores.find((f: any) => f.vrdad === varName);
          if (flor) {
            emasculadasOriginalData.value.set(varName, { polen: flor.polen, sxo: flor.sxo });
            flor.polen = 0;
            flor.sxo = "Hembra";
          }
        });
        recalculateMatrixViability();
      }
    } catch (e) {
      console.warn("No se pudo restaurar borrador de emasculadas:", e);
    }
  }

  // 2. Reaplicar reglas flexibilizadas si el usuario tenía alguna activa
  if (relaxedRules.value.size > 0) {
    applyRelaxedRules();
  }

  // 3. Restaurar el borrador en O(N^2) usando Map
  const storedDraft = localStorage.getItem(`sivarcc_draft_crossings_${activeProj}_${activeAmb}`);
  if (storedDraft) {
    try {
      const savedState = JSON.parse(storedDraft);
      const draftMap = new Map<string, any>();
      if (Array.isArray(savedState)) {
        savedState.forEach((d: any) => {
          if (d && d.varA && d.varB) {
            draftMap.set(`${d.varA.trim()}|${d.varB.trim()}`, d);
          }
        });
      }
      const viabilidades = MatrixCrossingStore.matrixCrossingsFilter.viabilidad || [];
      viabilidades.forEach((row: any) => {
        row.forEach((car: any) => {
          if (car && car.varA && car.varB) {
            const match = draftMap.get(`${car.varA.trim()}|${car.varB.trim()}`);
            if (match) {
              const sexConflict = car.causa_veto && car.causa_veto.includes("Incompatibilidad de sexo") && !match.emasculado;
              if (!sexConflict) {
                car.viabilidad = match.viabilidad;
              }
            }
          }
        });
      });
    } catch (e) {
      console.warn("No se pudo restaurar borrador de matriz:", e);
    }
  }
};

const handleFlowerAssigned = async () => {
  const activeProj = localStorage.getItem("step1CdCntble") || selectedCdCntble.value || localStorage.getItem("lastSelectedCdCntble") || localStorage.getItem("selectedCdCntble") || "010105";
  const activeAmb = selectedMegaAmbiente.value || localStorage.getItem("selectedMegaAmbiente") || "Semiseco";
  const activeVar = selectedVariety.value || localStorage.getItem("selectedVariety") || "";

  if (activeProj && activeVar) {
    isLoading.value = true;
    try {
      const caracterFiltro = localStorage.getItem("filtroCaracterIndividual");
      const pondProj = localStorage.getItem("selectedCdCntble") || "General";
      await MatrixCrossingStore.getMatrixCrossingList(activeProj, pondProj, activeVar, activeAmb, caracterFiltro);
      restoreMatrixLocalState(activeProj, activeAmb);
    } catch (error) {
      console.error("Error al recargar matriz tras asignar flor:", error);
    } finally {
      isLoading.value = false;
    }
  }
};

// Refs for VarietyProfileDrawer
const isDrawerOpen = ref(false);
const selectedVarietyForDrawer = ref("");

const getRowVm = (row: any[]) => {
  if (!row || row.length === 0) return "N/D";
  const validCell = row.find((cell) => cell && cell.vm !== null && cell.vm !== undefined && cell.vm !== "");
  return validCell ? validCell.vm : "N/D";
};

const openVarietyProfile = (name: string) => {
  if (name && name !== "null" && name !== "?") {
    selectedVarietyForDrawer.value = name;
    isDrawerOpen.value = true;
  }
};

// Estados para el Comparador Lado a Lado
const isComparatorOpen = ref(false);
const comparatorMother = ref("");
const comparatorFather = ref("");
const comparatorInitiallyViable = ref(true);
const comparatorCausa = ref("");

const openParentComparator = (mother: string, father: string, viable: boolean, causa: string = "") => {
  if (mother && father) {
    comparatorMother.value = mother;
    comparatorFather.value = father;
    comparatorInitiallyViable.value = viable;
    comparatorCausa.value = causa;
    isComparatorOpen.value = true;
  }
};

// Cargar datos del localStorage al montar el componente
onMounted(() => {
  const storedVariety = localStorage.getItem("selectedVariety");
  if (storedVariety) {
    selectedVariety.value = storedVariety;
  }

  const storedMegaAmbiente = localStorage.getItem("selectedMegaAmbiente");
  if (storedMegaAmbiente) {
    selectedMegaAmbiente.value = storedMegaAmbiente;
  }

  const storedCdCntble = localStorage.getItem("step1CdCntble") || localStorage.getItem("lastSelectedCdCntble") || localStorage.getItem("selectedCdCntble");
  if (storedCdCntble) {
    selectedCdCntble.value = storedCdCntble;
  }

});

// Watch para recargar los datos al cambiar los filtros con indicador de carga
watch([selectedMegaAmbiente, selectedCdCntble, selectedVariety], async ([newMegaAmbiente, newCdCntble, newVariety]) => {
  const activeProj = localStorage.getItem("step1CdCntble") || newCdCntble || localStorage.getItem("lastSelectedCdCntble") || localStorage.getItem("selectedCdCntble") || "010105";
  const activeAmb = newMegaAmbiente || localStorage.getItem("selectedMegaAmbiente") || "Semiseco";

  if ((newMegaAmbiente || newCdCntble) && newVariety) {
    isLoading.value = true;
    relaxedRules.value = new Set();
    showFlexibilizarPanel.value = false;
    sessionStorage.removeItem("sivarcc_relaxed_rules");
    try {
      const caracterFiltro = localStorage.getItem("filtroCaracterIndividual");
      const pondProj = localStorage.getItem("selectedCdCntble") || "General";
      await MatrixCrossingStore.getMatrixCrossingList(activeProj, pondProj, newVariety, activeAmb, caracterFiltro);

      restoreMatrixLocalState(activeProj, activeAmb);

    } catch (error) {
      console.error("Error al cargar la matriz de cruzamientos:", error);
      toast.error("Error al calcular la matriz de cruzamientos");
    } finally {
      isLoading.value = false;
    }
  }
});

// Helper reactivo para verificar si hay al menos UN cruce viable en toda la matriz
const countSelectedCrossings = computed(() => {
  let count = 0;
  const viabilidades = MatrixCrossingStore.matrixCrossingsFilter.viabilidad || [];
  viabilidades.forEach((row: any) => {
    if (row && Array.isArray(row)) {
      row.forEach((cell: any) => {
        if (cell && cell.viabilidad && cell.varA && cell.varB && cell.varA !== cell.varB) {
          count++;
        }
      });
    }
  });
  return count;
});

const hasAnyViableCrossing = computed(() => {
  const viabilidad = MatrixCrossingStore.matrixCrossingsFilter.viabilidad || [];
  return viabilidad.some((row: any) => row.some((car: any) => car?.viabilidad));
});

// Auto-desactivar "Ocultar Inviables" si no hay ninguna combinación viable
watch(
  hasAnyViableCrossing,
  (newVal) => {
    const viabilidad = MatrixCrossingStore.matrixCrossingsFilter.viabilidad || [];
    if (newVal === false && viabilidad.length > 0) {
      ocultarInviables.value = false;
    }
  },
  { immediate: true }
);

// Mapa O(1) de columnas viables para evitar millones de iteraciones en cada renderizado
const viableColumnsFlags = computed<boolean[]>(() => {
  const viabilidad = MatrixCrossingStore.matrixCrossingsFilter.viabilidad || [];
  if (viabilidad.length === 0) return [];
  const colCount = viabilidad[0]?.length || 0;
  const flags = new Array<boolean>(colCount).fill(false);
  for (let r = 0; r < viabilidad.length; r++) {
    const row = viabilidad[r];
    if (!row) continue;
    for (let c = 0; c < colCount; c++) {
      if (!flags[c] && row[c]?.viabilidad) {
        flags[c] = true;
      }
    }
  }
  return flags;
});

// Helper O(1) para verificar si un índice de columna (Padre) tiene al menos un cruce viable
const isColumnViable = (indexCol: number) => {
  return !!viableColumnsFlags.value[indexCol];
};

// Helper para verificar si una fila (Madre) tiene al menos un cruce viable
const isRowViable = (viabilidadRow: any[]) => {
  return viabilidadRow.some((car: any) => car?.viabilidad);
};

// Paginación de filas en la Matriz del Paso 3 (evita colapso del DOM al entrar y salir)
const paginaMatriz = ref(1);
const filasPorPaginaMatriz = ref(20);
const isNavigating = ref(false);

const filasFiltradasMatriz = computed(() => {
  const rows = MatrixCrossingStore.matrixCrossingsFilter.viabilidad || [];
  if (!ocultarInviables.value) return rows;
  return rows.filter((row: any) => isRowViable(row));
});

const totalPaginasMatriz = computed(() => {
  return Math.ceil(filasFiltradasMatriz.value.length / filasPorPaginaMatriz.value) || 1;
});

watch(ocultarInviables, () => {
  paginaMatriz.value = 1;
});

const viabilidadPaginada = computed(() => {
  if (isNavigating.value) return [];
  const rows = filasFiltradasMatriz.value;
  if (rows.length <= filasPorPaginaMatriz.value) return rows;
  const start = (paginaMatriz.value - 1) * filasPorPaginaMatriz.value;
  return rows.slice(start, start + filasPorPaginaMatriz.value);
});

// Función para obtener la distancia entre dos variables
const getDistancia = (varA: string, varB: string) => {
  if (varA && varB && varA === varB) return "NA";
  const distancias = MatrixCrossingStore.matrixCrossingsFilter.distancias || {};
  return distancias[varA]?.[varB] || "NA";
};


// El draftKey debe coincidir con el usado en la vista de Programacion de Cruzamientos
const draftKey = computed(() => `sivarcc_draft_crossings_${selectedCdCntble.value}_${selectedMegaAmbiente.value}`);
const emasculadasKey = computed(() => `sivarcc_draft_emasculadas_${selectedCdCntble.value}_${selectedMegaAmbiente.value}`);

// Función para alternar el cruzamiento cuando se hace click
const toggleCruzamiento = (car: any, event: Event) => {
  if (!car.viabilidad && car.causa_veto && car.causa_veto.includes("Ambos son Macho")) {
    if (event) event.preventDefault();
    emasculateTargetVar.value = car.varA;
    emasculateTargetCar.value = car;
    showEmasculateModal.value = true;
    return; // Esperamos la accion del modal
  } else if (car.viabilidad) {
    // Si se deselecciona, quitamos el flag por si acaso
    car.emasculado = false;
  }

  // Mutar la viabilidad localmente
  car.viabilidad = !car.viabilidad;


  // Recolectar todos los cruces para guardarlos en el borrador exacto
  const savedState: Array<{ varA: string; varB: string; viabilidad: boolean; emasculado?: boolean }> = [];
  const viabilidades = MatrixCrossingStore.matrixCrossingsFilter.viabilidad || [];
  viabilidades.forEach((row: any) => {
    row.forEach((c: any) => {
      if (c && c.varA && c.varB) {
        savedState.push({ varA: c.varA.trim(), varB: c.varB.trim(), viabilidad: !!c.viabilidad, emasculado: !!c.emasculado });
      }
    });
  });

  // Guardar en localStorage para que el Paso 4 lo recupere
  localStorage.setItem(draftKey.value, JSON.stringify(savedState));

};

// Función para enviar los cruzamientos y pasar al siguiente paso con feedback visual inmediato y auto-optimización
const submitCruzamientos = async () => {
  if (isNavigating.value) return;
  isNavigating.value = true;
  // Indicar al Paso 4 que viene desde Paso 3 para ejecutar la selección óptima de las mejores cruzas automáticamente
  sessionStorage.setItem("sivarcc_run_auto_optimize", "1");
  sessionStorage.setItem("sivarcc_relaxed_rules", JSON.stringify(Array.from(relaxedRules.value)));
  localStorage.removeItem(`sivarcc_step4_selection_${selectedCdCntble.value}_${selectedMegaAmbiente.value}`);
  // Permite pintar inmediatamente el estado de carga y vaciar la tabla antes del cambio de ruta
  await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
  router.push({ name: "crossing_suggestion_per_project.show" });
};
</script>

<style>
/* Estilos personalizados para la barra de desplazamiento */
.scrollbar-custom::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

.scrollbar-custom::-webkit-scrollbar-thumb {
  background-color: #10b981; /* Esmeralda */
  border-radius: 10px;
}

.scrollbar-custom::-webkit-scrollbar-track {
  background-color: #f8fafc; /* Slate 50 */
}
</style>
