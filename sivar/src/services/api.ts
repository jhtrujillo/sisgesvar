import axios from "axios";
import urls from "./urls";

// AUTH y parametrización de peticiones get, post, put, delete, head; con su respectiva lógica de errores
import { useUserStore } from "@/stores/user";

// Note: Do NOT set a global Content-Type default for POST — it breaks multipart/form-data (FormData) uploads.
// Each function sets its own Content-Type as needed.
axios.defaults.xsrfHeaderName = "X-CSRFToken";
axios.defaults.xsrfCookieName = "csrftoken";

let refreshTokenPromise: Promise<string> | null = null;

axios.interceptors.response.use(
  function (response) {
    return response;
  },
  async function (error) {
    const userStore = useUserStore();
    const originalRequest = error.config;
    const reqUrl = String(originalRequest?.url || "");

    const isAuthEndpoint =
      reqUrl.includes("auth/refresh") ||
      reqUrl.includes("auth/login") ||
      reqUrl.includes("auth/logout");

    if (error.response && error.response.status === 401 && (!originalRequest || isAuthEndpoint)) {
      return Promise.reject(error);
    } else if (error.response && error.response.status === 401 && !originalRequest._retry) {
      const currentToken = userStore.token;
      if (!currentToken) {
        userStore.logout(false);
        return Promise.reject(error);
      }

      const authHeader = String(originalRequest.headers?.Authorization || "");
      const sentToken = authHeader.startsWith("Bearer ") ? authHeader.slice(7) : "";

      if (sentToken && currentToken !== sentToken) {
        originalRequest._retry = true;
        originalRequest.headers = originalRequest.headers || {};
        originalRequest.headers.Authorization = "Bearer " + currentToken;
        return axios(originalRequest);
      }

      try {
        originalRequest._retry = true;

        if (!refreshTokenPromise) {
          refreshTokenPromise = axios({
            method: "post",
            url: urls.API_AUTH_REFRESH_TOKEN,
            headers: {
              "Content-Type": "application/json",
              Authorization: "Bearer " + currentToken
            }
          })
            .then((result) => {
              const newToken = result.data?.access_token;
              if (result.status === 200 && newToken) {
                userStore.token = newToken;
                return newToken as string;
              }
              throw new Error("Invalid refresh response");
            })
            .finally(() => {
              refreshTokenPromise = null;
            });
        }

        const newToken = await refreshTokenPromise;
        originalRequest.headers = originalRequest.headers || {};
        originalRequest.headers.Authorization = "Bearer " + newToken;

        return axios(originalRequest);
      } catch (_error: any) {
        userStore.logout(false);
        if (_error?.response && _error.response.data) {
          return Promise.reject(_error.response.data);
        }

        return Promise.reject(_error);
      }
    }

    if (error.response && error.response.status === 403 && error.response.data) {
      return Promise.reject(error.response.data);
    }

    return Promise.reject(error);
  }
);

const api = {
  get,
  post,
  patch,
  put,
  head,
  delete: _delete,
  postWithImages,
  putFile,
  postForDownload
};

async function performAxios(url: string, request: unknown, method: string, secured: boolean | undefined) {
  const userStore = useUserStore();

  const headers = {
    "Content-Type": "application/json",
    Authorization: ""
  };

  if (secured) {
    const token = userStore.token;

    if (token) {
      headers.Authorization = "Bearer " + token;
    }
  }

  try {
    const config: any = {
      method: method,
      url: url,
      headers: headers
    };

    // GET requests need params (query string), other methods need data (body)
    if (method.toLowerCase() === 'get') {
      config.params = (request as any)?.params || request;
    } else {
      config.data = request;
    }

    const response = await axios(config);
    return await Promise.resolve(response);
  } catch (error) {
    return await Promise.reject(error);
  }
}

function get(url: string, request: unknown, secured = true) {
  return performAxios(url, request, "get", secured);
}

function post(url: string, request: unknown, secured = true) {
  return performAxios(url, request, "post", secured);
}

function patch(url: string, request: unknown, secured = true) {
  return performAxios(url, request, "patch", secured);
}

function put(url: string, request: unknown, secured = true) {
  return performAxios(url, request, "put", secured);
}

function head(url: string, request: unknown, secured = true) {
  return performAxios(url, request, "head", secured);
}

function _delete(url: string, request: unknown, secured = true) {
  return performAxios(url, request, "delete", secured);
}

async function postWithImages(url: string, request: any, secured = true) {
  const userStore = useUserStore();

  // Start with no Content-Type — Axios will auto-set multipart/form-data + boundary for FormData
  const headers: Record<string, any> = {
    "Content-Type": undefined  // Explicitly unset so Axios/browser generates correct multipart boundary
  };

  if (secured) {
    const token = userStore.token;
    if (token) {
      headers["Authorization"] = "Bearer " + token;
    }
  }

  try {
    const response = await axios({
      method: "post",
      url: url,
      data: request,
      headers: headers
    });
    return [response, null];
  } catch (error) {
    return [null, error];
  }
}

async function postForDownload(url: string, request: { filename: string }, secured = true) {
  const userStore = useUserStore();

  let headers = {
    "Content-Type": "application/json",
    Authorization: ""
  };

  if (secured) {
    const token = userStore.token;

    if (token) {
      headers = {
        Authorization: "Bearer " + token,
        "Content-Type": "application/json"
      };
    }
  }

  try {
    const response = await axios({
      method: "post",
      url: url,
      data: request,
      headers: headers,
      responseType: "blob"
    });
    const urlDownload = URL.createObjectURL(
      new Blob([response.data], {
        type: response.headers["content-type"]
      })
    );
    const link = document.createElement("a");
    link.href = urlDownload;

    const filename = request.filename + ".xlsx";

    link.setAttribute("download", filename);
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(urlDownload), 1000);
    return [response, null];
  } catch (error) {
    return [null, error];
  }
}

async function putFile(url: string, request: any, secured = true) {
  let headers = {
    "Content-Type": "application/json",
    Authorization: ""
  };

  if (secured) {
    const userStore = useUserStore();
    const token = userStore.token;

    if (token) {
      headers = {
        Authorization: "Bearer " + token,
        "Content-Type": "multipart/form-data"
      };
    }
  }
  try {
    const response = await axios({
      method: "put",
      url: url,
      data: request,
      headers: headers
    });
    return [response, null];
  } catch (error) {
    return [null, error];
  }
}

export default api;
