import api from './api';

const base = (id) => `/projects/${id}`;

export const projectService = {
  async list({ perPage = 50, signal } = {}) {
    const res = await api.get('/projects', { query: { per_page: perPage }, signal });
    return res.data;
  },
  async get(id, { signal } = {}) {
    return (await api.get(base(id), { signal })).data;
  },
  async create(payload) {
    return (await api.post('/projects', payload)).data;
  },
  async update(id, payload) {
    return (await api.patch(base(id), payload)).data;
  },
  remove(id) {
    return api.delete(base(id));
  },

  // anggota
  async members(id, { signal } = {}) {
    return (await api.get(`${base(id)}/members`, { signal })).data;
  },
  async addMember(id, payload) {
    return (await api.post(`${base(id)}/members`, payload)).data;
  },
  async updateMember(id, userId, role) {
    return (await api.patch(`${base(id)}/members/${userId}`, { role })).data;
  },
  removeMember(id, userId) {
    return api.delete(`${base(id)}/members/${userId}`);
  },

  // laporan kontribusi per anggota (periode opsional: from, to berformat YYYY-MM-DD)
  async contributions(id, { from, to, signal } = {}) {
    return (await api.get(`${base(id)}/contributions`, { query: { from, to }, signal })).data;
  },
};
