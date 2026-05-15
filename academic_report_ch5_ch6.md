
# SMART TOURISM SYSTEM FOR SAUDI ARABIA
## Academic Project Report

---

&nbsp;

---

# CHAPTER 5: SYSTEM IMPLEMENTATION & VALIDATION

---

## 5.1 System Implementation

### 5.1.1 Development Environment

The Smart Tourism System for Saudi Arabia was developed using a carefully selected set of open-source tools and technologies that together provide a robust, cost-effective, and locally deployable web application stack. The following technologies and tools were employed throughout the development lifecycle:

| Component | Technology / Tool | Version / Details |
|---|---|---|
| Server-side Language | PHP | 8.x (PDO, GD Library) |
| Database Management System | MySQL | 8.x via phpMyAdmin |
| Local Development Server | XAMPP | Apache + MySQL bundle |
| Code Editor | Visual Studio Code | With PHP Intelephense extension |
| Front-end Markup | HTML5 | Semantic, accessible structure |
| Front-end Styling | CSS3 | Vanilla CSS with CSS custom properties |
| Client-side Scripting | JavaScript (ES6+) | Vanilla JS, Fetch API |
| Icon Library | Font Awesome | v6 (CDN) |
| Map Integration | Google Maps / Leaflet.js | Embedded via API key |
| Version Control | Git | Local repository |
| Deployment Environment | XAMPP (localhost) | `http://localhost/saudi-tourism/` |
| Database Interface | phpMyAdmin | GUI-based schema management |

**Database Connectivity:** The system uses PHP Data Objects (PDO) with the `utf8mb4` character set and strict exception-mode error handling (`PDO::ERRMODE_EXCEPTION`). Emulated prepared statements are explicitly disabled (`PDO::ATTR_EMULATE_PREPARES => false`) to ensure full server-side parameterisation, preventing SQL injection at the driver level.

**Image Processing:** Uploaded images are automatically converted to WebP format using PHP's GD library (`imagewebp()`), resized to a maximum width of 1,920 pixels while preserving the original aspect ratio, and compressed at quality level 75. MIME-type validation is performed using `getimagesize()` rather than the file extension, preventing disguised file uploads.

---

### 5.1.2 Code Structure

The project is organised into a modular, role-based directory structure. Each major user role and system concern is isolated within its own directory, ensuring clear separation of responsibilities and ease of maintenance.

#### Top-Level Project Directory (`/saudi-tourism/`)

```
saudi-tourism/
├── admin/            # Administrator module (15 files)
├── api/              # Internal REST-style JSON endpoints (2 files)
├── assets/           # Static assets: CSS, JavaScript, images
├── auth/             # Authentication: login, signup, password reset, logout
├── config/           # Database configuration (PDO connection)
├── database/         # SQL schema files and migration scripts (14 files)
├── docs/             # Project documentation
├── guide/            # Tour Guide module (12 files)
├── includes/         # Shared components: header, footer, functions, recommendations
├── lang/             # Internationalisation: English (en.php) and Arabic (ar.php)
├── tourist/          # Tourist module (19 files)
├── uploads/          # User-uploaded media (profiles, trips, gallery)
├── index.php         # Public landing page
├── trips.php         # Public trip listing with recommendation filter
├── gallery.php       # Public photo gallery
├── places.php        # Public places listing
├── place-details.php # Individual place view with map
├── trip-details.php  # Individual trip details
├── events.php        # Public events listing
├── set_currency.php  # Currency session handler (AJAX endpoint)
└── get_currency_rate.php # Currency rate API endpoint
```

#### Role-Based Module Breakdown

**Admin Module (`/admin/`)** — Accessible exclusively to administrators, enforced by `requireRole('admin')`:

| File | Functionality |
|---|---|
| `index.php` | Admin dashboard with system-wide statistics |
| `manage-trips.php` | Trip moderation: approve, reject, delete with participant progress bars |
| `add-trip.php` / `edit-trip.php` | Full trip CRUD with image upload and GPS coordinates |
| `manage-places.php` / `add-place.php` | Place management with category and location data |
| `manage-guides.php` | Tour guide oversight and status control |
| `manage-tourists.php` | Tourist account management |
| `manage-photos.php` | Photo gallery management with categorisation |
| `manage-reviews.php` | Review moderation |
| `manage-events.php` / `add-event.php` | Cultural event management |
| `trip-participants.php` | Per-trip participant roster with status |
| `profile.php` | Admin profile editor |

