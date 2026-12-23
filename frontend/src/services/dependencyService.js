import api from './api';

const path = (projectId, taskId) => `/projects/${projectId}/tasks/${taskId}/dependencies`;

export const dependencyService = {
  async get(projectId, taskId, signal) {
    return (await api.get(path(projectId, taskId), { signal })).data;
  },
  async add(projectId, taskId, prerequisiteId) {
    return (await api.post(path(projectId, taskId), { depends_on_task_id: prerequisiteId })).data;
  },
  remove(projectId, taskId, prerequisiteId) {
    return api.delete(`${path(projectId, taskId)}/${prerequisiteId}`);
  },
};
