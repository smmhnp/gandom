<?php

namespace Database\Seeders;

use App\Models\FoodItem;
use App\Models\Recipe;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RecipeSeeder extends Seeder
{
    public function run(?User $user = null): void
    {
        $user = $user ?? User::first();
        if (!$user) {
            $user = User::factory()->create([
                'name' => 'Chef Alice',
                'email' => 'demo@kitchen.test',
            ]);
        }

        $foodMap = FoodItem::all()->keyBy('slug');
        $unitMap = Unit::all()->keyBy('symbol');

        $recipes = [
            [
                'title' => 'Zereshk Polo with Chicken',
                'description' => 'Fragrant Persian saffron rice paired with golden pan-seared chicken and tart barberries.',
                'servings' => 4,
                'preparation_time' => 20,
                'cooking_time' => 50,
                'difficulty' => 'medium',
                'instructions' => 'Sauté seasoned chicken until golden. Cook parboiled basmati rice layered with saffron butter. Serve garnished with caramelized barberries and pistachios.',
                'ingredients' => [
                    ['food' => 'chicken', 'qty' => 600, 'unit' => 'g', 'optional' => false, 'notes' => 'chicken breast fillets'],
                    ['food' => 'rice', 'qty' => 500, 'unit' => 'g', 'optional' => false, 'notes' => 'rinsed basmati rice'],
                    ['food' => 'onion', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'finely chopped'],
                    ['food' => 'butter', 'qty' => 50, 'unit' => 'g', 'optional' => false, 'notes' => 'melted for rice'],
                    ['food' => 'saffron', 'qty' => 0.5, 'unit' => 'g', 'optional' => false, 'notes' => 'bloomed in warm water'],
                    ['food' => 'vegetable-oil', 'qty' => 40, 'unit' => 'ml', 'optional' => false, 'notes' => 'for searing chicken'],
                    ['food' => 'salt', 'qty' => 10, 'unit' => 'g', 'optional' => false, 'notes' => 'to taste'],
                    ['food' => 'pistachio', 'qty' => 30, 'unit' => 'g', 'optional' => true, 'notes' => 'slivered for garnish'],
                ],
                'steps' => [
                    ['title' => 'Prep Chicken', 'desc' => 'Season chicken breast with salt, black pepper, and saffron water.', 'dur' => 10],
                    ['title' => 'Brown Aromatics', 'desc' => 'In a pot, heat vegetable oil and fry sliced onions until golden brown.', 'dur' => 15],
                    ['title' => 'Cook Chicken', 'desc' => 'Add the chicken to the pot with a splash of water, cover and simmer on low.', 'dur' => 35],
                    ['title' => 'Cook Saffron Rice', 'desc' => 'Parboil basmati rice, drain, layer in pot with butter and saffron, and steam for 35 mins.', 'dur' => 35],
                    ['title' => 'Plate & Serve', 'desc' => 'Mound golden saffron rice on a platter, top with tender chicken and garnish.', 'dur' => 5],
                ],
            ],
            [
                'title' => 'Classic Persian Omelette',
                'description' => 'A rustic, comforting breakfast staple made with ripe tomatoes, eggs, butter, and warm spices.',
                'servings' => 2,
                'preparation_time' => 10,
                'cooking_time' => 15,
                'difficulty' => 'easy',
                'instructions' => 'Gently cook tomatoes in melted butter with onions until saucy and concentrated, then fold in whisked fresh eggs.',
                'ingredients' => [
                    ['food' => 'egg', 'qty' => 4, 'unit' => 'piece', 'optional' => false, 'notes' => 'room temperature'],
                    ['food' => 'tomato', 'qty' => 400, 'unit' => 'g', 'optional' => false, 'notes' => 'grated or finely chopped'],
                    ['food' => 'onion', 'qty' => 1, 'unit' => 'piece', 'optional' => false, 'notes' => 'diced'],
                    ['food' => 'butter', 'qty' => 30, 'unit' => 'g', 'optional' => false, 'notes' => 'unsalted butter'],
                    ['food' => 'salt', 'qty' => 4, 'unit' => 'g', 'optional' => false, 'notes' => 'to taste'],
                    ['food' => 'black-pepper', 'qty' => 2, 'unit' => 'g', 'optional' => false, 'notes' => 'freshly cracked'],
                    ['food' => 'turmeric', 'qty' => 2, 'unit' => 'g', 'optional' => true, 'notes' => 'for warm color and aroma'],
                ],
                'steps' => [
                    ['title' => 'Caramelize Onion', 'desc' => 'Melt butter in skillet, add diced onions, and cook until translucent.', 'dur' => 5],
                    ['title' => 'Reduce Tomatoes', 'desc' => 'Add grated tomatoes, turmeric, salt, and pepper. Simmer until water evaporates into a thick sauce.', 'dur' => 10],
                    ['title' => 'Fold in Eggs', 'desc' => 'Crack eggs into the tomato sauce, gently fold until curds form to desired doneness.', 'dur' => 5],
                    ['title' => 'Serve', 'desc' => 'Serve hot with fresh flatbread and fresh herbs.', 'dur' => 2],
                ],
            ],
            [
                'title' => 'Ghormeh Sabzi Herb Stew',
                'description' => 'The crown jewel of Persian cuisine: braised beef with sautéed aromatic herbs, red kidney beans, and dried limes.',
                'servings' => 6,
                'preparation_time' => 30,
                'cooking_time' => 90,
                'difficulty' => 'hard',
                'instructions' => 'Slow simmer beef cubes with intensely sautéed herbs, plump kidney beans, and sour lime seasoning.',
                'ingredients' => [
                    ['food' => 'beef', 'qty' => 600, 'unit' => 'g', 'optional' => false, 'notes' => 'cut into 2cm cubes'],
                    ['food' => 'kidney-beans', 'qty' => 200, 'unit' => 'g', 'optional' => false, 'notes' => 'soaked or parboiled'],
                    ['food' => 'dried-herbs', 'qty' => 80, 'unit' => 'g', 'optional' => false, 'notes' => 'herbs mix (leek, parsley, fenugreek, coriander)'],
                    ['food' => 'onion', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'chopped'],
                    ['food' => 'vegetable-oil', 'qty' => 50, 'unit' => 'ml', 'optional' => false, 'notes' => 'for sautéing herbs and beef'],
                    ['food' => 'turmeric', 'qty' => 5, 'unit' => 'g', 'optional' => false, 'notes' => 'golden spice'],
                    ['food' => 'lemon', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'pierced dried or fresh lemon juice'],
                    ['food' => 'salt', 'qty' => 8, 'unit' => 'g', 'optional' => false, 'notes' => 'added toward end'],
                    ['food' => 'black-pepper', 'qty' => 3, 'unit' => 'g', 'optional' => true, 'notes' => 'freshly ground'],
                ],
                'steps' => [
                    ['title' => 'Fry Herbs', 'desc' => 'Slowly fry herb mix in oil over medium-low heat until dark green and fragrant.', 'dur' => 20],
                    ['title' => 'Sear Beef & Onions', 'desc' => 'In a separate dutch oven, brown onions, add turmeric, then sear beef cubes on all sides.', 'dur' => 15],
                    ['title' => 'Assemble & Simmer', 'desc' => 'Combine fried herbs, beef, and soaked kidney beans with 4 cups boiling water. Cover and simmer.', 'dur' => 60],
                    ['title' => 'Season & Reduce', 'desc' => 'Add pierced lemons and salt. Simmer uncovered on low until oil separates on top.', 'dur' => 25],
                ],
            ],
            [
                'title' => 'Pasta Bolognese',
                'description' => 'Al dente spaghetti tossed in a rich, slow-simmered beef, onion, garlic, and tomato ragù.',
                'servings' => 4,
                'preparation_time' => 15,
                'cooking_time' => 40,
                'difficulty' => 'medium',
                'instructions' => 'Brown seasoned ground beef with diced aromatics, simmer in rich tomato sauce, and serve over pasta with cheese.',
                'ingredients' => [
                    ['food' => 'spaghetti', 'qty' => 400, 'unit' => 'g', 'optional' => false, 'notes' => 'semolina spaghetti'],
                    ['food' => 'ground-beef', 'qty' => 400, 'unit' => 'g', 'optional' => false, 'notes' => 'lean ground beef'],
                    ['food' => 'onion', 'qty' => 1, 'unit' => 'piece', 'optional' => false, 'notes' => 'finely diced'],
                    ['food' => 'garlic', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'minced'],
                    ['food' => 'tomato-paste', 'qty' => 100, 'unit' => 'g', 'optional' => false, 'notes' => 'concentrated paste'],
                    ['food' => 'olive-oil', 'qty' => 30, 'unit' => 'ml', 'optional' => false, 'notes' => 'extra virgin olive oil'],
                    ['food' => 'salt', 'qty' => 8, 'unit' => 'g', 'optional' => false, 'notes' => 'divided for pasta and sauce'],
                    ['food' => 'black-pepper', 'qty' => 3, 'unit' => 'g', 'optional' => false, 'notes' => 'freshly cracked'],
                    ['food' => 'oregano', 'qty' => 3, 'unit' => 'g', 'optional' => true, 'notes' => 'dried oregano'],
                    ['food' => 'parmesan-cheese', 'qty' => 40, 'unit' => 'g', 'optional' => true, 'notes' => 'freshly grated for topping'],
                ],
                'steps' => [
                    ['title' => 'Sauté Base', 'desc' => 'Heat olive oil in pan, sauté onion and minced garlic until aromatic.', 'dur' => 6],
                    ['title' => 'Brown Beef', 'desc' => 'Add ground beef, breaking up with a wooden spoon until browned.', 'dur' => 10],
                    ['title' => 'Simmer Sauce', 'desc' => 'Stir in tomato paste, herbs, salt, pepper, and 1 cup of water. Simmer on low.', 'dur' => 20],
                    ['title' => 'Boil Pasta', 'desc' => 'Boil spaghetti in salted water until al dente, drain reserving some pasta water.', 'dur' => 10],
                    ['title' => 'Toss & Serve', 'desc' => 'Toss spaghetti in sauce, plate and dust with grated parmesan cheese.', 'dur' => 4],
                ],
            ],
            [
                'title' => 'Hearty Red Lentil Soup',
                'description' => 'A nourishing Mediterranean spiced lentil soup with sweet carrots, potatoes, and fragrant cumin.',
                'servings' => 4,
                'preparation_time' => 15,
                'cooking_time' => 30,
                'difficulty' => 'easy',
                'instructions' => 'Simmer red lentils with vegetables and spices, then blend until silky smooth.',
                'ingredients' => [
                    ['food' => 'lentils', 'qty' => 250, 'unit' => 'g', 'optional' => false, 'notes' => 'rinsed red lentils'],
                    ['food' => 'onion', 'qty' => 1, 'unit' => 'piece', 'optional' => false, 'notes' => 'diced'],
                    ['food' => 'carrot', 'qty' => 150, 'unit' => 'g', 'optional' => false, 'notes' => 'peeled and sliced'],
                    ['food' => 'potato', 'qty' => 200, 'unit' => 'g', 'optional' => false, 'notes' => 'peeled and cubed'],
                    ['food' => 'olive-oil', 'qty' => 25, 'unit' => 'ml', 'optional' => false, 'notes' => 'for pot base'],
                    ['food' => 'cumin', 'qty' => 4, 'unit' => 'g', 'optional' => false, 'notes' => 'ground cumin'],
                    ['food' => 'turmeric', 'qty' => 3, 'unit' => 'g', 'optional' => false, 'notes' => 'warm turmeric'],
                    ['food' => 'salt', 'qty' => 6, 'unit' => 'g', 'optional' => false, 'notes' => 'to taste'],
                    ['food' => 'lemon', 'qty' => 1, 'unit' => 'piece', 'optional' => true, 'notes' => 'for fresh squeeze on top'],
                ],
                'steps' => [
                    ['title' => 'Sauté Veggies', 'desc' => 'Sauté onion, carrot, and potato in olive oil with cumin and turmeric.', 'dur' => 8],
                    ['title' => 'Add Lentils & Water', 'desc' => 'Pour in red lentils and 5 cups of broth or water. Bring to a boil.', 'dur' => 5],
                    ['title' => 'Simmer', 'desc' => 'Cover and simmer on medium heat until lentils and potatoes are soft.', 'dur' => 20],
                    ['title' => 'Blend & Garnish', 'desc' => 'Blend with immersion blender until smooth, season with salt and fresh lemon juice.', 'dur' => 5],
                ],
            ],
            [
                'title' => 'Homemade Margherita Pizza',
                'description' => 'Crispy thin crust topped with rich tomato sauce, melted mozzarella, and fragrant oregano.',
                'servings' => 3,
                'preparation_time' => 40,
                'cooking_time' => 15,
                'difficulty' => 'medium',
                'instructions' => 'Knead active yeast dough, roll out thin, spread tomato sauce, scatter mozzarella and bake blistered hot.',
                'ingredients' => [
                    ['food' => 'flour', 'qty' => 300, 'unit' => 'g', 'optional' => false, 'notes' => 'all-purpose flour'],
                    ['food' => 'yeast', 'qty' => 7, 'unit' => 'g', 'optional' => false, 'notes' => 'instant dry yeast'],
                    ['food' => 'mozzarella-cheese', 'qty' => 200, 'unit' => 'g', 'optional' => false, 'notes' => 'shredded mozzarella'],
                    ['food' => 'tomato-paste', 'qty' => 80, 'unit' => 'g', 'optional' => false, 'notes' => 'seasoned for pizza sauce'],
                    ['food' => 'olive-oil', 'qty' => 20, 'unit' => 'ml', 'optional' => false, 'notes' => 'for crust and dough'],
                    ['food' => 'salt', 'qty' => 5, 'unit' => 'g', 'optional' => false, 'notes' => 'for dough'],
                    ['food' => 'oregano', 'qty' => 2, 'unit' => 'g', 'optional' => true, 'notes' => 'sprinkled on top'],
                ],
                'steps' => [
                    ['title' => 'Make Dough', 'desc' => 'Mix flour, yeast, warm water, salt, and olive oil. Knead until smooth and let rise.', 'dur' => 35],
                    ['title' => 'Shape Pizza', 'desc' => 'Roll dough onto a parchment-lined baking tray into a 30cm circle.', 'dur' => 8],
                    ['title' => 'Sauce & Cheese', 'desc' => 'Spread tomato paste mixed with olive oil, top with mozzarella and oregano.', 'dur' => 5],
                    ['title' => 'Bake', 'desc' => 'Bake at 220°C in a preheated oven until cheese is bubbling and crust is golden brown.', 'dur' => 14],
                ],
            ],
            [
                'title' => 'Beef & Potato Persian Stew (Tas Kebab)',
                'description' => 'Tender layered beef, sliced potatoes, and onions cooked in a spiced tomato broth.',
                'servings' => 4,
                'preparation_time' => 20,
                'cooking_time' => 60,
                'difficulty' => 'easy',
                'instructions' => 'Layer sliced meat, onions, and potatoes in a heavy pot, pour seasoned tomato sauce, and slow cook.',
                'ingredients' => [
                    ['food' => 'beef', 'qty' => 500, 'unit' => 'g', 'optional' => false, 'notes' => 'thinly sliced stew beef'],
                    ['food' => 'potato', 'qty' => 500, 'unit' => 'g', 'optional' => false, 'notes' => 'sliced into rounds'],
                    ['food' => 'onion', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'sliced into rounds'],
                    ['food' => 'tomato-paste', 'qty' => 60, 'unit' => 'g', 'optional' => false, 'notes' => 'dissolved in warm water'],
                    ['food' => 'vegetable-oil', 'qty' => 30, 'unit' => 'ml', 'optional' => false, 'notes' => 'for bottom of pot'],
                    ['food' => 'turmeric', 'qty' => 4, 'unit' => 'g', 'optional' => false, 'notes' => 'for spiced broth'],
                    ['food' => 'salt', 'qty' => 6, 'unit' => 'g', 'optional' => false, 'notes' => 'to taste'],
                    ['food' => 'black-pepper', 'qty' => 2, 'unit' => 'g', 'optional' => true, 'notes' => 'warm spice'],
                ],
                'steps' => [
                    ['title' => 'Layer Ingredients', 'desc' => 'Oil the pot base. Layer onions, seasoned beef slices, and potato rounds neatly.', 'dur' => 15],
                    ['title' => 'Prepare Broth', 'desc' => 'Mix tomato paste, turmeric, salt, pepper, and 1.5 cups water; pour over the layers.', 'dur' => 5],
                    ['title' => 'Simmer', 'desc' => 'Bring to a gentle boil, then cover tightly and simmer on low until potatoes and beef are tender.', 'dur' => 55],
                ],
            ],
            [
                'title' => 'Warm Honey Walnut Oatmeal',
                'description' => 'Creamy rolled oats simmered in warm milk, sweetened with raw honey, toasted walnuts, and cinnamon.',
                'servings' => 2,
                'preparation_time' => 5,
                'cooking_time' => 10,
                'difficulty' => 'easy',
                'instructions' => 'Simmer rolled oats in whole milk until creamy, top with honey drizzle, toasted walnuts, and cinnamon.',
                'ingredients' => [
                    ['food' => 'oats', 'qty' => 120, 'unit' => 'g', 'optional' => false, 'notes' => 'rolled oats'],
                    ['food' => 'milk', 'qty' => 400, 'unit' => 'ml', 'optional' => false, 'notes' => 'fresh cow milk'],
                    ['food' => 'honey', 'qty' => 30, 'unit' => 'g', 'optional' => false, 'notes' => 'drizzled on top'],
                    ['food' => 'walnut', 'qty' => 40, 'unit' => 'g', 'optional' => false, 'notes' => 'roughly crushed'],
                    ['food' => 'cinnamon', 'qty' => 2, 'unit' => 'g', 'optional' => true, 'notes' => 'ground cinnamon'],
                    ['food' => 'salt', 'qty' => 1, 'unit' => 'g', 'optional' => true, 'notes' => 'pinch to balance sweetness'],
                ],
                'steps' => [
                    ['title' => 'Simmer Oats', 'desc' => 'Combine milk, oats, and pinch of salt in small saucepan over medium heat.', 'dur' => 6],
                    ['title' => 'Thicken', 'desc' => 'Stir occasionally until oats are soft and porridge reaches creamy consistency.', 'dur' => 4],
                    ['title' => 'Garnish & Serve', 'desc' => 'Spoon into bowls, top generously with honey, crushed walnuts, and dusted cinnamon.', 'dur' => 2],
                ],
            ],
            [
                'title' => 'Garlic Butter Pan-Seared Salmon',
                'description' => 'Crispy skin salmon fillets basted in garlic lemon butter with cracked black pepper.',
                'servings' => 2,
                'preparation_time' => 10,
                'cooking_time' => 12,
                'difficulty' => 'easy',
                'instructions' => 'Sear seasoned salmon skin-side down until crisp, flip, and baste with melted garlic butter and lemon.',
                'ingredients' => [
                    ['food' => 'salmon', 'qty' => 360, 'unit' => 'g', 'optional' => false, 'notes' => '2 center-cut salmon fillets'],
                    ['food' => 'butter', 'qty' => 40, 'unit' => 'g', 'optional' => false, 'notes' => 'melted for basting'],
                    ['food' => 'garlic', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'crushed cloves'],
                    ['food' => 'lemon', 'qty' => 1, 'unit' => 'piece', 'optional' => false, 'notes' => 'halved for pan juice'],
                    ['food' => 'salt', 'qty' => 4, 'unit' => 'g', 'optional' => false, 'notes' => 'for seasoning'],
                    ['food' => 'black-pepper', 'qty' => 2, 'unit' => 'g', 'optional' => false, 'notes' => 'coarsely ground'],
                    ['food' => 'olive-oil', 'qty' => 15, 'unit' => 'ml', 'optional' => true, 'notes' => 'for initial pan sear'],
                ],
                'steps' => [
                    ['title' => 'Season Fillets', 'desc' => 'Pat salmon dry with paper towel, season skin and flesh generously with salt and pepper.', 'dur' => 4],
                    ['title' => 'Crisp Skin', 'desc' => 'Heat skillet on medium-high with a touch of olive oil, place salmon skin-down and press gently for 5 mins.', 'dur' => 6],
                    ['title' => 'Butter Baste', 'desc' => 'Flip salmon, drop in butter and crushed garlic cloves. Spoon foaming garlic butter over fillets for 3 mins.', 'dur' => 4],
                    ['title' => 'Finish with Lemon', 'desc' => 'Squeeze fresh lemon juice into pan, take off heat and serve immediately.', 'dur' => 2],
                ],
            ],
        ];

        foreach ($recipes as $rData) {
            $slugBase = Str::slug($rData['title']);
            $slug = $slugBase;
            $counter = 1;
            while (Recipe::where('user_id', $user->id)->where('slug', $slug)->exists()) {
                $slug = "{$slugBase}-{$counter}";
                $counter++;
            }

            $recipe = Recipe::create([
                'user_id' => $user->id,
                'title' => $rData['title'],
                'slug' => $slug,
                'description' => $rData['description'],
                'servings' => $rData['servings'],
                'preparation_time' => $rData['preparation_time'],
                'cooking_time' => $rData['cooking_time'],
                'difficulty' => $rData['difficulty'],
                'instructions' => $rData['instructions'],
            ]);

            foreach ($rData['ingredients'] as $ing) {
                $food = $foodMap->get($ing['food']);
                $unit = $unitMap->get($ing['unit']);

                if ($food && $unit) {
                    $recipe->ingredients()->create([
                        'food_item_id' => $food->id,
                        'quantity' => $ing['qty'],
                        'unit_id' => $unit->id,
                        'is_optional' => $ing['optional'],
                        'notes' => $ing['notes'] ?? null,
                    ]);
                }
            }

            foreach ($rData['steps'] as $idx => $step) {
                $recipe->steps()->create([
                    'step_number' => $idx + 1,
                    'title' => $step['title'],
                    'description' => $step['desc'],
                    'duration_minutes' => $step['dur'] ?? null,
                ]);
            }
        }
    }
}