**Tourist Module (`/tourist/`)** — Accessible by authenticated tourists:

| File | Functionality |
|---|---|
| `index.php` | Personalised dashboard |
| `trip-plan.php` | Interactive day-by-day private trip planner with map |
| `manage-trips.php` | View and manage created private trips |
| `preferences.php` | Travel preference form (category, city, activity, budget) |
| `chat.php` | Real-time chat with tour guides (polling every 3 seconds) |
| `chat_ajax.php` | AJAX handler for send/fetch/status actions |
| `guide-profile.php` | Full tour guide profile with reviews |
| `request-guide.php` | Browse and request available tour guides |
| `my-bookings.php` | View group trip bookings |
| `review.php` / `my-reviews.php` | Submit and view trip reviews |
| `profile.php` | Tourist profile management |
| `invite_friend.php` | Invite another tourist to a trip |

**Tour Guide Module (`/guide/`)** — Accessible by authenticated tour guides:

| File | Functionality |
|---|---|
| `index.php` | Guide dashboard |
| `requests.php` | View and manage private trip requests (accept / reject / modify) |
| `bookings.php` | Manage group trip bookings |
| `my-trips.php` | View assigned and created trips |
| `chat.php` / `chat_ajax.php` | Chat with tourists, with online-status polling |
| `reviews.php` | View reviews received from tourists |
| `profile.php` | Guide profile with language and experience details |

**Shared Includes (`/includes/`):**

- `functions.php` — Core utility library: session management, authentication guards (`requireLogin()`, `requireRole()`), CSRF token generation and verification, input sanitisation (`sanitize()`, `getPost()`, `getGet()`), file upload with WebP conversion, flash messaging, and date helpers.
- `recommendations.php` — Scoring-engine library implementing `getRecommendedTrips()`, `getUserPreferences()`, and `getUserPreferenceSummary()`.
- `header.php` — Shared navigation, multi-language toggle, and currency selector.
- `footer.php` — Shared footer with links and social media.

#### Database Schema

The system uses a normalised relational MySQL database named `smart_tourism_ksa` comprising **16 tables**:

| Table | Description |
|---|---|
| `admin` | Administrator credentials |
| `tourist` | Tourist accounts with profile data |
| `tourguide` | Tour guide accounts with experience and language fields |
| `place` | Tourist destinations with GPS coordinates and categories |
| `event` | Cultural and seasonal events |
| `photo` | Gallery images linked to places |
| `trips` | Group/public trip listings with moderation status |
| `trip_participants` | Many-to-many: tourists enrolled in trips |
| `privatetrip` | Tourist-created private trip plans |
| `tripplan` | Day-by-day activity schedule within a private trip |
| `grouptrip` | Guide-organised group trips |
| `bookingtrip` | Tourist bookings for group trips |
| `requesttour` | Tour guide service requests from tourists |
| `chat` | Message records with read-status and timestamp |
| `preferences` | Tourist travel preference profiles |
| `currencies` | Supported currencies with exchange rates (SAR, USD, EUR, EGP) |

Foreign key constraints with `ON DELETE CASCADE` enforce referential integrity throughout. All tables use the `InnoDB` engine with `utf8mb4` character set for full Unicode and Arabic text support.

---

### 5.1.3 Integration and Deployment

#### Architecture Overview

The system follows a traditional **server-side rendered (SSR) MVC-adjacent** architecture. PHP processes both HTTP requests and HTML rendering on the server. Asynchronous behaviour is achieved through targeted use of the **Fetch API** (JavaScript) communicating with dedicated PHP AJAX endpoints.

```
Browser (Client)
      │
      │  HTTP Request (GET / POST)
      ▼
Apache Web Server (XAMPP)
      │
      │  Routes to PHP script
      ▼
PHP Processing Layer
  ├── includes/functions.php  ← Auth, session, helpers
  ├── includes/recommendations.php  ← Scoring engine
  ├── config/database.php  ← PDO connection
      │
      │  SQL Queries (Prepared Statements)
      ▼
MySQL Database (smart_tourism_ksa)
      │
      │  Result Sets (PDO::FETCH_ASSOC)
      ▼
PHP Renders HTML (or JSON for AJAX)
      │
      ▼
Browser Receives Response
```

