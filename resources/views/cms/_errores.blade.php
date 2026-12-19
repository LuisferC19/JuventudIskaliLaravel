@if ($errors->any())
  <div class="alert alert-danger" role="alert">
    <strong>Revisa la información:</strong>
    <ul>
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif
