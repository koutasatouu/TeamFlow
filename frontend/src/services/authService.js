import api from './api';

/**
 * Auth service siap terhubung ke REST API Laravel TeamFlow.
 * Endpoint mengikuti konvensi standar Laravel JWT (/auth/login, /auth/register, /auth/forgot-password).
 */
export const authService = {
  async login({ email, password }) {
    const response = await api.post('/auth/login', { email, password });
    const token =
      response.data?.access_token || response.data?.token || response.data?.data?.access_token;
    if (token) {
      localStorage.setItem('teamflow_access_token', token);
    }
    return response.data;
  },

  async register({ name, email, password, password_confirmation }) {
    const response = await api.post('/auth/register', {
      name,
      email,
      password,
      password_confirmation,
    });
    const token =
      response.data?.access_token || response.data?.token || response.data?.data?.access_token;
    if (token) {
      localStorage.setItem('teamflow_access_token', token);
    }
    return response.data;
  },

  async forgotPassword({ email }) {
    const response = await api.post('/auth/forgot-password', { email });
    return response.data;
  },

  logout() {
    localStorage.removeItem('teamflow_access_token');
  },
};