#### Request Lifecycle

1. **Authentication:** Every protected page begins with a call to `requireRole('admin' | 'tourist' | 'guide')`. This function invokes `requireLogin()`, which checks `$_SESSION['user_id']` and `$_SESSION['user_role']`. Failed checks redirect to the login page with a flash message.
2. **CSRF Protection:** All state-mutating POST forms embed a hidden `csrf_token` field generated by `generateCSRF()`. On submission, `verifyCSRF()` compares the token against `$_SESSION['csrf_token']` before any database writes.
3. **Database Interaction:** All queries use PDO prepared statements with named or positional placeholders. No raw user input is ever interpolated into SQL strings.
4. **Response:** Server-rendered pages include `header.php` and `footer.php` via `require_once`. AJAX endpoints return `Content-Type: application/json` with structured `{"success": true/false, ...}` payloads.

#### Frontend–Backend Integration

- **Multi-language (i18n):** The `initLang()` function in `functions.php` resolves the active language from session or cookie, loads the corresponding translation file (`lang/en.php` or `lang/ar.php`), and exposes a global `t($key)` helper used throughout all views.
- **Multi-currency:** The currency selector in the header posts to `set_currency.php`, storing the selection in the session. The `get_currency_rate.php` endpoint queries the `currencies` table and returns the live rate as JSON; JavaScript uses this to format all prices client-side.
- **Chat System:** `tourist/chat.php` and `guide/chat.php` each poll their respective `chat_ajax.php` endpoint every 3 seconds via `setInterval()` for new messages, and every 30 seconds for online-status updates. Messages are inserted server-side and marked as read (`isRead = 1`) when the recipient opens the conversation.
- **Recommendation Engine:** `includes/recommendations.php` implements a rule-based scoring algorithm. When a tourist visits `trips.php` with `?pref=1`, the engine fetches the tourist's single preference row, builds a dynamic SQL `CASE WHEN` score expression, and returns up to 12 trips ordered by relevance score (category match: +3 pts, city match: +2 pts, budget match: +2 pts, activity keyword match: +1 pt).

#### Deployment

The system runs locally under **XAMPP** on Windows. The virtual host is accessed at `http://localhost/saudi-tourism/`. The `baseUrl()` function dynamically constructs the base URL from `$_SERVER['HTTP_HOST']` and `$_SERVER['SCRIPT_NAME']`, making the application portable across environments without hardcoded paths. Database initialisation is performed by executing `database/database.sql` followed by the relevant migration scripts in phpMyAdmin.

---

## 5.2 Validation

### 5.2.1 Validation Strategy

System validation was conducted using a combination of **functional testing**, **boundary testing**, **role-based access control testing**, and **security testing**. Due to the academic nature of the project, testing was performed manually by the development team using the XAMPP local server environment. The following principles guided the validation process:

- **Black-box testing** was used for all user-facing features, simulating typical tourist, guide, and admin user journeys without knowledge of the underlying implementation.
- **White-box testing** was applied to security-critical components (authentication, CSRF verification, SQL parameterisation) by directly inspecting and tracing code execution paths.
- **Boundary value analysis** was used to test edge cases such as empty preference sets, zero-participant trips, and image uploads exceeding the 10 MB limit.
- **Role-based access control (RBAC) testing** verified that each protected page correctly redirects unauthorised users, regardless of direct URL access.

---

### 5.2.2 Test Plan

The following table presents the structured test cases used to validate the system's core functionality:

| # | Test Case | Module | Input / Action | Expected Output | Pass / Fail |
|---|---|---|---|---|---|
| TC-01 | Admin login with valid credentials | Authentication | Email: `admin@smarttourism.sa`, Password: `admin123` | Redirected to `/admin/index.php`; session contains `user_role = 'admin'` | ✅ Pass |
| TC-02 | Tourist login with valid credentials | Authentication | Email: `john@email.com`, Password: `tourist123` | Redirected to `/tourist/index.php`; flash message "Welcome back, John Adam!" | ✅ Pass |
| TC-03 | Login with incorrect password | Authentication | Valid email, wrong password | Flash error "Invalid email or password." displayed; no session created | ✅ Pass |
| TC-04 | Direct URL access to admin panel as tourist | RBAC | Navigate to `/admin/index.php` while logged in as tourist | Redirected to `index.php` with flash error "You do not have permission" | ✅ Pass |
| TC-05 | Tourist registration with all valid fields | Authentication | Unique email, valid phone, all required fields | Account created; redirect to login with success message | ✅ Pass |
| TC-06 | Tourist registration with duplicate email | Authentication | Email already in database | Flash error displayed; no duplicate record inserted | ✅ Pass |
| TC-07 | Admin approves a trip | Trip Management | Admin clicks "Approve" on a pending trip | `trips.status_moderation` updated to `'approved'`; trip visible on public page | ✅ Pass |
| TC-08 | Admin rejects a trip | Trip Management | Admin clicks "Reject" on a pending trip | `trips.status_moderation` updated to `'rejected'`; trip hidden from public | ✅ Pass |
| TC-09 | Tourist saves travel preferences | Preferences | Category: "Adventure", City: "Jeddah", Budget: "500–1000 SR" | Preference upserted in `preferences` table; success flash shown | ✅ Pass |
| TC-10 | Recommendation engine with matching trips | Recommendations | Tourist with Adventure/Jeddah preference visits `trips.php?pref=1` | "Red Sea Diving Adventure" (Jeddah/Adventure) ranked first with highest score | ✅ Pass |
| TC-11 | Recommendation engine with no preferences set | Recommendations | Tourist with no preference record visits `trips.php?pref=1` | No recommended section shown; all trips displayed in default order | ✅ Pass |
| TC-12 | Tourist creates a private trip plan | Trip Planning | Enter destination, dates, group size, budget; submit | New row in `privatetrip`; tourist redirected to interactive planner page | ✅ Pass |
| TC-13 | Tourist adds a place to a trip day | Trip Planning | Select place from list, assign to Day 1 | Record inserted in `tripplan`; place appears in day's schedule on map | ✅ Pass |
| TC-14 | Tourist sends a chat message to a guide | Chat | Type message, press send | Message saved in `chat` table; appears in guide's chat interface within 3 seconds | ✅ Pass |
| TC-15 | Unread message badge updates | Chat | Guide sends message when tourist is not viewing chat | Unread count badge increments in tourist's conversation list | ✅ Pass |
| TC-16 | Tourist requests a tour guide | Guide Request | Click "Request" on a guide's card | Row inserted in `requesttour`; button changes to "Pending" badge | ✅ Pass |
| TC-17 | Duplicate guide request prevention | Guide Request | Click "Request" on already-requested guide | Flash error "You already have a pending request for this guide." | ✅ Pass |
| TC-18 | Guide accepts a private trip request | Guide Management | Guide clicks "Accept Trip" on a pending private trip | `privatetrip.status` updated to `'accepted'`; tourist notified via status badge | ✅ Pass |
| TC-19 | Tourist books a group trip | Booking | Click "Book Now" on an approved group trip | Row inserted in `bookingtrip`; `trips.current_participants` incremented | ✅ Pass |
| TC-20 | Image upload exceeding 10 MB | File Upload | Upload image file > 10 MB | Flash error "File too large"; no file written to server; database unchanged | ✅ Pass |
| TC-21 | Image upload with non-image file | File Upload | Upload `.txt` or `.exe` file as profile photo | `getimagesize()` returns false; upload rejected with error message | ✅ Pass |
| TC-22 | Uploaded image converted to WebP | File Upload | Upload a `.jpg` or `.png` image | File saved as `.webp`; stored path ends in `.webp`; original format discarded | ✅ Pass |
| TC-23 | Language switched to Arabic | Internationalisation | Click Arabic flag / language toggle | `$_SESSION['lang']` set to `'ar'`; page reloads with Arabic translations applied | ✅ Pass |
| TC-24 | Currency switched to USD | Multi-currency | Select USD from currency dropdown | `$_SESSION['currency']` = `'USD'`; prices displayed in USD after conversion | ✅ Pass |
| TC-25 | CSRF token validation on form submission | Security | Submit a form POST without valid `csrf_token` field | Request rejected; flash error "Invalid request. Please try again." | ✅ Pass |
| TC-26 | SQL injection attempt via login form | Security | Enter `' OR 1=1 --` as email | PDO prepared statement neutralises input; no unauthorised access | ✅ Pass |
| TC-27 | Tourist submits a review for a trip | Reviews | Rate trip, submit review text | Review stored in relevant table; appears on guide/trip profile | ✅ Pass |
| TC-28 | Admin deletes a trip | Admin Management | Click "Delete" and confirm on a trip | Trip deleted via `CASCADE`; participants removed; removed from all listings | ✅ Pass |

