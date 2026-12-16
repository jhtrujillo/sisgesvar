import { defineStore } from "pinia";
import { ref } from "vue";
import type { SuggestionCrossingsPerProject } from "@/services/types";
import CrossingsService from "@/services/crossings.services";

export const useSuggestionCrossingPerProjectStore = defineStore("sueggestionCrossingPerProject", () => {
  // Estado para almacenar el el formato de superintendencia
  const suggestionCrossingsPerProjectFilter = ref<Partial<SuggestionCrossingsPerProject>>({});

  const getSuggestionCrossingPerProjectList = async (
    proyectos: string,
    proyecto: string,
    testigo: string,
    megaAmbiente: string,
    caracter?: string | null,
    commit: boolean = true
  ): Promise<any> => {
    try {
      const result = await CrossingsService.GetSuggestionCrossingsPerProject(proyectos, proyecto, testigo, megaAmbiente, caracter);

      if (result.status === 200) {
        if (commit) {
          suggestionCrossingsPerProjectFilter.value = result.data;
        }
        return result.data;
      }
    } catch (error) {
      console.error("Error al consultar la lista de Superintendencia", error);
    }
    return null;
  };

  const setSuggestionCrossingsData = (data: any) => {
    suggestionCrossingsPerProjectFilter.value = data;
  };

  return {
    suggestionCrossingsPerProjectFilter,
    getSuggestionCrossingPerProjectList,
    setSuggestionCrossingsData
  };
});
