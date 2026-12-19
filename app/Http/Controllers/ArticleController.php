<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $destination = trim((string) $request->query('destination', ''));

        $articles = Article::query()
            ->published()
            ->when($destination !== '', fn ($q) => $q->forDestination($destination))
            ->orderByDesc('published_at')
            ->orderBy('sort_order')
            ->paginate(12)
            ->withQueryString();

        return view('articles.index', [
            'articles' => $articles,
            'destination' => $destination,
        ]);
    }

    public function show(Article $article): View
    {
        abort_unless($article->is_published && $article->published_at && $article->published_at->lte(now()), 404);

        $related = Article::query()
            ->published()
            ->when(
                filled($article->destination),
                fn ($q) => $q->forDestination((string) $article->destination),
            )
            ->where('id', '!=', $article->id)
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        return view('articles.show', [
            'article' => $article,
            'related' => $related,
        ]);
    }
}
