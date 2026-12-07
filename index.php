<?php
$pageTitle = 'Where Talent Meets Opportunities - Career Grow Infotech';
$headOfficeAddress = 'RM 295/06, Shivalay Chowk, MIDC Waluj, Chhatrapati Sambhajinagar, Maharashtra 431136';
$officeLocations = [
    [
        'city' => 'Chhatrapati Sambhajinagar',
        'label' => 'Head Office · Career & Recruitment Support',
        'address' => $headOfficeAddress,
    ],
    [
        'city' => 'Pune',
        'label' => 'Office · Career & Recruitment Support',
        'address' => 'Bhosale Complex, Mahalunge Ingale, Pune, Maharashtra 410501',
    ],
];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/job-categories.php';
?>

<main>
    <section id="heroSlider" class="position-relative">
        <style>
            /* Inline slider styles (kept in index.php per task restrictions) */
            #heroSlider { overflow: hidden; background: #071a33; }
            .slider { position: relative; width: 100%; height: clamp(500px, 34vw, 560px); min-height: 460px; }
            @media (max-width: 991.98px) { .slider { height: 520px; } }
            @media (max-width: 767.98px) { .slider { height: 500px; min-height: 430px; } }
            .slide { position: absolute; inset: 0; background-size: cover; background-position: center; opacity: 0; transition: opacity 900ms ease; display: flex; align-items: center; }
            .slide[data-index="0"],
            .slide[data-index="1"],
            .slide[data-index="2"] { background-repeat: no-repeat; background-size: auto 100%; background-position: right center; }
            .slide.active { opacity: 1; z-index: 2; }
            .slide::before { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, rgba(4, 18, 39, .66) 0%, rgba(6, 29, 61, .54) 37%, rgba(7, 32, 65, .16) 68%, rgba(7, 32, 65, .08) 100%), linear-gradient(180deg, rgba(5, 18, 37, .03), rgba(5, 18, 37, .24)); }
            .slide .container { position: relative; z-index: 3; }
            .slide-content { max-width: 640px; padding: 2.25rem 3rem; color: var(--cg-white); border: 1px solid rgba(255,255,255,.22); border-radius: 1.5rem; background: linear-gradient(135deg, rgba(8, 31, 63, .46), rgba(8, 31, 63, .22)); box-shadow: 0 24px 64px rgba(0, 10, 26, .16); backdrop-filter: blur(3px); }
            @media (max-width: 991.98px) { .slide-content { max-width: 90%; } }
            .eyebrow { display: inline-flex; align-items: center; gap: .45rem; background: rgba(83, 158, 255, .16); border: 1px solid rgba(174, 213, 255, .28); padding: .45rem .8rem; border-radius: 999px; color: #eaf4ff; font-size: .76rem; font-weight: 700; letter-spacing: .09em; }
            .eyebrow::before { width: .45rem; height: .45rem; border-radius: 50%; background: #68b4ff; box-shadow: 0 0 0 4px rgba(104,180,255,.15); content: ''; }
            .slide h2 { max-width: 580px; font-size: clamp(2.1rem, 3.45vw, 3.7rem); line-height: 1.1; letter-spacing: -.035em; margin-top: 1.25rem; margin-bottom: 1rem; color: #fff; }
            .slide p.lead { max-width: 520px; color: rgba(240,247,255,.88); font-size: clamp(1rem, 1.25vw, 1.15rem); line-height: 1.65; margin-bottom: 1.75rem; }
            .slide .btn { min-width: 142px; margin-right: .55rem; padding: .78rem 1.15rem; border-radius: .75rem; font-size: 1rem; line-height: 1.5; font-weight: 700; transition: transform .2s ease, box-shadow .2s ease, background-color .2s ease; }
            .slide .btn-primary { box-shadow: 0 12px 28px rgba(0, 92, 230, .32); }
            .slide .btn:hover { transform: translateY(-2px); }
            .slide .btn-outline-light { background: rgba(255,255,255,.06); border-color: rgba(255,255,255,.65); }
            .slide .btn-primary,
            .slide .btn-primary:hover,
            .slide .btn-primary:focus,
            .slide .btn-primary:active,
            .slide .btn-outline-light,
            .slide .btn-outline-light:hover,
            .slide .btn-outline-light:focus,
            .slide .btn-outline-light:active { color: #fff !important; }
            .slide .btn-primary:hover,
            .slide .btn-primary:focus { background-color: #075bd3; border-color: #075bd3; box-shadow: 0 16px 32px rgba(0, 92, 230, .46); }
            .slide .btn-primary:active { background-color: #064bac; border-color: #064bac; box-shadow: none; }
            .slide .btn-outline-light:hover,
            .slide .btn-outline-light:focus { background-color: rgba(31, 125, 255, .78); border-color: #65adff; box-shadow: 0 12px 28px rgba(0, 92, 230, .28); }
            .slide .btn-outline-light:active { background-color: rgba(7, 91, 211, .92); border-color: #65adff; box-shadow: none; }
            .slide .btn:focus-visible { outline: 3px solid rgba(151, 204, 255, .92); outline-offset: 3px; }
            /* Unified styling for all three hero primary CTA buttons - overrides Bootstrap defaults */
            .hero-cta-button { display: inline-flex !important; align-items: center; justify-content: center; min-width: 142px; margin-right: .55rem; padding: .78rem 1.15rem; border-radius: .75rem; font-size: 1rem; font-weight: 700; line-height: 1.5; letter-spacing: 0; border: 1px solid #0d6efd; background-color: #0d6efd !important; color: #fff !important; box-shadow: 0 12px 28px rgba(0, 92, 230, .32); text-decoration: none !important; white-space: nowrap; cursor: pointer; transition: transform .2s ease, box-shadow .2s ease, background-color .2s ease, border-color .2s ease; }
            .hero-cta-button:hover,
            .hero-cta-button:focus { transform: translateY(-2px); background-color: #075bd3 !important; border-color: #075bd3; box-shadow: 0 16px 32px rgba(0, 92, 230, .46); text-decoration: none !important; }
            .hero-cta-button:active { background-color: #064bac !important; border-color: #064bac; box-shadow: none; text-decoration: none !important; }
            .hero-cta-button:focus-visible { outline: 3px solid rgba(151, 204, 255, .92); outline-offset: 3px; }
            .slider-nav { position: absolute; left: 0; right: 0; bottom: 1.7rem; display:flex; justify-content:center; align-items:center; gap:.5rem; z-index:6; }
            .dot { width: 9px; height: 9px; padding: 0; border: 0; border-radius: 999px; background: rgba(255,255,255,.42); cursor:pointer; transition: width .2s ease, background .2s ease; }
            .dot.active { width: 30px; background: var(--cg-white); }
            .slider-arrows { position:absolute; top:50%; transform:translateY(-50%); left:8px; right:8px; display:flex; justify-content:space-between; z-index:6; pointer-events:none; }
            .slider-arrow { box-sizing:border-box; flex:0 0 34px; background: rgba(9, 30, 58, .48); color: #fff; border: 1px solid rgba(255,255,255,.24); width:34px; height:34px; padding:0; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; pointer-events:auto; transition: transform .2s ease, background-color .2s ease; }
            .slider-arrow:hover { background: rgba(18, 103, 232, .85); transform: scale(1.04); }
            /* No logos inside hero per requirements; keep hero image area clean */
            /* Text animation states */
            .animate { opacity:0; transform: translateY(8px); transition: opacity .6s ease, transform .6s ease; }
            .animate.show { opacity:1; transform: none; }
            /* subtle zoom on active slide background */
            .slide-bg-zoom { transform: scale(1); transition: transform 8s ease; }
            .slide.active .slide-bg-zoom { transform: scale(1.05); }
            @media (prefers-reduced-motion: reduce) {
                .slide-bg-zoom, .slide { transition: none !important; }
                .animate { transition: none !important; }
                .slide .btn, .slider-arrow, .dot { transition: none !important; }
            }
            @media (max-width: 767.98px) {
                .slide { align-items: flex-end; padding-bottom: 3.75rem; background-position: 58% center; }
                .slide[data-index="0"],
                .slide[data-index="1"],
                .slide[data-index="2"] { background-position: right center; }
                .slide-content { max-width: 100%; padding: 1.5rem; border-radius: 1.15rem; }
                .slide h2 { font-size: clamp(2rem, 9vw, 2.75rem); }
                .slide .animate {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: stretch;
                    gap: 12px;
                    width: 100%;
                }
                .slide .btn,
                .hero-cta-button {
                    display: inline-flex !important;
                    align-items: center;
                    justify-content: center;
                    min-width: 0;
                    width: calc(50% - 6px);
                    min-height: 48px;
                    margin-bottom: 0;
                    margin-right: 0;
                    padding: 0.82rem 0.9rem;
                    font-size: 0.96rem;
                    line-height: 1.35;
                    border-radius: 0.75rem;
                    white-space: normal;
                    text-align: center;
                    flex: 1 1 0;
                }
                .slider-arrows { display: none; }
            }
            /* spacing between hero and next sections */
            .hero-bottom-spacing { padding-bottom: 2.5rem; }
        </style>

        <style>
            /* Home-page scoped dark mode overrides.
               These rules only apply when the public theme sets html[data-theme="dark"].
               They are intentionally scoped to the Home page to avoid touching Admin styles.
            */
            html[data-theme="dark"] .navbar {
                background-color: var(--cg-dark) !important;
                border-bottom-color: var(--cg-border) !important;
                box-shadow: 0 1px 6px rgba(0,0,0,0.6) !important;
            }

            html[data-theme="dark"] .navbar-collapse {
                background: rgba(17,24,39,0.98) !important;
                box-shadow: -12px 0 38px rgba(0,0,0,0.6) !important;
                border-radius: 1rem 0 0 1rem;
                border-color: rgba(255,255,255,0.03) !important;
            }

            html[data-theme="dark"] .theme-toggle {
                color: var(--cg-white) !important;
                border-color: rgba(255,255,255,0.06) !important;
                background: transparent !important;
            }

            /* Search area: make the section and inputs read as dark surfaces */
            html[data-theme="dark"] .search-section {
                background: linear-gradient(180deg, rgba(6,12,20,0.75) 0%, rgba(8,14,24,0.95) 100%) !important;
            }
            html[data-theme="dark"] .search-card {
                background: var(--cg-white) !important;
                border-color: var(--cg-border) !important;
                box-shadow: 0 18px 46px rgba(0,0,0,0.6) !important;
            }
            html[data-theme="dark"] .search-form .input-group {
                background: rgba(255,255,255,0.02) !important;
                border-color: #374151 !important;
            }
            html[data-theme="dark"] .search-form .input-group-text {
                background: rgba(255,255,255,0.03) !important;
                color: var(--cg-primary) !important;
                border-right: 1px solid rgba(255,255,255,0.04) !important;
            }

            /* Category and card surfaces */
            html[data-theme="dark"] .categories-section {
                background: radial-gradient(circle at 50% 0, rgba(13,110,253,0.03), transparent 34rem), var(--cg-dark) !important;
            }
            html[data-theme="dark"] .category-card,
            html[data-theme="dark"] .why-choose-card,
            html[data-theme="dark"] .service-card,
            html[data-theme="dark"] .trust-card,
            html[data-theme="dark"] .job-card,
            html[data-theme="dark"] .career-point {
                background: var(--cg-white) !important;
                border-color: var(--cg-border) !important;
                box-shadow: 0 12px 34px rgba(0,0,0,0.5) !important;
            }

            html[data-theme="dark"] .category-card h5,
            html[data-theme="dark"] .why-choose-card h5,
            html[data-theme="dark"] .job-card h5,
            html[data-theme="dark"] .trust-card h5 {
                color: var(--cg-white) !important;
            }

            html[data-theme="dark"] .category-card p,
            html[data-theme="dark"] .why-choose-card p,
            html[data-theme="dark"] .service-card p,
            html[data-theme="dark"] .trust-feature p,
            html[data-theme="dark"] .career-point p,
            html[data-theme="dark"] .search-header p,
            html[data-theme="dark"] .text-muted {
                color: var(--cg-muted) !important;
            }

            /* CTA / panels */
            html[data-theme="dark"] .cta-dual-section {
                background: linear-gradient(118deg, rgba(6,10,18,0.6), rgba(10,14,22,0.88)) !important;
            }
            html[data-theme="dark"] .cta-panel {
                background: rgba(31,41,55,0.85) !important;
                border-color: var(--cg-border) !important;
                box-shadow: 0 22px 48px rgba(0,0,0,0.6) !important;
            }
            html[data-theme="dark"] .cta-panel h4 { color: var(--cg-white) !important; }
            html[data-theme="dark"] .cta-panel p { color: var(--cg-muted) !important; }

            /* Career Growth media labels and overlays */
            html[data-theme="dark"] .career-growth-media::after { background: linear-gradient(180deg, rgba(0,0,0,0.36), transparent 42%, rgba(0,0,0,0.48)); }
            html[data-theme="dark"] .career-growth-media-label {
                background: rgba(255,255,255,0.03) !important;
                border: 1px solid rgba(255,255,255,0.04) !important;
                color: var(--cg-white) !important;
            }

            /* Hero content adjustments where inline styles used light backgrounds */
            html[data-theme="dark"] .slide .slide-content {
                background: linear-gradient(135deg, rgba(10,20,34,0.56), rgba(12,20,34,0.28)) !important;
                border-color: rgba(255,255,255,0.06) !important;
                color: var(--cg-white) !important;
            }

            /* Ensure buttons in dark mode keep readable contrast */
            html[data-theme="dark"] .btn-primary { background-color: var(--cg-primary) !important; border-color: var(--cg-primary) !important; color: var(--cg-white) !important; }
            html[data-theme="dark"] .btn-outline-primary { background-color: transparent !important; color: var(--cg-primary) !important; border-color: rgba(13,110,253,0.18) !important; }
            html[data-theme="dark"] .btn-outline-light { background: rgba(255,255,255,0.04) !important; border-color: rgba(255,255,255,0.12) !important; color: var(--cg-white) !important; }

            /* Footer uses existing vars; ensure contrast on small elements */
            html[data-theme="dark"] .footer-links a,
            html[data-theme="dark"] .footer-intro { color: rgba(255,255,255,0.78) !important; }

            /* Minor hover/focus tweaks suitable for dark surfaces */
            html[data-theme="dark"] .category-card:hover { box-shadow: 0 26px 56px rgba(0,0,0,0.6) !important; }
            html[data-theme="dark"] .latest-jobs .job-card:hover { box-shadow: 0 26px 56px rgba(0,0,0,0.6) !important; }

            /* Targeted fixes for requested sections: Get Started (cta-dual-section),
               Build Your Career (career-growth) and Our Locations (locations-section).
               These are intentionally specific to avoid changing other pages.
            */
            /* 1) GET STARTED - cta-dual-section */
            html[data-theme="dark"] .cta-dual-section { color: var(--cg-white) !important; }
            html[data-theme="dark"] .cta-dual-section .text-center p { color: var(--cg-muted) !important; }
            html[data-theme="dark"] .cta-dual-section .container { background: linear-gradient(180deg, rgba(6,10,18,0.6), rgba(8,12,20,0.8)) !important; border-color: rgba(255,255,255,0.04) !important; }
            html[data-theme="dark"] .cta-panel { background: rgba(30,41,59,0.88) !important; border-color: rgba(255,255,255,0.04) !important; }
            html[data-theme="dark"] .cta-panel p { color: var(--cg-muted) !important; }
            html[data-theme="dark"] .cta-panel .btn { box-shadow: 0 10px 22px rgba(0,0,0,0.5) !important; }

            /* 2) BUILD YOUR CAREER - career-growth */
            html[data-theme="dark"] .career-growth { background: linear-gradient(180deg, rgba(6,10,18,0.72), rgba(8,12,20,0.95)) !important; }
            html[data-theme="dark"] .career-growth-shell { background: rgba(20,28,40,0.86) !important; border-color: rgba(255,255,255,0.04) !important; box-shadow: 0 20px 46px rgba(0,0,0,0.6) !important; }
            html[data-theme="dark"] .career-growth-heading h2 { color: var(--cg-white) !important; }
            html[data-theme="dark"] .career-growth-heading p { color: var(--cg-muted) !important; }
            html[data-theme="dark"] .career-growth-visual { background: rgba(10,14,22,0.6) !important; border: 1px solid rgba(255,255,255,0.04) !important; }
            html[data-theme="dark"] .career-growth-media-label { color: var(--cg-white) !important; background: rgba(255,255,255,0.03) !important; border-color: rgba(255,255,255,0.04) !important; }
            html[data-theme="dark"] .career-point { background: rgba(255,255,255,0.02) !important; border-color: rgba(255,255,255,0.04) !important; }
            html[data-theme="dark"] .career-point:hover { background: rgba(255,255,255,0.03) !important; box-shadow: 0 18px 40px rgba(0,0,0,0.55) !important; }

            /* 3) OUR LOCATIONS - locations-section */
            html[data-theme="dark"] .locations-section { background: linear-gradient(180deg, rgba(6,10,18,0.7), rgba(10,14,22,0.92)) !important; }
            html[data-theme="dark"] .location-card { background: linear-gradient(115deg, rgba(255,255,255,0.02) 0%, rgba(255,255,255,0.01) 100%) !important; border-color: rgba(255,255,255,0.04) !important; box-shadow: 0 12px 34px rgba(0,0,0,0.5) !important; }
            html[data-theme="dark"] .location-icon { background: linear-gradient(145deg, rgba(255,255,255,0.02), rgba(255,255,255,0.03)) !important; box-shadow: inset 0 1px 0 rgba(255,255,255,0.02) !important; }
            html[data-theme="dark"] .locations-section h5, html[data-theme="dark"] .location-card h5 { color: var(--cg-white) !important; }
            html[data-theme="dark"] .locations-section p, html[data-theme="dark"] .location-card p { color: var(--cg-muted) !important; }
            /* Ensure responsive behavior remains good on small screens */
            @media (max-width: 767.98px) {
                html[data-theme="dark"] .cta-dual-section .container,
                html[data-theme="dark"] .career-growth-shell {
                    padding: 1rem !important;
                }
            }

            /* CONTACT STRIP (immediately below Our Locations) - dark mode fixes */
            html[data-theme="dark"] .contact-strip {
                background: linear-gradient(115deg, rgba(17,24,39,0.86) 0%, rgba(15,23,42,0.95) 48%, rgba(17,24,39,0.9) 100%) !important;
                border: 1px solid rgba(148,163,184,0.18) !important;
                box-shadow: 0 12px 28px rgba(0,0,0,0.55) !important;
                color: var(--cg-white) !important;
            }

            html[data-theme="dark"] .contact-strip-item { min-height: 48px; }

            html[data-theme="dark"] .contact-strip-icon {
                background: rgba(96,165,250,0.12) !important;
                color: #93c5fd !important;
                box-shadow: inset 0 1px 0 rgba(255,255,255,0.02) !important;
            }

            html[data-theme="dark"] .contact-strip-label {
                color: #cbd5e1 !important;
            }

            html[data-theme="dark"] .contact-strip .contact-strip-link {
                color: #f8fafc !important;
                font-weight: 700;
            }

            html[data-theme="dark"] .contact-strip .contact-strip-link:hover,
            html[data-theme="dark"] .contact-strip .contact-strip-link:focus {
                color: #93c5fd !important;
            }

            html[data-theme="dark"] .contact-strip .btn-primary {
                background: var(--cg-primary) !important;
                border-color: var(--cg-primary) !important;
                color: var(--cg-white) !important;
            }
            html[data-theme="dark"] .contact-strip .btn-primary:hover,
            html[data-theme="dark"] .contact-strip .btn-primary:focus,
            html[data-theme="dark"] .contact-strip .btn-primary:active {
                background: #2563eb !important;
                border-color: #2563eb !important;
                color: var(--cg-white) !important;
            }

            html[data-theme="dark"] .contact-strip .btn-outline-primary {
                background: rgba(59,130,246,0.12) !important;
                border-color: rgba(96,165,250,0.38) !important;
                color: #e0f2fe !important;
            }
            html[data-theme="dark"] .contact-strip .btn-outline-primary:hover,
            html[data-theme="dark"] .contact-strip .btn-outline-primary:focus,
            html[data-theme="dark"] .contact-strip .btn-outline-primary:active {
                background: rgba(59,130,246,0.18) !important;
                border-color: rgba(96,165,250,0.52) !important;
                color: #f8fafc !important;
            }

            @media (max-width: 767.98px) {
                html[data-theme="dark"] .contact-strip-item { justify-content: center; }
                html[data-theme="dark"] .contact-strip-actions { margin-top: 0.3rem; }
            }
        </style>
        <div class="slider" role="region" aria-label="Homepage hero slider">
            <div class="slide" data-index="0" style="background-image: url('assets/images/hero52.jpg');">
                <div class="slide-bg-zoom" style="position:absolute;inset:0;background-image:linear-gradient(0deg, rgba(13,110,253,0.15), rgba(13,110,253,0.05));"></div>
                <div class="container">
                    <div class="slide-content">
                        <span class="eyebrow animate" data-anim-delay="200">BUILD YOUR CAREER</span>
                        <h2 class="animate" data-anim-delay="400">Find the Right Opportunity for Your Future</h2>
                        <p class="lead animate" data-anim-delay="600">Discover career opportunities that match your skills, experience and ambitions.</p>
                        <div class="animate" data-anim-delay="800">
                            <a href="jobs.php" class="hero-cta-button">Explore Jobs</a>
                            <a href="register.php" class="btn btn-outline-light btn-lg">Register Now</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="slide" data-index="1" style="background-image: url('assets/images/heroB.jpg');">
                <div class="slide-bg-zoom" style="position:absolute;inset:0;background-image:linear-gradient(0deg, rgba(2,132,199,0.12), rgba(2,132,199,0.04));"></div>
                <div class="container">
                    <div class="slide-content">
                        <span class="eyebrow animate" data-anim-delay="200">GROW WITH OPPORTUNITY</span>
                        <h2 class="animate" data-anim-delay="400">Turn Your Skills Into Your Next Career Move</h2>
                        <p class="lead animate" data-anim-delay="600">Connect with opportunities where your skills can make a real difference.</p>
                        <div class="animate" data-anim-delay="800">
                            <a href="jobs.php" class="hero-cta-button">Explore Jobs</a>
                            <a href="about.php" class="btn btn-outline-light btn-lg">Learn More</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="slide" data-index="2" style="background-image: url('assets/images/hero6.jpg');">
                <div class="slide-bg-zoom" style="position:absolute;inset:0;background-image:linear-gradient(0deg, rgba(99,102,241,0.10), rgba(99,102,241,0.02));"></div>
                <div class="container">
                    <div class="slide-content">
                        <span class="eyebrow animate" data-anim-delay="200">FIND THE RIGHT TALENT</span>
                        <h2 class="animate" data-anim-delay="400">Helping Businesses Connect With Skilled Professionals</h2>
                        <p class="lead animate" data-anim-delay="600">Career Grow Infotech helps organizations connect with capable professionals for the right opportunities.</p>
                        <div class="animate" data-anim-delay="800">
                            <a href="contact.php" class="hero-cta-button">Contact Us</a>
                            <a href="services.php" class="btn btn-outline-light btn-lg">Our Services</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="slider-arrows">
                <button class="slider-arrow" id="prevSlide" aria-label="Previous slide"><i class="bi bi-chevron-left"></i></button>
                <button class="slider-arrow" id="nextSlide" aria-label="Next slide"><i class="bi bi-chevron-right"></i></button>
            </div>

            <div class="slider-nav" id="sliderDots" role="tablist" aria-label="Slide indicators"></div>
        </div>

        <!-- Floating Search removed from hero; search section placed below to avoid overlap -->

        <script>
            (function(){
                const slides = Array.from(document.querySelectorAll('#heroSlider .slide'));
                const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const dotsContainer = document.getElementById('sliderDots');
                let current = 0;
                let interval = null;
                const delay = 5500;

                function createDots(){
                    slides.forEach((s,i)=>{
                        const d = document.createElement('button');
                        d.className='dot';
                        d.type='button';
                        d.setAttribute('aria-label','Go to slide '+(i+1));
                        d.addEventListener('click', ()=> goTo(i));
                        dotsContainer.appendChild(d);
                    });
                }

                function updateDots(){
                    Array.from(dotsContainer.children).forEach((d,idx)=> d.classList.toggle('active', idx===current));
                }

                function resetAnim(slide){
                    const items = Array.from(slide.querySelectorAll('.animate'));
                    items.forEach(el=> el.classList.remove('show'));
                    // trigger reflow
                    void slide.offsetWidth;
                    if (reduceMotion) {
                        // reveal without animation
                        items.forEach(el=> el.classList.add('show'));
                        return;
                    }
                    items.forEach((el)=>{
                        const d = parseInt(el.getAttribute('data-anim-delay')||0,10);
                        setTimeout(()=> el.classList.add('show'), d);
                    });
                }

                function show(index){
                    slides.forEach((s,i)=>{
                        s.classList.toggle('active', i===index);
                    });
                    resetAnim(slides[index]);
                    updateDots();
                }

                function next(){ current = (current+1) % slides.length; show(current); }
                function prev(){ current = (current-1+slides.length) % slides.length; show(current); }
                function goTo(i){ current = i; show(current); restart(); }

                function start(){ if (!reduceMotion) interval = setInterval(next, delay); }
                function stop(){ if (interval) { clearInterval(interval); interval = null; } }
                function restart(){ stop(); start(); }

                // initialize
                createDots();
                show(0);
                start();

                // arrows
                document.getElementById('nextSlide').addEventListener('click', ()=>{ next(); restart(); });
                document.getElementById('prevSlide').addEventListener('click', ()=>{ prev(); restart(); });

                // pause on hover
                const sliderEl = document.querySelector('#heroSlider .slider');
                sliderEl.addEventListener('mouseenter', stop);
                sliderEl.addEventListener('mouseleave', start);

                // touch support (basic)
                let touchStartX=0; let touchEndX=0;
                sliderEl.addEventListener('touchstart', (e)=>{ touchStartX = e.changedTouches[0].screenX; stop(); });
                sliderEl.addEventListener('touchend', (e)=>{ touchEndX = e.changedTouches[0].screenX; if(touchEndX+30 < touchStartX) next(); if(touchEndX-30 > touchStartX) prev(); start(); });

                // accessibility: keyboard
                document.addEventListener('keydown', (e)=>{
                    if(e.key === 'ArrowLeft') { prev(); restart(); }
                    if(e.key === 'ArrowRight') { next(); restart(); }
                });
            })();
        </script>
    </section>

    <!-- Job Search Section -->
    <section class="search-section py-5" aria-label="Job search">
        <div class="container">
            <div class="search-header text-center mb-4 reveal">
                <p class="text-uppercase text-primary fw-semibold mb-2">FIND YOUR NEXT OPPORTUNITY</p>
                <h2 class="fw-bold mb-3">Start Your Job Search</h2>
                <p class="text-muted mb-0 mx-auto">Search for opportunities that match your skills, experience and career goals.</p>
            </div>

            <div class="search-card card rounded-soft shadow-sm border-0" id="searchCard">
                <div class="card-body p-3 p-md-4">
                    <form id="homeSearchForm" method="get" action="jobs.php" class="search-form">
                        <div class="row g-3">
                            <div class="col-lg-6">
                                <label for="keyword" class="form-label small mb-2 fw-semibold">Keyword</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                                    <input id="keyword" name="keyword" type="search" class="form-control" placeholder="Job title, skills or keywords" aria-label="Job title, skills or keywords">
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <label for="location" class="form-label small mb-2 fw-semibold">Location</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
                                    <input id="location" name="location" type="text" class="form-control" placeholder="City or location" aria-label="City or location">
                                </div>
                            </div>

                        </div>

                        <div class="row g-3 mt-1 align-items-end">
                            <div class="col-lg-3 col-md-6">
                                <label for="job_type" class="form-label small mb-2 fw-semibold">Job Type</label>
                                <select id="job_type" name="job_type" class="form-select">
                                    <option value="">Select job type</option>
                                    <option value="Full Time">Full Time</option>
                                    <option value="Part Time">Part Time</option>
                                    <option value="Contract">Contract</option>
                                    <option value="Internship">Internship</option>
                                    <option value="Remote">Remote</option>
                                </select>
                            </div>
                            <div class="col-lg-3 col-md-6">
                                <label for="salary" class="form-label small mb-2 fw-semibold">Monthly Salary</label>
                                <select id="salary" name="salary" class="form-select">
                                    <option value="">Select salary range</option>
                                    <option value="below_10">Below ₹10K</option>
                                    <option value="10_20">₹10K - ₹20K</option>
                                    <option value="20_30">₹20K - ₹30K</option>
                                    <option value="30_50">₹30K - ₹50K</option>
                                    <option value="50_plus">₹50K+</option>
                                </select>
                            </div>
                            <div class="col-lg-3 col-md-6">
                                <label for="experience" class="form-label small mb-2 fw-semibold">Years of Experience</label>
                                <select id="experience" name="experience" class="form-select">
                                    <option value="">Select experience</option>
                                    <option value="fresher">Fresher</option>
                                    <option value="0-1">0-1 Years</option>
                                    <option value="1-3">1-3 Years</option>
                                    <option value="3-5">3-5 Years</option>
                                    <option value="5-8">5-8 Years</option>
                                    <option value="8_plus">8+ Years</option>
                                </select>
                            </div>
                            <div class="col-lg-3 col-md-6 d-grid">
                                <label for="submitSearch" class="form-label small mb-2 fw-semibold visually-hidden">Find Jobs</label>
                                <button id="submitSearch" type="submit" class="btn btn-primary btn-lg w-100">
                                    Find Jobs <i class="bi bi-search" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            (function(){
                const form = document.getElementById('homeSearchForm');
                if (!form) return;

                form.addEventListener('submit', function(){
                    const inputs = Array.from(form.elements).filter(el => el.name);
                    inputs.forEach(el => {
                        if ((el.tagName === 'SELECT' || el.type === 'text' || el.type === 'search') && !el.value) {
                            el.disabled = true;
                        }
                    });
                });

                const card = document.getElementById('searchCard');
                if (card) {
                    setTimeout(() => card.classList.add('visible'), 120);
                }
            })();
        </script>
    </section>

    <!-- How It Works -->
    <section class="how-it-works py-5">
        <div class="container">
            <div class="text-center mb-4">
                <p class="text-uppercase text-primary fw-semibold mb-2">HOW IT WORKS</p>
                <h2 class="fw-bold mb-2">Your Career Journey Starts Here</h2>
                <p class="text-muted mb-0">Follow a simple process to discover opportunities and move forward with confidence.</p>
            </div>

            <div class="how-steps d-flex flex-column flex-lg-row align-items-stretch gap-3 mt-4">
                <!-- Step 1 -->
                <div class="how-step card rounded-soft p-3 reveal" data-index="0">
                    <div class="d-flex align-items-start gap-3">
                        <div>
                            <div class="how-icon d-inline-flex align-items-center justify-content-center mb-2">
                                <i class="bi bi-person-plus" aria-hidden="true"></i>
                            </div>
                            <h5 class="mb-1"><a href="register.php">Create Your Profile</a></h5>
                            <p class="small text-muted mb-0">Register and build your professional profile with your skills, qualifications and career details.</p>
                        </div>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="how-step card rounded-soft p-3 reveal" data-index="1">
                    <div class="d-flex align-items-start gap-3">
                        <div>
                            <div class="how-icon d-inline-flex align-items-center justify-content-center mb-2">
                                <i class="bi bi-search" aria-hidden="true"></i>
                            </div>
                            <h5 class="mb-1"><a href="jobs.php">Explore Opportunities</a></h5>
                            <p class="small text-muted mb-0">Browse available job opportunities and use relevant search options to find suitable roles.</p>
                        </div>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="how-step card rounded-soft p-3 reveal" data-index="2">
                    <div class="d-flex align-items-start gap-3">
                        <div>
                            <div class="how-icon d-inline-flex align-items-center justify-content-center mb-2">
                                <i class="bi bi-file-earmark-person" aria-hidden="true"></i>
                            </div>
                            <h5 class="mb-1"><a href="jobs.php">Apply for Jobs</a></h5>
                            <p class="small text-muted mb-0">Review job details and submit your application for opportunities that match your profile.</p>
                        </div>
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="how-step card rounded-soft p-3 reveal" data-index="3">
                    <div class="d-flex align-items-start gap-3">
                        <div>
                            <div class="how-icon d-inline-flex align-items-center justify-content-center mb-2">
                                <i class="bi bi-emoji-smile-upside-down" aria-hidden="true"></i>
                            </div>
                            <h5 class="mb-1">Move Forward</h5>
                            <p class="small text-muted mb-0">Stay connected with your applications and take the next step toward your career goals.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            // reveal steps with stagger; respect reduced motion
            (function(){
                const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const steps = Array.from(document.querySelectorAll('.how-steps .reveal'));
                if (reduce) { steps.forEach(s=> s.classList.add('show')); return; }
                const obs = new IntersectionObserver((entries, o)=>{
                    entries.forEach(entry=>{
                        if (entry.isIntersecting) {
                            const idx = parseInt(entry.target.getAttribute('data-index')||0,10);
                            setTimeout(()=> entry.target.classList.add('show'), idx * 90);
                            o.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12 });
                steps.forEach(s=> obs.observe(s));
            })();
        </script>
    </section>

    <!-- Job Categories -->
    <section class="categories-section py-5">
        <div class="container">
            <div class="text-center mb-4">
                <p class="text-uppercase text-primary fw-semibold mb-2">EXPLORE OPPORTUNITIES</p>
                <h2 class="fw-bold mb-2">Explore Jobs by Category</h2>
                <p class="text-muted mb-0">Discover career opportunities across a range of professional fields and find roles that match your skills and interests.</p>
            </div>

            <div class="row g-4 mt-3">
                <!-- Category 1 -->
                <div class="col-12 col-md-6 col-lg-3">
                    <a href="jobs.php?category=IT%20%26%20Software" class="text-decoration-none">
                        <div class="card category-card h-100 p-3 reveal" data-index="0">
                            <div class="d-flex align-items-start gap-3">
                                <div class="cat-icon bg-soft rounded p-2 d-flex align-items-center justify-content-center">
                                    <img class="category-role-icon" src="assets/images/category-icons/it-software.svg" alt="" aria-hidden="true">
                                </div>
                                <div>
                                    <h5 class="mb-1">IT &amp; Software</h5>
                                    <p class="small text-muted mb-2">Explore software, web, development and technology-related opportunities.</p>
                                    <span class="small fw-semibold text-primary">View Jobs <i class="bi bi-arrow-right ms-1"></i></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Category 2 -->
                <div class="col-12 col-md-6 col-lg-3">
                    <a href="jobs.php?category=Sales%20%26%20Marketing" class="text-decoration-none">
                        <div class="card category-card h-100 p-3 reveal" data-index="1">
                            <div class="d-flex align-items-start gap-3">
                                <div class="cat-icon bg-soft rounded p-2 d-flex align-items-center justify-content-center">
                                    <img class="category-role-icon" src="assets/images/category-icons/sales-marketing.svg" alt="" aria-hidden="true">
                                </div>
                                <div>
                                    <h5 class="mb-1">Sales &amp; Marketing</h5>
                                    <p class="small text-muted mb-2">Discover opportunities in sales, digital marketing, business development and marketing.</p>
                                    <span class="small fw-semibold text-primary">View Jobs <i class="bi bi-arrow-right ms-1"></i></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Category 3 -->
                <div class="col-12 col-md-6 col-lg-3">
                    <a href="jobs.php?category=Human%20Resources" class="text-decoration-none">
                        <div class="card category-card h-100 p-3 reveal" data-index="2">
                            <div class="d-flex align-items-start gap-3">
                                <div class="cat-icon bg-soft rounded p-2 d-flex align-items-center justify-content-center">
                                    <img class="category-role-icon" src="assets/images/category-icons/human-resources.svg" alt="" aria-hidden="true">
                                </div>
                                <div>
                                    <h5 class="mb-1">Human Resources</h5>
                                    <p class="small text-muted mb-2">Explore HR, recruitment, talent acquisition and people-focused roles.</p>
                                    <span class="small fw-semibold text-primary">View Jobs <i class="bi bi-arrow-right ms-1"></i></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Category 4 -->
                <div class="col-12 col-md-6 col-lg-3">
                    <a href="jobs.php?category=Finance%20%26%20Accounting" class="text-decoration-none">
                        <div class="card category-card h-100 p-3 reveal" data-index="3">
                            <div class="d-flex align-items-start gap-3">
                                <div class="cat-icon bg-soft rounded p-2 d-flex align-items-center justify-content-center">
                                    <img class="category-role-icon" src="assets/images/category-icons/finance-accounting.svg" alt="" aria-hidden="true">
                                </div>
                                <div>
                                    <h5 class="mb-1">Finance &amp; Accounting</h5>
                                    <p class="small text-muted mb-2">Find opportunities in accounting, finance, banking and related functions.</p>
                                    <span class="small fw-semibold text-primary">View Jobs <i class="bi bi-arrow-right ms-1"></i></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Category 5 -->
                <div class="col-12 col-md-6 col-lg-3">
                    <a href="jobs.php?category=Engineering" class="text-decoration-none">
                        <div class="card category-card h-100 p-3 reveal" data-index="4">
                            <div class="d-flex align-items-start gap-3">
                                <div class="cat-icon bg-soft rounded p-2 d-flex align-items-center justify-content-center">
                                    <img class="category-role-icon" src="assets/images/category-icons/engineering.svg" alt="" aria-hidden="true">
                                </div>
                                <div>
                                    <h5 class="mb-1">Engineering</h5>
                                    <p class="small text-muted mb-2">Explore technical and engineering opportunities across different industries.</p>
                                    <span class="small fw-semibold text-primary">View Jobs <i class="bi bi-arrow-right ms-1"></i></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Category 6 -->
                <div class="col-12 col-md-6 col-lg-3">
                    <a href="jobs.php?category=Customer%20Support" class="text-decoration-none">
                        <div class="card category-card h-100 p-3 reveal" data-index="5">
                            <div class="d-flex align-items-start gap-3">
                                <div class="cat-icon bg-soft rounded p-2 d-flex align-items-center justify-content-center">
                                    <img class="category-role-icon" src="assets/images/category-icons/customer-support.svg" alt="" aria-hidden="true">
                                </div>
                                <div>
                                    <h5 class="mb-1">Customer Support</h5>
                                    <p class="small text-muted mb-2">Discover customer service, support and client relationship opportunities.</p>
                                    <span class="small fw-semibold text-primary">View Jobs <i class="bi bi-arrow-right ms-1"></i></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Category 7 -->
                <div class="col-12 col-md-6 col-lg-3">
                    <a href="jobs.php?category=Operations%20%26%20Management" class="text-decoration-none">
                        <div class="card category-card h-100 p-3 reveal" data-index="6">
                            <div class="d-flex align-items-start gap-3">
                                <div class="cat-icon bg-soft rounded p-2 d-flex align-items-center justify-content-center">
                                    <img class="category-role-icon" src="assets/images/category-icons/operations-management.svg" alt="" aria-hidden="true">
                                </div>
                                <div>
                                    <h5 class="mb-1">Operations &amp; Management</h5>
                                    <p class="small text-muted mb-2">Explore operations, administration, coordination and management roles.</p>
                                    <span class="small fw-semibold text-primary">View Jobs <i class="bi bi-arrow-right ms-1"></i></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Category 8 -->
                <div class="col-12 col-md-6 col-lg-3">
                    <a href="jobs.php?category=Other%20Opportunities" class="text-decoration-none">
                        <div class="card category-card h-100 p-3 reveal" data-index="7">
                            <div class="d-flex align-items-start gap-3">
                                <div class="cat-icon bg-soft rounded p-2 d-flex align-items-center justify-content-center">
                                    <img class="category-role-icon" src="assets/images/category-icons/other-opportunities.svg" alt="" aria-hidden="true">
                                </div>
                                <div>
                                    <h5 class="mb-1">Other Opportunities</h5>
                                    <p class="small text-muted mb-2">Explore additional career opportunities across diverse professional fields.</p>
                                    <span class="small fw-semibold text-primary">View Jobs <i class="bi bi-arrow-right ms-1"></i></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- New Categories -->
                <?php
                $newCategoryNames = [
                    'Data Science & Analytics',
                    'Digital Marketing',
                    'Business Analyst',
                    'Banking & Insurance',
                    'Healthcare & Medical',
                    'Logistics & Supply Chain',
                    'Education & Training',
                    'Design & Creative',
                    'Legal & Compliance',
                    'Architecture & Construction',
                    'Food & FMCG',
                ];
                $categoryDefinitions = cg_job_categories();
                foreach ($newCategoryNames as $categoryIndex => $categoryName):
                    $categoryMeta = $categoryDefinitions[$categoryName];
                ?>
                <div class="col-12 col-md-6 col-lg-3">
                    <a href="jobs.php?category=<?php echo rawurlencode($categoryName); ?>" class="text-decoration-none">
                        <div class="card category-card h-100 p-3 reveal" data-index="<?php echo 8 + (int)$categoryIndex; ?>">
                            <div class="d-flex align-items-start gap-3">
                                <div class="cat-icon bg-soft rounded p-2 d-flex align-items-center justify-content-center">
                                    <i class="bi <?php echo htmlspecialchars($categoryMeta['icon'], ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?></h5>
                                    <p class="small text-muted mb-2"><?php echo htmlspecialchars($categoryMeta['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <span class="small fw-semibold text-primary">View Jobs <i class="bi bi-arrow-right ms-1"></i></span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <script>
            // Reveal with stagger for category cards; respect reduced motion
            (function(){
                const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const cards = Array.from(document.querySelectorAll('.categories-section .reveal'));
                if (reduce) { cards.forEach(c=> c.classList.add('show')); return; }
                const obs = new IntersectionObserver((entries, o)=>{
                    entries.forEach(entry=>{
                        if (entry.isIntersecting) {
                            const index = parseInt(entry.target.getAttribute('data-index')||0,10);
                            setTimeout(()=> entry.target.classList.add('show'), index * 80);
                            o.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12 });
                cards.forEach(c=> obs.observe(c));
            })();
        </script>
    </section>
    <!-- Latest Opportunities -->
    <section class="latest-jobs py-5">
        <div class="container">
            <div class="d-flex align-items-start justify-content-between mb-3">
                <div>
                    <p class="text-uppercase text-primary fw-semibold mb-2">LATEST OPPORTUNITIES</p>
                    <h2 class="fw-bold mb-0">Explore Our Latest Job Opportunities</h2>
                    <p class="text-muted mt-2 mb-0">Find relevant career opportunities and take the next step toward your professional goals.</p>
                </div>
                <div class="ms-3 align-self-center">
                    <a href="jobs.php" class="btn btn-outline-primary">View All Jobs</a>
                </div>
            </div>

            <div class="row g-4 mt-3">
                <?php
                $latestJobs = [];
                try {
                    require_once __DIR__ . '/includes/db.php';
                    $conn = getDbConnection();
                    $status = 'active';
                    $limit = 6;
                    $stmt = $conn->prepare("SELECT id, title, company, category, location, job_type, experience_level, salary_min, salary_max, last_date, created_at FROM jobs WHERE LOWER(TRIM(status)) = LOWER(TRIM(?)) ORDER BY created_at DESC, id DESC LIMIT ?");
                    if ($stmt) {
                        $stmt->bind_param('si', $status, $limit);
                        $stmt->execute();

                        if (method_exists($stmt, 'get_result')) {
                            $res = $stmt->get_result();
                            while ($row = $res->fetch_assoc()) { $latestJobs[] = $row; }
                        } else {
                            $stmt->store_result();
                            $stmt->bind_result($id, $title, $company, $category, $location, $job_type, $experience_level, $salary_min, $salary_max, $last_date, $created_at);
                            while ($stmt->fetch()) {
                                $latestJobs[] = compact('id','title','company','category','location','job_type','experience_level','salary_min','salary_max','last_date','created_at');
                            }
                        }
                        $stmt->close();
                    } else {
                        error_log('Prepare failed (latest jobs): ' . $conn->error);
                    }
                    $conn->close();
                } catch (Exception $e) {
                    error_log('DB error (latest jobs): ' . $e->getMessage());
                    $latestJobs = [];
                }

                if (count($latestJobs) === 0): ?>
                    <div class="col-12">
                        <div class="card border-0 rounded-soft p-4 text-center">
                            <h5 class="mb-2">New Opportunities Coming Soon</h5>
                            <p class="text-muted mb-3">Current openings will appear here as soon as new opportunities are available.</p>
                            <a href="jobs.php" class="btn btn-primary">Browse Jobs</a>
                        </div>
                    </div>
                <?php else:
                    foreach ($latestJobs as $job): ?>
                        <div class="col-12 col-md-6 col-lg-4">
                            <div class="card job-card h-100 border-0 rounded-soft p-3 reveal">
                                <div class="d-flex flex-column h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="mb-1"><a href="job-details.php?id=<?php echo (int)$job['id']; ?>"><?php echo htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8'); ?></a></h5>
                                        <span class="badge bg-soft text-primary rounded-pill small"><?php echo htmlspecialchars($job['job_type'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>

                                    <div class="text-muted small mb-2">
                                        <i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($job['location'] ?? '', ENT_QUOTES, 'UTF-8'); ?> • <?php echo htmlspecialchars($job['experience_level'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                    </div>

                                    <div class="text-muted small mb-2">
                                        <i class="bi bi-building me-1"></i><?php echo htmlspecialchars(!empty($job['company']) ? $job['company'] : 'Career Grow Infotech', ENT_QUOTES, 'UTF-8'); ?>
                                    </div>

                                    <?php if (!empty($job['category'])): ?>
                                        <div class="text-muted small mb-2">
                                            <i class="bi bi-grid me-1"></i><?php echo htmlspecialchars($job['category'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php
                                    $min = isset($job['salary_min']) ? (float)$job['salary_min'] : 0;
                                    $max = isset($job['salary_max']) ? (float)$job['salary_max'] : 0;
                                    if ($min > 0 && $max > 0): ?>
                                        <div class="mb-2">Salary: ₹<?php echo htmlspecialchars(number_format($min), ENT_QUOTES, 'UTF-8'); ?> - ₹<?php echo htmlspecialchars(number_format($max), ENT_QUOTES, 'UTF-8'); ?> / month</div>
                                    <?php elseif ($min > 0): ?>
                                        <div class="mb-2">Salary: ₹<?php echo htmlspecialchars(number_format($min), ENT_QUOTES, 'UTF-8'); ?> / month</div>
                                    <?php endif; ?>

                                    <?php if (!empty($job['last_date'])): ?>
                                        <div class="small text-muted mb-3">Apply by: <?php echo htmlspecialchars(date('d M Y', strtotime($job['last_date'])), ENT_QUOTES, 'UTF-8'); ?></div>
                                    <?php endif; ?>

                                    <div class="mt-auto text-end">
                                        <a href="job-details.php?id=<?php echo (int)$job['id']; ?>" class="btn btn-sm btn-outline-primary latest-job-view-details">View Details</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach;
                endif; ?>
            </div>
        </div>
    </section>

    <!-- Introduction / Trust Section -->
    <style>
        /* Home page: ensure every visible button's default background is #0d6efd
           Only affects buttons inside <main> on this page; excludes `.hero-cta-button`.
           This changes only the default background color and border-color so hover,
           size, spacing, radius and other behaviors remain unchanged. */
        main .btn:not(.hero-cta-button) {
            background-color: #0d6efd !important;
            border-color: #0d6efd !important;
            color: #fff !important;
        }

        .latest-jobs .job-card .latest-job-view-details,
        .latest-jobs .job-card .latest-job-view-details:hover,
        .latest-jobs .job-card .latest-job-view-details:focus,
        .latest-jobs .job-card .latest-job-view-details:active,
        .latest-jobs .job-card .latest-job-view-details:focus-visible {
            background-color: #0d6efd !important;
            border-color: #0d6efd !important;
            color: #fff !important;
            box-shadow: none !important;
            opacity: 1 !important;
        }

        /* Ensure the About section primary CTA matches hero CTA buttons exactly
           Scoped to .intro-trust on the Home page only. */
        .intro-trust .hero-cta-button {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            min-width: 142px;
            margin-right: .55rem;
            padding: .78rem 1.15rem;
            border-radius: .75rem;
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.5;
            letter-spacing: 0;
            border: 1px solid #0d6efd;
            background-color: #0d6efd !important;
            color: #fff !important;
            box-shadow: 0 12px 28px rgba(0, 92, 230, .32);
            text-decoration: none !important;
            white-space: nowrap;
            cursor: pointer;
            transition: transform .2s ease, box-shadow .2s ease, background-color .2s ease, border-color .2s ease;
        }
        .intro-trust .hero-cta-button:hover,
        .intro-trust .hero-cta-button:focus {
            transform: translateY(-2px);
            background-color: #075bd3 !important;
            border-color: #075bd3;
            box-shadow: 0 16px 32px rgba(0, 92, 230, .46);
            text-decoration: none !important;
        }
        .intro-trust .hero-cta-button:active {
            background-color: #064bac !important;
            border-color: #064bac;
            box-shadow: none;
            text-decoration: none !important;
        }
        .intro-trust .hero-cta-button:focus-visible {
            outline: 3px solid rgba(151, 204, 255, .92);
            outline-offset: 3px;
        }
        /* Highly specific rule for the About section CTA to prevent other selectors from overriding */
        .intro-trust .intro-content a.about-cta-button {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            min-width: 142px;
            margin-right: .55rem;
            padding: .78rem 1.15rem;
            height: auto;
            border-radius: .75rem;
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.5;
            letter-spacing: 0;
            border: 1px solid #0d6efd !important;
            background-color: #0d6efd !important;
            color: #fff !important;
            box-shadow: 0 12px 28px rgba(0, 92, 230, .32) !important;
            text-decoration: none !important;
            white-space: nowrap;
            cursor: pointer;
            transition: transform .2s ease, box-shadow .2s ease, background-color .2s ease, border-color .2s ease;
        }
        .intro-trust .intro-content a.about-cta-button:hover,
        .intro-trust .intro-content a.about-cta-button:focus {
            transform: translateY(-2px);
            background-color: #075bd3 !important;
            border-color: #075bd3 !important;
            box-shadow: 0 16px 32px rgba(0, 92, 230, .46) !important;
            text-decoration: none !important;
        }
        .intro-trust .intro-content a.about-cta-button:active {
            background-color: #064bac !important;
            border-color: #064bac !important;
            box-shadow: none !important;
            text-decoration: none !important;
        }
        .intro-trust .intro-content a.about-cta-button:focus-visible {
            outline: 3px solid rgba(151, 204, 255, .92);
            outline-offset: 3px;
        }
        @media (max-width: 767.98px) {
            .intro-trust .intro-content .d-flex {
                display: flex;
                flex-wrap: wrap;
                gap: .75rem;
                align-items: stretch;
            }
            .intro-trust .hero-cta-button,
            .intro-trust .intro-content a.about-cta-button,
            .intro-trust .intro-content .btn-outline-primary {
                min-width: 0;
                width: auto;
                max-width: 100%;
                white-space: normal;
                text-align: center;
                line-height: 1.35;
                padding: .8rem 1rem;
                flex: 1 1 180px;
            }
            .intro-trust .hero-cta-button,
            .intro-trust .intro-content a.about-cta-button {
                margin-right: 0;
            }
        }
    </style>
    <section class="intro-trust py-5">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <div class="intro-content reveal">
                        <p class="text-uppercase text-primary fw-semibold small mb-2">ABOUT CAREER GROW INFOTECH</p>
                        <h2 class="fw-bold mb-3">Connecting Talent With The Right Opportunities</h2>
                        <p class="text-muted mb-3">Career Grow Infotech Pvt. Ltd. is focused on helping job seekers discover meaningful career opportunities while supporting businesses in finding the right talent for their growing teams.</p>
                        <p class="text-muted mb-3">Our approach combines career guidance, recruitment support and a strong understanding of employer requirements to create better connections between professionals and organizations.</p>
                        <div class="d-flex gap-3 mt-3">
                            <a href="jobs.php" class="hero-cta-button about-cta-button">Explore Opportunities</a>
                            <a href="about.php" class="btn btn-outline-primary">Learn More About Us</a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="trust-card card rounded-soft border shadow-sm p-4 reveal">
                        <div class="d-flex align-items-center mb-3 gap-3">
                            <div class="trust-icon d-flex align-items-center justify-content-center" aria-hidden="true">
                                <i class="bi bi-briefcase-fill"></i>
                            </div>
                            <div>
                                <h5 class="mb-0 fw-semibold">Professional Recruitment Support</h5>
                                <p class="small text-muted mb-0">Candidate-focused career support and employer recruitment assistance.</p>
                            </div>
                        </div>

                        <div class="row g-2 mt-3">
                            <div class="col-12">
                                <div class="trust-feature d-flex gap-3 p-3 rounded-sm border align-items-start">
                                    <span class="trust-feature-icon" aria-hidden="true"><i class="bi bi-search"></i></span>
                                    <div>
                                        <h6 class="mb-1">Career Opportunities</h6>
                                        <p class="small text-muted mb-0">Discover roles aligned with your skills and goals.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="trust-feature d-flex gap-3 p-3 rounded-sm border align-items-start">
                                    <span class="trust-feature-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
                                    <div>
                                        <h6 class="mb-1">Recruitment Support</h6>
                                        <p class="small text-muted mb-0">Helping organizations connect with suitable professionals.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="trust-feature d-flex gap-3 p-3 rounded-sm border align-items-start">
                                    <span class="trust-feature-icon" aria-hidden="true"><i class="bi bi-person-workspace"></i></span>
                                    <div>
                                        <h6 class="mb-1">Professional Guidance</h6>
                                        <p class="small text-muted mb-0">A structured approach to career and recruitment needs.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="trust-feature d-flex gap-3 p-3 rounded-sm border align-items-start">
                                    <span class="trust-feature-icon" aria-hidden="true"><i class="bi bi-globe"></i></span>
                                    <div>
                                        <h6 class="mb-1">Growing Network</h6>
                                        <p class="small text-muted mb-0">Connecting candidates and employers across India.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 text-end">
                            <span class="brand-mark brand-mark-sm">
                                <img src="assets/images/logo.webp" alt="Career Grow Infotech logo" width="34" height="34" loading="lazy" style="opacity:0.9">
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script>
            (function(){
                // reveal on scroll with IntersectionObserver, respect reduced motion
                const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (reduce) { document.querySelectorAll('.reveal').forEach(el=> el.classList.add('show')); return; }
                const obs = new IntersectionObserver((entries, o)=>{
                    entries.forEach(e=>{
                        if (e.isIntersecting) {
                            e.target.classList.add('show');
                            o.unobserve(e.target);
                        }
                    });
                }, { threshold: 0.12 });
                document.querySelectorAll('.reveal').forEach(el=> obs.observe(el));
            })();
        </script>
    </section>

    <section class="why-choose-section py-5">
        <div class="container">
            <div class="text-center mb-5">
                <p class="text-uppercase text-primary fw-semibold mb-2">Why Choose Us</p>
                <h2 class="fw-bold mb-3">We make hiring and job search simple</h2>
            </div>

            <div class="row g-4">
                <div class="col-md-3">
                    <div class="card why-choose-card h-100 border-0 rounded-soft p-3">
                        <div class="card-body p-3 text-center">
                            <div class="why-choose-icon" aria-hidden="true"><i class="bi bi-award"></i></div>
                            <h5 class="mt-3 mb-2">Right Opportunities</h5>
                            <p class="text-muted small mb-0">Curated listings to match candidate skills and employer needs.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card why-choose-card h-100 border-0 rounded-soft p-3">
                        <div class="card-body p-3 text-center">
                            <div class="why-choose-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
                            <h5 class="mt-3 mb-2">Skilled Talent</h5>
                            <p class="text-muted small mb-0">Access to qualified candidates backed by clear profiles.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card why-choose-card h-100 border-0 rounded-soft p-3">
                        <div class="card-body p-3 text-center">
                            <div class="why-choose-icon" aria-hidden="true"><i class="bi bi-life-preserver"></i></div>
                            <h5 class="mt-3 mb-2">Candidate Support</h5>
                            <p class="text-muted small mb-0">Guidance for profile building and application tracking.</p>
                        </div>
                    </div>
                               </div>
                <div class="col-md-3">
                    <div class="card why-choose-card h-100 border-0 rounded-soft p-3">
                        <div class="card-body p-3 text-center">
                            <div class="why-choose-icon" aria-hidden="true"><i class="bi bi-graph-up"></i></div>
                            <h5 class="mt-3 mb-2">Career Growth</h5>
                            <p class="text-muted small mb-0">Opportunities that support long-term professional development.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Job Seeker + Employer CTA -->
    <section class="cta-dual-section py-5">
        <div class="container">
            <div class="text-center mb-4">
                <p class="text-uppercase text-primary fw-semibold mb-2">GET STARTED</p>
                <h2 class="fw-bold mb-2">Ready for Your Next Opportunity?</h2>
                <p class="text-muted mb-0">Whether you are looking for your next career opportunity or searching for the right talent, Career Grow Infotech is here to help.</p>
            </div>

            <div class="row g-3 mt-4 justify-content-center">
                <div class="col-lg-10">
                    <div class="cta-panel card h-100 rounded-soft p-4 reveal" data-index="0">
                        <div class="d-flex align-items-start gap-3 h-100">
                            <div class="cta-icon me-2 d-flex align-items-center justify-content-center" aria-hidden="true">
                                <i class="bi bi-person-badge"></i>
                            </div>
                            <div class="flex-fill">
                                <div class="small text-uppercase text-muted">FOR JOB SEEKERS</div>
                                <h4 class="fw-bold mb-2">Find Your Next Career Opportunity</h4>
                                <p class="text-muted">Explore available opportunities, discover roles that match your skills and take the next step in your professional journey.</p>
                                <div class="mt-3">
                                    <a href="jobs.php" class="btn btn-primary me-2">Explore Jobs</a>
                                    <a href="register.php" class="btn btn-outline-primary">Create Your Profile</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        <script>
            // reveal panels with small stagger; respect reduced motion
            (function(){
                const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const panels = Array.from(document.querySelectorAll('.cta-dual-section .reveal'));
                if (reduce) { panels.forEach(p=> p.classList.add('show')); return; }
                panels.forEach((p,i)=> setTimeout(()=> p.classList.add('show'), i * 120));
            })();
        </script>
    </section>

    <!-- Recruitment Services -->
    <section class="recruitment-services py-5">
        <div class="container">
            <div class="text-center mb-4">
                <p class="text-uppercase text-primary fw-semibold mb-2">OUR RECRUITMENT SERVICES</p>
                <h2 class="fw-bold mb-2">Recruitment Support Built Around Your Hiring Needs</h2>
                <p class="text-muted mb-0">From understanding hiring requirements to connecting organizations with suitable professionals, our recruitment approach is focused on creating better talent connections.</p>
            </div>

            <div class="row g-4 mt-3">
                <div class="col-md-6 col-lg-4">
                    <div class="card service-card h-100 p-3 reveal" data-index="0">
                        <div class="d-flex gap-3">
                            <div class="service-icon bg-soft rounded d-flex align-items-center justify-content-center">
                                <i class="bi bi-people-fill text-primary" aria-hidden="true" style="font-size:1.25rem"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Recruitment Assistance</h5>
                                <p class="small text-muted mb-2">Support organizations in identifying and connecting with professionals for their hiring requirements.</p>
                                <a href="contact.php" class="small fw-semibold text-primary">Get in Touch <i class="bi bi-arrow-right ms-1"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="card service-card h-100 p-3 reveal" data-index="1">
                        <div class="d-flex gap-3">
                            <div class="service-icon bg-soft rounded d-flex align-items-center justify-content-center">
                                <i class="bi bi-search text-primary" aria-hidden="true" style="font-size:1.25rem"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Talent Sourcing</h5>
                                <p class="small text-muted mb-2">Help identify potential candidates based on relevant skills, experience and role requirements.</p>
                                <a href="contact.php" class="small fw-semibold text-primary">Get in Touch <i class="bi bi-arrow-right ms-1"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="card service-card h-100 p-3 reveal" data-index="2">
                        <div class="d-flex gap-3">
                            <div class="service-icon bg-soft rounded d-flex align-items-center justify-content-center">
                                <i class="bi bi-card-checklist text-primary" aria-hidden="true" style="font-size:1.25rem"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Candidate Screening</h5>
                                <p class="small text-muted mb-2">Review candidate profiles against relevant requirements to support a more focused recruitment process.</p>
                                <a href="contact.php" class="small fw-semibold text-primary">Get in Touch <i class="bi bi-arrow-right ms-1"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="card service-card h-100 p-3 reveal" data-index="3">
                        <div class="d-flex gap-3">
                            <div class="service-icon bg-soft rounded d-flex align-items-center justify-content-center">
                                <i class="bi bi-tools text-primary" aria-hidden="true" style="font-size:1.25rem"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Skill-Based Matching</h5>
                                <p class="small text-muted mb-2">Connect candidate capabilities and experience with suitable professional opportunities.</p>
                                <a href="contact.php" class="small fw-semibold text-primary">Get in Touch <i class="bi bi-arrow-right ms-1"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="card service-card h-100 p-3 reveal" data-index="4">
                        <div class="d-flex gap-3">
                            <div class="service-icon bg-soft rounded d-flex align-items-center justify-content-center">
                                <i class="bi bi-people text-primary" aria-hidden="true" style="font-size:1.25rem"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Hiring Support</h5>
                                <p class="small text-muted mb-2">Provide structured recruitment support throughout the candidate and employer interaction process.</p>
                                <a href="contact.php" class="small fw-semibold text-primary">Get in Touch <i class="bi bi-arrow-right ms-1"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="card service-card h-100 p-3 reveal" data-index="5">
                        <div class="d-flex gap-3">
                            <div class="service-icon bg-soft rounded d-flex align-items-center justify-content-center">
                                <i class="bi bi-people-fill text-primary" aria-hidden="true" style="font-size:1.25rem"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Workforce Requirements</h5>
                                <p class="small text-muted mb-2">Understand organizational hiring needs and support the search for suitable professionals.</p>
                                <a href="contact.php" class="small fw-semibold text-primary">Get in Touch <i class="bi bi-arrow-right ms-1"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            // reveal services with stagger; respect reduced motion
            (function(){
                const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const cards = Array.from(document.querySelectorAll('.recruitment-services .reveal'));
                if (reduce) { cards.forEach(c=> c.classList.add('show')); return; }
                const obs = new IntersectionObserver((entries, o)=>{
                    entries.forEach(entry=>{
                        if (entry.isIntersecting) {
                            const idx = parseInt(entry.target.getAttribute('data-index')||0,10);
                            setTimeout(()=> entry.target.classList.add('show'), idx * 80);
                            o.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12 });
                cards.forEach(c=> obs.observe(c));
            })();
        </script>
    </section>

    <!-- Career Growth -->
    <section class="career-growth py-5">
        <div class="container">
            <div class="career-growth-shell">
                <div class="career-growth-heading text-center">
                    <p class="text-uppercase text-primary fw-semibold small mb-2">BUILD YOUR CAREER</p>
                    <h2 class="fw-bold mb-2">Take the Next Step in Your Career</h2>
                    <p class="text-muted mb-0">Your skills, experience and goals can open the door to new opportunities.</p>
                </div>

                <div class="row g-4 align-items-center">
                <div class="col-lg-5">
                    <div class="career-growth-visual reveal" data-index="0">
                        <div class="career-growth-media">
                            <img src="assets/images/hero4.jpg" alt="Job application on a typewriter" class="career-growth-image career-growth-hero4">
                            <div class="career-growth-kicker">BUILD YOUR CAREER</div>
                            <div class="career-growth-media-label"><i class="bi bi-stars" aria-hidden="true"></i> Your next move starts here</div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="career-heading reveal" data-index="1">
                    </div>

                    <div class="career-points mt-4">
                        <div class="career-point d-flex align-items-start gap-3 p-3 rounded-soft reveal" data-index="2">
                            <div class="career-point-icon d-flex align-items-center justify-content-center">
                                <i class="bi bi-lightbulb" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Discover Your Strengths</h5>
                                <p class="small text-muted mb-0">Understand your skills, qualifications and experience to identify suitable career directions.</p>
                            </div>
                        </div>

                        <div class="career-point d-flex align-items-start gap-3 p-3 rounded-soft reveal" data-index="3">
                            <div class="career-point-icon d-flex align-items-center justify-content-center">
                                <i class="bi bi-search-heart" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Explore Relevant Roles</h5>
                                <p class="small text-muted mb-0">Search opportunities based on your preferred role, location, experience and career interests.</p>
                            </div>
                        </div>

                        <div class="career-point d-flex align-items-start gap-3 p-3 rounded-soft reveal" data-index="4">
                            <div class="career-point-icon d-flex align-items-center justify-content-center">
                                <i class="bi bi-person-check" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Keep Your Profile Updated</h5>
                                <p class="small text-muted mb-0">Maintain accurate professional information so your profile represents your current capabilities.</p>
                            </div>
                        </div>

                        <div class="career-point d-flex align-items-start gap-3 p-3 rounded-soft reveal" data-index="5">
                            <div class="career-point-icon d-flex align-items-center justify-content-center">
                                <i class="bi bi-arrow-up-right-circle" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">Keep Growing</h5>
                                <p class="small text-muted mb-0">Continue developing your skills and exploring opportunities that support your long-term career goals.</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex flex-wrap gap-3">
                        <a href="jobs.php" class="btn btn-primary">Explore Jobs</a>
                        <a href="register.php" class="btn btn-outline-primary">Create Your Profile</a>
                    </div>
                </div>
            </div>
            </div>
        </div>

        <script>
            (function(){
                const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const items = Array.from(document.querySelectorAll('.career-growth .reveal'));
                if (reduce) { items.forEach(el => el.classList.add('show')); return; }
                const obs = new IntersectionObserver((entries, observer) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            const idx = parseInt(entry.target.getAttribute('data-index') || '0', 10);
                            setTimeout(() => entry.target.classList.add('show'), idx * 80);
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12 });
                items.forEach(el => obs.observe(el));
            })();
        </script>
    </section>

    <!-- Testimonials Section -->
    <?php
    $publishedTestimonials = [];
    try {
        require_once __DIR__ . '/includes/db.php';
        $testimonialDb = getDbConnection();
        $publishedStatus = 'published';
        $testimonialStmt = $testimonialDb->prepare("SELECT id, candidate_name, candidate_photo, designation, company_name, rating, feedback, display_order FROM testimonials WHERE status = ? ORDER BY display_order ASC, created_at DESC, id DESC");
        if ($testimonialStmt) {
            $testimonialStmt->bind_param('s', $publishedStatus);
            $testimonialStmt->execute();
            $testimonialResult = $testimonialStmt->get_result();
            while ($testimonial = $testimonialResult->fetch_assoc()) {
                $publishedTestimonials[] = $testimonial;
            }
            $testimonialStmt->close();
        }
        $testimonialDb->close();
    } catch (Throwable $testimonialError) {
        error_log('DB error (published testimonials): ' . $testimonialError->getMessage());
        $publishedTestimonials = [];
    }
    ?>

    <?php if (!empty($publishedTestimonials)): ?>
        <link rel="stylesheet" href="assets/css/testimonials.css">
        <section class="testimonial-section py-5" aria-labelledby="testimonialHeading">
            <div class="container">
                <div class="text-center testimonial-heading mb-4">
                    <p class="text-uppercase text-primary fw-semibold mb-2">CANDIDATE STORIES</p>
                    <h2 id="testimonialHeading" class="fw-bold mb-2">Success Stories That Inspire</h2>
                    <p class="text-muted mb-0">Hear from professionals who moved forward with Career Grow Infotech.</p>
                </div>

                <div class="testimonial-slider" id="testimonialSlider">
                    <div class="testimonial-viewport">
                        <div class="testimonial-track" role="region" aria-label="Published testimonials">
                            <?php foreach ($publishedTestimonials as $index => $testimonial):
                                $candidateName = (string)$testimonial['candidate_name'];
                                $photo = trim((string)($testimonial['candidate_photo'] ?? ''));
                                $safeFilename = $photo !== '' ? basename($photo) : '';
                                $photoPath = '';
                                if ($safeFilename !== '' && $safeFilename === $photo) {
                                    $candidatePhotoFile = __DIR__ . '/uploads/testimonials/' . $safeFilename;
                                    if (is_file($candidatePhotoFile)) {
                                        $photoPath = 'uploads/testimonials/' . rawurlencode($safeFilename);
                                    }
                                }
                                $initial = function_exists('mb_substr') ? mb_substr($candidateName, 0, 1, 'UTF-8') : substr($candidateName, 0, 1);
                                $initial = function_exists('mb_strtoupper') ? mb_strtoupper((string)$initial, 'UTF-8') : strtoupper((string)$initial);
                                $designation = trim((string)($testimonial['designation'] ?? ''));
                                $company = trim((string)($testimonial['company_name'] ?? ''));
                                $rating = max(0, min(5, (int)$testimonial['rating']));
                                $feedback = htmlspecialchars((string)$testimonial['feedback'], ENT_QUOTES, 'UTF-8');
                                $feedback = preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $feedback);
                            ?>
                                <article class="testimonial-card <?php echo $index === 0 ? 'active' : ''; ?>" data-slide="<?php echo $index; ?>" aria-hidden="<?php echo $index === 0 ? 'false' : 'true'; ?>">
                                    <?php if ($photoPath !== ''): ?>
                                        <img class="testimonial-photo" src="<?php echo htmlspecialchars($photoPath, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($candidateName, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                                    <?php else: ?>
                                        <span class="testimonial-photo-fallback" aria-hidden="true"><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php endif; ?>
                                    <div class="testimonial-stars" aria-label="<?php echo $rating; ?> out of 5 stars">
                                        <?php for ($star = 1; $star <= 5; $star++): ?>
                                            <i class="bi <?php echo $star <= $rating ? 'bi-star-fill' : 'bi-star'; ?>" aria-hidden="true"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <blockquote class="testimonial-feedback mb-0"><?php echo $feedback; ?></blockquote>
                                    <h3 class="testimonial-name"><?php echo htmlspecialchars($candidateName, ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <?php if ($designation !== '' || $company !== ''): ?>
                                        <div class="testimonial-role"><?php echo htmlspecialchars($designation, ENT_QUOTES, 'UTF-8'); ?><?php if ($designation !== '' && $company !== ''): ?> · <?php endif; ?><?php echo htmlspecialchars($company, ENT_QUOTES, 'UTF-8'); ?></div>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <button type="button" class="testimonial-arrow testimonial-prev" aria-label="Previous testimonial"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                    <button type="button" class="testimonial-arrow testimonial-next" aria-label="Next testimonial"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>

                    <div class="testimonial-dots" aria-label="Testimonial pagination">
                        <?php foreach ($publishedTestimonials as $index => $testimonial): ?>
                            <button type="button" class="testimonial-dot <?php echo $index === 0 ? 'active' : ''; ?>" data-dot="<?php echo $index; ?>" aria-label="Show testimonial <?php echo $index + 1; ?>" aria-current="<?php echo $index === 0 ? 'true' : 'false'; ?>"></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <script src="assets/js/testimonials.js"></script>
        </section>
    <?php endif; ?>

    <section class="final-cta-section py-5">
        <div class="container">
            <div class="final-cta-card card border-0 reveal text-center" data-index="0">
                <div class="final-cta-inner">
                    <p class="text-uppercase text-primary fw-semibold mb-3">START YOUR NEXT CHAPTER</p>
                    <h2 class="fw-bold mb-3">Your Next Opportunity Starts With the Right Step</h2>
                    <p class="final-cta-copy mx-auto mb-4">Explore career opportunities, build your professional profile or connect with us for recruitment support.</p>

                    <div class="d-flex flex-column flex-sm-row justify-content-center align-items-center gap-3">
                        <a href="jobs.php" class="btn btn-primary btn-lg final-cta-primary">Explore Jobs</a>
                        <a href="contact.php" class="btn btn-outline-primary btn-lg final-cta-secondary">Contact Us</a>
                    </div>

                    <p class="final-cta-note mt-4 mb-0">Career opportunities for professionals. Recruitment support for organizations.</p>
                </div>
            </div>
        </div>

        <script>
            (function(){
                const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const items = Array.from(document.querySelectorAll('.final-cta-section .reveal'));
                if (reduce) { items.forEach(el => el.classList.add('show')); return; }
                const obs = new IntersectionObserver((entries, observer) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            const idx = parseInt(entry.target.getAttribute('data-index') || '0', 10);
                            setTimeout(() => entry.target.classList.add('show'), idx * 80);
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12 });
                items.forEach(el => obs.observe(el));
            })();
        </script>
    </section>

    <!-- Locations -->
    <section class="locations-section py-4">
        <div class="container">
            <div class="text-center mb-3">
                <p class="text-uppercase text-primary fw-semibold mb-2">OUR LOCATIONS</p>
                <h2 class="fw-bold mb-2">Visit Our Office</h2>
            </div>

            <div class="row g-3 mt-2 office-locations">
                <?php foreach ($officeLocations as $officeIndex => $officeLocation): ?>
                <?php $officeMapUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($officeLocation['address']); ?>
                <div class="col-12 col-lg-6">
                    <div class="location-card office-location-card card h-100 p-3 p-md-4 reveal" data-index="<?php echo (int)$officeIndex; ?>">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="location-icon d-flex align-items-center justify-content-center">
                                <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h4 class="mb-1"><?php echo htmlspecialchars($officeLocation['city'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                <p class="small text-muted mb-0"><?php echo htmlspecialchars($officeLocation['label'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </div>
                        <p class="text-muted mb-2"><?php echo htmlspecialchars($officeLocation['address'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <a class="fw-semibold text-decoration-none mt-auto" href="<?php echo htmlspecialchars($officeMapUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">
                            Open in Google Maps <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="contact-strip card rounded-soft border shadow-sm mt-3 p-3 reveal" data-index="1">
                <div class="row g-3 align-items-center text-center text-md-start">
                    <div class="col-md-4">
                        <div class="contact-strip-item d-flex align-items-center justify-content-center justify-content-md-start gap-3">
                            <span class="contact-strip-icon" aria-hidden="true"><i class="bi bi-telephone-fill"></i></span>
                            <div>
                                <span class="contact-strip-label">Call us</span>
                                <a href="tel:9850340340" class="contact-strip-link">+91 98503 40340</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <a href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=info%40careergrowinfotech.com" target="_blank" rel="noopener noreferrer" class="contact-strip-item d-flex align-items-center justify-content-center justify-content-md-start gap-3 text-decoration-none" aria-label="Compose an email to info@careergrowinfotech.com">
                            <span class="contact-strip-icon" aria-hidden="true"><i class="bi bi-envelope-fill"></i></span>
                            <div>
                                <span class="contact-strip-label">Email us</span>
                                <span class="contact-strip-link">info@careergrowinfotech.com</span>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 text-center text-md-end">
                        <div class="contact-strip-actions d-flex justify-content-center justify-content-md-end gap-2 flex-wrap">
                            <a href="contact.php" class="btn btn-primary btn-sm">Contact Us</a>
                            <a href="jobs.php" class="btn btn-outline-primary btn-sm">Explore Jobs</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            (function(){
                const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const items = Array.from(document.querySelectorAll('.locations-section .reveal'));
                if (reduce) { items.forEach(el => el.classList.add('show')); return; }
                const obs = new IntersectionObserver((entries, observer) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            const idx = parseInt(entry.target.getAttribute('data-index') || '0', 10);
                            setTimeout(() => entry.target.classList.add('show'), idx * 80);
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12 });
                items.forEach(el => obs.observe(el));
            })();
        </script>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
