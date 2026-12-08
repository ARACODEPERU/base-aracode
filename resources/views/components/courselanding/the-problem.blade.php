@props(['landing'])

<style>
    .pbl-section {
        background-color: #151515 !important;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.035) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
        background-size: 72px 72px;
        border-radius: 0 !important;
        box-shadow: none !important;
    }

    .pbl-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        margin-bottom: 14px;
        border-radius: 50px;
        background: #fdeaea;
        border: 1px solid #f9d9db;
        color: #c7121b;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.2px;
        line-height: 1.2;
    }

    .pbl-badge i {
        font-size: 9px;
    }

    .pbl-title {
        color: #ffffff;
        font-size: clamp(1.5rem, 2.4vw, 1.8rem);
        font-weight: 700;
        line-height: 1.25;
        letter-spacing: -0.3px;
        max-width: 720px;
        margin: 0 auto 10px;
    }

    .pbl-text {
        color: #a3a3a3;
        font-size: 0.86rem;
        line-height: 1.65;
        max-width: 640px;
        margin: 0 auto;
    }

    .pbl-card {
        position: relative;
        background-color: #212121 !important;
        border: 1px solid #2f2f2f !important;
        border-radius: 12px;
        padding: 28px 22px;
        overflow: hidden;
    }

    .pbl-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: #e30613;
    }

    .pbl-card i {
        font-size: 2.4rem;
        color: #e30613;
    }

    .pbl-card-title {
        color: #ffffff;
        font-size: 17px;
        font-weight: 700;
        line-height: 1.35;
        margin-bottom: 6px;
    }

    .pbl-card-text {
        color: #a3a3a3;
        font-size: 13px;
        line-height: 1.6;
        margin-bottom: 0;
    }

    .fa-solid, .fas {
        font-family: "Font Awesome 6 Free" !important;
        font-weight: 900 !important;
    }
</style>

<div class="container-fluid card pbl-section aos-animate border-0" data-aos="fade-up">
    <div class="row">
        @if (filled($landing->problem_section ?? null))
            <div class="col-md-12">
                <div class="card-body p-4 p-lg-5">
                    <div class="text-center mb-5">
                        <span class="pbl-badge">
                            <i class="fa-solid fa-triangle-exclamation"></i> {{ $landing->problem_section['name'] }}
                        </span>
                        <h2 class="pbl-title">{{ $landing->problem_section['title'] }}</h2>
                        <p class="pbl-text">{{ $landing->problem_section['description'] }}</p>
                    </div>

                    <div class="row g-4 justify-content-center">
                        @foreach (array_slice($landing->problem_section['items'] ?? [], 0, 3) as $item)
                            <div class="col-md-4" data-aos="zoom-in" data-aos-delay="{{ 100 * ($loop->iteration) }}">
                                <div class="h-100 pbl-card text-center">
                                    <div class="mb-3">
                                        <i class="fa-solid fa-{{ str_replace('fa-', '', $item['icon']) }}"></i>
                                    </div>
                                    <h4 class="pbl-card-title">{{ $item['title'] }}</h4>
                                    <p class="pbl-card-text">{{ $item['description'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
