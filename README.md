# Smart Tourism KSA 🇸🇦

A full-stack smart tourism web application for Saudi Arabia. Tourists can discover destinations, plan personalised trips, book group tours, and connect with expert local guides. The platform is fully bilingual (English & Arabic with RTL support) and multi-currency aware.

---

## 📋 Project Overview

**Smart Tourism KSA** connects travellers with Saudi Arabia's heritage, culture, and nature. Three user roles — Admin, Tourist, and Tour Guide — each have a dedicated dashboard with tailored features.

---

## ✨ Features

### 🌐 Public Pages
- **Home** — Hero slider, destination categories, featured places, upcoming events
- **Places** — Browse attractions with category filter (Religious, Cultural, Nature, Adventure, Entertainment)
- **Place Details** — Photo gallery, description, map pin (OpenStreetMap), ratings
- **Trips** — Browse all public group trips
- **Events** — Upcoming tourism events with date, location, and ticket price
- **Gallery** — Photo gallery of destinations
- **About / Contact** — Static info pages

### 👤 Tourist Features
- Register / Login with profile photo
- **Private Trips** — Create, plan, and manage personal itineraries
- **Trip Planning** — AI-assisted recommendations with cost estimation
- **Group Trips** — Browse and book guide-led group trips
- **My Bookings** — View status of all trip bookings (pending / confirmed / cancelled)
- **Request a Guide** — Send personalised guide requests
- **Chat** — Real-time messaging with tour guides
- **Reviews** — Write and manage guide reviews
- **Preferences** — Save travel preferences (category, city, budget, transport, food)
- **Invite Friends** — Invite friends to private trips via email

### 🧭 Tour Guide Features
- Register / Login with experience profile and languages
- **Dashboard** — Overview of requests, trips, and reviews
- **Tour Requests** — Accept or reject incoming tourist requests
- **Group Trips** — Create and manage group trips (with image upload)
- **Bookings** — Approve or reject tourist booking requests
- **Reviews** — View all reviews received from tourists
- **Chat** — Messaging with tourists
- **Profile** — Manage bio, photo, specialisation, and contact info

### ⚙️ Admin Features
- **Dashboard** — System statistics at a glance
- **Manage Tourists** — View and delete tourist accounts
- **Manage Guides** — View and delete guide accounts
- **Manage Places** — Add, edit, delete destinations (with Leaflet map pin)
- **Manage Events** — Add, edit, delete events
- **Manage Trips** — Full admin control of all group trips; view participants
- **Photo Gallery** — Upload and manage gallery photos
- **Reviews** — Remove inappropriate reviews

### 🌍 Internationalisation & Currency
- Full **English / Arabic** switch with RTL layout support
- **Multi-currency** display (SAR, USD, EUR, EGP) with live conversion

---

## 🛠️ Technology Stack

| Component        | Technology                                     |
|------------------|------------------------------------------------|
| Backend          | PHP 8+                                         |
| Database         | MySQL · PDO (prepared statements)              |
| Frontend         | HTML5, CSS3, Vanilla JavaScript                |
| Server           | Apache (XAMPP)                                 |
| Fonts            | Google Fonts — Poppins, Playfair Display, Tajawal (AR) |
| Icons            | Font Awesome 6                                 |
| Maps             | Leaflet.js + OpenStreetMap (no API key needed) |
| Image Processing | PHP GD — auto WebP conversion & resize         |

---

## 📂 Folder Structure

