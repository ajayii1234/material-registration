# Material Registration — EuroMega Atlantic Nigeria Limited

A Laravel 12 web application for preparing, approving and registering new material
master data. A preparer fills one Material Registration Form; it then passes through
two approvals, and IT finally registers the material in SAP by recording the
Material ID and SAP code.

Brand colour: `#12854c` (EuroMega green).

- **Full guide:** [`docs/documentation.pdf`](docs/documentation.pdf) (source: [`docs/documentation.html`](docs/documentation.html))
- **ERD:** [`docs/erd.png`](docs/erd.png) (source: [`docs/erd.html`](docs/erd.html))

---

## 1. Roles and workflow

| Role key | Label | What the account can do |
| --- | --- | --- |
| `preparer` | Preparer | Create material forms, track their status, correct and resubmit returned forms |
| `approver1` | Approver 1 | Give the first approval or return the form for correction |
| `approver2` | Approver 2 | Give the second approval or return the form for correction |
| `it` | IT | Register approved materials in SAP and manage accounts |

An account holds **one or more roles** (stored as a `roles` JSON array). Giving one
account both approver roles lets that person give the first **and** the second
approval. The legacy single `role` column mirrors the first role in the list.

Workflow:

```
Preparer submits
      │
      ▼
Awaiting first approval  ──reject──►  Returned for correction ──resubmit──┐
      │ first approval                                                    │
      ▼                                                                   │
Awaiting second approval ──reject──►  Returned for correction ────────────┘
      │ second approval
      ▼
Approved — awaiting SAP registration
      │ IT enters Material ID + SAP code
      ▼
Registered in SAP
```

Statuses: `pending`, `approved`, `rejected`, `registered`. Each action is recorded in
`material_request_reviews` and shown as the form's history.

Accounts are created only by IT — there is no public registration. If a session or
CSRF token expires, the user is sent back to the login page with a message instead of
seeing "419 Page Expired".

---

## 2. Requirements

- PHP 8.2+ with `pdo_mysql` (or `pdo_sqlite`)
- Composer 2
- MySQL / MariaDB (the app is configured for MySQL in `.env`)
- A local mail transport for password resets and workflow notifications (SMTP or `log`)

Node/npm are only needed if you rebuild the Vite assets; the app ships plain CSS in
`public/css/app.css` and does not require a build to run.

---

## 3. Installation

```bash
composer install
cp .env.example .env        # if .env does not exist yet
php artisan key:generate
```

Configure the database and mailer in `.env`:

```dotenv
APP_NAME="EuroMega Material Registration"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vendor
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-smtp-user
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS="no-reply@euro-mega.com"
MAIL_FROM_NAME="${APP_NAME}"
```

Then create the schema and the starter accounts:

```bash
php artisan migrate
php artisan db:seed          # optional: creates the four demo accounts below
php artisan serve --host=127.0.0.1 --port=8000
```

Open <http://127.0.0.1:8000/login>.

### Demo accounts (password `password`)

| Email | Role |
| --- | --- |
| `preparer@euromega.com` | Preparer |
| `approver@euromega.com` | Approver 1 |
| `approver2@euromega.com` | Approver 2 |
| `it@euromega.com` | IT |

Change or remove these accounts before going live.

---

## 4. Using the app

### Preparer
1. **New form** → fill the Material Registration Form.
2. Every field is optional, including Material ID (IT enters it during SAP registration).
3. Submit → the form goes to the first approval. Track it under **My material forms**.
4. If a form is returned, open it → **Make corrections** → fix and resubmit; both
   approvals are needed again.

### Approvers
1. **Approvals** lists every form waiting on a stage the account holds.
2. Open a form → **Approve** or **Reject & return to preparer** (a comment is required).
3. **Recently reviewed** keeps forms the account has already acted on.

### IT
1. **SAP registration** lists fully approved forms.
2. Open one, enter the **Material ID** and **SAP code**, confirm — the material is now
   registered and everyone involved is notified.
