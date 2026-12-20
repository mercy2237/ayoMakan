<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class RecipeEditController extends Controller
{
    public function edit($id)
    {
        if (!session()->has('user') || empty(session('user.user_id'))) {
            return redirect('/login');
        }

        $row = DB::table('Recipes')->where('recipe_id', $id)->first();
        abort_if(!$row, 404);
        abort_if((string) $row->user_id !== (string) session('user.user_id'), 403, 'You can only edit your own recipes.');

        $units = implode('|', array_map('preg_quote', RecipeController::INGREDIENT_UNITS));
        $raw   = trim((string) $row->ingredients, '{}');
        $lines = $raw === '' ? [] : str_getcsv($raw, ',', '"', '\\');

        $ingredients = collect($lines)->map(function ($line) use ($units) {
            if (preg_match('/^([\d.]+)\s+(' . $units . ')\s+(.+)$/u', trim($line), $m)) {
                return ['amount' => $m[1], 'unit' => $m[2], 'name' => $m[3]];
            }
            return ['amount' => '1', 'unit' => 'pieces', 'name' => trim($line)];
        })->all();

        $instructions = array_values(array_filter(
            explode("\n", (string) $row->instructions),
            fn ($s) => trim($s) !== ''
        ));

        $recipe = (object) [
            'recipe_id'    => $row->recipe_id,
            'title'        => $row->title,
            'description'  => $row->description,
            'cooking_time' => $row->cooking_time ? substr($row->cooking_time, 0, 5) : '',
            'serving'      => $row->serving,
            'category'     => $row->category,
            'image_name'   => $row->image_name,
            'ingredients'  => $ingredients,
            'instructions' => $instructions ?: [''],
        ];


        return app(RecipeController::class)->create()->with('recipe', $recipe);
    }

    public function update(Request $request, $id)
    {
        if (!session()->has('user') || empty(session('user.user_id'))) {
            return redirect('/login');
        }

        $uid = session('user.user_id');
        $row = DB::table('Recipes')->where('recipe_id', $id)->first();
        abort_if(!$row, 404);
        abort_if((string) $row->user_id !== (string) $uid, 403, 'You can only edit your own recipes.');

        $validated = $request->validate([
            'image'                => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:5120'],
            'title'                => ['required', 'string', 'max:255'],
            'description'          => ['nullable', 'string', 'max:5000'],
            'cooking_time'         => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'serving'              => ['nullable', 'integer', 'min:1', 'max:1000'],
            'category'             => ['nullable', 'string', 'max:100'],
            'ingredients'          => ['required', 'array', 'min:1'],
            'ingredients.*.name'   => ['required', 'string', 'max:255'],
            'ingredients.*.amount' => ['required', 'numeric', 'min:0.1', 'max:100000'],
            'ingredients.*.unit'   => ['required', 'string', 'in:' . implode(',', RecipeController::INGREDIENT_UNITS)],
            'instructions'         => ['required', 'array', 'min:1'],
            'instructions.*'       => ['required', 'string', 'max:5000'],
        ], [
            'image.mimes'          => 'Only PNG and JPG image files are allowed.',
            'image.max'            => 'Image size must not exceed 5MB.',
            'cooking_time.required' => 'Please set the cooking time.',
            'ingredients.required' => 'Please add at least one ingredient.',
            'instructions.required' => 'Please add at least one recipe instruction.',
        ]);

        // keep the old photo unless a new one is uploaded
        $imageName = $row->image_name;
        $newImage  = null;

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

            $newImage  = $filename;
            $imageName = $filename;
        }

        $ingredientNames = [];
        $formattedIngredients = [];
        foreach ($validated['ingredients'] as $item) {
            $name = trim((string) $item['name']);
            $amount = (float) $item['amount'];
            $amountLabel = rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
            $unit = trim((string) $item['unit']);

            $ingredientNames[] = $name;
            $formattedIngredients[] = "{$amountLabel} {$unit} {$name}";
        }

        $instructionSteps = collect($validated['instructions'])
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->values()
            ->all();

        $cookingTime = $validated['cooking_time'];
        if (strlen($cookingTime) === 5) {
            $cookingTime .= ':00';
        }

        $addedNewIngredient = false;

        try {
            DB::transaction(function () use ($id, $uid, $validated, $imageName, $formattedIngredients, $ingredientNames, $instructionSteps, $cookingTime, &$addedNewIngredient) {
                DB::table('Recipes')->where('recipe_id', $id)->where('user_id', $uid)->update([
                    'title'               => trim($validated['title']),
                    'description'         => trim((string) ($validated['description'] ?? '')),
                    'image_name'          => $imageName,
                    'ingredients'         => $this->toPgTextArray($formattedIngredients),
                    'cleaned_ingredients' => $this->toPgTextArray($ingredientNames),
                    'instructions'        => implode("\n", $instructionSteps),
                    'cooking_time'        => $cookingTime,
                    'serving'             => isset($validated['serving']) ? (int) $validated['serving'] : null,
                    'category'            => isset($validated['category']) && trim($validated['category']) !== ''
                        ? trim($validated['category'])
                        : null,
                ]);

                foreach ($ingredientNames as $ingredientName) {
                    $exists = DB::table('Ingredients')
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($ingredientName)])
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
            });
        } catch (\Throwable $e) {
            if ($newImage) {
                $this->deleteImage($newImage);
            }

            return back()
                ->withErrors(['publish' => 'Failed to update recipe: ' . $e->getMessage()])
                ->withInput();
        }

        // the recipe was saved, so the replaced photo can go
        if ($newImage && $row->image_name && !Str::startsWith($row->image_name, 'http')) {
            $this->deleteImage($row->image_name);
        }

        if ($addedNewIngredient) {
            Cache::forget('post_ingredient_suggestions_v1');
        }

        return redirect('/profile')->with('success', 'Recipe updated!');
    }

    private function deleteImage(string $name): void
    {
        try {
            Http::withHeaders([
                'apikey'        => config('services.supabase.secret'),
                'Authorization' => 'Bearer ' . config('services.supabase.secret'),
            ])->delete(rtrim(config('services.supabase.url'), '/') . '/storage/v1/object/Recipes/' . $name);
        } catch (\Throwable $e) {
            //
        }
    }

    private function toPgTextArray(array $items): string
    {
        $escaped = array_map(function ($item) {
            $item = str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $item);
            return '"' . $item . '"';
        }, array_values($items));

        return '{' . implode(',', $escaped) . '}';
    }
}