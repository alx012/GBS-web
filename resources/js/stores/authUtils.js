// HTTP 攔截器 - 自動處理認證相關的響應
import { useAuthStore } from "./auth";

// 創建一個 fetch 包裝器，自動處理認證
export const authFetch = async (url, options = {}) => {
    const authStore = useAuthStore();

    // 添加默認的認證相關頭部
    const defaultHeaders = {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
        "X-CSRF-TOKEN": authStore.getCsrfTokenFromMeta(),
    };

    const mergedOptions = {
        credentials: "include",
        ...options,
        headers: {
            ...defaultHeaders,
            ...options.headers,
        },
    };

    try {
        const response = await fetch(url, mergedOptions);

        // 檢查響應狀態
        if (response.status === 401) {
            // 認證失效，清除本地狀態
            authStore.clearAuth();
            authStore.clearBuildingsStorage();

            // 可選：重定向到登入頁面
            if (!url.includes("/login") && !url.includes("/register")) {
                console.warn("認證已失效，請重新登入");
                // window.location.href = '/login';
            }
        } else if (response.status === 419) {
            // CSRF token 過期
            console.warn("CSRF token 已過期，正在重新獲取...");
            await authStore.getCsrfToken();

            // 重新發送請求
            mergedOptions.headers["X-CSRF-TOKEN"] =
                authStore.getCsrfTokenFromMeta();
            return fetch(url, mergedOptions);
        }

        return response;
    } catch (error) {
        console.error("HTTP 請求錯誤:", error);
        throw error;
    }
};

// 設置全局錯誤處理
export const setupGlobalErrorHandling = () => {
    // 監聽未處理的 Promise 拒絕
    window.addEventListener("unhandledrejection", (event) => {
        if (
            event.reason?.message?.includes("401") ||
            event.reason?.message?.includes("未認證")
        ) {
            const authStore = useAuthStore();
            authStore.clearAuth();
            authStore.clearBuildingsStorage();
            console.warn("檢測到認證錯誤，已清除本地狀態");
        }
    });

    // 監聽全局錯誤
    window.addEventListener("error", (event) => {
        if (
            event.error?.message?.includes("401") ||
            event.error?.message?.includes("未認證")
        ) {
            const authStore = useAuthStore();
            authStore.clearAuth();
            authStore.clearBuildingsStorage();
            console.warn("檢測到認證錯誤，已清除本地狀態");
        }
    });
};

// 創建一個 composable 來監聽認證狀態變化
export const useAuthWatcher = () => {
    const authStore = useAuthStore();

    const watchAuthChanges = (callback) => {
        // 監聽認證狀態變化
        return authStore.$subscribe((mutation, state) => {
            if (
                mutation.type === "direct" &&
                (mutation.events.key === "isAuthenticated" ||
                    mutation.events.key === "user")
            ) {
                callback({
                    isAuthenticated: state.isAuthenticated,
                    user: state.user,
                    type: state.isAuthenticated ? "login" : "logout",
                });
            }
        });
    };

    return {
        watchAuthChanges,
    };
};

// 創建一個防抖函數來避免頻繁的認證檢查
export const debounce = (func, delay) => {
    let timeoutId;
    return (...args) => {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => func.apply(null, args), delay);
    };
};

// 網路狀態監聽
export const setupNetworkListener = () => {
    const authStore = useAuthStore();

    const handleOnline = debounce(async () => {
        if (authStore.isAuthenticated) {
            await authStore.checkAuthStatus();
        }
    }, 1000);

    const handleOffline = () => {
        // 網路斷開時暫停心跳檢測
        authStore.clearHeartbeat();
    };

    window.addEventListener("online", handleOnline);
    window.addEventListener("offline", handleOffline);

    // 返回清理函數
    return () => {
        window.removeEventListener("online", handleOnline);
        window.removeEventListener("offline", handleOffline);
    };
};
