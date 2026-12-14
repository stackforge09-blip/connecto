<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $taxonomy = [
            [
                'name' => 'Restaurants & Food',
                'icon' => 'bi-cup-hot',
                'lucide' => 'utensils',
                'featured' => true,
                'children' => ['Indian Restaurants', 'Cafes & Bakeries', 'Sweet Shops & Mithai', 'Cloud Kitchens'],
            ],
            [
                'name' => 'Healthcare & Clinics',
                'icon' => 'bi-heart-pulse',
                'lucide' => 'heart-pulse',
                'featured' => true,
                'children' => ['General Physicians', 'Dental Clinics', 'Pharmacies & Chemists', 'Diagnostic Labs'],
            ],
            [
                'name' => 'Home & Repair Services',
                'icon' => 'bi-tools',
                'lucide' => 'wrench',
                'featured' => true,
                'children' => ['Electricians', 'Plumbers', 'AC Repair & Servicing', 'Pest Control'],
            ],
            [
                'name' => 'Automobiles & Garages',
                'icon' => 'bi-car-front',
                'lucide' => 'car-front',
                'featured' => true,
                'children' => ['Car Service Centers', 'Two-Wheeler Workshops', 'Tyre & Battery Dealers'],
            ],
            [
                'name' => 'Education & Coaching',
                'icon' => 'bi-mortarboard',
                'lucide' => 'graduation-cap',
                'featured' => true,
                'children' => ['Competitive Exam Coaching', 'Computer Training Institutes', 'Preschools & Daycare'],
            ],
            [
                'name' => 'Real Estate & Interiors',
                'icon' => 'bi-building',
                'lucide' => 'building-2',
                'featured' => true,
                'children' => ['Property Consultants', 'Interior Designers', 'Packers & Movers'],
            ],
            [
                'name' => 'Beauty & Wellness',
                'icon' => 'bi-stars',
                'lucide' => 'sparkles',
                'featured' => true,
                'children' => ['Salons & Spas', 'Fitness Centers & Gyms', 'Yoga Studios'],
            ],
            [
                'name' => 'Electronics & IT',
                'icon' => 'bi-laptop',
                'lucide' => 'laptop',
                'featured' => true,
                'children' => ['Mobile & Laptop Repair', 'CCTV & Security Systems', 'Software & Web Agencies'],
            ],
            [
                'name' => 'Retail & Shopping',
                'icon' => 'bi-bag',
                'lucide' => 'shopping-bag',
                'featured' => false,
                'children' => ['Kirana & Supermarkets', 'Clothing & Boutiques', 'Jewellery Stores'],
            ],
            [
                'name' => 'Financial & Legal',
                'icon' => 'bi-briefcase',
                'lucide' => 'briefcase-business',
                'featured' => false,
                'children' => ['Chartered Accountants', 'GST & Tax Consultants', 'Advocates & Legal Advisors'],
            ],
        ];

        $order = 1;
        foreach ($taxonomy as $group) {
            $parent = Category::query()->updateOrCreate(
                ['slug' => Str::slug($group['name'])],
                [
                    'parent_id' => null,
                    'name' => $group['name'],
                    'description' => "Local {$group['name']} businesses and service providers across India.",
                    'icon_class' => $group['icon'],
                    'icon_name' => $group['lucide'],
                    'sort_order' => $order++,
                    'is_featured' => $group['featured'],
                    'is_active' => true,
                ]
            );

            $childOrder = 1;
            foreach ($group['children'] as $childName) {
                Category::query()->updateOrCreate(
                    ['slug' => Str::slug($childName)],
                    [
                        'parent_id' => $parent->id,
                        'name' => $childName,
                        'description' => "Verified {$childName} listings near you.",
                        'icon_class' => $group['icon'],
                        'icon_name' => $group['lucide'],
                        'sort_order' => $childOrder++,
                        'is_featured' => false,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
