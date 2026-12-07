<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecipeController extends Controller
{
    public function index(){
        $recipes= DB::table('Recipes')->get();
        return view('recipe', compact('recipes'));
    }

    public function show($id){
        $recipe = DB::table('recipes')->where('recipe_id',$id)->first();
        abort_if(!$recipe,404);
        return view('recipedetail',compact('recipe'));
    }
}
