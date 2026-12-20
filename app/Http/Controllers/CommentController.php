<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CommentController extends Controller
{
    public function store(Request $request, $id)
    {
        if (!session()->has('user')) {
            return redirect('/login');
        }

        $data = $request->validate(['content' => ['required', 'string', 'max:1000']]);

        abort_if(!DB::table('Recipes')->where('recipe_id', $id)->exists(), 404);

        DB::transaction(function () use ($id, $data) {
            DB::table('Comments')->insert([
                'comment_id' => Str::uuid()->toString(),
                'recipe_id'  => $id,
                'user_id'    => session('user.user_id'),
                'text'       => trim($data['content']),
                'likes'      => 0,
                'created_at' => now(),
            ]);

            DB::table('Recipes')->where('recipe_id', $id)
                ->update(['comment_count' => DB::raw('coalesce(comment_count, 0) + 1')]);
        });

        return redirect("/recipedetail/{$id}#comments")->with('success', 'Comment posted!');
    }
}