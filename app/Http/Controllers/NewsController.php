<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class NewsController extends Controller
{
    private function mapAndCache(array $n): array
    {
        $mapped = [
            'title'        => $n['title'] ?? null,
            'description'  => $n['description'] ?? null,
            'url'          => $n['url'] ?? null,
            'image'        => $n['image'] ?? null,
            'category'     => $n['category'] ?? 'general',
            'source'       => $n['source'] ?? null,
            'published_at' => $n['published_at'] ?? null,
            'author'       => $n['author'] ?? null,
            'language'     => $n['language'] ?? null,
            'country'      => $n['country'] ?? null,
        ];

        // id estable (enlaza al detalle interno)
        $base = ($mapped['url'] ?: ($mapped['title'] ?? '')) . '|' . ($mapped['published_at'] ?? '');
        $mapped['id'] = substr(sha1($base), 0, 16);

        Cache::put('news:item:' . $mapped['id'], $mapped, now()->addMinutes(60));
        return $mapped;
    }
    public function index(Request $request)
    {
        $validated = $request->validate([
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'category' => ['nullable', 'string', 'max:50'],
        ]);

        $page     = (int)($validated['page'] ?? 1);
        $perPage  = (int)($validated['per_page'] ?? 12);
        $category = $validated['category'] ?? null;
        $offset   = ($page - 1) * $perPage;

        $params = [
            'access_key' => env('MEDIASTACK_KEY'),
            'languages'  => 'es',
            'countries'  => 'mx,ar,es,co,cl,pe,gt',
            'sort'       => 'published_desc',
            'limit'      => $perPage,
            'offset'     => $offset,
        ];
        if ($category) {
            $params['categories'] = $category;
        }

        $cacheKey = 'news:' . md5(json_encode($params));
        $resp = Cache::remember($cacheKey, 60, function () use ($params) {
            return Http::timeout(10)->get('http://api.mediastack.com/v1/news', $params)->json();
        }); // <- $resp es la respuesta

        if (!is_array($resp) || !isset($resp['data'])) {
            return response()->json(['error' => 'No se pudo cargar'], 502);
        }

        // ⤵️ aquí estaba el bug: se usaba $payload, debe ser $resp
        $items = collect($resp['data'] ?? [])->map(function ($n) {
            $mapped = [
                'title'        => $n['title'] ?? null,
                'description'  => $n['description'] ?? null,
                'url'          => $n['url'] ?? null,
                'image'        => $n['image'] ?? null,
                'category'     => $n['category'] ?? 'general',
                'source'       => $n['source'] ?? null,
                'published_at' => $n['published_at'] ?? null,
                'author'       => $n['author'] ?? null,
                'language'     => $n['language'] ?? null,
                'country'      => $n['country'] ?? null,
            ];

            $base = ($mapped['url'] ?: ($mapped['title'] ?? '')) . '|' . ($mapped['published_at'] ?? '');
            $mapped['id'] = substr(sha1($base), 0, 16);

            Cache::put('news:item:' . $mapped['id'], $mapped, now()->addMinutes(60));
            return $mapped;
        })->values();

        $pagination = $resp['pagination'] ?? [];      // <- también aquí
        $total      = (int)($pagination['total'] ?? 0);
        $hasMore    = $offset + $perPage < $total;

        return response()->json([
            'page'     => $page,
            'per_page' => $perPage,
            'has_more' => $hasMore,
            'items'    => $items,
        ]);
    }

    public function show(string $id)
    {
        $item = Cache::get('news:item:' . $id);
        if (!$item) {
            return response()->view('news_show_missing', ['id' => $id], 404);
        }

        // Traer relacionadas (misma categoría)
        $related = [];
        if (!empty($item['category'])) {
            $params = [
                'access_key' => env('MEDIASTACK_KEY'),
                'languages'  => 'es',
                'countries'  => 'mx,ar,es,co,cl,pe,gt',
                'sort'       => 'published_desc',
                'limit'      => 9,
                'offset'     => 0,
                'categories' => $item['category'], // misma categoría
            ];

            // mediastack (free) → HTTP
            $resp = Http::timeout(10)->get('http://api.mediastack.com/v1/news', $params)->json();

            if (is_array($resp) && isset($resp['data'])) {
                $related = collect($resp['data'])
                    ->map(fn($n) => $this->mapAndCache($n))
                    ->reject(function ($r) use ($id, $item) {
                        // excluir la misma noticia
                        return ($r['id'] ?? null) === $id
                            || (!empty($item['url']) && $r['url'] === $item['url']);
                    })
                    ->take(6)
                    ->values()
                    ->all();
            }
        }

        return view('news_show', ['item' => $item, 'related' => $related]);
    }
}
