# thrumble.car-rental — Complete Feature Guide

> **Platform:** Thrumble Vertical ERP Suite (`thrumble.car-rental`)
> **Demo Tenant Profile:** Agra Car Rental Service (307, Prateek Centre, Sanjay Place, Agra 282002)
> **Domain:** Car Rental, Self-Drive Fleet & Chauffeur Mobility Management ERP

---

## 1. Executive Overview

**thrumble.car-rental** is a full-stack Laravel fleet and mobility ERP built under the **Thrumble** product banner for Indian car rental operators, self-drive agencies, chauffeur-driven cab/outstation businesses, and multi-hub travel fleets. It unifies a dark-themed public vehicle showcase with an internal 5-portal operations suite covering reservations, atomic vehicle availability with turnaround buffers, Indian GST pricing (`CGST`/`SGST`/`IGST` with SAC codes), digital handover and return inspections, automated damage/fuel/excess-km settlements, segregated escrow security deposit tracking, PDF rental agreements and tax invoices, and unit-level fleet profitability reporting.

### Ideal Target Business in India
- **Self-Drive Car Rental Companies** needing strict DL/Aadhaar KYC verification, refundable security deposit escrow accounting, and automated fuel/odometer/damage reconciliation.
- **Chauffeur-Driven & Outstation Cab Operators** managing commercial driver rosters, daily attendance, day/night *bata* (allowances), and 5% GST (`SAC 996601`) billing.
- **Multi-Hub Airport & City Fleet Agencies** operating across city offices, railway stations, and airport pickup hubs with branch-wise inventory and convenience fees.
- **Corporate & Luxury Car Hire Providers** offering executive sedans, MUVs, and luxury vehicles with formal GST tax invoices and rental agreements.

### Core Value Proposition
1. **Zero Double-Booking Guarantee:** Temporal overlap checks enforce a mandatory 2-hour turnaround buffer between bookings and block vehicles scheduled for maintenance.
2. **Segregated Escrow Deposit Accounting:** Self-drive security deposits are tracked separately from operating revenue (Chart of Accounts code `2001`), with itemized deductions and refund references.
3. **One-Screen Return Check-In & Settlement:** Captures ending odometer, fuel level (eighths scale), cleaning flag, and multi-item body damage reports to auto-calculate excess km, fuel shortfall, late fees (with 60-minute grace period), deposit deductions, and the final GST Tax Invoice in one atomic transaction.
4. **Role-Tailored Portals:** Dedicated dashboards and sidebar navigation for Super Admin, Fleet Manager, Counter Staff, Chauffeur/Driver, and Customer.

### Codebase Metrics Summary

| Metric | Verified Count / Value | Source |
|---|---|---|
| **Active Functional Modules** | 10 implemented UI/controller modules (+ 3 schema-ready modules) | `app/Http/Controllers/`, `app/Services/`, `database/migrations/` |
| **Eloquent Models** | 41 models | `app/Models/*.php` |
| **Database Tables** | 64 domain tables (+ 5 Laravel cache/queue tables = 69 total) | `database/migrations/` |
| **Registered Routes** | 47 web/internal-API routes (+ `/up` health check) | `routes/web.php`, `bootstrap/app.php` |
| **Seeded Roles / Portals** | 8 RBAC roles defined in DB; 5 active portals & demo logins | `DatabaseSeeder.php`, `DashboardController.php`, `AuthController.php` |
| **Core Stack** | Laravel 12 (`^12.0`), PHP `^8.2`, Blade, Tailwind CSS 3, Alpine.js 3, Chart.js 4, DomPDF 3 | `composer.json`, `package.json` |

---

## 2. Technology Stack & Architecture

### Backend & Core Framework
- **Framework:** Laravel 12 (`laravel/framework: ^12.0`) with PHP `^8.2` (`composer.json`).
- **Architecture Pattern:** Classic MVC + Service Layer (`App\Services\PricingEngineService`, `App\Services\RentalOperationService`, `App\Services\VehicleAvailabilityService`), with `DB::transaction()` wrapping multi-table booking creation, handover, return settlement, and invoice payment recording.
- **PDF Generation:** `barryvdh/laravel-dompdf` (`^3.1`) generating downloadable A4 PDFs for Rental Agreements and GST Tax Invoices.
- **Development & Testing Tooling:** `laravel/tinker` (`^2.9`), `phpunit/phpunit` (`^11.0.1`), `mockery/mockery`, `fakerphp/faker`, `laravel/pail`, `laravel/pint`, `laravel/sail`, `nunomaduro/collision`.
- **Note on Documentation vs. Code:** While `README.md` references Laravel 11 and `app/Enums`/`app/Http/Requests` directories, `composer.json` runs `laravel/framework: ^12.0` and all validation and state logic resides directly inside controllers, models, and services.

### Frontend & UI Stack
- **Templating:** Server-rendered Laravel Blade views (`resources/views/`).
- **Styling:** Tailwind CSS `^3.4.13` with PostCSS (`^8.4.47`), Autoprefixer (`^10.4.20`), and Vite (`^6.0.11` + `laravel-vite-plugin: ^1.2.0`).
- **Interactivity:** Alpine.js `^3.17.5` (`resources/js/app.js`) powering live booking creation wizards, return settlement calculators, public catalog search tabs, and FAQ accordions.
- **Data Visualization:** Chart.js `^4.6.1` (`window.Chart`) rendering live doughnut and bar charts on the Executive Dashboard.
- **Icons & Typography:** Lucide Icons (`unpkg.com/lucide@latest`) and Google Fonts (`Plus Jakarta Sans`, `Space Grotesk` on public storefront; `Inter` inside ERP).

