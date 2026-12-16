<template>
  <div class="container mx-auto p-6">
    <div class="mb-6">
      <div class="mb-4">
        <BaseButton variant="secondary" size="sm" rounded="full" :to="{ name: 'mejoramiento.show' }">
          <template #icon-left>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 stroke-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
          </template>
          Volver a Mejoramiento
        </BaseButton>
      </div>
      <div class="flex justify-between items-center">
        <h1 class="text-2xl font-bold text-slate-800">Administración de Viveros</h1>
        <div class="flex gap-2">
          <BaseButton variant="secondary" :to="{ name: 'siembra_campo_viveros_lotes.show' }"> Administrar Lotes </BaseButton>
          <BaseButton variant="primary" :to="{ name: 'vivero_nuevo.show' }"> Registrar Nuevo Vivero </BaseButton>
        </div>
      </div>
    </div>

    <div class="bg-white shadow-md rounded my-6 p-4">
      <!-- Filtros y Paginación Superior -->
      <div class="flex flex-col md:flex-row justify-between items-center mb-4 gap-4">
        <div class="flex items-center">
          <label class="text-sm text-gray-600 mr-2">Mostrar</label>
          <select
            v-model="itemsPerPage"
            class="border border-gray-300 rounded px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-cenicana focus:border-transparent"
          >
            <option :value="5">5</option>
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
            <option :value="1000000">Todos</option>
          </select>
          <span class="text-sm text-gray-600 ml-2">registros</span>
        </div>

        <div class="relative w-full md:w-64">
          <input
            type="text"
            v-model="searchQuery"
            placeholder="Buscar vivero..."
            class="w-full border border-gray-300 rounded-full px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-cenicana focus:border-transparent"
          />
          <svg class="w-4 h-4 absolute right-3 top-2.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
          </svg>
        </div>
      </div>

      <div class="overflow-x-auto border border-gray-200 rounded-lg">
        <table class="min-w-full bg-white">
          <thead class="bg-gray-100 text-gray-600 uppercase text-sm leading-normal">
            <tr>
              <th class="py-3 px-4 text-center w-12"></th>
              <th class="py-3 px-4 text-left">Vivero</th>
              <th class="py-3 px-4 text-left">Ubicación</th>
              <th class="py-3 px-4 text-left">ID Plot Origen</th>
              <th class="py-3 px-4 text-left">Proyecto y Fecha</th>
              <th class="py-3 px-4 text-center">Estado</th>
              <th class="py-3 px-4 text-center">Acciones</th>
            </tr>
          </thead>
          <tbody class="text-gray-600 text-sm font-light">
            <tr v-if="loading" class="border-b border-gray-200">
              <td colspan="7" class="py-3 px-6 text-center">Cargando viveros...</td>
            </tr>
            <tr v-else-if="filteredViveros.length === 0" class="border-b border-gray-200">
              <td colspan="7" class="py-3 px-6 text-center">No se encontraron viveros que coincidan con la búsqueda.</td>
            </tr>
            <template v-else>
              <template v-for="vivero in paginatedViveros" :key="vivero.id">
                <tr class="border-b border-gray-200 hover:bg-gray-50 transition-colors">
                  <td class="py-3 px-4 text-center whitespace-nowrap">
                    <button
                      @click="toggleRow(vivero)"
                      class="text-slate-400 hover:text-cenicana transition-all p-1 hover:bg-slate-100 rounded"
                      title="Ver distribución de parcelas"
                    >
                      <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-4 w-4 transform transition-transform duration-200"
                        :class="{ 'rotate-90 text-cenicana': expandedViveros[vivero.id] }"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                      >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                      </svg>
                    </button>
                  </td>
                  <td class="py-3 px-4 text-left">
                    <div class="font-bold text-slate-800 whitespace-nowrap">{{ vivero.identificador_unico }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5 truncate max-w-[150px]" :title="vivero.nombre">{{ vivero.nombre }}</div>
                  </td>
                  <td class="py-3 px-4 text-left">
                    <div class="text-xs font-semibold text-slate-700 whitespace-nowrap">{{ vivero.ingenio }} - {{ formatHaciendaName(vivero.hacienda) }}</div>
                    <div class="mt-1 flex items-center gap-1.5 whitespace-nowrap">
                      <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                        Lote: {{ vivero.lote?.nombre_lote || "N/A" }}
                      </span>
                      <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-blue-50 text-blue-700 border border-blue-100">
                        N°: {{ vivero.consecutivo_vivero_ingenio || "N/A" }}
                      </span>
                    </div>
                  </td>
                  <td class="py-3 px-4 whitespace-nowrap">
                    <div class="text-xs text-gray-900 font-mono font-bold" :title="vivero.origen_parcela || 'N/A'">
                      {{ vivero.id_vivero_origen_formateado || "N/A" }}
                    </div>
                    <div class="text-[10px] text-slate-500 mt-0.5 flex items-center gap-1" v-if="vivero.origen_parcela && vivero.origen_parcela.split('-').length >= 5">
                      <span class="px-1 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200">
                        Prc: {{ vivero.origen_parcela.split('-').pop() }}
                      </span>
                      <span class="text-[9px] text-slate-400" :title="vivero.origen_parcela">({{ vivero.origen_parcela }})</span>
                    </div>
                  </td>
                  <td class="py-3 px-4">
                    <div class="text-xs font-semibold text-gray-900 truncate max-w-[150px]" v-if="vivero.proyecto_id" :title="vivero.proyecto?.nm_prycto">
                      {{ vivero.proyecto?.nm_prycto || "N/A" }}
                    </div>
                    <div class="text-xs" v-else>
                      <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 uppercase"
                        >Sin Sembrar / Vacío</span
                      >
                    </div>
                    <div class="text-[10px] text-slate-500 mt-1 flex items-center gap-1">
                      <svg v-if="vivero.proyecto_id" xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                      <span v-if="vivero.proyecto_id">{{ formatDate(vivero.fecha_siembra) }}</span>
                      <span v-else class="text-slate-400 font-mono italic">N/A</span>
                    </div>
                  </td>
                  <td class="py-3 px-4 text-center whitespace-nowrap">
                    <span
                      v-if="vivero.estado === 'Cosechado'"
                      class="px-2 py-1 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200 uppercase tracking-wider"
                    >
                      Cosechado
                    </span>
                    <span
                      v-else-if="vivero.proyecto_id"
                      class="px-2 py-1 rounded text-[10px] font-bold bg-green-100 text-green-800 border border-green-200 uppercase tracking-wider"
                    >
                      Activo
                    </span>
                    <span
                      v-else
                      class="px-2 py-1 rounded text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200 uppercase tracking-wider"
                    >
                      Pendiente
                    </span>
                  </td>
                  <td class="py-3 px-4 text-center">
                    <div class="flex item-center justify-center">
                      <button
                        v-if="vivero.proyecto_id"
                        @click="openCosechaModal(vivero)"
                        class="w-4 mr-2 transform hover:text-emerald-600 hover:scale-110 cursor-pointer text-slate-400"
                        title="Registrar Corte (Regeneración)"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-4 h-4">
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"
                          />
                        </svg>
                      </button>
                      <button
                        v-if="vivero.proyecto_id"
                        @click="openHistorialModal(vivero)"
                        class="w-4 mr-2 transform hover:text-indigo-500 hover:scale-110 cursor-pointer text-slate-400"
                        title="Ver Historial de Cortes"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-4 h-4">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                      </button>
                      <button
                        v-if="vivero.proyecto_id && vivero.estado !== 'Cosechado'"
                        @click="confirmarCosecha(vivero)"
                        class="w-4 mr-2 transform hover:text-amber-600 hover:scale-110 cursor-pointer text-slate-400"
                        title="Marcar como Cosechado (Finalizar Ciclo)"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-4 h-4">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                      </button>
                      <button
                        @click="openEstructuraModal(vivero.id)"
                        class="w-4 mr-2 transform hover:text-green-500 hover:scale-110 cursor-pointer text-slate-400"
                        title="Ver Estructura / Árbol Genealógico"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-4 h-4">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v7m0 0H8m4 0h4m-8 4h8M4 16h4m8 0h4" />
                        </svg>
                      </button>
                      <router-link
                        :to="{ name: 'vivero_editar.show', params: { id: vivero.id } }"
                        class="w-4 mr-2 transform hover:text-blue-500 hover:scale-110 cursor-pointer text-slate-400"
                        title="Editar"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"
                          />
                        </svg>
                      </router-link>
                      <button
                        @click="deleteVivero(vivero.id)"
                        class="w-4 mr-2 transform hover:text-red-500 hover:scale-110 cursor-pointer text-slate-400"
                        title="Eliminar"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                          />
                        </svg>
                      </button>
                    </div>
                  </td>
                </tr>
                <!-- Detalle de Parcelas Colapsable -->
                <tr v-if="expandedViveros[vivero.id]">
                  <td colspan="7" class="bg-slate-50 border-b border-gray-200 p-4">
                    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
                      <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-cenicana" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                        </svg>
                        Distribución de Parcelas y Trazabilidad de Cortes
                      </h4>
                      <div
                        v-if="loadingParcelas[vivero.id]"
                        class="text-xs text-slate-500 italic py-4 text-center bg-slate-50 rounded-lg flex items-center justify-center gap-2"
                      >
                        <svg class="animate-spin h-4 w-4 text-cenicana" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Cargando parcelas...</span>
                      </div>
                      <div
                        v-else-if="!vivero.parcelas || vivero.parcelas.length === 0"
                        class="text-xs text-slate-400 italic py-2 text-center bg-slate-50 rounded-lg"
                      >
                        Este vivero no tiene parcelas agregadas.
                      </div>
                      <div v-else class="overflow-x-auto rounded-lg border border-slate-100">
                        <table class="w-full text-left border-collapse text-xs">
                          <thead>
                            <tr class="bg-slate-50 text-slate-600 uppercase text-[10px] font-bold">
                              <th class="px-4 py-2.5 border-b border-slate-200">Parcela</th>
                              <th class="px-4 py-2.5 border-b border-slate-200">Variedad</th>
                              <th class="px-4 py-2.5 border-b border-slate-200">Pedigree</th>
                              <th class="px-4 py-2.5 border-b border-slate-200">Carácter</th>
                              <th class="px-4 py-2.5 border-b border-slate-200">ID Plot Orig.</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr
                              v-for="p in [...vivero.parcelas].sort((a, b) => a.numero_parcela - b.numero_parcela)"
                              :key="'list_parc_' + p.id"
                              class="border-b border-slate-100 hover:bg-slate-50 transition-colors"
                            >
                              <td class="px-4 py-2.5 font-bold text-slate-800">{{ p.numero_parcela }}</td>
                              <td class="px-4 py-2.5 font-bold text-cenicana">{{ p.variedad?.nm_vrdad || p.variedad_id || "N/A" }}</td>
                              <td class="px-4 py-2.5 text-slate-500">{{ p.variedad?.pdgree || "N/A" }}</td>
                              <td class="px-4 py-2.5 text-slate-600">
                                <span v-if="p.caracter?.nombre">{{ p.caracter.nombre }}</span>
                                <span v-else-if="vivero.caracter?.nombre" class="text-slate-400 italic" title="Heredado del Vivero">{{
                                  vivero.caracter.nombre
                                }}</span>
                                <span v-else>N/A</span>
                              </td>
                              <td class="px-4 py-2.5 text-slate-600 font-mono">{{ p.id_plot_origen || "N/A" }}</td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </td>
                </tr>
              </template>
            </template>
          </tbody>
        </table>
      </div>

      <!-- Paginación Inferior -->
      <div class="flex flex-col md:flex-row justify-between items-center mt-4 text-sm text-gray-600">
        <div>Mostrando {{ paginationStart }} a {{ paginationEnd }} de {{ filteredViveros.length }} registros</div>
        <div class="flex gap-2 mt-2 md:mt-0">
          <BaseButton variant="secondary" size="xs" rounded="md" @click="prevPage" :disabled="currentPage === 1"> Anterior </BaseButton>
          <div class="flex items-center px-2">Página {{ currentPage }} de {{ totalPages }}</div>
          <BaseButton variant="secondary" size="xs" rounded="md" @click="nextPage" :disabled="currentPage >= totalPages"> Siguiente </BaseButton>
        </div>
      </div>
    </div>

    <!-- Modal de Corte -->
    <div v-if="isCosechaModalOpen" class="fixed inset-0 flex items-center justify-center bg-slate-900/60 z-50 transition-opacity duration-300">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 overflow-hidden border border-slate-100">
        <!-- Header -->
        <div class="flex justify-between items-center border-b border-slate-100 p-5 bg-slate-50">
          <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wide">Registrar Corte</h4>
          <button @click="closeCosechaModal" class="text-slate-400 hover:text-slate-600 transition-colors text-2xl">&times;</button>
        </div>

        <!-- Body -->
        <form @submit.prevent="submitCosecha">
          <div class="p-6 space-y-4">
            <div class="p-3 bg-emerald-50/50 text-emerald-900 text-xs font-semibold rounded-lg border border-emerald-100/50">
              Registrando corte para el vivero <span class="font-bold">{{ viveroSeleccionado?.nombre }}</span> (Corte Actual:
              {{ viveroSeleccionado?.numero_corte }}).
            </div>

            <div>
              <label for="fecha_cosecha" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2"
                >Fecha del Corte <span class="text-red-500">*</span></label
              >
              <input
                v-model="cosechaForm.fecha_cosecha"
                id="fecha_cosecha"
                type="date"
                required
                class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-100 focus:border-emerald-400 outline-none transition-all"
              />
            </div>

            <div>
              <label for="ambiente" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2"
                >Uso para la Floración <span class="text-red-500">*</span></label
              >
              <select
                v-model="cosechaForm.ambiente"
                id="ambiente"
                required
                class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-100 focus:border-emerald-400 outline-none transition-all bg-white"
              >
                <option value="Natural">Natural</option>
                <option value="Fotoperiodo">Fotoperiodo</option>
              </select>
            </div>
          </div>

          <!-- Footer -->
          <div class="border-t border-slate-100 p-5 bg-slate-50 flex justify-end gap-3">
            <BaseButton variant="secondary" @click="closeCosechaModal"> Cancelar </BaseButton>
            <BaseButton type="submit" variant="primary" :loading="isSubmittingCosecha"> Guardar Corte </BaseButton>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal de Historial de Cortes -->
    <div v-if="isHistorialModalOpen" class="fixed inset-0 flex items-center justify-center bg-slate-900/60 z-50 transition-opacity duration-300">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl mx-4 overflow-hidden border border-slate-100">
        <!-- Header -->
        <div class="flex justify-between items-center border-b border-slate-100 p-5 bg-slate-50">
          <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wide">Historial de Cortes</h4>
          <button @click="closeHistorialModal" class="text-slate-400 hover:text-slate-600 transition-colors text-2xl">&times;</button>
        </div>

        <!-- Body -->
        <div class="p-6">
          <div class="mb-4 flex flex-col gap-2">
            <div class="text-sm text-slate-600">
              Historial de cortes para el vivero <span class="font-bold text-slate-800">{{ viveroSeleccionado?.nombre }}</span> (<span
                class="font-mono text-xs"
                >{{ viveroSeleccionado?.identificador_unico }}</span
              >)
            </div>
            <div class="text-xs text-slate-500 bg-slate-50 p-3 rounded-lg border border-slate-100 grid grid-cols-2 md:grid-cols-4 gap-2">
              <div>
                <span class="font-bold block uppercase">Ingenio</span> <span>{{ viveroSeleccionado?.ingenio }}</span>
              </div>
              <div>
                <span class="font-bold block uppercase">Hacienda</span> <span>{{ formatHaciendaName(viveroSeleccionado?.hacienda) }}</span>
              </div>
              <div>
                <span class="font-bold block uppercase">Suerte</span> <span>{{ viveroSeleccionado?.suerte || "N/A" }}</span>
              </div>
              <div>
                <span class="font-bold block uppercase">Corte Actual</span> <span>{{ viveroSeleccionado?.numero_corte ?? "N/A" }}</span>
              </div>

              <div class="md:col-span-2">
                <span class="font-bold block uppercase">Proyecto</span> <span>{{ viveroSeleccionado?.nombre_proyecto || "N/A" }}</span>
              </div>
              <div>
                <span class="font-bold block uppercase">Ambiente</span> <span>{{ viveroSeleccionado?.nombre_ambiente || "N/A" }}</span>
              </div>
              <div>
                <span class="font-bold block uppercase">Responsable</span> <span>{{ viveroSeleccionado?.nombre_responsable || "N/A" }}</span>
              </div>
            </div>
          </div>

          <div v-if="loadingHistorial" class="flex justify-center py-8">
            <svg class="animate-spin h-8 w-8 text-cenicana" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path
                class="opacity-75"
                fill="currentColor"
                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
              ></path>
            </svg>
          </div>

          <div v-else-if="historial.length === 0" class="text-center py-8 text-slate-500 bg-slate-50 rounded-xl border border-dashed border-slate-200">
            No hay historial de cortes para este vivero.
          </div>

          <div v-else class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-sm text-left">
              <thead class="text-xs text-slate-600 uppercase bg-slate-50 border-b border-slate-200">
                <tr>
                  <th scope="col" class="px-4 py-3">Código Histórico</th>
                  <th scope="col" class="px-4 py-3">Fecha del Corte</th>
                  <th scope="col" class="px-4 py-3">Uso Floración</th>
                  <th scope="col" class="px-4 py-3 text-center">Corte Anterior</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(item, index) in historial"
                  :key="item.id"
                  :class="index !== historial.length - 1 ? 'border-b border-slate-100' : ''"
                  class="hover:bg-slate-50 transition-colors"
                >
                  <td class="px-4 py-3 font-medium text-slate-800">
                    <span class="font-mono text-xs">{{ getHistoricalCode(viveroSeleccionado?.identificador_unico, item.numero_corte_anterior) }}</span>
                  </td>
                  <td class="px-4 py-3 font-medium text-slate-800">{{ formatDate(item.fecha_cosecha) }}</td>
                  <td class="px-4 py-3 text-slate-600">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                      {{ item.ambiente || "Natural" }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-center">
                    <span class="bg-indigo-50 text-indigo-700 font-bold py-1 px-3 rounded-full text-xs">
                      {{ item.numero_corte_anterior }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Footer -->
        <div class="border-t border-slate-100 p-5 bg-slate-50 flex justify-end">
          <BaseButton variant="secondary" @click="closeHistorialModal"> Cerrar </BaseButton>
        </div>
      </div>
    </div>

    <!-- Modal de Estructura / Trazabilidad de Cortes -->
    <div v-if="isEstructuraModalOpen" class="fixed inset-0 flex items-center justify-center bg-slate-900/60 z-50 transition-opacity duration-300">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-4xl mx-4 overflow-hidden border border-slate-100 max-h-[85vh] flex flex-col">
        <!-- Header -->
        <div class="flex justify-between items-center border-b border-slate-100 p-5 bg-slate-50">
          <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wide">Trazabilidad de Cortes</h4>
          <button @click="closeEstructuraModal" class="text-slate-400 hover:text-slate-600 transition-colors text-2xl">&times;</button>
        </div>

        <!-- Body -->
        <div class="p-6 overflow-y-auto flex-1 flex flex-col min-h-0">
          <div v-if="loadingEstructura" class="flex justify-center py-12">
            <svg class="animate-spin h-8 w-8 text-cenicana" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path
                class="opacity-75"
                fill="currentColor"
                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
              ></path>
            </svg>
          </div>

          <div v-else-if="viveroEstructura" class="space-y-4 flex-1 flex flex-col min-h-0">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
              <p class="text-xs text-slate-500 bg-blue-50/50 p-3 rounded-xl border border-blue-100/50 flex-1">
                Visualización de procedencia y linaje del vivero <strong>{{ viveroEstructura.identificador_unico }}</strong
                >. Se detallan todas las parcelas (plots) del vivero y los cortes generados consecutivamente de forma recursiva.
              </p>
              <div class="flex items-center gap-3 w-full md:w-auto">
                <!-- Search inside the tree -->
                <div class="w-full md:w-80 relative">
                  <input
                    v-model="searchTreeQuery"
                    type="text"
                    placeholder="Buscar en el árbol por variedad, plot..."
                    class="shadow-sm border border-slate-200 rounded-xl w-full py-2 pl-9 pr-3 text-xs text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-cenicana focus:border-cenicana"
                    autocomplete="off"
                  />
                  <div class="absolute left-3 top-2.5 text-slate-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                  </div>
                </div>
              </div>
            </div>

            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50/20 flex-1 overflow-y-auto max-h-[50vh]">
              <ViveroTreeComponent
                :node="viveroEstructura"
                :search-query="searchTreeQuery"
                @close-modal="closeEstructuraModal"
                @delete-node="confirmDeleteCorte"
              />
            </div>
          </div>
        </div>

        <!-- Footer -->
        <div class="border-t border-slate-100 p-5 bg-slate-50 flex justify-end">
          <BaseButton variant="secondary" @click="closeEstructuraModal"> Cerrar </BaseButton>
        </div>
      </div>
    </div>
    <!-- Confirm Dialog -->
    <div v-if="confirmDialog.isOpen" class="fixed inset-0 flex items-center justify-center bg-slate-900/60 z-[100] transition-opacity duration-300">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm mx-4 overflow-hidden border border-slate-100 transform transition-all">
        <div class="p-6 text-center">
          <div :class="['mx-auto flex items-center justify-center h-12 w-12 rounded-full mb-4', confirmDialog.isDanger ? 'bg-red-100' : 'bg-amber-100']">
            <svg v-if="confirmDialog.isDanger" class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <svg v-else class="h-6 w-6 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <h3 class="text-lg leading-6 font-bold text-slate-900 mb-2">{{ confirmDialog.title }}</h3>
          <p class="text-sm text-slate-500 whitespace-pre-line">{{ confirmDialog.message }}</p>
        </div>
        <div class="bg-slate-50 px-4 py-3 sm:px-6 flex flex-row-reverse gap-2">
          <button 
            type="button" 
            @click="handleConfirm"
            :class="['w-full inline-flex justify-center rounded-lg border border-transparent px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-sm focus:outline-none sm:w-auto', confirmDialog.isDanger ? 'bg-red-600 hover:bg-red-700' : 'bg-cenicana hover:bg-cenicana-800']"
          >
            {{ confirmDialog.confirmText }}
          </button>
          <button 
            type="button" 
            @click="confirmDialog.isOpen = false"
            class="mt-3 w-full inline-flex justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none sm:mt-0 sm:w-auto"
          >
            {{ confirmDialog.cancelText }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed, watch } from "vue";
import { useRouter } from "vue-router";
import viverosServices from "@/services/viveros.services";
import api from "@/services/api";
import urls from "@/services/urls";
import dayjs from "dayjs";
import { useToast } from "vue-toastification";
import ViveroTreeComponent from "@/components/viveros/ViveroTreeComponent.vue";

const toast = useToast();

const confirmDialog = ref({
  isOpen: false,
  title: "",
  message: "",
  confirmText: "Confirmar",
  cancelText: "Cancelar",
  isDanger: false,
  onConfirm: () => {}
});

const showConfirm = (options) => {
  confirmDialog.value = {
    isOpen: true,
    title: options.title || "Confirmar acción",
    message: options.message || "¿Está seguro?",
    confirmText: options.confirmText || "Confirmar",
    cancelText: options.cancelText || "Cancelar",
    isDanger: options.isDanger || false,
    onConfirm: options.onConfirm
  };
};

const handleConfirm = () => {
  if (confirmDialog.value.onConfirm) {
    confirmDialog.value.onConfirm();
  }
  confirmDialog.value.isOpen = false;
};
const formatHaciendaName = (name: string) => {
  if (!name) return "N/A";
  return name.split('_')[0].trim();
};

const router = useRouter();
const viveros = ref<any[]>([]);
const loading = ref(true);
const expandedViveros = ref<Record<string | number, boolean>>({});
const loadingParcelas = ref<Record<string | number, boolean>>({});
const toggleRow = async (vivero: any) => {
  const id = vivero.id;
  expandedViveros.value[id] = !expandedViveros.value[id];

  if (expandedViveros.value[id] && !vivero.parcelas) {
    loadingParcelas.value[id] = true;
    try {
      const res = await viverosServices.getParcelas(id);
      vivero.parcelas = res.data;
    } catch (error) {
      console.error("Error al cargar parcelas:", error);
      toast.error("Error al cargar las parcelas del vivero");
    } finally {
      loadingParcelas.value[id] = false;
    }
  }
};

const isEstructuraModalOpen = ref(false);
const loadingEstructura = ref(false);
const viveroEstructura = ref<any>(null);
const searchTreeQuery = ref("");

const loadEstructuraData = async (id: number) => {
  loadingEstructura.value = true;
  try {
    const res = await viverosServices.getEstructura(id);
    viveroEstructura.value = res.data;
  } catch (error) {
    console.error("Error fetching estructura:", error);
    toast.error("Error al cargar la estructura del vivero");
  } finally {
    loadingEstructura.value = false;
  }
};

const openEstructuraModal = async (id: number) => {
  searchTreeQuery.value = "";
  isEstructuraModalOpen.value = true;
  await loadEstructuraData(id);
};

const closeEstructuraModal = () => {
  isEstructuraModalOpen.value = false;
  viveroEstructura.value = null;
  searchTreeQuery.value = "";
};

const confirmDeleteCorte = async (id: number, uniqueId: string) => {
  if (confirm(`¿Está seguro de que desea eliminar el corte ${uniqueId}?`)) {
    try {
      await viverosServices.deleteVivero(id);
      toast.success("Corte eliminado correctamente");

      // Reload main table
      await loadViveros();

      // If modal is open, reload structure
      if (isEstructuraModalOpen.value && viveroEstructura.value && viveroEstructura.value.id) {
        await loadEstructuraData(viveroEstructura.value.id);
      }
    } catch (error: any) {
      console.error("Error deleting corte:", error);
      const msg = error.response?.data?.message || "Error al eliminar el corte";
      toast.error(msg);
    }
  }
};

const isCosechaModalOpen = ref(false);
const isSubmittingCosecha = ref(false);
const viveroSeleccionado = ref<any>(null);
const cosechaForm = ref({
  fecha_cosecha: "",
  ambiente: "Natural"
});

const isHistorialModalOpen = ref(false);
const historial = ref<any[]>([]);
const loadingHistorial = ref(false);

const ingenios = ref<any[]>([]);

// Paginación y Filtrado
const searchQuery = ref("");
const currentPage = ref(1);
const itemsPerPage = ref(10);

const filteredViveros = computed(() => {
  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase().trim();
    return viveros.value.filter(
      (v) =>
        (v.nombre && v.nombre.toLowerCase().includes(q)) ||
        (v.identificador_unico && v.identificador_unico.toLowerCase().includes(q)) ||
        (v.hacienda && v.hacienda.toLowerCase().includes(q)) ||
        (v.suerte && v.suerte.toLowerCase().includes(q))
    );
  }

  return viveros.value;
});

const totalPages = computed(() => {
  return Math.ceil(filteredViveros.value.length / itemsPerPage.value) || 1;
});

const paginatedViveros = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage.value;
  const end = start + itemsPerPage.value;
  return filteredViveros.value.slice(start, end);
});

