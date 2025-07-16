import { defineStore } from "pinia";

const BUILDING = localStorage.getItem("building-project");
if (!BUILDING || BUILDING == "null" || BUILDING == "undefined") {
    localStorage.removeItem("building-project");
}

export const useBuildingsStore = defineStore("buildings", {
    state: () => ({
        project: JSON.parse(localStorage.getItem("building-project")) || null,
    }),
    actions: {
        setSelectedProject(project) {
            this.project = project;
            localStorage.setItem("building-project", JSON.stringify(project));
        },
        clearSelectedProject() {
            this.project = null;
            localStorage.removeItem("building-project");
        },
    },
});
