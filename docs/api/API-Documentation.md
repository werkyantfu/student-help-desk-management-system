# API Documentation

Base URL: `http://localhost:8000/api`. All bodies are JSON. Authentication uses
Laravel Sanctum bearer tokens (`Authorization: Bearer <token>`).

## Response conventions

| Situation          | Status | Body                                                     |
|--------------------|--------|----------------------------------------------------------|
| Success            | 2xx    | Resource / collection / paginator                       |
| Validation failed  | 422    | `{"message": "...", "errors": {"field": ["..."]}}`         |
| Unauthenticated    | 401    | `{"message": "Unauthenticated."}`                         |
| Forbidden role     | 403    | `{"message": "Forbidden."}`                                |
| Not found          | 404    | `{"message": "Resource not found."}`                      |
| Account locked     | 423    | `{"message": "...", "locked_until": "..."}`               |

Paginated lists return the Laravel paginator shape: `data`, `current_page`,
`last_page`, `total`.

## Auth

| Method | Path                          | Access  | Notes                                        |
|--------|-------------------------------|---------|----------------------------------------------|
| POST   | /auth/register                | public  | Always creates a Student; returns user+token |
| POST   | /auth/login                   | public  | `login` = email **or** university_id        |
| POST   | /auth/forgot-password         | public  | Mailer is `log` locally                      |
| POST   | /auth/reset-password         | public  | Token + new password                        |
| GET    | /auth/verify-email/{id}/{hash}| public  | Signed verification link                    |
| GET    | /auth/me                      | auth    | `{"user": {...}}` unified payload           |
| POST   | /auth/logout                  | auth    | Revokes the current token                   |

Unified user payload: `id, university_id, full_name, email, role,
department_id, is_active`.

## Catalog

| Method | Path                        | Access              |
|--------|-----------------------------|---------------------|
| GET    | /catalog/departments        | authenticated       |
| GET    | /catalog/categories?department_id= | authenticated |
| GET    | /catalog/technicians?department_id= | supervisor, admin |

## Tickets

| Method | Path                                | Access                          |
|--------|-------------------------------------|---------------------------------|
| GET    | /tickets?status=&priority=&page=    | scoped by role                  |
| POST   | /tickets                            | student                         |
| GET    | /tickets/{code}                     | participants                    |
| DELETE | /tickets/{code}                     | admin (audited close, 204)      |
| PATCH  | /tickets/{code}/status              | assigned technician, supervisor  |
| POST   | /tickets/{code}/assign              | supervisor, admin               |
| POST   | /tickets/{code}/reopen              | owning student                   |
| GET    | /tickets/{code}/comments            | participants                     |
| POST   | /tickets/{code}/comments            | participants (`is_internal` staff-only) |
| POST   | /tickets/{code}/attachments         | participants (jpeg/png/pdf ≤5MB) |
| DELETE | /tickets/{code}/attachments/{id}     | participants                     |
| POST   | /tickets/{code}/feedback            | owning student, resolved/closed  |

Status flow: `open → assigned → in_progress → (pending_user ⇄ in_progress)
→ resolved → closed | reopened → assigned`. Invalid transitions return 422 with
the allowed targets listed in the error message.

Ticket codes are `KIOT-{year}-{number}`, allocated atomically from
`ticket_sequences` (insert-or-ignore + `SELECT … FOR UPDATE`).

## Reports, admin, KB, notifications

| Method | Path                                            | Access            |
|--------|-------------------------------------------------|-------------------|
| GET    | /reports/summary[?department_id=]                | supervisor, admin |
| GET    | /reports/overdue[?department_id=]               | supervisor, admin |
| CRUD   | /admin/users, /admin/departments, /admin/categories | admin        |
| GET    | /admin/audit-logs[?page=]                       | admin             |
| GET    | /admin/audit-logs/ticket/{ticketId}             | admin             |
| GET    | /kb, /kb/{article}                               | authenticated     |
| POST/PATCH/DELETE | /kb[/{article}]                         | staff             |
| GET    | /notifications, /notifications/unread           | authenticated     |
| PATCH  | /notifications/{id}/read                         | authenticated     |
| POST   | /notifications/mark-all-read                    | authenticated     |
| GET    | /health                                          | public            |

## Example: create a ticket

```http
POST /api/tickets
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

`201 Created` with the ticket, including `ticket_code`, `status: "open"` and
`due_at` computed from the category's SLA hours.
