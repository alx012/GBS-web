import { createApp } from "vue";
import { createI18n } from "vue-i18n";

// Vuetify
import "vuetify/styles";
import { createVuetify } from "vuetify";
import { aliases, mdi } from "vuetify/iconsets/mdi";
import * as components from "vuetify/components";
import * as directives from "vuetify/directives";

import { createPinia } from "pinia";
import { useAuthStore } from "@/stores/auth";
import {
    setupGlobalErrorHandling,
    setupNetworkListener,
} from "@/stores/authUtils";

import { zhHant, en } from "vuetify/locale";
import zh from "../i18n/zhHant.json";
import enUS from "../i18n/en.json";

import "@mdi/font/css/materialdesignicons.css";

import Index from "./pages/Index.vue";
import Login from "./pages/Login.vue";
import Register from "./pages/Register.vue";
import Auth from "./pages/Auth.vue";
import BuildingCreate from "./pages/buildings/Create.vue";
import BuildingBrowse from "./pages/buildings/Browse.vue";
import BuildingEdit from "./pages/buildings/Edit.vue";

import ProjectLevelsIndex from "./pages/project-levels/Index.vue";
import ProjectLevelsCreate from "./pages/project-levels/Create.vue";
import ProjectLevelsEdit from "./pages/project-levels/Edit.vue";

import UrbanClimateIndex from "./pages/urban-climates/Index.vue";
import UrbanClimateCreate from "./pages/urban-climates/Create.vue";
import UrbanClimateEdit from "./pages/urban-climates/Edit.vue";

const savedLocale = localStorage.getItem("locale") || "zhHant";
const i18n = createI18n({
    legacy: false,
    globalInjection: true,
    locale: savedLocale,
    fallbackLocale: "zhHant",
    messages: {
        zhHant: {
            ...zh,
            $vuetify: zhHant,
        },
        en: {
            ...enUS,
            $vuetify: en,
        },
    },
    missingWarn: false,
    fallbackWarn: false,
    warnHtmlMessage: false,
});

const vuetify = createVuetify({
    components,
    directives,
    icons: {
        defaultSet: "mdi",
        aliases,
        sets: {
            mdi,
        },
    },
    theme: {
        themes: {
            light: {
                dark: false,
                colors: {
                    primary: "#769a76",
                },
            },
        },
    },
});

const pinia = createPinia();

const app = createApp({
    components: {
        Index,
        Login,
        Register,
        Auth,
        BuildingCreate,
        BuildingBrowse,
        BuildingEdit,
        ProjectLevelsIndex,
        ProjectLevelsCreate,
        ProjectLevelsEdit,
        UrbanClimateIndex,
        UrbanClimateCreate,
        UrbanClimateEdit,
    },
});

app.use(i18n).use(pinia).use(vuetify);

// 設置全局錯誤處理和網路監聽
setupGlobalErrorHandling();
const cleanupNetworkListener = setupNetworkListener();

// 在應用掛載後初始化認證狀態
app.mount("#app");

// 初始化認證狀態
const authStore = useAuthStore();
authStore.initAuth().catch((error) => {
    console.error("認證初始化失敗:", error);
});

// 頁面卸載時清理
window.addEventListener("beforeunload", () => {
    cleanupNetworkListener();
    authStore.clearHeartbeat();
});
