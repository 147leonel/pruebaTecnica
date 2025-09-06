<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <title>{{ $item['title'] ?? 'Noticia' }}</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
  <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
      <a class="navbar-brand" href="{{ url('/home') }}">← Volver</a>
      <span class="navbar-text text-white ms-3">Detalle de noticia</span>
    </div>
  </nav>

  <div class="container py-4">
    <h1 class="h3 mb-3">{{ $item['title'] }}</h1>

    <div class="mb-3">
      @if($item['category'])
        <span class="badge text-bg-secondary me-2">{{ $item['category'] }}</span>
      @endif
      @if($item['source'])
        <span class="badge text-bg-info">{{ $item['source'] }}</span>
      @endif
    </div>

    @if($item['image'])
      <img src="{{ $item['image'] }}" class="img-fluid rounded mb-3" alt="">
    @endif

    @if($item['published_at'] || $item['author'])
      <p class="text-muted">
        @if($item['author']) <strong>Autor:</strong> {{ $item['author'] }} · @endif
        @if($item['published_at']) <strong>Fecha:</strong>
        {{ \Illuminate\Support\Carbon::parse($item['published_at'])->format('d/m/Y H:i') }} @endif
      </p>
    @endif

    @if($item['description'])
      <p class="fs-5">{{ $item['description'] }}</p>
    @else
      <p class="text-muted">No hay descripción disponible.</p>
    @endif

    @if($item['url'])
      <a href="{{ $item['url'] }}" target="_blank" rel="noopener" class="btn btn-outline-primary mt-3">
        Ver fuente original
      </a>
    @endif
  </div>
  @if(!empty($related))
    <hr class="my-4">

    <h2 class="h5 mb-3">Más de {{ ucfirst($item['category'] ?? 'esta categoría') }}</h2>

    <div class="row gy-3">
      @foreach($related as $r)
        <div class="col-12 col-md-6 col-lg-4">
          <article class="card h-100">
            @if(!empty($r['image']))
              <img src="{{ $r['image'] }}" class="card-img-top" alt="" loading="lazy">
            @endif

            <div class="card-body">
              <h6 class="card-title">{{ $r['title'] ?? 'Sin título' }}</h6>

              @if(!empty($r['source']))
                <small class="text-muted d-block mb-2">{{ $r['source'] }}</small>
              @endif

              @if(!empty($r['description']))
                <p class="card-text">{{ $r['description'] }}</p>
              @endif

              <a href="{{ route('news.show', $r['id']) }}" class="btn btn-sm btn-outline-primary">
                Ver más
              </a>
            </div>
          </article>
        </div>
      @endforeach
    </div>
  @endif

</body>

</html>