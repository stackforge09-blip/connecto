<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Locality;
use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class IndianGeographySeeder extends Seeder
{
    public function run(): void
    {
        $states = [
            ['Andhra Pradesh', 'AP', '37', 'state', [['Visakhapatnam', '0891', true], ['Vijayawada', '0866', true], ['Tirupati', '0877', false]]],
            ['Arunachal Pradesh', 'AR', '12', 'state', [['Itanagar', '0360', false]]],
            ['Assam', 'AS', '18', 'state', [['Guwahati', '0361', true], ['Silchar', '03842', false]]],
            ['Bihar', 'BR', '10', 'state', [['Patna', '0612', true], ['Gaya', '0631', false]]],
            ['Chhattisgarh', 'CG', '22', 'state', [['Raipur', '0771', true], ['Bilaspur', '07752', false]]],
            ['Goa', 'GA', '30', 'state', [['Panaji', '0832', true], ['Margao', '0832', false]]],
            ['Gujarat', 'GJ', '24', 'state', [['Ahmedabad', '079', true], ['Surat', '0261', true], ['Vadodara', '0265', true], ['Rajkot', '0281', false]]],
            ['Haryana', 'HR', '06', 'state', [['Gurugram', '0124', true], ['Faridabad', '0129', true], ['Panipat', '0180', false]]],
            ['Himachal Pradesh', 'HP', '02', 'state', [['Shimla', '0177', true], ['Dharamshala', '01892', false]]],
            ['Jharkhand', 'JH', '20', 'state', [['Ranchi', '0651', true], ['Jamshedpur', '0657', true]]],
            ['Karnataka', 'KA', '29', 'state', [['Bengaluru', '080', true], ['Mysuru', '0821', true], ['Mangaluru', '0824', false], ['Hubballi', '0836', false]]],
            ['Kerala', 'KL', '32', 'state', [['Kochi', '0484', true], ['Thiruvananthapuram', '0471', true], ['Kozhikode', '0495', false]]],
            ['Madhya Pradesh', 'MP', '23', 'state', [['Indore', '0731', true], ['Bhopal', '0755', true], ['Jabalpur', '0761', false]]],
            ['Maharashtra', 'MH', '27', 'state', [['Mumbai', '022', true], ['Pune', '020', true], ['Nagpur', '0712', true], ['Nashik', '0253', false], ['Thane', '022', true], ['Kolhapur', '0231', true], ['Sangli', '0233', false], ['Satara', '02162', false], ['Solapur', '0217', true], ['Aurangabad', '0240', true]]],
            ['Manipur', 'MN', '14', 'state', [['Imphal', '0385', false]]],
            ['Meghalaya', 'ML', '17', 'state', [['Shillong', '0364', false]]],
            ['Mizoram', 'MZ', '15', 'state', [['Aizawl', '0389', false]]],
            ['Nagaland', 'NL', '13', 'state', [['Kohima', '0370', false], ['Dimapur', '03862', false]]],
            ['Odisha', 'OD', '21', 'state', [['Bhubaneswar', '0674', true], ['Cuttack', '0671', false]]],
            ['Punjab', 'PB', '03', 'state', [['Ludhiana', '0161', true], ['Amritsar', '0183', true], ['Jalandhar', '0181', false]]],
            ['Rajasthan', 'RJ', '08', 'state', [['Jaipur', '0141', true], ['Jodhpur', '0291', true], ['Udaipur', '0294', false]]],
            ['Sikkim', 'SK', '11', 'state', [['Gangtok', '03592', false]]],
            ['Tamil Nadu', 'TN', '33', 'state', [['Chennai', '044', true], ['Coimbatore', '0422', true], ['Madurai', '0452', false]]],
            ['Telangana', 'TS', '36', 'state', [['Hyderabad', '040', true], ['Warangal', '0870', false]]],
            ['Tripura', 'TR', '16', 'state', [['Agartala', '0381', false]]],
            ['Uttar Pradesh', 'UP', '09', 'state', [['Lucknow', '0522', true], ['Noida', '0120', true], ['Kanpur', '0512', true], ['Varanasi', '0542', false], ['Agra', '0562', false]]],
            ['Uttarakhand', 'UK', '05', 'state', [['Dehradun', '0135', true], ['Haridwar', '01334', false]]],
            ['West Bengal', 'WB', '19', 'state', [['Kolkata', '033', true], ['Siliguri', '0353', false], ['Howrah', '033', false]]],
            // Union Territories
            ['Andaman and Nicobar Islands', 'AN', '35', 'union_territory', [['Sri Vijaya Puram', '03192', false]]],
            ['Chandigarh', 'CH', '04', 'union_territory', [['Chandigarh', '0172', true]]],
            ['Dadra and Nagar Haveli and Daman and Diu', 'DN', '26', 'union_territory', [['Daman', '0260', false], ['Silvassa', '0260', false]]],
            ['Delhi', 'DL', '07', 'union_territory', [['New Delhi', '011', true]]],
            ['Jammu and Kashmir', 'JK', '01', 'union_territory', [['Srinagar', '0194', true], ['Jammu', '0191', false]]],
            ['Ladakh', 'LA', '38', 'union_territory', [['Leh', '01982', false]]],
            ['Lakshadweep', 'LD', '31', 'union_territory', [['Kavaratti', '04896', false]]],
            ['Puducherry', 'PY', '34', 'union_territory', [['Puducherry', '0413', false]]],
        ];

        $localitiesByCity = [
            'Mumbai' => [
                ['Andheri West', '400053'],
                ['Bandra West', '400050'],
                ['Powai', '400076'],
                ['Dadar West', '400028'],
            ],
            'Pune' => [
                ['Kothrud', '411038'],
                ['Viman Nagar', '411014'],
                ['Baner', '411045'],
                ['Hinjewadi', '411057'],
            ],
            'Bengaluru' => [
                ['Koramangala', '560034'],
                ['Indiranagar', '560038'],
                ['Whitefield', '560066'],
                ['Jayanagar', '560041'],
            ],
            'New Delhi' => [
                ['Connaught Place', '110001'],
                ['Karol Bagh', '110005'],
                ['Lajpat Nagar', '110024'],
                ['Dwarka', '110075'],
            ],
            'Hyderabad' => [
                ['Banjara Hills', '500034'],
                ['Madhapur', '500081'],
                ['Gachibowli', '500032'],
            ],
            'Chennai' => [
                ['T. Nagar', '600017'],
                ['Anna Nagar', '600040'],
                ['Velachery', '600042'],
            ],
            'Ahmedabad' => [
                ['Navrangpura', '380009'],
                ['Satellite', '380015'],
                ['SG Highway', '380054'],
            ],
            'Kolhapur' => [
                ['Rajarampuri', '416008'],
                ['Shahupuri', '416001'],
                ['Tarabai Park', '416003'],
                ['Laxmipuri', '416002'],
                ['Nagala Park', '416003'],
                ['Udyamnagar', '416005'],
                ['Rukmininagar', '416013'],
                ['Kawala Naka', '416003'],
            ],
            'Kolkata' => [
                ['Salt Lake', '700091'],
                ['Park Street', '700016'],
                ['Ballygunge', '700019'],
            ],
        ];

        $stateOrder = 1;
        foreach ($states as [$stateName, $isoCode, $tinCode, $type, $cities]) {
            $state = State::query()->updateOrCreate(
                ['iso_code' => $isoCode],
                [
                    'name' => $stateName,
                    'slug' => Str::slug($stateName),
                    'tin_code' => $tinCode,
                    'type' => $type,
                    'is_active' => true,
                    'sort_order' => $stateOrder++,
                ]
            );

            $cityOrder = 1;
            foreach ($cities as [$cityName, $stdCode, $isMajor]) {
                $city = City::query()->updateOrCreate(
                    [
                        'state_id' => $state->id,
                        'slug' => Str::slug($cityName),
                    ],
                    [
                        'name' => $cityName,
                        'district_name' => $cityName,
                        'std_code' => $stdCode,
                        'is_major' => $isMajor,
                        'is_active' => true,
                        'sort_order' => $cityOrder++,
                    ]
                );

                foreach ($localitiesByCity[$cityName] ?? [] as [$localityName, $pincode]) {
                    Locality::query()->updateOrCreate(
                        [
                            'city_id' => $city->id,
                            'slug' => Str::slug($localityName),
                        ],
                        [
                            'name' => $localityName,
                            'pincode' => $pincode,
                            'is_active' => true,
                        ]
                    );
                }
            }
        }
    }
}
