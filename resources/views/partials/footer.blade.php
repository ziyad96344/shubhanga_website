@php($site = config('site'))

<footer class="site-footer">
    <div class="wrap">
        <div class="footer-top">
            <div class="footer-contact">
                <img src="{{ asset($site['logo']) }}" alt="{{ $site['full_name'] }}" class="footer-logo" width="220" height="109" loading="lazy">
                <p class="footer-tagline">{{ $site['footer_line'] }}</p>
                @include('partials.social', ['class' => 'social--footer'])
            </div>

            <div>
                <h3>Shop</h3>
                <ul>
                    @foreach (array_slice(config('catalog.sections'), 0, 2, true) as $section => $info)
                        <li><a href="{{ route('books.index', ['section' => $section]) }}">{{ $info['label'] }}</a></li>
                    @endforeach
                    @foreach (array_slice(config('catalog.boards'), 0, 5) as $board)
                        <li><a href="{{ route('books.index', ['board' => $board]) }}">{{ \App\Support\Catalog::label('board', $board) }} books</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h3>For schools</h3>
                <ul>
                    @foreach (\App\Models\Content::menu('schools') as $link)
                        <li><a href="{{ $link['url'] }}">{{ $link['title'] }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h3>Company</h3>
                <ul>
                    @foreach (\App\Models\Content::menu('company') as $link)
                        <li><a href="{{ $link['url'] }}">{{ $link['title'] }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h3>Policies</h3>
                <ul>
                    @foreach (\App\Models\Content::list('page')->where('policy', true) as $page)
                        <li><a href="{{ route('policy', $page['slug']) }}">{{ $page['title'] }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="footer-mid">
            <div class="footer-address">
                <span class="footer-label">Visit us</span>
                <p>{{ $site['contact']['address'] }}</p>
            </div>
            @foreach ($site['contact']['phones'] as $phone)
                <div class="phone"><span>{{ $phone['label'] }}</span><strong>{{ $phone['number'] }}</strong></div>
            @endforeach
        </div>

        <div class="footer-bottom">
            <span>© {{ date('Y') }} {{ $site['full_name'] }}. All rights reserved.</span>
            <span class="footer-credit">Designed and developed by <a href="https://ottomern.com" target="_blank" rel="noopener">Ottomern Technologies</a></span>
            <ul>
                @foreach ($site['social'] as $name => $link)
                    <li><a href="{{ $link }}" target="_blank" rel="noopener">{{ $name }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="footer-word" aria-hidden="true" data-footer-word>{{ $site['name'] }}</div>
</footer>
