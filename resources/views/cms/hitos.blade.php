@extends('layouts.app')
@section('title','Historia CMS')
@section('page-title','Sitio web')
@section('content')
<div class="main">
@include('partials.topbar')
<main id="main-content" class="content"><div class="cms-page">
@include('cms._pestanas',['active'=>'hitos'])
<header class="cms-header"><div><h1>Historia</h1><p>Administra la línea de tiempo por año.</p></div><button class="btn btn-primary btn-registrar" type="button" onclick="openModal('hitoNuevo')">Nuevo hito</button></header>
<p class="cms-help">No subas fotos con rostros de menores sin carta de autorización firmada del tutor.</p>
<div class="cms-grid">
@forelse($items as $item)
<article class="cms-card">
@if($item->imagen)<img class="cms-thumb" src="{{ cms_imagen_url($item->imagen) }}" alt="{{ $item->alt }}">@endif
<div class="cms-card-body"><div class="cms-card-title"><h3>{{ $item->anio }} · {{ $item->titulo }}</h3><label class="cms-switch"><input type="checkbox" data-toggle-url="{{ route('cms.hitos.toggle',$item) }}" {{ $item->activo?'checked':'' }}><span></span></label></div><p>{{ $item->texto }}</p>
<div class="toolbar"><button class="btn btn-secondary btn-sm btn-editar" onclick="openModal('hito{{ $item->id_hito }}')">Editar</button><button class="btn btn-danger btn-sm btn-eliminar" data-delete-name="{{ $item->titulo }}" data-delete-url="{{ route('cms.hitos.destroy',$item) }}">Eliminar</button></div></div>
</article>
@empty
<div class="cms-empty"><h2>Aún no hay hitos</h2><button class="btn btn-primary btn-registrar" onclick="openModal('hitoNuevo')">Nuevo hito</button></div>
@endforelse
</div>
</div></main></div>
<div id="hitoNuevo" class="modal-overlay"><div class="modal"><h2>Nuevo hito</h2><form method="POST" action="{{ route('cms.hitos.store') }}" enctype="multipart/form-data">@csrf @include('cms._hito_form',['item'=>null])<div class="toolbar"><button type="button" class="btn btn-secondary btn-cancelar" onclick="closeModal('hitoNuevo')">Cancelar</button><button class="btn btn-primary cms-submit">Guardar hito</button></div></form></div></div>
@foreach($items as $item)<div id="hito{{ $item->id_hito }}" class="modal-overlay"><div class="modal"><h2>Editar hito</h2><form method="POST" action="{{ route('cms.hitos.update',$item) }}" enctype="multipart/form-data">@csrf @method('PUT') @include('cms._hito_form',['item'=>$item])<div class="toolbar"><button type="button" class="btn btn-secondary btn-cancelar" onclick="closeModal('hito{{ $item->id_hito }}')">Cancelar</button><button class="btn btn-primary cms-submit">Guardar cambios</button></div></form></div></div>@endforeach
@include('cms._scripts')
@endsection
