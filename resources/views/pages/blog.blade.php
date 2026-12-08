@extends('layouts.webpage')

@section('title', ' - Blog')

@section('etiquetasmeta')
    <x-seo
        title="Blog de CPA Academy"
        description="Artículos y novedades de CPA Academy sobre contabilidad, finanzas, auditoría, NIIF y actualización profesional, escritos por expertos en activo."
    />
@endsection

@section('content')

    <style>
        .loader-wrapper {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            z-index: 999999;
        }

        .loader-logo {
            width: 220px;
            height: auto;
            animation: pulse-logo 1.5s infinite ease-in-out;
        }

        .loader-text {
            margin-top: 20px;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            color: #002060;
            letter-spacing: 1px;
            text-transform: uppercase;
            display: flex;
            align-items: center;
        }
        body.dark-only .loader-text { color: #ffffff; }
        /* Modo oscuro: logo del loader en blanco (el asset ya es 100% blanco) */
        body.dark-only .loader-logo { content: url("{{ asset('themes/webpage/images/Logo_cpa_blanco.png') }}"); }

        .loader-text::after {
            content: '';
            animation: typing-dots 1.5s infinite;
            width: 15px;
            text-align: left;
        }

        @keyframes typing-dots {

            0%,
            100% {
                content: '';
            }

            25% {
                content: '.';
            }

            50% {
                content: '..';
            }

            75% {
                content: '...';
            }
        }

        @keyframes pulse-logo {
            0% {
                transform: scale(0.9);
                opacity: 0.8;
            }

            50% {
                transform: scale(1.05);
                opacity: 1;
            }

            100% {
                transform: scale(0.9);
                opacity: 0.8;
            }
        }

        /* --- Hero (banda roja con grilla) --- */
        .blog-hero {
            background-color: #c7121b;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.07) 1px, transparent 1px);
            background-size: 62px 62px;
            border-radius: 18px;
            border: 0;
            overflow: hidden;
            position: relative;
            color: #ffffff;
            padding: 30px 40px 34px;
            text-align: center;
        }

        .blog-hero h1 {
            font-size: 2.2rem;
            font-weight: 700;
            line-height: 1.15;
            letter-spacing: -0.01em;
            text-align: center;
            color: #ffffff;
            margin: 0 auto 8px;
            max-width: 960px;
        }

        .blog-hero p {
            font-size: 1.1rem;
            line-height: 1.5;
            font-weight: 400;
            color: rgba(255, 255, 255, 0.92);
            max-width: 660px;
            margin: 0 auto;
        }

        @media (max-width: 767.98px) {
            .blog-hero { padding: 24px 22px 26px; }
            .blog-hero h1 { font-size: 1.85rem; }
            .blog-hero p { font-size: 1rem; }
        }

        /* --- Tarjetas de artículos --- */
        .blog-card {
            background: #ffffff;
            border: 1px solid #f0f1f2;
            border-radius: 14px;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 26px rgba(29, 29, 27, 0.06);
            transition: box-shadow 0.25s ease, transform 0.25s ease;
        }

        .blog-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 34px rgba(29, 29, 27, 0.11);
        }

        .blog-card > a {
            display: block;
        }

        .blog-card .card-img {
            width: 100%;
            height: 190px;
            object-fit: cover;
            display: block;
        }

        .blog-card .card-body {
            padding: 16px 18px 14px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .blog-card .card-category {
            align-self: flex-start;
            display: inline-block;
            background: #fdecec;
            color: #c7121b;
            font-size: 0.62rem;
            font-weight: 700;
            letter-spacing: 0.6px;
            line-height: 1.2;
            padding: 4px 10px;
            border-radius: 4px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .blog-card .card-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1d1d1b;
            margin-bottom: 8px;
            line-height: 1.35;
        }

        .blog-card .card-title a {
            color: inherit;
            text-decoration: none;
        }

        .blog-card .card-title a:hover {
            color: #c7121b;
        }

        .blog-card .card-desc {
            font-size: 0.85rem;
            color: #6f7276;
            line-height: 1.6;
            margin-bottom: 14px;
            flex: 1;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .blog-card .card-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #f1f3f5;
            font-size: 0.72rem;
            color: #8b8f94;
        }

        .blog-card .card-meta .author {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.72rem;
            font-weight: 600;
            color: #4b5054;
        }

        .blog-card .card-meta .date {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .blog-card .card-meta svg {
            width: 12px;
            height: 12px;
            fill: currentColor;
            flex: 0 0 auto;
        }

        .blog-sidebar-box {
            background: #ffffff;
            border: 1px solid #eef0f2;
            border-radius: 14px;
            padding: 0 18px 6px;
            margin-bottom: 22px;
            box-shadow: 0 10px 26px rgba(29, 29, 27, 0.05);
        }

        .blog-sidebar-box h5 {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 0.95rem;
            font-weight: 700;
            color: #1d1d1b;
            margin: 0 -18px;
            padding: 16px 18px 14px;
            border-bottom: 1px solid #fbdcde;
        }

        .blog-sidebar-box h5 svg {
            width: 16px;
            height: 16px;
            fill: #c7121b;
            flex: 0 0 auto;
        }

        .blog-sidebar-box ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .blog-sidebar-box ul li {
            margin-bottom: 8px;
        }

        .blog-sidebar-box ul li a {
            color: #4b5563;
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.2s;
        }

        .blog-sidebar-box ul li a:hover {
            color: #e30613;
        }

        .blog-latest-item {
            display: flex;
            gap: 12px;
            align-items: flex-start;
            padding: 12px 0;
            margin: 0;
            border-bottom: 1px solid #f1f3f5;
        }

        .blog-latest-item:last-child {
            border-bottom: 0;
            padding-bottom: 14px;
        }

        .blog-latest-item img {
            width: 46px;
            height: 58px;
            object-fit: cover;
            border-radius: 4px;
            flex-shrink: 0;
        }

        .blog-latest-item .latest-info a {
            font-size: 0.78rem;
            font-weight: 600;
            color: #1d1d1b;
            text-decoration: none;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .blog-latest-item .latest-info a:hover {
            color: #c7121b;
        }

        .blog-latest-item .latest-info span {
            display: block;
            margin-top: 5px;
            font-size: 0.66rem;
            color: #9aa0a6;
        }

        .blog-pagination .pagination {
            justify-content: center;
            gap: 6px;
        }

        .blog-pagination .page-link {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 8px 14px;
            color: #374151;
            font-size: 0.9rem;
            transition: all 0.2s;
        }

        .blog-pagination .page-link:hover {
            background: #e30613;
            color: #fff;
            border-color: #e30613;
        }

        .blog-pagination .page-item.active .page-link {
            background: #e30613;
            color: #fff;
            border-color: #e30613;
        }

        body.dark-only .blog-card {
            background: #1f2937;
            border-color: #374155;
        }

        body.dark-only .blog-card .card-title {
            color: #f3f4f6;
        }

        body.dark-only .blog-card .card-title a:hover {
            color: #e30613;
        }

        body.dark-only .blog-card .card-desc {
            color: #9ca3af;
        }

        body.dark-only .blog-sidebar-box {
            background: #111827;
            border-color: #374558;
        }

        body.dark-only .blog-sidebar-box h5 {
            color: #f3f4f6;
        }

        body.dark-only .blog-sidebar-box ul li a {
            color: #d1d5db;
        }

        body.dark-only .blog-sidebar-box details.blog-cat {
            border-bottom-color: #374558;
        }

        body.dark-only .blog-sidebar-box details.blog-cat summary {
            color: #f3f4f6;
        }

        body.dark-only .blog-sidebar-box details.blog-cat .cat-article-item a {
            color: #d1d5db;
        }

        body.dark-only .blog-sidebar-box details.blog-cat .cat-article-item a:hover {
            color: #e30613;
        }

        body.dark-only .blog-sidebar-box .blog-latest-item .latest-info a {
            color: #d1d5db;
        }

        body.dark-only .blog-card .card-meta .author {
            color: #d1d5db;
        }

    </style>

    <!-- Loader -->
    <div class="loader-wrapper">
        <img loading="lazy" decoding="async" src="{{ asset('themes/webpage/images/Logo_cpa_modificado.png') }}" alt="CPA Logo" class="loader-logo">
        <p class="loader-text">Cargando</p>
    </div>

    <!-- tap on top -->
    <div class="tap-top"><i data-feather="chevrons-up"></i></div>

    <div class="page-wrapper" id="pageWrapper">
        <!-- Header -->
        <x-header />

        <div class="page-body-wrapper">
            <!-- Sidebar -->
            <x-sidebar />

            <div class="page-body">
                <!-- Hero Banner -->
                <div class="container-fluid mt-5">
                    <div class="blog-hero mb-4" data-aos="fade-in">
                        <h1>Blog de NIIF, Auditoría, Legislación Tributaria y Laboral</h1>
                        <p>Guías prácticas y novedades normativas para profesionales contables y financieros, escritas
                            por docentes en ejercicio. Lee hoy lo que tendrás que aplicar mañana.</p>
                    </div>
                </div>

                <div class="container">
                    <div class="row g-4">
                        <!-- Columna Principal: Artículos -->
                        <div class="col-lg-8 col-md-8">
                            <div class="row g-4" data-aos="fade-up">
                                @forelse($articles as $article)
                                    <div class="col-lg-6 col-md-6">
                                        <div class="blog-card">
                                            <a href="{{ route('blog_article_by_url', $article->url) }}">
                                                <img loading="lazy" decoding="async" src="{{ $article->imagen }}" alt="{{ $article->title }}"
                                                    class="card-img">
                                            </a>
                                            <div class="card-body">
                                                @if ($article->category)
                                                    <span class="card-category">{{ $article->category->description }}</span>
                                                @endif
                                                <h3 class="card-title">
                                                    <a
                                                        href="{{ route('blog_article_by_url', $article->url) }}">{{ $article->title }}</a>
                                                </h3>
                                                <p class="card-desc">
                                                    {{ Str::limit(strip_tags(html_entity_decode($article->short_description ?? $article->content_text, ENT_QUOTES, "UTF-8")), 120) }}
                                                </p>
                                                <div class="card-meta">
                                                    <span class="author">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                                            <path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5Z" />
                                                        </svg>
                                                        CPA Academy
                                                    </span>
                                                    <span class="date">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                                            <path d="M7 2h2v2h6V2h2v2h3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h3V2Zm13 8H4v10h16V10Z" />
                                                        </svg>
                                                        {{ \Carbon\Carbon::parse($article->created_at)->format('d M Y') }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-center py-5">
                                        <i class="fa fa-newspaper fa-3x text-muted mb-3"></i>
                                        <h4 class="text-muted">No hay artículos publicados</h4>
                                        <p class="text-muted">Próximamente publicaremos contenido interesante.</p>
                                    </div>
                                @endforelse
                            </div>

                            <!-- Paginación -->
                            @if ($articles->hasPages())
                                <div class="blog-pagination mt-4" data-aos="fade-up">
                                    {{ $articles->links() }}
                                </div>
                            @endif
                        </div>

                        <!-- Sidebar Derecho -->
                        <div class="col-lg-4 col-md-4">

                            <style>
                                #blogCategoriesAccordion .accordion-button::after {
                                    display: none !important;
                                }

                                #blogCategoriesAccordion .accordion-button:not(.collapsed) {
                                    background-color: transparent;
                                    color: #1f2937;
                                }

                                #blogCategoriesAccordion .accordion-button:focus {
                                    box-shadow: none;
                                }
                            </style>

                            <!-- Categorías -->
                            <div class="blog-sidebar-box" data-aos="fade-up">
                                <h5>
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M10 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-8l-2-2Z" />
                                    </svg>
                                    Categorías
                                </h5>
                                <style>
                                    details.blog-cat {
                                        border-bottom: 1px solid #f1f3f5;
                                    }

                                    details.blog-cat:last-of-type {
                                        border-bottom: 0;
                                    }

                                    details.blog-cat summary {
                                        cursor: pointer;
                                        padding: 13px 0;
                                        font-size: 0.85rem;
                                        font-weight: 600;
                                        color: #3f4245;
                                        list-style: none;
                                        display: flex;
                                        align-items: center;
                                        justify-content: space-between;
                                        gap: 10px;
                                    }

                                    details.blog-cat summary::-webkit-details-marker {
                                        display: none;
                                    }

                                    details.blog-cat summary::after {
                                        display: none;
                                    }

                                    details.blog-cat summary>span:first-child {
                                        flex: 1;
                                    }

                                    details.blog-cat .cat-articles {
                                        padding: 5px 0 10px 0;
                                    }

                                    details.blog-cat .cat-article-item {
                                        display: flex;
                                        align-items: start;
                                        gap: 10px;
                                        margin-bottom: 8px;
                                    }

                                    details.blog-cat .cat-article-item img {
                                        width: 40px;
                                        height: 40px;
                                        object-fit: cover;
                                        border-radius: 6px;
                                        flex-shrink: 0;
                                    }

                                    details.blog-cat .cat-article-item a {
                                        font-size: 0.8rem;
                                        font-weight: 500;
                                        color: #1f2937;
                                        line-height: 1.3;
                                        text-decoration: none;
                                        display: block;
                                    }

                                    details.blog-cat .cat-article-item a:hover {
                                        color: #e30613;
                                    }

                                    details.blog-cat .cat-article-item span {
                                        font-size: 0.7rem;
                                        color: #9ca3af;
                                    }

                                    details.blog-cat .ver-mas-btn {
                                        display: block;
                                        padding: 8px 0 0 0;
                                        font-size: 0.8rem;
                                        font-weight: 600;
                                        color: #e30613;
                                        cursor: pointer;
                                        border: none;
                                        background: none;
                                        text-decoration: none;
                                    }

                                    details.blog-cat .ver-mas-btn:hover {
                                        text-decoration: underline;
                                    }

                                    details.blog-cat .cat-badge {
                                        display: inline-flex;
                                        align-items: center;
                                        justify-content: center;
                                        min-width: 20px;
                                        height: 20px;
                                        padding: 0 6px;
                                        border-radius: 10px;
                                        background: #c7121b;
                                        color: #fff;
                                        font-size: 0.62rem;
                                        font-weight: 700;
                                        line-height: 1;
                                    }
                                </style>
                                @foreach ($categories as $category)
                                    <details class="blog-cat">
                                        <summary>
                                            <span style="flex:1;">{{ $category->description }}</span>
                                            <span
                                                class="cat-badge">{{ $articlesByCategory[$category->id]->count() }}</span>
                                        </summary>
                                        <div class="cat-articles">
                                            @php $catArticles = $articlesByCategory[$category->id]; @endphp
                                            @forelse($catArticles as $index => $catArticle)
                                                <div class="cat-article-item cat-article-{{ $category->id }}"
                                                    @if ($index >= 5) style="display:none;" @endif>
                                                    <img loading="lazy" decoding="async" src="{{ $catArticle->imagen }}" alt="">
                                                    <div>
                                                        <a
                                                            href="{{ route('blog_article_by_url', $catArticle->url) }}">{{ Str::limit($catArticle->title, 45) }}</a>
                                                        <span>{{ \Carbon\Carbon::parse($catArticle->created_at)->format('d M Y') }}</span>
                                                    </div>
                                                </div>
                                            @empty
                                                <p class="text-muted" style="font-size:0.8rem;">No hay artículos</p>
                                            @endforelse
                                            @if (count($catArticles) > 5)
                                                <a href="javascript:void(0);" class="ver-mas-btn"
                                                    onclick="toggleVerMas(this, {{ $category->id }}, {{ count($catArticles) }})">
                                                    Ver más... <span
                                                        style="font-size:0.7rem; color:#9ca3af;">({{ count($catArticles) - 5 }}
                                                        más)</span>
                                                </a>
                                            @endif
                                        </div>
                                    </details>
                                @endforeach
                            </div>

                            <!-- Últimos Artículos -->
                            <div class="blog-sidebar-box" data-aos="fade-up" data-aos-delay="100">
                                <h5>
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1 5h-2v6l5 3 1-1.7-4-2.3V7Z" />
                                    </svg>
                                    Últimos Artículos
                                </h5>
                                @foreach ($latest_articles as $latest)
                                    <div class="blog-latest-item">
                                        <a href="{{ route('blog_article_by_url', $latest->url) }}">
                                            <img loading="lazy" decoding="async" src="{{ $latest->imagen }}" alt="{{ $latest->title }}">
                                        </a>
                                        <div class="latest-info">
                                            <a
                                                href="{{ route('blog_article_by_url', $latest->url) }}">{{ Str::limit($latest->title, 50) }}</a>
                                            <span>{{ \Carbon\Carbon::parse($latest->created_at)->format('d M Y') }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <br>
            </div>
        </div>

        <!-- Footer -->


        <script>
            function toggleVerMas(btn, catId, total) {
                var items = document.querySelectorAll('.cat-article-' + catId);
                var hidden = btn.dataset.expanded === 'true';
                if (!hidden) {
                    items.forEach(function(item) {
                        item.style.display = '';
                    });
                    btn.dataset.expanded = 'true';
                    btn.innerHTML = 'Ver menos <span style="font-size:0.7rem; color:#9ca3af;">(ocultar)</span>';
                } else {
                    items.forEach(function(item, i) {
                        if (i >= 5) item.style.display = 'none';
                    });
                    btn.dataset.expanded = 'false';
                    btn.innerHTML = 'Ver más... <span style="font-size:0.7rem; color:#9ca3af;">(' + (total - 5) +
                    ' más)</span>';
                }
            }
        </script>

        <x-footer />
    </div>
@stop

@section('javascripts')
    <script>
        $(document).ready(function() {
            if (window.AOS !== undefined) {
                AOS.init({
                    mirror: false,
                    duration: 800,
                    once: true
                });
            }
            setTimeout(function() {
                $('.loader-wrapper').fadeOut('slow', function() {
                    $(this).remove();
                    if (window.AOS !== undefined) {
                        AOS.refresh();
                    }
                });
            }, 2500);
        });
    </script>
@endsection
