<?php

namespace Database\Seeders;

use App\Models\CafeSetting;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PaymentAccount;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        CafeSetting::updateOrCreate(
            ['id' => 1],
            [
                'cafe_name' => 'Rak Cafe',
                'cafe_subtitle' => 'Cafe & Breakfast House',
                'primary_color' => '#b45309',
                'accent_color' => '#78350f',
                'currency' => 'ETB',
            ]
        );

        // Admin user (can log in with email or phone number)
        User::updateOrCreate(
            ['email' => 'admin@tejiha.com'],
            [
                'name' => 'Rak Cafe Admin',
                'phone' => '0911746063',
                'role' => 'admin',
                'password' => Hash::make('password123'),
            ]
        );

        $categoriesData = [
            [
                'name' => 'የፍስክ ምግቦች (Non-Fasting Dishes)',
                'slug' => 'non-fasting-dishes',
                'description' => 'Traditional Ethiopian meat, egg, and special breakfast dishes',
                'sort_order' => 1,
                'image' => 'menu/meat-dish.svg',
                'items' => [
                    ['title' => 'ጥብስ (Tibs)', 'description' => 'Sautéed tender beef strips with onions, green chili, and rosemary.', 'price' => 450],
                    ['title' => 'ዱለት (Dulet)', 'description' => 'Finely minced spiced tripe, liver, and lean beef with mitmita and butter.', 'price' => 350],
                    ['title' => 'ስጋ ፍርፍር (Siga Firfir)', 'description' => 'Shredded injera tossed in rich berbere beef sauce.', 'price' => 350],
                    ['title' => 'ስጋ ፍርፍር በእንቁላል (Siga Firfir with Egg)', 'description' => 'Beef firfir topped and scrambled with farm-fresh eggs.', 'price' => 400],
                    ['title' => 'እንቁላል ስልስ (Enkulal Silis)', 'description' => 'Spiced tomato and onion stew simmered with eggs.', 'price' => 300],
                    ['title' => 'እንቁላል ፍርፍር (Enkulal Firfir)', 'description' => 'Fluffy scrambled eggs mixed with spiced butter and injera or bread.', 'price' => 250],
                    ['title' => 'ቋንጣ ፍርፍር (Quanta Firfir)', 'description' => 'Traditional dried beef jerky cooked in berbere sauce and tossed with injera.', 'price' => 400],
                    ['title' => 'ስፔሻል ርጥብ (Special Ritib)', 'description' => 'Special soft bread dish enriched with spiced butter and toppings.', 'price' => 200],
                    ['title' => 'ስፔሻል ጨጨብሳ (Special Chechebsa)', 'description' => 'Warm flatbread pieces tossed in berbere, niter kibbeh, honey, and egg.', 'price' => 250],
                ],
            ],
            [
                'name' => 'የጾም ምግቦች (Fasting Dishes)',
                'slug' => 'fasting-dishes',
                'description' => 'Plant-based Ethiopian fasting dishes and fresh sides',
                'sort_order' => 2,
                'image' => 'menu/fasting-dish.svg',
                'items' => [
                    ['title' => 'ተጋቢኖ (Tegabino Shiro)', 'description' => 'Thick, bubbling spiced chickpea stew served hot in a clay pot.', 'price' => 300],
                    ['title' => 'ሽሮ ፈሰስ (Shiro Feses)', 'description' => 'Smooth, savory Ethiopian chickpea flour stew served with injera.', 'price' => 250],
                    ['title' => 'እንጀራ ፍርፍር (Injera Firfir)', 'description' => 'Tangy injera pieces soaked in spiced tomato and berbere sauce.', 'price' => 250],
                    ['title' => 'ችፕስ (Chips)', 'description' => 'Crispy golden potato fries lightly salted and served hot.', 'price' => 150],
                    ['title' => 'ቲማቲም ለብለብ (Timatim Lebleb)', 'description' => 'Pan-seared fresh tomatoes with onions, garlic, and green chili.', 'price' => 250],
                    ['title' => 'ርጥብ (Ritib)', 'description' => 'Classic fasting soft bread prepared with oil and mild spices.', 'price' => 150],
                    ['title' => 'ጨጨብሳ (Chechebsa)', 'description' => 'Crispy shredded flatbread seasoned with berbere and vegetable oil.', 'price' => 200],
                    ['title' => 'ፓስታ በአትክልት (Pasta with Vegetables)', 'description' => 'Spaghetti sautéed with fresh seasonal vegetables and herbs.', 'price' => 250],
                    ['title' => 'ፓስታ በስጎ (Pasta with Tomato Sauce)', 'description' => 'Pasta tossed in rich Ethiopian-style spiced tomato sauce.', 'price' => 250],
                    ['title' => 'ፉል (Ful)', 'description' => 'Slow-cooked fava beans mashed with onions, tomatoes, and green chili.', 'price' => 200],
                    ['title' => 'ስፔሻል ፉል (Special Ful)', 'description' => 'Loaded fava bean bowl topped with extra avocado, tomato, and spices.', 'price' => 250],
                    ['title' => 'ቃጠሎ (Katelo)', 'description' => 'Spicy toasted injera snack with berbere and oil.', 'price' => 150],
                    ['title' => 'ሳምቡሳ (Sambusa)', 'description' => 'Crispy golden pastry filled with spiced lentils and herbs.', 'price' => 50],
                ],
            ],
            [
                'name' => 'ቀዝቃዛ መጠጦች (Cold Drinks)',
                'slug' => 'cold-drinks',
                'description' => 'Chilled yogurt, bottled water, and traditional Ethiopian juices',
                'sort_order' => 3,
                'image' => 'menu/cold-drink.svg',
                'items' => [
                    ['title' => 'እርጎ ትንሹ (Ergo Small)', 'description' => 'Fresh chilled traditional Ethiopian yogurt (small cup).', 'price' => 100],
                    ['title' => 'እርጎ ትንሹ በማር/ቸኮሌት (Ergo Small w/ Honey or Chocolate)', 'description' => 'Chilled small yogurt drizzled with pure honey or chocolate.', 'price' => 150],
                    ['title' => 'እርጎ ትልቁ (Ergo Large)', 'description' => 'Fresh chilled traditional Ethiopian yogurt (large cup).', 'price' => 140],
                    ['title' => 'እርጎ ትልቁ በማር/ቸኮሌት (Ergo Large w/ Honey or Chocolate)', 'description' => 'Chilled large yogurt drizzled with pure honey or chocolate.', 'price' => 160],
                    ['title' => 'ውሃ ግማሽ ሊ (Water 0.5L)', 'description' => 'Chilled 500ml bottled spring water.', 'price' => 50],
                    ['title' => 'ውሃ 1 ሊትር (Water 1L)', 'description' => 'Chilled 1 liter bottled spring water.', 'price' => 60],
                    ['title' => 'ውሃ 2 ሊትር (Water 2L)', 'description' => 'Chilled 2 liter bottled spring water.', 'price' => 70],
                    ['title' => 'በሶ ጁስ (Besso Juice)', 'description' => 'Refreshing roasted barley drink blended cold.', 'price' => 140],
                    ['title' => 'በሶ ጁስ በማር (Besso Juice with Honey)', 'description' => 'Cold roasted barley drink sweetened with natural honey.', 'price' => 160],
                    ['title' => 'ጤና ጁስ (Tena Juice)', 'description' => 'Nutritious house-blended traditional grain and fruit drink.', 'price' => 150],
                    ['title' => 'ጤና ጁስ በማር (Tena Juice with Honey)', 'description' => 'House-blended Tena juice sweetened with natural Ethiopian honey.', 'price' => 170],
                ],
            ],
            [
                'name' => 'ትኩስ መጠጦች (Hot Drinks)',
                'slug' => 'hot-drinks',
                'description' => 'Freshly brewed Ethiopian coffee, tea, macchiato, and spiced infusions',
                'sort_order' => 4,
                'image' => 'menu/hot-drink.svg',
                'items' => [
                    ['title' => 'ቡና (Buna / Coffee)', 'description' => 'Freshly roasted traditional Ethiopian black coffee.', 'price' => 50],
                    ['title' => 'ሻይ (Shai / Tea)', 'description' => 'Hot Ethiopian spiced black tea.', 'price' => 40],
                    ['title' => 'ወተት (Wetet / Milk)', 'description' => 'Steamed fresh whole milk served hot.', 'price' => 70],
                    ['title' => 'ማኪያቶ (Macchiato)', 'description' => 'Rich espresso layered with steamed milk foam.', 'price' => 70],
                    ['title' => 'ቀሽር (Qeshir / Ginger Tea)', 'description' => 'Warming ginger and spice infusion.', 'price' => 60],
                    ['title' => 'ለውዝ (Lewz / Peanut Tea)', 'description' => 'Creamy hot roasted peanut spiced tea.', 'price' => 70],
                ],
            ],
        ];

        $seededItems = [];

        foreach ($categoriesData as $catData) {
            $category = Category::updateOrCreate(
                ['slug' => $catData['slug']],
                [
                    'name' => $catData['name'],
                    'description' => $catData['description'],
                    'sort_order' => $catData['sort_order'],
                    'is_active' => true,
                ]
            );

            foreach ($catData['items'] as $idx => $itemData) {
                $item = MenuItem::updateOrCreate(
                    [
                        'category_id' => $category->id,
                        'title' => $itemData['title'],
                    ],
                    [
                        'description' => $itemData['description'],
                        'price' => $itemData['price'],
                        'image_path' => $catData['image'],
                        'is_available' => true,
                        'sort_order' => $idx + 1,
                    ]
                );
                $seededItems[] = $item;
            }
        }

        // Seed Payment Accounts (TeleBirr & CBE from attached menu)
        PaymentAccount::updateOrCreate(
            ['provider_name' => 'TeleBirr', 'account_number' => '0911746063'],
            [
                'account_type' => 'mobile_money',
                'account_holder' => 'Teji-Ha Cafe',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        PaymentAccount::updateOrCreate(
            ['provider_name' => 'CBE', 'account_number' => '1000104430744'],
            [
                'account_type' => 'bank',
                'account_holder' => 'Teji-Ha Cafe',
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        // Seed Dining Tables
        $tables = [
            ['name' => 'Table 1', 'table_number' => 'T1', 'capacity' => 4, 'qr_token' => 'tejiha-table-1'],
            ['name' => 'Table 2', 'table_number' => 'T2', 'capacity' => 4, 'qr_token' => 'tejiha-table-2'],
            ['name' => 'Table 3', 'table_number' => 'T3', 'capacity' => 2, 'qr_token' => 'tejiha-table-3'],
            ['name' => 'Table 4', 'table_number' => 'T4', 'capacity' => 6, 'qr_token' => 'tejiha-table-4'],
            ['name' => 'VIP Corner', 'table_number' => 'VIP1', 'capacity' => 8, 'qr_token' => 'tejiha-vip-1'],
            ['name' => 'Patio 1', 'table_number' => 'P1', 'capacity' => 4, 'qr_token' => 'tejiha-patio-1'],
        ];

        $seededTables = [];
        foreach ($tables as $t) {
            $seededTables[] = DiningTable::updateOrCreate(
                ['table_number' => $t['table_number']],
                [
                    'name' => $t['name'],
                    'capacity' => $t['capacity'],
                    'qr_token' => $t['qr_token'],
                    'is_active' => true,
                ]
            );
        }

        // Seed sample orders only if none exist yet
        if (Order::count() === 0 && count($seededItems) >= 4 && count($seededTables) >= 2) {
            $order1 = Order::create([
                'order_number' => 'ORD-1001',
                'dining_table_id' => $seededTables[0]->id,
                'table_label' => $seededTables[0]->name,
                'customer_name' => 'Abebe',
                'customer_phone' => '0911223344',
                'notes' => 'Less spicy please',
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'payment_method' => 'telebirr',
                'total_amount' => 520,
            ]);
            $order1->items()->createMany([
                [
                    'menu_item_id' => $seededItems[0]->id, // Tibs 450
                    'title_snapshot' => $seededItems[0]->title,
                    'unit_price' => 450,
                    'quantity' => 1,
                    'subtotal' => 450,
                ],
                [
                    'menu_item_id' => $seededItems[36]->id, // Macchiato 70
                    'title_snapshot' => $seededItems[36]->title,
                    'unit_price' => 70,
                    'quantity' => 1,
                    'subtotal' => 70,
                ],
            ]);

            $order2 = Order::create([
                'order_number' => 'ORD-1002',
                'dining_table_id' => $seededTables[1]->id,
                'table_label' => $seededTables[1]->name,
                'customer_name' => 'Sara',
                'status' => 'preparing',
                'payment_status' => 'paid',
                'payment_method' => 'cbe',
                'total_amount' => 390,
            ]);
            $order2->items()->createMany([
                [
                    'menu_item_id' => $seededItems[9]->id, // Tegabino 300
                    'title_snapshot' => $seededItems[9]->title,
                    'unit_price' => 300,
                    'quantity' => 1,
                    'subtotal' => 300,
                ],
                [
                    'menu_item_id' => $seededItems[33]->id, // Buna 50
                    'title_snapshot' => $seededItems[33]->title,
                    'unit_price' => 50,
                    'quantity' => 1,
                    'subtotal' => 50,
                ],
                [
                    'menu_item_id' => $seededItems[34]->id, // Shai 40
                    'title_snapshot' => $seededItems[34]->title,
                    'unit_price' => 40,
                    'quantity' => 1,
                    'subtotal' => 40,
                ],
            ]);
        }
    }
}
