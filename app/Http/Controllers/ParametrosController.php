<?php

namespace App\Http\Controllers;

use App\Models\Cargo;
use Illuminate\Http\Request;

class ParametrosController extends Controller
{
    public function index()
    {
        $cargos = Cargo::all();
        return view('administrador.parametros.index',['cargos' => $cargos]);
        
    }

    public function create()
    {
        return view('administrador.parametros.index');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombreCargos' => 'required|string|max:255',
        ]);

        $newCargo = Cargo::create($data);
        

        return redirect(route('admin.parametros_cargos'))->with('success', 'Cargo creado exitosamente.');
    }

    public function update(Request $request, Cargo $cargo)
    {
        $data = $request->validate([
            'nombreCargos' => 'required|string|max:255',
        ]);

        $cargo->update($data);

        return redirect()->route('admin.parametros_cargos')->with('success', 'Cargo actualizado correctamente.');
    }

    public function destroy(Cargo $cargo)
    {
        $cargo->delete();
        return redirect()->route('admin.parametros_cargos')->with('success', 'Cargo eliminado correctamente.');
    }
}