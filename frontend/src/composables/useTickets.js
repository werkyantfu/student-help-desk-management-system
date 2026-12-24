import { useTicketsStore } from '../stores/tickets.js';

export function useTickets() {
  return useTicketsStore();
}
