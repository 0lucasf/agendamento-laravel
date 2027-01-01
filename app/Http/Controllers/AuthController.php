<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function mostrarLogin()
    {
        return view('auth.login');
    }

    public function entrar(Request $request)
    {
        // Caixa do e-mail não pode impedir o login do dono.
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }

        $dados = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Digite o e-mail.',
            'password.required' => 'Digite a senha.',
        ]);

        if (! Auth::attempt($dados)) {
            return back()
                ->withErrors(['email' => 'E-mail ou senha não conferem.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('agenda'));
    }

    public function sair(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
