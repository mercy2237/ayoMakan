<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class LoginController extends Controller
{
    private function supabase()
    {
        return Http::withHeaders(['apikey' => config('services.supabase.key')]);
    }

    public function showLogin()    { return view('login'); }
    public function showRegister() { return view('register'); }

    public function register(Request $request)
    {
        $data = $request->validate([
            'username'    => ['required', 'string', 'max:255'],
            'email'       => ['required', 'email'],
            'password'    => ['required', 'confirmed', 'min:8'],
            'profile_pic' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $res = $this->supabase()->post(config('services.supabase.url') . '/auth/v1/signup', [
            'email'    => $data['email'],
            'password' => $data['password'],
        ]);

        if ($res->failed()) {
            $msg = $res->json('msg') ?? $res->json('error_description') ?? 'Sign up failed.';
            return back()->withErrors(['email' => $msg])->withInput();
        }

        $uid = $res->json('user.id') ?? $res->json('id');

        $path = $request->hasFile('profile_pic')
            ? $request->file('profile_pic')->store('profiles', 'public')
            : null;

        DB::table('User')->insert([
            'user_id'     => $uid,
            'username'    => $data['username'],
            'profile_pic' => $path,
            'created_at'  => now(),
        ]);

        $request->session()->regenerate();
        $request->session()->put('user', [
            'user_id'      => $uid,
            'username'     => $data['username'],
            'profile_pic'  => $path,
            'access_token' => $res->json('access_token'),
        ]);

        return redirect('/recipe');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        $res = $this->supabase()->post(
            config('services.supabase.url') . '/auth/v1/token?grant_type=password',
            ['email' => $request->email, 'password' => $request->password]
        );

        if ($res->failed()) {
            return back()
                ->withErrors(['email' => 'Email or password is incorrect.'])
                ->onlyInput('email');
        }

        $uid = $res->json('user.id');
        $profile = DB::table('User')->where('user_id', $uid)->first();

        $request->session()->regenerate();
        $request->session()->put('user', [
            'user_id'      => $uid,
            'username'     => $profile->username ?? $request->email,
            'profile_pic'  => $profile->profile_pic ?? null,
            'access_token' => $res->json('access_token'),
        ]);

        return redirect('/recipe');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}