@extends('layouts.master')
@section('title', 'Helping Global Businesses Enter & Grow Across Africa')
@section('defer_jquery', '1')
@section('meta')
    {{-- LCP Preloads: Primary hero responsive WebP images & critical above-the-fold WOFF2 fonts --}}
    @if(!empty($images[0]))
        @php $heroImg1 = pathinfo($images[0], PATHINFO_FILENAME); @endphp
        <link rel="preload" as="image" type="image/webp" fetchpriority="high"
            imagesrcset="{{ asset('images/hero-webp/' . $heroImg1 . '-240.webp') }} 240w, {{ asset('images/hero-webp/' . $heroImg1 . '.webp') }} 460w"
            imagesizes="(max-width: 580px) 190px, 227px">
    @endif
    @if(!empty($images2[0]))
        @php $heroImg2 = pathinfo($images2[0], PATHINFO_FILENAME); @endphp
        <link rel="preload" as="image" type="image/webp" fetchpriority="high"
            imagesrcset="{{ asset('images/hero-webp/' . $heroImg2 . '-240.webp') }} 240w, {{ asset('images/hero-webp/' . $heroImg2 . '.webp') }} 460w"
            imagesizes="(max-width: 580px) 190px, 227px">
    @endif
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('fonts/gt-walsheim-pro/GTWalsheimPro-CondensedRegular.woff2') }}">
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('fonts/ivyora-text/IvyOraText-BoldItalic.woff2') }}">

    <meta name="description"
        content="P23 Africa helps global businesses understand African markets, validate opportunities, acquire customers and partners, and build sustainable commercial growth.">
    <meta name="keywords"
        content="market entry Africa, African business expansion, commercial solutions Africa, business consulting Africa, distributor development Africa, outbound sales demand testing, Nigeria Ghana Kenya South Africa business expansion, P23 Africa">
    <meta name="author" content="Nurudeen O. Daniju">
    <meta name="generator" content="Helping Global Businesses Enter & Grow Across Africa">
    <link rel="canonical" href="{{ url()->current() }}">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="Helping Global Businesses Enter & Grow Across Africa">
    <meta property="og:description"
        content="We help you understand African markets, validate opportunities, acquire customers and partners, and establish the foundations for sustainable growth.">
    <meta property="og:image" content="https://p23africa.com/images/homepage-thumbnail-og.png">

    <!-- Twitter Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ url()->current() }}">
    <meta name="twitter:title" content="Helping Global Businesses Enter & Grow Across Africa">
    <meta name="twitter:description"
        content="We help you understand African markets, validate opportunities, acquire customers and partners, and establish the foundations for sustainable growth.">
    <meta name="twitter:image" content="https://p23africa.com/images/homepage-thumbnail-og.png">

    <!-- Structured Data (JSON-LD) for Google Sitelinks & Core Services -->
    <script type="application/ld+json">
    {!! json_encode([
      '@context' => 'https://schema.org',
      '@graph' => [
        [
          '@type' => 'WebSite',
          '@id' => 'https://p23africa.com/#website',
          'url' => 'https://p23africa.com',
          'name' => 'P23 Africa',
          'description' => 'Helping Global Businesses Enter & Grow Across Africa'
        ],
        [
          '@type' => 'Organization',
          '@id' => 'https://p23africa.com/#organization',
          'name' => 'P23 Africa',
          'url' => 'https://p23africa.com',
          'logo' => 'https://p23africa.com/images/p23-logo-black.svg',
          'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name' => 'Core Commercial Services',
            'itemListElement' => [
              [
                '@type' => 'Service',
                'name' => 'Market Entry',
                'url' => route('services.market-entry'),
                'description' => 'Evaluate real market demand and commercial opportunity across African markets before committing capital.'
              ],
              [
                '@type' => 'Service',
                'name' => 'Market Demand Testing',
                'url' => route('services.market-demand-testing'),
                'description' => 'Test real buyer interest with prospective customers in Africa. Validate commercial pipeline before expanding.'
              ]
            ]
          ]
        ],
        [
          '@type' => 'SiteNavigationElement',
          '@id' => 'https://p23africa.com/#navigation',
          'name' => [
            'Market Entry',
            'Market Demand Testing',
            'Services',
            'About Us',
            'Resource Hub',
            'Contact Us'
          ],
          'url' => [
            route('services.market-entry'),
            route('services.market-demand-testing'),
            url('services'),
            url('about'),
            route('resource-hub'),
            url('contact')
          ]
        ]
      ]
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>
@endsection

<style>

 
    /* Resource Report PDF */
    .pdf-popup {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.8);
        z-index: 1000;
        padding: 20px;
    }

    .pdf-popup-content {
        background: white;
        width: 100%;
        max-width: 1000px;
        height: 90vh;
        margin: 20px auto;
        position: relative;
        border-radius: 8px;
        padding: 20px;
    }

    .pdf-viewer {
        width: 100%;
        height: calc(100% - 50px);
        border: none;
    }

    .close-popup {
        position: absolute;
        right: 20px;
        top: 10px;
        font-size: 24px;
        cursor: pointer;
        color: #333;
    }

    .download-btn {
        display: inline-block;
        padding: 8px 16px;
        background: #28a745;
        color: white;
        text-decoration: none;
        border-radius: 4px;
        margin-bottom: 10px;
    }

    .download-btn:hover {
        background: #218838;
        color: white;
    }

    .hero-text a {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        margin-top: 15px;
        padding: 15px 28px !important;
        border-radius: 12px;
        background-color: #0D4036;
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.85);
        font-family: 'GT Walsheim Con', var(--font-sans), sans-serif;
        font-size: clamp(15px, 1.25vw, 17.5px) !important;
        font-weight: 500;
        line-height: 1.25;
        width: 100% !important;
        max-width: 330px !important;
        min-width: 260px;
        box-sizing: border-box;
        text-decoration: none;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        gap: 16px;
    }

    .hero-text a:hover {
        background-color: #ffffff !important;
        color: #003c32 !important;
        border-color: #ffffff;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.22);
        transform: translateY(-2px);
    }

    .hero-text a .hero-btn-arrow {
        flex-shrink: 0;
        font-size: 18px;
        line-height: 1;
        transition: transform 0.3s ease;
    }

    .hero-text a:hover .hero-btn-arrow {
        transform: translateX(4px);
    }

    #highlight a {
        padding: 15px 40px;
        /* height: 64px;
        width: 351px; */
        border-radius: 10px;
        background-color: #0D4036;
        
        text-align: center;
        color: #fff;
        border: 1px solid #fff;
        font-size: 13px;
        cursor: pointer;
        text-decoration: none;
        transition: 500ms;
        font-family: "GT Walsheim Con";
        font-weight: 400;
        /* width: 45%; */
    }

    #highlight .book {
        margin-top: 58px;
        z-index: 999 !important;
        position: relative;
    }

    #highlight a:hover {
        background-color: #fff;
        color: #003c32;
    }

    @media (max-width: 991px) {
        .hero-text a {
            max-width: 320px !important;
            padding: 14px 24px !important;
            font-size: 16px !important;
            margin-top: 10px;
        }
    }

    @media screen and (max-width: 580px) {
        .hero-text a {
            margin-top: 8px !important;
            padding: 13px 20px !important;
            border-radius: 10px;
            font-size: 15px !important;
            width: 100% !important;
            max-width: 320px !important;
            min-width: 0 !important;
        }

        #how_we_help {
            margin-bottom: 0rem !important;
        }
        .hero.content-section a {
            font-size: 15px;
        }
    }

    @media screen and (max-width: 380px) {
        .hero-text a {
            padding: 12px 14px !important;
            font-size: 13.5px !important;
            gap: 8px;
        }
    }


        /* #how_we_help .service-card {
            padding-right: 90px !important;
        } */
    }


    .network-section {
        position: relative;
        width: 100%;
        background-image: url(../img/network-effect-bg.png);
        background-repeat: no-repeat;
        background-size: cover;
        background-position: center;
        /* background-color: #0B1727;
        background-blend-mode: soft-light; */
        overflow: hidden;
        margin-bottom: 90px;
    }



    .network-container {
        position: relative;
        z-index: 2;
        max-width: 1200px;
        margin: 0 auto;
        padding: 5rem 0rem;

    }

    .network-header {
        text-align: center;
        margin-bottom: 3rem;
        color: white;

    }

    .network-body {
        display: flex;
        flex-direction: column;
    }


    .network-header p {

        font-size: 1.3rem;
        letter-spacing: 0.9px;
        line-height: 0.8;
         font-family: 'GT Walsheim Trial Cn Th';


        /* font-weight: 100; */


    }

    .network-header h2 {
        line-height: 0.2;
        font-size: 1.3rem;
        letter-spacing: 0.8px;

        font-family: "GT Walsheim ProCB";


    }


    .network-content {
        display: flex;
        text-align: center;
        align-items: center;
        justify-content: center;

        flex-direction: column;
        gap: 30px;
        color: #fff;
    }



    .network-content .network-content-bottom h3.content-title {
        font-family: "GT Walsheim ProCB";
        font-size: 30px;
    }

    .network-content .network-content-bottom p.content-desc {
        font-family: "GT Walsheim Trial Cn Lt";
        padding: 0rem 3.4rem;
        letter-spacing: 0.5px;
        font-weight: 100;
        font-size: 17px;
    }


    .network-content .network-content-bottom .cta-button {
        display: inline-flex;
        align-items: center;
        gap: 1rem;
        background-color: #27e6a7;
        color: #04201a;
        padding: 0.7rem 2.7rem;
        border-radius: 10px;
        text-decoration: none;
        font-family: "GT Walsheim Trial Cn Lt";

        font-weight: 400;
        font-size: 1rem;
        letter-spacing: 0.9px;
        margin-top: 1.4rem;
        transition: background-color .7s;



    }

    .network-content .network-content-bottom .cta-button:hover {

        background-color: #fff;




    }

    .network-content .network-content-bottom .cta-button img {
        width: 15px;
    }

    .network-content .network-content-top p {
        display: flex;
        flex-direction: column;
        gap: 0px;
        /* letter-spacing: 1.5px */
    }

    .network-content .network-content-top p span {

        /* letter-spacing: 1px; */
        line-height: 1;
        font-size: 1.3rem;
    }

    .network-content .network-content-top p.match-text {
        margin-top: 3rem;
        /* margin-bottom: 3rem; */
        color: #27E6A7;
        font-family: "Montserrat", sans-serif;
        font-weight: bold;

    }

    /* Cards */
    .network-cards {
        display: flex;
        justify-content: center;
        margin-bottom: 1.4rem;

    }

    .card-wrapper {
        position: relative;
        overflow: visible;
      
        overflow: hidden;

        /* height: 300px; */

    }

        .card-wrapper img {
     
        overflow: visible;
        max-width: 100%;
        object-fit: cover;
    }


    .card-wrapper.left-card-image {
        left: 30px;
        top: 70px;
        /* border:  1px solid red; */

    }

    .card-wrapper.right-card-image {
        right: 30px;
        top: -10px;
    }

    .card-wrapper.right-card-image img.desktop {
        display: none
    }



    /* Prevent flicker */
    .left-card-image,
    .right-card-image,
    .network-content-top {
        opacity: 0;
        will-change: transform, opacity;
    }

    /* Optional smoother motion */
    .network-content {
        overflow: hidden;
    }


    @media (min-width: 992px) {

   
         .network-container {
     
        padding-bottom: 0rem;

    }
        .network-body {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }

        .network-content {
            text-align: left;
            align-items: start;
            justify-content: center;

            flex-direction: column-reverse;
            gap: 0px;

            width: 500px;

        }


        .network-header p {

            font-size: 3.6rem;
            letter-spacing: 1.3px;
            line-height: 1.4;


            font-weight: 100;


        }

        .network-header h2 {
            line-height: 0.2;
            font-size: 3.6rem;



        }

        .network-content {
            transform: translate(-30px, 0px);
        }

        .network-content .network-content-bottom p.content-desc {
            padding: 0rem;

            font-size: 19px;
            line-height: 1.3;
            letter-spacing: 0.9px;
            width: 380px;
        }

        .network-cards {
            width: 700px;
            height: 600px;
            margin: 1rem 0rem;
            transform: translate(-30px, -15px);
            overflow: hidden;
            padding-left: 100px;
            padding-top: 20px;
      



        }

        .card-wrapper {
            position: relative;
            overflow: visible;
                   width: 600px;
        height: 600px;

        }

        .card-wrapper img {
            /* width: 100%;
            max-width: 100%; */
             object-fit: cover;
          width: 100%;
            /* height: 430px; */
        }

        .card-wrapper.left-card-image {
            left: 95px;
            top: 145px;

        }

        .card-wrapper.right-card-image {
            right: 20px;
            top: -20px;
        }

        .card-wrapper.right-card-image img.desktop {
            display: block;
        }

        .card-wrapper.right-card-image img.mobile {
            display: none;
        }

        .network-section{
            margin-bottom: 0px;
        }


        .network-content .network-content-bottom {
            margin-top: 6rem;
        }

        .network-content .network-content-bottom .cta-button {
            font-size: 20px;
        }

        .network-content .network-content-top {
            margin-top: 1rem;
        }

        .network-content .network-content-top p {
            margin-top: 1.5rem;
            margin-bottom: 0rem;



        }

        .network-content .network-content-top p span {
            font-size: 1.8rem;
        }

           .network-content .network-content-top p.match-text {
        margin-top: 1.6rem;
    

    }


    #highlight a{
        font-size: 17px;
        padding: 17px 43px;

    }

    .who-we-are h2{
        font-size: 42px !important;
        margin-bottom: 13.2px !important;
    }

    .who-we-are p{
        line-height: 29px !important;
        font-size: 18px !important;
        max-width: 520px !important;
      
    }


    }

    /* ========================================================
       NEW SECTIONS: CAPABILITIES, APPROACH, SECTORS, WHY P23, CTA
       ======================================================== */

    /* 1. Core Capabilities */
    .capabilities-grid {
        margin-bottom: 2rem;
    }
    .capability-card {
        background-color: #ffffff;
        border: 1px solid rgba(13, 64, 54, 0.1);
        border-radius: 16px;
        padding: 2.2rem 2rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        position: relative;
        overflow: hidden;
    }
    .capability-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        background: transparent;
        transition: background 0.3s ease;
    }
    .capability-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 36px rgba(13, 64, 54, 0.1);
        border-color: rgba(39, 230, 167, 0.4);
    }
    .capability-card:hover::before {
        background: #27E6A7;
    }
    .capability-card.featured-card {
        background: #003c32;
        color: #ffffff;
        border-color: #003c32;
    }
    .capability-card.featured-card .capability-title {
        color: #ffffff;
    }
    .capability-card.featured-card .capability-desc {
        color: #d0eee9;
    }
    .capability-card.featured-card .capability-link {
        color: #27E6A7;
    }
    .capability-icon {
        width: 54px;
        height: 54px;
        border-radius: 12px;
        background: rgba(39, 230, 167, 0.15);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1.5rem;
    }
    .capability-card.featured-card .capability-icon {
        background: rgba(255, 255, 255, 0.12);
    }
    .capability-icon img {
        width: 28px;
        height: 28px;
        object-fit: contain;
    }
    .capability-icon i {
        font-size: 24px;
        color: #0d4036;
    }
    .capability-card.featured-card .capability-icon i {
        color: #27E6A7;
    }
    .capability-title {
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #0d4036;
        margin-bottom: 0.8rem;
    }
    .capability-desc {
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: 17px;
        line-height: 1.55;
        color: #556461;
        margin-bottom: 1.4rem;
        flex-grow: 1;
    }
    .capability-link {
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 15px;
        font-weight: 600;
        color: #0d4036;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: gap 0.25s ease;
    }
    .capability-link:hover {
        gap: 12px;
        color: #27E6A7;
    }
    .capability-tags {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 5px 8px;
        margin: 1.1rem 0 1.5rem 0;
        padding-top: 1rem;
        border-top: 1px solid rgba(13, 64, 54, 0.08);
    }
    .capability-tags .tag-item {
        font-family: "GT Walsheim Trial Cn Rg", "Montserrat", sans-serif;
        font-size: 13.5px;
        font-weight: 500;
        color: #485c57;
        line-height: 1.35;
    }
    .capability-tags .tag-dot {
        color: #27E6A7;
        font-weight: 700;
        font-size: 13px;
        user-select: none;
    }
    .capability-card.featured-card .capability-tags {
        border-top-color: rgba(255, 255, 255, 0.15);
    }
    .capability-card.featured-card .capability-tags .tag-item {
        color: #c9e8e1;
    }
    .capability-card.featured-card .capability-tags .tag-dot {
        color: #27E6A7;
    }

    /* 2. Approach Section */
    .approach-section {
        padding: 6rem 0;
        background-color: #f7faf9;
        border-top: 1px solid #e7ecea;
        border-bottom: 1px solid #e7ecea;
    }
    .section-eyebrow {
        display: inline-block;
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        color: #0d4036;
        background: rgba(39, 230, 167, 0.2);
        padding: 5px 14px;
        border-radius: 20px;
        margin-bottom: 1rem;
    }
    .approach-header h2 {
        font-family: "Montserrat", sans-serif;
        font-size: 40px;
        font-weight: 700;
        color: #101e1a;
        margin-bottom: 0.5rem;
    }
    .approach-subline {
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 22px;
        color: #0d4036;
        font-weight: 600;
        margin-bottom: 2rem;
    }
    .approach-callout {
        background: #ffffff;
        border-left: 5px solid #27E6A7;
        border-radius: 12px;
        padding: 1.8rem 2.2rem;
        margin-bottom: 3.5rem;
        box-shadow: 0 4px 24px rgba(0, 0, 0, 0.04);
    }
    .approach-callout p {
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: 20px;
        line-height: 1.6;
        color: #1a2e29;
        margin: 0;
    }
    .approach-callout p strong {
        color: #0d4036;
        font-family: "GT Walsheim ProCB", sans-serif;
    }
    .step-card {
        background: #ffffff;
        border: 1px solid #e4eae7;
        border-radius: 16px;
        padding: 2.2rem 1.8rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: all 0.3s ease;
        position: relative;
    }
    .step-card:hover {
        transform: translateY(-5px);
        border-color: #27E6A7;
        box-shadow: 0 12px 30px rgba(13, 64, 54, 0.08);
    }
    .step-badge {
        font-family: "Montserrat", sans-serif;
        font-size: 13px;
        font-weight: 800;
        color: #0d4036;
        background: #d0eee9;
        padding: 4px 10px;
        border-radius: 6px;
        display: inline-block;
        margin-bottom: 1.2rem;
        width: fit-content;
    }
    .step-title {
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #101e1a;
        margin-bottom: 0.8rem;
    }
    .step-desc {
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: 16.5px;
        line-height: 1.55;
        color: #556461;
        margin: 0;
    }

    /* 3. Sectors Section */
    .sectors-section {
        padding: 6rem 0;
        background-color: #ffffff;
    }
    .sectors-header {
        text-align: center;
        max-width: 780px;
        margin: 0 auto 3.5rem auto;
    }
    .sectors-header h2 {
        font-family: "Montserrat", sans-serif;
        font-size: 38px;
        font-weight: 700;
        color: #101e1a;
        margin-top: 0.8rem;
        margin-bottom: 0.75rem;
    }
    .sectors-header p {
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: 18px;
        color: #60726d;
        margin: 0;
    }
    .sector-card {
        background: #ffffff;
        border: 1px solid rgba(13, 64, 54, 0.1);
        border-radius: 18px;
        padding: clamp(2rem, 3.5vw, 2.8rem);
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
    }
    .sector-card:hover {
        background: #ffffff;
        border-color: rgba(39, 230, 167, 0.45);
        transform: translateY(-5px);
        box-shadow: 0 16px 36px rgba(13, 64, 54, 0.09);
    }
    .sector-icon {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        background: rgba(39, 230, 167, 0.15);
        color: #0d4036;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        margin-bottom: 1.4rem;
        transition: all 0.3s ease;
    }
    .sector-card:hover .sector-icon {
        background: #0d4036;
        color: #27E6A7;
    }
    .sector-title {
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: clamp(21px, 1.8vw, 24px);
        font-weight: 700;
        color: #0d4036;
        margin-bottom: 0.8rem;
    }
    .sector-desc {
        font-family: "GT Walsheim Trial Cn Rg", "Inter", sans-serif;
        font-size: 16.5px;
        line-height: 1.6;
        color: #556461;
        margin: 0;
    }
    .sector-verticals {
        list-style: none;
        padding: 0;
        margin: 1.3rem 0 0 0;
        padding-top: 1.3rem;
        border-top: 1px solid rgba(13, 64, 54, 0.08);
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .sector-verticals li {
        display: flex;
        align-items: center;
        gap: 10px;
        font-family: "GT Walsheim Trial Cn Rg", "Montserrat", sans-serif;
        font-size: 15px;
        font-weight: 500;
        color: #273e38;
    }
    .sector-verticals li i {
        color: #27E6A7;
        font-size: 16px;
        flex-shrink: 0;
    }
    .sectors-cta-wrap {
        text-align: center;
        margin-top: 3.5rem;
    }
    .sectors-cta-btn {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        padding: 16px 38px;
        background-color: #0d4036;
        color: #ffffff !important;
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-weight: 600;
        font-size: 16.5px;
        border-radius: 12px;
        text-decoration: none;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 10px 24px rgba(13, 64, 54, 0.15);
        border: 1px solid transparent;
    }
    .sectors-cta-btn i {
        font-size: 17px;
        line-height: 1;
        transition: transform 0.3s ease;
    }
    .sectors-cta-btn:hover {
        background-color: #072b24;
        color: #27E6A7 !important;
        transform: translateY(-2px);
        box-shadow: 0 14px 28px rgba(13, 64, 54, 0.22);
    }
    .sectors-cta-btn:hover i {
        transform: translateX(4px);
    }
    @media (max-width: 580px) {
        .sectors-cta-wrap {
            margin-top: 2.2rem;
        }
        .sectors-cta-btn {
            width: 100%;
            max-width: 320px;
            justify-content: center;
            padding: 14px 24px;
            font-size: 15.5px;
        }
    }

    /* 4. Why P23 Africa Section */
    .why-section {
        padding: 6.5rem 0;
        background-color: #003c32;
        color: #ffffff;
        position: relative;
        overflow: hidden;
    }
    .why-header {
        margin-bottom: 3.5rem;
    }
    .why-header .why-eyebrow {
        color: #27E6A7;
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        display: inline-block;
        margin-bottom: 0.8rem;
    }
    .why-header h2 {
        font-family: "Montserrat", sans-serif;
        font-size: 42px;
        font-weight: 700;
        color: #ffffff;
        margin-bottom: 0.6rem;
    }
    .why-tagline {
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 22px;
        color: #27E6A7;
        margin-bottom: 1.4rem;
    }
    .why-lead {
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: 19px;
        line-height: 1.6;
        color: #d0eee9;
        max-width: 800px;
        margin: 0;
    }
    .why-card {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 16px;
        padding: 2.2rem;
        height: 100%;
        backdrop-filter: blur(10px);
        transition: all 0.3s ease;
    }
    .why-card:hover {
        background: rgba(255, 255, 255, 0.09);
        border-color: #27E6A7;
        transform: translateY(-4px);
    }
    .why-card-icon {
        font-size: 24px;
        color: #27E6A7;
        margin-bottom: 1.2rem;
    }
    .why-card-title {
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #ffffff;
        margin-bottom: 0.8rem;
    }
    .why-card-desc {
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: 16.5px;
        line-height: 1.6;
        color: #d0eee9;
        margin: 0;
    }

    /* 5. Closing Pre-Footer CTA */
    .cta-closing-section {
        padding: 6.5rem 0;
        background: linear-gradient(135deg, #022b24 0%, #001a14 100%);
        color: #ffffff;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .cta-closing-section::before {
        content: '';
        position: absolute;
        top: -50%;
        left: 50%;
        transform: translateX(-50%);
        width: 600px;
        height: 350px;
        background: radial-gradient(circle, rgba(39, 230, 167, 0.12) 0%, transparent 70%);
        pointer-events: none;
    }
    .cta-closing-inner {
        position: relative;
        z-index: 2;
        max-width: 820px;
        margin: 0 auto;
    }
    .cta-closing-inner .cta-pill {
        display: inline-block;
        background: rgba(39, 230, 167, 0.15);
        border: 1px solid rgba(39, 230, 167, 0.3);
        color: #27E6A7;
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        padding: 6px 18px;
        border-radius: 20px;
        margin-bottom: 1.5rem;
    }
    .cta-closing-inner h2 {
        font-family: "Montserrat", sans-serif;
        font-size: 42px;
        font-weight: 700;
        color: #ffffff;
        margin-bottom: 1.5rem;
        line-height: 1.25;
    }
    .cta-closing-inner .cta-desc {
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: 19px;
        line-height: 1.6;
        color: #d0eee9;
        margin-bottom: 1.6rem;
    }
    .cta-closing-inner .cta-prompt {
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 22px;
        color: #27E6A7;
        margin-bottom: 2.5rem;
    }
    .cta-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background-color: #27E6A7;
        color: #04201a !important;
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 18px;
        font-weight: 600;
        padding: 15px 36px;
        border-radius: 10px;
        text-decoration: none;
        transition: all 0.3s ease;
        box-shadow: 0 8px 24px rgba(39, 230, 167, 0.3);
    }
    .cta-btn-primary:hover {
        background-color: #ffffff;
        color: #003c32 !important;
        transform: translateY(-2px);
    }
    .cta-btn-secondary {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background-color: transparent;
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.35);
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 18px;
        font-weight: 600;
        padding: 15px 36px;
        border-radius: 10px;
        text-decoration: none;
        margin-left: 1rem;
        transition: all 0.3s ease;
    }
    .cta-btn-secondary:hover {
        border-color: #ffffff;
        background-color: rgba(255, 255, 255, 0.08);
        transform: translateY(-2px);
    }

    @media screen and (max-width: 768px) {
        .approach-header h2,
        .sectors-header h2,
        .why-header h2,
        .cta-closing-inner h2 {
            font-size: 30px !important;
        }
        .approach-subline,
        .why-tagline,
        .cta-closing-inner .cta-prompt {
            font-size: 19px !important;
        }
        .cta-btn-secondary {
            margin-left: 0;
            margin-top: 1rem;
            width: 100%;
            justify-content: center;
        }
        .cta-btn-primary {
            width: 100%;
            justify-content: center;
        }
    }

    /* Enhanced Service-Based Testimonials Styles */
    .testimonial-eyebrow {
        color: #27E6A7;
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        display: inline-block;
        margin-bottom: 0.6rem;
    }
    .testimonial-sublead {
        color: #d0eee9;
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: 18px;
        max-width: 720px;
        margin: 0;
        line-height: 1.5;
    }
    .testimonial-service-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #e8f5f2;
        color: #07483e;
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 5px 14px;
        border-radius: 20px;
        margin: 4px auto 14px;
        border: 1px solid rgba(13, 64, 54, 0.12);
        transition: all 0.3s ease;
    }
    .testimonial-service-tag i {
        font-size: 13px;
        color: #19867d;
        transition: color 0.3s ease;
    }
    .testimonial-card:hover .testimonial-service-tag {
        background: rgba(255, 255, 255, 0.2);
        color: #ffffff;
        border-color: rgba(255, 255, 255, 0.35);
    }
    .testimonial-card:hover .testimonial-service-tag i {
        color: #27E6A7;
    }
    .testimonial-card .testimonial-quote {
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: 16.5px !important;
        line-height: 1.6 !important;
        color: #3d4f4b;
        margin: 6px 0 16px;
        transition: color 0.3s ease;
    }
    .testimonial-card .testimonial-quote strong {
        font-weight: 700;
        color: #07483e;
        transition: color 0.3s ease;
    }
    .testimonial-card:hover .testimonial-quote {
        color: #eaf5f2 !important;
    }
    .testimonial-card:hover .testimonial-quote strong {
        color: #ffffff !important;
    }
    .testimonial-metric-row {
        display: flex;
        align-items: center;
        justify-content: space-around;
        background: #f4faf8;
        border: 1px solid rgba(13, 64, 54, 0.08);
        border-radius: 12px;
        padding: 10px 8px;
        margin-bottom: 14px;
        transition: all 0.3s ease;
    }
    .testimonial-card:hover .testimonial-metric-row {
        background: rgba(255, 255, 255, 0.15);
        border-color: rgba(255, 255, 255, 0.25);
    }
    .testimonial-metric-box {
        text-align: center;
        flex: 1;
    }
    .testimonial-metric-num {
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: 18px;
        font-weight: 800;
        color: #07483e;
        line-height: 1.1;
        transition: color 0.3s ease;
    }
    .testimonial-card:hover .testimonial-metric-num {
        color: #ffffff;
    }
    .testimonial-metric-label {
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6a7c78;
        margin-top: 3px;
        line-height: 1.1;
        transition: color 0.3s ease;
    }
    .testimonial-card:hover .testimonial-metric-label {
        color: #d0eee9;
    }
    .testimonial-metric-divider {
        width: 1px;
        height: 24px;
        background: rgba(13, 64, 54, 0.12);
        transition: background 0.3s ease;
    }
    .testimonial-card:hover .testimonial-metric-divider {
        background: rgba(255, 255, 255, 0.25);
    }
    .testimonial-card h5 {
        font-size: 22px !important;
        margin-top: 6px !important;
        margin-bottom: 2px !important;
        transition: color 0.3s ease;
    }
    .testimonial-card h4 {
        font-size: 14px !important;
        color: #6a7c78;
        transition: color 0.3s ease;
    }
    /* ==========================================
       PARTNER LOGOS SECTION (STATIC ROW, NO BORDER)
       ========================================== */
    .partner-logos-section {
        position: relative;
        width: 100%;
        margin: 0;
        padding: 20px 0 16px 0;
        background: transparent;
        border-top: none;
        border-bottom: none;
        overflow: hidden;
    }

    .partner-logos-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
        text-align: center;
    }

    .partner-logos-title {
        font-family: "Montserrat", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        font-weight: 500;
        font-size: clamp(11.5px, 0.95vw, 13px);
        line-height: 16px;
        letter-spacing: 0.02em;
        text-align: center;
        text-transform: none;
        color: rgba(5, 0, 56, 0.55);
        margin: 0 0 14px 0;
    }

    .partner-logos-grid,
    .partner-marquee-track,
    .partner-marquee-group {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: clamp(24px, 4vw, 56px);
        flex-wrap: wrap;
        width: 100%;
        animation: none !important;
    }

    .partner-marquee-wrapper {
        position: relative;
        width: 100%;
        overflow: hidden;
        mask-image: none !important;
        -webkit-mask-image: none !important;
        padding: 2px 0 4px 0;
    }

    .partner-logo-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-width: 100px;
        padding: 0 6px;
        gap: 6px;
        transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.3s ease;
        opacity: 0.9;
    }

    .partner-logo-item:hover {
        transform: translateY(-2px);
        opacity: 1;
    }

    .partner-logo-item img {
        height: 32px;
        max-height: 32px;
        max-width: 85px;
        width: auto;
        object-fit: contain;
        display: block;
        user-select: none;
        pointer-events: none;
        transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .partner-logo-item:hover img {
        transform: scale(1.05);
    }

    .partner-logo-name {
        font-family: "Montserrat", "GT Walsheim ProCB", sans-serif;
        font-size: clamp(11px, 0.85vw, 12px);
        font-weight: 600;
        line-height: 1.2;
        letter-spacing: -0.01em;
        color: #111827;
        text-align: center;
        white-space: nowrap;
        transition: color 0.3s ease;
    }

    .partner-logo-item:hover .partner-logo-name {
        color: #000000;
    }

    @media (max-width: 768px) {
        .partner-logos-section {
            margin: 0;
            padding: 14px 0 12px 0;
            border-top: none;
            border-bottom: none;
        }
        .partner-logos-title {
            font-size: 11px;
            margin: 0 0 10px 0;
        }
        .partner-logos-grid,
        .partner-marquee-group {
            gap: 18px 24px;
        }
        .partner-logo-item {
            min-width: 85px;
            padding: 0 4px;
            gap: 4px;
        }
        .partner-logo-item img {
            height: 24px;
            max-height: 24px;
            max-width: 65px;
        }
        .partner-logo-name {
            font-size: 9.5px;
        }
    }

    /* ========================================================
       HOMEPAGE LEAD CTA: AFRICAN EXPANSION GUIDE
       ======================================================== */
    .home-guide-cta-section {
        position: relative;
        width: 100%;
        margin: 0;
        padding: clamp(54px, 6vw, 84px) 0;
        background: linear-gradient(135deg, #022019 0%, #06392f 52%, #011612 100%);
        border-top: 1px solid rgba(39, 230, 167, 0.22);
        border-bottom: 1px solid rgba(39, 230, 167, 0.22);
        color: #ffffff;
        overflow: hidden;
    }

    .home-guide-cta-section::before {
        content: '';
        position: absolute;
        top: -60px;
        right: 5%;
        width: 520px;
        height: 520px;
        background: radial-gradient(circle, rgba(39, 230, 167, 0.16) 0%, rgba(39, 230, 167, 0.03) 45%, transparent 70%);
        pointer-events: none;
        z-index: 1;
    }

    .home-guide-cta-section::after {
        content: '';
        position: absolute;
        bottom: -80px;
        left: -40px;
        width: 420px;
        height: 420px;
        background: radial-gradient(circle, rgba(13, 64, 54, 0.45) 0%, transparent 70%);
        pointer-events: none;
        z-index: 1;
    }

    .home-guide-cta-container {
        position: relative;
        z-index: 2;
        max-width: 1240px;
        margin: 0 auto;
        padding: 0 clamp(20px, 3.5vw, 36px);
    }

    .home-guide-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.25fr) minmax(320px, 0.95fr);
        gap: clamp(32px, 4.5vw, 64px);
        align-items: center;
    }

    .home-guide-content {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
    }

    .guide-kicker-pill {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: #27E6A7;
        background: rgba(39, 230, 167, 0.12);
        border: 1px solid rgba(39, 230, 167, 0.35);
        padding: 7px 16px;
        border-radius: 100px;
        margin-bottom: 20px;
        box-shadow: 0 4px 14px rgba(39, 230, 167, 0.1);
    }

    .guide-kicker-pill .guide-pill-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: #27E6A7;
        box-shadow: 0 0 10px #27E6A7;
        animation: guidePulse 2s infinite ease-in-out;
    }

    @keyframes guidePulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.45; transform: scale(0.85); }
    }

    .guide-heading {
        font-family: "Montserrat", sans-serif;
        font-size: clamp(28px, 3.2vw, 42px);
        font-weight: 700;
        line-height: 1.22;
        color: #ffffff;
        margin: 0 0 16px 0;
        letter-spacing: -0.015em;
    }

    .guide-lead-text {
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: clamp(16px, 1.3vw, 18.5px);
        line-height: 1.6;
        color: #d2ede7;
        margin: 0 0 24px 0;
        max-width: 640px;
    }

    .guide-takeaways-list {
        display: flex;
        flex-direction: column;
        gap: 11px;
        margin-bottom: 28px;
        width: 100%;
    }

    .guide-takeaway-item {
        display: flex;
        align-items: center;
        gap: 12px;
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: clamp(14px, 1.1vw, 15.5px);
        color: #f1fbf8;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.09);
        padding: 9px 16px;
        border-radius: 8px;
        transition: all 0.25s ease;
    }

    .guide-takeaway-item:hover {
        background: rgba(39, 230, 167, 0.09);
        border-color: rgba(39, 230, 167, 0.3);
        transform: translateX(4px);
    }

    .guide-takeaway-item i {
        color: #27E6A7;
        font-size: 17px;
        flex-shrink: 0;
    }

    .guide-actions-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 14px;
        margin-bottom: 16px;
    }

    .guide-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        background: #27E6A7;
        color: #03231c !important;
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 16px;
        font-weight: 700;
        padding: 14px 26px;
        border-radius: 10px;
        text-decoration: none;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 10px 24px rgba(39, 230, 167, 0.28);
        border: 1px solid #27E6A7;
        cursor: pointer;
    }

    .guide-btn-primary:hover {
        background: #ffffff;
        border-color: #ffffff;
        color: #003c32 !important;
        transform: translateY(-2px);
        box-shadow: 0 14px 28px rgba(39, 230, 167, 0.35);
    }

    .guide-btn-primary .guide-file-tag {
        display: inline-block;
        background: rgba(3, 35, 28, 0.15);
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: 0.04em;
        padding: 2px 7px;
        border-radius: 4px;
        margin-left: 4px;
    }

    .guide-btn-primary:hover .guide-file-tag {
        background: rgba(0, 60, 50, 0.12);
        color: #003c32;
    }

    .guide-btn-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.08);
        color: #ffffff !important;
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 16px;
        font-weight: 600;
        padding: 14px 24px;
        border-radius: 10px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        text-decoration: none;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .guide-btn-secondary:hover {
        background: rgba(255, 255, 255, 0.18);
        border-color: rgba(255, 255, 255, 0.6);
        color: #ffffff !important;
        transform: translateY(-2px);
    }

    .guide-meta-footnote {
        display: flex;
        align-items: center;
        gap: 8px;
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: 13px;
        color: rgba(208, 238, 233, 0.75);
        letter-spacing: 0.02em;
    }

    .guide-meta-footnote i {
        color: #27E6A7;
        font-size: 14px;
    }

    /* Right Column: 3D Editorial Document Showcase */
    .home-guide-visual {
        display: flex;
        justify-content: center;
        align-items: center;
        perspective: 1200px;
    }

    .guide-book-mockup {
        display: block;
        text-decoration: none;
        color: inherit;
        position: relative;
        width: 100%;
        max-width: 380px;
        background: linear-gradient(145deg, #0a4d41 0%, #032e26 100%);
        border: 1px solid rgba(39, 230, 167, 0.35);
        border-radius: 14px;
        padding: 30px 28px 24px;
        box-shadow: 0 24px 50px rgba(0, 0, 0, 0.45), 0 0 40px rgba(39, 230, 167, 0.12);
        transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        cursor: pointer;
        overflow: hidden;
    }

    .guide-book-mockup:hover {
        color: inherit;
        text-decoration: none;
        transform: translateY(-6px) rotate(-0.5deg);
        border-color: rgba(39, 230, 167, 0.6);
        box-shadow: 0 30px 60px rgba(0, 0, 0, 0.55), 0 0 50px rgba(39, 230, 167, 0.22);
    }

    .guide-book-mockup::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        bottom: 0;
        width: 14px;
        background: linear-gradient(to right, rgba(0, 0, 0, 0.45) 0%, rgba(255, 255, 255, 0.15) 50%, rgba(0, 0, 0, 0.25) 100%);
        border-right: 1px solid rgba(0, 0, 0, 0.35);
    }

    .guide-book-badge {
        position: absolute;
        top: 16px;
        right: 16px;
        background: rgba(39, 230, 167, 0.18);
        border: 1px solid rgba(39, 230, 167, 0.4);
        color: #27E6A7;
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .guide-book-header {
        padding-left: 8px;
        margin-bottom: 22px;
    }

    .guide-book-brand {
        display: flex;
        align-items: center;
        gap: 8px;
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: 12px;
        letter-spacing: 0.16em;
        text-transform: uppercase;
        color: #27E6A7;
        margin-bottom: 12px;
    }

    .guide-book-brand i {
        font-size: 14px;
    }

    .guide-book-title {
        font-family: "Montserrat", sans-serif;
        font-size: 21px;
        font-weight: 700;
        line-height: 1.3;
        color: #ffffff;
        margin: 0 0 10px 0;
    }

    .guide-book-sub {
        font-family: "GT Walsheim Trial Cn Rg", sans-serif;
        font-size: 13.5px;
        line-height: 1.5;
        color: #b5e5dc;
        margin: 0;
    }

    .guide-book-preview-strip {
        padding-left: 8px;
        margin: 20px 0;
        padding: 14px 14px 14px 20px;
        background: rgba(0, 20, 15, 0.45);
        border-radius: 8px;
        border-left: 3px solid #27E6A7;
    }

    .guide-strip-item {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 12.5px;
        color: #e3f5f0;
        font-family: "GT Walsheim ProCB", sans-serif;
        margin-bottom: 6px;
    }
    .guide-strip-item:last-child {
        margin-bottom: 0;
    }
    .guide-strip-item i {
        color: #27E6A7;
        font-size: 13px;
    }

    .guide-book-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-left: 8px;
        padding-top: 14px;
        border-top: 1px solid rgba(255, 255, 255, 0.12);
    }

    .guide-pages-count {
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 12px;
        color: #27E6A7;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }

    .guide-action-cue {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-family: "GT Walsheim ProCB", sans-serif;
        font-size: 12px;
        color: #ffffff;
        background: rgba(255, 255, 255, 0.1);
        padding: 4px 10px;
        border-radius: 20px;
        transition: all 0.25s ease;
    }

    .guide-book-mockup:hover .guide-action-cue {
        background: #27E6A7;
        color: #03231c;
    }

    @media (max-width: 991px) {
        .home-guide-grid {
            grid-template-columns: 1fr;
            gap: 40px;
        }
        .home-guide-content {
            align-items: center;
            text-align: center;
        }
        .guide-lead-text {
            max-width: 100%;
        }
        .guide-takeaways-list {
            align-items: stretch;
            text-align: left;
        }
        .guide-actions-group {
            justify-content: center;
            width: 100%;
        }
        .guide-btn-primary, .guide-btn-secondary {
            width: 100%;
            max-width: 340px;
        }
        .guide-meta-footnote {
            justify-content: center;
        }
        .guide-book-mockup {
            max-width: 360px;
        }
    }

    @media (max-width: 580px) {
        .home-guide-cta-section {
            padding: 42px 0;
        }
        .guide-takeaway-item {
            font-size: 13.5px;
            padding: 8px 12px;
        }
        .guide-btn-primary, .guide-btn-secondary {
            font-size: 15px;
            padding: 13px 18px;
        }
        .guide-book-title {
            font-size: 18px;
        }
    }

    /* ========================================================
       HOMEPAGE FEATURED CASE STUDIES (COMMERCIAL RESULTS)
       ======================================================== */
    .home-casestudy-section {
        position: relative;
        width: 100%;
        padding: clamp(65px, 7vw, 105px) 0;
        background: #f8faf9;
        border-top: 1px solid rgba(13, 64, 54, 0.06);
        border-bottom: 1px solid rgba(13, 64, 54, 0.06);
    }

    .home-casestudy-container {
        max-width: 1220px;
        margin: 0 auto;
        padding: 0 clamp(20px, 3.5vw, 36px);
    }

    .home-casestudy-header {
        text-align: center;
        max-width: 780px;
        margin: 0 auto clamp(32px, 4vw, 44px);
    }

    .home-casestudy-kicker {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: #003c32;
        background: rgba(39, 230, 167, 0.16);
        border: 1px solid rgba(39, 230, 167, 0.38);
        padding: 6px 16px;
        border-radius: 100px;
        margin-bottom: 16px;
    }

    .home-casestudy-title {
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: clamp(28px, 3.5vw, 42px);
        font-weight: 700;
        line-height: 1.22;
        color: #07483e;
        margin: 0 0 14px 0;
        letter-spacing: -0.02em;
    }

    .home-casestudy-subtitle {
        font-family: "GT Walsheim Trial Cn Rg", "Inter", sans-serif;
        font-size: clamp(16px, 1.25vw, 18.5px);
        line-height: 1.6;
        color: #4e635e;
        margin: 0;
    }

    /* Tabs Bar (matching market-entry capsule with homepage dark teal theme) */
    .home-tabs-wrapper {
        width: 100%;
        display: flex;
        justify-content: center;
        margin: 0 auto clamp(28px, 3.5vw, 40px);
    }

    .home-tabs-container {
        width: 100%;
        max-width: 680px;
        height: 56px;
        border-radius: 100px;
        background-color: #07483e;
        padding: 5px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        box-shadow: 0 10px 28px rgba(7, 72, 62, 0.18);
        position: relative;
    }

    .home-tab-btn {
        flex: 1;
        height: 46px;
        border-radius: 100px;
        border: none;
        background: transparent;
        color: #d0eee9;
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-weight: 600;
        font-size: clamp(12.5px, 1.05vw, 14.5px);
        letter-spacing: 0.02em;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 8px 14px;
        white-space: nowrap;
        user-select: none;
    }

    .home-tab-btn:hover:not(.active) {
        color: #ffffff;
        background-color: rgba(255, 255, 255, 0.08);
    }

    .home-tab-btn.active {
        background-color: #ffffff;
        color: #07483e;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15);
    }

    .home-tab-btn .tab-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: #27E6A7;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .home-tab-btn.active .tab-dot {
        opacity: 1;
        background-color: #07483e;
    }

    /* Panes and Cards */
    .home-case-panes-wrapper {
        position: relative;
        min-height: 420px;
    }

    .home-case-pane {
        display: none;
        opacity: 0;
        transform: translateY(12px);
        transition: opacity 0.35s ease, transform 0.35s ease;
    }

    .home-case-pane.active {
        display: block;
        opacity: 1;
        transform: translateY(0);
    }

    .home-case-card {
        background: #ffffff;
        border: 1px solid rgba(13, 64, 54, 0.1);
        border-radius: 24px;
        overflow: hidden;
        box-shadow: 0 16px 44px rgba(13, 64, 54, 0.07);
        display: grid;
        grid-template-columns: 46% 54%;
        transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.35s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.35s ease;
    }

    .home-case-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 24px 54px rgba(13, 64, 54, 0.12);
        border-color: rgba(39, 230, 167, 0.45);
    }

    .home-case-visual {
        position: relative;
        overflow: hidden;
        min-height: 380px;
        background: #02241e;
    }

    .home-case-visual img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .home-case-card:hover .home-case-visual img {
        transform: scale(1.05);
    }

    .home-case-badge {
        position: absolute;
        top: 20px;
        left: 20px;
        background: rgba(7, 72, 62, 0.9);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        color: #ffffff;
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: 12.5px;
        font-weight: 600;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        padding: 6px 14px;
        border-radius: 100px;
        border: 1px solid rgba(39, 230, 167, 0.4);
        z-index: 2;
    }

    .home-case-article {
        padding: clamp(28px, 4vw, 44px);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .home-case-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 16px;
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: 13.5px;
        color: #6a7f7a;
    }

    .home-case-meta span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .home-case-meta i {
        color: #07483e;
        font-size: 14px;
    }

    .home-case-heading {
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: clamp(22px, 2.3vw, 29px);
        font-weight: 700;
        line-height: 1.3;
        color: #07483e;
        margin: 0 0 16px 0;
        letter-spacing: -0.01em;
    }

    .home-case-description {
        font-family: "GT Walsheim Trial Cn Rg", "Inter", sans-serif;
        font-size: clamp(16px, 1.2vw, 17.5px);
        line-height: 1.6;
        color: #405550;
        margin: 0 0 24px 0;
    }

    .home-case-metrics {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        padding: 16px 18px;
        background: #f4faf8;
        border: 1px solid rgba(13, 64, 54, 0.08);
        border-radius: 14px;
        margin-bottom: 26px;
    }

    .home-metric-item {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .home-metric-value {
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: clamp(18px, 1.7vw, 22px);
        font-weight: 700;
        color: #07483e;
        line-height: 1.1;
    }

    .home-metric-label {
        font-family: "GT Walsheim Trial Cn Rg", "Inter", sans-serif;
        font-size: 12.5px;
        color: #637772;
        line-height: 1.3;
    }

    .home-case-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 8px;
    }

    .home-case-link {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: 15.5px;
        font-weight: 700;
        color: #07483e;
        text-decoration: none;
        padding: 12px 24px;
        background: rgba(13, 64, 54, 0.06);
        border-radius: 100px;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .home-case-link:hover {
        background: #07483e;
        color: #ffffff !important;
        transform: translateX(4px);
        box-shadow: 0 8px 20px rgba(7, 72, 62, 0.2);
    }

    .home-case-link .arrow {
        transition: transform 0.3s ease;
    }

    .home-case-link:hover .arrow {
        transform: translateX(4px);
    }

    .home-casestudy-all-link {
        text-align: center;
        margin-top: clamp(28px, 3.5vw, 40px);
    }

    .home-casestudy-all-link a {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-family: "GT Walsheim ProCB", "Montserrat", sans-serif;
        font-size: 15px;
        font-weight: 600;
        color: #07483e;
        text-decoration: none;
        border-bottom: 2px solid rgba(39, 230, 167, 0.7);
        padding-bottom: 3px;
        transition: all 0.25s ease;
    }

    .home-casestudy-all-link a:hover {
        color: #00221c;
        border-bottom-color: #07483e;
        transform: translateX(2px);
    }

    @media (max-width: 991px) {
        .home-case-card {
            grid-template-columns: 1fr;
        }
        .home-case-visual {
            min-height: 260px;
            max-height: 320px;
        }
    }

    @media (max-width: 700px) {
        .home-tabs-container {
            height: auto;
            border-radius: 18px;
            flex-direction: column;
            padding: 6px;
        }
        .home-tab-btn {
            width: 100%;
            height: 42px;
            border-radius: 12px;
        }
        .home-case-metrics {
            grid-template-columns: 1fr;
            gap: 10px;
        }
    }

    /* ==========================================
       HOMEPAGE INTRO VIDEO SHOWCASE (FACADE + HARDENED EMBED)
       ========================================== */
    .home-video-section {
        background: #ffffff;
        padding: clamp(44px, 5.5vw, 76px) 20px;
        touch-action: pan-y;
    }

    .home-video-container {
        max-width: 1040px;
        margin: 0 auto;
    }

    .home-video-frame {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 9;
        border-radius: 22px;
        overflow: hidden;
        background: linear-gradient(135deg, #003c32 0%, #072620 100%);
        box-shadow: 0 24px 60px rgba(0, 60, 50, 0.14);
        border: 1px solid rgba(0, 60, 50, 0.08);
        touch-action: pan-y;
    }

    .home-video-player {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        background: #072620;
    }

    .home-video-sound-btn {
        position: absolute;
        right: 16px;
        bottom: 16px;
        z-index: 3;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 999px;
        border: 1px solid rgba(255, 255, 255, 0.28);
        background: rgba(2, 24, 20, 0.72);
        color: #ffffff;
        font-family: 'GT Walsheim Con', var(--font-sans), sans-serif;
        font-size: 13px;
        font-weight: 500;
        letter-spacing: 0.3px;
        cursor: pointer;
        backdrop-filter: blur(6px);
        transition: background-color 0.2s ease, transform 0.2s ease;
    }

    .home-video-sound-btn:hover,
    .home-video-sound-btn:focus-visible {
        background: rgba(0, 60, 50, 0.92);
        transform: translateY(-1px);
        outline: none;
    }

    .home-video-scrim {
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at center, rgba(0, 60, 50, 0.25) 0%, rgba(2, 24, 20, 0.58) 100%);
        pointer-events: none;
    }

    .home-video-play-wrap {
        position: relative;
        z-index: 2;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 14px;
    }

    .home-video-play-btn {
        width: 82px;
        height: 82px;
        border-radius: 50%;
        background: rgba(0, 60, 50, 0.9);
        /* border: 2px solid rgba(255, 255, 255, 0.9); */
        /* box-shadow: 0 14px 36px rgba(0, 0, 0, 0.32), 0 0 0 10px rgba(255, 255, 255, 0.14); */
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        transition: transform 0.25s ease, background-color 0.25s ease, box-shadow 0.25s ease;
    }

    .home-video-play-btn svg {
        margin-left: 4px;
    }

    .home-video-facade:hover .home-video-play-btn,
    .home-video-facade:focus-visible .home-video-play-btn {
        transform: scale(1.08);
        background: #0d4036;
        box-shadow: 0 18px 42px rgba(0, 0, 0, 0.4), 0 0 0 14px rgba(82, 204, 180, 0.24);
    }

    .home-video-facade:focus-visible {
        outline: 3px solid #52ccb4;
        outline-offset: -3px;
    }

    .home-video-play-label {
        display: inline-block;
        padding: 6px 16px;
        border-radius: 999px;
        background: rgba(2, 24, 20, 0.72);
        color: #ffffff;
        font-family: 'GT Walsheim Con', sans-serif;
        font-size: 14px;
        font-weight: 500;
        letter-spacing: 0.4px;
        border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .home-video-cta-wrap {
        margin-top: 22px;
        text-align: center;
    }

    .home-video-cta-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-family: 'GT Walsheim Con', var(--font-sans), sans-serif;
        font-size: clamp(16px, 1.4vw, 19px);
        font-weight: 600;
        color: #003c32;
        text-decoration: underline;
        text-underline-offset: 4px;
        text-decoration-thickness: 1.5px;
        letter-spacing: 0.2px;
        transition: color 0.2s ease, opacity 0.2s ease;
    }

    .home-video-cta-link:hover,
    .home-video-cta-link:focus-visible {
        color: #0d6e5c;
        opacity: 0.9;
    }

    @media (max-width: 700px) {
        .home-video-section {
            padding: 36px 15px;
        }
        .home-video-frame {
            border-radius: 16px;
        }
        .home-video-play-btn {
            width: 64px;
            height: 64px;
        }
        .home-video-play-btn svg {
            width: 24px;
            height: 24px;
        }
        .home-video-play-label {
            font-size: 13px;
            padding: 5px 14px;
        }
    }
</style>

@section('content')
    <header id="body">
        <div id="header">
            <section class="hero content-section" data-no-reveal>
                <div class="row hero-sec-row">
                    <div class="col-md-7 hero-text my-auto">
                        <h1>{{ __('home.hero_title_line') }} <br> {{ __('home.hero_title_evidence') }} <br><span id="fonts">{{ __('home.hero_title_not') }}</span></h1>
                        <br>
                        <p>
                          {{ __('home.hero_body') }}
                        </p>
                        <br>
                        <div class="hero-cta-wrapper">
                            <a href="{{ locale_route('contact') }}" class="d-flex justify-content-between align-items-center">
                                <span class="hero-btn-label">{{ __('home.discuss') }}</span>
                                <span class="hero-btn-arrow" aria-hidden="true">→</span>
                            </a>
                        </div>
                    </div>
                    <div class="col-md-5 animated-images mt-5 mt-md-0">
                        <div class="fade-overlay fade-top"></div>
                        <div class="fade-overlay fade-bottom"></div>

                        <div class="column">
                            @foreach ($images as $image)
                                @php $baseName = pathinfo($image, PATHINFO_FILENAME); @endphp
                                <picture>
                                    <source type="image/webp"
                                        srcset="{{ asset('images/hero-webp/' . $baseName . '-240.webp') }} 240w, {{ asset('images/hero-webp/' . $baseName . '.webp') }} 460w"
                                        sizes="(max-width: 580px) 190px, 227px">
                                    <img src="{{ asset('images/' . $image) }}"
                                        loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                        @if($loop->first) fetchpriority="high" decoding="sync" @else decoding="async" @endif
                                        alt="P23 Africa market execution">
                                </picture>
                            @endforeach

                            @foreach ($images as $image)
                                @php $baseName = pathinfo($image, PATHINFO_FILENAME); @endphp
                                <picture>
                                    <source type="image/webp"
                                        srcset="{{ asset('images/hero-webp/' . $baseName . '-240.webp') }} 240w, {{ asset('images/hero-webp/' . $baseName . '.webp') }} 460w"
                                        sizes="(max-width: 580px) 190px, 227px">
                                    <img src="{{ asset('images/' . $image) }}" loading="lazy" decoding="async"
                                        alt="" aria-hidden="true">
                                </picture>
                            @endforeach
                        </div>
                        <div class="column2">
                            @foreach ($images2 as $image2)
                                @php $baseName2 = pathinfo($image2, PATHINFO_FILENAME); @endphp
                                <picture>
                                    <source type="image/webp"
                                        srcset="{{ asset('images/hero-webp/' . $baseName2 . '-240.webp') }} 240w, {{ asset('images/hero-webp/' . $baseName2 . '.webp') }} 460w"
                                        sizes="(max-width: 580px) 190px, 227px">
                                    <img src="{{ asset('images/' . $image2) }}"
                                        loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                        @if($loop->first) fetchpriority="high" decoding="sync" @else decoding="async" @endif
                                        alt="P23 Africa commercial partners">
                                </picture>
                            @endforeach

                            @foreach ($images2 as $image2)
                                @php $baseName2 = pathinfo($image2, PATHINFO_FILENAME); @endphp
                                <picture>
                                    <source type="image/webp"
                                        srcset="{{ asset('images/hero-webp/' . $baseName2 . '-240.webp') }} 240w, {{ asset('images/hero-webp/' . $baseName2 . '.webp') }} 460w"
                                        sizes="(max-width: 580px) 190px, 227px">
                                    <img src="{{ asset('images/' . $image2) }}" loading="lazy" decoding="async"
                                        alt="" aria-hidden="true">
                                </picture>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </header>

    {{-- ==========================================
         PARTNER LOGOS (STATIC ROW OF 5 LOGOS)
         ========================================== --}}
    @php
        $partnerLogos = [
            [
                'name' => 'CoolAir',
                'src' => asset('images/partner-logos/coolair-systems.png'),
            ],
            [
                'name' => 'PackLine',
                'src' => asset('images/partner-logos/packline-machinery.png'),
            ],
            [
                'name' => 'CompactPower',
                'src' => asset('images/partner-logos/compactpower-equipment.png'),
            ],
            [
                'name' => 'Liftmasters',
                'src' => asset('images/partner-logos/liftmasters-international.png'),
            ],
            [
                'name' => 'Cloudworks',
                'src' => asset('images/partner-logos/cloudworks-analytics.png'),
            ],
        ];
    @endphp

    <section class="partner-logos-section" id="trusted-partners" aria-label="Trusted by leading organizations">
        <div class="partner-logos-container">
            <p class="partner-logos-title">{{ __('home.trusted') }}</p>

            <div class="partner-logos-grid">
                @foreach ($partnerLogos as $logo)
                    <div class="partner-logo-item" title="{{ $logo['name'] }}">
                        <img src="{{ $logo['src'] }}" alt="{{ $logo['name'] }}" loading="lazy">
                        <span class="partner-logo-name">{{ $logo['name'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ==========================================
         INTRO VIDEO SHOWCASE (AUTOPLAY + LOOP NATIVE MP4)
         ========================================== --}}
    <section class="home-video-section" id="intro-video" aria-label="P23 Africa Overview Video" data-no-reveal>
        <div class="home-video-container">
            <div class="home-video-frame" id="homeVideoFrame">
                <video
                    id="homeVideoPlayer"
                    class="home-video-player"
                    autoplay
                    loop
                    playsinline
                    preload="auto"
                    disablePictureInPicture
                    oncontextmenu="return false;">
                    <source src="{{ asset('videos/p23-overview.mp4') }}" type="video/mp4">
                </video>
                <button type="button" class="home-video-sound-btn" id="homeVideoSoundBtn" aria-label="Unmute video" aria-pressed="false">
                    <span id="homeVideoSoundLabel">Unmute</span>
                </button>
            </div>
            <div class="home-video-cta-wrap">
                <a href="{{ locale_route('quiz') }}" class="home-video-cta-link">
                    To know where you stand before entering Africa Market, click here!
                </a>
            </div>
        </div>
    </section>

    {{-- ==========================================
         FEATURED CASE STUDIES (COMMERCIAL RESULTS)
         ========================================== --}}
    <section class="home-casestudy-section" id="featured-case-studies" aria-label="Featured Case Studies">
        <div class="home-casestudy-container">
            
            {{-- Section Header --}}
            <div class="home-casestudy-header">
                <span class="home-casestudy-kicker">{{ __('home.case_kicker') }}</span>
                <h2 class="home-casestudy-title">{{ __('home.results') }}</h2>
                <p class="home-casestudy-subtitle">
                    {{ __('home.case_subtitle') }}
                </p>
            </div>

            {{-- Tabs Bar (Inspired by market-entry lines 282-312, aligned with homepage design system) --}}
            <div class="home-tabs-wrapper">
                <div class="home-tabs-container" role="tablist" aria-label="Case Study Industry Tabs">
                    <button type="button" 
                            class="home-tab-btn active" 
                            role="tab" 
                            aria-selected="true" 
                            aria-controls="home-pane-industrial" 
                            data-pane="home-pane-industrial"
                            id="tab-industrial"
                            onclick="switchHomeCaseTab('home-pane-industrial', this)">
                        <span class="tab-dot"></span>
                        {{ __('home.tab_manufacturers') }}
                    </button>
                    <button type="button" 
                            class="home-tab-btn" 
                            role="tab" 
                            aria-selected="false" 
                            aria-controls="home-pane-software" 
                            data-pane="home-pane-software"
                            id="tab-software"
                            onclick="switchHomeCaseTab('home-pane-software', this)">
                        <span class="tab-dot"></span>
                        {{ __('home.tab_saas') }}
                    </button>
                    <button type="button" 
                            class="home-tab-btn" 
                            role="tab" 
                            aria-selected="false" 
                            aria-controls="home-pane-verification" 
                            data-pane="home-pane-verification"
                            id="tab-verification"
                            onclick="switchHomeCaseTab('home-pane-verification', this)">
                        <span class="tab-dot"></span>
                        {{ __('home.tab_verification') }}
                    </button>
                </div>
            </div>

            {{-- Case Study Showcase Panes --}}
            <div class="home-case-panes-wrapper">
                
                {{-- Pane 1: Manufacturers --}}
                <div class="home-case-pane active" id="home-pane-industrial" role="tabpanel" aria-labelledby="tab-industrial">
                    <div class="home-case-card">
                        <div class="home-case-visual">
                            <img src="{{ asset('images/case-studies/thermoflow.png') }}" 
                                 alt="{{ __('home.case_mfg_alt') }}" 
                                 loading="lazy">
                            <span class="home-case-badge">{{ __('home.tab_manufacturers') }}</span>
                        </div>

                        <div class="home-case-article">
                            <div>
                                <div class="home-case-meta">
                                    <span><i class="bi bi-geo-alt"></i> {{ __('home.case_mfg_place') }}</span>
                                    <span><i class="bi bi-clock"></i> {{ __('home.case_mfg_time') }}</span>
                                </div>

                                <h3 class="home-case-heading">
                                    {{ __('home.case_mfg_title') }}
                                </h3>

                                <p class="home-case-description">
                                    {{ __('home.case_mfg_body') }}
                                </p>

                                <div class="home-case-metrics">
                                    <div class="home-metric-item">
                                        <span class="home-metric-value">312</span>
                                        <span class="home-metric-label">{{ __('home.metric_accounts') }}</span>
                                    </div>
                                    <div class="home-metric-item">
                                        <span class="home-metric-value">47</span>
                                        <span class="home-metric-label">{{ __('home.metric_opportunities') }}</span>
                                    </div>
                                    <div class="home-metric-item">
                                        <span class="home-metric-value">{{ __('home.metric_verified') }}</span>
                                        <span class="home-metric-label">{{ __('home.metric_route') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="home-case-footer">
                                <a href="{{ locale_route('case-studies.show', ['slug' => 'thermoflow-hvac']) }}" class="home-case-link" id="btn-read-case-industrial">
                                    {{ __('home.read_case') }} <span class="arrow">→</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Pane 2: Software & SaaS Companies --}}
                <div class="home-case-pane" id="home-pane-software" role="tabpanel" aria-labelledby="tab-software">
                    <div class="home-case-card">
                        <div class="home-case-visual">
                            <img src="{{ asset('images/case-studies/finedge.png') }}" 
                                 alt="{{ __('home.case_saas_alt') }}" 
                                 loading="lazy">
                            <span class="home-case-badge">{{ __('home.tab_saas') }}</span>
                        </div>

                        <div class="home-case-article">
                            <div>
                                <div class="home-case-meta">
                                    <span><i class="bi bi-geo-alt"></i> {{ __('home.case_saas_place') }}</span>
                                    <span><i class="bi bi-clock"></i> {{ __('home.case_saas_time') }}</span>
                                </div>

                                <h3 class="home-case-heading">
                                    {{ __('home.case_saas_title') }}
                                </h3>

                                <p class="home-case-description">
                                    {{ __('home.case_saas_body') }}
                                </p>

                                <div class="home-case-metrics">
                                    <div class="home-metric-item">
                                        <span class="home-metric-value">280</span>
                                        <span class="home-metric-label">{{ __('home.metric_accounts') }}</span>
                                    </div>
                                    <div class="home-metric-item">
                                        <span class="home-metric-value">18</span>
                                        <span class="home-metric-label">{{ __('home.metric_leads') }}</span>
                                    </div>
                                    <div class="home-metric-item">
                                        <span class="home-metric-value">{{ __('home.metric_signed') }}</span>
                                        <span class="home-metric-label">{{ __('home.metric_channels') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="home-case-footer">
                                <a href="{{ locale_route('case-studies.show', ['slug' => 'cloudworks-analytics']) }}" class="home-case-link" id="btn-read-case-software">
                                    {{ __('home.read_case') }} <span class="arrow">→</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Pane 3: Distributor Verification --}}
                <div class="home-case-pane" id="home-pane-verification" role="tabpanel" aria-labelledby="tab-verification">
                    <div class="home-case-card">
                        <div class="home-case-visual">
                            <img src="{{ asset('images/case-studies/distributor-verification.png') }}" 
                                 alt="{{ __('home.case_ver_alt') }}" 
                                 loading="lazy">
                            <span class="home-case-badge">{{ __('home.tab_verification') }}</span>
                        </div>

                        <div class="home-case-article">
                            <div>
                                <div class="home-case-meta">
                                    <span><i class="bi bi-geo-alt"></i> {{ __('home.case_ver_place') }}</span>
                                    <span><i class="bi bi-clock"></i> {{ __('home.case_ver_time') }}</span>
                                </div>

                                <h3 class="home-case-heading">
                                    {{ __('home.case_ver_title') }}
                                </h3>

                                <p class="home-case-description">
                                    {{ __('home.case_ver_body') }}
                                </p>

                                <div class="home-case-metrics">
                                    <div class="home-metric-item">
                                        <span class="home-metric-value">13</span>
                                        <span class="home-metric-label">{{ __('home.metric_screened') }}</span>
                                    </div>
                                    <div class="home-metric-item">
                                        <span class="home-metric-value">5</span>
                                        <span class="home-metric-label">{{ __('home.metric_shortlisted') }}</span>
                                    </div>
                                    <div class="home-metric-item">
                                        <span class="home-metric-value">{{ __('home.metric_signed') }}</span>
                                        <span class="home-metric-label">{{ __('home.metric_partners') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="home-case-footer">
                                <a href="{{ locale_route('case-studies.show', ['slug' => 'coolair-systems']) }}" class="home-case-link" id="btn-read-case-verification">
                                    {{ __('home.read_case') }} <span class="arrow">→</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- All Case Studies Link --}}
            <div class="home-casestudy-all-link">
                <a href="{{ locale_route('case-studies') }}" id="link-explore-all-case-studies">
                    {{ __('home.explore_cases') }} <span>→</span>
                </a>
            </div>

        </div>
    </section>



    <section id="how_we_help" class="content-section animate-on-scroll">
        <div class="py-5 content">
            <span class="section-eyebrow">{{ __('home.capabilities') }}</span>
            <h2 class="section-title">{{ __('home.solutions') }}</h2>
            <div class="custom-underline"></div>

            <div class="row g-4 capabilities-grid">
                <!-- 1. Market Entry -->
                <div class="col-lg-4 col-md-6">
                    <div class="capability-card featured-card">
                        <div>
                            <div class="capability-icon">
                                <i class="bi bi-compass"></i>
                            </div>
                            <h3 class="capability-title">Market Entry</h3>
                            <p class="capability-desc">Evaluate real market demand and practical routes to market across Nigeria, Ghana, Kenya, and South Africa. Test viability before committing capital or opening local offices.</p>
                            <div class="capability-tags">
                                <span class="tag-item">Market entry strategy</span>
                                <span class="tag-dot">·</span>
                                <span class="tag-item">Demand validation</span>
                                <span class="tag-dot">·</span>
                                <span class="tag-item">Route to market</span>
                                <span class="tag-dot">·</span>
                                <span class="tag-item">Commercial viability</span>
                            </div>
                        </div>
                        <a href="{{ locale_route('services.market-entry') }}" class="capability-link">
                            Explore market entry <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <!-- 2. Market Demand Testing -->
                <div class="col-lg-4 col-md-6">
                    <div class="capability-card">
                        <div>
                            <div class="capability-icon">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>
                            <h3 class="capability-title">{{ __('home.outbound') }}</h3>
                            <p class="capability-desc">{{ __('home.outbound_body') }}</p>
                            <div class="capability-tags">
                                <span class="tag-item">{{ __('home.tag_buyers') }}</span>
                                <span class="tag-dot">·</span>
                                <span class="tag-item">{{ __('home.tag_outreach') }}</span>
                                <span class="tag-dot">·</span>
                                <span class="tag-item">{{ __('home.tag_demand') }}</span>
                                <span class="tag-dot">·</span>
                                <span class="tag-item">{{ __('home.tag_reporting') }}</span>
                            </div>
                        </div>
                        <a href="{{ locale_route('services.market-demand-testing') }}" class="capability-link">
                            Explore market demand testing <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <!-- 3. Distributor Verification -->
                <div class="col-lg-4 col-md-12">
                    <div class="capability-card">
                        <div>
                            <div class="capability-icon">
                                <i class="bi bi-shield-check"></i>
                            </div>
                            <h3 class="capability-title">Distributor Verification</h3>
                            <p class="capability-desc">Assess prospective distribution partners before committing to a commercial relationship. Verify their capabilities, market coverage, customer access and suitability for your business.</p>
                            <div class="capability-tags">
                                <span class="tag-item">Partner due diligence</span>
                                <span class="tag-dot">·</span>
                                <span class="tag-item">Capability assessment</span>
                                <span class="tag-dot">·</span>
                                <span class="tag-item">Market coverage</span>
                                <span class="tag-dot">·</span>
                                <span class="tag-item">Commercial fit</span>
                            </div>
                        </div>
                        <a href="{{ route('services.distributor-partner') }}" class="capability-link">
                            Explore partner verification <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="global_reach">
            <h2><strong>{{ __('home.reach') }}</strong> <span>{{ __('home.local') }}</span></h2>

            <div class="row justify-content-center text-center stats me-auto ms-auto mt-5">
                <div class="col-6 col-md-3 stat-box">
                    <div class="number" id="countries"></div>
                    <div class="label">{{ __('home.countries') }}</div>
                </div>
                <div class="col-6 col-md-3 stat-box">
                    <div class="number" id="businesses"></div>
                    <div class="label">{{ __('home.businesses') }}</div>
                </div>
                <div class="col-6 col-md-3 stat-box">
                    <div class="number" id="partnership"></div>
                    <div class="label">{{ __('home.partnership') }}</div>
                </div>
                <div class="col-6 col-md-3 stat-box">
                    <div class="number" id="network"></div>
                    <div class="label">{{ __('home.network') }}</div>
                </div>
            </div>
        </div>
    </section>



    <!-- Who We Help Section -->
    <section id="sectors" class="sectors-section content-section animate-on-scroll">
        <div class="container">
            <div class="sectors-header">
                <span class="section-eyebrow">{{ __('home.who') }}</span>
                <h2>{{ __('home.built_for') }}</h2>
                <p>{{ __('home.sector_intro') }}</p>
            </div>

            <div class="row g-4 justify-content-center">
                <!-- 1. Equipment and industrial manufacturers -->
                <div class="col-lg-6 col-md-6">
                    <div class="sector-card">
                        <div>
                            <div class="sector-icon"><i class="bi bi-tools"></i></div>
                            <h3 class="sector-title">{{ __('home.manufacturers') }}</h3>
                            <p class="sector-desc">{{ __('home.mfg_body') }}</p>
                            <ul class="sector-verticals">
                                <li><i class="bi bi-check-circle-fill"></i> {{ __('home.vertical_heavy') }}</li>
                                <li><i class="bi bi-check-circle-fill"></i> {{ __('home.vertical_hvac') }}</li>
                                <li><i class="bi bi-check-circle-fill"></i> {{ __('home.vertical_agri') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- 2. Software and SaaS companies -->
                <div class="col-lg-6 col-md-6">
                    <div class="sector-card">
                        <div>
                            <div class="sector-icon"><i class="bi bi-cpu"></i></div>
                            <h3 class="sector-title">{{ __('home.saas') }}</h3>
                            <p class="sector-desc">{{ __('home.saas_body') }}</p>
                            <ul class="sector-verticals">
                                <li><i class="bi bi-check-circle-fill"></i> {{ __('home.vertical_fintech') }}</li>
                                <li><i class="bi bi-check-circle-fill"></i> {{ __('home.vertical_logistics') }}</li>
                                <li><i class="bi bi-check-circle-fill"></i> {{ __('home.vertical_regtech') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sectors-cta-wrap">
                <a href="{{ locale_route('contact') }}" class="sectors-cta-btn">
                    <span>{{ __('home.contact_us') }}</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Why P23 Africa Section -->
    <section id="why_p23" class="why-section content-section animate-on-scroll">
        <div class="container">
            <div class="why-header">
                <span class="why-eyebrow">{{ __('home.advantage') }}</span>
                <h2>{{ __('home.why') }}</h2>
                <div class="why-tagline">{{ __('home.why_tagline') }}</div>
                <p class="why-lead">
                    {{ __('home.why_lead') }}
                </p>
            </div>

            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="why-card">
                        <div class="why-card-icon"><i class="bi bi-bullseye"></i></div>
                        <h3 class="why-card-title">{{ __('home.practical') }}</h3>
                        <p class="why-card-desc">{{ __('home.practical_body') }}</p>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="why-card">
                        <div class="why-card-icon"><i class="bi bi-people-fill"></i></div>
                        <h3 class="why-card-title">{{ __('home.relationship') }}</h3>
                        <p class="why-card-desc">{{ __('home.relationship_body') }}</p>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="why-card">
                        <div class="why-card-icon"><i class="bi bi-sliders"></i></div>
                        <h3 class="why-card-title">{{ __('home.flexible') }}</h3>
                        <p class="why-card-desc">{{ __('home.flexible_body') }}</p>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="why-card">
                        <div class="why-card-icon"><i class="bi bi-crosshair"></i></div>
                        <h3 class="why-card-title">{{ __('home.objectives') }}</h3>
                        <p class="why-card-desc">{{ __('home.objectives_body') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>


 





    <section class="insight-section content-section animate-on-scroll">
        <div class="">
            <h2>{{ __('home.insights') }}</h2>
            <div class="row insight-content">
                <div class="col-md-6 insight-image-wrapper">
                    <img src="{{ asset('images/insight-side.jpg') }}" loading='lazy' alt="Scolding Donald"
                        class="insight-image" />
                    <div class="bottom-bar"></div>
                </div>
                <div class="col-md-6 insight-text">
                    <p class="date">17th October 2026</p>
                    <h3><b> {{ __('home.guide') }}</b></h3>
                    <p class="description">
                        {{ __('home.guide_body') }}
                    </p>
                    <a href="{{ locale_route('resource-hub') }}" class="read-more">{{ __('home.read_more') }} <span>→</span></a>
                </div>
            </div>
        </div>
    </section>

    <section class="carousel-container content-section animate-on-scroll">
        <div class="slider">
            <!-- Main Set -->
            {{-- @foreach ($blogs as $blog)
                <div class="insight-card text-left card">
                    @if ($blog->pdf_path)
                        <button class="view-pdf-btn cursor-pointer bg-white border border-0 text-left"
                            data-pdf="{{ asset('storage/' . $blog->pdf_path) }}">
                        @else
                            <a href="{{ locale_route('resource-show', ['slug' => $blog->slug]) }}" class="text-decoration-none">
                    @endif
                    @if ($blog->image_path)
                        <img src="{{ asset('storage/' . $blog->image_path) }}" loading='lazy' alt="Card image">
                    @else
                        <img src="{{ asset('images/no-image.jpg') }}" loading='lazy' alt="No image available">
                    @endif
                    <div class="card-body">
                        <div class="date text-start w-100">
                            {{ \Carbon\Carbon::parse($blog->created_at)->format('l, F jS Y') }}</div>
                        <h5 class="text-start w-100">{{ $blog->translated('title') }}</h5>
                        <p class="text-start w-100"> {{ \Illuminate\Support\Str::limit($blog->translated('subtitle'), 138) }}</p>
                    </div>
                    @if (!$blog->pdf_path)
                        </a>
                    @else
                        </button>
                    @endif
                </div>
            @endforeach --}}
            <a href="{{ locale_route('resource-hub') }}" class="insight-card text-decoration-none">
                <img src="{{ asset('images/funding.jpg') }}" loading='lazy' alt="Card image">
                <div class="card-body">
                    <div class="date">2nd October 2026</div>
                    <h5>{{ __('home.insight_funding') }}</h5>
                    <p>{{ __('home.insight_funding_body') }}</p>
                </div>
            </a>

            <a href="{{ locale_route('resource-hub') }}" class="insight-card text-decoration-none">
                <img src="{{ asset('images/girl.jpg') }}" loading='lazy' alt="Card image">
                <div class="card-body">
                    <div class="date">10th October 2026</div>
                    <h5>{{ __('home.insight_buyers') }}</h5>
                    <p>{{ __('home.insight_buyers_body') }}</p>
                </div>
            </a>

            <a href="{{ locale_route('resource-hub') }}" class="insight-card text-decoration-none">
                <img src="{{ asset('images/plant.jpg') }}" loading='lazy' alt="Card image">
                <div class="card-body">
                    <div class="date">22nd September 2026</div>
                    <h5>{{ __('home.insight_agri') }}</h5>
                    <p>{{ __('home.insight_agri_body') }}</p>
                </div>
            </a>

            <a href="{{ locale_route('resource-hub') }}" class="insight-card text-decoration-none">
                <img src="{{ asset('images/carousel00.jpg') }}" loading='lazy' alt="Card image">
                <div class="card-body">
                    <div class="date">9th September 2026</div>
                    <h5>{{ __('home.insight_trends') }}</h5>
                    <p>{{ __('home.insight_trends_body') }}</p>
                </div>
            </a>

            <!-- Duplicate Set for Seamless Loop -->
            {{-- @foreach ($blogs as $blog)
                <div class="insight-card text-left card">
                    @if ($blog->pdf_path)
                        <button class="view-pdf-btn cursor-pointer bg-white border border-0 text-left"
                            data-pdf="{{ asset('storage/' . $blog->pdf_path) }}">
                        @else
                            <a href="{{ locale_route('resource-show', ['slug' => $blog->slug]) }}" class="text-decoration-none">
                    @endif
                    @if ($blog->image_path)
                        <img src="{{ asset('storage/' . $blog->image_path) }}" loading='lazy' alt="Card image">
                    @else
                        <img src="{{ asset('images/no-image.jpg') }}" loading='lazy' alt="No image available">
                    @endif
                    <div class="card-body">
                        <div class="date text-start w-100">
                            {{ \Carbon\Carbon::parse($blog->created_at)->format('l, F jS Y') }}</div>
                        <h5 class="text-start w-100">{{ $blog->translated('title') }}</h5>
                        <p class="text-start w-100"> {{ \Illuminate\Support\Str::limit($blog->translated('subtitle'), 138) }}</p>
                    </div>
                    @if (!$blog->pdf_path)
                        </a>
                    @else
                        </button>
                    @endif
                </div>
            @endforeach --}}

            <a href="{{ locale_route('resource-hub') }}" class="insight-card text-decoration-none">
                <img src="{{ asset('images/funding.jpg') }}" loading='lazy' alt="Card image">
                <div class="card-body">
                    <div class="date">2nd October 2026</div>
                    <h5>{{ __('home.insight_funding') }}</h5>
                    <p>{{ __('home.insight_funding_body') }}</p>
                </div>
            </a>

            <a href="{{ locale_route('resource-hub') }}" class="insight-card text-decoration-none">
                <img src="{{ asset('images/girl.jpg') }}" loading='lazy' alt="Card image">
                <div class="card-body">
                    <div class="date">10th October 2026</div>
                    <h5>{{ __('home.insight_buyers') }}</h5>
                    <p>{{ __('home.insight_buyers_body') }}</p>
                </div>
            </a>

            <a href="{{ locale_route('resource-hub') }}" class="insight-card text-decoration-none">
                <img src="{{ asset('images/plant.jpg') }}" loading='lazy' alt="Card image">
                <div class="card-body">
                    <div class="date">22nd September 2026</div>
                    <h5>{{ __('home.insight_agri') }}</h5>
                    <p>{{ __('home.insight_agri_body') }}</p>
                </div>
            </a>

            <a href="{{ locale_route('resource-hub') }}" class="insight-card text-decoration-none">
                <img src="{{ asset('images/carousel00.jpg') }}" loading='lazy' alt="Card image">
                <div class="card-body">
                    <div class="date">9th September 2026</div>
                    <h5>{{ __('home.insight_trends') }}</h5>
                    <p>{{ __('home.insight_trends_body') }}</p>
                </div>
            </a>
        </div>

        <div id="btn" class="mt-4">
            <a href="{{ locale_route('resource-hub') }}" class="btn">{{ __('home.more_hub') }}</a>
        </div>

        <div class="pdf-popup" id="pdfPopup">
            <div class="pdf-popup-content">
                <span class="close-popup">&times;</span>
                <a href="" class="download-btn" id="downloadPdf" download>
                    📥 {{ __('home.download_pdf') }}
                </a>
                <iframe class="pdf-viewer" id="pdfViewer" src="" frameborder="0"></iframe>
            </div>
        </div>
    </section>

    {{-- ========================================================
         HOMEPAGE FEATURED LEAD CTA: AFRICAN EXPANSION GUIDE
         ======================================================== --}}
    <section class="home-guide-cta-section content-section animate-on-scroll" id="african-expansion-guide" aria-label="African Expansion for Manufacturers">
        <div class="home-guide-cta-container">
            <div class="home-guide-grid">
                
                {{-- Left: Copy, Highlights & Actions --}}
                <div class="home-guide-content">
                    <span class="guide-kicker-pill">
                        <span class="guide-pill-dot"></span>
                        <i class="bi bi-file-earmark-pdf-fill"></i>
                        {{ __('home.guide_cta_pill') }}
                    </span>
                    
                    <h2 class="guide-heading">
                        {{ __('home.guide_cta_title') }}
                    </h2>
                    
                    <p class="guide-lead-text">
                        {{ __('home.guide_cta_subtitle') }}
                    </p>

                    <div class="guide-takeaways-list">
                        <div class="guide-takeaway-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>{{ __('home.guide_cta_bullet1') }}</span>
                        </div>
                        <div class="guide-takeaway-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>{{ __('home.guide_cta_bullet2') }}</span>
                        </div>
                        <div class="guide-takeaway-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>{{ __('home.guide_cta_bullet3') }}</span>
                        </div>
                    </div>

                    <div class="guide-actions-group">
                        <a href="{{ locale_route('lead-magnets.african-expansion.guide') }}" 
                           target="_blank" 
                           rel="noopener noreferrer" 
                           class="guide-btn-primary" 
                           id="home-guide-download-btn"
                           title="African Expansion for Manufacturers">
                            <i class="bi bi-cloud-arrow-down-fill"></i>
                            <span>{{ __('home.guide_cta_download') }}</span>
                        </a>

                        <a href="{{ locale_route('lead-magnets.african-expansion.guide') }}" 
                           target="_blank" 
                           rel="noopener noreferrer" 
                           class="guide-btn-secondary" 
                           id="home-guide-preview-btn"
                           title="Preview African Expansion for Manufacturers">
                            <i class="bi bi-eye-fill"></i>
                            <span>{{ __('home.guide_cta_preview') }}</span>
                        </a>
                    </div>

                    <div class="guide-meta-footnote">
                        <i class="bi bi-shield-check"></i>
                        <span>{{ __('home.guide_cta_meta') }}</span>
                    </div>
                </div>

                {{-- Right: Interactive Editorial 3D Guide Mockup --}}
                <div class="home-guide-visual">
                    <a href="{{ locale_route('lead-magnets.african-expansion.guide') }}" 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       class="guide-book-mockup" 
                       aria-label="African Expansion for Manufacturers"
                       title="African Expansion for Manufacturers">
                        <span class="guide-book-badge">FREE PDF</span>
                        
                        <div class="guide-book-header">
                            <div class="guide-book-brand">
                                <i class="bi bi-compass-fill"></i>
                                <span>P23 Africa Playbook</span>
                            </div>
                            <h3 class="guide-book-title">
                                African Expansion for Manufacturers
                            </h3>
                            <p class="guide-book-sub">
                                A Practical Field Guide to Market Entry, Distributor Network & Commercial Success
                            </p>
                        </div>

                        <div class="guide-book-preview-strip">
                            <div class="guide-strip-item">
                                <i class="bi bi-file-text-fill"></i>
                                <span>18-Page Practical Field Guide</span>
                            </div>
                            <div class="guide-strip-item">
                                <i class="bi bi-diagram-3-fill"></i>
                                <span>Partner Due Diligence Framework</span>
                            </div>
                            <div class="guide-strip-item">
                                <i class="bi bi-graph-up-arrow"></i>
                                <span>Real Demand Validation Methodology</span>
                            </div>
                        </div>

                        <div class="guide-book-footer">
                            <span class="guide-pages-count">2026 Edition • Free Access</span>
                            <span class="guide-action-cue">
                                <i class="bi bi-eye"></i> Click to Read
                            </span>
                        </div>
                    </a>
                </div>

            </div>
        </div>
    </section>
    <hr id="horiz">

    <!-- Closing Conversion CTA Section -->
    <section class="cta-closing-section content-section animate-on-scroll">
        <div class="container">
            <div class="cta-closing-inner">
                <span class="cta-pill">{{ __('home.cta_pill') }}</span>
                <h2>{{ __('home.cta') }}</h2>
                <p class="cta-desc">
                    {{ __('home.cta_body') }}
                </p>
                <div class="cta-prompt">{{ __('home.cta_prompt') }}</div>
                <div class="d-flex justify-content-center flex-wrap">
                    <a href="{{ locale_route('contact') }}" class="cta-btn-primary">
                        {{ __('home.book') }} <i class="bi bi-arrow-right"></i>
                    </a>
                    <a href="{{ locale_route('contact') }}" class="cta-btn-secondary">
                        {{ __('home.contact_team') }}
                    </a>
                </div>
            </div>
        </div>
    </section>






    <script>
        // Featured Case Studies Tab Switcher
        function switchHomeCaseTab(paneId, btn) {
            const buttons = document.querySelectorAll('.home-tab-btn');
            const panes = document.querySelectorAll('.home-case-pane');

            buttons.forEach(b => {
                b.classList.remove('active');
                b.setAttribute('aria-selected', 'false');
            });

            if (btn) {
                btn.classList.add('active');
                btn.setAttribute('aria-selected', 'true');
            }

            panes.forEach(pane => {
                pane.classList.remove('active');
            });

            const target = document.getElementById(paneId);
            if (target) {
                target.classList.add('active');
            }
        }

        // Attach event listeners
        document.addEventListener('DOMContentLoaded', function () {
            const homeTabButtons = document.querySelectorAll('.home-tab-btn');
            homeTabButtons.forEach(btn => {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const targetId = this.getAttribute('data-pane') || (this.getAttribute('data-target') ? this.getAttribute('data-target').replace('#', '') : '');
                    if (targetId) {
                        switchHomeCaseTab(targetId, this);
                    }
                });
            });
        });

        // Report Pop Up
        document.addEventListener('DOMContentLoaded', function() {
            const viewButtons = document.querySelectorAll('.view-pdf-btn');
            const popup = document.getElementById('pdfPopup');
            const pdfViewer = document.getElementById('pdfViewer');
            const downloadBtn = document.getElementById('downloadPdf');
            const closeBtn = document.querySelector('.close-popup');

            viewButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    const pdfUrl = this.getAttribute('data-pdf');
                    if (pdfViewer) pdfViewer.src = pdfUrl;
                    if (downloadBtn) downloadBtn.href = pdfUrl;
                    if (popup) popup.style.display = 'block';
                    document.body.style.overflow = 'hidden';
                });
            });

            if (closeBtn) {
                closeBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (popup) popup.style.display = 'none';
                    if (pdfViewer) pdfViewer.src = '';
                    document.body.style.overflow = '';
                });
            }

            if (popup) {
                popup.addEventListener('click', function(e) {
                    if (e.target === popup) {
                        popup.style.display = 'none';
                        if (pdfViewer) pdfViewer.src = '';
                        document.body.style.overflow = '';
                    }
                });
            }

            // Self-Hosted Autoplay + Loop Native HTML5 Video (No Native Controls, Optional Sound Toggle)
            const videoPlayer = document.getElementById('homeVideoPlayer');
            const soundBtn = document.getElementById('homeVideoSoundBtn');
            const soundLabel = document.getElementById('homeVideoSoundLabel');
            if (videoPlayer) {
                videoPlayer.muted = true;
                const ensurePlay = () => {
                    const p = videoPlayer.play();
                    if (p && typeof p.catch === 'function') {
                        p.catch(() => {});
                    }
                };
                ensurePlay();

                if ('IntersectionObserver' in window) {
                    const videoObserver = new IntersectionObserver((entries) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting) {
                                ensurePlay();
                            } else {
                                videoPlayer.pause();
                            }
                        });
                    }, { threshold: 0.15 });
                    videoObserver.observe(videoPlayer);
                }

                if (soundBtn && soundLabel) {
                    soundBtn.addEventListener('click', () => {
                        videoPlayer.muted = !videoPlayer.muted;
                        soundLabel.textContent = videoPlayer.muted ? 'Unmute' : 'Mute';
                        soundBtn.setAttribute('aria-label', videoPlayer.muted ? 'Unmute video' : 'Mute video');
                        soundBtn.setAttribute('aria-pressed', videoPlayer.muted ? 'false' : 'true');
                        ensurePlay();
                    });
                }
            }
        });
    </script>
@endsection
