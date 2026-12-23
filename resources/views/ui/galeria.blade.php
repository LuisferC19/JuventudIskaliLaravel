@extends('layouts.app')

@section('title', 'Galería UI')

@section('content')
<main class="ui-gallery">
    <header class="ui-gallery__header">
        <div>
            <h1>Galería de componentes</h1>
            <p>Base visual Iskali Vibrante · tema claro y oscuro</p>
        </div>
        <x-ui.theme-toggle />
    </header>

    <x-ui.card class="ui-gallery__proof">
        <div class="tw:flex tw:flex-wrap tw:items-center tw:gap-3 tw:rounded-ui tw:bg-surface tw:p-4 tw:text-text">
            <strong>Tailwind 4 activo</strong>
            <span class="tw:rounded-full tw:bg-primary tw:px-3 tw:py-1 tw:text-on-primary tw:dark:ring-1 tw:dark:ring-border">Clase tw: prefijada</span>
            <span class="tw:text-muted">utilities con tema</span>
        </div>
    </x-ui.card>

    <div class="ui-gallery__grid">
        <x-ui.card class="ui-gallery__section">
            <h2>Botones</h2>
            <div class="ui-gallery__actions">
                <x-ui.button variant="primary">Principal</x-ui.button>
                <x-ui.button variant="secondary">Secundario</x-ui.button>
                <x-ui.button variant="danger">Peligro</x-ui.button>
                <x-ui.button variant="ghost">Fantasma</x-ui.button>
                <x-ui.button size="sm" variant="primary">Pequeño</x-ui.button>
                <x-ui.button href="#campos" variant="secondary">Enlace</x-ui.button>
            </div>
            <form method="get" action="{{ route('ui.gallery') }}">
                <x-ui.button type="submit" variant="primary">Guardar demostración</x-ui.button>
            </form>
            <form method="get" action="{{ route('ui.gallery') }}" data-confirm="¿Continuar con la acción de demostración?" data-confirm-ok="Continuar">
                <x-ui.button type="submit" variant="danger">Probar confirmación</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card class="ui-gallery__section" id="campos">
            <h2>Campos</h2>
            <x-ui.input name="demo.nombre" label="Nombre" value="Ada Iskali" hint="Campo de texto con ayuda." required maxlength="40">
                <x-slot:icon><span aria-hidden="true">◎</span></x-slot:icon>
            </x-ui.input>
            <x-ui.input name="demo.clave" label="Contraseña" type="password" value="ejemplo123" />
            <x-ui.select name="demo.estado" label="Estado" :options="['activo' => 'Activo', 'pendiente' => 'Pendiente']" value="activo" />
            <x-ui.textarea name="demo.descripcion" label="Descripción" value="Un ejemplo de texto en varias líneas." hint="Puedes añadir una descripción." maxlength="120" />
        </x-ui.card>

        <x-ui.card class="ui-gallery__section">
            <h2>Badges y alertas</h2>
            <div class="ui-gallery__actions">
                <x-ui.badge>Neutral</x-ui.badge>
                <x-ui.badge variant="success">Éxito</x-ui.badge>
                <x-ui.badge variant="warning">Aviso</x-ui.badge>
                <x-ui.badge variant="danger">Error</x-ui.badge>
            </div>
            <x-ui.alert>Información útil para la persona usuaria.</x-ui.alert>
            <x-ui.alert variant="success">Los cambios se guardaron correctamente.</x-ui.alert>
            <x-ui.alert variant="warning">Revisa los datos antes de continuar.</x-ui.alert>
            <x-ui.alert variant="danger">No se pudo completar la acción.</x-ui.alert>
        </x-ui.card>

        <x-ui.card class="ui-gallery__section">
            <h2>Toasts</h2>
            <p>Se cierran automáticamente después de cinco segundos y se pausan al pasar el cursor.</p>
            <div class="ui-gallery__actions">
                <x-ui.button type="button" @click="$store.toast.show('success', 'Se guardó correctamente.')">Toast éxito</x-ui.button>
                <x-ui.button type="button" variant="danger" @click="$store.toast.show('error', 'Ocurrió un error.')">Toast error</x-ui.button>
                <x-ui.button type="button" variant="secondary" @click="$store.toast.show('info', 'Aviso informativo.')">Toast info</x-ui.button>
            </div>
        </x-ui.card>

        <x-ui.card>
            <x-ui.empty-state title="Sin registros por ahora" text="Cuando haya información disponible, aparecerá en esta sección.">
                <x-slot:icon><span aria-hidden="true">＋</span></x-slot:icon>
                <x-slot:action><x-ui.button type="button">Crear registro</x-ui.button></x-slot:action>
            </x-ui.empty-state>
        </x-ui.card>
    </div>
</main>
@endsection
