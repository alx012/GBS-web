import { defineStore } from "pinia";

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