### Authentication, Database & Queues
- **Authentication:** Laravel session-based `auth` middleware (`config/auth.php`, `SESSION_DRIVER=database` in `.env.example`).
- **Database:** Configurable SQLite/MySQL (`DB_CONNECTION=sqlite` in `.env.example`; MySQL/MariaDB recommended for `VehicleAvailabilityService` due to `DATE_ADD` SQL syntax).
- **Queue & Cache:** Database-backed (`QUEUE_CONNECTION=database`, `CACHE_STORE=database`) with `cache`, `cache_locks`, `jobs`, `job_batches`, and `failed_jobs` migrations present.
- **Exports:** No Excel/CSV package (e.g., `maatwebsite/excel`) or barcode package is installed; document output is via DomPDF (`barryvdh/laravel-dompdf`).

---

## 3. User Roles & Access Control

### RBAC Data Model & Seeded Roles
The schema defines `roles`, `permissions`, and `role_permissions` pivot tables, and `App\Models\User` exposes helper methods `isSuperAdmin()`, `isCompanyAdmin()`, `isFleetManager()`, `isCounterStaff()`, `isDriver()`, `isCustomer()`, `hasRole(string ...$roles)`, and `hasPermission(string $permissionName)`.

`DatabaseSeeder` seeds **8 roles** and **32 granular permissions** (`view`, `create`, `edit`, `delete` across 8 modules: `fleet`, `booking`, `operations`, `customer`, `driver`, `finance`, `maintenance`, `reports`), assigning all 32 permissions to `super_admin` and `company_admin`:

| Role Slug | Role Label | Demo Account (`AuthController::quickLogin`) | Active Portal / View |
|---|---|---|---|
| `super_admin` | Super Administrator | `admin@agracarrental.in` / `password123` | Executive Owner Dashboard (`dashboard/index.blade.php`) |
| `company_admin` | Company Admin | *(No dedicated quick-login)* | Falls through to Executive Owner Dashboard |
| `branch_manager` | Branch Manager | *(No dedicated quick-login)* | Falls through to Executive Owner Dashboard |
| `fleet_manager` | Fleet & Operations Manager | `fleet@agracarrental.in` / `password123` | Fleet Management & Maintenance Command (`dashboard/fleet.blade.php`) |
| `counter_staff` | Counter / Dispatch Staff | `staff@agracarrental.in` / `password123` | Rental Counter & Dispatch Desk (`dashboard/counter.blade.php`) |
| `accountant` | Finance & Accountant | *(No dedicated quick-login)* | Falls through to Executive Owner Dashboard |
| `driver` | Chauffeur / Driver | `driver@agracarrental.in` / `password123` | Chauffeur Duty & Trip Portal (`dashboard/driver.blade.php`) |
| `customer` | Customer / Booker | `customer@agracarrental.in` / `password123` | Customer Self-Service Portal (`dashboard/customer.blade.php`) |

### Portal & Navigation Segregation
`DashboardController::index()` dispatches the user to one of 5 role-specific dashboards, and `resources/views/layouts/app.blade.php` dynamically filters the sidebar menu:
- **Driver Portal:** Restricted to *My Duty Portal*, *Assigned Duty Slips*, and *Browse Public Fleet* (hides New Booking CTA, Fleet Registry, Customers, Finance, and Reports).
- **Customer Portal:** Restricted to *My Customer Portal*, *My Bookings*, *Book a New Vehicle* (public catalog), and *My Tax Invoices*.
- **Fleet Manager:** Accesses *Fleet Registry*, *Fleet Schedule*, *Fleet Utilization*, and *Vehicle Costing & ROI* (hides General Ledger and financial tabs).
- **Counter Staff:** Accesses *Bookings & Checkouts*, *New Reservation*, *Customer CRM & DL*, and *Fleet Schedule*.
- **Super Admin / Company Admin:** Unlocks full navigation across Bookings, Fleet Registry, Fleet Schedule, Chauffeur Roster, Customer CRM & DL, GST Tax Invoices, Escrow Deposits, General Ledger, Vehicle Costing & ROI, and Fleet Utilization.

> **Security Note:** Currently, `routes/web.php` wraps internal routes solely in `['auth']` middleware without route-level role/permission middleware or Laravel Policies (`app/Policies/` does not exist). Access segregation is enforced at the dashboard/navigation UI layer rather than HTTP controller authorization gates.

---

## 4. Detailed Module-by-Module Feature Breakdown

### 4.1 Public Fleet Showcase & Storefront (`PublicCatalogController`)
- **Dark-Luxury Storefront (`GET /`):** Displays active vehicle categories, rental types, rental packages, pickup locations, and `available` vehicles sorted by `daily_rental_price` ascending.
- **Interactive Search & Filtering:**
  - Alpine.js mode switcher tabs (`Self-Drive`, `Chauffeur Driven`, `Airport Curbside Transfer`).
  - Live URL query filtering on `#fleet` by `category_id`, `transmission` (`automatic` / `manual`), and `fuel_type` (with one-click filter reset).
  - Promotional banner highlighting coupon code `DRIVE15`, why-choose-us cards, 4-step workflow guide, 3 package cards (*Daily Self-Drive*, *Outstation Chauffeur*, *Airport Express Pickup*), customer testimonials, and interactive Alpine.js FAQ accordion.
