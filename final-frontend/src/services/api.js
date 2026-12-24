/**
 * Lớp gọi API dùng chung cho toàn bộ final-frontend (C phụ trách — Bước 01).
 * Tương thích chuẩn JSON từ final-api/app/common/api.php:
 *   { success: boolean, code: number, message: string, data: any, errors: object }
 */

const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || '').replace(/\/+$/, '');

let unauthorizedHandler = null;
let forbiddenHandler = null;
let csrfRequest = null;

function getCsrfToken() {
  if (!csrfRequest) {
    csrfRequest = request('GET', '/app/controller/auth.php', {
      params: { action: 'csrf' }, skipUnauthorizedHandler: true, skipForbiddenHandler: true,
    }).then(response => response.data.csrf_token).finally(() => { csrfRequest = null; });
  }
  return csrfRequest;
}

export class ApiClientError extends Error {
  constructor(status, message, errors = {}, payload = null) {
    super(message || 'Có lỗi xảy ra khi gọi API.');
    this.name = 'ApiClientError';
    this.status = status;
    this.errors = errors && typeof errors === 'object' ? errors : {};
    this.payload = payload;
  }
}

export function setUnauthorizedHandler(handler) {
  unauthorizedHandler = typeof handler === 'function' ? handler : null;
}

export function setForbiddenHandler(handler) {
  forbiddenHandler = typeof handler === 'function' ? handler : null;
}

export function buildApiUrl(path, params = null) {
  const normalizedPath = path.startsWith('/') ? path : `/${path}`;
  let url = `${API_BASE_URL}${normalizedPath}`;

  if (params && typeof params === 'object') {
    const searchParams = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        searchParams.append(key, String(value));
      }
    });
    const query = searchParams.toString();
    if (query) {
      url += (url.includes('?') ? '&' : '?') + query;
    }
  }

  return url;
}

async function request(method, path, options = {}) {
  const {
    params = null,
    body = undefined,
    headers = {},
    skipUnauthorizedHandler = false,
    skipForbiddenHandler = false,
  } = options;

  const fetchHeaders = {
    Accept: 'application/json',
    ...headers,
  };
  if (['POST', 'PUT', 'DELETE'].includes(method)) fetchHeaders['X-CSRF-Token'] = await getCsrfToken();

  let fetchBody;
  if (body !== undefined) {
    if (body instanceof FormData) {
      // Browser tự thêm multipart boundary cho avatar đăng ký.
      fetchBody = body;
    } else {
      fetchHeaders['Content-Type'] = 'application/json';
      fetchBody = JSON.stringify(body);
    }
  }

  let response;
  try {
    response = await fetch(buildApiUrl(path, params), {
      method,
      credentials: 'include',
      headers: fetchHeaders,
      body: fetchBody,
    });
  } catch (networkError) {
    throw new ApiClientError(
      0,
      'Không thể kết nối tới máy chủ API (final-api). Hãy kiểm tra PHP server tại 127.0.0.1:8000.',
      {},
      networkError
    );
  }

  let payload = null;
  const contentType = response.headers.get('content-type') || '';
  if (contentType.includes('application/json')) {
    try {
      payload = await response.json();
    } catch {
      payload = null;
    }
  }

  if (!response.ok || (payload && payload.success === false)) {
    const status = payload?.code || response.status;
    const message = payload?.message || `Yêu cầu thất bại (HTTP ${response.status}).`;
    const errors = payload?.errors || {};

    if (status === 401 && unauthorizedHandler && !skipUnauthorizedHandler) {
      unauthorizedHandler();
    } else if (status === 403 && forbiddenHandler && !skipForbiddenHandler && !errors.csrf) {
      forbiddenHandler();
    }

    throw new ApiClientError(status, message, errors, payload);
  }

  if (!payload || payload.success !== true) {
    throw new ApiClientError(502, 'Máy chủ trả về phản hồi không hợp lệ. Vui lòng thử lại.');
  }
  return payload;
}

export function bookCoverUrl(filename) {
  if (!filename) {
    return '';
  }
  return `${API_BASE_URL}/web/cover/${encodeURIComponent(filename)}`;
}

export const api = {
  get(path, params = null, options = {}) {
    return request('GET', path, { ...options, params });
  },
  post(path, body = {}, options = {}) {
    return request('POST', path, { ...options, body });
  },
  put(path, body = {}, options = {}) {
    return request('PUT', path, { ...options, body });
  },
  delete(path, params = null, options = {}) {
    return request('DELETE', path, { ...options, params });
  },
};

export default api;
