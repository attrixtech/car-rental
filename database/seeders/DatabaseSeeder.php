<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Company;
use App\Models\Branch;
use App\Models\Role;
use App\Models\Permission;
use App\Models\User;
use App\Models\VehicleCategory;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use App\Models\PickupLocation;
use App\Models\Vehicle;
use App\Models\Customer;
use App\Models\CustomerDocument;
use App\Models\Driver;
use App\Models\RentalType;
use App\Models\RentalRatePlan;
use App\Models\RentalPackage;
use App\Models\Booking;
use App\Models\SecurityDeposit;
use App\Models\ChartOfAccount;
use App\Support\CountryProfile;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $seedCountry = CountryProfile::seedCode();
        $loc0 = CountryProfile::sampleLocation(0, $seedCountry);
        $loc1 = CountryProfile::sampleLocation(1, $seedCountry);
        $loc2 = CountryProfile::sampleLocation(2, $seedCountry);
        $hqCity = CountryProfile::city($seedCountry);
        $hqCode = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $hqCity) ?: 'HQ', 0, 3));
        $loc1Code = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $loc1['city']) ?: 'CTR', 0, 3));
        $loc2Code = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $loc2['city']) ?: 'TRN', 0, 3));
        // 1. Roles & Permissions
        $superAdminRole = Role::create(['name' => 'super_admin', 'label' => 'Super Administrator', 'description' => 'Unrestricted ERP control']);
        $companyAdminRole = Role::create(['name' => 'company_admin', 'label' => 'Company Admin', 'description' => 'Full control over company operations']);
        $branchManagerRole = Role::create(['name' => 'branch_manager', 'label' => 'Branch Manager', 'description' => 'Manages local fleet, bookings, staff']);
        $fleetManagerRole = Role::create(['name' => 'fleet_manager', 'label' => 'Fleet & Operations Manager', 'description' => 'Controls vehicles, maintenance, compliance']);
        $counterStaffRole = Role::create(['name' => 'counter_staff', 'label' => 'Counter / Dispatch Staff', 'description' => 'Handles handovers, returns, customer intake']);
        $accountantRole = Role::create(['name' => 'accountant', 'label' => 'Finance & Accountant', 'description' => 'Manages invoicing, deposits, ledgers']);
        $driverRole = Role::create(['name' => 'driver', 'label' => 'Chauffeur / Driver', 'description' => 'Accesses assigned trips and duty sheets']);
        $customerRole = Role::create(['name' => 'customer', 'label' => 'Customer / Booker', 'description' => 'Web portal booking and rental history']);

        $modules = ['fleet', 'booking', 'operations', 'customer', 'driver', 'finance', 'maintenance', 'reports'];
        foreach ($modules as $mod) {
            foreach (['view', 'create', 'edit', 'delete'] as $act) {
                $perm = Permission::create([
                    'name' => "{$mod}.{$act}",
                    'label' => ucfirst($act) . ' ' . ucfirst($mod),
                    'module' => $mod,
                ]);
                $superAdminRole->permissions()->attach($perm);
                $companyAdminRole->permissions()->attach($perm);
            }
        }

        // 2. Company Profile
        $company = Company::create([
            'name' => config('branding.name'),
            'legal_name' => config('branding.name'),
            'email' => CountryProfile::brandEmail(),
            'phone' => CountryProfile::phone($seedCountry),
            'gstin' => CountryProfile::taxId($seedCountry),
            'pan' => CountryProfile::sampleTaxId(0, $seedCountry),
            'cin' => 'REG-' . $seedCountry . '-2026-001',
            'currency' => CountryProfile::currencyCode($seedCountry),
            'currency_symbol' => CountryProfile::currencySymbol($seedCountry),
            'address' => CountryProfile::fullAddress($seedCountry),
            'city' => $hqCity,
            'state' => CountryProfile::state($seedCountry),
            'country' => CountryProfile::countryName($seedCountry),
            'postal_code' => CountryProfile::postalCode($seedCountry),
            'status' => 'active',
        ]);

        // 3. Branches
        $branchT2 = Branch::create([
            'company_id' => $company->id,
            'name' => $hqCity . ' HQ Hub',
            'code' => $hqCode . '-HQ',
            'phone' => CountryProfile::phone($seedCountry),
            'email' => CountryProfile::brandEmail('hq'),
            'address' => CountryProfile::street($seedCountry),
            'city' => $hqCity,
            'state' => CountryProfile::state($seedCountry),
            'postal_code' => CountryProfile::postalCode($seedCountry),
            'is_airport_hub' => false,
            'is_headquarters' => true,
        ]);

        $branchBandra = Branch::create([
            'company_id' => $company->id,
            'name' => $loc1['city'] . ' Central Hub',
            'code' => $loc1Code . '-CTR',
            'phone' => CountryProfile::samplePhone(1, $seedCountry),
            'email' => CountryProfile::brandEmail('central'),
            'address' => $loc1['street'],
            'city' => $loc1['city'],
            'state' => $loc1['state'],
            'postal_code' => $loc1['postal_code'],
            'is_airport_hub' => false,
        ]);

        $branchPune = Branch::create([
            'company_id' => $company->id,
            'name' => $loc2['city'] . ' Transit Hub',
            'code' => $loc2Code . '-TRN',
            'phone' => CountryProfile::samplePhone(2, $seedCountry),
            'email' => CountryProfile::brandEmail('transit'),
            'address' => $loc2['street'],
            'city' => $loc2['city'],
            'state' => $loc2['state'],
            'postal_code' => $loc2['postal_code'],
            'is_airport_hub' => true,
        ]);

        // 4. Users
        $adminUser = User::create([
            'company_id' => $company->id,
            'branch_id' => $branchT2->id,
            'role_id' => $superAdminRole->id,
            'name' => CountryProfile::samplePerson(0, $seedCountry),
            'email' => CountryProfile::demoEmail('admin'),
            'phone' => CountryProfile::samplePhone(0, $seedCountry),
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $fleetUser = User::create([
            'company_id' => $company->id,
            'branch_id' => $branchT2->id,
            'role_id' => $fleetManagerRole->id,
            'name' => CountryProfile::samplePerson(1, $seedCountry),
            'email' => CountryProfile::demoEmail('fleet'),
            'phone' => CountryProfile::samplePhone(1, $seedCountry),
            'password' => Hash::make('password123'),
            'role' => 'fleet_manager',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $staffUser = User::create([
            'company_id' => $company->id,
            'branch_id' => $branchBandra->id,
            'role_id' => $counterStaffRole->id,
            'name' => CountryProfile::samplePerson(2, $seedCountry),
            'email' => CountryProfile::demoEmail('staff'),
            'phone' => CountryProfile::samplePhone(2, $seedCountry),
            'password' => Hash::make('password123'),
            'role' => 'counter_staff',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        // 5. Pickup & Return Locations
        $locT2 = PickupLocation::create([
            'company_id' => $company->id,
            'branch_id' => $branchT2->id,
            'name' => $hqCity . ' Head Office',
            'location_type' => 'branch',
            'address' => CountryProfile::street($seedCountry),
            'city' => $hqCity,
            'convenience_fee' => 0.00,
        ]);

        $locBandra = PickupLocation::create([
            'company_id' => $company->id,
            'branch_id' => $branchBandra->id,
            'name' => $loc1['city'] . ' Central Hub',
            'location_type' => 'branch',
            'address' => $loc1['street'],
            'city' => $loc1['city'],
            'convenience_fee' => 0.00,
        ]);

        $locPune = PickupLocation::create([
            'company_id' => $company->id,
            'branch_id' => $branchPune->id,
            'name' => $loc2['city'] . ' Airport & Transit Hub',
            'location_type' => 'airport',
            'address' => $loc2['street'],
            'city' => $loc2['city'],
            'convenience_fee' => CountryProfile::scaledAmount(150.00, $seedCountry),
        ]);

        // 6. Vehicle Categories
        $catHatchback = VehicleCategory::create([
            'company_id' => $company->id,
            'name' => 'Hatchback',
            'slug' => 'hatchback',
            'description' => 'Agile, fuel-efficient city cars for daily commutes and short trips.',
            'seating_capacity' => 5,
            'baggage_capacity' => 2,
            'base_hourly_rate' => CountryProfile::scaledAmount(120.00, $seedCountry),
            'base_daily_rate' => CountryProfile::scaledAmount(1800.00, $seedCountry),
            'security_deposit' => CountryProfile::scaledAmount(4000.00, $seedCountry),
            'excess_km_rate' => CountryProfile::scaledAmount(11.00, $seedCountry),
            'excess_hour_rate' => CountryProfile::scaledAmount(150.00, $seedCountry),
            'free_km_per_day' => 250,
        ]);

        $catSedan = VehicleCategory::create([
            'company_id' => $company->id,
            'name' => 'Compact Sedan',
            'slug' => 'compact-sedan',
            'description' => 'Comfortable executive sedans with generous trunk capacity.',
            'seating_capacity' => 5,
            'baggage_capacity' => 3,
            'base_hourly_rate' => CountryProfile::scaledAmount(150.00, $seedCountry),
            'base_daily_rate' => CountryProfile::scaledAmount(2400.00, $seedCountry),
            'security_deposit' => CountryProfile::scaledAmount(5000.00, $seedCountry),
            'excess_km_rate' => CountryProfile::scaledAmount(13.00, $seedCountry),
            'excess_hour_rate' => CountryProfile::scaledAmount(180.00, $seedCountry),
            'free_km_per_day' => 250,
        ]);

        $catCompactSUV = VehicleCategory::create([
            'company_id' => $company->id,
            'name' => 'Compact SUV',
            'slug' => 'compact-suv',
            'description' => 'High ground clearance and rugged utility for highway & hill driving.',
            'seating_capacity' => 5,
            'baggage_capacity' => 3,
            'base_hourly_rate' => CountryProfile::scaledAmount(180.00, $seedCountry),
            'base_daily_rate' => CountryProfile::scaledAmount(3200.00, $seedCountry),
            'security_deposit' => CountryProfile::scaledAmount(6000.00, $seedCountry),
            'excess_km_rate' => CountryProfile::scaledAmount(15.00, $seedCountry),
            'excess_hour_rate' => CountryProfile::scaledAmount(200.00, $seedCountry),
            'free_km_per_day' => 300,
        ]);

        $catMUV = VehicleCategory::create([
            'company_id' => $company->id,
            'name' => 'Premium MUV',
            'slug' => 'premium-muv',
            'description' => 'Spacious 7/8 seater road-trip king for families and chauffeur journeys.',
            'seating_capacity' => 7,
            'baggage_capacity' => 4,
            'base_hourly_rate' => CountryProfile::scaledAmount(250.00, $seedCountry),
            'base_daily_rate' => CountryProfile::scaledAmount(4500.00, $seedCountry),
            'security_deposit' => CountryProfile::scaledAmount(10000.00, $seedCountry),
            'excess_km_rate' => CountryProfile::scaledAmount(18.00, $seedCountry),
            'excess_hour_rate' => CountryProfile::scaledAmount(300.00, $seedCountry),
            'free_km_per_day' => 300,
        ]);

        $catLuxury = VehicleCategory::create([
            'company_id' => $company->id,
            'name' => 'Luxury Sedan',
            'slug' => 'luxury-sedan',
            'description' => 'German engineered luxury for weddings, VIP corporate visits, and elite travel.',
            'seating_capacity' => 5,
            'baggage_capacity' => 3,
            'base_hourly_rate' => CountryProfile::scaledAmount(600.00, $seedCountry),
            'base_daily_rate' => CountryProfile::scaledAmount(11000.00, $seedCountry),
            'security_deposit' => CountryProfile::scaledAmount(25000.00, $seedCountry),
            'excess_km_rate' => CountryProfile::scaledAmount(40.00, $seedCountry),
            'excess_hour_rate' => CountryProfile::scaledAmount(800.00, $seedCountry),
            'free_km_per_day' => 200,
        ]);

        // 7. Vehicle Brands & Models
        $brandMaruti = VehicleBrand::create(['name' => 'Maruti Suzuki']);
        $brandHyundai = VehicleBrand::create(['name' => 'Hyundai']);
        $brandMahindra = VehicleBrand::create(['name' => 'Mahindra']);
        $brandToyota = VehicleBrand::create(['name' => 'Toyota']);
        $brandTata = VehicleBrand::create(['name' => 'Tata Motors']);
        $brandBMW = VehicleBrand::create(['name' => 'BMW']);

        $modelSwift = VehicleModel::create(['brand_id' => $brandMaruti->id, 'category_id' => $catHatchback->id, 'name' => 'Swift ZXi', 'body_type' => 'Hatchback']);
        $modelDzire = VehicleModel::create(['brand_id' => $brandMaruti->id, 'category_id' => $catSedan->id, 'name' => 'Dzire VXi', 'body_type' => 'Sedan']);
        $modelNexon = VehicleModel::create(['brand_id' => $brandTata->id, 'category_id' => $catCompactSUV->id, 'name' => 'Nexon Fearless EV', 'body_type' => 'Compact SUV']);
        $modelScorpio = VehicleModel::create(['brand_id' => $brandMahindra->id, 'category_id' => $catCompactSUV->id, 'name' => 'Scorpio-N Z8L', 'body_type' => 'Full SUV']);
        $modelInnova = VehicleModel::create(['brand_id' => $brandToyota->id, 'category_id' => $catMUV->id, 'name' => 'Innova Crysta 2.4 VX', 'body_type' => 'MUV']);
        $modelHycross = VehicleModel::create(['brand_id' => $brandToyota->id, 'category_id' => $catMUV->id, 'name' => 'Innova Hycross Hybrid', 'body_type' => 'MUV']);
        $modelBMW3 = VehicleModel::create(['brand_id' => $brandBMW->id, 'category_id' => $catLuxury->id, 'name' => '330Li Gran Limousine', 'body_type' => 'Luxury Sedan']);

        // 8. Physical Fleet
        $vehiclesData = [
            [
                'company_id' => $company->id,
                'branch_id' => $branchT2->id,
                'category_id' => $catHatchback->id,
                'model_id' => $modelSwift->id,
                'registration_number' => 'MH 02 FB 4521',
                'vin_number' => 'MA3ERFB1S00123451',
                'engine_number' => 'K12M1928371',
                'color' => 'Pearl White',
                'manufacture_year' => 2024,
                'fuel_type' => 'petrol',
                'transmission' => 'manual',
                'seating_capacity' => 5,
                'current_odometer' => 14200,
                'fuel_tank_capacity' => 37,
                'current_fuel_level' => 8.00,
                'status' => 'available',
                'ownership_type' => 'owned',
                'current_location_id' => $locT2->id,
                'daily_rental_price' => CountryProfile::scaledAmount(1800.00, $seedCountry),
                'insurance_expiry_date' => Carbon::now()->addMonths(8),
                'fitness_expiry_date' => Carbon::now()->addYears(2),
                'puc_expiry_date' => Carbon::now()->addMonths(4),
                'is_gps_enabled' => true,
                'features' => ['Air Conditioner', 'Dual Airbags', 'Touchscreen Infotainment', 'Apple CarPlay'],
            ],
            [
                'company_id' => $company->id,
                'branch_id' => $branchT2->id,
                'category_id' => $catSedan->id,
                'model_id' => $modelDzire->id,
                'registration_number' => 'MH 02 EC 8812',
                'vin_number' => 'MA3ERFB1S00123452',
                'engine_number' => 'K12M1928372',
                'color' => 'Magma Grey',
                'manufacture_year' => 2023,
                'fuel_type' => 'petrol',
                'transmission' => 'automatic',
                'seating_capacity' => 5,
                'current_odometer' => 28400,
                'fuel_tank_capacity' => 37,
                'current_fuel_level' => 7.00,
                'status' => 'available',
                'ownership_type' => 'owned',
                'current_location_id' => $locT2->id,
                'daily_rental_price' => CountryProfile::scaledAmount(2400.00, $seedCountry),
                'insurance_expiry_date' => Carbon::now()->addMonths(6),
                'fitness_expiry_date' => Carbon::now()->addYears(1),
                'puc_expiry_date' => Carbon::now()->addMonths(2),
                'is_gps_enabled' => true,
                'features' => ['Air Conditioner', 'Rear AC Vents', 'Reverse Camera', 'Hill Hold Assist'],
            ],
            [
                'company_id' => $company->id,
                'branch_id' => $branchBandra->id,
                'category_id' => $catCompactSUV->id,
                'model_id' => $modelScorpio->id,
                'registration_number' => 'MH 01 DK 9004',
                'vin_number' => 'MA1TK2MCG0054321',
                'engine_number' => 'MHAWK22D884',
                'color' => 'Deep Forest Green',
                'manufacture_year' => 2024,
                'fuel_type' => 'diesel',
                'transmission' => 'automatic',
                'seating_capacity' => 7,
                'current_odometer' => 19500,
                'fuel_tank_capacity' => 57,
                'current_fuel_level' => 8.00,
                'status' => 'available',
                'ownership_type' => 'owned',
                'current_location_id' => $locBandra->id,
                'daily_rental_price' => CountryProfile::scaledAmount(3500.00, $seedCountry),
                'insurance_expiry_date' => Carbon::now()->addMonths(11),
                'fitness_expiry_date' => Carbon::now()->addYears(2),
                'puc_expiry_date' => Carbon::now()->addMonths(5),
                'is_gps_enabled' => true,
                'features' => ['4Xplor Terrain Modes', 'Sunroof', 'Wireless Charging', 'Sony 12-Speaker Sound'],
            ],
            [
                'company_id' => $company->id,
                'branch_id' => $branchT2->id,
                'category_id' => $catMUV->id,
                'model_id' => $modelInnova->id,
                'registration_number' => 'MH 04 KL 1008',
                'vin_number' => 'MBJ11GG830098765',
                'engine_number' => '2GD129482',
                'color' => 'Silver Metallic',
                'manufacture_year' => 2023,
                'fuel_type' => 'diesel',
                'transmission' => 'manual',
                'seating_capacity' => 7,
                'current_odometer' => 45200,
                'fuel_tank_capacity' => 55,
                'current_fuel_level' => 8.00,
                'status' => 'available',
                'ownership_type' => 'owned',
                'current_location_id' => $locT2->id,
                'daily_rental_price' => CountryProfile::scaledAmount(4500.00, $seedCountry),
                'insurance_expiry_date' => Carbon::now()->addMonths(4),
                'fitness_expiry_date' => Carbon::now()->addYears(1),
                'puc_expiry_date' => Carbon::now()->addMonths(3),
                'is_gps_enabled' => true,
                'features' => ['Captain Seats', 'Dual Climate AC', 'Eco/Power Drive Modes', 'Cruise Control'],
            ],
            [
                'company_id' => $company->id,
                'branch_id' => $branchBandra->id,
                'category_id' => $catLuxury->id,
                'model_id' => $modelBMW3->id,
                'registration_number' => 'MH 01 EV 0007',
                'vin_number' => 'WBA5R11030FL98214',
                'engine_number' => 'B48B20B9912',
                'color' => 'Carbon Black',
                'manufacture_year' => 2024,
                'fuel_type' => 'petrol',
                'transmission' => 'automatic',
                'seating_capacity' => 5,
                'current_odometer' => 8900,
                'fuel_tank_capacity' => 59,
                'current_fuel_level' => 8.00,
                'status' => 'available',
                'ownership_type' => 'owned',
                'current_location_id' => $locBandra->id,
                'daily_rental_price' => CountryProfile::scaledAmount(11000.00, $seedCountry),
                'insurance_expiry_date' => Carbon::now()->addMonths(10),
                'fitness_expiry_date' => Carbon::now()->addYears(2),
                'puc_expiry_date' => Carbon::now()->addMonths(6),
                'is_gps_enabled' => true,
                'features' => ['Panoramic Sunroof', 'Harman Kardon Sound', 'Ambient Lighting', 'Live Cockpit Professional'],
            ],
            [
                'company_id' => $company->id,
                'branch_id' => $branchPune->id,
                'category_id' => $catMUV->id,
                'model_id' => $modelHycross->id,
                'registration_number' => 'MH 12 QQ 5511',
                'vin_number' => 'MBJ11GG830098999',
                'engine_number' => 'M20AFXS1829',
                'color' => 'Blackish Ageha',
                'manufacture_year' => 2024,
                'fuel_type' => 'hybrid',
                'transmission' => 'automatic',
                'seating_capacity' => 7,
                'current_odometer' => 12100,
                'fuel_tank_capacity' => 52,
                'current_fuel_level' => 8.00,
                'status' => 'available',
                'ownership_type' => 'owned',
                'current_location_id' => $locPune->id,
                'daily_rental_price' => CountryProfile::scaledAmount(5200.00, $seedCountry),
                'insurance_expiry_date' => Carbon::now()->addMonths(9),
                'fitness_expiry_date' => Carbon::now()->addYears(2),
                'puc_expiry_date' => Carbon::now()->addMonths(5),
                'is_gps_enabled' => true,
                'features' => ['Ottoman Captain Seats', 'Hybrid EV Mode', 'ADAS Safety Suite', 'Ventilated Front Seats'],
            ]
        ];

        foreach ($vehiclesData as $v) {
            Vehicle::create($v);
        }

        // 9. Rental Types
        $stdTaxRate = CountryProfile::taxRate($seedCountry);
        $reducedTaxRate = $seedCountry === 'IN' ? 5.00 : $stdTaxRate;

        $rtSelfDrive = RentalType::create([
            'name' => 'Self-Drive Rental',
            'code' => 'self_drive',
            'description' => 'Customer drives the vehicle. Requires valid Driving License and security deposit.',
            'is_chauffeur_included' => false,
            'requires_dl' => true,
            'gst_rate_percent' => $stdTaxRate,
            'sac_code' => '997311',
        ]);

        $rtChauffeur = RentalType::create([
            'name' => 'Chauffeur-Driven City',
            'code' => 'chauffeur_driven',
            'description' => 'Professional uniformed chauffeur provided with duty slip.',
            'is_chauffeur_included' => true,
            'requires_dl' => false,
            'gst_rate_percent' => $reducedTaxRate,
            'sac_code' => '996601',
        ]);

        $rtOutstation = RentalType::create([
            'name' => 'Outstation Chauffeur Trip',
            'code' => 'outstation',
            'description' => 'Inter-city trip with per km billing, driver day & night allowances, and toll reconciliation.',
            'is_chauffeur_included' => true,
            'requires_dl' => false,
            'gst_rate_percent' => $reducedTaxRate,
            'sac_code' => '996601',
        ]);

        $rtAirport = RentalType::create([
            'name' => 'Airport Transfer',
            'code' => 'airport_transfer',
            'description' => 'Fixed flat-rate pickup and drop from airport terminals with flight tracking.',
            'is_chauffeur_included' => true,
            'requires_dl' => false,
            'gst_rate_percent' => $reducedTaxRate,
            'sac_code' => '996601',
        ]);

        // 10. Rental Packages
        RentalPackage::create([
            'company_id' => $company->id,
            'category_id' => $catSedan->id,
            'name' => '8 Hours / 80 Km Local Package',
            'package_type' => 'local',
            'duration_hours' => 8,
            'included_km' => 80,
            'base_price' => CountryProfile::scaledAmount(2200.00, $seedCountry),
            'extra_km_price' => CountryProfile::scaledAmount(14.00, $seedCountry),
            'extra_hour_price' => CountryProfile::scaledAmount(160.00, $seedCountry),
            'driver_bata_included' => true,
        ]);

        RentalPackage::create([
            'company_id' => $company->id,
            'category_id' => $catMUV->id,
            'name' => 'Innova 8 Hours / 80 Km City Tour',
            'package_type' => 'local',
            'duration_hours' => 8,
            'included_km' => 80,
            'base_price' => CountryProfile::scaledAmount(3800.00, $seedCountry),
            'extra_km_price' => CountryProfile::scaledAmount(19.00, $seedCountry),
            'extra_hour_price' => CountryProfile::scaledAmount(250.00, $seedCountry),
            'driver_bata_included' => true,
        ]);

        // 11. Drivers
        $driverName = CountryProfile::samplePerson(3, $seedCountry);
        $driverPhone = CountryProfile::samplePhone(3, $seedCountry);

        $driverUser = User::create([
            'company_id' => $company->id,
            'branch_id' => $branchT2->id,
            'name' => $driverName,
            'email' => CountryProfile::demoEmail('driver'),
            'phone' => $driverPhone,
            'password' => Hash::make('password123'),
            'role' => 'driver',
            'status' => 'active',
        ]);

        Driver::create([
            'company_id' => $company->id,
            'branch_id' => $branchT2->id,
            'user_id' => $driverUser->id,
            'driver_code' => 'DRV-101',
            'name' => $driverName,
            'phone' => $driverPhone,
            'license_number' => $seedCountry . '-DL-2012-45892',
            'license_type' => 'transport',
            'license_expiry_date' => Carbon::now()->addYears(3),
            'badge_number' => $hqCode . '/TR/94821',
            'badge_expiry_date' => Carbon::now()->addYears(2),
            'police_verification_status' => 'verified',
            'daily_bata_rate' => CountryProfile::scaledAmount(350.00, $seedCountry),
            'night_bata_rate' => CountryProfile::scaledAmount(350.00, $seedCountry),
            'overtime_hourly_rate' => CountryProfile::scaledAmount(70.00, $seedCountry),
            'status' => 'available',
            'rating' => 4.95,
            'total_trips' => 142,
            'city' => $hqCity,
        ]);

        // 12. Customers
        $customerName = CountryProfile::samplePerson(4, $seedCountry);
        $customerPhone = CountryProfile::samplePhone(4, $seedCountry);

        $customerUser = User::create([
            'company_id' => $company->id,
            'branch_id' => $branchBandra->id,
            'name' => $customerName,
            'email' => CountryProfile::demoEmail('customer'),
            'phone' => $customerPhone,
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'status' => 'active',
        ]);

        $customer1 = Customer::create([
            'company_id' => $company->id,
            'user_id' => $customerUser->id,
            'customer_code' => 'CUST-0001',
            'customer_type' => 'individual',
            'name' => $customerName,
            'email' => CountryProfile::demoEmail('customer'),
            'phone' => $customerPhone,
            'gender' => 'Male',
            'date_of_birth' => '1992-05-14',
            'address' => $loc0['street'],
            'city' => $loc0['city'],
            'state' => $loc0['state'],
            'postal_code' => $loc0['postal_code'],
            'country' => $loc0['country'],
            'id_proof_type' => $seedCountry === 'IN' ? 'aadhaar' : 'national_id',
            'id_proof_number' => 'ID-' . $seedCountry . '-8492-2041',
            'driving_license_number' => $seedCountry . '-DL-2014-28911',
            'driving_license_expiry' => Carbon::now()->addYears(5),
            'is_dl_verified' => true,
            'status' => 'active',
            'loyalty_points' => 350,
        ]);

        CustomerDocument::create([
            'customer_id' => $customer1->id,
            'document_type' => 'driving_license_front',
            'document_number' => $seedCountry . '-DL-2014-28911',
            'expiry_date' => Carbon::now()->addYears(5),
            'file_path' => 'documents/dl_sample_verified.png',
            'verification_status' => 'verified',
            'verified_by' => $adminUser->id,
            'verified_at' => now(),
        ]);

        // 13. Chart of Accounts
        $taxLabel = CountryProfile::taxLabel($seedCountry);
        $halfTax = round($stdTaxRate / 2, 2);

        $accounts = [
            ['code' => '1001', 'name' => 'Cash in Hand (Counter)', 'type' => 'asset'],
            ['code' => '1002', 'name' => 'Operating Current Bank Account', 'type' => 'asset'],
            ['code' => '1003', 'name' => 'Accounts Receivable (Customers)', 'type' => 'asset'],
            ['code' => '2001', 'name' => 'Customer Security Deposits Payable (Escrow)', 'type' => 'liability'],
            ['code' => '2002', 'name' => $seedCountry === 'IN' ? "CGST Output Tax Payable ({$halfTax}%)" : "{$taxLabel} Output Tax Payable (Component 1)", 'type' => 'liability'],
            ['code' => '2003', 'name' => $seedCountry === 'IN' ? "SGST Output Tax Payable ({$halfTax}%)" : "{$taxLabel} Output Tax Payable (Component 2)", 'type' => 'liability'],
            ['code' => '3001', 'name' => 'Share Capital / Owner Equity', 'type' => 'equity'],
            ['code' => '4001', 'name' => 'Self-Drive Vehicle Rental Income', 'type' => 'revenue'],
            ['code' => '4002', 'name' => 'Chauffeur Rental & Trip Income', 'type' => 'revenue'],
            ['code' => '4003', 'name' => 'Excess Distance & Late Fee Income', 'type' => 'revenue'],
            ['code' => '4004', 'name' => 'Damage Recovery Income', 'type' => 'revenue'],
            ['code' => '5001', 'name' => 'Vehicle Maintenance & Spare Parts', 'type' => 'expense'],
            ['code' => '5002', 'name' => 'Chauffeur Wages & Trip Allowances', 'type' => 'expense'],
            ['code' => '5003', 'name' => 'Fleet Insurance Premiums', 'type' => 'expense'],
            ['code' => '5004', 'name' => 'Fuel & Toll Disbursements', 'type' => 'expense'],
        ];

        foreach ($accounts as $acc) {
            ChartOfAccount::create([
                'company_id' => $company->id,
                'account_code' => $acc['code'],
                'account_name' => $acc['name'],
                'account_type' => $acc['type'],
                'is_system' => true,
                'is_active' => true,
            ]);
        }

        // 14. Seed Extended Real-World Bookings
        $this->call(BookingSeeder::class);
    }
}
