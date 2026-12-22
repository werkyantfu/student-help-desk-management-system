import http from './http.js';

export const kbApi = {
  list: (params) => http.get('/kb', { params }),
  get: (id) => http.get(`/kb/${id}`),
  create: (data) => http.post('/kb', data),
  update: (id, data) => http.patch(`/kb/${id}`, data),
  delete: (id) => http.delete(`/kb/${id}`),
};
