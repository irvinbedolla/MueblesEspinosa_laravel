<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonateController extends Controller
{
    /**
     * Inicia la suplantación de un usuario (Solo Admin).
     */
    public function start(Request $request, $id)
    {
        $admin = Auth::user();

        if (!$admin || !$admin->isAdmin()) {
            abort(403, 'Solo el administrador puede suplantar usuarios.');
        }

        if ((string) $admin->id === (string) $id) {
            return back()->with('error', 'Ya estás en tu propia cuenta.');
        }

        $targetUser = User::findOrFail($id);

        // Guardar el ID del administrador original antes de cambiar de sesión
        if (!session()->has('impersonator_id')) {
            session(['impersonator_id' => $admin->id]);
        }

        Auth::login($targetUser);
        $request->session()->regenerate();

        return redirect()->route('ventas.index') // Cambia a la ruta de inicio que prefieras (ej. 'home' o 'dashboard')
            ->with('success', "Ahora estás viendo el sistema como {$targetUser->username}.");
    }

    /**
     * Termina la suplantación y regresa a la cuenta del administrador.
     */
    public function leave(Request $request)
    {
        $impersonatorId = session('impersonator_id');

        if (!$impersonatorId) {
            return redirect('/');
        }

        $admin = User::find($impersonatorId);

        if (!$admin) {
            session()->forget('impersonator_id');
            Auth::logout();
            return redirect()->route('login');
        }

        Auth::login($admin);
        session()->forget('impersonator_id');
        $request->session()->regenerate();

        return redirect()->route('users.index') // Cambia por tu ruta del listado de usuarios
            ->with('success', 'Has regresado a tu sesión de administrador.');
    }
}