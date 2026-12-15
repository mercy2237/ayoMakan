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
    public function index(){
        $recipes= DB::table('Recipes')
        ->leftJoin('User','Recipes.user_id','=','User.user_id')
        -> select('Recipes.*','User.username as username')
        ->get();
        
        $likedIds = session()->has('user')
            ? DB::table('LikedRecipes')
            ->where('user_id',session('user.user_id'))
            ->pluck('recipe_id')
            ->all()
            :[];
        
        $savedIds = session()->has('user')
            ? DB::table('SavedRecipes')
            ->where('user_id',session('user.user_id'))
            ->pluck('recipe_id')
            ->all()
            :[];
        return view('recipe', compact('recipes','likedIds','savedIds'));
    }

    public function home(Request $request){
        $selected = collect(explode(',', (string) $request->query('ingredients', '')))
            ->map(fn($s) => trim($s))
            ->filter()
            ->unique()
            ->take(10)
            ->values();

        $limit = min(max((int) $request->query('limit', 9), 9), 60);

        $heroes = DB::table('Recipes')
            ->select('recipe_id', 'title', 'image_name')
            ->orderByRaw('coalesce(like_count, 0) desc')
            ->limit(5)
            ->get();

        $ingredientOptions = Cache::remember('ingredient_options_v2', 86400, function () {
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

        $query = DB::table('Recipes')
            ->leftJoin('User','Recipes.user_id','=','User.user_id')
            ->select('Recipes.*','User.username as username');

        if ($selected->isNotEmpty()) {
            $parts = [];
            $bindings = [];
            foreach ($selected as $name) {
                $parts[] = '(case when exists (select 1 from unnest("Recipes".ingredients) as i where i ~* ?) then 1 else 0 end)';
                $bindings[] = '\\m' . preg_quote($name, '/') . '(es|s)?\\M';
            }
            $score = implode(' + ', $parts);

            $query->whereRaw("($score) = ?", array_merge($bindings, [$selected->count()]))
                ->orderByRaw('coalesce("Recipes".like_count, 0) desc')
                ->limit($limit + 1); 
        } else {
            $query->orderByRaw('coalesce("Recipes".like_count, 0) desc')
                ->limit($limit + 1);
        }

        $recipes = $query->get();

        $hasMore = $recipes->count() > $limit;
        $recipes = $recipes->take($limit);

        $likedIds = session()->has('user')
            ? DB::table('LikedRecipes')->where('user_id', session('user.user_id'))->pluck('recipe_id')->all()
            : [];

        $savedIds = session()->has('user')
            ? DB::table('SavedRecipes')->where('user_id', session('user.user_id'))->pluck('recipe_id')->all()
            : [];

        return view('home', compact(
            'recipes', 'likedIds', 'savedIds', 'selected', 'heroes', 'hasMore', 'limit', 'ingredientOptions'
        ));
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

        return view('post', compact('ingredientSuggestions', 'categorySuggestions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'image'              => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:5120'],
            'title'              => ['required', 'string', 'max:255'],
            'description'        => ['nullable', 'string', 'max:5000'],
            'cooking_time'       => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'serving'            => ['nullable', 'integer', 'min:1', 'max:1000'],
            'category'           => ['nullable', 'string', 'max:100'],
            'ingredients'        => ['required', 'array', 'min:1'],
            'ingredients.*.name' => ['required', 'string', 'max:255'],
            'ingredients.*.grams'=> ['required', 'numeric', 'min:0.1', 'max:100000'],
            'instructions'       => ['required', 'array', 'min:1'],
            'instructions.*'     => ['required', 'string', 'max:5000'],
        ], [
            'image.mimes'                 => 'Only PNG and JPG image files are allowed.',
            'image.max'                   => 'Image size must not exceed 5MB.',
            'cooking_time.regex'          => 'Cooking time must be a valid time (HH:MM).',
            'ingredients.required'        => 'Please add at least one ingredient.',
            'ingredients.*.name.required' => 'Each ingredient must have a name.',
            'ingredients.*.grams.required'=> 'Each ingredient must include its size in grams.',
            'ingredients.*.grams.numeric' => 'Ingredient size in grams must be a number.',
            'instructions.required'       => 'Please add at least one recipe instruction.',
            'instructions.*.required'     => 'Instruction steps cannot be empty.',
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

        $ingredientEntries = [];
        $formattedIngredients = [];
        $cleanedIngredients = [];

        foreach ($validated['ingredients'] as $item) {
            $name = trim((string) $item['name']);
            $grams = (float) $item['grams'];
            $gramsLabel = rtrim(rtrim(number_format($grams, 2, '.', ''), '0'), '.');

            $ingredientEntries[] = [
                'name'  => $name,
                'grams' => $grams,
            ];
            $formattedIngredients[] = "{$gramsLabel}g {$name}";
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

        try {
            DB::transaction(function () use (
                $recipeId,
                $validated,
                $imageName,
                $formattedIngredients,
                $cleanedIngredients,
                $instructionSteps,
                $cookingTime,
                $ingredientEntries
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
                ]);

                foreach ($ingredientEntries as $entry) {
                    $ingredientId = DB::table('Ingredients')
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($entry['name'])])
                        ->value('ingredient_id');

                    if (!$ingredientId) {
                        $ingredientId = Str::uuid()->toString();
                        DB::table('Ingredients')->insert([
                            'ingredient_id' => $ingredientId,
                            'name'          => $entry['name'],
                            'category'      => null,
                        ]);
                    }

                    DB::table('RecipeIngredients')->insert([
                        'recipe_id'     => $recipeId,
                        'ingredient_id' => $ingredientId,
                        'quantity'      => $entry['grams'],
                    ]);
                }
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

        return redirect('/post')->with('success', 'Recipe "' . trim($validated['title']) . '" published successfully!')->with('published_recipe_id', $recipeId);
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
        $recipe = DB::table('Recipes')->where('recipe_id',$id)->first();
        abort_if(!$recipe,404);
        return view('recipedetail',compact('recipe'));
    }
}
