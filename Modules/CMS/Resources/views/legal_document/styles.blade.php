<style>
    .legal-page { padding: 40px 0 70px; }

    .legal-hero {
        background: linear-gradient(135deg, #c7121b 0%, #a30f16 100%);
        border: 0;
        border-radius: 20px;
        padding: 38px 34px;
        color: #ffffff;
        margin-bottom: 34px;
        position: relative;
        overflow: hidden;
    }
    .legal-hero::after {
        content: '';
        position: absolute;
        top: -80px;
        right: -80px;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.18) 0%, rgba(255, 255, 255, 0) 70%);
        pointer-events: none;
    }
    .legal-hero-eyebrow {
        display: inline-block;
        padding: 6px 14px;
        border-radius: 50px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.18);
        font-size: 12px;
        letter-spacing: .04em;
        text-transform: uppercase;
        margin-bottom: 14px;
    }
    .legal-hero h1 { color: #ffffff; font-size: 2rem; font-weight: 700; margin-bottom: 10px; }
    .legal-hero .legal-date { font-size: .85rem; color: rgba(255, 255, 255, 0.75); }
    .legal-hero .legal-lead { color: rgba(255, 255, 255, 0.9); font-size: .95rem; line-height: 1.7; margin: 12px 0 0; }

    .legal-card {
        background: #ffffff;
        border: 1px solid #eef2f7;
        border-radius: 16px;
        padding: 28px;
    }

    .legal-index { position: sticky; top: 90px; }
    .legal-index h2 { font-size: .8rem; letter-spacing: .06em; text-transform: uppercase; color: #6b7280; margin-bottom: 12px; }
    .legal-index ol { list-style: none; padding: 0; margin: 0; }
    .legal-index li { margin-bottom: 8px; }
    .legal-index a { font-size: .86rem; color: #374151; text-decoration: none; }
    .legal-index a:hover { color: #c7121b; text-decoration: underline; }

    .legal-clause + .legal-clause { margin-top: 26px; padding-top: 26px; border-top: 1px solid #eef2f7; }
    .legal-clause h2 { font-size: 1.12rem; font-weight: 700; color: #1d1d1b; margin-bottom: 10px; }
    .legal-clause h3 { font-size: 1rem; font-weight: 600; color: #1d1d1b; margin: 16px 0 8px; }
    .legal-clause p { color: #374151; font-size: .93rem; line-height: 1.75; margin-bottom: 12px; }
    .legal-clause ul { margin: 0 0 14px 0; padding-left: 20px; list-style: disc; }
    .legal-clause li { color: #374151; font-size: .93rem; line-height: 1.7; margin-bottom: 6px; }
    .legal-clause a { color: #c7121b; text-decoration: underline; }

    .legal-clause table { width: 100%; border-collapse: collapse; margin: 14px 0 18px; }
    .legal-clause th,
    .legal-clause td {
        border: 1px solid #e5e7eb;
        padding: 10px 12px;
        text-align: left;
        vertical-align: top;
        font-size: .88rem;
        color: #374151;
    }
    .legal-clause th { background: #f7f8f9; font-weight: 600; color: #1d1d1b; }

    .legal-notice { border-radius: 12px; padding: 16px 18px; font-size: .9rem; line-height: 1.7; margin-bottom: 22px; }
    .legal-notice-info { background: #fdf1f2; border: 1px solid #f7d0d2; color: #a30f16; }
    .legal-notice-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
    .legal-notice-success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }

    .legal-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 22px; }
    .legal-card-item { border: 1px solid #e5e7eb; border-top: 3px solid #c7121b; border-radius: 14px; padding: 18px; }
    .legal-card-item h3 { font-size: 1rem; font-weight: 600; color: #1d1d1b; margin-bottom: 6px; }
    .legal-card-item p { font-size: .88rem; color: #4b5563; margin: 0; }

    /* Dentro del formulario público el documento va en una tarjeta compacta. */
    .legal-embed.legal-page { padding: 0; }
    .legal-embed .legal-card { border: 0; padding: 0; background: transparent; }
    .legal-embed .legal-clause h2 { font-size: 1rem; }
    .legal-embed .legal-clause p,
    .legal-embed .legal-clause li { font-size: .88rem; }

    @media (max-width: 991px) {
        .legal-index { position: static; margin-bottom: 26px; }
    }
</style>