- **Vehicle Detail Page (`GET /vehicle/{vehicle}`):**
  - Displays vehicle photography (`Vehicle::getImageUrlAttribute()` resolves uploaded `VehiclePhoto` records or model/category-matched fallback imagery), registration plate, branch hub, color, manufacture year, seating/luggage capacity, fuel type, transmission, and JSON `features` badges.
  - Shows daily tariff, free km/day, excess km rate, refundable escrow deposit, policy inclusions (Zero-Dep Insurance, Digital KYC, FASTag, 18% GST SAC `997311`), and Sign-In to Reserve CTA.

### 4.2 Fleet Registry, Categories & Allocation Calendar (`FleetController`)
- **Vehicle Registry (`GET /fleet`):** Paginated (15/page) fleet directory with status filter tabs (`All`, `available`, `rented`, `maintenance`), optional `category_id` and `branch_id` query scopes, and live search across `registration_number`, `vin_number`, and vehicle model name.
- **Vehicle Onboarding (`GET /fleet/create`, `POST /fleet`):**
  - Captures unique `registration_number`, unique `vin_number`, `branch_id`, `category_id`, `model_id`, `color`, `manufacture_year` (`2015–2026`), `fuel_type` (`petrol`, `diesel`, `electric`, `cng`, `hybrid`), `transmission` (`manual`, `automatic`), `seating_capacity` (`2–12`), `current_odometer`, `fuel_tank_capacity` (L), `daily_rental_price`, `hourly_rental_price`, and compliance expiry dates (`insurance_expiry_date`, `fitness_expiry_date`, `puc_expiry_date`).
  - Defaults new units to `status = 'available'` and `current_fuel_level = 8.00` (8/8 full tank).
- **Vehicle Profile & Status Lifecycle (`GET /fleet/{vehicle}`, `PUT /fleet/{vehicle}`):**
  - Displays odometer, fuel level (eighths scale), tariff, transmission/fuel specs, insurance expiry badge (highlights expired dates in red), and complete booking history.
  - Inline status update modal transitions vehicles across `available`, `maintenance`, `in_repair`, and `decommissioned`, automatically logging state transitions in `vehicle_status_history` (`old_status`, `new_status`, `user_id`, `reason`).
- **Fleet Schedule & Allocation Calendar (`GET /fleet-calendar`):**
  - Real-time timeline view listing every vehicle's operational readiness (`Available`, `Active On-Trip` with active booking & expected return timestamp, or `Under Scheduled Service` locked out from reservations).

### 4.3 Bookings, Reservations & Temporal Availability Engine (`BookingController`, `VehicleAvailabilityService`)
- **Reservations Directory (`GET /bookings`):** Paginated (15/page) list with status filter tabs (`confirmed`, `allocated`, `active`, `settled`), rental type filtering (`type`), and search by `booking_number`, customer name, or customer phone.
- **Interactive Booking Wizard (`GET /bookings/create`):**
  - 3-step Alpine.js form: (1) Customer & Rental Type selection with DL verification indicator, (2) Pickup/Return DateTime & Hub selection, (3) Category card selector with live vehicle availability dropdown and sticky real-time pricing/deposit summary.
- **Atomic Temporal Availability Engine (`VehicleAvailabilityService`, `POST /api/check-availability`):**
  - Checks `isVehicleAvailable()` and `getAvailableVehicles()` for a requested `category_id`, `pickup_datetime`, `return_datetime`, and optional `branch_id`.
  - Excludes vehicles in `maintenance`, `in_repair`, or `decommissioned` status.
  - Enforces a **2-hour turnaround buffer** (`$bufferHours = 2`) using continuous interval overlap logic (`pickup_datetime < bufferedEnd` AND `DATE_ADD(return_datetime, INTERVAL 2 HOUR) > start`) against `confirmed`, `allocated`, and `active` bookings.
  - Blocks vehicles with `scheduled` or `in_progress` `VehicleMaintenance` records overlapping the booking dates.
- **Booking Creation (`POST /bookings`):**
  - Runs inside `DB::transaction()`, computing an official server-side pricing snapshot via `PricingEngineService` and generating a unique booking reference (`BK-YYYY-XXXXX`).
  - Sets initial status to `allocated` if a specific vehicle is assigned, or `confirmed` if queued for later allocation.
  - **Auto-Escrow Initialization:** If the selected `RentalType` has `is_chauffeur_included = false` and `security_deposit_amount > 0`, automatically creates a `SecurityDeposit` record (`DEP-YYYY-XXXXX`, status `held`, default `upi`).
  - **Auto-Agreement Draft:** Automatically generates an initial `RentalAgreement` (`AGR-YYYY-XXXXX`, `terms_version = '1.0'`, status `active`).
- **Vehicle & Chauffeur Allocation (`POST /bookings/{booking}/allocate`):**
  - Validates availability (with 2-hour buffer, ignoring the current booking ID) via `VehicleAvailabilityService::isVehicleAvailable()`, assigns `assigned_vehicle_id` and optional `assigned_driver_id`, and transitions status to `allocated`.
- **Booking Cancellation (`POST /bookings/{booking}/cancel`):**
  - Requires cancellation `reason`, updates `booking_status` to `cancelled`, appends reason to `notes`, and releases `reserved` vehicles back to `available`.