const paginationStart = computed(() => {
  if (filteredViveros.value.length === 0) return 0;
  return (currentPage.value - 1) * itemsPerPage.value + 1;
});

const paginationEnd = computed(() => {
  const end = currentPage.value * itemsPerPage.value;
  return end > filteredViveros.value.length ? filteredViveros.value.length : end;
});

const prevPage = () => {
  if (currentPage.value > 1) currentPage.value--;
};

const nextPage = () => {
  if (currentPage.value < totalPages.value) currentPage.value++;
};

// Reset página cuando se busca
watch([searchQuery, itemsPerPage], () => {
  currentPage.value = 1;
});

const loadIngenios = async () => {
  try {
    const res = await viverosServices.getIngenios();
    ingenios.value = res.data;
  } catch (error) {
    console.error("Error fetching ingenios:", error);
  }
};

const getIngenioName = (codigo: string) => {
  if (!codigo) return "N/A";
  const ingenio = ingenios.value.find((i) => i.cd_ingnio === codigo);
  return ingenio ? `${ingenio.nm_ingnio} (${codigo})` : codigo;
};

const loadViveros = async () => {
  loading.value = true;
  try {
    const response = await viverosServices.getViveros();
    viveros.value = response.data;
  } catch (error) {
    console.error("Error fetching viveros:", error);
    toast.error("Error al cargar la lista de viveros");
  } finally {
    loading.value = false;
  }
};

