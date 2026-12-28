<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FotoController extends Controller
{
    public function store(Request $request)
    {
        $request->validateWithBag('foto', ['foto' => 'required|image|mimes:jpeg,png,webp|max:2048'], [
            'foto.*' => 'Elige una imagen JPG, PNG o WebP de hasta 2 MB.',
        ]);

        $this->cambiar($request, $request->file('foto')->store('perfiles'));

        return back()->with('success', 'Foto guardada.');
    }

    public function destroy(Request $request)
    {
        $this->cambiar($request, null);

        return back()->with('success', 'Foto quitada.');
    }

    private function cambiar(Request $request, ?string $ruta): void
    {
        $user     = $request->user();
        $anterior = $user->foto_path;
        $user->forceFill(['foto_path' => $ruta])->save();

        if ($anterior !== null) {
            Storage::delete($anterior);
        }
    }
}
