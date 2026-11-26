<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('foods', function (Blueprint $table): void {
            $table->dropUnique('foods_name_unique');
            $table->string('name_ar')->nullable()->after('name');
            $table->text('description')->nullable()->after('category');
            $table->boolean('active')->default(true)->after('description');
            $table->index(['category', 'active']);
        });

        DB::table('foods')
            ->select('name', 'category')
            ->groupBy('name', 'category')
            ->havingRaw('COUNT(*) > 1')
            ->orderBy('name')
            ->each(function (object $duplicate): void {
                $foodIds = DB::table('foods')
                    ->where('name', $duplicate->name)
                    ->where('category', $duplicate->category)
                    ->orderBy('id')
                    ->pluck('id');
                $keepId = $foodIds->first();

                DB::table('feeding_program_items')->whereIn('food_id', $foodIds->skip(1))->update(['food_id' => $keepId]);
                DB::table('feeding_occurrences')->whereIn('food_id', $foodIds->skip(1))->update(['food_id' => $keepId]);
                DB::table('foods')->whereIn('id', $foodIds->skip(1))->delete();
            });

        Schema::table('foods', function (Blueprint $table): void {
            $table->unique(['name', 'category']);
        });

        $catalog = [
            ['Canary seed', 'بذور الكناري', 'Seeds and Normal Food'],
            ['Millet', 'الدخن', 'Seeds and Normal Food'],
            ['Niger seed', 'بذور النيجر', 'Seeds and Normal Food'],
            ['Rapeseed', 'بذور اللفت', 'Seeds and Normal Food'],
            ['Oats', 'الشوفان', 'Seeds and Normal Food'],
            ['Hemp seed', 'بذور القنب', 'Seeds and Normal Food'],
            ['Mixed bird seeds', 'خلطة بذور الطيور', 'Seeds and Normal Food'],
            ['Egg Food', 'غذاء البيض', 'Egg Food and Pâtée'],
            ['Dry egg food', 'غذاء البيض الجاف', 'Egg Food and Pâtée'],
            ['Soft egg food', 'غذاء البيض الطري', 'Egg Food and Pâtée'],
            ['Homemade egg pâtée', 'باتيه البيض المنزلي', 'Egg Food and Pâtée'],
            ['Carrot', 'جزر', 'Vegetables'],
            ['Broccoli', 'بروكلي', 'Vegetables'],
            ['Spinach', 'سبانخ', 'Vegetables'],
            ['Lettuce', 'خس', 'Vegetables'],
            ['Cucumber', 'خيار', 'Vegetables'],
            ['Zucchini', 'كوسا', 'Vegetables'],
            ['Peas', 'بازلاء', 'Vegetables'],
            ['Corn', 'ذرة', 'Vegetables'],
            ['Cabbage', 'ملفوف', 'Vegetables'],
            ['Apple', 'تفاح', 'Fruits'],
            ['Pear', 'كمثرى', 'Fruits'],
            ['Banana', 'موز', 'Fruits'],
            ['Orange', 'برتقال', 'Fruits'],
            ['Strawberry', 'فراولة', 'Fruits'],
            ['Blueberry', 'توت أزرق', 'Fruits'],
            ['Grapes', 'عنب', 'Fruits'],
            ['Watermelon', 'بطيخ', 'Fruits'],
            ['Multivitamins', 'فيتامينات متعددة', 'Vitamins'],
            ['Vitamin A', 'فيتامين أ', 'Vitamins'],
            ['Vitamin B complex', 'مجموعة فيتامين ب', 'Vitamins'],
            ['Vitamin C', 'فيتامين ج', 'Vitamins'],
            ['Vitamin D3', 'فيتامين د3', 'Vitamins'],
            ['Vitamin E', 'فيتامين هـ', 'Vitamins'],
            ['Calcium', 'كالسيوم', 'Minerals and Supplements'],
            ['Cuttlefish bone', 'عظم الحبار', 'Minerals and Supplements'],
            ['Mineral block', 'كتلة معدنية', 'Minerals and Supplements'],
            ['Grit', 'حصى الطيور', 'Minerals and Supplements'],
            ['Mineral powder', 'مسحوق المعادن', 'Minerals and Supplements'],
            ['Probiotics', 'بروبيوتيك', 'Minerals and Supplements'],
            ['Sprouted seeds', 'بذور مستنبتة', 'Other'],
            ['Herbs', 'أعشاب', 'Other'],
        ];

        foreach ($catalog as [$name, $nameAr, $category]) {
            DB::table('foods')->insertOrIgnore([
                'name' => $name,
                'name_ar' => $nameAr,
                'category' => $category,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('foods', function (Blueprint $table): void {
            $table->dropUnique('foods_name_category_unique');
            $table->dropIndex('foods_category_active_index');
            $table->dropColumn(['name_ar', 'description', 'active']);
            $table->unique('name');
        });
    }
};
