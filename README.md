# KIoT Campus Student Help Desk Management System

A three-tier web application for managing student complaints and support tickets at Kotebe University of Education IoT Campus.

## Tech Stack

| Layer    | Technology               |
|----------|--------------------------|
| Backend  | Laravel 12 (PHP 8.3)     |
| Frontend | Vue 3 + Pinia + Vue Router|
| Database | PostgreSQL 19            |
| Auth     | Laravel Sanctum (tokens) |
| Styling  | Custom CSS design system |

## User Roles

| Role       | Access                                     |
|------------|--------------------------------------------|
| Student    | Submit & track tickets, give feedback      |
| Technician | Work on assigned tickets, add comments     |
| Supervisor | Assign tickets, view dashboard & reports   |
| Admin      | Manage users, departments, categories, audit logs |

## Quick Start

### Requirements
- PHP 8.2+, Composer
- Node.js 20+
- PostgreSQL 16+

### Backend

```bash
cd backend
cp .env.example .env
# Fill DB_PASSWORD in .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

### Frontend

```bash
cd frontend
npm install
node node_modules/.bin/vite
```

Open **http://localhost:5173**

## Demo Accounts

| Role       | Email                    | Password      |
|------------|--------------------------|---------------|
| Admin      | admin@kiot.edu.et        | Admin@1234    |
| Supervisor | supervisor@kiot.edu.et   | Sup@1234      |
| Technician | tech@kiot.edu.et         | Tech@1234     |
| Student    | student@kiot.edu.et      | Student@1234  |

## API

Base URL: `http://localhost:8000/api`

| Method | Endpoint                    | Description          |
|--------|-----------------------------|----------------------|
| POST   | /auth/login                 | Login                |
| POST   | /auth/register              | Register             |
| GET    | /tickets                    | List tickets         |
| POST   | /tickets                    | Submit ticket        |
| GET    | /tickets/{code}             | Ticket detail        |
| PATCH  | /tickets/{code}/status      | Update status        |
| POST   | /tickets/{code}/assign      | Assign ticket        |
| POST   | /tickets/{code}/comments    | Add comment          |
| GET    | /reports/summary            | Summary stats        |
| GET    | /admin/users                | Manage users         |

## Project Structure

```
student_help_disk_managment_system/
├── backend/          Laravel 12 API
│   ├── app/
│   │   ├── Http/Controllers/Api/
│   │   ├── Models/
│   │   ├── Services/
│   │   └── Enums/
│   ├── database/
│   │   ├── migrations/   (12 migrations)
│   │   └── seeders/
│   └── routes/api.php
├── frontend/         Vue 3 SPA
│   └── src/
│       ├── api/
│       ├── stores/
│       ├── router/
│       ├── layouts/
│       ├── components/
│       └── views/
└── docs/
```
