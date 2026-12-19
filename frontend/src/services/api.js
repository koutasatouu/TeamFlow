/**
 * Klien HTTP TeamFlow berbasis Fetch API (async/await).
 * - Menyisipkan Bearer token, timeout, dan membaca JSON dengan aman.
 * - 401: mencoba refresh token satu kali, bila gagal sesi dihapus dan event `teamflow:unauthorized` dikirim.
 * - Semua kegagalan dilempar sebagai ApiError dengan pesan berbahasa Indonesia.
 */
const API_BASE_URL = (import.meta.env.VITE_API_URL || 'http://localhost:8000/api').replace(/\/$/, '');
const TIMEOUT_MS = 15000;

const ACCESS_KEY = 'teamflow_access_token';
const REFRESH_KEY = 'teamflow_refresh_token';
const USER_KEY = 'teamflow_user';

export const UNAUTHORIZED_EVENT = 'teamflow:unauthorized';

export class ApiError extends Error {
  constructor(message, { status = 0, errors = null, isNetwork = false } = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors; // { field: ['pesan', ...] } dari respons 422
    this.isNetwork = isNetwork;
  }

  /** Pesan pertama untuk satu field, atau string kosong. */
  fieldError(field) {
    return this.errors?.[field]?.[0] || '';
  }
}

export const tokenStore = {
  get access() {
    return localStorage.getItem(ACCESS_KEY);
  },
  get refresh() {
    return localStorage.getItem(REFRESH_KEY);
  },
  get user() {
    try {
      return JSON.parse(localStorage.getItem(USER_KEY) || 'null');
    } catch {
      return null;
    }
  },
  setTokens({ access_token: access, refresh_token: refresh }) {
    if (access) localStorage.setItem(ACCESS_KEY, access);
    if (refresh) localStorage.setItem(REFRESH_KEY, refresh);
  },
  setUser(user) {
    localStorage.setItem(USER_KEY, JSON.stringify(user));
  },
  clear() {
    [ACCESS_KEY, REFRESH_KEY, USER_KEY].forEach((k) => localStorage.removeItem(k));
  },
};

const STATUS_MESSAGES = {
  401: 'Sesi kamu berakhir. Silakan masuk lagi.',
  403: 'Kamu tidak punya akses untuk aksi ini.',
  404: 'Data yang dicari tidak ditemukan.',
  409: 'Aksi ini bertabrakan dengan data yang ada.',
  422: 'Data yang dikirim belum valid. Periksa kembali isian kamu.',
  429: 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.',
};

function buildUrl(path, query) {
  const url = `${API_BASE_URL}${path}`;
  if (!query) return url;
  const params = new URLSearchParams();
  Object.entries(query).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') params.set(key, String(value));
  });
  const qs = params.toString();
  return qs ? `${url}?${qs}` : url;
}

async function parseBody(response) {
  if (response.status === 204) return null;
  const text = await response.text();
  if (!text) return null;
  try {
    return JSON.parse(text);
  } catch {
    return null;
  }
}

async function send(path, { method = 'GET', body, query, signal, token } = {}) {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(new Error('timeout')), TIMEOUT_MS);
  signal?.addEventListener('abort', () => controller.abort(signal.reason), { once: true });

  const headers = { Accept: 'application/json' };
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  if (token) headers.Authorization = `Bearer ${token}`;

  try {
    const response = await fetch(buildUrl(path, query), {
      method,
      headers,
      body: body !== undefined ? JSON.stringify(body) : undefined,
      signal: controller.signal,
    });
    return { response, data: await parseBody(response) };
  } catch (error) {
    if (signal?.aborted) throw error; // dibatalkan pemanggil (mis. komponen unmount)
    const timedOut = controller.signal.aborted;
    throw new ApiError(
      timedOut
        ? 'Server terlalu lama merespons. Coba lagi sebentar lagi.'
        : 'Server API belum terhubung. Pastikan backend berjalan lalu coba lagi.',
      { isNetwork: true }
    );
  } finally {
    clearTimeout(timer);
  }
}

let refreshing = null;

/** Menukar refresh token menjadi pasangan token baru. Satu proses untuk semua permintaan yang gagal bersamaan. */
function refreshSession() {
  if (!refreshing) {
    refreshing = (async () => {
      const refresh = tokenStore.refresh;
      if (!refresh) return false;
      try {
        const { response, data } = await send('/auth/refresh', {
          method: 'POST',
          body: { refresh_token: refresh },
        });
        if (!response.ok || !data?.access_token) return false;
        tokenStore.setTokens(data);
        return true;
      } catch {
        return false;
      }
    })().finally(() => {
      refreshing = null;
    });
  }
  return refreshing;
}

function toError(response, data) {
  const message = data?.message || STATUS_MESSAGES[response.status] || 'Terjadi kesalahan pada server. Coba lagi nanti.';
  return new ApiError(message, { status: response.status, errors: data?.errors || null });
}

/**
 * @param {string} path contoh: '/projects'
 * @param {{method?: string, body?: object, query?: object, signal?: AbortSignal, auth?: boolean}} options
 */
export async function request(path, { auth = true, ...options } = {}) {
  let result = await send(path, { ...options, token: auth ? tokenStore.access : null });

  if (result.response.status === 401 && auth && tokenStore.refresh) {
    if (await refreshSession()) {
      result = await send(path, { ...options, token: tokenStore.access });
    }
  }

  if (result.response.status === 401 && auth) {
    tokenStore.clear();
    window.dispatchEvent(new Event(UNAUTHORIZED_EVENT));
  }

  if (!result.response.ok) throw toError(result.response, result.data);
  return result.data;
}

const api = {
  get: (path, options) => request(path, { ...options, method: 'GET' }),
  post: (path, body, options) => request(path, { ...options, method: 'POST', body }),
  patch: (path, body, options) => request(path, { ...options, method: 'PATCH', body }),
  delete: (path, options) => request(path, { ...options, method: 'DELETE' }),
};

export default api;
