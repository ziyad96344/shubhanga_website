<section class="section tone-doodle" aria-label="Free resources and articles">
    <div class="wrap res-grid">
        <div>
            <div class="section-head" style="margin-bottom: 32px">
                <p class="eyebrow">{{ config('home.resources.eyebrow') }}</p>
                <h2 data-split>{{ \App\Support\Text::heading(config('home.resources.title')) }}</h2>
                <p>{{ config('home.resources.text') }}</p>
            </div>
            <ul class="res-list">
                @foreach (\App\Models\Content::list('download')->take(4) as $res)
                    <li>
                        <a href="{{ \App\Support\Files::resourceUrl($res) }}">
                            <span><strong>{{ $res['title'] }}</strong><span>{{ $res['meta'] ?? '' }}</span></span>
                            <span class="res-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#16205B" stroke-width="2.6" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        <div>
            <div class="section-head section-head--split" style="margin-bottom: 32px">
                <div style="display: grid; gap: 22px; justify-items: start"><p class="eyebrow">Journal</p><h2 data-split>From the <em>blog</em></h2></div>
                <a href="{{ route('blog.index') }}" class="link-arrow">All articles
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>
            <div class="posts">
                @foreach (\App\Models\Content::posts()->take(3) as $post)
                    <article class="post">
                        <a href="{{ route('blog.show', $post['slug']) }}">
                            <div class="post-thumb" data-thumb><img src="{{ $post['image'] }}" alt="" loading="lazy"></div>
                            <span class="post-tag">{{ $post['tag'] }}</span>
                            <h3>{{ $post['title'] }}</h3>
                            @if ($post['date'] ?? null)<time>{{ preg_match('/^\d{4}-\d\d-\d\d$/', $post['date']) ? \Carbon\Carbon::parse($post['date'])->format('j F Y') : $post['date'] }}</time>@endif
                        </a>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</section>
