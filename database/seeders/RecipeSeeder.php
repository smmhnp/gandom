<?php

namespace Database\Seeders;

use App\Models\FoodItem;
use App\Models\Recipe;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use InvalidArgumentException;

class RecipeSeeder extends Seeder
{
    public function run(?User $user = null): void
    {
        if (! $user) {
            throw new InvalidArgumentException('Recipe seeding requires an explicitly selected user.');
        }

        $foodMap = FoodItem::all()->keyBy('slug');
        $unitMap = Unit::all()->keyBy('symbol');

        $recipes = [
            [
                'title' => 'زرشک پلو با مرغ مجلسی زعفرانی',
                'description' => 'برنج اصیل ایرانی زعفرانی همراه با مرغ سرخ‌شده زعفرانی و زرشک معطر تفت‌داده با خلال پسته.',
                'servings' => 4,
                'preparation_time' => 20,
                'cooking_time' => 50,
                'difficulty' => 'medium',
                'instructions' => 'تکه‌های مرغ را با زعفران و ادویه تفت دهید. برنج را آبکش کرده و دم کنید. زرشک را با کره تفت داده و روی دیس چلو تزیین کنید.',
                'ingredients' => [
                    ['food' => 'chicken', 'qty' => 600, 'unit' => 'g', 'optional' => false, 'notes' => 'سینه یا ران مرغ'],
                    ['food' => 'rice', 'qty' => 500, 'unit' => 'g', 'optional' => false, 'notes' => 'برنج طارم شسته‌شده'],
                    ['food' => 'onion', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'نگینی خرد شده'],
                    ['food' => 'butter', 'qty' => 50, 'unit' => 'g', 'optional' => false, 'notes' => 'کره حیوانی برای برنج و زرشک'],
                    ['food' => 'saffron', 'qty' => 0.5, 'unit' => 'g', 'optional' => false, 'notes' => 'دم‌کرده غلیظ'],
                    ['food' => 'barberry', 'qty' => 50, 'unit' => 'g', 'optional' => false, 'notes' => 'زرشک شسته‌شده'],
                    ['food' => 'vegetable-oil', 'qty' => 40, 'unit' => 'ml', 'optional' => false, 'notes' => 'برای سرخ کردن مرغ'],
                    ['food' => 'salt', 'qty' => 10, 'unit' => 'g', 'optional' => false, 'notes' => 'به مقدار لازم'],
                    ['food' => 'pistachio', 'qty' => 30, 'unit' => 'g', 'optional' => true, 'notes' => 'خلال پسته برای تزیین'],
                ],
                'steps' => [
                    ['title' => 'مرینیت مرغ', 'desc' => 'مرغ را با نمک، فلفل سیاه و زعفران دم‌کرده مزه‌دار کنید.', 'dur' => 10],
                    ['title' => 'تفت دادن پیاز', 'desc' => 'پیازها را در روغن تا حد طلایی شدن تفت دهید.', 'dur' => 15],
                    ['title' => 'پخت مرغ', 'desc' => 'مرغ‌ها را همراه با کمی آب و پیاز داغ با شعله ملایم بپزید تا مغزپخت شوند.', 'dur' => 35],
                    ['title' => 'دم کردن چلو زعفرانی', 'desc' => 'برنج را آبکش کرده و همراه با کره و زعفران دم بگذارید.', 'dur' => 35],
                    ['title' => 'تزیین و سرو', 'desc' => 'زرشک و خلال پسته را با کره تفت داده و روی دیس چلو تزیین کنید.', 'dur' => 5],
                ],
            ],
            [
                'title' => 'قرمه سبزی جا افتاده با لیمو عمانی',
                'description' => 'خورش اصیل و پرطرفدار ایرانی با سبزی‌های سرخ‌شده معطر، گوشت خورشتی، لوبیا قرمز و لیمو عمانی ترش.',
                'servings' => 6,
                'preparation_time' => 30,
                'cooking_time' => 90,
                'difficulty' => 'hard',
                'instructions' => 'سبزی را با حرارت ملایم خوب سرخ کنید. گوشت را با پیاز و ادویه تفت دهید و همراه لوبیا و لیمو عمانی بپزید تا به روغن بیفتد.',
                'ingredients' => [
                    ['food' => 'beef', 'qty' => 600, 'unit' => 'g', 'optional' => false, 'notes' => 'خرد شده خورشتی ۲ سانتی‌متری'],
                    ['food' => 'kidney-beans', 'qty' => 200, 'unit' => 'g', 'optional' => false, 'notes' => 'خیسانده‌شده'],
                    ['food' => 'dried-herbs', 'qty' => 80, 'unit' => 'g', 'optional' => false, 'notes' => 'سبزی قرمه سرخ‌شده'],
                    ['food' => 'onion', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'نگینی خرد شده'],
                    ['food' => 'vegetable-oil', 'qty' => 50, 'unit' => 'ml', 'optional' => false, 'notes' => 'برای سرخ کردن'],
                    ['food' => 'turmeric', 'qty' => 5, 'unit' => 'g', 'optional' => false, 'notes' => 'زردچوبه'],
                    ['food' => 'dried-lime', 'qty' => 3, 'unit' => 'piece', 'optional' => false, 'notes' => 'لیمو عمانی سوراخ‌شده'],
                    ['food' => 'salt', 'qty' => 8, 'unit' => 'g', 'optional' => false, 'notes' => 'در انتهای پخت اضافه شود'],
                    ['food' => 'black-pepper', 'qty' => 3, 'unit' => 'g', 'optional' => true, 'notes' => 'فلفل سیاه آسیاب‌شده'],
                ],
                'steps' => [
                    ['title' => 'سرخ کردن سبزی', 'desc' => 'سبزی قرمه را با حوصله در روغن سرخ کنید تا تیره و معطر شود.', 'dur' => 20],
                    ['title' => 'تفت گوشت و پیاز', 'desc' => 'پیاز را تفت داده، زردچوبه و گوشت خورشتی را اضافه کرده و خوب تفت دهید.', 'dur' => 15],
                    ['title' => 'پخت خورش', 'desc' => 'سبزی، گوشت، لوبیا قرمز و آب جوش را در قابلمه ریخته و بگذارید آرام بجوشد.', 'dur' => 60],
                    ['title' => 'جا افتادن و روغن انداختن', 'desc' => 'لیمو عمانی و نمک را افزوده و با شعله ملایم اجازه دهید خورش کاملاً جا بیفتد.', 'dur' => 25],
                ],
            ],
            [
                'title' => 'خورش قیمه سیب‌زمینی سنتی با لپه و زعفران',
                'description' => 'خورش اصیل نذری ایرانی با گوشت خورشتی، لپه تفت‌داده، لیمو عمانی، دارچین، زعفران و سیب‌زمینی ترد خلالی.',
                'servings' => 5,
                'preparation_time' => 25,
                'cooking_time' => 75,
                'difficulty' => 'medium',
                'instructions' => 'لپه را تفت دهید، گوشت را با پیاز و رب گوجه سرخ کنید، با لیمو عمانی و ادویه بپزید و با سیب‌زمینی سرخ‌شده سرو فرمایید.',
                'ingredients' => [
                    ['food' => 'beef', 'qty' => 500, 'unit' => 'g', 'optional' => false, 'notes' => 'گوشت قیمه‌ای خردشده'],
                    ['food' => 'split-peas', 'qty' => 150, 'unit' => 'g', 'optional' => false, 'notes' => 'لپه خیسانده‌شده'],
                    ['food' => 'onion', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'نگینی ریز'],
                    ['food' => 'potato', 'qty' => 400, 'unit' => 'g', 'optional' => false, 'notes' => 'خلالی خردشده برای سرخ کردن'],
                    ['food' => 'tomato-paste', 'qty' => 70, 'unit' => 'g', 'optional' => false, 'notes' => 'رب گوجه غلیظ'],
                    ['food' => 'dried-lime', 'qty' => 3, 'unit' => 'piece', 'optional' => false, 'notes' => 'لیمو عمانی سوراخ‌شده'],
                    ['food' => 'saffron', 'qty' => 0.3, 'unit' => 'g', 'optional' => false, 'notes' => 'زعفران دم‌کرده'],
                    ['food' => 'cinnamon', 'qty' => 2, 'unit' => 'g', 'optional' => true, 'notes' => 'چوب یا پودر دارچین'],
                    ['food' => 'vegetable-oil', 'qty' => 60, 'unit' => 'ml', 'optional' => false, 'notes' => 'برای سرخ کردن سیب‌زمینی و خورش'],
                    ['food' => 'turmeric', 'qty' => 4, 'unit' => 'g', 'optional' => false, 'notes' => 'زردچوبه'],
                    ['food' => 'salt', 'qty' => 8, 'unit' => 'g', 'optional' => false, 'notes' => 'به میزان لازم'],
                ],
                'steps' => [
                    ['title' => 'تفت لپه و پیاز', 'desc' => 'پیاز را تفت داده، لپه را اضافه کرده و چند دقیقه تفت دهید تا هنگام پخت وا نرود.', 'dur' => 10],
                    ['title' => 'تفت گوشت و رب', 'desc' => 'گوشت قیمه‌ای را اضافه کرده، با زردچوبه و فلفل تفت دهید، سپس رب گوجه را تفت دهید تا رنگ باز کند.', 'dur' => 15],
                    ['title' => 'پخت خورش', 'desc' => 'آب جوش اضافه کرده و اجازه دهید گوشت و لپه با حرارت ملایم بپزند.', 'dur' => 45],
                    ['title' => 'افزودن چاشنی', 'desc' => 'لیمو عمانی، زعفران دم‌کرده و دارچین را اضافه کنید تا خورش جا بیفتد.', 'dur' => 20],
                    ['title' => 'سرخ کردن سیب‌زمینی و سرو', 'desc' => 'سیب‌زمینی‌ها را در روغن داغ سرخ کرده و هنگام سرو روی خورش قرار دهید.', 'dur' => 10],
                ],
            ],
            [
                'title' => 'خورش فسنجان اصیل با مغز گردو و رب انار',
                'description' => 'خورش اشرافی ایرانی با گردوی ساییده‌شده روغن‌انداخته، مرغ نرم زعفرانی و رب انار ملس ترش و شیرین.',
                'servings' => 5,
                'preparation_time' => 30,
                'cooking_time' => 120,
                'difficulty' => 'hard',
                'instructions' => 'گردوی چرخ‌شده را با آب سرد آرام بپزید تا روغن بیندازد، رب انار را افزوده و با مرغ زعفرانی بگذارید غلیظ و جا افتاده شود.',
                'ingredients' => [
                    ['food' => 'walnut', 'qty' => 350, 'unit' => 'g', 'optional' => false, 'notes' => 'گردوی چرخ‌شده یا آسیاب‌شده'],
                    ['food' => 'chicken', 'qty' => 600, 'unit' => 'g', 'optional' => false, 'notes' => 'تکه‌های فیله یا ران مرغ'],
                    ['food' => 'pomegranate-molasses', 'qty' => 120, 'unit' => 'g', 'optional' => false, 'notes' => 'رب انار ملس'],
                    ['food' => 'onion', 'qty' => 1, 'unit' => 'piece', 'optional' => false, 'notes' => 'رنده‌شده ریز'],
                    ['food' => 'sugar', 'qty' => 30, 'unit' => 'g', 'optional' => true, 'notes' => 'برای تنظیم طعم ملس به دلخواه'],
                    ['food' => 'saffron', 'qty' => 0.3, 'unit' => 'g', 'optional' => false, 'notes' => 'دم‌کرده'],
                    ['food' => 'salt', 'qty' => 5, 'unit' => 'g', 'optional' => false, 'notes' => 'به میزان لازم'],
                    ['food' => 'black-pepper', 'qty' => 2, 'unit' => 'g', 'optional' => true, 'notes' => 'فلفل سیاه'],
                ],
                'steps' => [
                    ['title' => 'تفت گردو و پیاز', 'desc' => 'پیاز رنده‌شده را بدون روغن با گردوی چرخ‌شده کمی تفت دهید تا عطر آن بلند شود.', 'dur' => 10],
                    ['title' => 'روغن انداختن گردو', 'desc' => 'آب سرد یا یخ اضافه کرده و با حرارت بسیار کم بگذارید بجوشد تا روغن پس دهد.', 'dur' => 60],
                    ['title' => 'افزودن رب انار', 'desc' => 'رب انار ملس، نمک و کمی شکر را اضافه کرده تا رنگ خورش تیره و شکلاتی شود.', 'dur' => 20],
                    ['title' => 'اضافه کردن مرغ', 'desc' => 'مرغ را با زعفران جداگانه تفت داده و به خورش اضافه کنید تا کاملاً مغزپخت و غلیظ شود.', 'dur' => 30],
                ],
            ],
            [
                'title' => 'کشک بادمجان لذیذ با نعنا داغ و سیر داغ',
                'description' => 'پیش‌غذای بی‌نظیر ایرانی با بادمجان‌های سرخ‌شده و له‌شده، کشک سنتی غلیظ، گردو و پیاز داغ کاراملی.',
                'servings' => 4,
                'preparation_time' => 20,
                'cooking_time' => 30,
                'difficulty' => 'easy',
                'instructions' => 'بادمجان‌ها را سرخ کرده و بکوبید. با پیاز داغ، سیر داغ، نعنا داغ و کشک مخلوط کرده و گرم سرو کنید.',
                'ingredients' => [
                    ['food' => 'eggplant', 'qty' => 1000, 'unit' => 'g', 'optional' => false, 'notes' => 'بادمجان قلمی پوست‌کنده'],
                    ['food' => 'kashk', 'qty' => 150, 'unit' => 'g', 'optional' => false, 'notes' => 'کشک سنتی غلیظ'],
                    ['food' => 'onion', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'خلالی خردشده برای پیاز داغ'],
                    ['food' => 'garlic', 'qty' => 4, 'unit' => 'piece', 'optional' => false, 'notes' => 'سیر له‌شده برای سیر داغ'],
                    ['food' => 'dried-mint', 'qty' => 15, 'unit' => 'g', 'optional' => false, 'notes' => 'نعنا خشک معطر'],
                    ['food' => 'walnut', 'qty' => 60, 'unit' => 'g', 'optional' => false, 'notes' => 'گردوی خردشده'],
                    ['food' => 'turmeric', 'qty' => 3, 'unit' => 'g', 'optional' => false, 'notes' => 'زردچوبه'],
                    ['food' => 'vegetable-oil', 'qty' => 60, 'unit' => 'ml', 'optional' => false, 'notes' => 'برای سرخ کردن'],
                    ['food' => 'salt', 'qty' => 4, 'unit' => 'g', 'optional' => false, 'notes' => 'با احتیاط به دلیل شوری کشک'],
                ],
                'steps' => [
                    ['title' => 'سرخ کردن بادمجان', 'desc' => 'بادمجان‌ها را ورقه‌ای در روغن سرخ کنید تا کاملاً نرم و طلایی شوند.', 'dur' => 15],
                    ['title' => 'تهیه سیر داغ، پیاز داغ و نعنا داغ', 'desc' => 'پیاز و سیر را جداگانه سرخ کرده و در انتهای نعنا خشک را چند ثانیه تفت دهید.', 'dur' => 10],
                    ['title' => 'له کردن و ترکیب', 'desc' => 'بادمجان‌ها را با گوشت‌کوب بکوبید، نصف پیاز داغ و سیر داغ و کشک را اضافه کنید.', 'dur' => 10],
                    ['title' => 'تزیین و سرو', 'desc' => 'در ظرف کشیده، با کشک، گردو، سیر داغ و نعنا داغ تزیین فرمایید.', 'dur' => 5],
                ],
            ],
            [
                'title' => 'کوکو سبزی مجلسی با زرشک و گردو',
                'description' => 'غذای محبوب و سریع ایرانی با سبزی‌های معطر تازه، تخم‌مرغ مزرعه، گردوی دندان‌گیر و زرشک سرخ.',
                'servings' => 4,
                'preparation_time' => 15,
                'cooking_time' => 20,
                'difficulty' => 'easy',
                'instructions' => 'سبزی کوکو را با تخم‌مرغ، سیر، ادویه، زرشک و گردو مخلوط کنید و در روغن داغ سرخ فرمایید.',
                'ingredients' => [
                    ['food' => 'kookoo-herbs', 'qty' => 500, 'unit' => 'g', 'optional' => false, 'notes' => 'سبزی کوکو ساطوری و خشک‌شده'],
                    ['food' => 'egg', 'qty' => 5, 'unit' => 'piece', 'optional' => false, 'notes' => 'تخم‌مرغ تازه'],
                    ['food' => 'walnut', 'qty' => 50, 'unit' => 'g', 'optional' => false, 'notes' => 'گردوی خردشده'],
                    ['food' => 'barberry', 'qty' => 30, 'unit' => 'g', 'optional' => false, 'notes' => 'زرشک پفکی'],
                    ['food' => 'garlic', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'حبه سیر رنده‌شده'],
                    ['food' => 'turmeric', 'qty' => 3, 'unit' => 'g', 'optional' => false, 'notes' => 'زردچوبه'],
                    ['food' => 'salt', 'qty' => 5, 'unit' => 'g', 'optional' => false, 'notes' => 'به مقدار لازم'],
                    ['food' => 'black-pepper', 'qty' => 2, 'unit' => 'g', 'optional' => false, 'notes' => 'فلفل سیاه'],
                    ['food' => 'vegetable-oil', 'qty' => 50, 'unit' => 'ml', 'optional' => false, 'notes' => 'برای تابه'],
                ],
                'steps' => [
                    ['title' => 'ترکیب مایه کوکو', 'desc' => 'تخم‌مرغ‌ها را با نمک، فلفل، زردچوبه و سیر هم بزنید تا یکدست شود.', 'dur' => 5],
                    ['title' => 'افزودن سبزی و مغزیجات', 'desc' => 'سبزی کوکو، گردوی خردشده و زرشک را اضافه کرده و خوب هم بزنید.', 'dur' => 5],
                    ['title' => 'سرخ کردن کوکو', 'desc' => 'روغن را در تابه داغ کرده، مایه را یکدست بریزید و با درب بسته بگذارید ببندد.', 'dur' => 12],
                    ['title' => 'برگرداندن و برشته شدن', 'desc' => 'کوکو را برش داده و برگردانید تا طرف دیگر نیز طلایی و ترد شود.', 'dur' => 8],
                ],
            ],
            [
                'title' => 'آش رشته اصیل سنتی تهرانی',
                'description' => 'کاسه‌ای از گرما و عطر با سبزی‌های معطر آشی، حبوبات پخته‌شده، رشته آشی، کشک و نعنا داغ فراوان.',
                'servings' => 6,
                'preparation_time' => 30,
                'cooking_time' => 60,
                'difficulty' => 'medium',
                'instructions' => 'حبوبات را پخته، سبزی آش و پیاز داغ را بیفزایید. در آخر رشته آشی را اضافه کرده تا لعاب بیندازد و با کشک تزیین کنید.',
                'ingredients' => [
                    ['food' => 'reshteh', 'qty' => 250, 'unit' => 'g', 'optional' => false, 'notes' => 'رشته آشی باکیفیت'],
                    ['food' => 'aash-herbs', 'qty' => 500, 'unit' => 'g', 'optional' => false, 'notes' => 'سبزی آش خردشده'],
                    ['food' => 'chickpeas', 'qty' => 100, 'unit' => 'g', 'optional' => false, 'notes' => 'نخود پخته‌شده'],
                    ['food' => 'pinto-beans', 'qty' => 100, 'unit' => 'g', 'optional' => false, 'notes' => 'لوبیا چیتی پخته'],
                    ['food' => 'lentils', 'qty' => 100, 'unit' => 'g', 'optional' => false, 'notes' => 'عدس'],
                    ['food' => 'kashk', 'qty' => 200, 'unit' => 'g', 'optional' => false, 'notes' => 'کشک سنتی'],
                    ['food' => 'onion', 'qty' => 3, 'unit' => 'piece', 'optional' => false, 'notes' => 'برای پیاز داغ مجلسی'],
                    ['food' => 'garlic', 'qty' => 4, 'unit' => 'piece', 'optional' => false, 'notes' => 'برای سیر داغ'],
                    ['food' => 'dried-mint', 'qty' => 20, 'unit' => 'g', 'optional' => false, 'notes' => 'نعنا داغ'],
                    ['food' => 'turmeric', 'qty' => 5, 'unit' => 'g', 'optional' => false, 'notes' => 'زردچوبه'],
                    ['food' => 'vegetable-oil', 'qty' => 50, 'unit' => 'ml', 'optional' => false, 'notes' => 'برای داغی‌ها'],
                    ['food' => 'salt', 'qty' => 5, 'unit' => 'g', 'optional' => false, 'notes' => 'به میزان لازم'],
                ],
                'steps' => [
                    ['title' => 'پخت حبوبات و سبزی', 'desc' => 'حبوبات پخته را با عدس و سبزی آش در آب جوش ریخته و بگذارید بپزند.', 'dur' => 30],
                    ['title' => 'افزودن پیاز داغ و زردچوبه', 'desc' => 'نیمی از پیاز داغ و سیر داغ را به آش اضافه کنید تا عطر بگیرد.', 'dur' => 10],
                    ['title' => 'ریختن رشته آشی', 'desc' => 'رشته‌ها را از وسط نصف کرده و در آش بریزید، آرام هم بزنید تا باز شود و لعاب بیندازد.', 'dur' => 20],
                    ['title' => 'تزیین با کشک و نعنا داغ', 'desc' => 'در ظرف کشیده و با کشک، نعنا داغ، سیر داغ و پیاز داغ تزیین کنید.', 'dur' => 5],
                ],
            ],
            [
                'title' => 'لوبیا پلو زعفرانی با گوشت تکه‌ای و ته‌دیگ',
                'description' => 'پلو مخلوط اصیل با برنج طارم، گوشت خورشتی نرم، لوبیا سبز تازه، رب گوجه‌فرنگی، دارچین و زعفران فراوان.',
                'servings' => 5,
                'preparation_time' => 25,
                'cooking_time' => 60,
                'difficulty' => 'medium',
                'instructions' => 'مایه گوشت و لوبیا سبز را با رب و دارچین آماده کنید، برنج را آبکش کرده، لایه‌لایه بچینید و دم بگذارید.',
                'ingredients' => [
                    ['food' => 'rice', 'qty' => 500, 'unit' => 'g', 'optional' => false, 'notes' => 'برنج باسماتی یا طارم'],
                    ['food' => 'beef', 'qty' => 400, 'unit' => 'g', 'optional' => false, 'notes' => 'گوشت تکه‌ای خورشتی ریز'],
                    ['food' => 'green-beans', 'qty' => 350, 'unit' => 'g', 'optional' => false, 'notes' => 'لوبیا سبز خردشده یک سانتی'],
                    ['food' => 'onion', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'نگینی خردشده'],
                    ['food' => 'tomato-paste', 'qty' => 80, 'unit' => 'g', 'optional' => false, 'notes' => 'رب گوجه‌فرنگی'],
                    ['food' => 'saffron', 'qty' => 0.4, 'unit' => 'g', 'optional' => false, 'notes' => 'زعفران دم‌کرده'],
                    ['food' => 'cinnamon', 'qty' => 3, 'unit' => 'g', 'optional' => false, 'notes' => 'پودر دارچین اعلا'],
                    ['food' => 'butter', 'qty' => 40, 'unit' => 'g', 'optional' => false, 'notes' => 'کره برای روی پلو'],
                    ['food' => 'vegetable-oil', 'qty' => 40, 'unit' => 'ml', 'optional' => false, 'notes' => 'برای ته‌دیگ و تفت'],
                    ['food' => 'salt', 'qty' => 8, 'unit' => 'g', 'optional' => false, 'notes' => 'به میزان لازم'],
                    ['food' => 'black-pepper', 'qty' => 2, 'unit' => 'g', 'optional' => true, 'notes' => 'فلفل سیاه'],
                ],
                'steps' => [
                    ['title' => 'تفت گوشت و پیاز', 'desc' => 'پیاز را تفت داده، گوشت را با فلفل سیاه اضافه کنید و تفت دهید تا بپزد.', 'dur' => 15],
                    ['title' => 'افزودن لوبیا سبز و رب', 'desc' => 'لوبیا سبز تفت‌داده، رب گوجه، دارچین و زعفران را اضافه کرده و بگذارید سس غلیظ شود.', 'dur' => 15],
                    ['title' => 'آبکش برنج و لایه‌لایه چیدن', 'desc' => 'برنج را زنده آبکش کنید. کف دیگ ته‌دیگ چیده، لایه‌لایه برنج و مایه لوبیا پلو را بریزید.', 'dur' => 10],
                    ['title' => 'دم کردن', 'desc' => 'کره را روی برنج گذاشته و به مدت ۴۰ دقیقه دم بگذارید.', 'dur' => 40],
                ],
            ],
            [
                'title' => 'میرزا قاسمی دودی اصیل گیلانی',
                'description' => 'غذای محبوب شمالی با بادمجان‌های کبابی دودی، پوره گوجه‌فرنگی تازه، سیر فراوان و تخم‌مرغ تازه.',
                'servings' => 3,
                'preparation_time' => 20,
                'cooking_time' => 20,
                'difficulty' => 'easy',
                'instructions' => 'بادمجان کبابی را ساطوری کنید. با سیر و گوجه‌فرنگی تفت دهید و تخم‌مرغ را در انتها اضافه کنید.',
                'ingredients' => [
                    ['food' => 'eggplant', 'qty' => 800, 'unit' => 'g', 'optional' => false, 'notes' => 'کبابی‌شده روی شعله یا زغال'],
                    ['food' => 'tomato', 'qty' => 500, 'unit' => 'g', 'optional' => false, 'notes' => 'پوره یا رنده‌شده'],
                    ['food' => 'garlic', 'qty' => 6, 'unit' => 'piece', 'optional' => false, 'notes' => 'سیر له‌شده'],
                    ['food' => 'egg', 'qty' => 3, 'unit' => 'piece', 'optional' => false, 'notes' => 'تخم‌مرغ'],
                    ['food' => 'butter', 'qty' => 30, 'unit' => 'g', 'optional' => false, 'notes' => 'کره'],
                    ['food' => 'turmeric', 'qty' => 3, 'unit' => 'g', 'optional' => false, 'notes' => 'زردچوبه'],
                    ['food' => 'vegetable-oil', 'qty' => 30, 'unit' => 'ml', 'optional' => false, 'notes' => 'روغن'],
                    ['food' => 'salt', 'qty' => 4, 'unit' => 'g', 'optional' => false, 'notes' => 'به میزان لازم'],
                    ['food' => 'black-pepper', 'qty' => 2, 'unit' => 'g', 'optional' => false, 'notes' => 'فلفل سیاه'],
                ],
                'steps' => [
                    ['title' => 'کباب کردن بادمجان', 'desc' => 'بادمجان‌ها را روی شعله کباب کرده، پوست کنده و ساطوری خرد کنید.', 'dur' => 15],
                    ['title' => 'تفت سیر و زردچوبه', 'desc' => 'سیر له‌شده را با زردچوبه در کره و روغن تفت دهید تا عطر آن آزاد شود.', 'dur' => 5],
                    ['title' => 'پخت گوجه و بادمجان', 'desc' => 'پوره گوجه را اضافه کرده تا آب آن کشیده شود، سپس بادمجان دودی را بیفزایید.', 'dur' => 12],
                    ['title' => 'شکستن تخم‌مرغ و سرو', 'desc' => 'تخم‌مرغ‌ها را روی مواد شکسته، پس از کمی بستن هم بزنید و با نان داغ سرو کنید.', 'dur' => 5],
                ],
            ],
            [
                'title' => 'عدس پلو مجلسی با کشمش و خرما',
                'description' => 'پلو سنتی و مغذی ایرانی با برنج طارم، عدس پلویی، گوشت چرخ‌کرده، کشمش و خرمای تفت‌داده با دارچین و زعفران.',
                'servings' => 4,
                'preparation_time' => 20,
                'cooking_time' => 45,
                'difficulty' => 'easy',
                'instructions' => 'عدس پخته را با برنج آبکش مخلوط و دم کنید، با گوشت چرخ‌کرده، کشمش و خرمای تفت‌داده در کره تزیین فرمایید.',
                'ingredients' => [
                    ['food' => 'rice', 'qty' => 400, 'unit' => 'g', 'optional' => false, 'notes' => 'برنج طارم'],
                    ['food' => 'lentils', 'qty' => 200, 'unit' => 'g', 'optional' => false, 'notes' => 'عدس ریز پلویی'],
                    ['food' => 'ground-beef', 'qty' => 250, 'unit' => 'g', 'optional' => false, 'notes' => 'گوشت چرخ‌کرده قلقلی یا تفت‌داده'],
                    ['food' => 'raisins', 'qty' => 80, 'unit' => 'g', 'optional' => false, 'notes' => 'کشمش پلویی شسته‌شده'],
                    ['food' => 'dates', 'qty' => 8, 'unit' => 'piece', 'optional' => false, 'notes' => 'خرمای هسته‌گرفته'],
                    ['food' => 'onion', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'پیاز داغ عسلی'],
                    ['food' => 'cinnamon', 'qty' => 3, 'unit' => 'g', 'optional' => false, 'notes' => 'پودر دارچین'],
                    ['food' => 'saffron', 'qty' => 0.3, 'unit' => 'g', 'optional' => false, 'notes' => 'زعفران دم‌کرده'],
                    ['food' => 'butter', 'qty' => 40, 'unit' => 'g', 'optional' => false, 'notes' => 'کره برای تفت کشمش و خرما'],
                    ['food' => 'salt', 'qty' => 6, 'unit' => 'g', 'optional' => false, 'notes' => 'به میزان لازم'],
                ],
                'steps' => [
                    ['title' => 'پخت عدس و برنج', 'desc' => 'عدس را نیم‌پز کرده، برنج را آبکش کنید و با عدس مخلوط نمایید.', 'dur' => 15],
                    ['title' => 'دم کردن عدس پلو', 'desc' => 'برنج و عدس را با پودر دارچین و زعفران دم بگذارید.', 'dur' => 35],
                    ['title' => 'تفت گوشت و پیاز داغ', 'desc' => 'گوشت چرخ‌کرده را با پیاز داغ، زردچوبه و فلفل تفت دهید.', 'dur' => 15],
                    ['title' => 'تفت کشمش و خرما و سرو', 'desc' => 'کشمش و خرما را در کره تفت ملایم داده و دیس پلو را با آن تزیین فرمایید.', 'dur' => 5],
                ],
            ],
            [
                'title' => 'املت سنتی قهوه‌خانه‌ای گوجه‌فرنگی',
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
                'title' => 'پاستا بلونز گوشت و گوجه',
                'description' => 'اسپاگتی با سس راگوی غنی از گوشت چرخ‌کرده، سیر، رب گوجه‌فرنگی و ادویه‌های معطر.',
                'servings' => 4,
                'preparation_time' => 15,
                'cooking_time' => 40,
                'difficulty' => 'medium',
                'instructions' => 'گوشت چرخ‌کرده را با سیر و پیاز سرخ کنید، در سس غلیظ گوجه بپزید و با پاستا و پنیر پارمزان مخلوط نمایید.',
                'ingredients' => [
                    ['food' => 'spaghetti', 'qty' => 400, 'unit' => 'g', 'optional' => false, 'notes' => 'اسپاگتی'],
                    ['food' => 'ground-beef', 'qty' => 400, 'unit' => 'g', 'optional' => false, 'notes' => 'گوشت چرخ‌کرده'],
                    ['food' => 'onion', 'qty' => 1, 'unit' => 'piece', 'optional' => false, 'notes' => 'نگینی ریز'],
                    ['food' => 'garlic', 'qty' => 2, 'unit' => 'piece', 'optional' => false, 'notes' => 'حبه سیر له‌شده'],
                    ['food' => 'tomato-paste', 'qty' => 100, 'unit' => 'g', 'optional' => false, 'notes' => 'رب گوجه‌فرنگی'],
                    ['food' => 'olive-oil', 'qty' => 30, 'unit' => 'ml', 'optional' => false, 'notes' => 'روغن زیتون'],
                    ['food' => 'salt', 'qty' => 8, 'unit' => 'g', 'optional' => false, 'notes' => 'به میزان لازم'],
                    ['food' => 'black-pepper', 'qty' => 3, 'unit' => 'g', 'optional' => false, 'notes' => 'فلفل سیاه'],
                    ['food' => 'oregano', 'qty' => 3, 'unit' => 'g', 'optional' => true, 'notes' => 'اورگانو خشک'],
                    ['food' => 'parmesan-cheese', 'qty' => 40, 'unit' => 'g', 'optional' => true, 'notes' => 'پنیر پارمزان'],
                ],
                'steps' => [
                    ['title' => 'تفت دادن پیاز و سیر', 'desc' => 'روغن زیتون را گرم کرده، پیاز و سیر را تا معطر شدن تفت دهید.', 'dur' => 6],
                    ['title' => 'سرخ کردن گوشت', 'desc' => 'گوشت چرخ‌کرده را اضافه کرده و هم بزنید تا کاملاً سرخ شود.', 'dur' => 10],
                    ['title' => 'آماده‌سازی سس', 'desc' => 'رب، اورگانو، نمک، فلفل و آب را افزوده و روی حرارت کم بگذارید جا بیفتد.', 'dur' => 20],
                    ['title' => 'پخت اسپاگتی', 'desc' => 'اسپاگتی را در آب جوش نمک‌دار بجوشانید و آبکش کنید.', 'dur' => 10],
                    ['title' => 'مخلوط کردن و سرو', 'desc' => 'پاستا را با سس مخلوط کرده و با پنیر پارمزان سرو کنید.', 'dur' => 5],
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
                    ['food' => 'milk', 'qty' => 400, 'unit' => 'ml', 'optional' => false, 'notes' => 'شیر تازه'],
                    ['food' => 'honey', 'qty' => 30, 'unit' => 'g', 'optional' => false, 'notes' => 'عسل طبیعی'],
                    ['food' => 'walnut', 'qty' => 40, 'unit' => 'g', 'optional' => false, 'notes' => 'مغز گردوی خردشده'],
                    ['food' => 'cinnamon', 'qty' => 2, 'unit' => 'g', 'optional' => true, 'notes' => 'پودر دارچین'],
                    ['food' => 'salt', 'qty' => 1, 'unit' => 'g', 'optional' => true, 'notes' => 'یک پنس نمک'],
                ],
                'steps' => [
                    ['title' => 'پخت جو دوسر', 'desc' => 'شیر، جو دوسر و نمک را در ظرف ریخته و روی حرارت متوسط بگذارید.', 'dur' => 6],
                    ['title' => 'غلیظ شدن', 'desc' => 'گاهی هم بزنید تا بافت آن خامه‌ای و نرم شود.', 'dur' => 4],
                    ['title' => 'تزیین و نوش جان', 'desc' => 'در کاسه کشیده و با عسل، گردو و دارچین میل نمایید.', 'dur' => 2],
                ],
            ],
        ];

        foreach ($recipes as $recipeIndex => $rData) {
            $slugBase = Str::slug($rData['title']);
            if (empty($slugBase)) {
                $slugBase = 'seed-recipe-' . ($recipeIndex + 1);
            }

            // Reuse the seed recipe by owner/title so repeated db:seed runs do
            // not create duplicate recipes. Preserve its slug if already present.
            $recipe = Recipe::query()
                ->where('user_id', $user->id)
                ->where('title', $rData['title'])
                ->first();
            $slug = $recipe?->slug ?? $slugBase;
            $counter = 1;
            while (! $recipe && Recipe::query()->where('user_id', $user->id)->where('slug', $slug)->exists()) {
                $slug = "{$slugBase}-{$counter}";
                $counter++;
            }

            $recipeData = [
                'user_id' => $user->id,
                'title' => $rData['title'],
                'slug' => $slug,
                'description' => $rData['description'],
                'servings' => $rData['servings'],
                'preparation_time' => $rData['preparation_time'],
                'cooking_time' => $rData['cooking_time'],
                'difficulty' => $rData['difficulty'],
                'instructions' => $rData['instructions'],
            ];
            if ($recipe) {
                $recipe->update($recipeData);
                $recipe->ingredients()->delete();
                $recipe->steps()->delete();
            } else {
                $recipe = Recipe::create($recipeData);
            }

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
