<?php

namespace App\Http\Controllers;

use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        $role = data_get(Session::get('utilisateur'), 'role');

        if (in_array($role, Utilisateur::ROLES_CRM, true)) {
            return redirect()->route(Utilisateur::routeAccueil($role));
        }

        return view('login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $login = trim((string) $request->input('login'));
        $password = (string) $request->input('password');

        $utilisateur = Utilisateur::query()
            ->where('login', $login)
            ->where('password', hash('sha256', $password))
            ->first();

        if (! $utilisateur) {
            $existe = Utilisateur::query()->where('login', $login)->exists();

            return back()->withErrors([
                'login' => $existe
                    ? 'Mot de passe incorrect.'
                    : 'Login ou mot de passe incorrect.',
            ])->withInput();
        }

        if ($utilisateur->statut_compte == 0) {
            return back()->withErrors([
                'login' => 'Votre compte est désactivé. Contactez l\'administrateur.',
            ])->withInput();
        }

        if (! in_array($utilisateur->role, Utilisateur::ROLES_CRM, true)) {
            return back()->withErrors([
                'login' => 'Seuls les commerciaux, managers et managers admin peuvent se connecter à cet espace.',
            ])->withInput();
        }

        Session::put('utilisateur', [
            'id' => $utilisateur->id,
            'nom' => $utilisateur->nom,
            'prenoms' => $utilisateur->prenoms,
            'login' => $utilisateur->login,
            'role' => $utilisateur->role,
            'avatar' => $utilisateur->avatar,
            'boutique_id' => $utilisateur->boutique_id,
        ]);

        if ($request->boolean('remember')) {
            Session::put('remember', true);
        }

        return redirect()->route(Utilisateur::routeAccueil($utilisateur->role))->with('success', 'Connexion réussie !');
    }

    public function logout()
    {
        Session::forget('utilisateur');
        Session::flush();

        return redirect()->route('login')->with('success', 'Déconnexion réussie !');
    }

    public function avatar()
    {
        $id = (int) data_get(Session::get('utilisateur'), 'id', 0);
        abort_unless($id > 0, 404);

        $utilisateur = Utilisateur::query()->find($id);
        abort_unless($utilisateur, 404);

        $key = $utilisateur->avatarKey();

        try {
            $contents = Storage::disk('r2')->get($key);
            if (is_string($contents) && $contents !== '') {
                return response($contents, 200, [
                    'Content-Type' => 'image/png',
                    'Cache-Control' => 'private, max-age=60',
                ]);
            }
        } catch (\Throwable) {
            //
        }

        $fallback = public_path('assets/img/avatars/1.png');
        if (is_file($fallback)) {
            return response()->file($fallback);
        }

        abort(404);
    }
}
