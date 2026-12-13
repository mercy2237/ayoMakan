<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

    public function toggleLike($id){
        if (!session()->has('user')) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }
        $active= $this->toggle('LikedRecipes',$id);

        DB::table('Recipes')->where('recipe_id', $id)->update([
            'like_count' => DB::raw($active
                ? 'coalesce(like_count, 0) + 1'
                : 'greatest(coalesce(like_count, 0) - 1, 0)'),
        ]);

        return response()->json([
            'active' => $active,
            'like_count' => DB :: table('Recipes') -> where('recipe_id',$id)->value('like_count'),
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
}
