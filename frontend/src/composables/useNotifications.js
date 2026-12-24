import { useNotificationsStore } from '../stores/notifications.js';

export function useNotifications() {
  return useNotificationsStore();
}
