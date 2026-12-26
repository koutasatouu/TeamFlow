import api from './api';

const base = (id) => `/projects/${id}`;

export const boardService = {
  /** Papan lengkap: kolom beserta task di dalamnya. */
  async board(projectId, { signal } = {}) {
    return (await api.get(`${base(projectId)}/columns`, { signal })).data;
  },
  async createColumn(projectId, payload) {
    return (await api.post(`${base(projectId)}/columns`, payload)).data;
  },
  async updateColumn(projectId, columnId, payload) {
    return (await api.patch(`${base(projectId)}/columns/${columnId}`, payload)).data;
  },
  removeColumn(projectId, columnId) {
    return api.delete(`${base(projectId)}/columns/${columnId}`);
  },

  async getTask(projectId, taskId, { signal } = {}) {
    return (await api.get(`${base(projectId)}/tasks/${taskId}`, { signal })).data;
  },
  async createTask(projectId, payload) {
    return (await api.post(`${base(projectId)}/tasks`, payload)).data;
  },
  async updateTask(projectId, taskId, payload) {
    return (await api.patch(`${base(projectId)}/tasks/${taskId}`, payload)).data;
  },
  async syncAssignees(projectId, task, selectedIds) {
    const url = `${base(projectId)}/tasks/${task.id}/assignees`;
    const current = (task.assignees ?? []).map((user) => user.id);
    // Tambahkan pengganti sebelum melepas penanggung jawab lama.
    for (const id of selectedIds) {
      if (!current.includes(id)) await api.post(url, { user_id: id });
    }
    for (const id of current) {
      if (!selectedIds.includes(id)) await api.delete(`${url}/${id}`);
    }
  },
  removeTask(projectId, taskId) {
    return api.delete(`${base(projectId)}/tasks/${taskId}`);
  },
  async moveTask(projectId, taskId, columnId, position) {
    const body = position === undefined ? { column_id: columnId } : { column_id: columnId, position };
    return (await api.post(`${base(projectId)}/tasks/${taskId}/move`, body)).data;
  },

  async comments(projectId, taskId, { signal } = {}) {
    return (await api.get(`${base(projectId)}/tasks/${taskId}/comments`, { query: { per_page: 100 }, signal })).data;
  },
  async addComment(projectId, taskId, body) {
    return (await api.post(`${base(projectId)}/tasks/${taskId}/comments`, { body })).data;
  },
  async updateComment(projectId, commentId, body) {
    return (await api.patch(`${base(projectId)}/comments/${commentId}`, { body })).data;
  },
  removeComment(projectId, commentId) {
    return api.delete(`${base(projectId)}/comments/${commentId}`);
  },

  async activity(projectId, { page = 1, perPage = 25, subjectType, signal } = {}) {
    return api.get(`${base(projectId)}/activity`, {
      query: { page, per_page: perPage, subject_type: subjectType },
      signal,
    });
  },
};
