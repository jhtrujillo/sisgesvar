import api from "@/services/api";
import urls from "@/services/urls";

// Servicio de los alineamientos petición GET (para traer el array de cada una de las herramientas que serán embebidas)
export async function getCrossingsList(currentPage: number, perPage: number, search?: string, filters?: any) {
  const url = `${urls.API_CROSSING_LIST}?page=${currentPage}`;
  const params: any = { perPage, currentPage, search };
  if (filters && Object.keys(filters).length > 0) {
    params.filters = JSON.stringify(filters);
  }
  return await api.get(url, { params }, true);
}

async function getCrossingInitialData() {
  return await api.get(urls.API_CROSSING_INITIAL_DATA, {}, true);
}
async function getParametizeWeightedCrossing(proyecto: string, megaAmbiente: string): Promise<any> {
  const url = `${urls.API_PARAMETIZE_WEIGHTED_CROSSING}/${proyecto}/${megaAmbiente}`;
  return await api.get(url, {}, true);
}
async function modifyFeatures(caracteristica: string, proyecto: string, nivel: string, ponderado: string, ambiente: string, nuevo: number): Promise<any> {
  const url = `${urls.API_MODIFY_FEATURES_CROSSING}/${caracteristica}/${proyecto}/${nivel}/${ponderado}/${ambiente}/${nuevo}`;
  return await api.post(url, {}, true);
}
async function getMatrix(proyectos: string, proyecto: string, testigo: string, ambiente: string, caracter?: string | null): Promise<any> {
  let url = `${urls.API_GENERATE_MATRIX}/${proyectos}/${proyecto}/${testigo}/${ambiente}`;
  if (caracter) url += `/${caracter}`;
  return await api.get(url, {}, true);
}
async function GetSuggestionCrossings(proyectos: string, proyecto: string, testigo: string, megaAmbiente: string): Promise<any> {
  const url = `${urls.API_SUGGESTION_CROSSING}/${proyectos}/${proyecto}/${testigo}/${megaAmbiente}`;
  return await api.get(url, {}, true);
}
async function GetSuggestionCrossingsPerProject(
  proyectos: string,
  proyecto: string,
  testigo: string,
  megaAmbiente: string,
  caracter?: string | null
): Promise<any> {
  let url = `${urls.API_SUGGESTION_CROSSING_PER_PROJECT}/${proyectos}/${proyecto}/${testigo}/${megaAmbiente}`;
  if (caracter) url += `/${caracter}`;
  return await api.get(url, {}, true);
}

async function saveWeight(proyecto: string, ambiente?: string, proyectoEtiqueta?: string): Promise<any> {
  const proj = proyecto && proyecto.trim() !== "" ? proyecto.trim() : "010105";
  const url = `${urls.API_URL}crossing/programming/save_weight/${proj}`;
  const params: Record<string, string> = {};
  if (ambiente) params.ambiente = ambiente;
  if (proyectoEtiqueta) params.proyecto_etiqueta = proyectoEtiqueta;
  return await api.get(url, { params }, true);
}

async function saveCrossing(
  madre: string,
  padres: string,
  observaciones: string,
  idPonderados: string,
  proyectos: string,
  autofecundado: number
): Promise<any> {
  const url = `${urls.API_URL}crossing/programming/save_crossing`;
  return await api.post(
    url,
    {
      madre,
      padres,
      observaciones,
      id_ponderados: idPonderados,
      proyectos,
      autofecundado
    },
    true
  );
}

async function saveCrossingsBatch(crossings: any[]): Promise<any> {
  const url = `${urls.API_URL}crossing/programming/save_crossing`;
  return await api.post(url, { crossings }, true);
}

async function getCrossingsByPonderado(idPonderado: string): Promise<any> {
  const url = `${urls.API_URL}crossing/programming/get_by_ponderado/${idPonderado}`;
  return await api.get(url, {}, true);
}

async function sendManualToCommonBag(data: {
  tipo_filtro: string;
  valor_filtro: string;
  cantidad: number;
  proyecto_id?: any;
  caracter_id?: any;
  solo_recientes?: boolean;
}): Promise<any> {
  const url = `${urls.API_URL}crossing/programming/manual_send_to_common_bag`;
  return await api.post(url, data, true);
}

async function enviarFloresLibresABolsaComun(proyecto: string, caracter?: string | null): Promise<any> {
  const url = `${urls.API_URL}crossing/programming/send_free_to_common_bag`;
  return await api.post(url, { proyecto, caracter: caracter || null }, true);
}

async function getFloresOtrosProyectos(proyectoActual: string): Promise<any> {
  const url = `${urls.API_URL}crossing/programming/flores_otros_proyectos?proyecto_actual=${encodeURIComponent(proyectoActual)}`;
  return await api.get(url, {}, true);
}

async function enviarFlorAProyecto(variedadKey: string, proyectoDestino: string, bolsa: number): Promise<any> {
  const url = `${urls.API_URL}crossing/programming/change_proyect_flower/${encodeURIComponent(variedadKey)}/${encodeURIComponent(proyectoDestino)}/${bolsa}`;
  return await api.get(url, {}, true);
}

async function assignFlowerToProject(payload: {
  vrdad: string;
  id_pr_origen?: number | string | null;
  id_crcter?: number | string | null;
  sxo?: string | null;
  polen?: number | string | null;
  proyecto_destino: string;
  bolsa_comun: number;
  cantidad?: number;
  caracter_destino?: string | null;
}): Promise<any> {
  const url = `${urls.API_URL}crossing/programming/assign_flower_to_project`;
  return await api.post(url, payload, true);
}

async function devolverFlorABolsaComun(variedadKey: string, proyecto: string): Promise<any> {
  const url = `${urls.API_URL}crossing/programming/devolver_flor_bolsa_comun/${encodeURIComponent(variedadKey)}/${encodeURIComponent(proyecto)}`;
  return await api.get(url, {}, true);
}

async function returnFlowerToCommonBag(payload: { vrdad: string; id_crcter?: number | string | null; proyecto: string; cantidad?: number }): Promise<any> {
  const url = `${urls.API_URL}crossing/programming/return_flower_to_common_bag`;
  return await api.post(url, payload, true);
}

async function vaciarBolsaComun(): Promise<any> {
  const url = `${urls.API_URL}crossing/programming/vaciar_bolsa_comun`;
  return await api.post(url, {}, true);
}

async function vaciarTodasLasFlores(): Promise<any> {
  const url = `${urls.API_URL}crossing/programming/vaciar_todas_flores`;
  return await api.post(url, {}, true);
}

const CrossingsService = {
  getCrossingsList,
  getCrossingInitialData,
  getParametizeWeightedCrossing,
  modifyFeatures,
  getMatrix,
  getCrossingsByPonderado,
  GetSuggestionCrossings,
  GetSuggestionCrossingsPerProject,
  saveWeight,
  saveCrossing,
  saveCrossingsBatch,
  sendManualToCommonBag,
  enviarFloresLibresABolsaComun,
  getFloresOtrosProyectos,
  enviarFlorAProyecto,
  assignFlowerToProject,
  devolverFlorABolsaComun,
  returnFlowerToCommonBag,
  vaciarBolsaComun,
  vaciarTodasLasFlores
};

export default CrossingsService;
