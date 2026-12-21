<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class RecipeController extends Controller
{
    public const INGREDIENT_UNITS = [
        'grams',
        'kilograms',
        'ounces',
        'pounds',
        'milliliters',
        'liters',
        'cups',
        'teaspoons',
        'tablespoons',
        'pints',
        'pieces',
        'slices',
        'cloves',
        'pinches',
    ];

    private function limitFrom(Request $request): int
    {
        return min(max((int) $request->query('limit', 9), 9), 60);
    }

    // Applies the limit, and returns [$recipes, $hasMore]
    private function withMore($query, int $limit): array
    {
        $rows = $query->limit($limit + 1)->get();   // fetch ONE extra
        $hasMore = $rows->count() > $limit;         // true only if more than $limit exist
        return [$rows->take($limit), $hasMore];
    }

    private function userIds(string $table): array
    {
        return session()->has('user')
            ? DB::table($table)->where('user_id', session('user.user_id'))->pluck('recipe_id')->all()
            : [];
    }   
    // ---------- shared search helpers ----------

    // Ingredients typed in "What's in your kitchen?" (only the `ingredients` param)
    private function selectedIngredients(Request $request)
    {
        return collect(explode(',', (string) $request->query('ingredients', '')))
            ->map(fn($s) => trim($s))
            ->filter()
            ->unique()
            ->take(10)
            ->values();
    }

    // Dropdown options for "What's in your kitchen?"
    private function ingredientOptions(): array
    {
        return Cache::remember('ingredient_options_v2', 86400, function () {
            set_time_limit(180);

            $names = DB::table('Ingredients')->orderBy('name')->pluck('name');

            $blob = strtolower(DB::table('Recipes')->pluck('ingredients')->implode("\n"));

            $words = array_flip(preg_split('/[^a-z]+/', $blob, -1, PREG_SPLIT_NO_EMPTY));

            return $names
                ->map(fn($n) => strtolower(trim($n)))
                ->unique()
                ->filter(function ($n) use ($words, $blob) {
                    if ($n === '') return false;

                    foreach (preg_split('/[^a-z]+/', $n, -1, PREG_SPLIT_NO_EMPTY) as $t) {
                        if (!isset($words[$t]) && !isset($words[$t . 's']) && !isset($words[$t . 'es'])) {
                            return false;
                        }
                    }

                    return (bool) preg_match('/\b' . preg_quote($n, '/') . '(es|s)?\b/', $blob);
                })
                ->sort()
                ->values()
                ->all();
        });
    }

    // "What's in your kitchen?" -> uses ONLY the selected ingredients
    private function applyIngredientFilter($query, $selected): void
    {
        $parts = [];
        $bindings = [];
        foreach ($selected as $name) {
            $parts[] = '(case when exists (select 1 from unnest("Recipes".ingredients) as i where i ~* ?) then 1 else 0 end)';
            $bindings[] = '\\m' . preg_quote($name, '/') . '(es|s)?\\M';
        }
        $score = implode(' + ', $parts);

        $query->whereRaw("($score) = ?", array_merge($bindings, [$selected->count()]));
    }

    // Main search bar -> uses ONLY keywords (search) + advanced filters (category, level)
    private function applySearchFilters($query, Request $request): void
    {
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('Recipes.title', 'ILIKE', "%{$search}%")
                  ->orWhere('Recipes.description', 'ILIKE', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            if ($request->category === 'Quick & easy') {
                $query->where('Recipes.cooking_time', '<=', '00:30:00');
            } else {
                $query->whereRaw('"Recipes".category ILIKE ?', ['%' . $request->category . '%']);
            }
        }

        match ($request->input('level')) {
            'easy'   => $query->where('Recipes.cooking_time', '<=', '00:30:00'),
            'medium' => $query->where('Recipes.cooking_time', '>', '00:30:00')
                              ->where('Recipes.cooking_time', '<=', '01:00:00'),
            'hard'   => $query->where('Recipes.cooking_time', '>', '01:00:00'),
            default  => null,
        };
    }

    // ---------- pages ----------

    public function index(Request $request)
    {
        $limit = $this->limitFrom($request);
        $selected = $this->selectedIngredients($request);

        $query = DB::table('Recipes')
            ->leftJoin('User', 'Recipes.user_id', '=', 'User.user_id')
            ->select('Recipes.*', 'User.username as username')
            ->orderByRaw('"Recipes".created_at DESC NULLS LAST');

        // The two search methods never mix: kitchen mode ignores search/category/level
        if ($selected->isNotEmpty()) {
            $this->applyIngredientFilter($query, $selected);
        } else {
            $this->applySearchFilters($query, $request);
        }

        [$recipes, $hasMore] = $this->withMore($query, $limit);

        $likedIds = $this->userIds('LikedRecipes');
        $savedIds = $this->userIds('SavedRecipes');
        $ingredientOptions = $this->ingredientOptions();

        return view('recipe', compact(
            'recipes', 'hasMore', 'limit', 'likedIds', 'savedIds', 'selected', 'ingredientOptions'
        ));
    }

    public function home(Request $request)
    {
        $selected = $this->selectedIngredients($request);
        $limit = $this->limitFrom($request);

        $heroes = DB::table('Recipes')
            ->select('recipe_id', 'title', 'image_name')
            ->orderByRaw('coalesce(like_count, 0) desc')
            ->limit(5)
            ->get();

        $ingredientOptions = $this->ingredientOptions();

        $query = DB::table('Recipes')
            ->leftJoin('User', 'Recipes.user_id', '=', 'User.user_id')
            ->select('Recipes.*', 'User.username as username')
            ->orderByRaw('coalesce("Recipes".like_count, 0) desc');

        if ($selected->isNotEmpty()) {
            $this->applyIngredientFilter($query, $selected);
        }

        [$recipes, $hasMore] = $this->withMore($query, $limit);

        $likedIds = $this->userIds('LikedRecipes');
        $savedIds = $this->userIds('SavedRecipes');

        return view('home', compact(
            'recipes', 'likedIds', 'savedIds', 'selected', 'heroes', 'hasMore', 'limit', 'ingredientOptions'
        ));
    }

    public function toggleLike($id)
    {
        if (!session()->has('user')) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $active = $this->toggle('LikedRecipes', $id);

        DB::table('Recipes')->where('recipe_id', $id)->update([
            'like_count' => DB::raw($active
                ? 'coalesce(like_count, 0) + 1'
                : 'greatest(coalesce(like_count, 0) - 1, 0)'),
        ]);

        return response()->json([
            'active' => $active,
            'like_count' => DB::table('Recipes')->where('recipe_id', $id)->value('like_count'),
        ]);
    }
    public function toggleSave($id){
        if (!session()->has('user')) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        return response()-> json([
            'active'=>$this->toggle('SavedRecipes',$id)
        ]);
    }

    private function toggle(string $table,$recipeId):bool{
        $row = DB ::table($table)
            ->where('user_id',session('user.user_id'))
            ->where('recipe_id',$recipeId);
        
            if ($row->exists()){
                $row->delete();
                return false;
            }

            DB::table($table)->insert([
                'user_id'=> session('user.user_id'),
                'recipe_id'=> $recipeId,
            ]);
            return true;
    }
    public function create()
    {
        $ingredientSuggestions = Cache::remember('post_ingredient_suggestions_v1', 86400, function () {
            return DB::table('Ingredients')
                ->whereNotNull('name')
                ->orderBy('name')
                ->pluck('name')
                ->map(fn($n) => trim((string) $n))
                ->filter()
                ->unique()
                ->values()
                ->all();
        });

        $categorySuggestions = [
            'Breakfast',
            'Lunch',
            'Dinner',
            'Dessert',
            'Snack',
            'Appetizer',
            'Beverage',
            'Vegetarian',
        ];

        $unitOptions = self::INGREDIENT_UNITS;
        $isLoggedIn = session()->has('user') && !empty(session('user.user_id'));

        return view('post', compact('ingredientSuggestions', 'categorySuggestions', 'unitOptions', 'isLoggedIn'));
    }

    public function store(Request $request)
    {
        if (!session()->has('user') || empty(session('user.user_id'))) {
            return redirect('/post')
                ->withErrors(['auth' => 'You need to make an account and log in before posting a recipe.']);
        }

        $validated = $request->validate([
            'image'               => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:5120'],
            'title'               => ['required', 'string', 'max:255'],
            'description'         => ['nullable', 'string', 'max:5000'],
            'cooking_time'        => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'serving'             => ['nullable', 'integer', 'min:1', 'max:1000'],
            'category'            => ['nullable', 'string', 'max:100'],
            'ingredients'         => ['required', 'array', 'min:1'],
            'ingredients.*.name'  => ['required', 'string', 'max:255'],
            'ingredients.*.amount'=> ['required', 'numeric', 'min:0.1', 'max:100000'],
            'ingredients.*.unit'  => ['required', 'string', 'in:' . implode(',', self::INGREDIENT_UNITS)],
            'instructions'        => ['required', 'array', 'min:1'],
            'instructions.*'      => ['required', 'string', 'max:5000'],
        ], [
            'image.mimes'                  => 'Only PNG and JPG image files are allowed.',
            'image.max'                    => 'Image size must not exceed 5MB.',
            'cooking_time.required'        => 'Please set the cooking time.',
            'cooking_time.regex'           => 'Cooking time must be a valid time (HH:MM).',
            'ingredients.required'         => 'Please add at least one ingredient.',
            'ingredients.*.name.required'  => 'Each ingredient must have a name.',
            'ingredients.*.amount.required'=> 'Each ingredient must include a size amount.',
            'ingredients.*.amount.numeric' => 'Ingredient size amount must be a number.',
            'ingredients.*.amount.min'     => 'Ingredient size amount must be greater than 0.',
            'ingredients.*.unit.required'  => 'Each ingredient must include a unit.',
            'ingredients.*.unit.in'        => 'Please select a valid ingredient unit.',
            'instructions.required'        => 'Please add at least one recipe instruction.',
            'instructions.*.required'      => 'Instruction steps cannot be empty.',
        ]);

        $imageName = '';

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
            $filename = Str::uuid()->toString() . '.' . $ext;
            $mime = $file->getMimeType() ?: ($ext === 'png' ? 'image/png' : 'image/jpeg');

            $upload = Http::withHeaders([
                    'apikey'        => config('services.supabase.secret'),
                    'Authorization' => 'Bearer ' . config('services.supabase.secret'),
                    'Content-Type'  => $mime,
                    'x-upsert'      => 'true',
                ])
                ->withBody(file_get_contents($file->getRealPath()), $mime)
                ->post(rtrim(config('services.supabase.url'), '/') . '/storage/v1/object/Recipes/' . $filename);

            if ($upload->failed()) {
                return back()
                    ->withErrors(['image' => 'Image upload failed: ' . ($upload->json('message') ?? $upload->body())])
                    ->withInput();
            }

            $imageName = $filename;
        }

        $ingredientNames = [];
        $formattedIngredients = [];
        $cleanedIngredients = [];

        foreach ($validated['ingredients'] as $item) {
            $name = trim((string) $item['name']);
            $amount = (float) $item['amount'];
            $amountLabel = rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
            $unit = trim((string) $item['unit']);

            $ingredientNames[] = $name;
            $formattedIngredients[] = "{$amountLabel} {$unit} {$name}";
            $cleanedIngredients[] = $name;
        }

        $instructionSteps = collect($validated['instructions'])
            ->map(fn($step) => trim((string) $step))
            ->filter()
            ->values()
            ->all();

        $recipeId = Str::uuid()->toString();
        $cookingTime = !empty($validated['cooking_time']) ? $validated['cooking_time'] : null;
        if ($cookingTime && strlen($cookingTime) === 5) {
            $cookingTime .= ':00';
        }

        $addedNewIngredient = false;

        try {
            DB::transaction(function () use (
                $recipeId,
                $validated,
                $imageName,
                $formattedIngredients,
                $cleanedIngredients,
                $instructionSteps,
                $cookingTime,
                $ingredientNames,
                &$addedNewIngredient
            ) {
                DB::table('Recipes')->insert([
                    'recipe_id'           => $recipeId,
                    'title'               => trim($validated['title']),
                    'description'         => trim((string) ($validated['description'] ?? '')),
                    'image_name'          => $imageName,
                    'ingredients'         => $this->toPgTextArray($formattedIngredients),
                    'cleaned_ingredients' => $this->toPgTextArray($cleanedIngredients),
                    'instructions'        => implode("\n", $instructionSteps),
                    'cooking_time'        => $cookingTime,
                    'serving'             => isset($validated['serving']) ? (int) $validated['serving'] : null,
                    'category'            => isset($validated['category']) && trim($validated['category']) !== ''
                        ? trim($validated['category'])
                        : null,
                    'like_count'          => 0,
                    'comment_count'       => 0,
                    'role'                => 'User',
                    'user_id'             => session('user.user_id'),
                    'created_at'          => now(),
                ]);

                foreach (collect($ingredientNames)->unique(fn($n) => mb_strtolower($n)) as $ingredientName) {
                    $exists = DB::table('Ingredients')
                        ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($ingredientName)])
                        ->exists();

                    if (!$exists) {
                        DB::table('Ingredients')->insert([
                            'ingredient_id' => Str::uuid()->toString(),
                            'name'          => $ingredientName,
                            'category'      => null,
                        ]);
                        $addedNewIngredient = true;
                    }
                }

                DB::table('SavedRecipes')->insert([
                    'user_id'   => session('user.user_id'),
                    'recipe_id' => $recipeId,
                ]);
            });
        } catch (\Throwable $e) {
            if ($imageName !== '') {
                Http::withHeaders([
                    'apikey'        => config('services.supabase.secret'),
                    'Authorization' => 'Bearer ' . config('services.supabase.secret'),
                ])->delete(rtrim(config('services.supabase.url'), '/') . '/storage/v1/object/Recipes/' . $imageName);
            }

            return back()
                ->withErrors(['publish' => 'Failed to save recipe: ' . $e->getMessage()])
                ->withInput();
        }

        if ($addedNewIngredient) {
            Cache::forget('post_ingredient_suggestions_v1');
            Cache::forget('ingredient_options_v2');
        }

        return redirect('/recipedetail/' . $recipeId)->with('success', 'Recipe published!');
    }

    private function toPgTextArray(array $items): string
    {
        $escaped = array_map(function ($item) {
            $item = str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $item);
            return '"' . $item . '"';
        }, array_values($items));

        return '{' . implode(',', $escaped) . '}';
    }

    public function show($id){
        $recipe = DB::table('Recipes')
        ->leftJoin('User', 'Recipes.user_id', '=', 'User.user_id')
        ->select('Recipes.*', 'User.username as username')
        ->where('recipe_id',$id)->first();
        
        abort_if(!$recipe,404);
        return view('recipedetail',compact('recipe'));
    }

    public function saved(Request $request)
    {
        return $this->userRecipes('SavedRecipes', 'saved', $request);
    }

    public function liked(Request $request){
        return $this->userRecipes('LikedRecipes', 'liked', $request);
    }

    private function userRecipes(string $table, string $view, Request $request)
    {
        if (!session()->has('user')) {
            return redirect('/login');
        }

        $userId = session('user.user_id');

        $query = DB::table($table)
            ->join('Recipes', "$table.recipe_id", '=', 'Recipes.recipe_id')
            ->leftJoin('User', 'Recipes.user_id', '=', 'User.user_id')
            ->where("$table.user_id", $userId)
            ->select('Recipes.*', 'User.username as username');
        

        $this->applySearchFilters($query, $request);

        match ($request->input('sort')) {
            'liked'    => $query->orderByRaw('coalesce("Recipes".like_count, 0) desc'),
            'recent'   => $query->orderByRaw("\"$table\".created_at DESC NULLS LAST"),
            'duration' => $query->orderByRaw('"Recipes".cooking_time ASC NULLS LAST'),
            default    => $query->orderByRaw("\"$table\".created_at DESC NULLS LAST"),
        };

        $total = (clone $query)->reorder()->count();

        $limit = $this->limitFrom($request);

        [$recipes,$hasMore]= $this->withMore($query,$limit);
        $likedIds = $this->userIds('LikedRecipes');
        $savedIds = $this->userIds('SavedRecipes');

        return view($view, compact('recipes', 'likedIds', 'savedIds','hasMore','limit','total'));
    }
}
