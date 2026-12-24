# Folder Structure

Canonical layout of the KIoT Campus Student Help Desk repository. The pasted
target tree is implemented as follows; deviations are deliberate and listed at
the end.

```
student_help_disk_managment_system/
├── backend/                 Laravel 12 JSON API
│   ├── app/
│   │   ├── Console/Commands/         EscalateOverdueTicketsCommand, AutoCloseTicketsCommand
│   │   ├── Enums/                    Role, TicketStatus, Priority
│   │   ├── Http/
│   │   │   ├── Controllers/Api/       Auth/, Tickets/, Admin/, KnowledgeBase/,
│   │   │   │                         CatalogController, NotificationController,
│   │   │   │                         ReportController, base Controller
│   │   │   ├── Middleware/           EnsureActiveUser, EnsureRole
│   │   │   ├── Requests/             Auth/, Admin/, Tickets/
│   │   │   └── Resources/            UserResource, TicketResource,
│   │   │                             TicketDetailResource, CommentResource,
│   │   │                             ArticleResource, AuditLogResource
│   │   ├── Models/                  User, Department, Category, Ticket,
│   │   │                             TicketSequence, TicketComment, Attachment,
│   │   │                             Feedback, KnowledgeBaseArticle, AuditLog
│   │   ├── Services/                TicketService, AssignmentService,
│   │   │                             WorkflowService, SlaService,
│   │   │                             NotificationService, AuditLogger,
│   │   │                             ReportExporter, TicketCodeService
│   │   ├── Policies/                Ticket, Comment, Attachment, Feedback, Article
│   │   ├── Jobs/                    EscalateOverdueTicketsJob, AutoCloseResolvedTicketsJob
│   │   ├── Notifications/           six ticket lifecycle notifications
│   │   └── Providers/               AppServiceProvider (Gate registrations)
│   ├── bootstrap/app.php            middleware aliases, exception rendering, web+api routing
│   ├── config/                      cors.php, sanctum.php (framework defaults elsewhere)
│   ├── database/                    factories/, migrations/ (14), seeders/
│   ├── routes/                      api.php, web.php, console.php (scheduler)
│   └── tests/                       Feature/ + Unit/ suites (85 tests)
├── frontend/                Vue 3 + Vite SPA
│   ├── public/              favicon.svg
│   ├── src/
│   │   ├── api/             http, auth, tickets, admin, catalog, notifications, kb
│   │   ├── assets/          main.css (design tokens + components)
│   │   ├── components/      tickets/* badges, cards, threads, upload; notifications/bell
│   │   ├── composables/     useAuth, useTickets, useNotifications, usePagination
│   │   ├── layouts/         GuestLayout, StaffLayout (shared shell), role wrappers
│   │   ├── router/          index.js, guards.js (auth + role + root redirect)
│   │   ├── stores/          auth, tickets, notifications, kb (Pinia)
│   │   ├── utils/           constants, formatDate, formatFileSize
│   │   └── views/           auth/, student/, technician/, supervisor/,
│   │                        admin/, kb/, NotFoundView
│   └── index.html
├── docs/                    SRS, diagrams, test plan, architecture/, api/
├── ops/                     postgresql config, backup scripts
├── .gitignore
└── README.md
```

## Deliberate deviations from the aspirational tree

- `app/Exceptions/` and a custom `Handler` are not used: Laravel 12 renders
  JSON exceptions through `bootstrap/app.php` (`withExceptions`), which this
  project already customises per exception type.
- `routes/web.php` exists but only serves an API descriptor; the SPA owns all
  HTML routes.
- A `Models/Notification` class is unnecessary — Laravel's notification table
  is managed by the framework and read through `App\Models\User::notifications`.
- `frontend/src/components/common/*` primitives (AppButton, AppInput, …) are
  intentionally not duplicated: the CSS design system (`main.css`) already
  provides `.btn`, `.input`, `.card`, `.alert`, `.badge`, `.table-wrap` used by
  every view.
- `TicketService`/`AssignmentService` exist as described; `WorkflowService`
  remains as the status/reopen facade and delegates assignment.
- Feedback, assignment and "assigned ticket detail" are single-screen flows on
  `TicketDetailView.vue` rather than separate route-per-action views.