### 4.4 Dynamic Pricing & Indian GST Engine (`PricingEngineService`, `POST /api/calculate-pricing`)
- **Duration & Slab Logic:**
  - Calculates `totalHours = max(1, start->diffInHours($end))` and `totalDays = ceil($totalHours / 24)`.
  - Supports **Rental Packages** (`RentalPackage`: fixed `base_price` and `included_km`), **Rental Rate Plans** (`RentalRatePlan`: `weekly` billing cycle for `>= 7` days, `hourly` billing cycle for `<= 12` hours, or `daily`), and fallback to `VehicleCategory::base_daily_rate`.
- **Chauffeur Allowance:** Adds `max(1, $totalDays) * ₹400.00` standard day *bata* when `RentalType::is_chauffeur_included` is true.
- **Discounts & Taxable Value:** Applies optional `discount_percent` (`0–100%`) before tax computation (`taxableAmount = max(0, subtotal - discountAmount)`).
- **GST Split:** Reads `RentalType::gst_rate_percent` (seeded at **18%** for Self-Drive under `SAC 997311`, **5%** for Chauffeur/Outstation/Airport under `SAC 996601`).
  - **Intra-state (`isInterstate = false`):** Splits GST equally into `CGST` and `SGST` (e.g., 9% + 9% or 2.5% + 2.5%).
  - **Inter-state (`isInterstate = true`):** Assigns full tax to `IGST` (`CGST = 0`, `SGST = 0`).

### 4.5 Rental Operations: Handover, Return Check-In & Automated Settlement (`RentalOperationController`, `RentalOperationService`)
- **Digital Vehicle Handover / Check-Out (`GET /operations/handover/{booking}`, `POST /operations/handover/{booking}`):**
  - Requires an allocated vehicle (`assigned_vehicle_id`).
  - Captures `odometer_start`, `fuel_level_start` (1/8 to 8/8 tank scale), 5-point mandatory checklist (`cleanliness_interior`, `cleanliness_exterior`, `spare_tyre_present`, `jack_tools_present`, `documents_in_car`), pre-existing scratch/dent baseline notes, and digital signature acknowledgment (`DIGITAL_ACK_<timestamp>`).
  - Transitions `booking_status` to `active`, sets `actual_pickup_datetime`, updates vehicle `status` to `rented` (syncing odometer & fuel level), and marks any assigned chauffeur `status = 'on_trip'`.
- **Vehicle Return / Check-In Inspection (`GET /operations/return/{booking}`, `POST /operations/return/{booking}`):**
  - Guarded to `active` bookings; validates `odometer_end >= odometer_start` and `fuel_level_end` (`0–8`).
  - **Live Alpine.js Settlement Preview & Authoritative Backend Calculation (`RentalOperationService::processReturn()`):**
    - **Excess Km Charge:** `max(0, totalKmDriven - freeKm) * category.excess_km_rate` (default `₹12/km` fallback; category-specific rates `₹11` to `₹40/km`).
    - **Late Return Charge:** Applies a **60-minute grace period** after `return_datetime`; thereafter charges `ceil(diffInMinutes / 60) * category.excess_hour_rate` (default `₹150/hr` fallback; category rates `₹150` to `₹800/hr`).
    - **Fuel Shortfall Charge:** `((max(0, fuelStart - fuelEnd) / 8.0) * fuel_tank_capacity) * ₹105.00/L`.
    - **Cleaning Fee:** Optional `₹500.00` interior deep cleaning surcharge.
    - **Multi-Item Damage Assessment:** Dynamic damage rows capturing `body_location` (`front_bumper`, `rear_bumper`, `left_doors`, `right_doors`, `windshield`, `alloy_wheels`, `interior`), `severity` (`minor`, `moderate`, `major`), `estimated_repair_cost`, and `description`, persisted as `VehicleDamageReport` (`is_customer_liable = true`).
    - **Tax on Additional Charges:** Computes `18%` GST on `totalAdditionalCharges` (`excessKmCharge + lateHourCharge + fuelShortfallCharge + cleaningFee + damageChargeTotal`).
    - **Escrow Deposit Offset & Settlement Record:** Deducts `min(depositHeld, totalAdditionalCharges)` from held deposit, calculates `depositRefund = max(0, depositHeld - totalAdditionalCharges)` and `balancePayable`, creates `RentalSettlement`, updates `SecurityDeposit` (`partially_deducted` or `refunded`), transitions booking to `settled` with `actual_return_datetime`, releases vehicle to `available` (with updated odometer & fuel), and releases assigned chauffeur to `available`.
  - **Automatic GST Tax Invoice Creation:** Immediately generates an `Invoice` (`INV-YYYY-0000id`) with itemized `InvoiceItem` rows for base rental (`RentalType::sac_code`), excess km (`SAC` from rental type, 18%), refueling/cleaning (`SAC 997311`, 18%), and damage recovery (`SAC 998714`, 18%).