```
saudi-tourism/
│
├── index.php               # Public home page
├── places.php              # Attractions listing
├── place-details.php       # Single place detail view
├── trips.php               # Public group trips listing
├── trip-details.php        # Single trip detail view
├── events.php              # Events listing
├── gallery.php             # Photo gallery
├── about.php               # About page
├── contact.php             # Contact page
├── get_currency_rate.php   # AJAX — return active currency rate
├── set_currency.php        # AJAX — save selected currency to session
│
├── config/
│   └── database.php        # PDO connection (single source of truth)
│
├── includes/
│   ├── functions.php       # All helper functions (auth, i18n, CSRF, uploads, flash)
│   ├── header.php          # Global navbar (responsive, multi-role, currency/lang switchers)
│   └── footer.php          # Global footer
│
├── assets/
│   ├── css/style.css       # Complete responsive stylesheet
│   └── js/main.js          # Client-side JS (slider, nav toggle, etc.)
│
├── lang/
│   ├── en.php              # English translations array
│   ├── ar.php              # Arabic translations array
│   └── switch.php          # Language switcher handler
│
├── auth/
│   ├── login.php           # Login (Admin / Tourist / Guide)
│   ├── signup.php          # Registration (Tourist / Guide tabs)
│   ├── reset-password.php  # Two-step password reset
│   └── logout.php          # Session destroy
│
├── admin/
│   ├── index.php           # Admin dashboard
│   ├── manage-tourists.php
│   ├── manage-guides.php
│   ├── manage-places.php
│   ├── add-place.php       # Add / Edit place (with map pin)
│   ├── manage-events.php
│   ├── add-event.php       # Add / Edit event
│   ├── manage-photos.php   # Upload & manage gallery photos
│   ├── manage-reviews.php  # Delete reviews
│   ├── manage-trips.php    # Admin trip management
│   ├── add-trip.php        # Admin: create group trip
│   ├── edit-trip.php       # Admin: edit group trip
│   ├── trip-participants.php # Admin: view trip participants
│   ├── profile.php         # Admin profile
│   └── update_profile.php  # Admin profile update handler
│
├── tourist/
│   ├── index.php           # Tourist dashboard
│   ├── profile.php         # Profile view & edit
│   ├── update_profile.php  # Profile update handler
│   ├── manage-trips.php    # Private trips list
│   ├── add-trip.php        # Add / Edit private trip
│   ├── trip-plan.php       # Day-by-day trip planner
│   ├── group-trips.php     # Browse group trips
│   ├── guide-profile.php   # Public guide profile (read-only)
│   ├── my-bookings.php     # Booking history & status
│   ├── request-guide.php   # Request a tour guide
│   ├── preferences.php     # View saved preferences
│   ├── add-preference.php  # Add / Edit preferences
│   ├── chat.php            # Chat with guides
│   ├── chat_ajax.php       # Chat AJAX handler
│   ├── review.php          # Write / edit guide review
│   ├── ajax_review.php     # Review AJAX handler
│   ├── my-reviews.php      # View written reviews
│   ├── submit_guide_review.php # Review submit handler
│   └── invite_friend.php   # Invite friend to trip
│
├── guide/
│   ├── index.php           # Guide dashboard
│   ├── profile.php         # Profile view & edit
│   ├── update_profile.php  # Profile update handler
│   ├── requests.php        # Accept / Reject tour requests
│   ├── group-trips.php     # Guide's group trips list
│   ├── add-group-trip.php  # Create / Edit group trip
│   ├── bookings.php        # Approve / Reject bookings
│   ├── reviews.php         # View received reviews
│   └── chat.php            # Chat with tourists
│
├── api/
│   ├── trips.php           # Group trips API endpoint
│   └── private_trip.php   # Private trip API endpoint
│
├── uploads/
│   ├── profiles/           # User profile photos
│   ├── places/             # Place & event images
│   ├── photos/             # Gallery photos
│   ├── trips/              # Group trip images (admin-created)
│   └── trip_images/        # Group trip images (guide-created)
│
└── database/               # All SQL files (developer / DBA use only)
    ├── database.sql             # Full schema + seed data (start here)
    ├── bookings_migration.sql
    ├── currencies_migration.sql
    ├── private_trip_migration.sql
    ├── private_trip_migration_v2.sql
    ├── trips_migration.sql
    ├── trips_status_migration.sql
    ├── trip_members.sql
    ├── run_bookings_migration.php    # One-time runner
    └── run_private_trip_migration.php # One-time runner
```

