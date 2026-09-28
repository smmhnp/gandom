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
                'name' => 'سرآشپز دمو',
                'email' => 'demo@kitchen.test',
            ]);
        }

        $foodMap = FoodItem::all()->keyBy('slug');
        $unitMap = Unit::all()->keyBy('symbol');

        $recipes = [
            [
                'title' => 'زرشک پلو با مرغ مجلسی',
                'description' => 'برنج اصیل ایرانی زعفرانی همراه با مرغ سرخ‌شده زعفرانی و زرشک معطر تفت‌داده با خلال پسته.',
                'servings' => 4,
                'preparation_time' => 20,
                'cooking_time' => 50,
                'difficulty' => 'medium',
                'instructions' => 'تکه‌های مرغ را با زعفران و ادویه تفت دهید. برنج را آبکش کرده و دم کنید. زرشک را با کمی کره تفت داده و غذا را تزیین و سرو کنید.',
                'ingredients' => [
                    ['food' => 'chicken', 'qty' => 600, 'unit' => 'g', 'optional' => false, 'notes' => 'سینه یا ران مرغ'],
                    ['food' => 'rice', 'qty' => 500, 'unit' => 'g', 'optional' => false, 'notes' => 'برنج باسماتی شسته‌شده'],
                    ['food' => 'onion', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'نگینی خرد شده'],
                    ['food' => 'butter', 'qty' => 50, 'unit' => 'g', 'optional' => false, 'notes' => 'کره حیوانی برای برنج و زرشک'],
                    ['food' => 'saffron', 'qty' => 0.5, 'unit' => 'g', 'optional' => false, 'notes' => 'دم‌کرده با یخ یا آب جوش'],
                    ['food' => 'vegetable-oil', 'qty' => 40, 'unit' => 'ml', 'optional' => false, 'notes' => 'برای سرخ کردن مرغ'],
                    ['food' => 'salt', 'qty' => 10, 'unit' => 'g', 'optional' => false, 'notes' => 'به مقدار لازم'],
                    ['food' => 'pistachio', 'qty' => 30, 'unit' => 'g', 'optional' => true, 'notes' => 'خلال پسته برای تزیین'],
                ],
                'steps' => [
                    ['title' => 'مرینیت مرغ', 'desc' => 'مرغ را با نمک، فلفل سیاه و زعفران دم‌کرده مزه‌دار کنید.', 'dur' => 10],
                    ['title' => 'تفت دادن پیاز', 'desc' => 'پیازها را در روغن تا حد طلایی شدن تفت دهید.', 'dur' => 15],
                    ['title' => 'پخت مرغ', 'desc' => 'مرغ‌ها را همراه با کمی آب و پیاز داغ با شعله ملایم بپزید تا مغزپخت شوند.', 'dur' => 35],
                    ['title' => 'دم کردن چلو زعفرانی', 'desc' => 'برنج را آبکش کرده و همراه با کره و زعفران دم بگذارید.', 'dur' => 35],
                    ['title' => 'تزیین و سرو', 'desc' => 'زرشک و خلال پسته را تفت داده و روی دیس چلو تزیین کنید.', 'dur' => 5],
                ],
            ],
            [
                'title' => 'املت سنتی گوجه‌فرنگی',
                'description' => 'املت لذیذ قهوه‌خانه‌ای با گوجه‌های پوره شده، تخم‌مرغ تازه، کره و فلفل سیاه.',
                'servings' => 2,
                'preparation_time' => 10,
                'cooking_time' => 15,
                'difficulty' => 'easy',
                'instructions' => 'گوجه‌ها را در کره تفت داده تا آب آن کشیده و سرخ شود، سپس تخم‌مرغ‌ها را افزوده و مخلوط کنید.',
                'ingredients' => [
                    ['food' => 'egg', 'qty' => 4, 'unit' => 'piece', 'optional' => false, 'notes' => 'هم‌دمای محیط'],
                    ['food' => 'tomato', 'qty' => 400, 'unit' => 'g', 'optional' => false, 'notes' => 'پوره یا نگینی ریز شده'],
                    ['food' => 'onion', 'qty' => 1, 'unit' => 'piece', 'optional' => false, 'notes' => 'نگینی ریز'],
                    ['food' => 'butter', 'qty' => 30, 'unit' => 'g', 'optional' => false, 'notes' => 'کره حیوانی'],
                    ['food' => 'salt', 'qty' => 4, 'unit' => 'g', 'optional' => false, 'notes' => 'به مقدار لازم'],
                    ['food' => 'black-pepper', 'qty' => 2, 'unit' => 'g', 'optional' => false, 'notes' => 'تازه آسیاب شده'],
                    ['food' => 'turmeric', 'qty' => 2, 'unit' => 'g', 'optional' => true, 'notes' => 'زردچوبه برای رنگ و عطر دلپذیر'],
                ],
                'steps' => [
                    ['title' => 'تفت دادن پیاز', 'desc' => 'کره را ذوب کرده و پیاز نگینی را تا مرحله نرم شدن تفت دهید.', 'dur' => 5],
                    ['title' => 'سرخ کردن گوجه', 'desc' => 'گوجه پوره شده، زردچوبه، نمک و فلفل را اضافه کرده تا آب گوجه کاملاً کشیده و روغنی شود.', 'dur' => 10],
                    ['title' => 'افزودن تخم‌مرغ', 'desc' => 'تخم‌مرغ‌ها را روی گوجه شکسته و به آرامی هم بزنید تا پخته شود.', 'dur' => 5],
                    ['title' => 'سرو', 'desc' => 'همراه با نان سنگک یا بربری داغ و سبزی خوردن میل بفرمایید.', 'dur' => 2],
                ],
            ],
            [
                'title' => 'قرمه سبزی جا افتاده',
                'description' => 'خورش اصیل و پرطرفدار ایرانی با سبزی‌های سرخ‌شده معطر، گوشت گوساله یا گوسفندی، لوبیا قرمز و لیمو عمانی.',
                'servings' => 6,
                'preparation_time' => 30,
                'cooking_time' => 90,
                'difficulty' => 'hard',
                'instructions' => 'سبزی را با حرارت ملایم خوب سرخ کنید. گوشت را با پیاز و ادویه تفت دهید و همراه لوبیا و لیمو عمانی بپزید تا خورش به روغن بیفتد.',
                'ingredients' => [
                    ['food' => 'beef', 'qty' => 600, 'unit' => 'g', 'optional' => false, 'notes' => 'خرد شده خورشتی ۲ سانتی‌متری'],
                    ['food' => 'kidney-beans', 'qty' => 200, 'unit' => 'g', 'optional' => false, 'notes' => 'خیسانده‌شده'],
                    ['food' => 'dried-herbs', 'qty' => 80, 'unit' => 'g', 'optional' => false, 'notes' => 'سبزی قرمه (تره، جعفری، گشنیز، شنبلیله)'],
                    ['food' => 'onion', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'نگینی خرد شده'],
                    ['food' => 'vegetable-oil', 'qty' => 50, 'unit' => 'ml', 'optional' => false, 'notes' => 'برای سرخ کردن سبزی و گوشت'],
                    ['food' => 'turmeric', 'qty' => 5, 'unit' => 'g', 'optional' => false, 'notes' => 'زردچوبه'],
                    ['food' => 'lemon', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'لیمو عمانی سوراخ‌شده یا آبلیمو تازه'],
                    ['food' => 'salt', 'qty' => 8, 'unit' => 'g', 'optional' => false, 'notes' => 'در انتهای پخت اضافه شود'],
                    ['food' => 'black-pepper', 'qty' => 3, 'unit' => 'g', 'optional' => true, 'notes' => 'فلفل سیاه تازه آسیاب‌شده'],
                ],
                'steps' => [
                    ['title' => 'سرخ کردن سبزی', 'desc' => 'سبزی قرمه را با حوصله در روغن سرخ کنید تا تیره و معطر شود.', 'dur' => 20],
                    ['title' => 'تفت گوشت و پیاز', 'desc' => 'پیاز را تفت داده، زردچوبه و گوشت خورشتی را اضافه کرده و خوب سرخ کنید.', 'dur' => 15],
                    ['title' => 'پخت خورش', 'desc' => 'سبزی، گوشت، لوبیا قرمز و آب جوش را در قابلمه ریخته و بگذارید آرام بجوشد.', 'dur' => 60],
                    ['title' => 'جا افتادن و روغن انداختن', 'desc' => 'لیمو عمانی و نمک را افزوده و با شعله کم اجازه دهید خورش کاملاً جا بیفتد.', 'dur' => 25],
                ],
            ],
            [
                'title' => 'پاستا بلونز گوشت و گوجه',
                'description' => 'اسپاگتی آلدنته با سس راگوی غنی از گوشت چرخ‌کرده، سیر، رب گوجه‌فرنگی و ادویه‌های معطر ایتالیایی.',
                'servings' => 4,
                'preparation_time' => 15,
                'cooking_time' => 40,
                'difficulty' => 'medium',
                'instructions' => 'گوشت چرخ‌کرده را با سیر و پیاز سرخ کنید، در سس غلیظ گوجه بپزید و با پاستا و پنیر پارمزان مخلوط نمایید.',
                'ingredients' => [
                    ['food' => 'spaghetti', 'qty' => 400, 'unit' => 'g', 'optional' => false, 'notes' => 'اسپاگتی باکیفیت'],
                    ['food' => 'ground-beef', 'qty' => 400, 'unit' => 'g', 'optional' => false, 'notes' => 'گوشت چرخ‌کرده کم‌چرب'],
                    ['food' => 'onion', 'qty' => 1, 'unit' => 'piece', 'optional' => false, 'notes' => 'نگینی ریز'],
                    ['food' => 'garlic', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'حبه سیر له‌شده'],
                    ['food' => 'tomato-paste', 'qty' => 100, 'unit' => 'g', 'optional' => false, 'notes' => 'رب گوجه‌فرنگی غلیظ'],
                    ['food' => 'olive-oil', 'qty' => 30, 'unit' => 'ml', 'optional' => false, 'notes' => 'روغن زیتون بکر'],
                    ['food' => 'salt', 'qty' => 8, 'unit' => 'g', 'optional' => false, 'notes' => 'برای پاستا و سس'],
                    ['food' => 'black-pepper', 'qty' => 3, 'unit' => 'g', 'optional' => false, 'notes' => 'فلفل سیاه آسیاب‌شده'],
                    ['food' => 'oregano', 'qty' => 3, 'unit' => 'g', 'optional' => true, 'notes' => 'پونه کوهی (اورگانو) خشک'],
                    ['food' => 'parmesan-cheese', 'qty' => 40, 'unit' => 'g', 'optional' => true, 'notes' => 'پنیر پارمزان رنده‌شده'],
                ],
                'steps' => [
                    ['title' => 'تفت دادن پیاز و سیر', 'desc' => 'روغن زیتون را گرم کرده، پیاز و سیر را تا معطر شدن تفت دهید.', 'dur' => 6],
                    ['title' => 'سرخ کردن گوشت', 'desc' => 'گوشت چرخ‌کرده را اضافه کرده و هم بزنید تا کاملاً بپزد و تیره شود.', 'dur' => 10],
                    ['title' => 'آماده‌سازی سس', 'desc' => 'رب، اورگانو، نمک، فلفل و یک لیوان آب را افزوده و روی حرارت کم بگذارید جا بیفتد.', 'dur' => 20],
                    ['title' => 'پخت اسپاگتی', 'desc' => 'اسپاگتی را در آب جوش نمک‌دار بجوشانید و آبکش کنید.', 'dur' => 10],
                    ['title' => 'مخلوط کردن و سرو', 'desc' => 'پاستا را با سس مخلوط کرده و با پنیر پارمزان تزیین و سرو کنید.', 'dur' => 5],
                ],
            ],
            [
                'title' => 'پیتزا مارگاریتا خانگی',
                'description' => 'پیتزای اصیل با خمیر ترد و نازک، سس گوجه‌فرنگی مخصوص، پنیر موزارلا کش‌دار و عطر اورگانو.',
                'servings' => 3,
                'preparation_time' => 40,
                'cooking_time' => 15,
                'difficulty' => 'medium',
                'instructions' => 'خمیر را باز کنید، سس گوجه و موزارلا را پهن کرده و در فر داغ بپزید تا برشته و طلایی شود.',
                'ingredients' => [
                    ['food' => 'flour', 'qty' => 300, 'unit' => 'g', 'optional' => false, 'notes' => 'آرد نان یا همه‌منظوره'],
                    ['food' => 'yeast', 'qty' => 7, 'unit' => 'g', 'optional' => false, 'notes' => 'خمیرمایه فوری'],
                    ['food' => 'mozzarella-cheese', 'qty' => 200, 'unit' => 'g', 'optional' => false, 'notes' => 'پنیر موزارلا رنده‌شده'],
                    ['food' => 'tomato-paste', 'qty' => 80, 'unit' => 'g', 'optional' => false, 'notes' => 'سس گوجه مخصوص پیتزا'],
                    ['food' => 'olive-oil', 'qty' => 20, 'unit' => 'ml', 'optional' => false, 'notes' => 'برای خمیر و سطح پیتزا'],
                    ['food' => 'salt', 'qty' => 5, 'unit' => 'g', 'optional' => false, 'notes' => 'برای خمیر'],
                    ['food' => 'oregano', 'qty' => 2, 'unit' => 'g', 'optional' => true, 'notes' => 'اورگانو خشک برای روی پیتزا'],
                ],
                'steps' => [
                    ['title' => 'ورز دادن خمیر', 'desc' => 'آرد، خمیرمایه، آب ولرم، نمک و روغن زیتون را مخلوط کرده و ورز دهید تا استراحت کند.', 'dur' => 35],
                    ['title' => 'پهن کردن خمیر', 'desc' => 'خمیر را به شکل دایره‌ای ۳۰ سانتی‌متری باز کنید.', 'dur' => 8],
                    ['title' => 'پهن کردن سس و پنیر', 'desc' => 'سس گوجه، پنیر موزارلا و پونه کوهی را روی خمیر پخش کنید.', 'dur' => 5],
                    ['title' => 'پخت در فر', 'desc' => 'در فر با دمای ۲۲۰ درجه سانتی‌گراد بپزید تا پنیر حباب زده و لبه‌ها طلایی شوند.', 'dur' => 14],
                ],
            ],
            [
                'title' => 'تاس کباب گوشت و سیب‌زمینی سنتی',
                'description' => 'لایه‌های لذیذ گوشت، سیب‌زمینی و پیاز که در سس گوجه‌فرنگی و زعفران آرام پخته می‌شوند.',
                'servings' => 4,
                'preparation_time' => 20,
                'cooking_time' => 60,
                'difficulty' => 'easy',
                'instructions' => 'گوشت، پیاز و سیب‌زمینی حلقه‌شده را لایه‌لایه در قابلمه بچینید، سس معطر را ریخته و با شعله ملایم بپزید.',
                'ingredients' => [
                    ['food' => 'beef', 'qty' => 500, 'unit' => 'g', 'optional' => false, 'notes' => 'گوشت ورقه‌شده خورشتی'],
                    ['food' => 'potato', 'qty' => 500, 'unit' => 'g', 'optional' => false, 'notes' => 'حلقه‌حلقه برش‌خورده'],
                    ['food' => 'onion', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'حلقه‌حلقه برش‌خورده'],
                    ['food' => 'tomato-paste', 'qty' => 60, 'unit' => 'g', 'optional' => false, 'notes' => 'حل‌شده در آب گرم'],
                    ['food' => 'vegetable-oil', 'qty' => 30, 'unit' => 'ml', 'optional' => false, 'notes' => 'برای کف قابلمه'],
                    ['food' => 'turmeric', 'qty' => 4, 'unit' => 'g', 'optional' => false, 'notes' => 'برای سس معطر'],
                    ['food' => 'salt', 'qty' => 6, 'unit' => 'g', 'optional' => false, 'notes' => 'به میزان لازم'],
                    ['food' => 'black-pepper', 'qty' => 2, 'unit' => 'g', 'optional' => true, 'notes' => 'فلفل سیاه'],
                ],
                'steps' => [
                    ['title' => 'چیدن لایه‌ها', 'desc' => 'کف قابلمه را چرب کرده، لایه‌های پیاز، گوشت و سیب‌زمینی را مرتب بچینید.', 'dur' => 15],
                    ['title' => 'تهیه سس', 'desc' => 'رب گوجه، زردچوبه، نمک، فلفل و ۱.۵ لیوان آب را مخلوط کرده روی مواد بریزید.', 'dur' => 5],
                    ['title' => 'پخت آرام', 'desc' => 'درب قابلمه را بسته و روی شعله ملایم بگذارید تا گوشت و سیب‌زمینی کاملاً نرم و پخته شوند.', 'dur' => 55],
                ],
            ],
            [
                'title' => 'اوتمیل مقوی جو دوسر با عسل و گردو',
                'description' => 'صبحانه مقوی و لذیذ با جو دوسر پرک پخته‌شده در شیر گرم، عسل طبیعی، گردوی خردشده و دارچین.',
                'servings' => 2,
                'preparation_time' => 5,
                'cooking_time' => 10,
                'difficulty' => 'easy',
                'instructions' => 'جو دوسر را در شیر بپزید تا غلیظ شود، سپس با عسل، گردو و پودر دارچین تزیین و سرو فرمایید.',
                'ingredients' => [
                    ['food' => 'oats', 'qty' => 120, 'unit' => 'g', 'optional' => false, 'notes' => 'جو دوسر پرک'],
                    ['food' => 'milk', 'qty' => 400, 'unit' => 'ml', 'optional' => false, 'notes' => 'شیر تازه کم‌چرب یا پرچرب'],
                    ['food' => 'honey', 'qty' => 30, 'unit' => 'g', 'optional' => false, 'notes' => 'عسل طبیعی'],
                    ['food' => 'walnut', 'qty' => 40, 'unit' => 'g', 'optional' => false, 'notes' => 'مغز گردوی خردشده'],
                    ['food' => 'cinnamon', 'qty' => 2, 'unit' => 'g', 'optional' => true, 'notes' => 'پودر دارچین'],
                    ['food' => 'salt', 'qty' => 1, 'unit' => 'g', 'optional' => true, 'notes' => 'یک پنس نمک برای تعادل طعم'],
                ],
                'steps' => [
                    ['title' => 'پخت جو دوسر', 'desc' => 'شیر، جو دوسر و یک پنس نمک را در ظرف ریخته و روی حرارت متوسط بگذارید.', 'dur' => 6],
                    ['title' => 'غلیظ شدن', 'desc' => 'گاهی هم بزنید تا بافت آن خامه‌ای و نرم شود.', 'dur' => 4],
                    ['title' => 'تزیین و نوش جان', 'desc' => 'در کاسه کشیده و با عسل، مغز گردو و دارچین میل نمایید.', 'dur' => 2],
                ],
            ],
            [
                'title' => 'ماهی سالمون با سس کره و سیر و لیمو',
                'description' => 'فیله سالمون با پوست برشته طلایی و لطیف، آغشته به سس کره، سیر له‌شده و آب لیمو ترش تازه.',
                'servings' => 2,
                'preparation_time' => 10,
                'cooking_time' => 12,
                'difficulty' => 'easy',
                'instructions' => 'فیله‌های سالمون را از سمت پوست سرخ کنید، برگردانید و کره سیر و لیمو را روی آن بریزید.',
                'ingredients' => [
                    ['food' => 'salmon', 'qty' => 360, 'unit' => 'g', 'optional' => false, 'notes' => '۲ تکه فیله سالمون تازه'],
                    ['food' => 'butter', 'qty' => 40, 'unit' => 'g', 'optional' => false, 'notes' => 'کره حیوانی برای سس'],
                    ['food' => 'garlic', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'حبه سیر له‌شده'],
                    ['food' => 'lemon', 'qty' => 1, 'unit' => 'piece', 'optional' => false, 'notes' => 'لیمو ترش تازه'],
                    ['food' => 'salt', 'qty' => 4, 'unit' => 'g', 'optional' => false, 'notes' => 'برای مزه‌دار کردن'],
                    ['food' => 'black-pepper', 'qty' => 2, 'unit' => 'g', 'optional' => false, 'notes' => 'فلفل سیاه نیم‌کوب'],
                    ['food' => 'olive-oil', 'qty' => 15, 'unit' => 'ml', 'optional' => true, 'notes' => 'برای تفت اولیه در تابه'],
                ],
                'steps' => [
                    ['title' => 'مزه‌دار کردن فیله', 'desc' => 'فیله‌ها را خشک کرده و با نمک و فلفل سیاه مزه‌دار کنید.', 'dur' => 4],
                    ['title' => 'برشته کردن پوست', 'desc' => 'روغن زیتون را در تابه گرم کرده و سالمون را از سمت پوست ۵ دقیقه تفت دهید.', 'dur' => 6],
                    ['title' => 'افزودن کره و سیر', 'desc' => 'سالمون را برگردانده، کره و سیر را اضافه کنید و سس کره را روی ماهی بریزید.', 'dur' => 4],
                    ['title' => 'چاشنی لیمو', 'desc' => 'آب لیمو ترش تازه را در تابه چکانده و بلافاصله سرو کنید.', 'dur' => 2],
                ],
            ],
        ];

        foreach ($recipes as $rData) {
            $slugBase = Str::slug($rData['title']);
            if (empty($slugBase)) {
                $slugBase = 'recipe-' . Str::random(6);
            }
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
