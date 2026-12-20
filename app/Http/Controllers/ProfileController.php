<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    //
    public function show(Request $request)
    {
        if (!session()->has('user') || empty(session('user.user_id'))) {
            return redirect('/login');
        }

        $uid = session('user.user_id');

        $profile = DB::table('User')->where('user_id', $uid)->first();
        abort_if(!$profile, 404);

        $stats = DB::selectOne(
            'select
                (select count(*) from "Recipes" where user_id = ?) as recipes,
                (select coalesce(sum(like_count), 0) from "Recipes" where user_id = ?) as likes_received,
                (select count(*) from "LikedRecipes" where user_id = ?) as likes_given,
                (select count(*) from "SavedRecipes" where user_id = ?) as saved',
            [$uid, $uid, $uid, $uid]
        );

        // my recipes
        $limit = min(max((int) $request->query('limit', 9), 9), 60);

        $rows = DB::table('Recipes')
            ->leftJoin('User', 'Recipes.user_id', '=', 'User.user_id')
            ->select('Recipes.*', 'User.username as username')
            ->where('Recipes.user_id', $uid)
            ->orderByRaw('"Recipes".created_at DESC NULLS LAST')
            ->limit($limit + 1)
            ->get();

        $hasMore = $rows->count() > $limit;
        $recipes = $rows->take($limit);

        $likedIds = DB::table('LikedRecipes')->where('user_id', $uid)->pluck('recipe_id')->all();
        $savedIds = DB::table('SavedRecipes')->where('user_id', $uid)->pluck('recipe_id')->all();

        return view('profile', compact('profile', 'stats', 'recipes', 'hasMore', 'limit', 'likedIds', 'savedIds'));
    }

    public function edit()
    {
        if (!session()->has('user') || empty(session('user.user_id'))) {
            return redirect('/login');
        }

        $profile = DB::table('User')->where('user_id', session('user.user_id'))->first();
        abort_if(!$profile, 404);

        return view('profileedit', compact('profile'));
    }

    public function update(Request $request)
    {
        if (!session()->has('user') || empty(session('user.user_id'))) {
            return redirect('/login');
        }

        $uid = session('user.user_id');
        $profile = DB::table('User')->where('user_id', $uid)->first();
        abort_if(!$profile, 404);

        $data = $request->validate([
            'username'    => ['required', 'string', 'max:255', Rule::unique('User', 'username')->ignore($uid, 'user_id')],
            'profile_pic' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_pic'  => ['nullable', 'boolean'],
            'password'    => ['nullable', 'confirmed', 'min:8'],
        ]);

        $supabaseUrl = rtrim(config('services.supabase.url'), '/');

        // password change
        if (!empty($data['password'])) {
            $res = Http::withHeaders([
                'apikey'        => config('services.supabase.key'),
                'Authorization' => 'Bearer ' . session('user.access_token'),
            ])->put($supabaseUrl . '/auth/v1/user', ['password' => $data['password']]);

            if ($res->failed()) {
                $msg = $res->json('msg')
                    ?? $res->json('error_description')
                    ?? 'Could not change password. Please log out, log in again, then retry.';

                return back()->withErrors(['password' => $msg])->withInput();
            }
        }

        // profile change
        $oldPic = $profile->profile_pic;
        $newPic = $oldPic;

        if ($request->hasFile('profile_pic')) {
            $file = $request->file('profile_pic');
            $filename = Str::uuid()->toString() . '.' . $file->getClientOriginalExtension();

            $upload = Http::withHeaders([
                    'apikey'        => config('services.supabase.secret'),
                    'Authorization' => 'Bearer ' . config('services.supabase.secret'),
                    'Content-Type'  => $file->getMimeType(),
                    'x-upsert'      => 'true',
                ])
                ->withBody(file_get_contents($file->getRealPath()), $file->getMimeType())
                ->post($supabaseUrl . '/storage/v1/object/UserProfile/' . $filename);

            if ($upload->failed()) {
                return back()->withErrors(['profile_pic' => 'Image upload failed. Please try again.'])->withInput();
            }

            $newPic = $filename;
        } elseif ($request->boolean('remove_pic')) {
            $newPic = null;
        }

        DB::table('User')->where('user_id', $uid)->update([
            'username'    => $data['username'],
            'profile_pic' => $newPic,
        ]);

        session()->put('user.username', $data['username']);
        session()->put('user.profile_pic', $newPic);

        if ($oldPic && $oldPic !== $newPic) {
            try {
                Http::withHeaders([
                    'apikey'        => config('services.supabase.secret'),
                    'Authorization' => 'Bearer ' . config('services.supabase.secret'),
                ])->delete($supabaseUrl . '/storage/v1/object/UserProfile/' . $oldPic);
            } catch (\Throwable $e) {
                //
            }
        }

        return redirect('/profile')->with('success', 'Profile updated!');
    }

    public function destroyRecipe($id)
    {
        if (!session()->has('user') || empty(session('user.user_id'))) {
            return redirect('/login');
        }

        $uid = session('user.user_id');

        $recipe = DB::table('Recipes')->where('recipe_id', $id)->first();
        abort_if(!$recipe, 404);
        abort_if((string) $recipe->user_id !== (string) $uid, 403, 'You can only delete your own recipes.');

        try {
            DB::transaction(function () use ($id, $uid) {
                $commentIds = DB::table('Comments')->where('recipe_id', $id)->pluck('comment_id');
                if ($commentIds->isNotEmpty()) {
                    DB::table('CommentReplies')->whereIn('comment_id', $commentIds)->delete();
                }
                DB::table('Comments')->where('recipe_id', $id)->delete();
                DB::table('LikedRecipes')->where('recipe_id', $id)->delete();
                DB::table('SavedRecipes')->where('recipe_id', $id)->delete();

                DB::table('Recipes')->where('recipe_id', $id)->where('user_id', $uid)->delete();
            });
        } catch (\Throwable $e) {
            return redirect('/profile')->withErrors(['delete' => 'Failed to delete recipe: ' . $e->getMessage()]);
        }

        if ($recipe->image_name && !Str::startsWith($recipe->image_name, 'http')) {
            try {
                Http::withHeaders([
                    'apikey'        => config('services.supabase.secret'),
                    'Authorization' => 'Bearer ' . config('services.supabase.secret'),
                ])->delete(rtrim(config('services.supabase.url'), '/') . '/storage/v1/object/Recipes/' . $recipe->image_name);
            } catch (\Throwable $e) {
            }
        }

        return redirect('/profile')->with('success', 'Recipe deleted.');
    }
}
