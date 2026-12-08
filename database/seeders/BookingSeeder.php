<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Company;
use App\Models\Branch;
use App\Models\User;
use App\Models\Customer;
use App\Models\CustomerDocument;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\RentalType;
use App\Models\PickupLocation;
use App\Models\Booking;
use App\Models\RentalAgreement;
use App\Models\VehicleHandover;
use App\Models\VehicleReturn;
use App\Models\SecurityDeposit;
use App\Models\RentalSettlement;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Support\CountryProfile;
use Carbon\Carbon;
use Illuminate\Support\Str;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();
        if (!$company) {
            return;
        }

        $seedCountry = CountryProfile::seedCode();
        $domain = CountryProfile::brandDomain();
        $branches = Branch::all()->values();
        $branchT2 = $branches->get(0) ?? Branch::first();
        $branchBandra = $branches->get(1) ?? $branchT2;
        $branchPune = $branches->get(2) ?? $branchT2;

        $adminUser = User::where('role', 'super_admin')->first() ?? User::first();
        $staffUser = User::where('role', 'counter_staff')->first() ?? $adminUser;

        $locations = PickupLocation::all()->all();
        if (empty($locations)) {
            return;
        }

        $catHatchback = VehicleCategory::where('slug', 'hatchback')->first();
        $catSedan = VehicleCategory::where('slug', 'compact-sedan')->first();
        $catCompactSUV = VehicleCategory::where('slug', 'compact-suv')->first();
        $catMUV = VehicleCategory::where('slug', 'premium-muv')->first();
        $catLuxury = VehicleCategory::where('slug', 'luxury-sedan')->first();

        $rtSelfDrive = RentalType::where('code', 'self_drive')->first();
        $rtChauffeur = RentalType::where('code', 'chauffeur_driven')->first();
        $rtOutstation = RentalType::where('code', 'outstation')->first();
        $rtAirport = RentalType::where('code', 'airport_transfer')->first();

        // 1. Create Country-Localized Sample Customers
        $customers = [];
        $existingCust = Customer::first();
        if ($existingCust) {
            $customers[] = $existingCust;
        }

        for ($index = 0; $index < 12; $index++) {
            $personName = CountryProfile::samplePerson($index, $seedCountry);
            $locData = CountryProfile::sampleLocation($index, $seedCountry);
            $slugEmail = Str::slug($personName, '.') . '.' . ($index + 1) . '@' . $domain;
            $dlNumber = $seedCountry . '-DL-' . (2010 + ($index % 9)) . '-' . str_pad((string) (10000 + $index * 137), 5, '0', STR_PAD_LEFT);

            $cust = Customer::firstOrCreate(
                ['email' => $slugEmail],
                [
                    'company_id' => $company->id,
                    'customer_code' => 'CUST-' . str_pad((string) ($index + 2), 4, '0', STR_PAD_LEFT),
                    'customer_type' => $index % 2 === 0 ? 'corporate' : 'individual',
                    'name' => $personName,
                    'phone' => CountryProfile::samplePhone($index, $seedCountry),
                    'gender' => $index % 2 === 0 ? 'Male' : 'Female',
                    'date_of_birth' => Carbon::now()->subYears(26 + ($index % 15))->subDays($index * 17)->toDateString(),
                    'address' => $locData['street'],
                    'city' => $locData['city'],
                    'state' => $locData['state'],
                    'postal_code' => $locData['postal_code'],
                    'country' => $locData['country'],
                    'id_proof_type' => $seedCountry === 'IN' ? 'aadhaar' : 'national_id',
                    'id_proof_number' => 'ID-' . $seedCountry . '-' . (4000 + $index * 111) . '-' . (1000 + $index * 73),
                    'driving_license_number' => $dlNumber,
                    'driving_license_expiry' => Carbon::now()->addYears(rand(2, 6)),
                    'is_dl_verified' => true,
                    'status' => 'active',
                    'loyalty_points' => rand(100, 1200),
                ]
            );

            CustomerDocument::firstOrCreate(
                ['customer_id' => $cust->id, 'document_type' => 'driving_license_front'],
                [
                    'document_number' => $dlNumber,
                    'expiry_date' => Carbon::now()->addYears(4),
                    'file_path' => 'documents/dl_' . Str::slug($personName) . '.png',
                    'verification_status' => 'verified',
                    'verified_by' => $adminUser->id,
                    'verified_at' => Carbon::now()->subMonths(rand(1, 12)),
                ]
            );

            $customers[] = $cust;
        }

        // 2. Create Extra Drivers
        $drivers = Driver::all()->all();
        for ($dIdx = 0; $dIdx < 5; $dIdx++) {
            $dLoc = CountryProfile::sampleLocation($dIdx, $seedCountry);
            $cityCode = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $dLoc['city']) ?: 'DRV', 0, 3));
            $driverCode = 'DRV-' . (102 + $dIdx);
            $driver = Driver::firstOrCreate(
                ['driver_code' => $driverCode],
                [
                    'company_id' => $company->id,
                    'branch_id' => $dIdx % 2 === 0 ? $branchT2->id : $branchPune->id,
                    'name' => CountryProfile::samplePerson($dIdx + 5, $seedCountry),
                    'phone' => CountryProfile::samplePhone($dIdx + 2, $seedCountry),
                    'license_number' => $seedCountry . '-TR-' . (2010 + $dIdx) . '-' . (84912 + $dIdx * 101),
                    'license_type' => 'transport',
                    'license_expiry_date' => Carbon::now()->addYears(3),
                    'badge_number' => $cityCode . '/TR/' . (84912 + $dIdx * 111),
                    'badge_expiry_date' => Carbon::now()->addYears(2),
                    'police_verification_status' => 'verified',
                    'daily_bata_rate' => CountryProfile::scaledAmount(350.00, $seedCountry),
                    'night_bata_rate' => CountryProfile::scaledAmount(350.00, $seedCountry),
                    'overtime_hourly_rate' => CountryProfile::scaledAmount(70.00, $seedCountry),
                    'status' => 'available',
                    'rating' => round(4.85 + ($dIdx * 0.03), 2),
                    'total_trips' => 110 + ($dIdx * 28),
                    'city' => $dLoc['city'],
                ]
            );
            $drivers[] = $driver;
        }

        // Vehicles reference
        $vehicles = Vehicle::all()->keyBy('id');

        $city0 = CountryProfile::sampleLocation(0, $seedCountry)['city'];
        $city1 = CountryProfile::sampleLocation(1, $seedCountry)['city'];
        $city2 = CountryProfile::sampleLocation(2, $seedCountry)['city'];
        $company0 = CountryProfile::sampleCompany(0, $seedCountry);
        $company1 = CountryProfile::sampleCompany(1, $seedCountry);

        $tripNotes = [
            "Weekend family getaway from {$city0} to {$city1}",
            "Corporate executives airport transit for {$company0}",
            "Business conference & client meeting in {$city1}",
            "Inter-city highway round trip ({$city0} - {$city2})",
            "3-day outstation chauffeur round trip",
            "VIP executive chauffeur service for {$company1}",
            "International airport terminal arrival pickup",
            "Scenic weekend self-drive road trip",
            "VIP delegation airport transfer",
            "Production crew equipment transit across {$city0}",
            "Industrial site client audit trip in {$city2}",
            "Executive outstation travel to {$city1}",
            "International terminal departure drop-off",
            "City heritage tour & client dinner",
            "Corporate offsite retreat transport",
        ];

        $flightNumbers = ['FL-204', 'FL-512', 'AA-645', 'BA-802', 'EK-501', 'LH-855', 'SQ-302', 'QR-291'];
        $dailyBata = CountryProfile::scaledAmount(350.00, $seedCountry);
        $placeOfSupply = CountryProfile::state($seedCountry);

        // Define a comprehensive list of 60 realistic bookings
        // 1. SETTLED (25 bookings - past completed trips with complete invoices & deposit refunds)
        for ($i = 1; $i <= 25; $i++) {
            $daysAgo = rand(5, 55);
            $durationDays = rand(1, 5);
            $pickup = Carbon::now()->subDays($daysAgo)->setTime(rand(7, 14), 0);
            $return = (clone $pickup)->addDays($durationDays)->setTime(rand(16, 21), 0);

            $customer = $customers[array_rand($customers)];
            $loc = $locations[array_rand($locations)];
            $rentalType = match ($i % 4) {
                0 => $rtSelfDrive,
                1 => $rtChauffeur,
                2 => $rtOutstation,
                default => $rtAirport,
            };

            $category = match ($i % 5) {
                0 => $catHatchback,
                1 => $catSedan,
                2 => $catCompactSUV,
                3 => $catMUV,
                default => $catLuxury,
            };

            // Assign vehicle (safe because past completed trips do not conflict)
            $vehicle = $vehicles->where('category_id', $category->id)->first() ?? $vehicles->first();
            $driver = $rentalType->is_chauffeur_included ? $drivers[array_rand($drivers)] : null;

            $baseAmount = (float) $category->base_daily_rate * $durationDays;
            $driverAllowance = $rentalType->is_chauffeur_included ? ($dailyBata * $durationDays) : 0;
            $taxRate = $rentalType->gst_rate_percent;
            $taxAmount = round(($baseAmount + $driverAllowance) * ($taxRate / 100), 2);
            $totalAmount = $baseAmount + $driverAllowance + $taxAmount;
            $depositAmount = $rentalType->is_chauffeur_included ? 0 : $category->security_deposit;

            $bookingNum = 'BK-2026-S' . str_pad($i, 4, '0', STR_PAD_LEFT);

            $b = Booking::firstOrCreate(
                ['booking_number' => $bookingNum],
                [
                    'company_id' => $company->id,
                    'branch_id' => $loc->branch_id,
                    'customer_id' => $customer->id,
                    'rental_type_id' => $rentalType->id,
                    'vehicle_category_id' => $category->id,
                    'assigned_vehicle_id' => $vehicle?->id,
                    'assigned_driver_id' => $driver?->id,
                    'pickup_location_id' => $loc->id,
                    'return_location_id' => $loc->id,
                    'pickup_datetime' => $pickup,
                    'return_datetime' => $return,
                    'actual_pickup_datetime' => $pickup,
                    'actual_return_datetime' => $return,
                    'booking_status' => 'settled',
                    'booking_source' => ['website', 'direct_walkin', 'corporate', 'phone'][rand(0, 3)],
                    'flight_number' => $rentalType->code === 'airport_transfer' ? $flightNumbers[array_rand($flightNumbers)] : null,
                    'destination_notes' => $tripNotes[array_rand($tripNotes)],
                    'base_rental_amount' => $baseAmount,
                    'driver_allowance_amount' => $driverAllowance,
                    'discount_amount' => 0.00,
                    'tax_amount' => $taxAmount,
                    'total_estimated_amount' => $totalAmount,
                    'security_deposit_amount' => $depositAmount,
                    'notes' => 'Trip completed and fully settled without dispute.',
                    'created_by' => $adminUser->id,
                ]
            );

            // Rental Agreement
            RentalAgreement::firstOrCreate(
                ['booking_id' => $b->id],
                [
                    'agreement_number' => 'AGR-2026-S' . str_pad($i, 4, '0', STR_PAD_LEFT),
                    'terms_version' => '1.0',
                    'signed_by_customer_name' => $customer->name,
                    'signed_at' => $pickup,
                    'status' => 'closed',
                ]
            );

            // Vehicle Handover
            if ($vehicle) {
                VehicleHandover::firstOrCreate(
                    ['booking_id' => $b->id],
                    [
                        'vehicle_id' => $vehicle->id,
                        'officer_id' => $staffUser->id,
                        'customer_id' => $customer->id,
                        'handover_datetime' => $pickup,
                        'odometer_start' => max(1000, $vehicle->current_odometer - ($daysAgo * 120)),
                        'fuel_level_start' => 8.00,
                        'cleanliness_interior' => true,
                        'cleanliness_exterior' => true,
                        'spare_tyre_present' => true,
                        'jack_tools_present' => true,
                        'documents_in_car' => true,
                        'notes' => 'Pristine vehicle condition verified on checkout.',
                    ]
                );

                // Vehicle Return
                VehicleReturn::firstOrCreate(
                    ['booking_id' => $b->id],
                    [
                        'vehicle_id' => $vehicle->id,
                        'receiving_officer_id' => $staffUser->id,
                        'customer_id' => $customer->id,
                        'return_datetime' => $return,
                        'odometer_end' => max(1000, $vehicle->current_odometer - ($daysAgo * 120) + ($durationDays * 180)),
                        'fuel_level_end' => 8.00,
                        'excess_km' => 0,
                        'late_hours' => 0,
                        'cleaning_required' => false,
                        'cleaning_charge' => 0.00,
                        'fuel_shortfall_litres' => 0.00,
                        'fuel_shortfall_charge' => 0.00,
                        'notes' => 'Returned on time in clean condition.',
                    ]
                );
            }

            // Settlement
            RentalSettlement::firstOrCreate(
                ['booking_id' => $b->id],
                [
                    'base_rental_charged' => $baseAmount,
                    'excess_km_charged' => 0.00,
                    'late_hours_charged' => 0.00,
                    'fuel_deficit_charged' => 0.00,
                    'damage_charges' => 0.00,
                    'toll_parking_charges' => 0.00,
                    'discount_applied' => 0.00,
                    'tax_charged' => $taxAmount,
                    'gross_final_amount' => $totalAmount,
                    'advance_paid' => $totalAmount,
                    'deposit_held' => $depositAmount,
                    'deposit_deductions' => 0.00,
                    'deposit_refund_amount' => $depositAmount,
                    'balance_payable_by_customer' => 0.00,
                    'settled_by' => $adminUser->id,
                    'settled_at' => $return,
                ]
            );

            // Escrow Deposit if Self-Drive
            if ($depositAmount > 0) {
                SecurityDeposit::firstOrCreate(
                    ['booking_id' => $b->id],
                    [
                        'company_id' => $company->id,
                        'customer_id' => $customer->id,
                        'deposit_number' => 'DEP-2026-S' . str_pad($i, 4, '0', STR_PAD_LEFT),
                        'deposit_amount' => $depositAmount,
                        'payment_method' => 'upi',
                        'transaction_reference' => 'UPI/' . rand(10000000, 99999999),
                        'status' => 'refunded',
                        'deductions_amount' => 0.00,
                        'refunded_amount' => $depositAmount,
                        'refunded_at' => $return,
                        'refund_reference' => 'REF/' . rand(10000000, 99999999),
                        'received_by' => $staffUser->id,
                        'notes' => 'Zero damage. 100% security deposit refunded via UPI.',
                    ]
                );
            }

            // Invoice
            $inv = Invoice::firstOrCreate(
                ['booking_id' => $b->id],
                [
                    'company_id' => $company->id,
                    'branch_id' => $loc->branch_id,
                    'customer_id' => $customer->id,
                    'invoice_number' => 'INV-2026-S' . str_pad($i, 4, '0', STR_PAD_LEFT),
                    'invoice_date' => $return->toDateString(),
                    'due_date' => $return->toDateString(),
                    'place_of_supply' => $placeOfSupply,
                    'subtotal' => $baseAmount + $driverAllowance,
                    'discount_amount' => 0.00,
                    'taxable_amount' => $baseAmount + $driverAllowance,
                    'cgst_rate' => $taxRate / 2,
                    'cgst_amount' => round($taxAmount / 2, 2),
                    'sgst_rate' => $taxRate / 2,
                    'sgst_amount' => round($taxAmount / 2, 2),
                    'igst_rate' => 0.00,
                    'igst_amount' => 0.00,
                    'total_amount' => $totalAmount,
                    'payment_status' => 'paid',
                ]
            );

            InvoiceItem::firstOrCreate(
                ['invoice_id' => $inv->id, 'item_description' => 'Car Rental Base Charge'],
                [
                    'sac_code' => $rentalType->sac_code,
                    'quantity' => $durationDays,
                    'unit_rate' => $category->base_daily_rate,
                    'total_amount' => $baseAmount,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                ]
            );
        }

        // 2. RETURNED (6 bookings - returned today/yesterday, awaiting settlement)
        for ($i = 1; $i <= 6; $i++) {
            $pickup = Carbon::now()->subDays(rand(2, 4))->setTime(9, 0);
            $return = Carbon::now()->subHours(rand(1, 10));

            $customer = $customers[array_rand($customers)];
            $loc = $locations[array_rand($locations)];
            $rentalType = ($i % 2 === 0) ? $rtSelfDrive : $rtChauffeur;
            $category = match ($i % 4) {
                0 => $catSedan,
                1 => $catCompactSUV,
                2 => $catMUV,
                default => $catHatchback,
            };

            $vehicle = $vehicles->where('category_id', $category->id)->first() ?? $vehicles->first();
            $driver = $rentalType->is_chauffeur_included ? $drivers[array_rand($drivers)] : null;

            $baseAmount = (float) $category->base_daily_rate * 2;
            $driverAllowance = $rentalType->is_chauffeur_included ? ($dailyBata * 2) : 0;
            $taxRate = $rentalType->gst_rate_percent;
            $taxAmount = round(($baseAmount + $driverAllowance) * ($taxRate / 100), 2);
            $totalAmount = $baseAmount + $driverAllowance + $taxAmount;
            $depositAmount = $rentalType->is_chauffeur_included ? 0 : $category->security_deposit;

            $bookingNum = 'BK-2026-R' . str_pad($i, 4, '0', STR_PAD_LEFT);

            $b = Booking::firstOrCreate(
                ['booking_number' => $bookingNum],
                [
                    'company_id' => $company->id,
                    'branch_id' => $loc->branch_id,
                    'customer_id' => $customer->id,
                    'rental_type_id' => $rentalType->id,
                    'vehicle_category_id' => $category->id,
                    'assigned_vehicle_id' => $vehicle?->id,
                    'assigned_driver_id' => $driver?->id,
                    'pickup_location_id' => $loc->id,
                    'return_location_id' => $loc->id,
                    'pickup_datetime' => $pickup,
                    'return_datetime' => $return,
                    'actual_pickup_datetime' => $pickup,
                    'actual_return_datetime' => $return,
                    'booking_status' => 'returned',
                    'booking_source' => 'website',
                    'destination_notes' => $tripNotes[array_rand($tripNotes)],
                    'base_rental_amount' => $baseAmount,
                    'driver_allowance_amount' => $driverAllowance,
                    'discount_amount' => 0.00,
                    'tax_amount' => $taxAmount,
                    'total_estimated_amount' => $totalAmount,
                    'security_deposit_amount' => $depositAmount,
                    'notes' => 'Vehicle returned at hub, awaiting counter staff final settlement review.',
                    'created_by' => $adminUser->id,
                ]
            );

            RentalAgreement::firstOrCreate(
                ['booking_id' => $b->id],
                [
                    'agreement_number' => 'AGR-2026-R' . str_pad($i, 4, '0', STR_PAD_LEFT),
                    'terms_version' => '1.0',
                    'signed_by_customer_name' => $customer->name,
                    'signed_at' => $pickup,
                    'status' => 'active',
                ]
            );

            if ($depositAmount > 0) {
                SecurityDeposit::firstOrCreate(
                    ['booking_id' => $b->id],
                    [
                        'company_id' => $company->id,
                        'customer_id' => $customer->id,
                        'deposit_number' => 'DEP-2026-R' . str_pad($i, 4, '0', STR_PAD_LEFT),
                        'deposit_amount' => $depositAmount,
                        'payment_method' => 'card',
                        'transaction_reference' => 'TXN/' . rand(10000000, 99999999),
                        'status' => 'held',
                        'deductions_amount' => 0.00,
                        'refunded_amount' => 0.00,
                        'received_by' => $staffUser->id,
                        'notes' => 'Security deposit held pending return vehicle inspection.',
                    ]
                );
            }
        }

        // 3. ACTIVE ON-TRIP (8 bookings - currently out on road)
        // To prevent temporal conflict with tests, use vehicles 2, 3, 4, 5, 6
        $activeVehicles = $vehicles->where('id', '>', 1)->values();
        for ($i = 1; $i <= 8; $i++) {
            $pickup = Carbon::now()->subHours(rand(4, 28));
            $return = Carbon::now()->addHours(rand(12, 48));

            $customer = $customers[array_rand($customers)];
            $loc = $locations[array_rand($locations)];
            $rentalType = match ($i % 3) {
                0 => $rtSelfDrive,
                1 => $rtChauffeur,
                default => $rtOutstation,
            };

            $category = match ($i % 4) {
                0 => $catSedan,
                1 => $catCompactSUV,
                2 => $catMUV,
                default => $catLuxury,
            };

            $vehicle = $activeVehicles[$i % count($activeVehicles)];
            $driver = $rentalType->is_chauffeur_included ? $drivers[array_rand($drivers)] : null;

            $baseAmount = (float) $category->base_daily_rate * 2;
            $driverAllowance = $rentalType->is_chauffeur_included ? ($dailyBata * 2) : 0;
            $taxRate = $rentalType->gst_rate_percent;
            $taxAmount = round(($baseAmount + $driverAllowance) * ($taxRate / 100), 2);
            $totalAmount = $baseAmount + $driverAllowance + $taxAmount;
            $depositAmount = $rentalType->is_chauffeur_included ? 0 : $category->security_deposit;

            $bookingNum = 'BK-2026-A' . str_pad($i, 4, '0', STR_PAD_LEFT);

            $b = Booking::firstOrCreate(
                ['booking_number' => $bookingNum],
                [
                    'company_id' => $company->id,
                    'branch_id' => $loc->branch_id,
                    'customer_id' => $customer->id,
                    'rental_type_id' => $rentalType->id,
                    'vehicle_category_id' => $category->id,
                    'assigned_vehicle_id' => $vehicle?->id,
                    'assigned_driver_id' => $driver?->id,
                    'pickup_location_id' => $loc->id,
                    'return_location_id' => $loc->id,
                    'pickup_datetime' => $pickup,
                    'return_datetime' => $return,
                    'actual_pickup_datetime' => $pickup,
                    'actual_return_datetime' => null,
                    'booking_status' => 'active',
                    'booking_source' => 'website',
                    'destination_notes' => $tripNotes[array_rand($tripNotes)],
                    'base_rental_amount' => $baseAmount,
                    'driver_allowance_amount' => $driverAllowance,
                    'discount_amount' => 0.00,
                    'tax_amount' => $taxAmount,
                    'total_estimated_amount' => $totalAmount,
                    'security_deposit_amount' => $depositAmount,
                    'notes' => 'Active rental on trip. Live GPS telemetry tracking active.',
                    'created_by' => $staffUser->id,
                ]
            );

            RentalAgreement::firstOrCreate(
                ['booking_id' => $b->id],
                [
                    'agreement_number' => 'AGR-2026-A' . str_pad($i, 4, '0', STR_PAD_LEFT),
                    'terms_version' => '1.0',
                    'signed_by_customer_name' => $customer->name,
                    'signed_at' => $pickup,
                    'status' => 'active',
                ]
            );

            if ($depositAmount > 0) {
                SecurityDeposit::firstOrCreate(
                    ['booking_id' => $b->id],
                    [
                        'company_id' => $company->id,
                        'customer_id' => $customer->id,
                        'deposit_number' => 'DEP-2026-A' . str_pad($i, 4, '0', STR_PAD_LEFT),
                        'deposit_amount' => $depositAmount,
                        'payment_method' => 'upi',
                        'transaction_reference' => 'UPI/' . rand(10000000, 99999999),
                        'status' => 'held',
                        'deductions_amount' => 0.00,
                        'refunded_amount' => 0.00,
                        'received_by' => $staffUser->id,
                        'notes' => 'Active security deposit held in escrow account 2001.',
                    ]
                );
            }
        }

        // 4. ALLOCATED / READY FOR HANDOVER (10 bookings - starting today or tomorrow)
        for ($i = 1; $i <= 10; $i++) {
            $pickup = Carbon::now()->addHours(rand(1, 18));
            $return = (clone $pickup)->addDays(rand(2, 4))->setTime(18, 0);

            $customer = $customers[array_rand($customers)];
            $loc = $locations[array_rand($locations)];
            $rentalType = match ($i % 4) {
                0 => $rtSelfDrive,
                1 => $rtChauffeur,
                2 => $rtAirport,
                default => $rtOutstation,
            };

            $category = match ($i % 5) {
                0 => $catSedan,
                1 => $catCompactSUV,
                2 => $catMUV,
                3 => $catLuxury,
                default => $catHatchback,
            };

            // Use vehicles other than 1 to avoid unit test temporal conflicts
            $vehicle = $activeVehicles[$i % count($activeVehicles)];
            $driver = $rentalType->is_chauffeur_included ? $drivers[array_rand($drivers)] : null;

            $durationDays = 2;
            $baseAmount = (float) $category->base_daily_rate * $durationDays;
            $driverAllowance = $rentalType->is_chauffeur_included ? ($dailyBata * 2) : 0;
            $taxRate = $rentalType->gst_rate_percent;
            $taxAmount = round(($baseAmount + $driverAllowance) * ($taxRate / 100), 2);
            $totalAmount = $baseAmount + $driverAllowance + $taxAmount;
            $depositAmount = $rentalType->is_chauffeur_included ? 0 : $category->security_deposit;

            $bookingNum = 'BK-2026-H' . str_pad($i, 4, '0', STR_PAD_LEFT);

            Booking::firstOrCreate(
                ['booking_number' => $bookingNum],
                [
                    'company_id' => $company->id,
                    'branch_id' => $loc->branch_id,
                    'customer_id' => $customer->id,
                    'rental_type_id' => $rentalType->id,
                    'vehicle_category_id' => $category->id,
                    'assigned_vehicle_id' => $vehicle?->id,
                    'assigned_driver_id' => $driver?->id,
                    'pickup_location_id' => $loc->id,
                    'return_location_id' => $loc->id,
                    'pickup_datetime' => $pickup,
                    'return_datetime' => $return,
                    'booking_status' => 'allocated',
                    'booking_source' => 'direct_walkin',
                    'flight_number' => $rentalType->code === 'airport_transfer' ? $flightNumbers[array_rand($flightNumbers)] : null,
                    'destination_notes' => $tripNotes[array_rand($tripNotes)],
                    'base_rental_amount' => $baseAmount,
                    'driver_allowance_amount' => $driverAllowance,
                    'discount_amount' => 0.00,
                    'tax_amount' => $taxAmount,
                    'total_estimated_amount' => $totalAmount,
                    'security_deposit_amount' => $depositAmount,
                    'notes' => 'Vehicle cleaned, sanitized, and parked in Dispatch Bay 3.',
                    'created_by' => $staffUser->id,
                ]
            );
        }

        // 5. CONFIRMED (12 bookings - upcoming future reservations, unassigned/assigned)
        for ($i = 1; $i <= 12; $i++) {
            $pickup = Carbon::now()->addDays(rand(3, 14))->setTime(rand(8, 16), 0);
            $return = (clone $pickup)->addDays(rand(2, 5))->setTime(18, 0);

            $customer = $customers[array_rand($customers)];
            $loc = $locations[array_rand($locations)];
            $rentalType = match ($i % 4) {
                0 => $rtSelfDrive,
                1 => $rtChauffeur,
                2 => $rtOutstation,
                default => $rtAirport,
            };

            $category = match ($i % 5) {
                0 => $catHatchback,
                1 => $catSedan,
                2 => $catCompactSUV,
                3 => $catMUV,
                default => $catLuxury,
            };

            $durationDays = 3;
            $baseAmount = (float) $category->base_daily_rate * $durationDays;
            $driverAllowance = $rentalType->is_chauffeur_included ? ($dailyBata * $durationDays) : 0;
            $taxRate = $rentalType->gst_rate_percent;
            $taxAmount = round(($baseAmount + $driverAllowance) * ($taxRate / 100), 2);
            $totalAmount = $baseAmount + $driverAllowance + $taxAmount;
            $depositAmount = $rentalType->is_chauffeur_included ? 0 : $category->security_deposit;

            $bookingNum = 'BK-2026-C' . str_pad($i, 4, '0', STR_PAD_LEFT);

            Booking::firstOrCreate(
                ['booking_number' => $bookingNum],
                [
                    'company_id' => $company->id,
                    'branch_id' => $loc->branch_id,
                    'customer_id' => $customer->id,
                    'rental_type_id' => $rentalType->id,
                    'vehicle_category_id' => $category->id,
                    'assigned_vehicle_id' => null, // Unallocated waiting in queue
                    'assigned_driver_id' => null,
                    'pickup_location_id' => $loc->id,
                    'return_location_id' => $loc->id,
                    'pickup_datetime' => $pickup,
                    'return_datetime' => $return,
                    'booking_status' => 'confirmed',
                    'booking_source' => 'website',
                    'flight_number' => $rentalType->code === 'airport_transfer' ? $flightNumbers[array_rand($flightNumbers)] : null,
                    'destination_notes' => $tripNotes[array_rand($tripNotes)],
                    'base_rental_amount' => $baseAmount,
                    'driver_allowance_amount' => $driverAllowance,
                    'discount_amount' => 0.00,
                    'tax_amount' => $taxAmount,
                    'total_estimated_amount' => $totalAmount,
                    'security_deposit_amount' => $depositAmount,
                    'notes' => 'Customer confirmed online reservation. Awaiting fleet vehicle allocation.',
                    'created_by' => $adminUser->id,
                ]
            );
        }

        // 6. CANCELLED (4 bookings)
        for ($i = 1; $i <= 4; $i++) {
            $pickup = Carbon::now()->subDays(rand(1, 10));
            $return = (clone $pickup)->addDays(2);

            $customer = $customers[array_rand($customers)];
            $loc = $locations[array_rand($locations)];
            $rentalType = ($i % 2 === 0) ? $rtSelfDrive : $rtChauffeur;
            $category = $catSedan;

            $bookingNum = 'BK-2026-X' . str_pad($i, 4, '0', STR_PAD_LEFT);

            $cancelBase = CountryProfile::scaledAmount(4800.00, $seedCountry);
            $cancelTax = round($cancelBase * ($rtSelfDrive->gst_rate_percent / 100), 2);
            $cancelTotal = $cancelBase + $cancelTax;

            $b = Booking::firstOrCreate(
                ['booking_number' => $bookingNum],
                [
                    'company_id' => $company->id,
                    'branch_id' => $loc->branch_id,
                    'customer_id' => $customer->id,
                    'rental_type_id' => $rentalType->id,
                    'vehicle_category_id' => $category->id,
                    'assigned_vehicle_id' => null,
                    'assigned_driver_id' => null,
                    'pickup_location_id' => $loc->id,
                    'return_location_id' => $loc->id,
                    'pickup_datetime' => $pickup,
                    'return_datetime' => $return,
                    'booking_status' => 'cancelled',
                    'booking_source' => 'phone',
                    'base_rental_amount' => $cancelBase,
                    'driver_allowance_amount' => 0.00,
                    'discount_amount' => 0.00,
                    'tax_amount' => $cancelTax,
                    'total_estimated_amount' => $cancelTotal,
                    'security_deposit_amount' => CountryProfile::scaledAmount(5000.00, $seedCountry),
                    'notes' => 'Flight cancelled by airline; customer requested cancellation.',
                    'created_by' => $staffUser->id,
                ]
            );

            \Illuminate\Support\Facades\DB::table('booking_cancellations')->updateOrInsert(
                ['booking_id' => $b->id],
                [
                    'cancelled_by' => $staffUser->id,
                    'reason' => 'Customer travel schedule change due to flight cancellation.',
                    'cancellation_fee' => 0.00,
                    'refund_amount' => $cancelTotal,
                    'refund_status' => 'processed',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
