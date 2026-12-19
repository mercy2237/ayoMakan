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

    public function showLogin(){ 
        if (session()->has('user')) {
            return redirect('/');
        }
        return view('login'); 
    }
    public function showRegister(){ 
        if (session()->has('user')) {
            return redirect('/');
        }
        return view('register'); 
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'username'    => ['required', 'string', 'max:255','unique:User,username'],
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
        if (!$uid){
            return back()-> withErrors(['email' =>'Sign up failed. PLease Try again.'])->withInput();
        }

        $path = null;

        if ($request->hasFile('profile_pic')) {
            $file = $request->file('profile_pic');
            $filename = \Illuminate\Support\Str::uuid() . '.' . $file->getClientOriginalExtension();

            $upload = Http::withHeaders([
                    'apikey'        => config('services.supabase.secret'),
                    'Authorization' => 'Bearer ' . config('services.supabase.secret'),
                    'Content-Type'  => $file->getMimeType(),
                    'x-upsert'      => 'true',
                ])
                ->withBody(file_get_contents($file->getRealPath()), $file->getMimeType())
                ->post(config('services.supabase.url') . '/storage/v1/object/UserProfile/' . $filename);

            if ($upload->failed()) {
                return back()->withErrors(['profile_pic' => 'Image upload failed: ' . $upload->body()])->withInput();
            }

            $path = $filename;
        }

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

        return redirect('/login')->with('Success', 'Account Created!');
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
            $error = $res->json('error_code') === 'email_not_confirmed'
                ? 'Please confirm your email before logging in.'
                : 'Email or password is incorrect';

            return back()
                ->withErrors(['email' => $error])
                ->onlyInput('email');
        }

        $uid = $res->json('user.id');
        $profile = DB::table('User')->where('user_id', $uid)->first();

        //Account exist in supabase auth but no profile
        if(!$profile){
            return back()->withErrors(['email'=> 'Account not found. Please sign up first.'])
            -> onlyInput('email');
        }
        $request->session()->regenerate();
        $request->session()->put('user', [
            'user_id'      => $uid,
            'username'     => $profile->username ?? $request->email,
            'profile_pic'  => $profile->profile_pic ?? null,
            'access_token' => $res->json('access_token'),
        ]);

        return redirect('/');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}