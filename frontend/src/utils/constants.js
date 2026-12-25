export const ROLE_LABELS = {
  student: 'Service Requester',
  technician: 'Support Technician',
  facility_service_manager: 'Facility Service Manager',
  admin: 'System Administrator',
};

export const ROLE_DASHBOARDS = {
  student: '/student/dashboard',
  technician: '/technician/dashboard',
  facility_service_manager: '/facility-service-manager/dashboard',
  admin: '/admin/dashboard',
};

export const SUPPORT_REQUEST_STATUSES = [
  'open', 'assigned', 'in_progress', 'pending_user', 'resolved', 'closed', 'reopened',
];

export const STATUS_LABELS = {
  open: 'Open',
  assigned: 'Assigned',
  in_progress: 'In Progress',
  pending_user: 'Pending User',
  resolved: 'Resolved',
  closed: 'Closed',
  reopened: 'Reopened',
};

export const STATUS_TRANSITIONS = {
  open: ['assigned'],
  assigned: ['in_progress'],
  in_progress: ['pending_user', 'resolved'],
  pending_user: ['in_progress'],
  resolved: ['closed', 'reopened'],
  reopened: ['assigned'],
  closed: [],
};

export const PRIORITIES = ['low', 'medium', 'high'];
