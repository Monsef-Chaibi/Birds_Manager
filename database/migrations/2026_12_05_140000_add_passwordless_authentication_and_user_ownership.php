<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const array OWNED_TABLES = [
        'birds',
        'cages',
        'activities',
        'activity_day_statuses',
        'breeding_pairs',
        'eggs',
        'notes',
        'feeding_programs',
        'feeding_program_items',
        'feeding_occurrences',
        'foods',
        'incubation_settings',
    ];

    private const array BUILT_IN_FOODS = [
        ['Canary seed', 'Seeds and Normal Food', 'بذور الكناري'],
        ['Millet', 'Seeds and Normal Food', 'الدخن'],
        ['Niger seed', 'Seeds and Normal Food', 'بذور النيجر'],
        ['Rapeseed', 'Seeds and Normal Food', 'بذور اللفت'],
        ['Oats', 'Seeds and Normal Food', 'الشوفان'],
        ['Hemp seed', 'Seeds and Normal Food', 'بذور القنب'],
        ['Mixed bird seeds', 'Seeds and Normal Food', 'خلطة بذور الطيور'],
        ['Egg Food', 'Egg Food and Pâtée', 'غذاء البيض'],
        ['Dry egg food', 'Egg Food and Pâtée', 'غذاء البيض الجاف'],
        ['Soft egg food', 'Egg Food and Pâtée', 'غذاء البيض الطري'],
        ['Homemade egg pâtée', 'Egg Food and Pâtée', 'باتيه البيض المنزلي'],
        ['Carrot', 'Vegetables', 'جزر'],
        ['Broccoli', 'Vegetables', 'بروكلي'],
        ['Spinach', 'Vegetables', 'سبانخ'],
        ['Lettuce', 'Vegetables', 'خس'],
        ['Cucumber', 'Vegetables', 'خيار'],
        ['Zucchini', 'Vegetables', 'كوسا'],
        ['Peas', 'Vegetables', 'بازلاء'],
        ['Corn', 'Vegetables', 'ذرة'],
        ['Cabbage', 'Vegetables', 'ملفوف'],
        ['Apple', 'Fruits', 'تفاح'],
        ['Pear', 'Fruits', 'كمثرى'],
        ['Banana', 'Fruits', 'موز'],
        ['Orange', 'Fruits', 'برتقال'],
        ['Strawberry', 'Fruits', 'فراولة'],
        ['Blueberry', 'Fruits', 'توت أزرق'],
        ['Grapes', 'Fruits', 'عنب'],
        ['Watermelon', 'Fruits', 'بطيخ'],
        ['Multivitamins', 'Vitamins', 'فيتامينات متعددة'],
        ['Vitamin A', 'Vitamins', 'فيتامين أ'],
        ['Vitamin B complex', 'Vitamins', 'مجموعة فيتامين ب'],
        ['Vitamin C', 'Vitamins', 'فيتامين ج'],
        ['Vitamin D3', 'Vitamins', 'فيتامين د3'],
        ['Vitamin E', 'Vitamins', 'فيتامين هـ'],
        ['Calcium', 'Minerals and Supplements', 'كالسيوم'],
        ['Cuttlefish bone', 'Minerals and Supplements', 'عظم الحبار'],
        ['Mineral block', 'Minerals and Supplements', 'كتلة معدنية'],
        ['Grit', 'Minerals and Supplements', 'حصى الطيور'],
        ['Mineral powder', 'Minerals and Supplements', 'مسحوق المعادن'],
        ['Probiotics', 'Minerals and Supplements', 'بروبيوتيك'],
        ['Sprouted seeds', 'Other', 'بذور مستنبتة'],
        ['Herbs', 'Other', 'أعشاب'],
    ];

    public function up(): void
    {
        $legacyDataExists = $this->legacyDataExists();
        $legacyOwnerEmail = Str::lower(trim((string) config('auth.legacy_data_owner_email', '')));

        if ($legacyDataExists && $legacyOwnerEmail === '') {
            throw new RuntimeException(
                'Existing Birds Manager records were found. Set LEGACY_DATA_OWNER_EMAIL to the verified account that should own them before migrating.',
            );
        }

        if ($legacyDataExists && filter_var($legacyOwnerEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('LEGACY_DATA_OWNER_EMAIL must be a valid email address.');
        }

        $this->normalizeExistingUserEmails();

        Schema::table('users', function (Blueprint $table): void {
            $table->string('name')->nullable()->change();
            $table->string('password')->nullable()->change();
        });

        foreach (self::OWNED_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
                $table->index('user_id', "{$tableName}_user_id_index");
            });
        }

        Schema::table('foods', function (Blueprint $table): void {
            $table->boolean('is_global')->default(false);
        });

        Schema::table('incubation_settings', function (Blueprint $table): void {
            $table->boolean('is_global')->default(true);
            $table->dropUnique('incubation_settings_species_unique');
            $table->unique(['user_id', 'species'], 'incubation_settings_user_species_unique');
        });

        foreach (self::BUILT_IN_FOODS as [$name, $category, $nameAr]) {
            DB::table('foods')
                ->where('name', $name)
                ->where('category', $category)
                ->where('name_ar', $nameAr)
                ->whereNull('description')
                ->whereNull('notes')
                ->where('active', true)
                ->update(['is_global' => true]);
        }

        if ($legacyDataExists) {
            $userId = $this->legacyOwnerId($legacyOwnerEmail);

            foreach (array_diff(self::OWNED_TABLES, ['foods', 'incubation_settings']) as $tableName) {
                DB::table($tableName)->whereNull('user_id')->update(['user_id' => $userId]);
            }

            DB::table('foods')
                ->whereNull('user_id')
                ->where('is_global', false)
                ->update(['user_id' => $userId]);
        }

        foreach (array_diff(self::OWNED_TABLES, ['foods', 'incubation_settings']) as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('user_id')->nullable(false)->change();
            });
        }

        Schema::table('birds', function (Blueprint $table): void {
            $table->dropUnique('birds_identification_number_unique');
            $table->unique(['user_id', 'ring_number'], 'birds_user_ring_number_unique');
        });

        Schema::table('cages', function (Blueprint $table): void {
            $table->dropUnique('cages_name_unique');
            $table->unique(['user_id', 'name'], 'cages_user_name_unique');
        });

        Schema::table('foods', function (Blueprint $table): void {
            $table->dropUnique('foods_name_category_unique');
            $table->unique(['user_id', 'name', 'category'], 'foods_user_name_category_unique');
        });

        foreach (self::BUILT_IN_FOODS as [$name, $category, $nameAr]) {
            $globalFoodExists = DB::table('foods')
                ->where('name', $name)
                ->where('category', $category)
                ->whereNull('user_id')
                ->where('is_global', true)
                ->exists();

            if (! $globalFoodExists) {
                DB::table('foods')->insert([
                    'name' => $name,
                    'name_ar' => $nameAr,
                    'category' => $category,
                    'description' => null,
                    'notes' => null,
                    'active' => true,
                    'is_global' => true,
                    'user_id' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::create('email_otps', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->string('code_hash');
            $table->timestamp('expires_at')->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('last_sent_at');
            $table->timestamps();
        });

        Schema::create('browser_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('last_used_at')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        if (DB::table('incubation_settings')->whereNotNull('user_id')->exists()) {
            throw new RuntimeException('Cannot roll back while users have custom incubation settings.');
        }

        Schema::dropIfExists('browser_tokens');
        Schema::dropIfExists('email_otps');

        Schema::table('birds', function (Blueprint $table): void {
            $table->dropUnique('birds_user_ring_number_unique');
            $table->unique('ring_number', 'birds_identification_number_unique');
        });

        Schema::table('cages', function (Blueprint $table): void {
            $table->dropUnique('cages_user_name_unique');
            $table->unique('name', 'cages_name_unique');
        });

        Schema::table('foods', function (Blueprint $table): void {
            $table->dropUnique('foods_user_name_category_unique');
            $table->unique(['name', 'category'], 'foods_name_category_unique');
        });

        foreach (self::OWNED_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->dropForeign("{$tableName}_user_id_foreign");
                $table->dropIndex("{$tableName}_user_id_index");
                $table->dropColumn('user_id');
            });
        }

        Schema::table('foods', function (Blueprint $table): void {
            $table->dropColumn('is_global');
        });

        Schema::table('incubation_settings', function (Blueprint $table): void {
            $table->dropUnique('incubation_settings_user_species_unique');
            $table->unique('species', 'incubation_settings_species_unique');
            $table->dropColumn('is_global');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('name')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
        });
    }

    private function legacyDataExists(): bool
    {
        foreach (array_diff(self::OWNED_TABLES, ['foods', 'incubation_settings']) as $tableName) {
            if (DB::table($tableName)->exists()) {
                return true;
            }
        }

        return DB::table('foods')
            ->get(['name', 'category', 'name_ar', 'description', 'notes', 'active'])
            ->contains(fn (object $food): bool => ! $this->isCanonicalBuiltInFood($food));
    }

    private function legacyOwnerId(string $email): int
    {
        $user = DB::table('users')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($user !== null) {
            return (int) $user->id;
        }

        return (int) DB::table('users')->insertGetId([
            'name' => null,
            'email' => $email,
            'email_verified_at' => null,
            'password' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function normalizeExistingUserEmails(): void
    {
        $users = DB::table('users')->get(['id', 'email']);
        $normalizedEmails = [];

        foreach ($users as $user) {
            $email = Str::lower(trim((string) $user->email));

            if (isset($normalizedEmails[$email])) {
                throw new RuntimeException('Duplicate user email addresses differ only by letter case; resolve them before migrating.');
            }

            $normalizedEmails[$email] = true;
        }

        foreach ($users as $user) {
            $email = Str::lower(trim((string) $user->email));

            if ($email !== $user->email) {
                DB::table('users')->where('id', $user->id)->update(['email' => $email]);
            }
        }
    }

    private function isCanonicalBuiltInFood(object $food): bool
    {
        foreach (self::BUILT_IN_FOODS as [$name, $category, $nameAr]) {
            if ($food->name === $name
                && $food->category === $category
                && $food->name_ar === $nameAr
                && $food->description === null
                && $food->notes === null
                && (bool) $food->active) {
                return true;
            }
        }

        return false;
    }
};
