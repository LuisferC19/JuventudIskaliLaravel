@extends('layouts.app')
@section('title','Portada CMS')
@section('content')
<link rel="stylesheet" href="{{ asset('css/cms.css') }}">
<main class="cms-page">
  @include('cms._pestanas',['active'=>'banners'])
  <header class="cms-header"><div><h1>Portada</h1><p>Imágenes principales que aparecen en el sitio público.</p></div><div><a class="btn btn-secondary btn-ver" target="_blank" href="/">Ver sitio público</a><button class="btn btn-primary btn-registrar" type="button" onclick="openModal('bannerNuevo')">Nuevo banner</button></div></header>
  <div class="cms-grid">
  @forelse($items as $item)
    <article class="cms-card">
      <img class="cms-thumb" src="{{ cms_imagen_url($item->imagen) }}" alt="{{ $item->alt }}">
      <div class="cms-card-body"><div class="cms-card-title"><h3>{{ $item->titulo }}</h3><label class="cms-switch"><input type="checkbox" data-toggle-url="{{ route('cms.banners.toggle',$item) }}" {{ $item->activo?'checked':'' }}><span></span></label></div><p>{{ $item->texto }}</p><div class="toolbar"><span>Orden {{ $item->orden }}</span><button class="btn btn-secondary btn-sm" data-move-url="{{ route('cms.banners.mover',['banner'=>$item->id_banner,'direccion'=>'arriba']) }}">Subir</button><button class="btn btn-secondary btn-sm" data-move-url="{{ route('cms.banners.mover',['banner'=>$item->id_banner,'direccion'=>'abajo']) }}">Bajar</button><button class="btn btn-secondary btn-sm btn-editar" onclick="openModal('banner{{$item->id_banner}}')">Editar</button><button class="btn btn-danger btn-sm btn-eliminar" data-delete-name="{{ $item->titulo }}" data-delete-url="{{ route('cms.banners.destroy',$item) }}">Eliminar</button></div></div>
    </article>
  @empty
    <div class="cms-empty"><h2>Aún no hay banners</h2><p>Crea el primer banner de la portada.</p><button class="btn btn-primary btn-registrar" onclick="openModal('bannerNuevo')">Nuevo banner</button></div>
  @endforelse
  </div>
</main>
<div id="bannerNuevo" class="modal-overlay"><div class="modal"><h2>Nuevo banner</h2><form method="POST" action="{{ route('cms.banners.store') }}" enctype="multipart/form-data">@csrf@include('cms._banner_form',['item'=>null])<div class="toolbar"><button type="button" class="btn btn-secondary btn-cancelar" onclick="closeModal('bannerNuevo')">Cancelar</button><button class="btn btn-primary btn-registrar cms-submit">Guardar banner</button></div></form></div></div>
@foreach($items as $item)<div id="banner{{$item->id_banner}}" class="modal-overlay"><div class="modal"><h2>Editar banner</h2><form method="POST" action="{{ route('cms.banners.update',$item) }}" enctype="multipart/form-data">@csrf @method('PUT')@include('cms._banner_form',['item'=>$item])<div class="toolbar"><button type="button" class="btn btn-secondary btn-cancelar" onclick="closeModal('banner{{$item->id_banner}}')">Cancelar</button><button class="btn btn-primary btn-editar cms-submit">Guardar cambios</button></div></form></div></div>@endforeach
@include('cms._scripts')
@endsection
