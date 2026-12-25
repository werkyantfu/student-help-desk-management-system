import http from './http.js';

export const notificationsApi = {
  list: (params) => http.get('/notifications', { params }),
  unread: () => http.get('/notifications/unread'),
  unreadCount: () => http.get('/notifications/unread-count'),
  markRead: (id) => http.patch(`/notifications/${id}/read`),
  markAllRead: () => http.post('/notifications/mark-all-read'),
};
