<?php

use App\Models\Categoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('los invitados no pueden ver las categorías', function () {
    $this->get(route('admin.categorias.index'))->assertRedirect(route('login'));
});

test('un usuario puede ver la pantalla de categorías', function () {
    Categoria::create(['nombre' => 'Yogurt']);

    $this->actingAs(User::factory()->create())
        ->get(route('admin.categorias.index'))
        ->assertOk()
        ->assertSee('Registrar nueva categoría')
        ->assertSee('Yogurt');
});

test('se puede registrar una categoría', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.categorias.store'), ['nombre' => 'Queso', 'descripcion' => 'Quesos frescos'])
        ->assertRedirect(route('admin.categorias.index'))
        ->assertSessionHas('success');

    expect(Categoria::where('nombre', 'Queso')->exists())->toBeTrue();
});

test('no se puede repetir el nombre de una categoría', function () {
    Categoria::create(['nombre' => 'Leche']);

    $this->actingAs(User::factory()->create())
        ->post(route('admin.categorias.store'), ['nombre' => 'Leche'])
        ->assertSessionHasErrors('nombre');
});

test('al editar no se puede usar un nombre que ya existe', function () {
    Categoria::create(['nombre' => 'Queso']);
    $leche = Categoria::create(['nombre' => 'Leche']);

    $this->actingAs(User::factory()->create())
        ->put(route('admin.categorias.update', $leche), ['nombre' => 'Queso'])
        ->assertSessionHasErrorsIn('editar', 'nombre');
});

test('se puede editar una categoría', function () {
    $categoria = Categoria::create(['nombre' => 'Yogur']);

    $this->actingAs(User::factory()->create())
        ->put(route('admin.categorias.update', $categoria), ['nombre' => 'Yogurt'])
        ->assertRedirect(route('admin.categorias.index'));

    expect($categoria->fresh()->nombre)->toBe('Yogurt');
});

test('desactivar no borra la categoría', function () {
    $categoria = Categoria::create(['nombre' => 'Mantequilla']);

    $this->actingAs(User::factory()->create())
        ->delete(route('admin.categorias.destroy', $categoria));

    expect($categoria->fresh())->not->toBeNull()
        ->and($categoria->fresh()->activo)->toBeFalse();
});

test('un usuario sin correo verificado puede entrar al sistema', function () {
    $usuario = User::factory()->unverified()->create();

    $this->actingAs($usuario)->get(route('admin.categorias.index'))->assertOk();
    $this->actingAs($usuario)->get(route('dashboard'))->assertOk();
});
