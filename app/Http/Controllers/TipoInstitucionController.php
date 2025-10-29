<?php

namespace App\Http\Controllers;

use App\Models\TipoInstitucion;
use Illuminate\Http\Request;

class TipoInstitucionController extends Controller
{
    public function index()
    {
        $tipos = TipoInstitucion::all();
        return view('administrador.parametros.tipoInstitucion', ['tipos' => $tipos]);
    }

    public function create()
    {
        return view('administrador.parametros.tiposInstitucion');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombreTipoInstitucion' => 'required|string|max:255',
        ]);

        $newTipo = TipoInstitucion::create($data);

        return redirect(route('admin.parametros_tipos_institucion'))->with('success', 'Tipo de institución creado exitosamente.');
    }

    public function update(Request $request, TipoInstitucion $tipo)
    {
        $data = $request->validate([
            'nombreTipoInstitucion' => 'required|string|max:255',
        ]);

        $tipo->update($data);

        return redirect()->route('admin.parametros_tipos_institucion')->with('success', 'Tipo de institución actualizado correctamente.');
    }

    public function destroy(TipoInstitucion $tipo)
    {
        $tipo->delete();
        return redirect()->route('admin.parametros_tipos_institucion')->with('success', 'Tipo de institución eliminado correctamente.');
    }
}