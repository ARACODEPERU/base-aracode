@extends('layouts.webpage')

@section('title', ' - ' . ($article->title ?? 'Artículo'))

@section('etiquetasmeta')
    <x-seo
        title="{{ $article->title ?? 'Artículo' }} - Blog CPA Academy"
        :description="\Illuminate\Support\Str::limit(trim(strip_tags(html_entity_decode((string) ($article->content_text ?? ''), ENT_QUOTES, "UTF-8"))), 155) ?: null"
        :image="!empty($article->imagen) ? $article->imagen : null"
    />
@endsection

@section('content')

@php
    use Illuminate\Support\Facades\Auth;
@endphp

    <link rel="stylesheet" href="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/content.min.css" referrerpolicy="origin" />
    <style>
        .article-hero {
            background: linear-gradient(135deg, #002060 0%, #1a3a7a 100%);
            color: #fff;
            padding: 50px 0 30px;
        }

        .article-hero .breadcrumb-custom {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        .article-hero .breadcrumb-custom a {
            color: #fff;
            text-decoration: none;
        }

        .article-hero .breadcrumb-custom a:hover {
            text-decoration: underline;
        }

        .article-hero h1 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-top: 10px;
            text-transform: uppercase;
            color: #fff;
        }

        .article-content {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 30px;
        }

        .article-content .article-image {
            width: 100%;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .article-content .article-meta {
            display: flex;
            flex-wrap: wrap;
            column-gap: 20px;
            row-gap: 10px;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 0.85rem;
            color: #6b7280;
        }

        .article-content .article-meta .meta-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .article-content .article-meta .author-block {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }

        .article-content .article-meta .author-block .author {
            overflow-wrap: anywhere;
        }

        .article-content .article-meta .author-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .article-content .article-body {
            font-size: 1rem;
            line-height: 1.8;
            color: #374151;
        }

        .article-content .article-body img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
        }

        /* Descarga flotante del PDF del artículo (solo lectores autenticados) */
        .article-pdf-float {
            position: fixed;
            top: 50%;
            right: 18px;
            transform: translateY(-50%);
            z-index: 1040;
            opacity: 0;
            transition: opacity 0.25s ease;
        }

        .article-pdf-float[hidden] {
            display: none !important;
        }

        .article-pdf-float.is-visible {
            opacity: 1;
        }

        .article-pdf-float__link {
            display: flex;
            align-items: center;
            gap: 0;
            width: 58px;
            padding: 10px;
            overflow: hidden;
            background: #002060;
            color: #fff !important;
            border-radius: 999px;
            text-decoration: none !important;
            box-shadow: 0 10px 24px rgba(0, 32, 96, 0.28);
            transition: width 0.28s ease, gap 0.28s ease, background-color 0.2s ease;
            white-space: nowrap;
        }

        .article-pdf-float__link:hover,
        .article-pdf-float__link:focus-visible {
            width: 238px;
            gap: 10px;
            background: #00174a;
            color: #fff !important;
        }

        .article-pdf-float__icon {
            flex: 0 0 38px;
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #e30613;
            font-size: 18px;
        }

        .article-pdf-float__label {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .article-pdf-float__link:hover .article-pdf-float__label,
        .article-pdf-float__link:focus-visible .article-pdf-float__label {
            opacity: 1;
        }

        .article-pdf-float__label strong {
            font-size: 0.85rem;
            font-weight: 700;
        }

        .article-pdf-float__label small {
            font-size: 0.7rem;
            opacity: 0.8;
        }

        body.dark-only .article-pdf-float__link {
            border: 1px solid rgba(255, 255, 255, 0.16);
        }

        @media (max-width: 991.98px) {
            .article-pdf-float {
                top: auto;
                bottom: 20px;
                right: 16px;
                transform: none;
            }

            .article-pdf-float__link:hover,
            .article-pdf-float__link:focus-visible {
                width: 58px;
                gap: 0;
            }

            .article-pdf-float__label {
                display: none;
            }
        }

        /* Aviso con flecha que apunta al botón de descarga */
        .article-pdf-hint {
            position: fixed;
            top: 50%;
            right: 88px;
            transform: translateY(-50%);
            z-index: 1039;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 14px;
            background: #002060;
            color: #fff;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 600;
            box-shadow: 0 10px 22px rgba(0, 32, 96, 0.25);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.2s ease, visibility 0.2s ease;
            white-space: nowrap;
        }

        .article-pdf-hint.is-visible {
            opacity: 1;
            visibility: visible;
        }

        .article-pdf-hint::after {
            content: "";
            position: absolute;
            right: -5px;
            top: 50%;
            width: 11px;
            height: 11px;
            background: #002060;
            transform: translateY(-50%) rotate(45deg);
        }

        .article-pdf-hint__text {
            position: relative;
        }

        .article-pdf-hint__arrow {
            position: relative;
            animation: articlePdfArrow 1s ease-in-out infinite;
        }

        @keyframes articlePdfArrow {
            0%, 100% { transform: translateX(0); }
            50% { transform: translateX(6px); }
        }

        .article-pdf-float.is-highlighted .article-pdf-float__link {
            animation: articlePdfPulse 1.1s ease-in-out 3;
        }

        @keyframes articlePdfPulse {
            0%, 100% { box-shadow: 0 10px 24px rgba(0, 32, 96, 0.28); }
            50% { box-shadow: 0 0 0 10px rgba(227, 6, 19, 0.18), 0 10px 24px rgba(0, 32, 96, 0.28); }
        }

        @media (max-width: 991.98px), (hover: none) {
            .article-pdf-hint {
                display: none !important;
            }
        }

        /* Navegación de scroll del artículo (inicio / final del contenido) */
        .article-scroll-nav {
            position: fixed;
            right: 18px;
            bottom: 24px;
            z-index: 1040;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .article-scroll-nav__btn {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            border: 1px solid rgba(0, 32, 96, 0.12);
            border-radius: 50%;
            background: #fff;
            color: #002060;
            font-size: 15px;
            line-height: 1;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(0, 32, 96, 0.18);
            transition: background-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
        }

        .article-scroll-nav__btn:hover,
        .article-scroll-nav__btn:focus-visible {
            background: #002060;
            color: #fff;
            transform: translateY(-1px);
        }

        body.dark-only .article-scroll-nav__btn {
            background: #1f2937;
            color: #e5e7eb;
            border-color: #374558;
        }

        body.dark-only .article-scroll-nav__btn:hover,
        body.dark-only .article-scroll-nav__btn:focus-visible {
            background: #e30613;
            color: #fff;
            border-color: #e30613;
        }

        @media (max-width: 991.98px) {
            .article-scroll-nav {
                flex-direction: row;
                right: 16px;
                bottom: 20px;
            }

            /* Deja libre la esquina del botón flotante de PDF */
            .article-scroll-nav.has-pdf-float {
                right: 86px;
            }

            .article-scroll-nav__btn {
                width: 40px;
                height: 40px;
            }
        }

        .article-body-wrap {
            position: relative;
        }

        @media (max-width: 575.98px) {
            .article-content .article-meta .author-block {
                flex-basis: 100%;
            }
        }

        /* Complemento TinyMCE - estilos de contenido */
        .article-body h1 { font-size: 2em; font-weight: bold; margin: 0.67em 0; }
        .article-body h2 { font-size: 1.5em; font-weight: bold; margin: 0.83em 0; }
        .article-body h3 { font-size: 1.17em; font-weight: bold; margin: 1em 0; }
        .article-body p { margin: 1em 0; }
        .article-body ul { list-style-type: disc; margin: 1em 0; padding-left: 40px; }
        .article-body ol { list-style-type: decimal; margin: 1em 0; padding-left: 40px; }
        .article-body ul ul { list-style-type: circle; }
        .article-body ul ul ul { list-style-type: square; }
        .article-body li { margin: 0.5em 0; }
        .article-body blockquote { margin: 1em 0; padding: 0.5em 1em; border-left: 3px solid #ddd; }
        .article-body table { border-collapse: collapse; margin: 1em 0; width: 100%; }
        .article-body table td, .article-body table th { border: 1px solid #ddd; padding: 5px 10px; }
        .article-body table th { background-color: #f3f3f3; }
        /* Items que traen su texto en un <p> (listas reparadas) sin margen extra */
        .article-body li > p:first-child { margin-top: 0; }
        .article-body li > p:last-child { margin-bottom: 0; }
        .article-body a { color: #0958d9; text-decoration: underline; }

                .sidebar-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .sidebar-box h5 {
            font-size: 1rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e30613;
        }

        .sidebar-box ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-box ul li {
            margin-bottom: 8px;
        }

        .sidebar-box ul li a {
            color: #4b5563;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .sidebar-box ul li a:hover {
            color: #e30613;
        }

        .latest-item {
            display: flex;
            gap: 12px;
            margin-bottom: 12px;
            align-items: center;
        }

        .latest-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            flex-shrink: 0;
        }

        .latest-item .info a {
            font-size: 0.85rem;
            font-weight: 500;
            color: #1f2937;
            text-decoration: none;
            line-height: 1.3;
            display: block;
        }

        .latest-item .info a:hover {
            color: #e30613;
        }

        .latest-item .info span {
            font-size: 0.75rem;
            color: #9ca3af;
        }

        .related-card {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.3s;
        }

        .related-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.08);
        }

        .related-card img {
            width: 100%;
            height: 140px;
            object-fit: cover;
        }

        .related-card .rc-body {
            padding: 12px;
        }

        .related-card .rc-body h6 {
            font-size: 0.9rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 5px;
        }

        .related-card .rc-body h6 a {
            color: inherit;
            text-decoration: none;
        }

        .related-card .rc-body h6 a:hover {
            color: #e30613;
        }

        .related-card .rc-body span {
            font-size: 0.75rem;
            color: #9ca3af;
        }

        body.dark-only .article-content {
            background: #1f2937;
            border-color: #374558;
        }

        body.dark-only .article-content .article-body {
            color: #d1d5db;
        }

        body.dark-only .article-content .article-meta {
            color: #9ca3af;
            border-color: #374558;
        }

        body.dark-only .sidebar-box {
            background: #111827;
            border-color: #374558;
        }

        body.dark-only .sidebar-box .latest-item .info a {
            color: #d1d5db;
        }

        body.dark-only .sidebar-box .latest-item .info span {
            color: #9ca3af;
        }

        body.dark-only .sidebar-box h5 {
            color: #f3f4f6;
        }

        body.dark-only .sidebar-box ul li a {
            color: #d1d5db;
        }

        body.dark-only .related-card {
            background: #1f2937;
            border-color: #374558;
        }

        body.dark-only .related-card .rc-body h6 {
            color: #f3f4f6;
        }

        /* Contenido del articulo (TinyMCE) en modo oscuro */
        body.dark-only .article-body,
        body.dark-only .article-body :not(button):not(input):not(select):not(textarea):not(a) {
            color: #d1d5db !important;
        }

        body.dark-only .article-body h1,
        body.dark-only .article-body h2,
        body.dark-only .article-body h3,
        body.dark-only .article-body h4,
        body.dark-only .article-body h5,
        body.dark-only .article-body h6 {
            color: #f3f4f6 !important;
        }

        body.dark-only .article-body a {
            color: #7dd3fc !important;
            text-decoration: underline;
        }

        body.dark-only .article-body table,
        body.dark-only .article-body td,
        body.dark-only .article-body th {
            border: 1px solid #374558 !important;
            background-color: transparent !important;
        }

        body.dark-only .article-body pre,
        body.dark-only .article-body code {
            background-color: #111827 !important;
            color: #e5e7eb !important;
            border-color: #374558 !important;
        }

        body.dark-only .article-body blockquote {
            background-color: #1f2937;
            color: #d1d5db;
            border-left: 3px solid #e30613;
        }

        /* Tags del articulo (badges) en modo oscuro */
        body.dark-only .article-content .badge.bg-light.text-dark {
            background-color: #374558 !important;
            color: #f3f4f6 !important;
        }

        /* Caja de Categorias en modo oscuro */
        body.dark-only .blog-sidebar-box {
            background: #111827;
            border-color: #374558;
        }

        body.dark-only .blog-sidebar-box h5 {
            color: #f3f4f6;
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

        /* Modal de login en modo oscuro */
        body.dark-only #loginModalArticle .modal-header {
            border-bottom-color: #374558 !important;
        }

        body.dark-only #loginModalArticle a {
            color: #7dd3fc !important;
        }

        body.dark-only #loginModalArticle .input-group-text {
            background-color: #374558;
            border-color: #374558;
            color: #f3f4f6;
        }

    </style>

    @php
        // El contenido del articulo es publico: el archivo adjunto es lo unico
        // que exige sesion. El visitante sin sesion ve el boton y, al pulsarlo,
        // se le pide iniciar sesion o registrarse.
        $pdfAvailable = ! empty($article->pdf_path) && Storage::disk('public')->exists($article->pdf_path);
        $pdfRequiresLogin = $pdfAvailable && ! Auth::check();
        $pdfLabel = null;

        if ($pdfAvailable) {
            $pdfBytes = Storage::disk('public')->size($article->pdf_path);
            $pdfLabel = $pdfBytes >= 1048576
                ? number_format($pdfBytes / 1048576, 1) . ' MB'
                : max(1, (int) round($pdfBytes / 1024)) . ' KB';
        }

        // A donde vuelve el visitante despues de iniciar sesion o registrarse:
        // este mismo articulo, con la descarga lista para dispararse.
        $articleReturnUrl = route('blog_article_by_url', $article->url) . '?descargar=1';
    @endphp

    <div class="page-wrapper" id="pageWrapper">
        <x-header />

        @if ($pdfAvailable)
            <div class="article-pdf-float" id="articlePdfFloat" hidden>
                <a href="{{ $pdfRequiresLogin ? '#loginModalArticle' : route('blog_article_pdf', $article->url) }}"
                    @if ($pdfRequiresLogin) role="button" data-bs-toggle="modal" data-bs-target="#loginModalArticle" @endif
                    class="article-pdf-float__link"
                    title="{{ $pdfRequiresLogin ? 'Inicia sesión o regístrate para descargar el PDF' : 'Descargar el PDF de este artículo' }}"
                    aria-label="{{ $pdfRequiresLogin ? 'Inicia sesión o regístrate para descargar el PDF' : 'Descargar el PDF de este artículo' }}">
                    <span class="article-pdf-float__icon"><i class="fa fa-file-pdf-o" aria-hidden="true"></i></span>
                    <span class="article-pdf-float__label">
                        <strong>Descargar PDF</strong>
                        <small>Documento · {{ $pdfLabel }}</small>
                    </span>
                </a>
            </div>
            <div class="article-pdf-hint" id="articlePdfHint" aria-hidden="true">
                <span class="article-pdf-hint__text">Descargar PDF</span>
                <i class="fa fa-arrow-right article-pdf-hint__arrow" aria-hidden="true"></i>
            </div>
        @endif

        <div class="article-scroll-nav" id="articleScrollNav">
            <button type="button" class="article-scroll-nav__btn" id="articleScrollTop"
                title="Ir al inicio del artículo" aria-label="Ir al inicio del artículo">
                <i class="fa fa-chevron-up" aria-hidden="true"></i>
            </button>
            <button type="button" class="article-scroll-nav__btn" id="articleScrollBottom"
                title="Ir al final del artículo" aria-label="Ir al final del artículo">
                <i class="fa fa-chevron-down" aria-hidden="true"></i>
            </button>
        </div>

        <div class="page-body-wrapper">
            <x-sidebar />

            <div class="page-body">
                                <!-- Hero -->
                <div class="article-hero" data-aos="fade-in">
                    <div class="container">
                        <div class="breadcrumb-custom">
                            <a href="{{ route('blog_principal') }}">Blog</a>
                            @if ($article->category)
                                <span class="mx-2">/</span>
                                <a
                                    href="{{ route('blog_category_articles_all', $article->category->id) }}">{{ $article->category->description }}</a>
                            @endif
                        </div>
                        <h1>{{ $article->title }}</h1>
                    </div>
                </div>

                <div class="container mt-4">
                    <div class="row g-4">
                        <!-- Contenido del Artículo -->
                        <div class="col-lg-9 col-md-9" data-aos="fade-up">
                            <div class="article-content">
                                <img src="{{ $article->imagen }}" alt="{{ $article->title }}" class="article-image" fetchpriority="high">

                                <div class="article-meta">
                                    @if ($article->author)
                                        <div class="author-block">
                                            @php $userName = $article->author->name; @endphp
                                            @if ($article->author->avatar && Storage::disk('public')->exists($article->author->avatar))
                                                <img decoding="async" src="{{ asset('storage/' . $article->author->avatar) }}"
                                                    class="author-avatar" alt="{{ $userName }}">
                                            @else
                                                <img decoding="async" src="https://ui-avatars.com/api/?name={{ urlencode($userName) }}&size=80&rounded=true"
                                                    class="author-avatar" alt="{{ $userName }}">
                                            @endif
                                            <span class="author">{{ $userName }}</span>
                                        </div>
                                    @endif
                                    <span class="meta-item"><i class="fa fa-calendar"></i>{{ \Carbon\Carbon::parse($article->created_at)->format('d M Y') }}</span>
                                    <span class="meta-item"><i class="fa fa-eye"></i><span id="article-views-count"
                                            data-slug="{{ $article->url }}"
                                            data-url="{{ route('blog_article_view', $article->url) }}">{{ $article->views }}</span> vistas</span>
                                </div>

                                <div class="article-body-wrap">
                                    <div class="article-body">
                                        {!! \App\Support\LazyContent::process($article->content_html) !!}
                                    </div>
                                </div>

                                @if ($article->keywords && is_array($article->keywords) && count($article->keywords) > 0)
                                    <div class="mt-4 pt-3 border-top">
                                        <strong class="me-2">Tags:</strong>
                                        @foreach ($article->keywords as $keyword)
                                            <span class="badge bg-light text-dark me-1 mb-1">{{ $keyword }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <!-- Artículos Relacionados -->
                            @if (isset($relatedArticles) && $relatedArticles->count() > 0)
                                <div class="mt-4" data-aos="fade-up">
                                    <h4 class="mb-3" style="font-weight: 600;">Artículos Relacionados</h4>
                                    <div class="row g-3">
                                        @foreach ($relatedArticles as $related)
                                            <div class="col-md-6">
                                                <div class="related-card">
                                                    <a href="{{ route('blog_article_by_url', $related->url) }}">
                                                        <img loading="lazy" decoding="async" src="{{ $related->imagen }}" alt="{{ $related->title }}">
                                                    </a>
                                                    <div class="rc-body">
                                                        <h6><a
                                                                href="{{ route('blog_article_by_url', $related->url) }}">{{ Str::limit($related->title, 60) }}</a>
                                                        </h6>
                                                        <span>{{ \Carbon\Carbon::parse($related->created_at)->format('d M Y') }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Sidebar -->
                        <div class="col-lg-3 col-md-3">
                            <!-- Categorías -->
                            <div class="blog-sidebar-box" data-aos="fade-up">
                                <h5><i class="fa fa-folder-open me-2"></i>Categorías</h5>
                                <style>
                                    details.blog-cat { border-bottom: 1px solid #f3f4f6; }
                                    details.blog-cat summary {
                                        cursor: pointer; padding: 10px 0; font-size: 0.9rem; font-weight: 600;
                                        color: #1f2937; list-style: none; display: flex; align-items: center; justify-content: space-between;
                                    }
                                    details.blog-cat summary::-webkit-details-marker { display: none; }
                                    details.blog-cat summary::after { content: "\25B6"; font-size: 0.6rem; color: #9ca3af; transition: transform 0.2s; }
                                    details.blog-cat[open] summary::after { transform: rotate(90deg); }
                                    details.blog-cat .cat-articles { padding: 5px 0 10px 0; }
                                    details.blog-cat .cat-article-item { display: flex; align-items: start; gap: 10px; margin-bottom: 8px; }
                                    details.blog-cat .cat-article-item img { width: 40px; height: 40px; object-fit: cover; border-radius: 6px; flex-shrink: 0; }
                                    details.blog-cat .cat-article-item a { font-size: 0.8rem; font-weight: 500; color: #1f2937; line-height: 1.3; text-decoration: none; display: block; }
                                    details.blog-cat .cat-article-item a:hover { color: #e30613; }
                                    details.blog-cat .cat-article-item span { font-size: 0.7rem; color: #9ca3af; }
                                    details.blog-cat .ver-mas-btn { display: block; padding: 8px 0 0 0; font-size: 0.8rem; font-weight: 600; color: #e30613; cursor: pointer; border: none; background: none; text-decoration: none; }
                                    details.blog-cat .ver-mas-btn:hover { text-decoration: underline; }
                                    details.blog-cat .cat-badge { font-size: 0.7rem; min-width: 22px; text-align: center; background: #e30613; color: #fff; border-radius: 10px; padding: 1px 6px; }
                                    .blog-sidebar-box { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; margin-bottom: 20px; }
                                    .blog-sidebar-box h5 { font-size: 1rem; font-weight: 600; color: #1f2937; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e30613; }
                                </style>
                                @foreach ($categories as $category)
                                    <details class="blog-cat">
                                        <summary>
                                            <span style="flex:1;">{{ $category->description }}</span>
                                            <span class="cat-badge">{{ $articlesByCategory[$category->id]->count() }}</span>
                                        </summary>
                                        <div class="cat-articles">
                                            @php $catArticles = $articlesByCategory[$category->id]; @endphp
                                            @forelse($catArticles as $index => $catArticle)
                                                <div class="cat-article-item cat-article-{{ $category->id }}" @if($index >= 5) style="display:none;" @endif>
                                                    <img loading="lazy" decoding="async" src="{{ $catArticle->imagen }}" alt="">
                                                    <div>
                                                        <a href="{{ route('blog_article_by_url', $catArticle->url) }}">{{ Str::limit($catArticle->title, 45) }}</a>
                                                        <span>{{ \Carbon\Carbon::parse($catArticle->created_at)->format('d M Y') }}</span>
                                                    </div>
                                                </div>
                                            @empty
                                                <p class="text-muted" style="font-size:0.8rem;">No hay artículos</p>
                                            @endforelse
                                            @if(count($catArticles) > 5)
                                                <a href="javascript:void(0);" class="ver-mas-btn" onclick="toggleVerMas(this, {{ $category->id }}, {{ count($catArticles) }})">
                                                    Ver más... <span style="font-size:0.7rem; color:#9ca3af;">({{ count($catArticles) - 5 }} más)</span>
                                                </a>
                                            @endif
                                        </div>
                                    </details>
                                @endforeach
                            </div>

                            <!-- Últimos Artículos -->
                            <div class="sidebar-box" data-aos="fade-up" data-aos-delay="100">
                                <h5><i class="fa fa-clock me-2"></i>Últimos Artículos</h5>
                                @foreach ($latest_articles as $latest)
                                    <div class="latest-item">
                                        <a href="{{ route('blog_article_by_url', $latest->url) }}">
                                            <img loading="lazy" decoding="async" src="{{ $latest->imagen }}" alt="{{ $latest->title }}">
                                        </a>
                                        <div class="info">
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

        <x-footer />
    </div>

<!-- Login Modal -->
<div class="modal fade" id="loginModalArticle" tabindex="-1" aria-labelledby="loginModalArticleLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; border: none;">
            <div class="modal-header" style="border-bottom: 1px solid #e5e7eb; padding: 20px 24px;">
                <h5 class="modal-title fw-bold text-navy-custom" id="loginModalArticleLabel">
                    <i class="fa fa-sign-in-alt me-2"></i>Iniciar Sesion
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="padding: 24px;">
                <div class="alert alert-info small mb-3" role="status">
                    <i class="fa fa-file-pdf-o me-2"></i>Para descargar el documento de este artículo necesitas iniciar sesión o
                    registrarte. Al terminar volverás a esta misma página para completar la descarga.
                </div>
                <div id="loginErrorArticle" class="alert alert-danger d-none" role="alert"></div>
                <form id="loginFormArticle" method="POST" action="{{ url('/login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold text-navy-custom">Correo Electronico</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                            <input type="email" name="email" class="form-control" placeholder="tu@correo.com" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-navy-custom">Contrasena</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-lock"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="Tu contrasena" required>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="remember" class="form-check-input" id="rememberMe">
                            <label class="form-check-label" for="rememberMe">Recordarme</label>
                        </div>
                        <a href="{{ url('/forgot-password') }}" style="font-size: 0.85rem; color: #002060;">Olvidaste tu contrasena?</a>
                    </div>
                    <button type="submit" id="submitLoginArticle" class="btn btn-primary w-100 py-2" style="background-color: #002060; border-color: #002060; border-radius: 8px;">
                        <i class="fa fa-sign-in-alt me-2"></i>Iniciar Sesion
                    </button>
                </form>
                <div class="text-center mt-3">
                    <span class="text-muted">No tienes cuenta?</span>
                    <a href="{{ url('/register') }}?redirect={{ urlencode($articleReturnUrl) }}"
                        style="color: #002060; font-weight: 600;">Registrate aqui</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('loginFormArticle').addEventListener('submit', function(e) {
    e.preventDefault();
    var form = this;
    var btn = document.getElementById('submitLoginArticle');
    var errorDiv = document.getElementById('loginErrorArticle');

    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-2"></i>Iniciando sesion...';
    errorDiv.classList.add('d-none');

    var formData = new FormData(form);

    fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(function(response) {
        if (response.ok) {
            // Vuelve al articulo con la descarga pendiente ya autorizada.
            window.location.href = @json($articleReturnUrl);
        } else {
            return response.json().then(function(data) {
                throw new Error(data.message || 'Credenciales incorrectas');
            });
        }
    })
    .catch(function(error) {
        errorDiv.textContent = error.message || 'Error al iniciar sesion. Intenta de nuevo.';
        errorDiv.classList.remove('d-none');
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-sign-in-alt me-2"></i>Iniciar Sesion';
    });
});
</script>


<script>
function toggleVerMas(btn, catId, total) {
    var items = document.querySelectorAll('.cat-article-' + catId);
    var expanded = btn.dataset.expanded === 'true';
    if (!expanded) {
        items.forEach(function(item) { item.style.display = ''; });
        btn.dataset.expanded = 'true';
        btn.innerHTML = 'Ver menos <span style="font-size:0.7rem; color:#9ca3af;">(ocultar)</span>';
    } else {
        items.forEach(function(item, i) { if (i >= 5) item.style.display = 'none'; });
        btn.dataset.expanded = 'false';
        btn.innerHTML = 'Ver más... <span style="font-size:0.7rem; color:#9ca3af;">(' + (total - 5) + ' más)</span>';
    }
}
</script>

@stop

@section('javascripts')
    <script>
        @auth
            @if ($pdfAvailable)
                // Se llega aca desde el boton de descarga despues de iniciar sesion o
                // registrarse (?descargar=1): se dispara la descarga una sola vez y se
                // limpia la URL para que recargar la pagina no vuelva a descargar.
                (function() {
                    var params = new URLSearchParams(window.location.search);
                    if (!params.has('descargar')) return;

                    params.delete('descargar');
                    var query = params.toString();
                    window.history.replaceState({}, '', window.location.pathname +
                        (query ? '?' + query : '') + window.location.hash);

                    var link = document.createElement('a');
                    link.href = @json(route('blog_article_pdf', $article->url));
                    link.style.display = 'none';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                })();
            @endif
        @endauth

        $(document).ready(function() {
            if (window.AOS !== undefined) {
                AOS.init({
                    mirror: false,
                    duration: 800,
                    once: true
                });
            }
        });

        (function() {
            var pdfBox = document.getElementById('articlePdfFloat');
            if (!pdfBox) return;

            var articleContent = document.querySelector('.article-content');
            var revealed = false;

            function reveal() {
                if (revealed) return;
                revealed = true;
                pdfBox.hidden = false;
                window.requestAnimationFrame(function() {
                    pdfBox.classList.add('is-visible');
                });
            }

            // Proporción del artículo visible en la ventana. Se normaliza contra
            // la altura de la ventana: un artículo más alto que la pantalla
            // alcanza el 100% cuando ocupa la ventana completa.
            function visibleRatio() {
                if (!articleContent) return 1;

                var rect = articleContent.getBoundingClientRect();
                var viewport = window.innerHeight || document.documentElement.clientHeight;
                var visible = Math.min(rect.bottom, viewport) - Math.max(rect.top, 0);

                if (visible <= 0) return 0;

                var reference = Math.min(rect.height, viewport);
                if (reference <= 0) return 0;

                return Math.min(visible / reference, 1);
            }

            function evaluate() {
                if (revealed) return;
                if (visibleRatio() >= 0.5) reveal();
            }

            var ticking = false;

            function onScroll() {
                if (ticking || revealed) return;
                ticking = true;
                window.requestAnimationFrame(function() {
                    ticking = false;
                    evaluate();
                });
            }

            // Aviso con flecha hacia el botón: se muestra una vez al pasar el
            // mouse por la zona central del artículo y no reaparece hasta que
            // pasen al menos 15 segundos.
            var pdfHint = document.getElementById('articlePdfHint');
            var HINT_COOLDOWN = 15000;
            var HINT_DURATION = 4200;
            var lastHintAt = 0;
            var hintTimer = null;
            var highlighted = false;

            function hideHint() {
                if (hintTimer) {
                    window.clearTimeout(hintTimer);
                    hintTimer = null;
                }

                if (pdfHint) pdfHint.classList.remove('is-visible');

                if (highlighted) {
                    highlighted = false;
                    pdfBox.classList.remove('is-highlighted');
                }
            }

            function showHint() {
                if (!pdfHint) return;

                lastHintAt = Date.now();
                pdfHint.classList.add('is-visible');

                if (!highlighted) {
                    highlighted = true;
                    pdfBox.classList.add('is-highlighted');
                }

                hintTimer = window.setTimeout(hideHint, HINT_DURATION);
            }

            // Zona central: mitad central del ancho del artículo y banda
            // central de la parte que está visible en la ventana.
            function inCentralArea(event) {
                if (!articleContent) return false;

                var rect = articleContent.getBoundingClientRect();
                var viewport = window.innerHeight || document.documentElement.clientHeight;
                var top = Math.max(rect.top, 0);
                var bottom = Math.min(rect.bottom, viewport);

                if (bottom <= top || rect.width <= 0) return false;
                if (event.clientY < top || event.clientY > bottom) return false;

                var ratioX = (event.clientX - rect.left) / rect.width;
                var ratioY = (event.clientY - top) / (bottom - top);

                return ratioX >= 0.25 && ratioX <= 0.75 && ratioY >= 0.2 && ratioY <= 0.8;
            }

            document.addEventListener('mousemove', function(event) {
                if (!revealed || !pdfHint) return;
                if (Date.now() - lastHintAt < HINT_COOLDOWN) return;
                if (!inCentralArea(event)) return;

                showHint();
            }, {
                passive: true
            });

            // Si el lector va directo al botón, el aviso deja de estorbar.
            pdfBox.addEventListener('mouseenter', hideHint);

            evaluate();
            window.addEventListener('load', evaluate);
            window.addEventListener('scroll', onScroll, {
                passive: true
            });
            window.addEventListener('resize', evaluate);
        })();

        // Flechas para ir al inicio o al final del contenido del artículo.
        (function() {
            var scrollNav = document.getElementById('articleScrollNav');
            if (!scrollNav) return;

            var topBtn = document.getElementById('articleScrollTop');
            var bottomBtn = document.getElementById('articleScrollBottom');
            var articleContent = document.querySelector('.article-content');

            if (!articleContent) {
                scrollNav.hidden = true;
                return;
            }

            // En móvil el botón de PDF ocupa la esquina inferior derecha.
            if (document.getElementById('articlePdfFloat')) {
                scrollNav.classList.add('has-pdf-float');
            }

            function scrollToY(top) {
                var target = Math.max(0, Math.round(top));

                if ('scrollBehavior' in document.documentElement.style) {
                    window.scrollTo({
                        top: target,
                        behavior: 'smooth'
                    });
                } else {
                    window.scrollTo(0, target);
                }
            }

            function absoluteTop(element) {
                return element.getBoundingClientRect().top +
                    (window.pageYOffset || document.documentElement.scrollTop);
            }

            if (topBtn) {
                topBtn.addEventListener('click', function() {
                    // El header es fijo: deja el titular bajo él.
                    scrollToY(absoluteTop(articleContent) - 88);
                });
            }

            if (bottomBtn) {
                bottomBtn.addEventListener('click', function() {
                    var viewport = window.innerHeight || document.documentElement.clientHeight;
                    var contentBottom = articleContent.getBoundingClientRect().bottom +
                        (window.pageYOffset || document.documentElement.scrollTop);

                    scrollToY(contentBottom - viewport + 24);
                });
            }
        })();
    </script>
@endsection
