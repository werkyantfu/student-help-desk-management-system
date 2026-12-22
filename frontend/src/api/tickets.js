import http from './http.js';

export const ticketsApi = {
  list: (params) => http.get('/tickets', { params }),
  get: (code) => http.get(`/tickets/${code}`),
  create: (data) => http.post('/tickets', data),
  delete: (code) => http.delete(`/tickets/${code}`),

  updateStatus: (code, status) => http.patch(`/tickets/${code}/status`, { status }),
  assign: (code, technicianId) => http.post(`/tickets/${code}/assign`, { technician_id: technicianId }),
  reopen: (code, reason) => http.post(`/tickets/${code}/reopen`, { reason }),

  listComments: (code) => http.get(`/tickets/${code}/comments`),
  addComment: (code, data) => http.post(`/tickets/${code}/comments`, data),

  uploadAttachment: (code, file) => {
    const form = new FormData();
    form.append('file', file);
    return http.post(`/tickets/${code}/attachments`, form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
  },
  deleteAttachment: (code, attachmentId) =>
    http.delete(`/tickets/${code}/attachments/${attachmentId}`),

  submitFeedback: (code, data) => http.post(`/tickets/${code}/feedback`, data),
};
