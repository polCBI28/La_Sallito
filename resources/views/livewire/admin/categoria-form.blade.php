<div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
    <h2 class="mb-6 text-xl font-bold text-zinc-800 dark:text-white">Registrar nueva categoría</h2>

    {{-- El formulario se envía al controlador (ruta admin.categorias.store) --}}
    <form action="{{ route('admin.categorias.store') }}" method="POST" class="space-y-5">
        @csrf

        <div class="grid gap-5 md:grid-cols-2">
            {{-- Nombre --}}
            <div>
                <label for="nombre" class="mb-1 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                    Nombre <span class="text-red-500">*</span>
                </label>
                <input type="text" id="nombre" name="nombre" value="{{ $errors->editar->any() ? '' : old('nombre') }}" maxlength="100" required
                    placeholder="Ej: Yogurt, Leche, Queso"
                    class="w-full rounded-lg border border-zinc-300 bg-white px-4 py-2.5 text-zinc-900 placeholder-zinc-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                @error('nombre')
                    <p class="mt-1 text-sm font-medium text-red-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- Descripción --}}
            <div>
                <label for="descripcion" class="mb-1 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                    Descripción
                </label>
                <input type="text" id="descripcion" name="descripcion" value="{{ $errors->editar->any() ? '' : old('descripcion') }}" maxlength="255"
                    placeholder="Describe la categoría (opcional)"
                    class="w-full rounded-lg border border-zinc-300 bg-white px-4 py-2.5 text-zinc-900 placeholder-zinc-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                @error('descripcion')
                    <p class="mt-1 text-sm font-medium text-red-500">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex items-center justify-between">
            <p class="text-sm text-zinc-500">Los campos con <span class="font-bold text-red-500">*</span> son obligatorios</p>
            <button type="submit"
                class="rounded-lg bg-blue-600 px-6 py-2.5 font-medium text-white shadow hover:bg-blue-700 focus:ring-2 focus:ring-blue-500">
                Registrar categoría
            </button>
        </div>
    </form>
</div>
