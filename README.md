# AyoMakan

**Cook with what you already have.**

AyoMakan is a web application that suggests recipes based on the ingredients users already have at home. Pick the ingredients in your kitchen, see which recipes you can make right away, then open a recipe to get the full ingredient checklist and step-by-step instructions. Users can also like, save, and comment on recipes, and post their own.

Built by Carrisa, Erika, Karnelia, Mercedes, and Yovela.

## Why AyoMakan?

- **Reduce food waste:** use up leftovers and aging ingredients before they spoil.
- **Save money:** home-cooked meals are cheaper than takeout, meal kits, and delivery.
- **Eat healthier:** cooking at home helps avoid heavily processed instant meals and takeout.

## Features

| Feature | What it does |
| --- | --- |
| **Ingredient-based suggestions** | Search and select ingredients from a list. Recipes are filtered to those containing every selected ingredient and ranked by likes. |
| **Recipe feed** | Browse all recipes, search by title or description, and load more with "View more". |
| **Recipe detail** | Ingredients checklist ("You have X of Y ingredients"), servings scaler that adjusts amounts, numbered steps, cooking time and difficulty, like and save buttons, and comments. |
| **Saved and liked recipes** | Personal collections with search, category filters (Quick & easy, Breakfast, Lunch, Dinner, Dessert, Snack, Appetizer, Beverage, Vegetarian), level filters (easy, medium, hard), and sorting. |
| **Post a recipe** | Upload a photo and add title, description, cooking time, servings, category, ingredients (amount and unit), and steps. |
| **Profile** | View your stats (recipes, likes received, recipes liked), see your own recipes, edit your username, photo, and password, and delete your recipes. |
| **Auth** | Sign up and log in through Supabase Auth, with optional profile picture. |

Difficulty is derived from cooking time: **Easy** up to 30 min, **Medium** up to 60 min, **Hard** over 60 min.

## Tech Stack

- **Backend:** Laravel 12, PHP 8.2+
- **Frontend:** Blade templates, Tailwind CSS 4, vanilla JavaScript, Vite
- **Database:** PostgreSQL hosted on Supabase
- **Auth and file storage:** Supabase Auth and Supabase Storage

## Getting Started

### Prerequisites

- PHP 8.2 or higher with the `pdo_pgsql` extension
- Composer
- Node.js and npm
- A Supabase project (ask a teammate for access)

### Installation

```bash
git clone https://github.com/mercy2237/ayoMakan.git
cd ayoMakan

composer install
npm install

cp .env.example .env
php artisan key:generate
```

### Environment variables

Open `.env` and fill in the values below. **Never commit your real `.env` or any secrets.** Get the actual values from your team.

```env
DB_CONNECTION=pgsql
DB_URL=postgresql://USER:PASSWORD@HOST:5432/postgres
DB_SSLMODE=require

SUPABASE_URL=https://YOUR-PROJECT.supabase.co
SUPABASE_KEY=your-supabase-anon-key
SUPABASE_SECRET=your-supabase-service-role-key
```

- `SUPABASE_KEY` (anon key) is used for sign up, login, and password changes.
- `SUPABASE_SECRET` (service role key) is used for uploading and deleting images in Supabase Storage. Keep it server-side only.

### Run the app

```bash
npm run dev
php artisan serve
```

Then open http://localhost:8000.

For a production build, run `npm run build` instead of `npm run dev`.

## Supabase Setup

The app expects the following in your Supabase project.

**Tables** (names are case-sensitive): `User`, `Recipes`, `Ingredients`, `Comments`, `CommentReplies`, `LikedRecipes`, `SavedRecipes`

**Storage buckets** (public): `Recipes` (recipe photos) and `UserProfile` (profile pictures)

**Auth:** Email and password sign-in enabled. Users must confirm their email before logging in.

## Project Structure

```
app/Http/Controllers/
├── LoginController.php        # register, login, logout
├── RecipeController.php       # home, feed, like/save, post recipe, saved/liked pages
├── RecipeDetailController.php # recipe detail page and ingredient matching
├── CommentController.php      # post comments
└── ProfileController.php      # profile, edit profile, delete recipe

resources/views/
├── home, recipe, recipedetail, saved, liked, post
├── profile, profileedit, login, register
├── components/                # recipe-card, header, footer, search-bar, filters
└── whole/master.blade.php     # main layout

resources/js/recipe-actions.js # like and save buttons (AJAX)
routes/web.php                 # all routes
```

## Main Routes

| Method | Route | Description |
| --- | --- | --- |
| GET | `/` | Home with ingredient search and popular recipes |
| GET | `/recipe` | Recipe feed |
| GET | `/recipedetail/{id}` | Recipe detail |
| GET | `/saved`, `/liked` | Your saved and liked recipes |
| GET, POST | `/post` | Post a recipe |
| POST | `/recipes/{id}/like`, `/recipes/{id}/save` | Toggle like or save |
| POST | `/recipes/{id}/comments` | Add a comment |
| GET | `/profile`, `/profile/edit` | View and edit profile |
| PUT | `/profile` | Update profile |
| DELETE | `/recipes/{id}` | Delete your own recipe |
| GET, POST | `/login`, `/register` | Auth |
| POST | `/logout` | Log out |

## Team Workflow

We use feature branches and pull requests.

```bash
git checkout main && git pull
git checkout -b feature/your-feature

# work, then
git add .
git commit -m "Describe your change"
git push -u origin feature/your-feature
```

Open a Pull Request into `main` on GitHub. After a merge, everyone should run:

```bash
git checkout main && git pull
composer install && npm install
php artisan route:clear && php artisan view:clear
```

## Team

- Carrisa Ferly Widjaya
- Erika Bakri
- Karnelia Lengkong
- Mercedes
- Yovela Mulyawan

## License

This project was built for educational purposes. Laravel is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).