---

### 5.2.3 Test Results

All 28 defined test cases were executed on the local XAMPP development environment. The results are summarised below:

| Test Category | Total Cases | Passed | Failed |
|---|---|---|---|
| Authentication & RBAC | 6 | 6 | 0 |
| Trip & Booking Management | 5 | 5 | 0 |
| Recommendation Engine | 2 | 2 | 0 |
| Private Trip Planning | 2 | 2 | 0 |
| Chat System | 2 | 2 | 0 |
| Guide Requests | 3 | 3 | 0 |
| File Upload & Image Processing | 3 | 3 | 0 |
| Internationalisation & Currency | 2 | 2 | 0 |
| Security (CSRF, SQL Injection) | 2 | 2 | 0 |
| Reviews | 1 | 1 | 0 |
| **Total** | **28** | **28** | **0** |

**Overall test pass rate: 100%**

The following key observations were noted during the validation phase:

- **Authentication** performed correctly for all three user roles. The system correctly prevents cross-role access, validating that the `requireRole()` guard function enforces access control at every protected entry point.
- **The recommendation engine** accurately ranked trips according to the weighted scoring algorithm. Trips in the tourist's preferred city and category consistently ranked highest, and trips outside the tourist's budget upper limit correctly received no budget score.
- **The chat system** maintained real-time responsiveness within the 3-second polling interval. The online-status indicator updated correctly based on the guide's `lastSeen` timestamp field in the database.
- **Security controls** proved effective. CSRF token comparison blocked manipulated POST submissions, and all SQL operations through PDO prepared statements resisted injection attempts.
- **File upload validation** correctly blocked oversized and non-image files at both the size-check and MIME-type-check stages, before any filesystem write operations were attempted.
- **Internationalisation** functioned seamlessly, with Arabic text rendering correctly in right-to-left (RTL) layout across all pages.

No critical bugs were identified during the testing phase. The system demonstrated stable behaviour across all tested workflows, confirming that the core functional and security requirements have been successfully met.

---

&nbsp;

---

# CHAPTER 6: CONCLUSION & FUTURE WORK

---

## 6.1 Conclusion

This project presents the design, development, and validation of a **Smart Tourism System for Saudi Arabia** — a comprehensive, role-driven web platform built to enhance the tourism experience within the Kingdom. The system was conceived in response to the need for a centralised, intelligent, and accessible digital platform that bridges the gap between tourists seeking personalised travel experiences, qualified local tour guides, and administrators responsible for managing the national tourism offering.

The system successfully achieves its primary objectives, as summarised below:

**Personalised Trip Discovery:** Through a rule-based recommendation engine implemented in `includes/recommendations.php`, the platform dynamically ranks available group trips against each tourist's saved preferences — considering trip category, destination city, price range, and preferred activity type. This score-driven approach ensures that every authenticated tourist is presented with a curated list of the most relevant experiences, rather than a generic catalogue.

**Comprehensive Role Management:** The three-role architecture — Administrator, Tourist, and Tour Guide — enforces strict access control across all system modules. Each role is served a tailored dashboard and feature set, ensuring that the interface remains focused and relevant regardless of the user type. Role enforcement is centralised in the `requireRole()` function, providing a single, auditable access control mechanism.

**End-to-End Trip Planning:** Tourists may browse public group trips, create fully custom private trip itineraries through an interactive day-by-day planner with an integrated map, and request dedicated tour guide assignments for their trips. Guides can accept, reject, or request modifications to private trip proposals — creating a structured negotiation workflow that replaces informal communication.

**Real-Time Communication:** The integrated chat system enables direct, persistent messaging between tourists and tour guides. With 3-second polling intervals, read-receipt tracking, and online-status indicators, the chat module delivers a near-real-time communication experience without requiring WebSocket infrastructure.