const deleteVivero = async (id: number) => {
  showConfirm({
    title: "Eliminar Vivero",
    message: "¿Está seguro de que desea eliminar este vivero? Esta acción no se puede deshacer.",
    confirmText: "Eliminar",
    cancelText: "Cancelar",
    isDanger: true,
    onConfirm: async () => {
      try {
        await viverosServices.deleteVivero(id);
        toast.success("Vivero eliminado correctamente");
        loadViveros();
      } catch (error: any) {
        console.error("Error deleting vivero:", error);
        const msg = error.response?.data?.message || "Error al eliminar el vivero";
        toast.error(msg);
      }
    }
  });
};

const formatDate = (dateString: string) => {
  if (!dateString) return "";
  return dayjs(dateString).format("YYYY-MM-DD");
};

const openCosechaModal = (vivero: any) => {
  viveroSeleccionado.value = vivero;
  cosechaForm.value = {
    fecha_cosecha: "",
    ambiente: "Natural"
  };
  isCosechaModalOpen.value = true;
};

const closeCosechaModal = () => {
  isCosechaModalOpen.value = false;
  viveroSeleccionado.value = null;
};

const getBaseCode = (currentCode: string) => {
  if (!currentCode) return "";
  return currentCode; // Ya no quitamos la última parte porque el identificador no incluye el número de corte
};