---

## 🚀 Local Setup

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (Apache + MySQL + PHP 8+)

### Steps

1. **Copy project** to your XAMPP htdocs folder:
   ```
   C:/xampp/htdocs/saudi-tourism/
   ```

2. **Start XAMPP** — enable Apache and MySQL.

3. **Import the database**:
   - Open [phpMyAdmin](http://localhost/phpmyadmin)
   - Create database: `smart_tourism_ksa`
   - Import `database/database.sql`
   - Then import any additional migration files in `database/` that your setup requires (currencies, trips, private trips, etc.)

4. **Configure credentials** (if different from defaults):
   ```php
   // config/database.php
   $DB_HOST = 'localhost';
   $DB_NAME = 'smart_tourism_ksa';
   $DB_USER = 'root';
   $DB_PASS = '';
   ```

5. **Open the app**:
   ```
   http://localhost/saudi-tourism/
   ```

---

## 🔑 Test Accounts

| Role       | Email                    | Password    |
|------------|--------------------------|-------------|
| Admin      | admin@smarttourism.sa    | `admin123`  |
| Tour Guide | mohamed@smarttourism.sa  | `guide123`  |
| Tour Guide | sara@smarttourism.sa     | `guide123`  |
| Tourist    | john@email.com           | `tourist123`|
| Tourist    | naden@email.com          | `tourist123`|

---

## 🗄️ Database Schema

The database contains **15+ tables**:

| Table              | Purpose                                   |
|--------------------|-------------------------------------------|
| `admin`            | Administrator accounts                    |
| `tourist`          | Tourist profiles                          |
| `tourguide`        | Tour guide profiles                       |
| `place`            | Tourist destinations / attractions        |
| `event`            | Tourism events                            |
| `photo`            | Gallery photos linked to places           |
| `privatetrip`      | Tourist's personal trip plans             |
| `tripplan`         | Day-by-day items within private trips     |
| `grouptrip`        | Guide-led group trips                     |
| `bookingtrip`      | Tourist bookings for group trips          |
| `bookings`         | Extended booking table (status tracking)  |
| `requesttour`      | Tourist → guide tour requests             |
| `chat`             | Messages between tourists and guides      |
| `tourguidereview`  | Tourist reviews for guides                |
| `preferences`      | Tourist travel preferences                |
| `currencies`       | Supported currencies & exchange rates     |
| `trip_members`     | Invited friends for private trips         |
| `trips`            | Admin-managed trips (separate from guide trips) |

---

## 👨‍💻 Developer Notes

- **Session / Auth**: `includes/functions.php` — `requireLogin()`, `requireRole($role)`, `isLoggedIn()`
- **CSRF protection**: All state-changing forms use `csrfField()` / `verifyCSRF()`
- **Image uploads**: `uploadFileOptimized()` auto-converts images to WebP at 75% quality, max 1920px
- **Internationalisation**: `t('key')` returns the translation for the active language; `initLang()` runs on every page via `functions.php`
- **Currency conversion**: Stored in `$_SESSION['currency']`; rates fetched from `currencies` DB table; all prices use `class="price" data-price="..."` for JS-side conversion
- **Maps**: Leaflet.js + OpenStreetMap — no API key required

---

## 🎨 Design System

| Token              | Value                         |
|--------------------|-------------------------------|
| Primary Green      | `#1a5c2e`                     |
| Primary Dark       | `#0e3d1c`                     |
| Secondary (Coral)  | `#d4a088`                     |
| Background Sage    | `#e8ede3`                     |
| Typography (EN)    | Poppins + Playfair Display    |
| Typography (AR)    | Tajawal                       |

---

*Smart Tourism KSA — Enhancing tourism in Saudi Arabia through smart technology.*
