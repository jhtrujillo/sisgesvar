<script setup>
import { Chart, registerables } from 'chart.js';
import { onMounted, onUnmounted, ref, nextTick, watch } from 'vue';
import { EnsayosService } from "@/services/ensayos.services";
import EnsayosNavComponent from "@/components/EnsayosNavComponent.vue";

Chart.register(...registerables);

const errorLog = ref("");

const handleWindowError = (e) => {
    errorLog.value = e.message + " (" + e.filename + ":" + e.lineno + ")";
};

const handleUnhandledRejection = (e) => {
    errorLog.value = "Promise Rejected: " + (e.reason?.message || e.reason);
};

const stats = ref({
    total_ensayos: 0,
    total_ingenios: 0,
    por_ambiente: [],
    por_ingenio: [],
    por_ano: [],
    recent_uploads: []
});
const isLoading = ref(true);
const accessDenied = ref(false);

const canvasAmbiente = ref(null);
const canvasSiembra = ref(null);

onMounted(async () => {
    if (typeof window !== 'undefined') {
        window.addEventListener("error", handleWindowError);
        window.addEventListener("unhandledrejection", handleUnhandledRejection);
    }

    try {
        const response = await EnsayosService.getDashboard();
        const raw = response.data.stats;
        // Filter out ambiente entries with 0 ensayos so chart is meaningful
        stats.value = {
            ...raw,
            por_ambiente: (raw.por_ambiente || []).filter(i => i.total > 0)
        };
    } catch (error) {
        if (error?.response?.status === 403 || error?.error?.toLowerCase?.().includes('permiso') || error?.message?.toLowerCase?.().includes('permiso')) {
            accessDenied.value = true;
        } else {
            console.error("Error loading dashboard stats:", error);
        }
    } finally {
        isLoading.value = false;
        // Wait for the v-else block to mount in the DOM, then render charts
        await nextTick();
        await nextTick();
        renderCharts();
    }
});

onUnmounted(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener("error", handleWindowError);
        window.removeEventListener("unhandledrejection", handleUnhandledRejection);
    }
    if (chartAmbienteInstance) {
        chartAmbienteInstance.destroy();
        chartAmbienteInstance = null;
    }
    if (chartSiembraInstance) {
        chartSiembraInstance.destroy();
        chartSiembraInstance = null;
    }
});

// Fallback: re-render if stats change after initial mount
watch(() => stats.value.por_ambiente, async (val) => {
    if (val?.length) {
        await nextTick();
        renderCharts();
    }
});

let chartAmbienteInstance = null;
let chartSiembraInstance = null;

const renderCharts = () => {
    try {
        if (canvasAmbiente.value && stats.value.por_ambiente?.length > 0) {
            const items = [...stats.value.por_ambiente];
            const labels = items.map(i => i.amb_seleccion || 'S/N');
            const data = items.map(i => i.total);

            if (chartAmbienteInstance) {
                chartAmbienteInstance.destroy();
            }

            chartAmbienteInstance = new Chart(canvasAmbiente.value, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        backgroundColor: ['#059669', '#3b82f6', '#8b5cf6', '#f59e0b', '#ec4899', '#64748b'],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 10
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                boxWidth: 12,
                                padding: 15,
                                font: { family: "'Inter', sans-serif", weight: 'bold', size: 11 },
                                color: '#475569'
                            }
                        },
                        tooltip: { backgroundColor: '#1e293b', titleFont: { weight: 'black' }, padding: 10, cornerRadius: 8 }
                    },
                    cutout: '65%'
                }
            });
        }
    } catch (e) {
        console.error("Error rendering environment chart:", e);
        errorLog.value = "Error rendering environment chart: " + e.message;
    }

    try {
        if (canvasSiembra.value && stats.value.por_ano?.length > 0) {
            const anos = stats.value.por_ano.map(i => i.ano_siembra);
            const totales = stats.value.por_ano.map(i => i.total);

            const ctx = canvasSiembra.value.getContext('2d');
            const gradient = ctx.createLinearGradient(0, 0, 0, 250);
            gradient.addColorStop(0, 'rgba(5, 150, 105, 0.85)');
            gradient.addColorStop(1, 'rgba(16, 185, 129, 0.15)');

            if (chartSiembraInstance) {
                chartSiembraInstance.destroy();
            }

            chartSiembraInstance = new Chart(canvasSiembra.value, {
                type: 'bar',
                data: {
                    labels: anos,
                    datasets: [{
                        label: 'Ensayos Registrados',
                        data: totales,
                        backgroundColor: gradient,
                        borderColor: '#059669',
                        borderWidth: 2,
                        borderRadius: 8,
                        borderSkipped: false,
                        barThickness: 24,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { backgroundColor: '#1e293b', padding: 10, cornerRadius: 8 }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { weight: 'bold', size: 10 }, color: '#64748b' } },
                        y: { beginAtZero: true, grid: { color: '#f1f5f9', drawBorder: false }, ticks: { precision: 0, font: { weight: 'bold', size: 10 }, color: '#64748b' } }
                    }
                }
            });
        }
    } catch (e) {
        console.error("Error rendering siembra chart:", e);
        errorLog.value = "Error rendering siembra chart: " + e.message;
    }
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('es-ES', { day: '2-digit', month: 'short', year: 'numeric' });
};