### 4.6 Customer CRM & KYC Verification (`CustomerController`)
- **Customer Directory (`GET /customers`):** Paginated (15/page) CRM table showing `customer_code`, `customer_type` (`individual`/`corporate`), contact details, city/state, DL verification badge, and booking count; searchable by name, email, phone, or `customer_code`, and filterable by `status`.
- **Customer Registration (`GET /customers/create`, `POST /customers`):** Captures personal details, address, `id_proof_type` / `id_proof_number` (Aadhaar/Passport/Voter ID), `driving_license_number`, `driving_license_expiry`, and instant `is_dl_verified` verification flag; auto-generates `CUST-XXXXXX`.
- **Customer Profile (`GET /customers/{customer}`):** Displays customer metadata, DL verification status, uploaded `CustomerDocument` records, complete rental history, invoices, and deposits.
- **One-Click DL Verification (`POST /customers/{customer}/verify-dl`):** Marks `is_dl_verified = true` directly from the customer list or CRM profile.

### 4.7 Chauffeur / Driver Roster, Attendance & Batas (`DriverController`)
- **Driver Roster (`GET /drivers`):** Paginated (15/page) chauffeur directory displaying `driver_code`, contact, commercial license & transport badge number, day/night *bata* rates, rating, total trips, and status (`available`, `on_trip`, `on_leave`); searchable by name, phone, `driver_code`, or `license_number`.
- **Driver Registration (`GET /drivers/create`, `POST /drivers`):** Captures branch hub, phone, unique commercial `license_number`, `license_type` (`commercial`, `transport`, `lmv`), `license_expiry_date`, `badge_number`, `daily_bata_rate`, and `night_bata_rate`; auto-generates `DRV-XXXXX`.
- **Driver Profile & Attendance (`GET /drivers/{driver}`, `POST /drivers/{driver}/attendance`):** Shows assigned trip history and provides a modal to log/update daily `DriverAttendance` (`present`, `on_trip`, `leave`, `absent`, `half_day`) with optional `in_time`, `out_time`, and notes (unique per driver & date).
- **Driver Portal (`DashboardController::driverDashboard()`):** Displays commercial badge/license info, rating, today's duty attendance status, total *batas* earned, active trip duty slip with passenger phone & "Complete Trip Return" action, upcoming assigned trips, and `DriverAllowance` payout log.

### 4.8 Billing, GST Tax Invoices, Escrow Deposits & General Ledger (`BillingController`)
- **GST Tax Invoices (`GET /invoices`, `GET /invoices/{invoice}`):**
  - Filterable by `payment_status` (`paid`, `partially_paid`, `unpaid`) and searchable by `invoice_number` or customer name.
  - Invoice detail view shows supplier GSTIN, billed-to customer details, itemized SAC-coded table, CGST/SGST/IGST breakdown, paid/adjusted amounts, balance due, PDF download button, and an inline **Collect Outstanding Payment** form.
- **Payment Recording (`POST /invoices/{invoice}/payment`):**
  - Validates `amount` (`1` to `balance_due`), `payment_method` (`upi`, `card`, `cash`, `bank_transfer`), and `transaction_reference`.
  - Creates a `Payment` record (`PAY-YYYY-XXXXX`, status `successful`) and updates invoice `paid_amount`, `balance_due`, and `payment_status` (`paid` when balance reaches `0`, otherwise `partially_paid`).
- **Escrow Security Deposits (`GET /deposits`, `POST /deposits/{deposit}/refund`):**
  - Displays all deposits (`held`, `partially_deducted`, `refunded`, `forfeited`) with held, deducted, and refunded amounts and an Accounting Rule 12 compliance banner.
  - Refund modal records `refund_reference` (Bank/UPI ref) and notes, computes `deposit_amount - deductions_amount`, marks deposit `refunded` with `refunded_at`, and appends an audit row in `deposit_transactions` (`transaction_type = 'refund'`).
- **Double-Entry General Ledger (`GET /ledger`):**
  - Displays the company's 15 seeded `ChartOfAccount` entries (`1001–1003` Assets, `2001–2003` Liabilities including `2001 Customer Security Deposits Payable (Escrow)` and GST Output Accounts, `3001` Equity, `4001–4004` Revenue, `5001–5004` Expenses) alongside paginated `JournalEntry` postings with debit/credit `JournalEntryLine` details.

### 4.9 Schema-Ready Extended Modules (Migrations & Models Present; UI/Controllers Pending)
The database schema and Eloquent models also define structures for:
- **Preventive Maintenance & Workshop Work Orders:** `vehicle_maintenance`, `maintenance_work_orders`, `VehicleMaintenance`, `MaintenanceWorkOrder` (currently read on `DashboardController::fleetManagerDashboard()` and `VehicleAvailabilityService`, but without create/edit UI).
- **Motor Insurance & Claims:** `insurance_policies`, `insurance_claims`, `InsurancePolicy` (30-day insurance expiry alerts are surfaced on the Fleet Manager Dashboard from `vehicles.insurance_expiry_date`).
- **Corporate B2B Clients & Contracts:** `corporate_clients`, `corporate_contracts` (tables migrated; no models/UI yet).
- **Seasonal Rates & Promotional Coupons:** `seasonal_rates`, `promotional_coupons` (tables migrated; coupon `DRIVE15` is advertised on the public catalog banner, though `PricingEngineService` currently uses `discountPercent` parameter rather than coupon lookup).
- **GPS Telematics & Cost Ledger:** `vehicle_gps_devices`, `vehicle_location_logs`, `vehicle_cost_ledgers`, `VehicleCostLedger`, `TripRecord`, `TripExpense`.

---

## 5. Dashboards, Analytics, Reports & Exports

