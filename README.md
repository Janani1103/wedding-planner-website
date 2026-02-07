# Wedona

A full-featured wedding planning web application with client and admin dashboards.

## Project structure (includes images)

This folder includes image assets used in the project:

- **`assets/images/`** – About section image (e.g. `OIP.jpeg`) and other site images.
- **`assets/github_img/`** – Final output screenshots for documentation:
  - `landing.jpeg` – Landing page
  - `client-register.jpeg` – Client registration
  - `client-dashbaord.jpeg` – Client dashboard
  - `book-service.jpeg` – Book a service
  - `my bookings.jpeg` – My bookings
  - `login-admin.jpeg` – Admin login
  - `admin-dashbaord.jpeg` – Admin dashboard
  - `admin profile.jpeg` – Admin profile
  - `client management.jpeg` – Client management
  - `Services management.jpeg` – Services management
  - `bookings management.jpeg` – Bookings management
  - `analytics.jpeg` – Reports / analytics

## Setup

1. **XAMPP**: Ensure Apache and MySQL are running.

2. **Database Setup**: Visit once:
   ```
   http://localhost/wedding_planner/config/setup.php
   ```
   This creates the database, tables, default admin, and sample services.

3. **Default Admin Login**:
   - Username: `admin`
   - Password: `admin123`

## Features

### Landing Page
- Hero section with tagline
- About, Services, Contact sections
- Contact form with validation
- Sticky navigation

### Client
- **Registration**: Full name, email, phone, password (letters + numbers, min 6 chars)
- **Login** → Dashboard
- **Dashboard**: Profile overview, My Bookings table
- **Book Service**: Select service, date (future only), guests, special requests
- **Profile**: Update info, change password

### Admin
- **Login** (no registration)
- **Dashboard**: Overview (reports), Clients, Services, Bookings
- **Client Management**: List, delete
- **Service Management**: Add, Edit, Delete
- **Booking Management**: Update status (Pending → Confirmed → Completed)

## Theme
- Dark blue base with soft pink and gold accents
- Times New Roman typography
- Rounded buttons, soft shadows, hover effects

## Final output / Screenshots

Screenshots of the final application are in **`assets/github_img/`**:

| Landing Page | Client Dashboard | Admin Dashboard |
|--------------|-------------------|-----------------|
| ![Landing](assets/github_img/landing.jpeg) | ![Client Dashboard](assets/github_img/client-dashbaord.jpeg) | ![Admin Dashboard](assets/github_img/admin-dashbaord.jpeg) |

| Client Register | Book Service | My Bookings |
|------------------|--------------|-------------|
| ![Client Register](assets/github_img/client-register.jpeg) | ![Book Service](assets/github_img/book-service.jpeg) | ![My Bookings](assets/github_img/my%20bookings.jpeg) |

| Admin Login | Admin Profile | Client Management |
|--------------|---------------|--------------------|
| ![Admin Login](assets/github_img/login-admin.jpeg) | ![Admin Profile](assets/github_img/admin%20profile.jpeg) | ![Client Management](assets/github_img/client%20management.jpeg) |

| Services Management | Bookings Management | Analytics |
|---------------------|---------------------|-----------|
| ![Services](assets/github_img/Services%20management.jpeg) | ![Bookings](assets/github_img/bookings%20management.jpeg) | ![Analytics](assets/github_img/analytics.jpeg) |
