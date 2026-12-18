<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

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
    public function show($id){
        $recipe = DB::table('Recipes')->where('recipe_id',$id)->first();
        abort_if(!$recipe,404);
        return view('recipedetail',compact('recipe'));
    }

        public function saved(Request $request)
    {
        return $this->userRecipes('SavedRecipes', 'saved', $request);
    }

    public function liked(Request $request)
    {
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

        match ($request->input('sort')) {
            'liked'    => $query->orderByRaw('coalesce("Recipes".like_count, 0) desc'),
            'recent'   => $query->orderByRaw("\"$table\".created_at DESC NULLS LAST"),
            'duration' => $query->orderByRaw('"Recipes".cooking_time ASC NULLS LAST'),
            default    => null,
        };

        $recipes  = $query->get();
        $likedIds = DB::table('LikedRecipes')->where('user_id', $userId)->pluck('recipe_id')->all();
        $savedIds = DB::table('SavedRecipes')->where('user_id', $userId)->pluck('recipe_id')->all();

        return view($view, compact('recipes', 'likedIds', 'savedIds'));
    }
}
