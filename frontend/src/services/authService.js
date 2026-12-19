import api, { ApiError, tokenStore } from './api';

function saveSession(data) {
  tokenStore.setTokens(data);
  if (data.user) tokenStore.setUser(data.user);
  return data.user;
}

export const authService = {
  async login({ email, password }) {
    return saveSession(await api.post('/auth/login', { email, password }, { auth: false }));
  },

  async register({ name, email, password, password_confirmation }) {
    return saveSession(
      await api.post('/auth/register', { name, email, password, password_confirmation }, { auth: false })
    );
  },

  async me() {
    const { user } = await api.get('/auth/me');
    tokenStore.setUser(user);
    return user;
  },

  async logout() {
    try {
      await api.post('/auth/logout');
    } catch {
      // token sudah tidak berlaku: tidak apa-apa, sesi lokal tetap dihapus
    } finally {
      tokenStore.clear();
    }
  },

  // Backend M2 belum punya endpoint atur ulang kata sandi: jangan berpura-pura terkirim.
  async forgotPassword() {
    throw new ApiError('Fitur atur ulang kata sandi belum tersedia. Hubungi PM atau admin tim untuk mengatur ulang akunmu.');
  },
};
