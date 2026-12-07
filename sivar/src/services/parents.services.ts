import api from "@/services/api";
import urls from "@/services/urls";

const encodeVarietyPath = (variety: string) =>
  String(variety).split("/").map(encodeURIComponent).join("/");

// Servicio para obtener el historial de variedades
async function getParents(variety: string): Promise<any> {
  const url = `${urls.API_PARENTS_DIAGRAM}/${encodeVarietyPath(variety)}`;
  return await api.get(url, {}, true);
}
async function getParentsLevel(variety: string): Promise<any> {
  const url = `${urls.API_PARENTS_DIAGRAM_LEVEL}/${encodeVarietyPath(variety)}`;
  return await api.get(url, {}, true);
}

const ParentsService = {
  getParents,
  getParentsLevel
};

export default ParentsService;