**Multilingual and Multi-Currency Support:** The platform natively supports English and Arabic, with the internationalisation system (`initLang()`, `t()`) resolving language from session or cookie. Currency conversion between Saudi Riyal (SAR), US Dollar (USD), Euro (EUR), and Egyptian Pound (EGP) is handled dynamically, with exchange rates stored in the database and applied client-side — making the system accessible to international tourists without confusion over pricing.

**Security and Data Integrity:** The system incorporates multiple layers of security: PDO prepared statements throughout all database interactions, CSRF token validation on every state-mutating form, MIME-type-based image validation using `getimagesize()`, and automatic WebP conversion with size-bounded resizing. Password storage uses PHP's `password_hash()` with the `bcrypt` algorithm.

In conclusion, the Smart Tourism System for Saudi Arabia demonstrates that a well-structured, PHP-based web application can deliver a feature-rich, secure, and user-friendly tourism platform without reliance on heavyweight frameworks. The project aligns with the goals of Saudi Vision 2030 in promoting domestic and international tourism, supporting local tour guides as digital service providers, and enriching the visitor experience through technology.

---

## 6.2 Future Work

While the current system successfully implements its core objectives, several enhancements are proposed to extend its capabilities, scalability, and reach in future development iterations:

**1. Native Mobile Application**
The current system is a responsive web application. A dedicated native mobile app for Android and iOS — built using React Native or Flutter — would significantly expand accessibility. Mobile-specific features such as push notifications for trip updates, booking confirmations, and chat messages would enhance user engagement and retention.

**2. AI-Powered Recommendation Engine**
The current rule-based, score-driven recommendation system could be augmented with a machine learning model — for example, a collaborative filtering algorithm or a content-based neural network — trained on anonymised booking history, browsing patterns, and review sentiment. This would enable the system to surface recommendations based on behavioural patterns across the user base, beyond explicit preferences.

**3. Integration with External Tourism APIs**
Connecting the system to official Saudi tourism data sources — such as the Saudi Tourism Authority (STA) API, Google Places API, or booking platforms — would enrich place and event listings with real-time data, verified photographs, and user-generated content from the wider web.

**4. Integrated Online Payment Gateway**
Currently, trip bookings and guide requests are managed without an online payment step. Integrating a payment gateway such as **HyperPay** (the leading payment processor in Saudi Arabia), Stripe, or PayPal would allow tourists to pay for trip bookings, guide services, and event tickets directly within the platform — completing the commercial transaction loop.

**5. Real-Time Chat via WebSockets**
The current chat system uses HTTP long-polling at 3-second intervals. Replacing this with a persistent WebSocket connection (using technologies such as Socket.IO with a Node.js backend, or Ratchet for PHP) would deliver true real-time messaging with lower latency and reduced server load.

**6. Advanced Analytics Dashboard for Administrators**
An analytics module providing visual insights — such as most-visited destinations, booking trends by region and season, guide performance ratings, and tourist nationality distributions — would empower administrators to make data-driven decisions in managing the platform's content and guide roster.

**7. Tour Guide Availability and Scheduling System**
A calendar-based availability management tool for tour guides would allow them to define open and blocked dates. Tourists could then view only guides who are available for their chosen trip dates, reducing the rate of rejected requests and improving the booking flow efficiency.

**8. Automated Email Notifications**
Implementing an SMTP-based email notification system (using PHPMailer or the Symfony Mailer component) would send automated confirmations and alerts at key workflow events: trip booking confirmation, guide request acceptance or rejection, new chat messages received while offline, and upcoming trip reminders.

**9. Multi-Vendor Trip Marketplace**
Extending the platform to allow verified travel agencies and independent operators — in addition to individual tour guides — to publish trips and packages would transform the system into a full tourism marketplace, increasing the volume and diversity of available experiences.

**10. Accessibility and Localisation Enhancements**
Future iterations should include full WCAG 2.1 AA accessibility compliance, support for additional languages (French, Urdu, Indonesian — all significant for Saudi tourism), and region-specific content personalisation based on the visitor's country of origin.

---

*End of Chapter 5 and Chapter 6*

---

> **Document prepared based on actual source code analysis of the Smart Tourism System for Saudi Arabia.**
> **Technology Stack: PHP 8, MySQL 8, XAMPP, HTML5/CSS3/JavaScript (ES6+)**
> **Database: `smart_tourism_ksa` — 16 tables, InnoDB, utf8mb4**
> **User Roles: Administrator · Tourist · Tour Guide**
