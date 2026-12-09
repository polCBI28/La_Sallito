<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    /**
     * Muestra la pantalla de categorías (formulario + tabla).
     */
    public function index()
    {
        return view('admin.categorias.index');
    }

    /**
     * Guarda una categoría nueva.
     */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100|unique:categorias,nombre',
            'descripcion' => 'nullable|string|max:255',
        ]);

        Categoria::create($datos);

        return redirect()->route('admin.categorias.index')
            ->with('success', 'La categoría fue registrada correctamente.');
    }

    /**
     * Actualiza una categoría existente.
     * Laravel busca la categoría por el id de la URL (Route Model Binding).
     */
    public function update(Request $request, Categoria $categoria)
    {
        // validateWithBag('editar'): los errores de edición van en su propia "bolsa"
        // para que no aparezcan debajo del formulario de registro
        $datos = $request->validateWithBag('editar', [
            // Al editar, el nombre debe ser único, pero ignorando a esta misma categoría
            'nombre' => 'required|string|max:100|unique:categorias,nombre,'.$categoria->id,
            'descripcion' => 'nullable|string|max:255',
        ]);

        $categoria->update($datos);

        return redirect()->route('admin.categorias.index')
            ->with('success', 'La categoría fue actualizada correctamente.');
    }

    /**
     * No borra: activa o desactiva la categoría para conservar el historial.
     */
    public function destroy(Categoria $categoria)
    {
        $categoria->update(['activo' => ! $categoria->activo]);

        $estado = $categoria->activo ? 'activada' : 'desactivada';

        return redirect()->route('admin.categorias.index')
            ->with('success', "La categoría fue {$estado} correctamente.");
    }
}
