<?php

namespace App\Http\Controllers;

use App\Models\Content;

/**
 * Content pages. Their text is edited in the admin panel (Content model).
 */
class PageController extends Controller
{
    public function about()
    {
        return view('pages.about', ['about' => ['values' => Content::list('value'), 'timeline' => Content::list('milestone')] + config('content.about')]);
    }

    public function faq()
    {
        return view('pages.faq', ['faqs' => Content::list('faq')]);
    }

    public function policy(string $slug)
    {
        $policies = Content::list('page')->where('policy', true);

        return view('pages.page', ['page' => $policies->firstWhere('slug', $slug) ?? abort(404), 'policies' => $policies]);
    }

    /** A page added in Admin > Pages. */
    public function page(string $slug)
    {
        $page = Content::list('page')->firstWhere('slug', $slug) ?? abort(404);

        return empty($page['policy']) ? view('pages.page', ['page' => $page, 'policies' => collect()]) : redirect()->route('policy', $slug, 301);
    }

    public function resources()
    {
        return view('pages.resources', [
            'groups' => Content::list('download')->groupBy('group'),
        ]);
    }

    public function bookshops()
    {
        $shops = Content::list('desk')->map(fn ($desk) => ['name' => $desk['title']] + $desk)->sortBy('city')->values();

        return view('pages.bookshops', [
            'shops' => $shops,
            'states' => $shops->pluck('state')->unique()->sort()->values(),
        ]);
    }

    /** XML sitemap of every public page, book and article. */
    public function sitemap()
    {
        $page = fn (string $url, string $priority, array $images = [], ?string $updated = null) => compact('url', 'priority', 'images', 'updated');

        $urls = collect([
            $page(route('home'), '1.0'),
            $page(route('books.index'), '0.9'),
        ])
            // one landing page per board and per section, like the board pages on the old site
            ->merge(collect(config('catalog.boards'))->map(fn ($board) => $page(route('books.index', ['board' => $board]), '0.8')))
            ->merge(collect(array_keys(config('catalog.sections')))->map(fn ($section) => $page(route('books.index', ['section' => $section]), '0.8')))
            ->merge(collect([route('about'), route('faq'), route('resources'), route('bookshops'), route('blog.index')])->map(fn ($url) => $page($url, '0.6')))
            ->merge(collect(array_keys(config('forms')))->map(fn ($form) => $page(route('forms.show', $form), '0.5')))
            ->merge(Content::list('page')->map(fn ($p) => $page(route(empty($p['policy']) ? 'page' : 'policy', $p['slug']), '0.3', [], $p['updated'] ?? null)))
            ->merge(\App\Support\Catalog::books()->map(fn ($book) => $page(route('books.show', $book['slug']), '0.7', [[
                'loc' => url($book['image']),
                'title' => ($book['image_alt'] ?? null) ?: $book['name'].', '.$book['class_label'],
            ]], $book['updated'] ?? null)))
            ->merge(Content::posts()->map(fn ($post) => $page(route('blog.show', $post['slug']), '0.5', $post['image'] ? [[
                'loc' => url($post['image']),
                'title' => $post['title'],
            ]] : [], $post['updated'] ?? null)));

        // Book lists change when a book does; other pages carry no date rather than a wrong one.
        $lists = \App\Support\Catalog::books()->max('updated');
        $urls = $urls->map(fn ($u) => str_starts_with($u['url'], route('books.index')) || $u['url'] === route('home') ? ['updated' => $u['updated'] ?? $lists] + $u : $u);
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n"
            .$urls->map(function ($u) {
                $images = collect($u['images'])->map(fn ($i) => '<image:image><image:loc>'.e($i['loc']).'</image:loc><image:title>'.e($i['title']).'</image:title></image:image>')->implode('');

                return '  <url><loc>'.e($u['url']).'</loc>'.($u['updated'] ? '<lastmod>'.$u['updated'].'</lastmod>' : '').'<priority>'.$u['priority'].'</priority>'.$images.'</url>';
            })->implode("\n")
            ."\n</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function blog()
    {
        return view('blog.index', ['posts' => Content::posts()]);
    }

    public function post(string $slug)
    {
        $posts = Content::posts();
        $post = $posts->firstWhere('slug', $slug) ?? abort(404);

        return view('blog.show', [
            'post' => $post,
            'more' => $posts->where('slug', '!=', $slug)->take(3)->values(),
        ]);
    }
}
