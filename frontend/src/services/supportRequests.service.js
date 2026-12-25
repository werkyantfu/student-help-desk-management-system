import http from './http.js';

export const supportRequestsApi = {
  list: (params) => http.get('/support-requests', { params }),
  stats: () => http.get('/support-requests/stats'),
  get: (code) => http.get(`/support-requests/${code}`),
  create: (data) => http.post('/support-requests', data),
  delete: (code) => http.delete(`/support-requests/${code}`),

  updateStatus: (code, status) => http.patch(`/support-requests/${code}/status`, { status }),
  assign: (code, technicianId) => http.post(`/support-requests/${code}/assign`, { technician_id: technicianId }),
  reopen: (code, reason) => http.post(`/support-requests/${code}/reopen`, { reason }),

  listComments: (code) => http.get(`/support-requests/${code}/comments`),
  addComment: (code, data) => http.post(`/support-requests/${code}/comments`, data),

  uploadAttachment: (code, file) => {
    const form = new FormData();
    form.append('file', file);
    return http.post(`/support-requests/${code}/attachments`, form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
  },
  downloadAttachment: (code, attachmentId) =>
    http.get(`/support-requests/${code}/attachments/${attachmentId}`, {
      responseType: 'blob',
    }),
  deleteAttachment: (code, attachmentId) =>
    http.delete(`/support-requests/${code}/attachments/${attachmentId}`),

  submitFeedback: (code, data) => http.post(`/support-requests/${code}/feedback`, data),
};
