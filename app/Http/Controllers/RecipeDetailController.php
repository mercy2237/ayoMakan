<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecipeDetailController extends Controller
{
    //
    private function pgArray($value): array
    {
        if (is_array($value)) return $value;
        $value = trim((string) $value);
        if ($value === '' || $value === '{}') return [];
        return array_map('trim', str_getcsv(substr($value, 1, -1), ',', '"', '\\'));
    }

    public function show(Request $request, $id)
    {
        $recipe = DB::table('Recipes')
        ->leftJoin('User', 'Recipes.user_id', '=', 'User.user_id')
        ->select('Recipes.*', 'User.username as username')
        ->where('Recipes.recipe_id', $id)
        ->first();

        abort_if(!$recipe, 404);

        // ingredients the user picked on the home page
        $have = collect(explode(',', (string) $request->query('have', '')))
            ->map(fn($s) => strtolower(trim($s)))
            ->filter()->unique()->values();

        $ingredients = collect($this->pgArray($recipe->ingredients))
            ->filter()
            ->map(function ($line) use ($have) {
                $amount = null;
                $text = $line;
                if (preg_match('/^\s*(\d+(?:\.\d+)?(?:\s*\/\s*\d+)?)\s+(.+)$/u', $line, $m)) {
                    $amount = $m[1];
                    $text = $m[2];
                }
                $owned = $have->contains(
                    fn($h) => (bool) preg_match('/\b' . preg_quote($h, '/') . '(es|s)?\b/i', $line)
                );
                return ['amount' => $amount, 'text' => $text, 'owned' => $owned];
            })->values();

        // steps: one per line
        $steps = collect(preg_split('/\R+/', (string) $recipe->instructions, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn($s) => trim($s))->filter()->values();
        if ($steps->count() === 1) {
            $steps = collect(preg_split('/(?<=[.!?])\s+/', $steps->first(), -1, PREG_SPLIT_NO_EMPTY))->values();
        }

        // cooking time and difficulty
        $parts   = array_pad(explode(':', (string) $recipe->cooking_time), 2, 0);
        $minutes = ((int) $parts[0]) * 60 + (int) $parts[1];
        $timeLabel = $minutes === 0 ? '—'
            : (intdiv($minutes, 60) > 0
                ? intdiv($minutes, 60) . 'h' . ($minutes % 60 ? ' ' . ($minutes % 60) . 'min' : '')
                : $minutes . ' min');
        $difficulty = $minutes === 0 ? '—' : ($minutes <= 30 ? 'Easy' : ($minutes <= 60 ? 'Medium' : 'Hard'));

        $uid   = session('user.user_id');
        $liked = $uid && DB::table('LikedRecipes')->where('user_id', $uid)->where('recipe_id', $id)->exists();
        $saved = $uid && DB::table('SavedRecipes')->where('user_id', $uid)->where('recipe_id', $id)->exists();

        $comments = DB::table('Comments')
            ->join('User', 'Comments.user_id', '=', 'User.user_id')
            ->where('Comments.recipe_id', $id)
            ->orderByDesc('Comments.created_at')
            ->select('Comments.*', 'User.username', 'User.profile_pic')
            ->get();

        $replies = $comments->isEmpty()
            ? collect()
            : DB::table('CommentReplies')
                ->join('User', 'CommentReplies.user_id', '=', 'User.user_id')
                ->whereIn('CommentReplies.comment_id', $comments->pluck('comment_id')->all())
                ->orderBy('CommentReplies.created_at')
                ->select('CommentReplies.*', 'User.username', 'User.profile_pic')
                ->get();
                
        return view('recipedetail', compact(
            'recipe', 'have', 'ingredients', 'steps', 'timeLabel', 'difficulty', 'liked', 'saved', 'comments', 'replies'
        ));
    }
}