### Role-Specific Dashboards (`DashboardController`)
1. **Executive / Super Admin Dashboard (`dashboard/index.blade.php`):**
   - **4 KPI Cards:** Total Fleet & Utilization % (`available` vs `in service`), Active Bookings (`confirmed`/`allocated`/`active` + today's count + verified customers), Escrow Deposits Held (`₹`, status `held`), and Revenue Settled (`paid_amount` sum + pending receivables).
   - **2 Chart.js Visualizations:** *Live Fleet Availability Status* (doughnut chart: Available / On-Rent / In Maintenance) and *Fleet Inventory by Segment* (bar chart by `VehicleCategory`).
   - **Recent Booking Reservations Table:** Quick action links (`Handover →`, `Return & Inspect →`, `View Details`).
2. **Fleet Manager Dashboard (`dashboard/fleet.blade.php`):**
   - 4 fleet KPIs (Total Inventory & Utilization %, Available, Currently On-Rent, Maintenance & Service), **Upcoming Insurance Expirations (Next 30 Days)** alert panel, **Active Workshop Work Orders** panel (`scheduled`/`in_progress`), and recent fleet inventory table.
3. **Counter Staff Dispatch Dashboard (`dashboard/counter.blade.php`):**
   - 4 operational queue cards (*Today's Scheduled Pickups*, *Today's Expected Returns*, *Unallocated Reservations*, *Overdue Returns*) plus actionable *Today's Checkouts* (`Handover →` / `Allocate Car`) and *Expected Returns Due Today* (`Inspect Return →`) panels.
4. **Chauffeur Duty Portal (`dashboard/driver.blade.php`):**
   - Driver identity & license badge card, today's attendance status, total *batas* earned (`₹`), highlighted active trip duty slip, upcoming assignments, and allowance payout history.
5. **Customer Self-Service Portal (`dashboard/customer.blade.php`):**
   - DL verification badge, loyalty points, active on-rent vehicle card (with escrow deposit status & Rental Agreement PDF download), upcoming reservations, and tax invoices with PDF download links.

### Dedicated Analytics Reports (`ReportController`)
- **Vehicle Unit Economics & Profitability (`GET /reports/profitability`, `reports/profitability.blade.php`):**
  - Lists every vehicle with plate number, model, category, total trips (`bookings_count`), rental revenue (`Invoice::paid_amount` sum), maintenance & operating expenses, net contribution (`₹`), and ROI profit margin percentage (`netProfit / revenue * 100`).
  - *Implementation Note:* Maintenance cost currently estimates `completed maintenanceRecords count * ₹4,500` plus a fixed `₹12,000` annual baseline for fuel/insurance rather than summing `MaintenanceWorkOrder` or `VehicleCostLedger` rows.
- **Fleet Utilization & Capacity Analytics (`GET /reports/utilization`, `reports/utilization.blade.php`):**
  - Per-category breakdown cards showing stacked progress bars (`On-Rent`, `Available`, `Maintenance`) and unit counts.

### Downloadable PDF Exports (`RentalOperationController` via `barryvdh/laravel-dompdf`)
1. **Rental Agreement PDF (`GET /operations/agreement/{booking}/pdf`, `pdf/rental_agreement.blade.php`):**
   - Downloads `Rental_Agreement_{booking_number}.pdf` containing company header & GSTIN, renter KYC & DL details, vehicle & pickup/return hub schedule, complimentary km allowance, excess km rate, escrow deposit held, 4-clause legal undertaking (authorized driver, expressway 100 km/h & highway 80 km/h speed limits & e-challan liability, damage/deposit forfeiture, 60-minute late return policy), and dual signature blocks.
2. **GST Tax Invoice PDF (`GET /operations/invoice/{invoice}/pdf`, `pdf/tax_invoice.blade.php`):**
   - Downloads `Tax_Invoice_{invoice_number}.pdf` compliant with Section 31 of the CGST Act, 2017 — includes supplier GSTIN/PAN, Place of Supply, customer details & customer GSTIN, booking/vehicle reference, SAC-coded line items, Taxable Value, CGST (9%), SGST (9%), Total Invoice Amount, Paid/Deposit Adjusted, and Balance Payable.

---

## 6. Indian Business & Compliance Features

All Indian localization and regulatory features verified in code:
- **INR (`₹`) Currency & `en-IN` Number Formatting:** Company default `currency = 'INR'`, `currency_symbol = '₹'`, formatted across Blade views and Alpine.js (`toLocaleString('en-IN')`).
- **Indian GST Tax Architecture & SAC Codes:**
  - `RentalType` distinguishes **Self-Drive (`SAC 997311` — Leasing/rental without operator @ 18% GST)** and **Chauffeur-Driven / Outstation / Airport (`SAC 996601` — Rental with operator @ 5% GST)**.
  - Damage recovery billed under **`SAC 998714` @ 18% GST**.
  - `PricingEngineService` supports intra-state **CGST + SGST** split and inter-state **IGST**, and `pdf/tax_invoice.blade.php` references Section 31 of the **CGST Act, 2017** with Company `GSTIN`, `PAN`, `CIN`, and `Place of Supply`.
- **Indian KYC & Driver Compliance Fields:**
  - Customer KYC supports `aadhaar`, `passport`, `voter_id` (`id_proof_type`/`id_proof_number`), `driving_license_number` (e.g., `MH01 20140028911`), `driving_license_expiry`, and `is_dl_verified` flag.
  - Driver compliance tracks commercial `license_number`, `badge_number` (e.g., `BOM/TR/94821`), `badge_expiry_date`, `police_verification_status`, `medical_fitness_date`, and Indian *bata* (day *bata* & night halt *bata*).
- **Indian Vehicle Compliance & Telemetry Fields:**
  - Tracks Indian vehicle registration plates (e.g., `MH 02 FB 4521`), `vin_number`, `engine_number`, `insurance_expiry_date`, `fitness_expiry_date`, `permit_expiry_date` (All-India Commercial Tourism Permit), `puc_expiry_date` (Pollution Under Control), `is_gps_enabled`, `gps_device_imei`, and standard Indian fuel pricing (`₹105.00/L`) in return shortfall calculations.
- **Indian Payment Methods:** `upi` (UPI / QR Code), `card`, `cash`, `bank_transfer` / `net_banking` (NEFT / RTGS), and `deposit_adjustment` across `payments` and `security_deposits`, with UPI/Bank transaction references (`UPI/REF/...`).
- **Messaging Hooks:** No WhatsApp, SMS, or transactional email notifications are currently wired (`MAIL_MAILER=log` in `.env.example`; `app/Notifications/` and `app/Mail/` do not exist).

---

## 7. Data Model & Core Entities

The schema spans **64 domain tables** across 10 migration files and **41 Eloquent models** in `app/Models/`:

| Domain Group | Core Models (`app/Models/`) | Additional Schema Tables (No Model / Pivot) | Key Relationships |
|---|---|---|---|
| **Organization & RBAC** | `Company`, `Branch`, `User`, `Role`, `Permission`, `SystemSetting` | `role_permissions`, `activity_logs`, `password_reset_tokens`, `sessions` | `Company` hasMany `Branch`, `Vehicle`, `User`; `User` belongsTo `Role`, `Branch`, `Company`; `Role` belongsToMany `Permission` |
| **Customer CRM & KYC** | `Customer`, `CustomerDocument` | `customer_notes` | `Customer` belongsTo `Company`, `User`; hasMany `CustomerDocument`, `Booking`, `Invoice`, `SecurityDeposit` |
| **Fleet & Inventory** | `Vehicle`, `VehicleCategory`, `VehicleBrand`, `VehicleModel`, `PickupLocation`, `VehicleDocument`, `VehiclePhoto` | `vehicle_status_history`, `vehicle_odometer_readings` | `Vehicle` belongsTo `Company`, `Branch`, `VehicleCategory`, `VehicleModel`, `PickupLocation`; hasMany `VehicleDocument`, `VehiclePhoto`, `Booking`, `VehicleMaintenance`, `VehicleCostLedger` |
| **Drivers & Operations** | `Driver`, `DriverAttendance`, `DriverAllowance` | `driver_documents`, `driver_shifts` | `Driver` belongsTo `Company`, `Branch`, `User`; hasMany `DriverAttendance`, `DriverAllowance`, `Booking` |
| **Pricing & Packages** | `RentalType`, `RentalRatePlan`, `RentalPackage` | `seasonal_rates`, `promotional_coupons` | `RentalRatePlan` belongsTo `Company`, `VehicleCategory`, `RentalType`; `RentalPackage` belongsTo `Company`, `VehicleCategory` |
| **Bookings & Lifecycle** | `Booking`, `RentalAgreement`, `VehicleHandover`, `VehicleReturn`, `VehicleDamageReport`, `RentalSettlement`, `TripRecord`, `TripExpense` | `booking_services`, `booking_status_history`, `booking_cancellations`, `booking_extensions`, `vehicle_handover_checklists`, `damage_charges` | `Booking` belongsTo `Customer`, `RentalType`, `VehicleCategory`, `Vehicle`, `Driver`, `PickupLocation`; hasOne `RentalAgreement`, `VehicleHandover`, `VehicleReturn`, `SecurityDeposit`, `RentalSettlement`, `TripRecord`; hasMany `Invoice`, `Payment`, `VehicleDamageReport` |
| **Billing, Escrow & Accounting** | `SecurityDeposit`, `DepositTransaction`, `Invoice`, `InvoiceItem`, `Payment`, `ChartOfAccount`, `JournalEntry`, `JournalEntryLine`, `VehicleCostLedger` | `refunds`, `corporate_clients`, `corporate_contracts` | `Invoice` hasMany `InvoiceItem`, `Payment`; `SecurityDeposit` hasMany `DepositTransaction`; `JournalEntry` hasMany `JournalEntryLine` (belongsTo `ChartOfAccount`) |
| **Maintenance, Insurance & GPS** | `VehicleMaintenance`, `MaintenanceWorkOrder`, `InsurancePolicy` | `insurance_claims`, `vehicle_gps_devices`, `vehicle_location_logs` | `VehicleMaintenance` belongsTo `Vehicle`; `MaintenanceWorkOrder` belongsTo `Vehicle`, `VehicleMaintenance`; `InsurancePolicy` belongsTo `Vehicle` |

---

## 8. APIs, Automation & Integrations

### Internal JSON Endpoints (`routes/web.php`, Session + CSRF Authenticated)
- **`POST /api/check-availability`** (`api.availability` → `BookingController::checkAvailability`): Accepts `category_id`, `pickup_datetime`, `return_datetime`, optional `branch_id`; returns JSON `{ count, vehicles }` from `VehicleAvailabilityService`.
- **`POST /api/calculate-pricing`** (`api.pricing` → `BookingController::calculatePricing`): Accepts `category_id`, `rental_type_id`, `pickup_datetime`, `return_datetime`, optional `package_id`, `discount_percent`; returns itemized pricing, GST (`cgst_amount`, `sgst_amount`, `igst_amount`), SAC code, and security deposit JSON from `PricingEngineService`.
- **Health Endpoint:** `GET /up` configured in `bootstrap/app.php`.
- **Note:** No stateless Sanctum/JWT external REST API routes (`routes/api.php`), inbound webhooks, scheduled Artisan cron jobs (`routes/console.php` only has Laravel's `inspire`), or queued job classes exist.

### Multi-Company & Multi-Branch Capabilities
- All core operational tables (`branches`, `vehicles`, `drivers`, `customers`, `bookings`, `invoices`, `security_deposits`, `chart_of_accounts`) are scoped with `company_id` and `branch_id` foreign keys.
- Seeded with 1 demo company (`Agra Car Rental Service`) and 3 hubs (`AGR-HQ` Sanjay Place, `AGR-TAJ` Taj Ganj, `AGR-CNT` Agra Cantt Railway Station), plus pickup locations with configurable `convenience_fee`.
- Note: Controllers currently filter by explicit `branch_id` query parameters (e.g., `FleetController::index`) rather than applying a global tenant/branch scope automatically on all queries.

---

## 9. Deployment & Hosting Readiness

### Compatibility with Thrumble Managed Hosting
- **Lightweight Runtime:** Pure PHP 8.2+ / Laravel 12 application with zero external microservice dependencies, Redis requirements, or heavy Node background processes. Assets compile cleanly to static bundles via `npm run build` (Vite + Tailwind CSS + Alpine.js + Chart.js).
- **Database Compatibility:** Requires **MySQL 8.0+ / MariaDB 10.4+** in production (as documented in `README.md`) because `VehicleAvailabilityService` uses MySQL's `DATE_ADD(..., INTERVAL ? HOUR)` syntax. Note that `.env.example` ships with `DB_CONNECTION=sqlite` by default, so `.env` should be switched to `mysql` on deployment.
- **Rich Demo Seeders:** `DatabaseSeeder` + `BookingSeeder` populate 8 roles, 32 permissions, 1 company, 3 branches/hubs, 5 demo user accounts, 5 vehicle categories, 6 brands, 7 models, 6 vehicles, 4 rental types, 2 packages, 6 drivers, 16 customers with DL verification records, 15 chart-of-accounts entries, and **60 realistic bookings** across `settled`, `returned`, `active`, `allocated`, `confirmed`, and `cancelled` states.
- **Automated Test Suite:** Includes 7 test files in `tests/Unit/` and `tests/Feature/` (`PricingEngineTest`, `VehicleAvailabilityTest`, `RentalWorkflowTest`, `ChauffeurDrivenWorkflowTest`, `RoleDashboardAccessTest`, plus default `ExampleTest`s) configured in `phpunit.xml` (cannot execute in this raw checkout without `vendor/` installed via `composer install`).

### Implementation Notes & Observed Gaps
1. **Route-Level RBAC Middleware Missing:** While `roles`, `permissions`, and `User::hasPermission()` exist in DB/models, `routes/web.php` only enforces `auth` middleware. Role separation is currently UI/navigation-based.
2. **Demo 1-Click Quick-Login Route:** `GET /quick-login/{role}` in `routes/web.php` allows passwordless login into any of the 5 demo accounts (`admin`, `fleet`, `staff`, `driver`, `customer`) and should be gated to local/demo environments before live production use.
3. **Invoice GST & Advance Payment Assumptions:** `RentalOperationController::generateFinalTaxInvoice()` hardcodes `9% CGST + 9% SGST` on the invoice record regardless of whether the booking was `chauffeur_driven` (5% GST) or inter-state (`IGST`), and assumes `base_rental + tax_amount` was collected upfront as `advance_paid`.
4. **Journal Entry Auto-Posting Not Wired:** `BillingController::ledger()` displays `ChartOfAccount` and `JournalEntry` records, but neither `BillingController::recordPayment()` nor `RentalOperationController::submitReturn()` creates `JournalEntry`/`JournalEntryLine` rows automatically yet.
5. **Missing `fleet.edit` View & `destroy` Method:** `Route::resource('fleet', FleetController::class)` exposes `fleet.edit` and `fleet.destroy`, but `resources/views/fleet/edit.blade.php` and `FleetController::destroy()` are not present (vehicle status updates work via the modal on `fleet/show.blade.php`).
6. **Public Search Console Filters:** On `/`, the hero search form includes `location_id`, `pickup_date`, and `return_date` fields, while `PublicCatalogController::index()` currently filters only by `category_id`, `fuel_type`, and `transmission`.
7. **Schema-Ready Modules Without UI:** Maintenance work orders, insurance policies/claims, corporate clients/contracts, promotional coupons (`DRIVE15`), seasonal rates, trip records/expenses, and GPS logs exist in migrations/models but lack dedicated CRUD screens.
8. **Profitability Report Estimation:** `ReportController::profitability()` estimates expenses using `completed maintenance count * ₹4,500 + ₹12,000` baseline instead of querying `MaintenanceWorkOrder` or `VehicleCostLedger` totals.
