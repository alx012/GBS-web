import { defineStore } from "pinia";
import { useBuildingsStore } from "./buildings.js";

export const useAuthStore = defineStore("auth", {
    state: () => ({
        user: null,
        isAuthenticated: false,
        isLoading: false,
        token: localStorage.getItem("auth_token") || null,
        lastAuthCheck: null,
        authCheckInterval: null,
    }),

    getters: {
        // 判斷用戶是否已登入
        isLoggedIn: (state) => state.isAuthenticated && state.user !== null,

        // 獲取用戶資訊
        currentUser: (state) => state.user,

        // 獲取用戶名稱
        userName: (state) => state.user?.name || "",

        // 獲取用戶 email
        userEmail: (state) => state.user?.email || "",
    },

    actions: {
        // 初始化認證狀態（應用啟動時調用）
        async initAuth() {
            this.isLoading = true;
            try {
                // 首先嘗試從 session 獲取用戶資訊
                await this.checkAuthStatus();

                // 設置頁面可見性變化監聽
                this.setupVisibilityListener();

                // 設置存儲事件監聽（多標籤頁同步）
                this.setupStorageListener();

                // 設置心跳檢測（可選）
                this.setupHeartbeat();
            } catch (error) {
                console.error("初始化認證失敗:", error);
                this.clearAuth();
            } finally {
                this.isLoading = false;
            }
        },

        // 檢查認證狀態
        async checkAuthStatus() {
            try {
                const response = await fetch("/profile", {
                    method: "GET",
                    headers: {
                        "Content-Type": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                    },
                    credentials: "include",
                });

                if (response.ok) {
                    const data = await response.json();
                    this.setUser(data.user);
                    this.lastAuthCheck = Date.now();
                    return true;
                } else if (response.status === 401) {
                    this.clearAuth();
                    return false;
                } else {
                    throw new Error("檢查認證狀態失敗");
                }
            } catch (error) {
                console.error("認證狀態檢查錯誤:", error);
                // 網路錯誤時不清除認證狀態，保持當前狀態
                return this.isAuthenticated;
            }
        },

        // 設置頁面可見性監聽
        setupVisibilityListener() {
            document.addEventListener("visibilitychange", async () => {
                if (!document.hidden && this.isAuthenticated) {
                    // 頁面從隱藏變為可見時檢查認證狀態
                    const timeSinceLastCheck =
                        Date.now() - (this.lastAuthCheck || 0);
                    // 如果超過 5 分鐘沒檢查，就重新檢查
                    if (timeSinceLastCheck > 5 * 60 * 1000) {
                        await this.checkAuthStatus();
                    }
                }
            });
        },

        // 設置存儲事件監聽（多標籤頁同步）
        setupStorageListener() {
            window.addEventListener("storage", (e) => {
                if (e.key === "auth_logout") {
                    // 其他標籤頁登出了
                    this.clearAuth();
                    this.clearBuildingsStorage();
                    window.location.reload();
                } else if (e.key === "auth_login") {
                    // 其他標籤頁登入了
                    const userData = JSON.parse(e.newValue || "{}");
                    this.setUser(userData);
                }
            });
        },

        // 設置心跳檢測（每 15 分鐘檢查一次）
        setupHeartbeat() {
            // 清除之前的間隔
            if (this.authCheckInterval) {
                clearInterval(this.authCheckInterval);
            }

            // 只有在用戶已登入時才設置心跳
            if (this.isAuthenticated) {
                this.authCheckInterval = setInterval(async () => {
                    if (this.isAuthenticated && !document.hidden) {
                        await this.checkAuthStatus();
                    }
                }, 15 * 60 * 1000); // 15 分鐘
            }
        },

        // 清除心跳檢測
        clearHeartbeat() {
            if (this.authCheckInterval) {
                clearInterval(this.authCheckInterval);
                this.authCheckInterval = null;
            }
        },

        // 獲取用戶資訊
        async fetchUserProfile() {
            return await this.checkAuthStatus();
        },

        // 登入
        async login(credentials) {
            this.isLoading = true;
            try {
                // 獲取 CSRF token
                await this.getCsrfToken();

                const response = await fetch("/login", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        "X-CSRF-TOKEN": this.getCsrfTokenFromMeta(),
                    },
                    credentials: "include",
                    body: JSON.stringify(credentials),
                });

                if (response.ok) {
                    // 登入成功後獲取用戶資訊
                    await this.fetchUserProfile();

                    // 通知其他標籤頁用戶已登入
                    localStorage.setItem(
                        "auth_login",
                        JSON.stringify(this.user)
                    );
                    localStorage.removeItem("auth_login"); // 立即移除觸發事件

                    // 設置心跳檢測
                    this.setupHeartbeat();

                    // 如果 Laravel 重定向成功，可以通過檢查 response.redirected
                    if (response.redirected) {
                        window.location.href = response.url;
                    }
                    return { success: true };
                } else {
                    const errorData = await response.json();
                    throw new Error(errorData.message || "登入失敗");
                }
            } catch (error) {
                console.error("登入錯誤:", error);
                throw error;
            } finally {
                this.isLoading = false;
            }
        },

        // 註冊
        async register(userData) {
            this.isLoading = true;
            try {
                await this.getCsrfToken();

                const response = await fetch("/register", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        "X-CSRF-TOKEN": this.getCsrfTokenFromMeta(),
                    },
                    credentials: "include",
                    body: JSON.stringify(userData),
                });

                if (response.ok) {
                    await this.fetchUserProfile();

                    // 通知其他標籤頁用戶已登入
                    localStorage.setItem(
                        "auth_login",
                        JSON.stringify(this.user)
                    );
                    localStorage.removeItem("auth_login");

                    // 設置心跳檢測
                    this.setupHeartbeat();

                    // 如果 Laravel 重定向成功
                    if (response.redirected) {
                        window.location.href = response.url;
                    }
                    return { success: true };
                } else {
                    const errorData = await response.json();
                    throw new Error(errorData.message || "註冊失敗");
                }
            } catch (error) {
                console.error("註冊錯誤:", error);
                throw error;
            } finally {
                this.isLoading = false;
            }
        },

        // 登出
        async logout() {
            this.isLoading = true;
            try {
                const response = await fetch("/logout", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        "X-CSRF-TOKEN": this.getCsrfTokenFromMeta(),
                    },
                    credentials: "include",
                });

                // 無論後端回應如何，都清除前端狀態
                this.clearAuth();

                // 清除 buildings store 的 localStorage
                this.clearBuildingsStorage();

                // 通知其他標籤頁用戶已登出
                localStorage.setItem("auth_logout", Date.now().toString());
                localStorage.removeItem("auth_logout");

                if (!response.ok) {
                    console.warn("登出請求失敗，但已清除本地狀態");
                }

                return { success: true };
            } catch (error) {
                console.error("登出錯誤:", error);
                // 即使出錯也清除本地狀態
                this.clearAuth();
                this.clearBuildingsStorage();
                throw error;
            } finally {
                const buildingsStore = useBuildingsStore();
                buildingsStore.clearSelectedProject();
                this.isLoading = false;
            }
        },

        // 設置用戶資訊
        setUser(user) {
            this.user = user;
            this.isAuthenticated = true;
            this.lastAuthCheck = Date.now();
        },

        // 設置 token（如果使用 API token 認證）
        setToken(token) {
            this.token = token;
            if (token) {
                localStorage.setItem("auth_token", token);
            } else {
                localStorage.removeItem("auth_token");
            }
        },

        // 清除認證狀態
        clearAuth() {
            this.user = null;
            this.isAuthenticated = false;
            this.token = null;
            this.lastAuthCheck = null;
            localStorage.removeItem("auth_token");
            this.clearHeartbeat();
            const buildingsStore = useBuildingsStore();
            buildingsStore.clearSelectedProject();
        },

        // 清除 buildings store 的 localStorage
        clearBuildingsStorage() {
            try {
                localStorage.removeItem("buildings-store");
            } catch (error) {
                console.error("Failed to clear buildings localStorage:", error);
            }
        },

        // 獲取 CSRF token
        async getCsrfToken() {
            try {
                await fetch("/sanctum/csrf-cookie", {
                    credentials: "include",
                });
            } catch (error) {
                console.error("獲取 CSRF token 失敗:", error);
            }
        },

        // 從 meta 標籤獲取 CSRF token
        getCsrfTokenFromMeta() {
            const token = document.querySelector('meta[name="csrf-token"]');
            return token ? token.getAttribute("content") : "";
        },

        // 檢查用戶是否有特定權限（可擴展）
        hasPermission(permission) {
            // 這裡可以根據您的權限系統實現
            return this.isLoggedIn;
        },
    },
});