const getHistoricalCode = (currentCode: string, historicalCorte: number) => {
  if (!currentCode) return "";
  const baseCode = getBaseCode(currentCode);
  return `${baseCode}-${historicalCorte}`;
};

const submitCosecha = async () => {
  if (!viveroSeleccionado.value) return;
  isSubmittingCosecha.value = true;
  try {
    await viverosServices.registrarCosecha(viveroSeleccionado.value.id, cosechaForm.value);
    toast.success("Corte registrado y vivero actualizado correctamente");
    closeCosechaModal();
    loadViveros(); // Reload table
  } catch (error) {
    console.error("Error registering corte:", error);
    toast.error("Error al registrar el corte");
  } finally {
    isSubmittingCosecha.value = false;
  }
};

const openHistorialModal = async (vivero: any) => {
  viveroSeleccionado.value = vivero;
  isHistorialModalOpen.value = true;
  loadingHistorial.value = true;
  historial.value = [];
  try {
    const response = await viverosServices.getHistorialCosechas(vivero.id);
    historial.value = response.data;
  } catch (error) {
    console.error("Error fetching historial:", error);
    toast.error("Error al cargar el historial de cosechas");
  } finally {
    loadingHistorial.value = false;
  }
};

const closeHistorialModal = () => {
  isHistorialModalOpen.value = false;
  viveroSeleccionado.value = null;
  historial.value = [];
};

const confirmarCosecha = async (vivero: any) => {
  showConfirm({
    title: "Marcar como Cosechado",
    message: `¿Está seguro de que desea marcar el vivero ${vivero.identificador_unico} como COSECHADO?\n\nEsto finalizará su ciclo y liberará su ID (${vivero.consecutivo_vivero_ingenio}) para que pueda ser reutilizado.`,
    confirmText: "Cosechar Vivero",
    cancelText: "Cancelar",
    isDanger: true,
    onConfirm: async () => {
      try {
        await api.post(`${urls.API_VIVEROS}/${vivero.id}/marcar-cosechado`, {}, true);
        toast.success("Vivero marcado como cosechado correctamente.");
        await loadViveros();
      } catch (error) {
        console.error("Error marcando como cosechado:", error);
        toast.error("Error al marcar el vivero como cosechado.");
      }
    }
  });
};

onMounted(() => {
  loadIngenios();
  loadViveros();
});
</script>
