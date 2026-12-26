# TenantOS

TenantOS: Multi-Tenant B2B SaaS Architecture — Web Development internship project (Infotact Solutions). PHP, MySQL, HTML, CSS, JavaScript.

TenantOS is a multi-tenant B2B SaaS web application that demonstrates how a single platform can serve multiple tenant organisations while keeping each tenant's data isolated and access controlled by role.

> **Note:** The full source code is in `tenantos.zip` in this repository. Download and extract it to run the project locally.

## Features

- Tenant registration
- Role-based login with three roles: Super Admin, Tenant Admin and User
- Tenant data isolation, so each tenant can only access its own data
- Dashboard
- User CRUD (create, read, update and delete users)
- Subscription plans

## Tech Stack

- PHP
- MySQL
- HTML
- CSS
- JavaScript

## How to Run

1. Download `tenantos.zip` from this repository and extract it.
2. Set up the MySQL database as described in the extracted project.
3. From the extracted project folder, start the PHP built-in server:

   ```bash
   php -S localhost:8000
   ```

4. Open http://localhost:8000 in your browser.

## Demo Accounts

| Role | Email | Password |
| --- | --- | --- |
| Super Admin | super@tenantos.local | admin123 |
| Tenant Admin | admin@acme.test | admin123 |
