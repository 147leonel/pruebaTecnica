<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sección de Noticias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .skel {
            background: #eee;
            border-radius: 8px;
            position: relative;
            overflow: hidden;
        }

        .skel::after {
            content: "";
            position: absolute;
            inset: 0;
            transform: translateX(-100%);
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .45), transparent);
            animation: sh 1.2s infinite;
        }

        @keyframes sh {
            100% {
                transform: translateX(100%);
            }
        }

        .card-skel {
            height: 160px;
        }

        .badge-cat {
            font-size: .75rem;
        }
    </style>

</head>

<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">

            <a class="navbar-brand" href="#">Portal de Noticias</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    Bienvenido,{{ ($user->name ?? $user->user ?? $user->email) ?: 'Usuario' }}
                </span>
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button class="btn btn-danger mx-2">Cerrar sesion</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Filtro por categorías -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Filtrar por Categoría</h5>
                        <div id="news-filters" class="mb-3 d-flex flex-wrap gap-2">
                            <button class="btn btn-sm btn-outline-secondary active" data-category="">Todas</button>
                            <button class="btn btn-sm btn-outline-secondary" data-category="business">Negocios</button>
                            <button class="btn btn-sm btn-outline-secondary"
                                data-category="entertainment">Entretenimiento</button>
                            <button class="btn btn-sm btn-outline-secondary" data-category="health">Salud</button>
                            <button class="btn btn-sm btn-outline-secondary" data-category="science">Ciencia</button>
                            <button class="btn btn-sm btn-outline-secondary" data-category="sports">Deportes</button>
                            <button class="btn btn-sm btn-outline-secondary"
                                data-category="technology">Tecnología</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div id="news-error" class="alert alert-danger mb-3" style="display:none;"></div>
                <div id="noNews" class="alert alert-warning" style="display: none;">No hay noticias disponibles.</div>

                <div id="news-list" class="row gy-3">
                </div>
                <div id="news-sentinel" class="py-3 text-center text-muted">Cargando más…</div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentCategory = 'todas';

        document.addEventListener('DOMContentLoaded', function () {
            loadUserInfo();
            // loadNews desactivado;
            // loadNews('todas');
        });

        function loadUserInfo() {
            // document.getElementById('userName').textContent = 'Juan Pérez';
        }

        function filterNews(category) {
            currentCategory = category;

            document.querySelectorAll('.btn-group .btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');

            loadNews(category);
        }

        function loadNews(category) {
            fetch(`get_news.php?category=${category}`)
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('newsContainer');
                    const noNews = document.getElementById('noNews');

                    if (data.success && data.news.length > 0) {
                        container.innerHTML = '';
                        data.news.forEach(news => {
                            const newsCard = `
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h5 class="card-title">${news.titulo}</h5>
                                            <span class="badge bg-secondary">${news.categoria}</span>
                                        </div>
                                        <p class="card-text">${news.contenido}</p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                Por: ${news....utor} | ${ new Date(news.fecha_publicacion).toLocaleDateString() }
                                            </small >
                        <button class="btn btn-primary btn-sm">Leer más</button>
                                        </div >
                                    </div >
                                </div >
                            `;
                            container.innerHTML += newsCard;
                        });
                        noNews.style.display = 'none';
                    } else {
                        container.innerHTML = '';
                        noNews.style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('newsContainer').innerHTML =
                        '<div class="alert alert-danger">Error al cargar las noticias</div>';
                });
        }
    </script>
    <script>
  const NEWS_ENDPOINT  = "{{ route('news.index') }}";
  const NEWS_SHOW_BASE = "{{ url('/news') }}";

  (function () {
    const list     = document.getElementById('news-list');
    const filters  = document.getElementById('news-filters');
    const sentinel = document.getElementById('news-sentinel');

    let page = 1, perPage = 12, category = '';
    let loading = false, hasMore = true;
    const shown = new Set();

    function addSkeleton(n = 6) {
      const wrap = document.createElement('div');
      wrap.className = 'row gy-3 skels';
      for (let i = 0; i < n; i++) {
        const col = document.createElement('div');
        col.className = 'col-12 col-md-6 col-lg-4';
        const sk = document.createElement('div');
        sk.className = 'skel card-skel mb-2';
        col.appendChild(sk);
        wrap.appendChild(col);
      }
      list.appendChild(wrap);
      return wrap;
    }

    function buildCard(item) {
      const col = document.createElement('div');
      col.className = 'col-12 col-md-6 col-lg-4';

      const card = document.createElement('article');
      card.className = 'card h-100';

      if (item.image) {
        const img = document.createElement('img');
        img.className = 'card-img-top';
        img.loading = 'lazy';
        img.src = item.image;
        img.alt = '';
        card.appendChild(img);
      }

      const body = document.createElement('div');
      body.className = 'card-body';

      const h = document.createElement('h6');
      h.className = 'card-title';
      h.textContent = item.title || 'Sin título';
      body.appendChild(h);

      if (item.category) {
        const b = document.createElement('span');
        b.className = 'badge text-bg-secondary badge-cat me-2';
        b.textContent = item.category;
        body.appendChild(b);
      }

      if (item.description) {
        const p = document.createElement('p');
        p.className = 'card-text mt-2';
        p.textContent = item.description;
        body.appendChild(p);
      }

      if (item.source) {
        const small = document.createElement('small');
        small.className = 'text-muted';
        small.textContent = item.source;
        body.appendChild(small);
      }

      const actions = document.createElement('div');
      actions.className = 'mt-2';
      const a = document.createElement('a');
      a.className = 'btn btn-sm btn-outline-primary';
      a.href = `${ NEWS_SHOW_BASE }/${item.id}`;
                    a.textContent = 'Ver más';
                    actions.appendChild(a);

                    body.appendChild(actions);
                    card.appendChild(body);
                    col.appendChild(card);
                    return col;
                }

    async function loadPage() {
                        if (loading || !hasMore) return;
                        loading = true;
                        const skels = addSkeleton(6);

                        try {
                            const url = new URL(NEWS_ENDPOINT);
                            url.searchParams.set('page', page);
                            url.searchParams.set('per_page', perPage);
                            if (category) url.searchParams.set('category', category);

                            const res = await fetch(url, {
                                headers: { 'Accept': 'application/json' },
                                credentials: 'same-origin',
                            });

                            if (!res.ok) {
                                const text = await res.text().catch(() => '');
                                console.warn('NEWS fetch failed', res.status, text);
                                sentinel.textContent = 'Cargar más…';
                                return;
                            }

                            const data = await res.json();
                            const items = Array.isArray(data.items) ? data.items : [];
                            hasMore = !!data.has_more;

                            if (page === 1 && items.length === 0) {
                                const empty = document.createElement('div');
                                empty.className = 'text-center text-muted py-4 w-100';
                                empty.textContent = 'Sin noticias para esta categoría.';
                                list.appendChild(empty);
                            } else {
                                const frag = document.createDocumentFragment();
                                for (const it of items) {
                                    const key = it.id || it.url || (it.title + '|' + it.published_at);
                                    if (shown.has(key)) continue;
                                    shown.add(key);
                                    frag.appendChild(buildCard(it));
                                }
                                list.appendChild(frag);
                            }

                            if (hasMore) {
                                page += 1;
                            } else {
                                sentinel.textContent = 'No hay más noticias';
                                observer.disconnect();
                            }
                        } catch (e) {
                            console.warn('NEWS fetch error', e);
                            sentinel.textContent = 'Cargar más…';
                        } finally {
                            skels.remove();
                            loading = false;
                        }
                    }

    if (filters) {
                filters.addEventListener('click', (ev) => {
                    const btn = ev.target.closest('[data-category]');
                    if (!btn) return;
                    filters.querySelectorAll('[data-category].active').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');

                    category = btn.getAttribute('data-category') || '';
                    page = 1; hasMore = true; shown.clear();
                    list.innerHTML = '';
                    sentinel.textContent = 'Cargando más…';
                    observer.disconnect();
                    observer.observe(sentinel);
                    loadPage();
                });
            }

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(e => { if (e.isIntersecting) loadPage(); });
            }, { rootMargin: '400px 0px' });

            observer.observe(sentinel);
            loadPage();
        }) ();
    </script>

</body>

</html>