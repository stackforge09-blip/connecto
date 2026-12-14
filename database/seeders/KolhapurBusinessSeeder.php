<?php

namespace Database\Seeders;

use App\Enums\BusinessStatus;
use App\Enums\VerificationStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use App\Models\User;
use App\Services\SubscriptionEntitlementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KolhapurBusinessSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('email', 'owner@helpconnect.in')->firstOrFail();
        $city = City::query()->where('slug', 'kolhapur')->whereHas('state', fn ($query) => $query->where('slug', 'maharashtra'))->firstOrFail();
        $namesByCategory = [
            'restaurants-food' => ['Panhala Spice House', 'Rajarampuri Tiffin Co.', 'Shahupuri Misal Ghar', 'Tarabai Park Coffee Room', 'Kolhapuri Thali Junction', 'Laxmipuri Bakers Lane', 'Rankala Lake View Cafe', 'Mahalaxmi Sweets & Snacks', 'Udyamnagar Family Restaurant', 'Nagala Park Dosa Studio'],
            'healthcare-clinics' => ['Aarogyam Multispeciality Clinic', 'Kolhapur Smile Dental Care', 'Shree Dhanwantari Hospital', 'Sahyadri Diagnostics', 'Rajarampuri Women’s Clinic', 'Shahupuri Children’s Care', 'Tarabai Park Physio Point', 'Laxmipuri Eye Centre', 'Mahalaxmi Pharmacy', 'CityCare Orthopaedics'],
            'home-repair-services' => ['Kolhapur QuickFix Electricians', 'Rajarampuri PipeCare', 'Shahupuri Home Assist', 'Tarabai Park AC Clinic', 'Laxmipuri PestGuard', 'Udyamnagar Doorstep Repairs', 'Nagala Park Appliance Care', 'Rankala PlumbRight', 'Mahalaxmi Modular Works', 'Kawala Naka Power Solutions'],
            'automobiles-garages' => ['Deccan Auto Garage', 'Rajarampuri Car Care', 'Shahupuri Tyre House', 'Tarabai Park Bike Works', 'Laxmipuri Bosch Service Point', 'Udyamnagar Wheel Alignment', 'Nagala Park Auto Hub', 'Rankala Road Battery Centre', 'Mahalaxmi Motors', 'Kawala Naka Dent & Paint'],
            'education-coaching' => ['Kolhapur Career Academy', 'Rajarampuri Scholar Classes', 'Shahupuri Bright Minds', 'Tarabai Park Coding Lab', 'Laxmipuri English Studio', 'Udyamnagar Commerce Point', 'Nagala Park Little Learners', 'Rankala Competitive Edge', 'Mahalaxmi Science Academy', 'Kawala Naka SkillWorks'],
            'real-estate-interiors' => ['Kolhapur Landmark Realty', 'Rajarampuri Space Studio', 'Shahupuri HomeScape Interiors', 'Tarabai Park Property Desk', 'Laxmipuri BuildCraft', 'Udyamnagar Nest Advisors', 'Nagala Park Urban Homes', 'Rankala Design Atelier', 'Mahalaxmi Realty Partners', 'Kawala Naka Decor House'],
            'beauty-wellness' => ['Rajarampuri Glow Studio', 'Shahupuri Wellness Lounge', 'Tarabai Park Fitness Club', 'Laxmipuri Lakme Style Point', 'Udyamnagar Yoga Circle', 'Nagala Park Beauty Bar', 'Rankala Vitality Gym', 'Mahalaxmi Unisex Salon', 'Kawala Naka Skin Studio', 'Kolhapur Pilates House'],
            'electronics-it' => ['Kolhapur TechCare', 'Rajarampuri Mobile Doctor', 'Shahupuri Smart CCTV', 'Tarabai Park Laptop Lab', 'Laxmipuri Digital Systems', 'Udyamnagar WebCraft Studio', 'Nagala Park Gadget World', 'Rankala Network Solutions', 'Mahalaxmi Printer Care', 'Kawala Naka IT Assist'],
            'retail-shopping' => ['Rajarampuri Daily Needs', 'Shahupuri Fashion Square', 'Tarabai Park HomeStore', 'Laxmipuri Kolhapuri Chappal House', 'Udyamnagar Value Mart', 'Nagala Park Kids Corner', 'Rankala Lifestyle Store', 'Mahalaxmi Gold Gallery', 'Kawala Naka Supermart', 'Kolhapur Handloom House'],
            'financial-legal' => ['Kolhapur GST Advisors', 'Rajarampuri Legal Desk', 'Shahupuri FinServe', 'Tarabai Park Tax Partners', 'Laxmipuri Compliance Point', 'Udyamnagar CA Associates', 'Nagala Park Loan Guidance', 'Rankala Advocates Chamber', 'Mahalaxmi Insurance Desk', 'Kawala Naka Business Counsel'],
        ];
        $localities = ['Rajarampuri', 'Shahupuri', 'Tarabai Park', 'Laxmipuri', 'Nagala Park', 'Udyamnagar', 'Rukmininagar', 'Kawala Naka', 'Rajarampuri', 'Shahupuri'];
        $pincodes = ['416008', '416001', '416003', '416002', '416003', '416005', '416013', '416003', '416008', '416001'];
        $entitlements = app(SubscriptionEntitlementService::class);

        DB::transaction(function () use ($namesByCategory, $city, $owner, $localities, $pincodes, $entitlements): void {
            foreach ($namesByCategory as $categorySlug => $names) {
                $category = Category::query()->where('slug', $categorySlug)->firstOrFail();
                foreach ($names as $index => $name) {
                    $slug = Str::slug($name).'-kolhapur';
                    $business = Business::query()->updateOrCreate(['slug' => $slug], [
                        'owner_id' => $owner->id,
                        'primary_category_id' => $category->id,
                        'state_id' => $city->state_id,
                        'city_id' => $city->id,
                        'name' => $name,
                        'description' => "Trusted {$category->name} business serving customers across Kolhapur with dependable local service.",
                        'primary_phone' => '+91987654'.str_pad((string) ($index + 10 + $category->id), 4, '0', STR_PAD_LEFT),
                        'email' => Str::slug($name).'@example.in',
                        'address_line_1' => 'Shop '.($index + 1).', '. $localities[$index] .', Kolhapur, Maharashtra',
                        'pincode' => $pincodes[$index],
                        'latitude' => 16.7050 + ($index * 0.0012),
                        'longitude' => 74.2433 + ($index * 0.0011),
                        'status' => BusinessStatus::Published,
                        'verification_status' => VerificationStatus::Verified,
                        'verified_at' => now(),
                        'average_rating' => 4.10 + (($index % 9) / 10),
                        'total_reviews' => 24 + ($index * 11),
                    ]);
                    $business->categories()->syncWithoutDetaching([$category->id => ['is_primary' => true]]);
                    if (! $business->activeSubscription()->exists()) {
                        $entitlements->activateFreePlan($business, $owner);
                    }
                }
            }
        });
    }
}
