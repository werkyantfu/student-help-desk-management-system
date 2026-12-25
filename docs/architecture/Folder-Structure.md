# Folder Structure

Canonical layout of the KIoT Campus Student Help Desk repository.

```
student_help_disk_managment_system/
├── backend/                 Laravel 12 JSON API
│   ├── app/
│   │   ├── Console/Commands/         EscalateOverdueSupportRequestsCommand, AutoCloseSupportRequestsCommand
│   │   ├── Enums/                    Role, SupportRequestStatus, Priority
│   │   ├── Http/
│   │   │   ├── Controllers/Api/      Auth/, SupportRequests/, Admin/, KnowledgeBase/,
│   │   │   │                         CatalogController, NotificationController,
│   │   │   │                         ReportController, base Controller
│   │   │   ├── Middleware/           EnsureActiveUser, EnsureRole
│   │   │   ├── Requests/             Auth/, Admin/, SupportRequests/
│   │   │   └── Resources/            UserResource
│   │   ├── Models/                   User, Department, Category, SupportRequest,
│   │   │                             SupportRequestSequence, SupportRequestComment, Attachment,
│   │   │                             Feedback, KnowledgeBaseArticle, AuditLog
│   │   ├── Services/                 SupportRequestService, AssignmentService,
│   │   │                             WorkflowService, SlaService,
│   │   │                             NotificationService, AuditLogger,
│   │   │                             ReportExporter, SupportRequestCodeService
│   │   ├── Policies/                 SupportRequestPolicy, CommentPolicy, AttachmentPolicy,
│   │   │                             FeedbackPolicy, ArticlePolicy
│   │   ├── Jobs/                     EscalateOverdueSupportRequestsJob, AutoCloseResolvedSupportRequestsJob
│   │   ├── Notifications/            six support request lifecycle notifications
│   │   └── Providers/                AppServiceProvider (Gate registrations)
│   ├── bootstrap/app.php             middleware aliases, exception rendering, web+api routing
│   ├── config/                       cors.php, sanctum.php
│   ├── database/                     factories/, migrations/, seeders/
│   ├── routes/                       api.php, web.php, console.php (scheduler)
│   └── tests/                        Feature/ + Unit/ suites (85 tests)
├── frontend/                Vue 3 + Vite SPA
│   ├── public/              favicon.svg
│   ├── src/
│   │   ├── services/        http.js, auth.service.js, supportRequests.service.js,
│   │   │                    admin.service.js, catalog.service.js,
│   │   │                    notifications.service.js, kb.service.js
│   │   ├── assets/          main.css (design tokens + components)
│   │   ├── components/      SupportRequestCard, SupportRequestBrowser,
│   │   │                    PriorityBreakdownCard, CommentThread, FileUpload,
│   │   │                    NotificationBell, PriorityBadge, SlaTimer, StatusBadge
│   │   ├── composables/     usePagination
│   │   ├── layouts/         AppShell (shared authenticated shell), GuestLayout
│   │   ├── router/          index.js, guards.js (auth + role + legacy redirects)
│   │   ├── stores/          auth, supportRequests, notifications (Pinia)
│   │   ├── utils/           constants, formatDate, formatFileSize, supportRequestMetrics
│   │   └── views/           auth/, student/ (Dashboard, MySupportRequests,
│   │                        CreateSupportRequest, SupportRequestDetail),
│   │                        technician/, staff/, facility-service-manager/,
│   │                        admin/, kb/, NotificationsView, NotFoundView
│   └── index.html
├── docs/                    SRS, diagrams, test plan, architecture/, api/
├── ops/                     PostgreSQL config, backup scripts
├── .gitignore
└── README.md
```

## Notes

- Canonical frontend routes and API paths use `support-requests`; legacy
  `/tickets` API routes and `/my-tickets`, `/tickets/new`, `/tickets/:code`
  frontend routes redirect/alias for backwards compatibility.
- Backend database tables, columns (`tickets`, `ticket_code`, `ticket_id`), and
  historical migration filenames remain unchanged to avoid breaking existing
  PostgreSQL schemas, triggers, and `php artisan migrate` tracking.
- Unused placeholder `JsonResource` stubs, empty `roleRoutes.js`, unused Pinia
  store `kb.js`, pass-through composables (`useAuth`, `useNotifications`,
  `useTickets`), and redundant layout wrappers (`AdminLayout`, `StudentLayout`,
  `TechnicianLayout`, `FacilityServiceManagerLayout`, `AppLayout`) have been
  removed in favor of `AppShell.vue` and direct store imports.
