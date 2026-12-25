# API Documentation

Base URL: `http://localhost:8000/api`. All bodies are JSON. Authentication uses
Laravel Sanctum bearer tokens (`Authorization: Bearer <token>`).

## Response conventions

| Situation         | Status | Body                                               |
|-------------------|--------|----------------------------------------------------|
| Success           | 2xx    | Resource / collection / paginator                  |
| Validation failed | 422    | `{"message": "...", "errors": {"field": ["..."]}}` |
| Unauthenticated   | 401    | `{"message": "Unauthenticated."}`                  |
| Forbidden role    | 403    | `{"message": "Forbidden."}`                        |
| Not found         | 404    | `{"message": "Resource not found."}`               |
| Account locked    | 423    | `{"message": "...", "locked_until": "..."}`        |

Paginated lists return the Laravel paginator shape: `data`, `current_page`,
`last_page`, `total`.

## Auth

| Method | Path                           | Access | Notes                                        |
|--------|--------------------------------|--------|----------------------------------------------|
| POST   | /auth/register                 | public | Always creates a Student; returns user+token |
| POST   | /auth/login                    | public | `login` = email **or** university_id         |
| POST   | /auth/forgot-password          | public | Mailer is `log` locally                      |
| POST   | /auth/reset-password           | public | Token + new password                         |
| GET    | /auth/verify-email/{id}/{hash} | public | Signed verification link                     |
| GET    | /auth/me                       | auth   | `{"user": {...}}` unified payload            |
| POST   | /auth/logout                   | auth   | Revokes the current token                    |

Unified user payload: `id, university_id, full_name, email, role,
department_id, is_active`.

## Catalog

| Method | Path                                | Access                          |
|--------|-------------------------------------|---------------------------------|
| GET    | /catalog/departments                | authenticated                   |
| GET    | /catalog/categories?department_id=  | authenticated                   |
| GET    | /catalog/technicians?department_id= | facility_service_manager, admin |

## Support Requests

Canonical API routes use `/support-requests`. Backwards-compatible aliases
under `/tickets` remain registered and point to the same controllers. JSON
response keys (`ticket_code`, `ticket_id`) and DB tables (`tickets`,
`ticket_comments`, `ticket_sequences`) are intentionally preserved for database
and client backwards compatibility.

| Method | Path                                               | Access                                          |
|--------|----------------------------------------------------|-------------------------------------------------|
| GET    | /support-requests?status=&priority=&department_id=&q=&page=&per_page= | scoped by role               |
| GET    | /support-requests/stats                            | scoped by role (`total`, `by_status`, `by_priority`, `overdue`, `avg_resolution_hours`) |
| POST   | /support-requests                                  | student                                         |
| GET    | /support-requests/{code}                           | participants                                    |
| DELETE | /support-requests/{code}                           | admin (audited close, 204)                      |
| PATCH  | /support-requests/{code}/status                    | assigned technician, facility service manager   |
| POST   | /support-requests/{code}/assign                    | facility_service_manager, admin                 |
| POST   | /support-requests/{code}/reopen                    | owning student                                  |
| GET    | /support-requests/{code}/comments                  | participants                                    |
| POST   | /support-requests/{code}/comments                  | participants (`is_internal` staff-only)         |
| POST   | /support-requests/{code}/attachments               | participants (jpeg/png/pdf ≤5MB)                |
| GET    | /support-requests/{code}/attachments/{id}          | participants (streamed download)                |
| DELETE | /support-requests/{code}/attachments/{id}          | participants                                    |
| POST   | /support-requests/{code}/feedback                  | owning student, resolved/closed                 |

Status flow: `open → assigned → in_progress → (pending_user ⇄ in_progress)
→ resolved → closed | reopened → assigned`. Invalid transitions return 422 with
the allowed targets listed in the error message.

Reference codes are `KIOT-{year}-{number}`, allocated atomically from
`ticket_sequences` (insert-or-ignore + `SELECT … FOR UPDATE`).

## Reports, admin, KB, notifications

| Method            | Path                                                | Access                          |
|-------------------|-----------------------------------------------------|---------------------------------|
| GET               | /reports/summary[?department_id=]                   | facility_service_manager, admin (`total`, `by_status`, `by_priority`, `by_agent`, `overdue`, `avg_resolution_hours`) |
| GET               | /reports/overdue[?department_id=]                   | facility_service_manager, admin |
| CRUD              | /admin/users, /admin/departments, /admin/categories | admin                           |
| GET               | /admin/audit-logs[?q=&entity_type=&page=&per_page=] | admin                           |
| GET               | /admin/audit-logs/support-request/{id}              | admin (alias: `/ticket/{id}`)   |
| GET               | /kb[?q=&department_id=&page=&per_page=], /kb/{id}   | authenticated                   |
| POST/PATCH/DELETE | /kb[/{id}]                                          | staff                           |
| GET               | /notifications[?unread_only=1&page=], /notifications/unread | authenticated           |
| PATCH             | /notifications/{id}/read                            | authenticated                   |
| POST              | /notifications/mark-all-read                        | authenticated                   |
| GET               | /health                                             | public                          |

## Example: create a support request

```http
POST /api/support-requests
Authorization: Bearer <student-token>

{
  "department_id": 1,
  "category_id": 3,
  "title": "Projector not working in Block B",
  "description": "No signal from the ceiling projector.",
  "building_room": "Block B, Room 204",
  "priority": "high"
}
```

`201 Created` with the created support request, including `ticket_code`,
`status: "open"`, and `due_at` computed from the category's SLA hours.