3. **Users** → **Add user** to create accounts with one or more roles, and **Edit roles**
   to change the roles of an existing account. IT cannot remove the IT role from its own
   account.

### Rules and validation
- `material_id` and `sap_code` are unique across all forms (validation rules; no DB
  unique index, so existing production duplicates are not a problem to migrate).
- The Material ID is entered by IT at registration; it is not required from the preparer.
- Plant, material type, storage location and vendor lists live in
  `app/Support/MaterialFormOptions.php`.
- Departments are set on the account, never on the material form.
- Passwords: minimum 8 characters, with forgot/reset password by e-mail.

---

## 5. E-mail notifications

`app/Support/WorkflowNotifier.php` e-mails the people who act next:

| Event | Recipients |
| --- | --- |
| Form submitted / resubmitted | All accounts holding `approver1` |
| First approval recorded | All accounts holding `approver2` |
| Second approval recorded | All accounts holding `it` |
| Registered in SAP | Preparer, both approvers and all IT accounts |

Mail failures are logged and never undo a saved workflow step. If mail is not
delivered, check `storage/logs/laravel.log`.

---

## 6. Routes

| Method | URI | Name | Access |
| --- | --- | --- | --- |
| GET/POST | `/login` | `login` | Guest |
| POST | `/logout` | `logout` | Signed in |
| GET | `/forgot-password`, `/reset-password/{token}` | `password.*` | Guest |
| GET | `/dashboard` | `dashboard` | Signed in |
| GET | `/requests` | `requests.index` | Signed in (own forms) |
| GET/POST | `/requests/create`, `/requests` | `requests.create/store` | Signed in |
| GET/PUT | `/requests/{id}`, `/requests/{id}/edit` | `requests.show/update` | Owner (edit only when returned) |
| GET | `/approvals` | `approvals.index` | Approver (`approver` middleware) |
| POST | `/approvals/{id}/approve`, `/approvals/{id}/reject` | `approvals.*` | Approver for the current stage |
| GET | `/registration` | `registration.index` | IT (`it` middleware) |
| POST | `/registration/{id}` | `registration.store` | IT |
| GET/POST | `/users`, `/users/create` | `users.index/create/store` | IT |
| GET/PUT | `/users/{id}/edit` | `users.edit/update` | IT |

---

## 7. Project structure

```
app/
  Http/Controllers/       Auth, Dashboard, MaterialRequest, Approval, SapRegistration, UserManagement, PasswordReset
  Http/Middleware/        EnsureUserIsApprover, EnsureUserIsIt
  Models/                 User, MaterialRequest, MaterialRequestReview
  Notifications/          Submitted, AwaitingSecondApproval, AwaitingSap, Registered, ResetPassword
  Support/                MaterialFormOptions, WorkflowNotifier
bootstrap/app.php         Middleware aliases + 419 → login redirect
database/migrations/      users (roles), material_requests, material_request_reviews
docs/                     documentation.html/pdf, erd.html/png
public/css/app.css        Brand theme (green #12854c)
resources/views/          Blade screens
routes/web.php            All routes
tests/Feature/            Workflow, uniqueness, accounts, password reset, notifications
```

### Data model
- `users` — accounts and their `roles` (JSON) / `role` (first role)
- `material_requests` — the form, both approval stamps, SAP registration fields
- `material_request_reviews` — audit history of every submission, approval, rejection
  and registration

See `docs/erd.png` for the full ERD.

---

## 8. Tests

```bash
php artisan test
```

Covers the two-approval workflow, per-role stage enforcement, a single account holding
both approver roles, rejection/resubmission, Material ID and SAP code uniqueness,
optional fields, account management with multiple roles, password reset, notification
recipients and the 419 → login redirect.

---

## 9. Deployment notes

```bash
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

- Point the web server document root at `public/`.
- Set `APP_ENV=production` and `APP_DEBUG=false`.
- The `roles` migration is additive and backfills existing accounts from `role`.
- Serve over HTTPS; sessions use the database driver.
- E-mail delivery depends on a working SMTP account in `.env`.