const getPercent = (total, current) => {
    if (!total) return 0;
    return Math.min(100, Math.max(0, (current / total) * 100));
};
</script>

<template>
    <div class="min-h-screen bg-slate-50/50 p-4 sm:p-8 font-sans w-full max-w-full min-w-0 overflow-x-hidden">
        <!-- Overlay Loading State -->
        <div v-if="isLoading" class="absolute inset-0 z-50 bg-white/70 backdrop-blur-sm flex flex-col items-center justify-center transition-all duration-300">
            <div class="p-4 bg-white rounded-2xl shadow-xl flex flex-col items-center gap-3 border border-emerald-100">
                <svg class="animate-spin -ml-1 mr-3 h-8 w-8 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="text-emerald-800 font-bold tracking-wide animate-pulse">Cargando métricas...</span>
            </div>
        </div>
        <!-- Access Denied Banner -->
        <div v-if="!isLoading && accessDenied" class="flex flex-col items-center justify-center min-h-[50vh] gap-4">
            <div class="p-6 bg-amber-50 border border-amber-200 rounded-3xl text-center max-w-md">
                <div class="text-5xl mb-3">🔒</div>
                <h3 class="text-lg font-black text-amber-800 mb-2">Acceso Restringido</h3>
                <p class="text-sm text-amber-700 font-medium">El panel de control solo está disponible para usuarios con rol <span class="font-black">JEFE</span> o <span class="font-black">LIDER</span>.</p>
            </div>
        </div>

        <div v-if="!isLoading && !accessDenied" class="max-w-7xl w-full mx-auto space-y-6 min-w-0">
            <!-- Shared Navigation tabs -->
            <EnsayosNavComponent />

            <!-- Global JS Error Banner -->
            <div v-if="errorLog" class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-2xl font-mono text-[11px] font-bold shadow-sm">
                ⚠️ JS Error: {{ errorLog }}
            </div>

            <div class="flex flex-col md:flex-row justify-between md:items-center gap-4 bg-white p-5 rounded-2xl border border-slate-200/60 shadow-sm">
                <div class="flex items-center space-x-3">
                    <div class="p-2 bg-emerald-100 text-emerald-700 rounded-xl shadow-sm">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-2xl font-black text-slate-800 leading-tight">Dashboard Ensayos</h2>
                        <p class="text-[11px] text-slate-500 font-semibold tracking-wide uppercase mt-0.5">Métricas analíticas del registro histórico</p>
                    </div>
                </div>
            </div>

            <!-- Row 1: Primary Quick KPIs -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Total Ensayos -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6 flex items-center relative overflow-hidden transition-transform duration-300 hover:-translate-y-0.5 hover:shadow-md col-span-1 md:col-span-2">
                    <div class="p-5 bg-emerald-50 text-emerald-600 rounded-2xl mr-6 shadow-inner">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    </div>
                    <div>
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-0.5">Ensayos Registrados</div>
                        <div class="text-4xl font-black text-slate-800 leading-none">{{ stats.total_ensayos }}</div>
                    </div>
                    <div class="absolute -bottom-6 -right-6 text-slate-50 text-9xl font-black select-none opacity-40 z-0">#</div>
                </div>

                <!-- Total Ingenios -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6 flex items-center relative overflow-hidden transition-transform duration-300 hover:-translate-y-0.5 hover:shadow-md">
                    <div class="p-5 bg-sky-50 text-sky-600 rounded-2xl mr-6 shadow-inner">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    </div>
                    <div>
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-0.5">Ingenios Activos</div>
                        <div class="text-4xl font-black text-slate-800 leading-none">{{ stats.total_ingenios }}</div>
                    </div>
                    <div class="absolute -bottom-6 -right-6 text-slate-50 text-9xl font-black select-none opacity-40 z-0">⚡</div>
                </div>
            </div>

            <!-- Row 2: Charts -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden flex flex-col group hover:shadow-md transition duration-300">
                    <div class="px-6 py-5 bg-slate-50/50 border-b border-slate-100 flex justify-between items-center">
                        <h4 class="font-black text-sm text-slate-700 flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            Distribución por Ambiente de Selección
                        </h4>
                    </div>
                    <div class="p-6 flex-grow flex items-center justify-center relative" style="min-height: 300px;">
                        <div v-if="stats.por_ambiente?.length > 0" class="w-full h-64">
                            <canvas ref="canvasAmbiente"></canvas>
                        </div>
                        <div v-else class="flex flex-col items-center justify-center text-slate-400 italic text-sm h-full">
                            <div class="text-4xl mb-2">🍕</div> Sin datos para graficar.
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden flex flex-col group hover:shadow-md transition duration-300">
                    <div class="px-6 py-5 bg-slate-50/50 border-b border-slate-100 flex justify-between items-center">
                        <h4 class="font-black text-sm text-slate-700 flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-blue-500"></span>
                            Cronológico de Siembra
                        </h4>
                    </div>
                    <div class="p-6 flex-grow relative" style="min-height: 300px;">
                        <div v-if="stats.por_ano?.length > 0" class="w-full h-64">
                            <canvas ref="canvasSiembra"></canvas>
                        </div>
                        <div v-else class="flex flex-col items-center justify-center text-slate-400 italic text-sm h-full">
                            <div class="text-4xl mb-2">📊</div> Sin años registrados.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 3: Table & Ingenios breakdown -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden flex flex-col lg:col-span-1">
                    <div class="px-6 py-5 bg-slate-50/50 border-b border-slate-100 flex justify-between items-center">
                        <h4 class="font-black text-sm text-slate-700">Top 5 Ingenios Activos</h4>
                    </div>
                    <div class="p-6 flex-grow flex flex-col gap-4 justify-center">
                        <div v-for="(ing, idx) in stats.por_ingenio" :key="ing.ingenio || 'n/a'" class="w-full">
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-bold text-slate-600 truncate max-w-[70%]">{{ ing.ingenio || 'Sin Registrar' }}</span>
                                <span class="font-black text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded">{{ ing.total }} ens.</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                <div class="h-2 rounded-full transition-all duration-1000" :class="idx === 0 ? 'bg-emerald-500' : 'bg-slate-400'" :style="{ width: getPercent(stats.por_ingenio[0].total, ing.total) + '%' }"></div>
                            </div>
                        </div>
                        <div v-if="!stats.por_ingenio?.length" class="text-center text-slate-400 text-xs italic py-4">
                            🚫 Sin registros.
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden lg:col-span-2 flex flex-col">
                    <div class="px-6 py-5 bg-slate-50/50 border-b border-slate-100 flex justify-between items-center">
                        <h4 class="font-black text-sm text-slate-700">Últimos Ensayos Registrados</h4>
                        <router-link :to="{ name: 'mejoramiento.ensayos.index' }" class="text-[11px] text-emerald-600 hover:text-emerald-800 font-extrabold tracking-wider uppercase">Ver Todo ➡️</router-link>
                    </div>
                    <div class="overflow-x-auto flex-grow">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50/20 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                                <tr>
                                    <th class="px-6 py-3.5 text-left">Ensayo</th>
                                    <th class="px-6 py-3.5 text-left">Proyecto</th>
                                    <th class="px-6 py-3.5 text-left">Cargado Por</th>
                                    <th class="px-6 py-3.5 text-right">Fecha</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-100 text-xs">
                                <tr v-for="row in stats.recent_uploads" :key="row.id" class="hover:bg-emerald-50/20 transition duration-150">
                                    <td class="px-6 py-4 font-extrabold text-slate-800 truncate max-w-[160px]">{{ row.nombre_ensayo }}</td>
                                    <td class="px-6 py-4 text-slate-500 font-bold">{{ row.proyecto || 'General' }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center font-extrabold px-2.5 py-0.5 rounded bg-emerald-50 border border-emerald-100 text-emerald-700 text-[9px] uppercase">{{ row.user?.name ?? 'Sistema' }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-right font-mono text-slate-400 font-bold">{{ formatDate(row.created_at) }}</td>
                                </tr>
                                <tr v-if="!stats.recent_uploads?.length">
                                    <td colspan="4" class="px-6 py-10 text-center text-slate-400 font-medium italic">
                                        🚀 No hay registros cargados.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
