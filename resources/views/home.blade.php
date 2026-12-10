<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
@include('partials.pwa-head')
<title>{{ $settings['site_name'] ?? 'No Pharmacy Name' }} - {{ $settings['tagline'] ?? 'Search for Generic and Branded Medicine' }}</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --red: #C01A1A;
    --red2: #CC1A1A;
    --dark-red: #8B1010;
    --green: #2E7D32;
    --dark-green: #1B5E20;
    --gray-light: #f5f5f5;
    --gray: #666;
    --border: #e0e0e0;
    --text: #222;
  }
  body { font-family: 'Open Sans', sans-serif; font-size: 14px; color: var(--text); background: #fff; }
  a { text-decoration: none; color: inherit; }

  /* TOP BAR */
  .top-bar { background: #fff; border-bottom: 1px solid var(--border); padding: 6px 40px; display: flex; justify-content: flex-end; align-items: center; gap: 20px; font-size: 12px; }
  .top-bar a { color: #333; font-weight: 600; display: flex; align-items: center; gap: 5px; }
  .top-bar a:hover { color: var(--red); }
  .top-bar .sep { color: #ccc; }
  .top-bar .social { display: flex; gap: 10px; margin-left: 10px; }
  .top-bar .social a { width: 24px; height: 24px; border-radius: 50%; background: #1877f2; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 11px; }
  .top-bar .social a.insta { background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fd5949 45%, #d6249f 60%, #285aeb 90%); }

  /* HEADER */
  .header { background: #fff; padding: 12px 40px; display: flex; align-items: center; gap: 20px; border-bottom: 1px solid var(--border); }
  .logo img { height: 60px; object-fit: contain; }
  .search-bar { flex: 1; display: flex; border: 2px solid var(--border); border-radius: 4px; overflow: hidden; max-width: 600px; margin: 0 20px; }
  .search-bar input { flex: 1; padding: 10px 16px; border: none; outline: none; font-size: 13px; color: #999; }
  .search-bar button { background: var(--red); border: none; padding: 0 20px; cursor: pointer; color: #fff; font-size: 16px; }
  .search-wrap { flex: 1; position: relative; max-width: 600px; margin: 0 20px; display: flex; }
  .search-wrap .search-bar { flex: 1; max-width: none; margin: 0; }
  .search-suggest { display: none; position: absolute; top: calc(100% + 4px); left: 0; right: 0; background: #fff; border: 1px solid var(--border); border-radius: 6px; box-shadow: 0 8px 24px rgba(0,0,0,.12); z-index: 1200; max-height: 420px; overflow-y: auto; }
  .search-suggest.open { display: block; }
  .search-suggest a { display: flex; align-items: center; gap: 12px; padding: 9px 14px; text-decoration: none; color: #333; border-bottom: 1px solid #f1f1f1; }
  .search-suggest a:last-child { border-bottom: none; }
  .search-suggest a:hover, .search-suggest a.active { background: #fff5f5; }
  .search-suggest .ss-img { width: 38px; height: 38px; flex: none; border-radius: 4px; background: #fafafa; display: flex; align-items: center; justify-content: center; overflow: hidden; color: #ccc; }
  .search-suggest .ss-img img { max-width: 100%; max-height: 100%; object-fit: contain; }
  .search-suggest .ss-main { flex: 1; min-width: 0; }
  .search-suggest .ss-name { font-size: 13px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .search-suggest .ss-name mark { background: none; color: var(--red); padding: 0; }
  .search-suggest .ss-sub { font-size: 11px; color: #888; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .search-suggest .ss-price { font-size: 12px; font-weight: 700; color: var(--red); flex: none; }
  .search-suggest .ss-all { justify-content: center; font-size: 12px; font-weight: 700; color: var(--red); }
  .search-suggest .ss-empty { padding: 12px 14px; font-size: 12px; color: #888; }
  .header-right { display: flex; align-items: center; gap: 18px; margin-left: auto; }
  .phone-box { display: flex; align-items: center; gap: 10px; }
  .phone-box .ph-icon { color: var(--red); font-size: 22px; }
  .phone-box span { font-family: 'Montserrat', sans-serif; font-weight: 700; font-size: 13px; color: var(--red); }
  .phone-box small { display: block; font-size: 11px; font-weight: 700; }
  .icon-btn { font-size: 20px; color: #555; cursor: pointer; }
  .cart-btn { display: flex; align-items: center; gap: 6px; font-family: 'Montserrat', sans-serif; font-weight: 700; }
  .cart-badge { background: var(--red); color: #fff; border-radius: 50%; width: 18px; height: 18px; font-size: 10px; display: flex; align-items: center; justify-content: center; }

  /* ── ADD-TO-CART TOAST + FLY ANIMATION ───────────────────────────────── */
  .cart-toast-container { position: fixed; top: 90px; right: 20px; z-index: 10000; display: flex; flex-direction: column; gap: 10px; pointer-events: none; }
  .cart-toast { background: #fff; border-left: 4px solid var(--red); box-shadow: 0 6px 22px rgba(0,0,0,0.15); border-radius: 6px; padding: 12px 16px; font-family: 'Montserrat', sans-serif; font-size: 13px; font-weight: 600; color: #222; display: flex; align-items: center; gap: 10px; min-width: 220px; max-width: 320px; opacity: 0; transform: translateX(30px); transition: opacity 0.3s ease, transform 0.3s ease; }
  .cart-toast.show { opacity: 1; transform: translateX(0); }
  .cart-toast i { color: #2e9e4f; font-size: 16px; flex-shrink: 0; }
  @media (max-width: 768px) {
    .cart-toast-container { top: auto; bottom: 20px; right: 12px; left: 12px; align-items: center; }
    .cart-toast { transform: translateY(20px); max-width: 100%; }
    .cart-toast.show { transform: translateY(0); }
  }
  .fly-to-cart-img { position: fixed; z-index: 10001; border-radius: 8px; object-fit: cover; pointer-events: none; transition: transform 0.7s cubic-bezier(.35,0,.25,1), opacity 0.7s ease-in; will-change: transform, opacity; }
  @keyframes cartBump { 0% { transform: scale(1); } 35% { transform: scale(1.4); } 65% { transform: scale(0.92); } 100% { transform: scale(1); } }
  #cartIcon.cart-bump { animation: cartBump 0.4s ease; color: var(--red); }

  /* NOTIFICATION DROPDOWN */
  .notif-wrapper { position: relative; display: flex; align-items: center; }
  .notif-badge { position: absolute; top: -6px; right: -6px; background: var(--red); color: #fff; border-radius: 50%; width: 16px; height: 16px; font-size: 9px; font-weight: 800; display: flex; align-items: center; justify-content: center; font-family: 'Montserrat', sans-serif; pointer-events: none; }
  .notif-dropdown { display: none; position: absolute; top: calc(100% + 14px); right: -12px; width: 320px; background: #fff; border-radius: 10px; box-shadow: 0 8px 32px rgba(0,0,0,0.15); border: 1px solid var(--border); z-index: 500; overflow: hidden; }
  .notif-dropdown.open { display: block; }
  .notif-dropdown::before { content: ''; position: absolute; top: -6px; right: 18px; width: 12px; height: 12px; background: #fff; border-left: 1px solid var(--border); border-top: 1px solid var(--border); transform: rotate(45deg); }
  .notif-header { display: flex; align-items: center; justify-content: space-between; padding: 14px 16px 12px; border-bottom: 1px solid var(--border); }
  .notif-header span { font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 13px; color: var(--text); }
  .notif-mark-all { font-size: 11px; color: var(--red); font-weight: 700; cursor: pointer; background: none; border: none; font-family: 'Open Sans', sans-serif; }
  .notif-mark-all:hover { text-decoration: underline; }
  .notif-list { max-height: 320px; overflow-y: auto; }
  .notif-list::-webkit-scrollbar { width: 4px; }
  .notif-list::-webkit-scrollbar-thumb { background: var(--red); border-radius: 4px; }
  .notif-item { display: flex; align-items: flex-start; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #f5f5f5; cursor: pointer; transition: background 0.15s; position: relative; }
  .notif-item:last-child { border-bottom: none; }
  .notif-item:hover { background: #fafafa; }
  .notif-item.unread { background: #fff8f8; }
  .notif-item.unread:hover { background: #fff3f3; }
  .notif-icon-wrap { flex-shrink: 0; width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 15px; }
  .notif-icon-wrap.order { background: #fff0e0; color: #e65100; }
  .notif-icon-wrap.promo { background: #fff0f0; color: var(--red); }
  .notif-icon-wrap.system { background: #e8f5e9; color: var(--green); }
  .notif-icon-wrap.wishlist { background: #fce4ec; color: #e91e63; }
  .notif-body { flex: 1; min-width: 0; }
  .notif-body p { font-size: 12px; color: var(--text); line-height: 1.45; margin-bottom: 3px; }
  .notif-body p strong { font-weight: 700; }
  .notif-time { font-size: 10px; color: #aaa; font-weight: 600; }
  .notif-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--red); flex-shrink: 0; margin-top: 5px; }
  .notif-empty { padding: 36px 16px; text-align: center; color: #bbb; font-size: 13px; }
  .notif-empty i { font-size: 32px; display: block; margin-bottom: 10px; color: #ddd; }
  .notif-footer { padding: 11px 16px; border-top: 1px solid var(--border); text-align: center; }
  .notif-footer a { font-size: 12px; font-weight: 700; color: var(--red); font-family: 'Montserrat', sans-serif; }
  .notif-footer a:hover { text-decoration: underline; }
  /* Priority / action-required notifications (pinned to the top) */
  .notif-icon-wrap.alert { background: #ffebee; color: #c62828; }
  .notif-item.pinned { background: #fff5f5; border-left: 3px solid var(--red); padding-left: 13px; }
  .notif-item.pinned:hover { background: #ffecec; }
  .notif-pin-tag { display: inline-flex; align-items: center; gap: 4px; font-family: 'Montserrat', sans-serif; font-size: 9px; font-weight: 800; letter-spacing: .4px; text-transform: uppercase; color: #fff; background: var(--red); border-radius: 3px; padding: 1px 6px; margin-bottom: 4px; }
  .notif-done-tag { display: inline-flex; align-items: center; gap: 4px; font-size: 9px; font-weight: 800; text-transform: uppercase; color: var(--green); margin-bottom: 3px; }
  .notif-deadline { display: block; font-size: 10px; font-weight: 700; color: #e65100; margin-bottom: 3px; }
  .notif-deadline.overdue { color: var(--red); }

  /* NAV */
  nav { background: var(--red); border-bottom: 2px solid var(--dark-red); }
  nav ul { display: flex; align-items: center; list-style: none; padding: 0 40px; }
  nav ul li { position: relative; }
  nav ul li > a { display: block; padding: 14px 16px; font-family: 'Montserrat', sans-serif; font-size: 13px; font-weight: 700; color: #fff; white-space: nowrap; }
  nav ul li > a:hover, nav ul li.active > a { color: #ffd600; }
  nav ul li > a .fa-chevron-down { font-size: 9px; margin-left: 4px; }

  /* HAMBURGER */
  .hamburger { display: none; background: none; border: none; cursor: pointer; padding: 10px 16px; color: #fff; font-size: 22px; margin-left: auto; }

  /* GREEN STRIP */
  .green-strip { background: var(--green); padding: 5px 40px; font-size: 11px; color: #fff; font-weight: 700; text-align: center; }

  /* BRANDS TICKER */
  .brands-ticker { background: #fff; padding: 16px 40px; border-bottom: 1px solid var(--border); }
  .brands-row { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: center; }
  .brand-logo { height: 36px; object-fit: contain; filter: grayscale(30%); opacity: 0.8; font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 13px; padding: 4px 10px; border-radius: 4px; display: inline-flex; align-items: center; }

  /* SECTION HEADERS */
  .section-header { padding: 40px 40px 20px; }
  .section-header h2 { font-family: 'Montserrat', sans-serif; font-size: 22px; font-weight: 800; color: var(--text); }
  .section-header p { color: var(--gray); font-size: 13px; margin-top: 4px; }

  /* CATEGORY GRID */
  .category-grid { display: flex; gap: 20px; padding: 0 40px 40px; overflow-x: auto; }
  .cat-item { text-align: center; flex: 0 0 120px; }
  .cat-circle { width: 120px; height: 120px; border-radius: 50%; background: #f5f5f5; display: flex; align-items: center; justify-content: center; overflow: hidden; margin: 0 auto 10px; border: 3px solid #eee; }
  .cat-circle img { width: 80px; height: 80px; object-fit: contain; }
  .cat-item span { font-family: 'Montserrat', sans-serif; font-weight: 700; font-size: 12px; color: var(--text); }

  /* PROMO BANNERS */
  .promo-banners { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; padding: 0 40px 40px; }
  .promo-banner { border-radius: 10px; overflow: hidden; display: flex; align-items: center; padding: 30px; min-height: 160px; }
  .promo-banner.red { background: var(--red); }
  .promo-banner.green-promo { background: var(--green); }
  .promo-banner.beige { background: #fff3e0; border: 2px solid #ffd700; }

  /* FEATURED BRANDS */
  .featured-brands { padding: 0 40px 40px; }
  .brands-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 12px; }
  .brand-card { border-radius: 8px; overflow: hidden; height: 130px; display: flex; align-items: center; justify-content: center; cursor: pointer; }
  .brand-card.orange { background: #e65100; }
  .brand-card.darkred { background: var(--dark-red); }
  .brand-card.darkgreen { background: var(--green); }
  .brand-card.white { background: #fff; border: 2px solid var(--border); }
  .brand-card.green { background: var(--green); }
  .brand-card.salmon { background: #fff; border: 2px solid var(--border); }
  .brand-card span { font-family: 'Montserrat', sans-serif; font-weight: 900; font-size: 18px; color: #fff; text-align: center; padding: 10px; }
  .brand-card.white span, .brand-card.salmon span { color: var(--text); }

  /* OMRON BANNER */
  .fw-banner { margin: 0 40px 40px; border-radius: 12px; overflow: hidden; }

  /* HOT DEALS */
  .hot-deals { padding: 0 40px 40px; }
  .count-block { background: #f5f5f5; border-radius: 6px; padding: 6px 12px; font-family: 'Montserrat', sans-serif; font-size: 22px; font-weight: 900; color: var(--red); }
  .count-label { font-size: 11px; color: var(--gray); font-weight: 600; }

  /* PRODUCT CAROUSELS */
  .product-carousel { display: flex; gap: 16px; overflow-x: auto; padding-bottom: 10px; }
  .product-card { flex: 0 0 200px; border: 1px solid var(--border); border-radius: 8px; overflow: hidden; background: #fff; transition: box-shadow 0.2s; }
  .product-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
  .product-img { height: 180px; display: flex; align-items: center; justify-content: center; background: #fafafa; padding: 16px; position: relative; }
  .product-img img { max-width: 140px; max-height: 140px; object-fit: contain; }
  .badge { position: absolute; top: 10px; left: 10px; background: var(--red); color: #fff; font-size: 10px; font-weight: 800; padding: 3px 8px; border-radius: 4px; font-family: 'Montserrat', sans-serif; }
  .badge.sale-badge { background: #e65100; }
  .product-info { padding: 12px; }
  .product-cat { font-size: 9px; font-weight: 800; color: var(--gray); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; }
  .product-name { font-family: 'Montserrat', sans-serif; font-size: 12px; font-weight: 700; color: var(--text); margin-bottom: 8px; line-height: 1.4; min-height: 34px; }
  .product-price { font-family: 'Montserrat', sans-serif; font-size: 16px; font-weight: 900; color: var(--red); margin-bottom: 10px; }
  .product-price .old-price { text-decoration: line-through; color: var(--gray); font-size: 12px; font-weight: 400; margin-right: 6px; }
  .qty-add { display: flex; align-items: center; gap: 8px; }
  .qty-btn { width: 28px; height: 28px; border: 2px solid var(--red); background: #fff; color: var(--red); font-size: 16px; font-weight: 800; border-radius: 4px; cursor: pointer; display: flex; align-items: center; justify-content: center; }
  .qty-input { width: 36px; text-align: center; border: 1px solid var(--border); border-radius: 4px; padding: 4px; font-weight: 700; }
  .add-cart-btn { flex: 1; background: var(--red); color: #fff; border: none; border-radius: 4px; padding: 8px; font-size: 11px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 5px; font-family: 'Montserrat', sans-serif; }
  .add-cart-btn:hover { background: var(--dark-red); }

  /* SECTION WITH SEE ALL */
  .section-row { display: flex; align-items: flex-end; justify-content: space-between; padding: 30px 40px 16px; }
  .section-row h2 { font-family: 'Montserrat', sans-serif; font-size: 22px; font-weight: 800; color: var(--red); }
  .section-row p { color: var(--gray); font-size: 12px; margin-top: 2px; }
  .see-all-btn { background: var(--green); color: #fff; font-family: 'Montserrat', sans-serif; font-weight: 700; font-size: 13px; padding: 10px 24px; border-radius: 6px; white-space: nowrap; }
  .see-all-btn:hover { background: var(--dark-green); }

  /* PAGINATION (All Products listing) */
  nav.pager { display: flex; justify-content: center; align-items: center; gap: 6px; margin-top: 32px; flex-wrap: wrap; background: #fff; border: 0; border-bottom: 0; padding: 0; }
  .pager a, .pager span { min-width: 38px; height: 38px; padding: 0 12px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #d9d9d9; border-radius: 4px; font-family: 'Open Sans', sans-serif; font-size: 13px; font-weight: 600; color: #444; background: #fff; transition: border-color .15s, color .15s; }
  .pager a:hover { border-color: #222; color: #222; background: #fff; }
  .pager .active { background: #fff; border-color: #222; color: #222; font-weight: 700; box-shadow: inset 0 -2px 0 #222; }
  .pager .disabled { color: #c4c4c4; background: #fff; border-color: #ececec; cursor: not-allowed; }
  .pager-info { text-align: center; color: #777; font-size: 12px; margin-top: 12px; }

  /* PRODUCT SECTION WRAPPER */
  .product-section { padding: 0 40px 40px; }
  .dual-row-wrap { padding: 0 40px 40px; }
  .dual-row-grid { display: grid; grid-template-columns: 280px repeat(4,1fr); gap: 16px; }
  .dual-row-bottom-grid { grid-column: 2 / span 4; display: grid; grid-template-columns: repeat(4,1fr); gap: 16px; margin-top: 4px; }

  /* MOST SOLD BADGE */
  .most-sold { background: var(--green); color: #fff; font-size: 10px; font-weight: 800; padding: 3px 8px; border-radius: 4px; font-family: 'Montserrat', sans-serif; position: absolute; top: 10px; left: 10px; }

  /* SCROLLBAR */
  .product-carousel::-webkit-scrollbar { height: 4px; }
  .product-carousel::-webkit-scrollbar-track { background: #f5f5f5; }
  .product-carousel::-webkit-scrollbar-thumb { background: var(--red); border-radius: 4px; }

  /* FEATURED PRODUCTS */
  .featured-section { background: var(--red); padding: 40px; margin-bottom: 40px; }
  .featured-section h2 { font-family: 'Montserrat', sans-serif; font-size: 22px; font-weight: 900; color: #fff; text-align: center; letter-spacing: 2px; margin-bottom: 24px; }
  .featured-section .product-carousel .product-card { background: rgba(255,255,255,0.95); }

  /* EXCLUSIVELY FOR YOU */
  .exclusively { text-align: center; padding: 30px 40px; }
  .exclusively h2 { font-family: 'Montserrat', sans-serif; font-size: 20px; font-weight: 900; color: var(--red); letter-spacing: 2px; }

  /* BLOGS */
  .blogs { padding: 0 40px 40px; }
  .blogs h2 { font-family: 'Montserrat', sans-serif; font-size: 20px; font-weight: 900; letter-spacing: 2px; text-align: center; margin-bottom: 24px; color: var(--text); }
  .blogs-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
  .blog-card { border: 1px solid var(--border); border-radius: 8px; overflow: hidden; }
  .blog-date { background: var(--red); color: #fff; width: 50px; height: 50px; display: flex; flex-direction: column; align-items: center; justify-content: center; font-family: 'Montserrat', sans-serif; font-size: 18px; font-weight: 900; min-width: 50px; }
  .blog-date small { font-size: 10px; font-weight: 700; }
  .blog-img { height: 150px; background: #f0f0f0; overflow: hidden; }
  .blog-img img { width: 100%; height: 100%; object-fit: cover; }
  .blog-body { padding: 14px; }
  .blog-body h4 { font-family: 'Montserrat', sans-serif; font-size: 14px; font-weight: 700; color: var(--text); margin-bottom: 8px; }
  .blog-body p { font-size: 12px; color: var(--gray); line-height: 1.5; }
  .blog-body .no-comments { font-size: 11px; color: #aaa; margin-top: 10px; }

  /* FOOTER */
  footer { background: #222; color: #aaa; padding: 50px 40px 30px; }
  .footer-top-bar { background: var(--green); padding: 14px 40px; display: flex; align-items: center; gap: 16px; }
  .footer-top-bar img { height: 40px; }
  .footer-top-bar span { color: #fff; font-family: 'Montserrat', sans-serif; font-weight: 700; font-size: 14px; }
  .footer-grid { display: grid; grid-template-columns: 1.5fr 1fr 1fr 1.2fr; gap: 40px; margin-bottom: 40px; }
  .footer-section h4 { font-family: 'Montserrat', sans-serif; font-size: 13px; font-weight: 800; color: #fff; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 16px; }
  .footer-section p, .footer-section a { font-size: 12px; color: #aaa; line-height: 2; display: block; }
  .footer-section a:hover { color: #fff; }
  .footer-section .label { font-weight: 700; color: #fff; font-size: 12px; margin-top: 10px; }
  .footer-social { display: flex; gap: 10px; margin-top: 16px; }
  .footer-social a { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; }
  .footer-social a.fb { background: #1877f2; color: #fff; }
  .footer-social a.ig { background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fd5949 45%, #d6249f 60%, #285aeb 90%); color: #fff; }
  .newsletter input { width: 100%; padding: 12px; border: 1px solid #555; background: #333; color: #fff; border-radius: 6px; margin-bottom: 10px; outline: none; font-size: 13px; }
  .subscribe-btn { background: var(--green); color: #fff; border: none; padding: 12px 24px; font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 13px; border-radius: 6px; cursor: pointer; width: 100%; }
  .footer-note { font-size: 11px; color: #777; margin-top: 10px; line-height: 1.6; }
  .footer-bottom { border-top: 1px solid #444; padding-top: 20px; display: flex; align-items: center; justify-content: space-between; }
  .footer-bottom p { font-size: 11px; color: #666; }
  .payment-icons { display: flex; gap: 8px; }
  .pay-icon { background: #fff; border-radius: 4px; padding: 4px 8px; font-size: 10px; font-weight: 800; color: #222; }

  /* FREE SHIPPING BAR */
  .shipping-bar { background: var(--green); color: #fff; padding: 10px; text-align: center; font-size: 13px; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 10px; position: sticky; bottom: 0; z-index: 100; }
  .shipping-bar a { color: #ffd600; font-weight: 800; }

  /* LOGIN MODAL */
  .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.55); z-index: 2000; align-items: center; justify-content: center; }
  .modal-overlay.open { display: flex; }
  .modal-box { background: #fff; border-radius: 12px; width: 100%; max-width: 400px; padding: 40px 36px 32px; position: relative; box-shadow: 0 12px 40px rgba(0,0,0,0.2); margin: 16px; }
  .modal-close { position: absolute; top: 14px; right: 18px; background: none; border: none; font-size: 20px; color: #888; cursor: pointer; line-height: 1; }
  .modal-close:hover { color: var(--red); }
  .modal-logo { text-align: center; margin-bottom: 20px; }
  .modal-logo span { font-family: 'Montserrat', sans-serif; font-weight: 900; font-size: 20px; color: var(--red); letter-spacing: 1px; }
  .modal-title { font-family: 'Montserrat', sans-serif; font-size: 16px; font-weight: 800; color: var(--text); text-align: center; margin-bottom: 6px; }
  .modal-subtitle { font-size: 12px; color: var(--gray); text-align: center; margin-bottom: 24px; }
  .modal-field { margin-bottom: 16px; }
  .modal-field label { display: block; font-size: 12px; font-weight: 700; color: #444; margin-bottom: 6px; font-family: 'Montserrat', sans-serif; }
  .modal-field input { width: 100%; padding: 11px 14px; border: 1.5px solid var(--border); border-radius: 6px; font-size: 13px; outline: none; transition: border-color 0.2s; font-family: 'Open Sans', sans-serif; }
  .modal-field input:focus { border-color: var(--red); }
  .modal-forgot { text-align: right; margin-top: -8px; margin-bottom: 20px; }
  .modal-forgot a { font-size: 11px; color: var(--red); font-weight: 600; }
  .modal-forgot a:hover { text-decoration: underline; }
  .modal-login-btn { width: 100%; background: var(--red); color: #fff; border: none; border-radius: 6px; padding: 13px; font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 14px; cursor: pointer; letter-spacing: 0.5px; transition: background 0.2s; }
  .modal-login-btn:hover { background: var(--dark-red); }
  .modal-divider { display: flex; align-items: center; gap: 10px; margin: 20px 0; }
  .modal-divider hr { flex: 1; border: none; border-top: 1px solid var(--border); }
  .modal-divider span { font-size: 11px; color: #aaa; white-space: nowrap; }
  .modal-register { text-align: center; font-size: 12px; color: var(--gray); }
  .modal-register a { color: var(--red); font-weight: 700; }
  .modal-register a:hover { text-decoration: underline; }

  /* REGISTER MODAL */
  .modal-box.wide { max-width: 540px; padding: 36px 40px 32px; max-height: 93vh; overflow-y: auto; }
  .modal-box.wide::-webkit-scrollbar { width: 4px; }
  .modal-box.wide::-webkit-scrollbar-thumb { background: var(--red); border-radius: 4px; }
  .reg-avatar-block { display: flex; flex-direction: column; align-items: center; gap: 10px; margin-bottom: 22px; }
  .reg-avatar-ring { width: 88px; height: 88px; border-radius: 50%; background: #f5f5f5; border: 2.5px dashed #d0d0d0; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative; cursor: pointer; transition: border-color 0.2s; }
  .reg-avatar-ring:hover { border-color: var(--red); }
  .reg-avatar-ring i { font-size: 32px; color: #ccc; }
  .reg-avatar-ring img { width: 100%; height: 100%; object-fit: cover; display: none; position: absolute; inset: 0; }
  .reg-avatar-ring .reg-cam-badge { position: absolute; bottom: 4px; right: 4px; background: var(--red); color: #fff; border-radius: 50%; width: 22px; height: 22px; display: flex; align-items: center; justify-content: center; font-size: 10px; }
  .reg-avatar-label { font-family: 'Montserrat', sans-serif; font-size: 11px; font-weight: 700; color: #888; letter-spacing: 0.5px; text-transform: uppercase; }
  .reg-avatar-hint { font-size: 10px; color: #bbb; }
  .reg-avatar-block input[type="file"] { display: none; }
  .reg-section-label { font-family: 'Montserrat', sans-serif; font-size: 10px; font-weight: 800; color: #bbb; text-transform: uppercase; letter-spacing: 1px; margin: 4px 0 14px; display: flex; align-items: center; gap: 8px; }
  .reg-section-label::before, .reg-section-label::after { content: ''; flex: 1; height: 1px; background: #ebebeb; }
  .modal-fields-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0 16px; }
  .modal-field { margin-bottom: 14px; }
  .modal-field label { display: block; font-size: 11px; font-weight: 700; color: #555; margin-bottom: 5px; font-family: 'Montserrat', sans-serif; letter-spacing: 0.3px; }
  .input-icon-wrap { position: relative; }
  .input-icon-wrap i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #bbb; font-size: 13px; pointer-events: none; }
  .input-icon-wrap input { width: 100%; padding: 10px 14px 10px 36px; border: 1.5px solid var(--border); border-radius: 6px; font-size: 13px; outline: none; transition: border-color 0.2s; font-family: 'Open Sans', sans-serif; background: #fafafa; }
  .input-icon-wrap input:focus { border-color: var(--red); background: #fff; }

  /* SHOW / HIDE PASSWORD TOGGLE */
  .pw-wrap { position: relative; }
  .pw-wrap input, .input-icon-wrap input.has-pw-toggle { padding-right: 42px !important; }
  .pw-toggle { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); width: 32px; height: 32px; background: none; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; border-radius: 6px; padding: 0; }
  .pw-toggle:hover { background: rgba(0,0,0,0.05); }
  .pw-toggle:focus-visible { outline: 2px solid var(--red); outline-offset: 1px; }
  /* override the left-aligned decorative icon rule inside .input-icon-wrap */
  .input-icon-wrap .pw-toggle i, .pw-toggle i { position: static; transform: none; left: auto; top: auto; color: #999; font-size: 14px; pointer-events: none; }
  .pw-toggle:hover i, .pw-toggle.active i { color: var(--red); }
  .modal-field textarea { width: 100%; padding: 10px 14px 10px 36px; border: 1.5px solid var(--border); border-radius: 6px; font-size: 13px; outline: none; resize: none; font-family: 'Open Sans', sans-serif; background: #fafafa; transition: border-color 0.2s; }
  .modal-field textarea:focus { border-color: var(--red); background: #fff; }
  .textarea-icon-wrap { position: relative; }
  .textarea-icon-wrap i { position: absolute; left: 12px; top: 12px; color: #bbb; font-size: 13px; pointer-events: none; }
  .textarea-icon-wrap textarea { padding-left: 36px; }

  @media (max-width: 560px) { .modal-fields-row { grid-template-columns: 1fr; } }

  /* FORM VALIDATION STYLES */
  .input-error { border-color: var(--red) !important; background: #fff5f5 !important; }
  .modal-alert-error { background: #fff0f0; border: 1px solid #ffc5c5; border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; font-size: 12px; color: var(--red); display: flex; flex-direction: column; gap: 4px; }
  .modal-alert-error i { margin-right: 5px; }
  @media (max-height: 680px) {
    .modal-box.wide { padding: 20px 28px 18px; }
    .reg-avatar-ring { width: 70px; height: 70px; }
    .modal-box.wide .modal-logo { margin-bottom: 8px; }
    .modal-box.wide .modal-subtitle { margin-bottom: 16px; }
    .modal-field { margin-bottom: 10px; }
  }

  /* IMAGE SLIDER */
  .image-slider { position: relative; width: 100%; height: 380px; overflow: hidden; background: #f5f5f5; }
  .slider-container { position: relative; width: 100%; height: 100%; }
  .slide { position: absolute; width: 100%; height: 100%; opacity: 0; transition: opacity 0.8s ease-in-out; top: 0; left: 0; }
  .slide.active { opacity: 1; }
  /* Hidden slides are stacked on top of each other; only the visible one may receive clicks. */
  .slide { pointer-events: none; }
  .slide.active { pointer-events: auto; }
  .slide-link { display: block; width: 100%; height: 100%; cursor: pointer; }
  .slide img { width: 100%; height: 100%; object-fit: cover; }
  .slider-controls { position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); display: flex; gap: 10px; z-index: 10; }
  .slider-dot { width: 12px; height: 12px; border-radius: 50%; background: rgba(255,255,255,0.5); cursor: pointer; border: 2px solid transparent; transition: all 0.3s; }
  .slider-dot.active { background: #fff; border-color: var(--red); }
  .slider-arrow { position: absolute; top: 50%; transform: translateY(-50%); background: rgba(0,0,0,0.5); color: #fff; border: none; padding: 12px 16px; font-size: 18px; cursor: pointer; z-index: 10; transition: background 0.3s; }
  .slider-arrow:hover { background: rgba(0,0,0,0.8); }
  .slider-arrow.prev { left: 20px; }
  .slider-arrow.next { right: 20px; }

  @media (max-width: 1024px) {
    .brands-grid { grid-template-columns: repeat(3, 1fr); }
    .footer-grid { grid-template-columns: 1fr 1fr; }
    .blogs-grid { grid-template-columns: 1fr 1fr; }
  }
  @media (max-width: 768px) {
    .top-bar { padding: 6px 8px; gap: 6px; flex-wrap: nowrap; justify-content: space-between; font-size: 10.5px; }
    .top-bar > a, .top-bar > form { flex: 0 1 auto; min-width: 0; }
    .top-bar a { white-space: nowrap; gap: 4px; }
    .top-bar .sep { display: inline; font-size: 10px; flex: 0 0 auto; }
    .top-bar .social { margin-left: 0; }
    .header { padding: 10px 16px; flex-wrap: wrap; gap: 10px; }
    .logo img { height: 44px; }
    .search-bar { order: 3; width: 100%; max-width: 100%; margin: 0; flex: none; }
    .search-wrap { order: 3; width: 100%; max-width: 100%; margin: 0; flex: none; }
    .header-right { margin-left: auto; gap: 12px; }
    .phone-box { display: none; }
    nav { position: relative; }
    nav ul { display: none; flex-direction: column; padding: 0; background: var(--red); position: absolute; top: 100%; left: 0; right: 0; z-index: 999; border-top: 2px solid var(--dark-red); }
    nav ul.open { display: flex; }
    nav ul li { width: 100%; border-bottom: 1px solid rgba(255,255,255,0.15); }
    nav ul li > a { padding: 14px 20px; font-size: 14px; display: block; width: 100%; }
    .hamburger { display: block; }
    .nav-inner { display: flex; align-items: center; padding: 0 16px; }
    .nav-brand { color: #fff; font-family: 'Montserrat', sans-serif; font-weight: 800; font-size: 14px; padding: 12px 0; }
    .green-strip { padding: 6px 8px; font-size: 9px; line-height: 1.4; display: flex; flex-wrap: nowrap; align-items: center; justify-content: center; gap: 5px; }
    .green-strip .strip-item { min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .green-strip .strip-location { flex: 1 1 auto; }
    .green-strip .strip-sep { flex: 0 0 auto; opacity: .7; }
    .image-slider { height: 200px; }
    .slider-arrow { padding: 8px 10px; font-size: 14px; }
    .brands-ticker { padding: 12px 16px; }
    .brands-row { gap: 10px; }
    .brand-logo { height: 26px; padding: 3px 6px; }
    .section-header { padding: 24px 16px 14px; }
    .section-header h2 { font-size: 18px; }
    .category-grid { padding: 0 16px 24px; gap: 12px; }
    .cat-item { flex: 0 0 90px; }
    .cat-circle { width: 80px; height: 80px; }
    .cat-circle i { font-size: 28px !important; }
    .promo-banners { grid-template-columns: 1fr; padding: 0 16px 24px; gap: 12px; }
    .promo-banner { padding: 20px; min-height: 130px; }
    .featured-brands, .section-header + .featured-brands { padding: 0 16px 24px; }
    .brands-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .brand-card { height: 100px; }
    .fw-banner { margin: 0 16px 24px; }
    .fw-banner > div { flex-direction: column !important; padding: 24px 20px !important; gap: 16px; text-align: center; }
    .fw-banner h2 { font-size: 18px !important; }
    .count-block { font-size: 16px; padding: 4px 8px; }
    .count-label { font-size: 9px; }
    .product-section { padding: 0 16px 24px; }
    .dual-row-wrap { padding: 0 16px 24px; }
    .dual-row-grid { grid-template-columns: 1fr; }
    .dual-row-bottom-grid { grid-column: 1; grid-template-columns: 1fr; margin-top: 0; }
    .dual-row-grid .product-card,
    .dual-row-bottom-grid .product-card { flex: none; width: 100%; }
    .product-card { flex: 0 0 160px; }
    .product-img { height: 150px; }
    .product-img img { max-width: 110px; max-height: 110px; }
    .section-row { padding: 20px 16px 12px; flex-direction: row; align-items: center; justify-content: space-between; gap: 10px; }
    .section-row .see-all-btn { margin-left: auto; flex-shrink: 0; }
    .section-row h2 { font-size: 18px; }
    .featured-head { justify-content: space-between !important; gap: 10px; }
    .featured-head h2 { text-align: left !important; font-size: 16px !important; letter-spacing: 1px !important; }
    .featured-head .featured-see-all { position: static !important; flex-shrink: 0; }
    .see-all-btn { font-size: 12px; padding: 8px 18px; }
    .featured-section { padding: 24px 16px; }
    .featured-section h2 { font-size: 18px; }
    .exclusively { padding: 24px 16px; }
    .exclusively h2 { font-size: 16px; }
    .blogs { padding: 0 16px 24px; }
    .blogs h2 { font-size: 16px; }
    .blogs-grid { grid-template-columns: 1fr; gap: 14px; }
    footer { padding: 30px 16px 20px; }
    .footer-grid { grid-template-columns: 1fr; gap: 24px; }
    .footer-bottom { flex-direction: column; gap: 12px; text-align: center; }
    .shipping-bar { font-size: 11px; padding: 8px 12px; gap: 6px; flex-wrap: wrap; }
  }
  @media (max-width: 340px) {
    .top-bar a i { display: none; }
  }
  @media (max-width: 400px) {
    .top-bar { padding: 6px 6px; gap: 4px; font-size: 10px; }
    .top-bar a i { font-size: 10px; }
    .product-card { flex: 0 0 145px; }
    .cat-item { flex: 0 0 76px; }
    .cat-circle { width: 70px; height: 70px; }
  }
</style>
</head>
<body>

<!-- TOP BAR -->
<div class="top-bar">
  <a href="{{ route('store.info') }}" class="store-finder"><i class="fas fa-map-marker-alt"></i> STORE INFO</a>
  <span class="sep">|</span>
  <a href="{{ route('order.myorders') }}" class="track-order"><i class="fas fa-truck"></i> MY ORDERS</a>
  <span class="sep">|</span>
  @guest
    <a href="#" id="loginBtn"><i class="fas fa-user"></i> LOG IN</a>
    <span class="sep">|</span>
    <a href="#" id="registerBtn"><i class="fas fa-user-plus"></i> REGISTER</a>
  @else
    <form method="POST" action="{{ route('logout') }}" id="logoutForm" style="margin:0;">
      @csrf
      <a href="#" onclick="event.preventDefault();document.getElementById('logoutForm').submit();" style="color:#333;font-weight:600;display:flex;align-items:center;gap:5px;">
        <i class="fas fa-sign-out-alt"></i> LOG OUT
      </a>
    </form>
  @endguest

</div>

<!-- HEADER -->
<div class="header">
  <div class="logo">
    <a href="{{ route('home') }}">
    <img src="{{ asset($settings['logo'] ?? 'images/logo.png') }}" alt="{{ $settings['site_name'] ?? 'No Pharmacy Name' }}">
</a>
  </div>
  
  <div class="search-wrap" id="searchWrap">
    <form action="{{ route('home') }}" method="GET" class="search-bar">
      <input type="text" name="query" id="searchInput" value="{{ $searchQuery ?? '' }}" placeholder="Search for Generic and Branded Medicine" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="searchSuggest">
      <button type="submit"><i class="fas fa-search"></i></button>
    </form>
    <div class="search-suggest" id="searchSuggest" role="listbox" data-url="{{ route('home.search.suggest') }}"></div>
  </div>
  <div class="header-right">
    <div class="phone-box">
      <i class="fas fa-phone-alt ph-icon"></i>
      <div>
        <small style="color:#555;font-size:10px;font-weight:600;">{{ $settings['phone_label'] ?? 'Call Us Now' }}</small>
        <span>{{ $settings['phone'] ?? 'No phone number available' }}</span>
      </div>
    </div>
    @auth
    <a href="{{ route('profile') }}" title="My Profile"><i class="fas fa-user icon-btn"></i></a>
    @else
    <a href="#" id="userIconLoginBtn" title="Log In" style="display:flex;align-items:center;"><i class="fas fa-user icon-btn"></i></a>
    @endauth

    {{-- NOTIFICATION HEART — dropdown only for logged-in users.
         Content is loaded from UserNotificationsController (JSON). --}}
    @auth
    <div class="notif-wrapper" id="notifWrapper"
         data-index-url="{{ route('notifications.index') }}"
         data-read-all-url="{{ route('notifications.readAll') }}"
         data-read-url="{{ route('notifications.read', ['notification' => '__ID__']) }}">
      <i class="far fa-heart icon-btn" id="notifToggle" title="Notifications" style="cursor:pointer;"></i>
      <span class="notif-badge" id="notifBadge" style="display:none;">0</span>
      <div class="notif-dropdown" id="notifDropdown">
        <div class="notif-header">
          <span><i class="far fa-heart" style="color:var(--red);margin-right:6px;"></i> Notifications</span>
          <button class="notif-mark-all" id="notifMarkAll">Mark all as read</button>
        </div>
        <div class="notif-list" id="notifList">
          <div class="notif-empty"><i class="fas fa-spinner fa-spin"></i>Loading…</div>
        </div>
        <div class="notif-footer" id="notifFooter" style="display:none;">
          <a href="#" id="notifViewAll">View all notifications</a>
        </div>
      </div>
    </div>
    @else
    <i class="far fa-heart icon-btn" title="Log in to see notifications"></i>
    @endauth
    <a href="{{ route('cart.index') }}" class="cart-btn">
      <div style="position:relative;">
        <i class="fas fa-shopping-cart icon-btn" id="cartIcon"></i>
        <div class="cart-badge" style="position:absolute;top:-8px;right:-8px;">0</div>
      </div>
    </a>
  </div>
</div>

<!-- NAV -->
<nav>
  <div class="nav-inner">
    <span class="nav-brand" style="display:none" id="nav-brand-label">{{ $settings['site_name'] ?? 'NO PHARMACY NAME' }}</span>
    <button class="hamburger" id="hamburgerBtn" aria-label="Toggle menu">
      <i class="fas fa-bars"></i>
    </button>
  </div>
  <ul id="navMenu">
    <li>
      <a href="{{ route('home') }}" class="{{ !request()->filled('category_id') && !request()->filled('query') ? 'active' : '' }}">HOME</a>
    </li>
    @forelse(($categories ?? []) as $cat)
      <li class="{{ request('category_id') == $cat->id ? 'active' : '' }}">
        <a href="{{ route('home', ['category_id' => $cat->id]) }}">
          {{ strtoupper($cat->name ?? '') }}
        </a>
      </li>
    @empty
      @for($i = 0; $i < 6; $i++)
        <li>
          <a href="#">{{ 'NO CATEGORIES' ?? '' }}</a>
        </li>
      @endfor
    @endforelse
  </ul>
</nav>

<script>
  (function() {
    var btn = document.getElementById('hamburgerBtn');
    var menu = document.getElementById('navMenu');
    var label = document.getElementById('nav-brand-label');
    if (btn && menu) {
      btn.addEventListener('click', function() {
        menu.classList.toggle('open');
        var icon = btn.querySelector('i');
        icon.className = menu.classList.contains('open') ? 'fas fa-times' : 'fas fa-bars';
      });
    }
    function checkWidth() {
      if (window.innerWidth <= 768) { if (label) label.style.display = 'block'; }
      else { if (label) label.style.display = 'none'; if (menu) menu.classList.remove('open'); var icon = btn && btn.querySelector('i'); if (icon) icon.className = 'fas fa-bars'; }
    }
    checkWidth(); window.addEventListener('resize', checkWidth);
  })();
</script>

<!-- GREEN ADDRESS STRIP -->
<div class="green-strip">
  <span class="strip-item strip-location">{{ $settings['location_strip'] ?? 'No location available' }}</span>
  <span class="strip-sep">|</span>
  <span class="strip-item"><i class="fas fa-phone-alt"></i> {{ $settings['phone'] ?? 'No phone number available' }}</span>
  <span class="strip-sep">|</span>
  <span class="strip-item"><i class="fas fa-clock"></i> {{ $settings['working_hours'] ?? 'No working hours available' }}</span>
</div>

@php
  // ── Homepage sections ────────────────────────────────────────────────────
  // Defined right here — no `sections` table. The products for each key are
  // chosen in HomeController::sectionQuery(). To rename a section or change its
  // subtitle, edit it below.
  $homeSections = [
    'hot_deals'    => ['title' => 'Hot Deals of the Month', 'subtitle' => 'View Our Hot Deals Products of the Month'],
    'sale'         => ['title' => 'Sale',                   'subtitle' => 'Great Deals, Healthy Savings – Shop & Save at Our Pharmacy!'],
    'promo_packs'  => ['title' => 'Promo Packs',            'subtitle' => 'Exclusive Value Packs – Bundled Savings on Customer Favorites'],
    'best_sellers' => ['title' => 'Best Sellers',           'subtitle' => 'Discover our best-selling products, loved and trusted by our customers'],
    'new_products' => ['title' => 'New Products',           'subtitle' => 'All our new arrivals in an exclusive brand selection'],
    'generics'     => ['title' => 'Pharmacy Generics',      'subtitle' => 'All our new arrivals in a exclusive brand selection'],
    'featured'     => ['title' => 'Featured Products',      'subtitle' => ''],
  ];

  // "See all products" link: same seed keeps random sections identical on the listing page.
  $seeAll = fn (string $key) => route('home', ['home_section' => $key, 'seed' => $seed ?? null]);

  // New Products & Pharmacy Generics use a top row (first 4) and bottom row (next 4).
  $sp = fn (string $key) => collect($sectionProducts[$key] ?? []);
  $new_products_top      = $sp('new_products')->take(4)->values();
  $new_products_bottom   = $sp('new_products')->slice(4)->values();
  $generics_top          = $sp('generics')->take(4)->values();
  $generics_bottom       = $sp('generics')->slice(4)->values();
@endphp

@if(isset($searchResults))
  @php
    // ── 50 products per page ────────────────────────────────────────────
    // Works whether the controller passes a paginator or a plain collection.
    $perPage = 50;
    if ($searchResults instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
      $totalItems  = $searchResults->total();
      $currentPage = $searchResults->currentPage();
      $lastPage    = $searchResults->lastPage();
      $pageItems   = $searchResults->getCollection();
    } else {
      $all         = collect($searchResults);
      $totalItems  = $all->count();
      $lastPage    = max(1, (int) ceil($totalItems / $perPage));
      $currentPage = min(max(1, (int) request('page', 1)), $lastPage);
      $pageItems   = $all->forPage($currentPage, $perPage)->values();
    }

    // Number window: always 5 numbers, no "...". It stays on 1-5 until the
    // 5th page is reached, then moves to 5-9, then 9-13, and so on.
    $windowStart = (int) (floor(($currentPage - 1) / 4) * 4) + 1;
    $windowStart = max(1, min($windowStart, $lastPage - 4));
    $windowEnd   = min($lastPage, $windowStart + 4);
    $pageUrl     = fn (int $n) => request()->fullUrlWithQuery(['page' => $n]);
  @endphp

  <div class="section-header">
    @if(request()->filled('query'))
      <h2>Search Results for "{{ $searchQuery }}"</h2>
    @elseif(isset($selectedCategory))
      <h2>Category: {{ $selectedCategory->name }}</h2>
    @elseif(isset($selectedSection))
      <h2>{{ $homeSections[$selectedSection]['title'] ?? 'All Products' }}</h2>
    @elseif(isset($selectedBrand))
      <h2>Brand: {{ $selectedBrand->name }}</h2>
    @else
      <h2>All Products</h2>
    @endif
    <p>Found {{ $totalItems }} matching items</p>
  </div>

  <div style="padding: 0 40px 40px;">
    @if($totalItems === 0)
      <div style="text-align: center; padding: 60px 20px; color: var(--gray);">
        <i class="fas fa-search" style="font-size: 48px; margin-bottom: 15px; color: #ccc;"></i>
        <p style="font-size: 16px; font-weight: 600;">No medicines found under this view.</p>
        <p style="font-size: 13px; margin-top: 5px;">Please check back later or modify your query keywords.</p>
        <a href="{{ route('home') }}" class="see-all-btn" style="display: inline-block; margin-top: 20px; float: none;">Clear Filter</a>
      </div>
    @else
      <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px;">
        @foreach($pageItems as $product)
          @include('partials.product-card', ['product' => $product])
        @endforeach
      </div>

      @if($lastPage > 1)
        <nav class="pager" aria-label="Product pages">
          @if($currentPage > 1)
            <a href="{{ $pageUrl($currentPage - 1) }}" aria-label="Previous page"><i class="fas fa-chevron-left"></i></a>
          @else
            <span class="disabled"><i class="fas fa-chevron-left"></i></span>
          @endif

          @for($i = $windowStart; $i <= $windowEnd; $i++)
            @if($i === $currentPage)
              <span class="active" aria-current="page">{{ $i }}</span>
            @else
              <a href="{{ $pageUrl($i) }}">{{ $i }}</a>
            @endif
          @endfor

          @if($currentPage < $lastPage)
            <a href="{{ $pageUrl($currentPage + 1) }}" aria-label="Next page"><i class="fas fa-chevron-right"></i></a>
          @else
            <span class="disabled"><i class="fas fa-chevron-right"></i></span>
          @endif
        </nav>
        <p class="pager-info">
          Showing {{ (($currentPage - 1) * $perPage) + 1 }}–{{ min($currentPage * $perPage, $totalItems) }} of {{ $totalItems }} products
        </p>
      @endif
    @endif
  </div>
@else
  <div class="image-slider">
  <div class="slider-container">
    @forelse(($sliders ?? []) as $index => $slide)
      <div class="slide {{ $index === 0 ? 'active' : '' }}">
        @if($slide->product_id)
          {{-- Clicking the slide opens the product assigned to it --}}
          <a href="{{ route('product.show', $slide->product_id) }}" class="slide-link" aria-label="{{ $slide->alt ?: 'View product' }}">
            <img src="{{ asset($slide->image ?? '') }}" alt="{{ $slide->alt ?? '' }}">
          </a>
        @else
          <img src="{{ asset($slide->image ?? '') }}" alt="{{ $slide->alt ?? '' }}">
        @endif
      </div>
    @empty
      <div class="slide active" style="display:flex;align-items:center;justify-content:center;background:#f5f5f5;height:100%;">
        <span style="color:#bbb;font-size:13px;">No banner available</span>
      </div>
    @endforelse
  </div>
  <button class="slider-arrow prev" onclick="changeSlide(-1)" title="Previous"><i class="fas fa-chevron-left"></i></button>
  <button class="slider-arrow next" onclick="changeSlide(1)" title="Next"><i class="fas fa-chevron-right"></i></button>
  <div class="slider-controls">
    @foreach(($sliders ?? []) as $index => $slide)
      <span class="slider-dot {{ $index === 0 ? 'active' : '' }}" onclick="currentSlide({{ $index + 1 }})" title="Slide {{ $index + 1 }}"></span>
    @endforeach
  </div>
</div>

<script>
let currentIndex = 1, autoplayTimer;
function showSlide(n) {
  const slides = document.querySelectorAll('.slide');
  const dots = document.querySelectorAll('.slider-dot');
  if (!slides.length) return;
  if (n > slides.length) currentIndex = 1;
  if (n < 1) currentIndex = slides.length;
  slides.forEach(s => s.classList.remove('active'));
  dots.forEach(d => d.classList.remove('active'));
  if (slides[currentIndex - 1]) slides[currentIndex - 1].classList.add('active');
  if (dots[currentIndex - 1]) dots[currentIndex - 1].classList.add('active');
}
function changeSlide(n) { clearTimeout(autoplayTimer); showSlide(currentIndex += n); autoplay(); }
function currentSlide(n) { clearTimeout(autoplayTimer); showSlide(currentIndex = n); autoplay(); }
function autoplay() { autoplayTimer = setTimeout(() => { currentIndex++; showSlide(currentIndex); autoplay(); }, 4000); }
showSlide(currentIndex); autoplay();
</script>

<!-- BRAND LOGOS — loaded via Brand::ticker() scope -->
<div class="brands-ticker">
  <div class="brands-row">
    @forelse(($tickerBrands ?? []) as $brand)
      <a href="{{ route('home', ['brand_id' => $brand->id]) }}" title="View {{ $brand->name ?? 'brand' }} products">
        <img class="brand-logo" src="{{ asset($brand->ticker_image ?? '') }}" alt="{{ $brand->name ?? '' }}">
      </a>
    @empty
      <span style="color:#bbb;font-size:12px;">No brands available</span>
    @endforelse
  </div>
</div>

<!-- SHOP BY CATEGORY -->
<div class="section-header">
  <h2>Shop by Category</h2>
  <p>View all products per category</p>
</div>
<div class="category-grid">
  @forelse(($categories ?? []) as $cat)
    <div class="cat-item">
      <a href="{{ route('home', ['category_id' => $cat->id]) }}">
        <div class="cat-circle" style="background:{{ $cat->bg_color ?? '#f5f5f5' }};">
          <i class="{{ $cat->icon_class ?? 'fas fa-pills' }}" style="font-size:40px;color:{{ $cat->icon_color ?? '#ccc' }};"></i>
        </div>
        <span>{{ $cat->name ?? '' }}</span>
      </a>
    </div>
  @empty
      @for($i = 0; $i < 7; $i++)
    <div class="cat-item">
      <div class="cat-circle"><i class="fas fa-pills" style="font-size:40px;color:#ccc;"></i></div>
      <span style="color:#bbb;">No categories</span>
    </div>
    @endfor
  @endforelse
</div>

@php
  // Ordered promo banners: slots 1 & 2 go in the two-tile row below,
  // slot 3 replaces the old "Smart Refills" banner further down the page.
  $promoList  = collect($promoBanners ?? [])->sortBy('sort_order')->values();
  $promoThird = $promoList->get(2);
@endphp

<!-- PROMO BANNERS -->
<div class="promo-banners">
  @forelse($promoList->take(2) as $banner)
    <div class="promo-banner {{ $banner->type ?? '' }}" style="gap:20px;justify-content:space-between;padding:0;">
      <img src="{{ $banner->image ?? '' }}" alt="{{ $banner->alt ?? '' }}" style="width:100%;height:100%;object-fit:cover;border-radius:10px;">
    </div>
  @empty
  @for($i = 0; $i < 2; $i++)
    <div class="promo-banner" style="background:#f5f5f5;justify-content:center;color:#bbb;">No promo banners</div>
    @endfor
  @endforelse
</div>

<!-- FEATURED BRANDS — loaded via Brand::featured() scope -->
<div class="section-header">
  <h2>Featured Brands</h2>
  <p>All our exclusive brand selection</p>
</div>
<div class="featured-brands">
  <div class="brands-grid">
    @forelse(($featuredBrands ?? []) as $brand)
      <a href="{{ route('home', ['brand_id' => $brand->id]) }}" class="brand-card {{ $brand->featured_color ?? '' }}" title="View {{ $brand->name ?? 'brand' }} products">
        <img src="{{ asset($brand->featured_image ?? '') }}" alt="{{ $brand->name ?? '' }}" style="width:100%;height:100%;object-fit:cover;">
      </a>
    @empty
    @for($i = 0; $i < 6; $i++)
      <div class="brand-card white"><span>No brands available</span></div>
      @endfor
    @endforelse
  </div>
</div>

<!-- OMRON BANNER -->
@if($fbanner_1)
<div class="fw-banner">
  <div style="border-radius:12px;padding:0;min-height:220px;overflow:hidden;">
    <img src="{{ $fbanner_1->image }}" alt="{{ $fbanner_1->alt }}" style="width:100%;height:100%;object-fit:cover;display:block;">
  </div>
</div>
@else
<div class="fw-banner">
  <div style="border-radius:12px;padding:0;min-height:220px;overflow:hidden;">
  <div class="promo-banner" style="background:#f5f5f5;justify-content:center;color:#bbb;">No promo banners</div>  
  </div>
</div>
@endif

<!-- HOT DEALS OF THE MONTH — new this month, from brands with many products -->
<div style="padding: 0 40px 40px;">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
    <div>
      <h2 style="font-family:'Montserrat',sans-serif;font-size:22px;font-weight:800;color:var(--red);">{{ $homeSections['hot_deals']['title'] }}</h2>
      <p style="color:var(--gray);font-size:12px;">{{ $homeSections['hot_deals']['subtitle'] }}</p>
    </div>
    <a href="{{ $seeAll('hot_deals') }}" class="see-all-btn">See all products</a>
  </div>
  <div class="product-carousel">
    @forelse($sectionProducts['hot_deals'] ?? [] as $product)
      @include('partials.product-card', ['product' => $product, 'showQty' => true])
    @empty
      @for($i = 0; $i < 5; $i++)
        <div class="product-card">
          <div class="product-img"><i class="fas fa-box-open" style="font-size:40px;color:#ddd;"></i></div>
          <div class="product-info">
            <div class="product-cat">&nbsp;</div>
            <div class="product-name" style="color:#ccc;">No product available</div>
            <div class="product-price" style="color:#ccc;">—</div>
          </div>
        </div>
      @endfor
    @endforelse
  </div>
</div>

<!-- RITEMED BANNER -->
@if($fbanner_2)
<div class="fw-banner">
  <div style="border-radius:12px;padding:0;min-height:220px;overflow:hidden;">
    <img src="{{ $fbanner_2->image }}" alt="{{ $fbanner_2->alt }}" style="width:100%;height:100%;object-fit:cover;display:block;">
  </div>
</div>
@else
  <div class="fw-banner">
  <div style="border-radius:12px;padding:0;min-height:220px;overflow:hidden;">
    <img src="https://www.bticino.ph/modules/custom/legrand_ecat/assets/img/no-image.png" alt="No image available" style="width:100%;height:100%;object-fit:cover;display:block;">
  </div>
</div>
@endif

<!-- SALE — cheap products (under ₱50), lowest price first -->
<div class="section-row">
  <div>
    <h2>{{ $homeSections['sale']['title'] }}</h2>
    <p>{{ $homeSections['sale']['subtitle'] }}</p>
  </div>
  <a href="{{ $seeAll('sale') }}" class="see-all-btn">See all products</a>
</div>
<div class="product-section">
  <div class="product-carousel">
    @forelse($sectionProducts['sale'] ?? [] as $product)
      @include('partials.product-card', ['product' => $product])
    @empty
      @for($i = 0; $i < 6; $i++)
        <div class="product-card">
          <div class="product-img"><i class="fas fa-box-open" style="font-size:40px;color:#ddd;"></i></div>
          <div class="product-info">
            <div class="product-cat">&nbsp;</div>
            <div class="product-name" style="color:#ccc;">No product available</div>
            <div class="product-price" style="color:#ccc;">—</div>
          </div>
        </div>
      @endfor
    @endforelse
  </div>
</div>

<!-- PROMO PACKS — products with "Promo" in the name, most sold first -->
<div class="section-row">
  <div>
    <h2 style="color:var(--text);">{{ $homeSections['promo_packs']['title'] }}</h2>
    <p>{{ $homeSections['promo_packs']['subtitle'] }}</p>
  </div>
  <a href="{{ $seeAll('promo_packs') }}" class="see-all-btn">See all products</a>
</div>
<div class="product-section">
  <div class="product-carousel">
    @forelse($sectionProducts['promo_packs'] ?? [] as $product)
      @include('partials.product-card', ['product' => $product])
    @empty
      @for($i = 0; $i < 6; $i++)
        <div class="product-card">
          <div class="product-img"><i class="fas fa-box-open" style="font-size:40px;color:#ddd;"></i></div>
          <div class="product-info">
            <div class="product-cat">&nbsp;</div>
            <div class="product-name" style="color:#ccc;">No product available</div>
            <div class="product-price" style="color:#ccc;">—</div>
          </div>
        </div>
      @endfor
    @endforelse
  </div>
</div>

<!-- ALAXAN BANNER -->
@if($fbanner_3)
<div class="fw-banner">
  <div style="border-radius:12px;padding:0;min-height:200px;overflow:hidden;">
    <img src="{{ $fbanner_3->image }}" alt="{{ $fbanner_3->alt }}" style="width:100%;height:100%;object-fit:cover;display:block;">
  </div>
</div>
@else
<div class="fw-banner">
  <div style="border-radius:12px;padding:0;min-height:200px;overflow:hidden;">
    <img src="https://www.bticino.ph/modules/custom/legrand_ecat/assets/img/no-image.png" alt="No image available" style="width:100%;height:100%;object-fit:cover;display:block;">
  </div>
</div>
@endif

<!-- BEST SELLERS — most sold this month -->
<div class="section-row">
  <div>
    <h2 style="color:var(--text);">{{ $homeSections['best_sellers']['title'] }}</h2>
    <p>{{ $homeSections['best_sellers']['subtitle'] }}</p>
  </div>
  <a href="{{ $seeAll('best_sellers') }}" class="see-all-btn">See all products</a>
</div>
<div class="product-section">
  <div class="product-carousel">
    @forelse($sectionProducts['best_sellers'] ?? [] as $product)
      @include('partials.product-card', ['product' => $product])
    @empty
      @for($i = 0; $i < 6; $i++)
        <div class="product-card">
          <div class="product-img"><i class="fas fa-box-open" style="font-size:40px;color:#ddd;"></i></div>
          <div class="product-info">
            <div class="product-cat">&nbsp;</div>
            <div class="product-name" style="color:#ccc;">No product available</div>
            <div class="product-price" style="color:#ccc;">—</div>
          </div>
        </div>
      @endfor
    @endforelse
  </div>
</div>

<!-- NEW PRODUCTS — newest first, split into top/bottom rows -->
<div class="section-row">
  <div>
    <h2>{{ $homeSections['new_products']['title'] }}</h2>
    <p>{{ $homeSections['new_products']['subtitle'] }}</p>
  </div>
  <a href="{{ $seeAll('new_products') }}" class="see-all-btn">See all products</a>
</div>
<div class="dual-row-wrap">
  <div class="dual-row-grid">
    <div style="border:2px solid var(--red);border-radius:8px;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:280px;background:#fff;overflow:hidden;">
      <img src="{{ !empty($cardImage_1?->image) ? (\Illuminate\Support\Str::startsWith($cardImage_1->image, ['http://', 'https://']) ? $cardImage_1->image : asset($cardImage_1->image)) : 'https://www.bticino.ph/modules/custom/legrand_ecat/assets/img/no-image.png' }}" alt="{{ $cardImage_1?->alt ?: $homeSections['new_products']['title'] }}" style="width:100%;height:100%;min-height:280px;object-fit:cover;display:block;">
    </div>
    @forelse($new_products_top as $product)
      @include('partials.product-card', ['product' => $product, 'imgHeight' => '150px'])
    @empty
      @for($i = 0; $i < 4; $i++)
        <div class="product-card">
          <div class="product-img" style="height:150px;"><i class="fas fa-box-open" style="font-size:36px;color:#ddd;"></i></div>
          <div class="product-info">
            <div class="product-cat">&nbsp;</div>
            <div class="product-name" style="color:#ccc;">No product available</div>
            <div class="product-price" style="color:#ccc;">—</div>
          </div>
        </div>
      @endfor
    @endforelse
    <div class="dual-row-bottom-grid">
      @forelse($new_products_bottom as $product)
        @include('partials.product-card', ['product' => $product, 'imgHeight' => '130px'])
      @empty
        @for($i = 0; $i < 4; $i++)
          <div class="product-card">
          <div class="product-img" style="height:130px;"><i class="fas fa-box-open" style="font-size:32px;color:#ddd;"></i></div>
          <div class="product-info">
            <div class="product-cat">&nbsp;</div>
            <div class="product-name" style="color:#ccc;">No product available</div>
            <div class="product-price" style="color:#ccc;">—</div>
          </div>
        </div>
        @endfor
      @endforelse
    </div>
  </div>
</div>

<!-- 3RD PROMO BANNER (replaces the former SMART REFILLS banner) -->
<div class="fw-banner">
  @if($promoThird)
    <div style="border-radius:12px;padding:0;min-height:220px;overflow:hidden;">
      <img src="{{ $promoThird->image ?? '' }}" alt="{{ $promoThird->alt ?? '' }}" style="width:100%;height:100%;object-fit:cover;display:block;">
    </div>
  @else
    <div style="border-radius:12px;padding:0;min-height:220px;overflow:hidden;">
      <div class="promo-banner" style="background:#f5f5f5;justify-content:center;color:#bbb;min-height:220px;">No promo banners</div>
    </div>
  @endif
</div>

<!-- PHARMACY GENERICS — products with "Generic(s)" in the name, most sold first -->
<div class="section-row">
  <div>
    <h2>{{ $homeSections['generics']['title'] }}</h2>
    <p>{{ $homeSections['generics']['subtitle'] }}</p>
  </div>
  <a href="{{ $seeAll('generics') }}" class="see-all-btn">See all products</a>
</div>
<div class="dual-row-wrap">
  <div class="dual-row-grid">
    <div style="border:2px solid var(--red);border-radius:8px;background:#fff;display:flex;flex-direction:column;justify-content:space-between;overflow:hidden;">
      <img src="{{ !empty($cardImage_2?->image) ? (\Illuminate\Support\Str::startsWith($cardImage_2->image, ['http://', 'https://']) ? $cardImage_2->image : asset($cardImage_2->image)) : 'https://www.bticino.ph/modules/custom/legrand_ecat/assets/img/no-image.png' }}" alt="{{ $cardImage_2?->alt ?: $homeSections['generics']['title'] }}" style="width:100%;height:100%;object-fit:cover;display:block;">
    </div>
    @forelse($generics_top as $product)
      @include('partials.product-card', ['product' => $product, 'imgHeight' => '150px'])
    @empty
      @for($i = 0; $i < 4; $i++)
        <div class="product-card">
          <div class="product-img" style="height:150px;"><i class="fas fa-box-open" style="font-size:36px;color:#ddd;"></i></div>
          <div class="product-info">
            <div class="product-cat">&nbsp;</div>
            <div class="product-name" style="color:#ccc;">No product available</div>
            <div class="product-price" style="color:#ccc;">—</div>
          </div>
        </div>
      @endfor
    @endforelse
    <div class="dual-row-bottom-grid">
      @forelse($generics_bottom as $product)
        @include('partials.product-card', ['product' => $product, 'imgHeight' => '130px'])
      @empty
        @for($i = 0; $i < 4; $i++)
          <div class="product-card">
          <div class="product-img" style="height:130px;"><i class="fas fa-box-open" style="font-size:32px;color:#ddd;"></i></div>
          <div class="product-info">
            <div class="product-cat">&nbsp;</div>
            <div class="product-name" style="color:#ccc;">No product available</div>
            <div class="product-price" style="color:#ccc;">—</div>
          </div>
        </div>
        @endfor
      @endforelse
    </div>
  </div>
</div>

<!-- FEATURED PRODUCTS — random picks, reshuffled on every page load -->
<div class="featured-section">
  <div class="featured-head" style="display:flex;align-items:center;justify-content:center;position:relative;margin-bottom:24px;">
    <h2 style="margin-bottom:0;">{{ $homeSections['featured']['title'] }}</h2>
    <a href="{{ $seeAll('featured') }}" class="see-all-btn featured-see-all" style="position:absolute;right:0;background:#fff;color:var(--red);">See all products</a>
  </div>
  <div class="product-carousel">
    @forelse($sectionProducts['featured'] ?? [] as $product)
      @include('partials.product-card', ['product' => $product])
    @empty
      @for($i = 0; $i < 6; $i++)
        <div class="product-card">
          <div class="product-img"><i class="fas fa-box-open" style="font-size:40px;color:#ddd;"></i></div>
          <div class="product-info">
            <div class="product-cat">&nbsp;</div>
            <div class="product-name" style="color:#ccc;">No product available</div>
            <div class="product-price" style="color:#ccc;">—</div>
          </div>
        </div>
      @endfor
    @endforelse
  </div>
</div>

<!-- EXCLUSIVELY FOR YOU -->
<div class="exclusively" style="padding:40px;">
  <div style="height:2px;background:var(--border);margin-bottom:20px;"></div>
  <h2>EXCLUSIVELY FOR YOU</h2>
  <div style="height:2px;background:var(--border);margin-top:20px;"></div>
</div>

<!-- BLOGS — category loaded via BelongsTo relationship -->
<div class="blogs">
  <h2>CATCH UP WITH OUR LATEST BLOGS</h2>
  <div class="blogs-grid">
    @forelse(($blogs ?? []) as $blog)
      <div class="blog-card">
        @if($blog->hasImage())
          <div class="blog-img">
            <img src="{{ asset($blog->image) }}" alt="{{ $blog->title ?? '' }}">
          </div>
        @elseif($blog->hasIcon())
          <div class="blog-img" style="height:150px;background:{{ $blog->icon_bg ?? '#f0f0f0' }};display:flex;align-items:center;justify-content:center;">
            <i class="{{ $blog->icon_class ?? 'fas fa-newspaper' }}" style="font-size:60px;color:{{ $blog->icon_color ?? '#999' }};opacity:0.4;"></i>
          </div>
        @endif
        <div style="display:flex;">
          <div class="blog-date" style="min-width:50px;"><span>{{ $blog->day ?? '' }}</span><small>{{ $blog->month ?? '' }}</small></div>
          <div class="blog-body" style="padding:14px 14px 10px;">
            {{-- Category name shown via BelongsTo relationship --}}
            @if($blog->category)
              <div class="product-cat" style="margin-bottom:4px;">{{ $blog->category->name ?? '' }}</div>
            @endif
            <h4>{{ $blog->title ?? '' }}</h4>
            <p>{{ $blog->excerpt ?? '' }}</p>
            <div class="no-comments">{{ $blog->commentLabel() ?? '' }}</div>
          </div>
        </div>
      </div>
    @empty
    @for($i = 0; $i < 4; $i++)
      <div class="blog-card" style="padding:30px;text-align:center;color:#bbb;">
        <i class="fas fa-newspaper" style="font-size:36px;margin-bottom:10px;display:block;color:#ddd;"></i>
        No blog posts available yet.
      </div>
      @endfor
      
    @endforelse
  </div>
</div>
@endif

<!-- FOOTER -->

<footer>
  <div class="footer-grid">
    <div class="footer-section">
      <h4>CONTACT INFO</h4>
      <div class="label">ADDRESS:</div>
      <p>{{ $settings['address_line1'] ?? 'N/A' }}</p>
      <p>{{ $settings['address_line2'] ?? 'N/A' }}</p>
      <p>{{ $settings['address_line3'] ?? 'N/A' }}</p>
      <div class="label" style="margin-top:10px;">PHONE:</div>
      <p>{{ $settings['phone'] ?? 'N/A' }}</p>
      <div class="label" style="margin-top:10px;">EMAIL:</div>
      <p>{{ $settings['email'] ?? 'N/A' }}</p>
      <div class="label" style="margin-top:10px;">WORKING DAYS/HOURS:</div>
      <p>{{ $settings['working_hours'] ?? 'N/A' }}</p>
    </div>
    <div class="footer-section">
      <h4>ABOUT {{ $settings['site_name'] ?? 'No Pharmacy Name' }}</h4>
      <a href="{{ route('home') }}">Home</a>
      <a href="{{ route('store.info') }}">Store Information</a>
    </div>
    <div class="footer-section">
      <h4>CUSTOMER SERVICE</h4>
      {{-- These pages require login (auth middleware in web.php). Guests get the
           login modal instead of a redirect to a login URL that doesn't exist as a page. --}}
      @auth
        <a href="{{ route('order.myorders') }}">My Orders</a>
        <a href="{{ route('cart.index') }}">My Cart</a>
        <a href="{{ route('wishlists.index') }}">My Wishlist</a>
        <a href="{{ route('profile') }}">My Profile</a>
      @else
        <a href="#" class="js-login-required">My Orders</a>
        <a href="#" class="js-login-required">My Cart</a>
        <a href="#" class="js-login-required">My Wishlist</a>
        <a href="#" class="js-login-required">My Profile</a>
      @endauth
    </div>
    <div class="footer-section">
      <h4>SHOP BY CATEGORY</h4>
      @forelse(collect($categories ?? [])->take(8) as $cat)
        <a href="{{ route('home', ['category_id' => $cat->id]) }}">{{ $cat->name ?? '' }}</a>
      @empty
        <p>No categories available</p>
      @endforelse
    </div>
  </div>
  @include('partials.pwa-install')
  <div class="footer-bottom">
    <p>{{ $settings['copyright'] ?? '' }}</p>
  </div>
</footer>

<!-- LOGIN MODAL -->
<div class="modal-overlay" id="loginModal">
  <div class="modal-box">
    <button class="modal-close" id="modalClose" aria-label="Close" type="button">&times;</button>
    <div class="modal-logo"><span>{{ strtoupper($settings['site_name'] ?? 'NO PHARMACY NAME') }}</span></div>
    <div class="modal-title">Welcome Back!</div>
    <div class="modal-subtitle">Sign in to your account to continue</div>

    @if(session('password_reset_success'))
      <div class="modal-alert-success"><i class="fas fa-check-circle"></i> Your password has been changed. Please log in with your new password.</div>
    @endif

    @if($errors->hasBag('login'))
      <div class="modal-alert-error">
        @foreach($errors->getBag('login')->all() as $err)
          <div><i class="fas fa-exclamation-circle"></i> {{ $err }}</div>
        @endforeach
      </div>
    @endif

    <form method="POST" action="{{ route('login') }}" id="loginForm" novalidate>
      @csrf
      <div class="modal-field">
        <label for="loginEmail">Phone Number or Email</label>
        <input type="text" id="loginEmail" name="login"
               placeholder="09XXXXXXXXX or you@example.com"
               autocomplete="username"
               value="{{ old('login') }}"
               class="{{ $errors->getBag('login')->has('login') ? 'input-error' : '' }}">
      </div>
      <div class="modal-field">
        <label for="loginPassword">Password</label>
        <div class="pw-wrap">
          <input type="password" id="loginPassword" name="password"
                 placeholder="Enter your password"
                 autocomplete="current-password"
                 class="{{ $errors->getBag('login')->has('password') ? 'input-error' : '' }}">
          <button type="button" class="pw-toggle" data-target="loginPassword" aria-label="Show password" aria-pressed="false" title="Show password">
            <i class="fas fa-eye"></i>
          </button>
        </div>
      </div>
      <div class="modal-forgot"><a href="#" id="forgotPasswordLink">Forgot Password?</a></div>
      <button type="submit" class="modal-login-btn">LOG IN</button>
    </form>

    <div class="modal-divider"><hr><span>Don't have an account?</span><hr></div>
    <div class="modal-register">New to {{ $settings['site_name'] ?? 'No Pharmacy Name' }}? <a href="#" id="switchToRegister">Register here</a></div>
  </div>
</div>

<!-- REGISTER MODAL -->
<div class="modal-overlay" id="registerModal">
  <div class="modal-box wide">
    <button class="modal-close" id="registerModalClose" aria-label="Close" type="button">&times;</button>
    <div class="modal-logo"><span>{{ strtoupper($settings['site_name'] ?? 'NO PHARMACY NAME') }}</span></div>
    <div class="modal-title">Create an Account</div>
    <div class="modal-subtitle">Join {{ $settings['site_name'] ?? 'No Pharmacy Name' }} and start shopping today</div>

    @if($errors->hasBag('register'))
      <div class="modal-alert-error">
        @foreach($errors->getBag('register')->all() as $err)
          <div><i class="fas fa-exclamation-circle"></i> {{ $err }}</div>
        @endforeach
      </div>
    @endif

    <form method="POST" action="{{ route('register') }}" id="registerForm" enctype="multipart/form-data" novalidate>
      @csrf

      <div class="reg-avatar-block">
        <label for="profilePicInput" style="cursor:pointer;">
          <div class="reg-avatar-ring" id="avatarPreview">
            <i class="fas fa-user"></i>
            <img id="avatarImg" src="" alt="Preview">
            <span class="reg-cam-badge"><i class="fas fa-camera"></i></span>
          </div>
        </label>
        <input type="file" id="profilePicInput" name="profile_picture" accept="image/*">
        <div class="reg-avatar-label">Profile Photo</div>
        <div class="reg-avatar-hint">JPG, PNG or GIF · Max 2MB</div>
      </div>

      <div class="reg-section-label">Personal Information</div>

      <div class="modal-fields-row">
        <div class="modal-field">
          <label for="regFirstName">First Name <small style="font-weight:400;opacity:.7">(optional)</small></label>
          <div class="input-icon-wrap">
            <i class="fas fa-user"></i>
            <input type="text" id="regFirstName" name="first_name"
                   placeholder="Juan"
                   value="{{ old('first_name') }}"
                   class="{{ $errors->getBag('register')->has('first_name') ? 'input-error' : '' }}">
          </div>
        </div>
        <div class="modal-field">
          <label for="regLastName">Last Name <small style="font-weight:400;opacity:.7">(optional)</small></label>
          <div class="input-icon-wrap">
            <i class="fas fa-user"></i>
            <input type="text" id="regLastName" name="last_name"
                   placeholder="dela Cruz"
                   value="{{ old('last_name') }}"
                   class="{{ $errors->getBag('register')->has('last_name') ? 'input-error' : '' }}">
          </div>
        </div>
      </div>

      <div class="modal-fields-row">
        <div class="modal-field">
          <label for="regContact">Phone Number <span style="color:var(--red);">*</span></label>
          <div class="input-icon-wrap">
            <i class="fas fa-phone-alt"></i>
            <input type="tel" id="regContact" name="contact_number"
                   placeholder="09XXXXXXXXX" required
                   value="{{ old('contact_number') }}"
                   class="{{ $errors->getBag('register')->has('contact_number') ? 'input-error' : '' }}">
          </div>
        </div>
        <div class="modal-field">
          <label for="regEmail">Email Address <span style="color:#999;font-weight:400;">(optional)</span></label>
          <div class="input-icon-wrap">
            <i class="fas fa-envelope"></i>
            <input type="email" id="regEmail" name="email"
                   placeholder="you@example.com"
                   value="{{ old('email') }}"
                   class="{{ $errors->getBag('register')->has('email') ? 'input-error' : '' }}">
          </div>
        </div>
      </div>

      <div class="modal-field">
        <label for="regAddress">Address <small style="font-weight:400;opacity:.7">(optional)</small></label>
        <div class="textarea-icon-wrap">
          <i class="fas fa-map-marker-alt"></i>
          <textarea id="regAddress" name="address" rows="2"
                    placeholder="House No., Street, Barangay, City/Municipality, Province"
                    class="{{ $errors->getBag('register')->has('address') ? 'input-error' : '' }}">{{ old('address') }}</textarea>
        </div>
      </div>

      <div class="reg-section-label">Security</div>

      <div class="modal-fields-row">
        <div class="modal-field">
          <label for="regPassword">Password</label>
          <div class="input-icon-wrap">
            <i class="fas fa-lock"></i>
            <input type="password" id="regPassword" name="password"
                   placeholder="Create a strong password"
                   autocomplete="new-password"
                   class="has-pw-toggle {{ $errors->getBag('register')->has('password') ? 'input-error' : '' }}">
            <button type="button" class="pw-toggle" data-target="regPassword" aria-label="Show password" aria-pressed="false" title="Show password">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>
        <div class="modal-field">
          <label for="regPasswordConfirm">Confirm Password</label>
          <div class="input-icon-wrap">
            <i class="fas fa-lock"></i>
            <input type="password" id="regPasswordConfirm" name="password_confirmation"
                   placeholder="Repeat your password"
                   autocomplete="new-password"
                   class="has-pw-toggle">
            <button type="button" class="pw-toggle" data-target="regPasswordConfirm" aria-label="Show password" aria-pressed="false" title="Show password">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>
      </div>

      <button type="submit" class="modal-login-btn" style="margin-top:8px;">CREATE ACCOUNT</button>
    </form>

    <div class="modal-divider"><hr><span>Already have an account?</span><hr></div>
    <div class="modal-register">Already registered? <a href="#" id="switchToLogin">Log in here</a></div>
  </div>
</div>

{{-- OTP verification modal (opens after registration) --}}
@include('partials.otp_modal')
@include('partials.forgot_password_modals')

<!-- SHIPPING BAR -->
<div class="shipping-bar">
  {{ $settings['shipping_message'] ?? 'No shipping message' }} &nbsp;<a href="#">Dismiss</a>
</div>

{{-- Shared add-to-cart logic: POSTs to /cart/add, updates .cart-badge elements,
     and fires cart:guest / cart:added / cart:error events on document. --}}
<script src="{{ asset('js/cart.js') }}" data-add-url="{{ route('cart.add') }}" data-count-url="{{ route('cart.count') }}"></script>

<script>
  function updateCountdown() {
    const now = new Date();
    const endOfMonth = new Date(now.getFullYear(), now.getMonth() + 1, 0, 23, 59, 59);
    const diff = endOfMonth - now;
    if (diff <= 0) return;
    const days = Math.floor(diff / 86400000);
    const hours = Math.floor((diff % 86400000) / 3600000);
    const mins = Math.floor((diff % 3600000) / 60000);
    const secs = Math.floor((diff % 60000) / 1000);
    const blocks = document.querySelectorAll('.count-block');
    if (blocks.length >= 4) {
      blocks[0].textContent = String(days).padStart(2, '0');
      blocks[1].textContent = String(hours).padStart(2, '0');
      blocks[2].textContent = String(mins).padStart(2, '0');
      blocks[3].textContent = String(secs).padStart(2, '0');
    }
  }
  updateCountdown();
  setInterval(updateCountdown, 1000);

  // ── Modal helpers ──────────────────────────────────────────────────────────
  const loginModal    = document.getElementById('loginModal');
  const registerModal = document.getElementById('registerModal');

  function openModal(modal)  { modal && modal.classList.add('open'); }
  function closeModal(modal) { modal && modal.classList.remove('open'); }

  // Key used to remember a guest's "add to cart" click across the
  // login/register redirect (declared up here so the manual-login buttons
  // below can clear it — see the note further down for the full flow).
  const PENDING_CART_KEY = 'pendingCartItem';
  function clearPendingCartItem() {
    try { localStorage.removeItem(PENDING_CART_KEY); } catch (e) {}
  }

  // Trigger buttons (only present for guests)
  const loginBtn        = document.getElementById('loginBtn');
  const registerBtn     = document.getElementById('registerBtn');
  const userIconLoginBtn = document.getElementById('userIconLoginBtn');
  // These are manual, deliberate "I want to log in/register" clicks from the
  // header — nothing to do with any product. Clear out any pending cart item
  // left over from an earlier, abandoned "add to cart while logged out"
  // attempt, so that logging in here never sneaks that old item into the
  // cart. (The item is only re-remembered by the 'cart:guest' handler below,
  // which fires when this same modal is opened *because* of an add-to-cart
  // click.)
  if (loginBtn)         loginBtn.addEventListener('click',         e => { e.preventDefault(); clearPendingCartItem(); openModal(loginModal); });
  if (registerBtn)      registerBtn.addEventListener('click',      e => { e.preventDefault(); clearPendingCartItem(); openModal(registerModal); });
  if (userIconLoginBtn) userIconLoginBtn.addEventListener('click', e => { e.preventDefault(); clearPendingCartItem(); openModal(loginModal); });

  // Footer links that need an account: guests see the login modal.
  document.querySelectorAll('.js-login-required').forEach(a =>
    a.addEventListener('click', e => { e.preventDefault(); clearPendingCartItem(); openModal(loginModal); })
  );

  // Close buttons
  const modalClose         = document.getElementById('modalClose');
  const registerModalClose = document.getElementById('registerModalClose');
  if (modalClose)         modalClose.addEventListener('click',         () => closeModal(loginModal));
  if (registerModalClose) registerModalClose.addEventListener('click', () => closeModal(registerModal));

  // Click-outside to close
  if (loginModal)    loginModal.addEventListener('click',    e => { if (e.target === loginModal)    closeModal(loginModal); });
  if (registerModal) registerModal.addEventListener('click', e => { if (e.target === registerModal) closeModal(registerModal); });

  // Switch links
  const switchToLogin    = document.getElementById('switchToLogin');
  const switchToRegister = document.getElementById('switchToRegister');
  if (switchToLogin)    switchToLogin.addEventListener('click',    e => { e.preventDefault(); closeModal(registerModal); openModal(loginModal); });
  if (switchToRegister) switchToRegister.addEventListener('click', e => { e.preventDefault(); closeModal(loginModal); openModal(registerModal); });

  // Escape key
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { closeModal(loginModal); closeModal(registerModal); }
  });

  // ── Cart: guest gating + auto add-to-cart after login/register ─────────────
  // cart.js already POSTs /cart/add for every .js-add-to-cart click (product
  // cards on this page, and the ADD TO CART button on the product page).
  // When the visitor isn't logged in, CartController responds with
  // 401/{status:'guest'} and cart.js turns that into a 'cart:guest' event
  // here. We remember which product (and quantity) was clicked in
  // localStorage — so it survives the full-page redirect the login/register
  // forms do — open the login modal, and on the next page load, if the user
  // is now authenticated, replay the add-to-cart call automatically.
  //
  // Logging in through the header's LOG IN/REGISTER buttons instead uses
  // this exact same modal and form, so it's the button that was clicked
  // (handled above), not this handler, that keeps a manual login from
  // triggering an unwanted auto add-to-cart.

  function rememberPendingCartItem(productId, quantity) {
    if (!productId) return;
    try {
      localStorage.setItem(PENDING_CART_KEY, JSON.stringify({ product_id: productId, quantity: quantity || 1 }));
    } catch (e) {
      // localStorage unavailable (private browsing, etc.) — the visitor can
      // just click "Add to Cart" again after logging in.
    }
  }

  document.addEventListener('cart:guest', (e) => {
    rememberPendingCartItem(e.detail?.product_id, e.detail?.quantity);
    openModal(loginModal);
  });

  // ── Add-to-cart toast + "flying image" animation ────────────────────────
  // We record which .js-add-to-cart button was clicked (capture phase, so
  // this always runs before cart.js's own handler), then once cart.js
  // confirms success via 'cart:added' we animate that product's image
  // flying up into the header cart icon and show a toast.
  let lastAddToCartTrigger = null;

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.js-add-to-cart');
    if (btn) lastAddToCartTrigger = btn;
  }, true);

  function findProductImageFor(btn) {
    const mainImg = document.getElementById('mainImg'); // product detail page
    if (!btn) return mainImg || null;
    const card = btn.closest('.product-card'); // product cards / carousels
    if (card) {
      const cardImg = card.querySelector('.product-img img, img');
      if (cardImg) return cardImg;
    }
    return mainImg || document.querySelector('.product-img img, img');
  }

  function showCartToast(message) {
    let container = document.getElementById('cartToastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'cartToastContainer';
      container.className = 'cart-toast-container';
      document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = 'cart-toast';
    toast.innerHTML = '<i class="fas fa-check-circle"></i><span></span>';
    toast.querySelector('span').textContent = message;
    container.appendChild(toast);

    requestAnimationFrame(() => toast.classList.add('show'));

    setTimeout(() => {
      toast.classList.remove('show');
      toast.addEventListener('transitionend', () => toast.remove(), { once: true });
    }, 2800);
  }

  function flyToCart(sourceImg) {
    const cartIcon = document.getElementById('cartIcon');
    if (!sourceImg || !cartIcon) return;

    const startRect = sourceImg.getBoundingClientRect();
    const endRect = cartIcon.getBoundingClientRect();
    if (!startRect.width || !startRect.height) return;

    const flyer = sourceImg.cloneNode(true);
    flyer.className = 'fly-to-cart-img';
    flyer.style.width = startRect.width + 'px';
    flyer.style.height = startRect.height + 'px';
    flyer.style.left = startRect.left + 'px';
    flyer.style.top = startRect.top + 'px';
    document.body.appendChild(flyer);

    // Force layout so the transform below is picked up as an actual change.
    void flyer.offsetWidth;

    const endX = (endRect.left + endRect.width / 2) - (startRect.left + startRect.width / 2);
    const endY = (endRect.top + endRect.height / 2) - (startRect.top + startRect.height / 2);

    flyer.style.transform = `translate(${endX}px, ${endY}px) scale(0.12)`;
    flyer.style.opacity = '0.25';

    flyer.addEventListener('transitionend', () => {
      flyer.remove();
      cartIcon.classList.add('cart-bump');
      setTimeout(() => cartIcon.classList.remove('cart-bump'), 400);
    }, { once: true });
  }

  document.addEventListener('cart:added', (e) => {
    flyToCart(findProductImageFor(lastAddToCartTrigger));
    showCartToast(e.detail?.message || 'Added to cart.');
  });

  document.addEventListener('cart:error', (e) => {
    // Visible, not just console — a silent failure here is why "add to
    // cart" can look broken with no clue why. Swap for a toast if the site
    // has one.
    alert(e.detail?.message || 'Could not add item to cart. Please try again.');
  });

  @auth
  // Only present in the markup when the visitor is actually logged in, so
  // this only ever fires right after a successful login/register redirect
  // (or on any later page load while a pending item is still queued).
  document.addEventListener('DOMContentLoaded', () => {
    let pending = null;
    try { pending = JSON.parse(localStorage.getItem(PENDING_CART_KEY) || 'null'); } catch (e) { pending = null; }

    if (pending && pending.product_id) {
      localStorage.removeItem(PENDING_CART_KEY);
      window.CartUI.addToCart(pending.product_id, pending.quantity || 1);
    }

    // ── Buy Now auto-continue ──────────────────────────────────────────────
    // "Buy Now" on the product page remembers the click the same way
    // add-to-cart does (see product.blade.php), then opens the login modal.
    // Login/register always redirect back here, so this is the page that
    // actually finishes the job: build the same hidden form the product
    // page would have submitted, and POST it straight to the order-review
    // route now that the visitor is authenticated.
    let pendingBuy = null;
    try { pendingBuy = JSON.parse(localStorage.getItem('pendingBuyNowItem') || 'null'); } catch (e) { pendingBuy = null; }

    if (pendingBuy && pendingBuy.product_id) {
      localStorage.removeItem('pendingBuyNowItem');
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = '{{ route('order.buyNow') }}';
      form.style.display = 'none';
      form.innerHTML = `
        <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]').content}">
        <input type="hidden" name="product_id" value="${pendingBuy.product_id}">
        <input type="hidden" name="quantity" value="${pendingBuy.quantity || 1}">
      `;
      document.body.appendChild(form);
      form.submit();
    }
  });
  @endauth

  // Auto-open modal when Laravel returns validation errors
  @if($errors->hasBag('login') && $errors->getBag('login')->any())
    document.addEventListener('DOMContentLoaded', () => openModal(loginModal));
  @elseif($errors->hasBag('register') && $errors->getBag('register')->any())
    document.addEventListener('DOMContentLoaded', () => openModal(registerModal));
  @endif

  // ── Show / hide password toggles (login + register modals) ────────────────
  function setPasswordVisibility(btn, visible) {
    const input = document.getElementById(btn.dataset.target);
    if (!input) return;
    input.type = visible ? 'text' : 'password';
    const icon = btn.querySelector('i');
    if (icon) icon.className = visible ? 'fas fa-eye-slash' : 'fas fa-eye';
    const label = visible ? 'Hide password' : 'Show password';
    btn.setAttribute('aria-label', label);
    btn.setAttribute('aria-pressed', visible ? 'true' : 'false');
    btn.title = label;
    btn.classList.toggle('active', visible);
  }

  document.querySelectorAll('.pw-toggle').forEach(btn => {
    // keep focus/caret in the input when the toggle is clicked
    btn.addEventListener('mousedown', e => e.preventDefault());
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.target);
      if (!input) return;
      setPasswordVisibility(btn, input.type === 'password');
    });
  });

  // Hide passwords again whenever a modal is closed, so they aren't left exposed.
  [loginModal, registerModal].forEach(modal => {
    if (!modal) return;
    new MutationObserver(() => {
      if (!modal.classList.contains('open')) {
        modal.querySelectorAll('.pw-toggle').forEach(b => setPasswordVisibility(b, false));
      }
    }).observe(modal, { attributes: true, attributeFilter: ['class'] });
  });

  // Profile picture preview (register modal)
  const profilePicInput = document.getElementById('profilePicInput');
  if (profilePicInput) {
    profilePicInput.addEventListener('change', function() {
      const file = this.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = e => {
        const img  = document.getElementById('avatarImg');
        const icon = document.querySelector('#avatarPreview i');
        img.src = e.target.result;
        img.style.display = 'block';
        if (icon) icon.style.display = 'none';
      };
      reader.readAsDataURL(file);
    });
  }

  document.querySelector('.shipping-bar a').addEventListener('click', e => {
    e.preventDefault();
    e.target.closest('.shipping-bar').style.display = 'none';
  });

  // ── Notification dropdown (auth-only) ─────────────────────────────────────
  // Data comes from UserNotificationsController. Priority ("Action needed")
  // items are returned first and stay pinned until the customer handles them.
  (function () {
    const wrapper  = document.getElementById('notifWrapper');
    const toggle   = document.getElementById('notifToggle');
    const dropdown = document.getElementById('notifDropdown');
    const badge    = document.getElementById('notifBadge');
    const markAll  = document.getElementById('notifMarkAll');
    const list     = document.getElementById('notifList');
    const footer   = document.getElementById('notifFooter');
    const viewAll  = document.getElementById('notifViewAll');

    if (!wrapper || !toggle || !dropdown) return; // guest: elements don't exist

    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const urls = wrapper.dataset;
    let showAll = false;
    let items = [];

    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => (
      { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));

    function request(url, method) {
      return fetch(url, {
        method: method || 'GET',
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrf
        }
      }).then(r => r.ok ? r.json() : Promise.reject(r));
    }

    function setBadge(n) {
      badge.textContent = n > 99 ? '99+' : n;
      badge.style.display = n > 0 ? 'flex' : 'none';
    }

    function itemHtml(n) {
      const tag = n.is_pinned
        ? '<span class="notif-pin-tag"><i class="fas fa-thumbtack"></i> Action needed</span>'
        : (n.is_resolved ? '<span class="notif-done-tag"><i class="fas fa-check"></i> Resolved</span>' : '');
      const deadline = n.deadline
        ? '<span class="notif-deadline' + (n.overdue ? ' overdue' : '') + '"><i class="fas fa-hourglass-half" style="margin-right:3px;"></i>' + esc(n.deadline) + '</span>'
        : '';

      return '<div class="notif-item' + (n.is_read ? '' : ' unread') + (n.is_pinned ? ' pinned' : '') + '" data-id="' + n.id + '">'
        + '<div class="notif-icon-wrap ' + esc(n.tone) + '"><i class="fas ' + esc(n.icon) + '"></i></div>'
        + '<div class="notif-body">'
        +   tag
        +   '<p><strong>' + esc(n.title) + '</strong> ' + esc(n.message) + '</p>'
        +   deadline
        +   '<span class="notif-time"><i class="fas fa-clock" style="margin-right:3px;"></i>' + esc(n.time) + '</span>'
        + '</div>'
        + (n.is_read ? '' : '<div class="notif-dot"></div>')
        + '</div>';
    }

    function render(data) {
      items = data.notifications || [];
      setBadge(data.badge_count || 0);

      if (!items.length) {
        list.innerHTML = '<div class="notif-empty"><i class="far fa-bell-slash"></i>No notifications yet</div>';
      } else {
        list.innerHTML = items.map(itemHtml).join('');
      }

      footer.style.display = (data.total > items.length || showAll) ? '' : 'none';
      viewAll.textContent = showAll ? 'Show less' : 'View all notifications';
    }

    function load() {
      return request(urls.indexUrl + (showAll ? '?all=1' : '')).then(render).catch(() => {});
    }

    toggle.addEventListener('click', function (e) {
      e.stopPropagation();
      dropdown.classList.toggle('open');
      if (dropdown.classList.contains('open')) load();
    });

    // Click on a notification → mark it read, then follow its link (if any)
    list.addEventListener('click', function (e) {
      const el = e.target.closest('.notif-item');
      if (!el) return;
      const n = items.find(x => String(x.id) === el.dataset.id);
      if (!n) return;

      const go = () => { if (n.url) window.location.href = n.url; };

      if (n.is_read) { go(); return; }

      request(urls.readUrl.replace('__ID__', n.id), 'PUT')
        .then(render)
        .catch(() => {})
        .then(go);
    });

    // Mark all as read (pinned items stay pinned until they're handled)
    if (markAll) {
      markAll.addEventListener('click', function () {
        request(urls.readAllUrl, 'PUT').then(render).catch(() => {});
      });
    }

    viewAll.addEventListener('click', function (e) {
      e.preventDefault();
      showAll = !showAll;
      load();
    });

    // Close when clicking outside
    document.addEventListener('click', function (e) {
      if (!dropdown.contains(e.target) && e.target !== toggle) {
        dropdown.classList.remove('open');
      }
    });

    // Close on Escape
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') dropdown.classList.remove('open');
    });

    // Initial load + refresh every minute (keeps deadlines & new alerts current)
    load();
    setInterval(function () { if (!document.hidden) load(); }, 60000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) load(); });
  })();

  document.querySelectorAll('.qty-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      const input = this.parentElement.querySelector('.qty-input');
      let val = parseInt(input.value) || 1;
      if (this.textContent === '+') val = Math.min(val + 1, 99);
      else val = Math.max(val - 1, 1);
      input.value = val;
    });
  });
</script>

{{-- ── Reserved phone number guard (walk-in orders) ─────────────────────────
     09171589782 is used for walk-in orders, so it can't be registered or
     used to log in. This is the client-side check; the SAME rule must also
     be enforced on the server (see RegisterController / LoginController). --}}
<script>
(function () {
  const RESERVED_PHONE = '09171589782';
  const RESERVED_MSG   = 'This phone number is reserved for walk-in orders and cannot be used. Please use a different phone number.';

  // Normalise 09171589782 / 9171589782 / 639171589782 / +63 917 158 9782 / 0917-158-9782
  function normalizePH(value) {
    let d = String(value || '').replace(/\D/g, '');
    if (d.length === 12 && d.startsWith('63')) d = '0' + d.slice(2);
    else if (d.length === 10 && d.startsWith('9')) d = '0' + d;
    return d;
  }
  function isReserved(value) {
    const v = String(value || '').trim();
    if (v.includes('@')) return false;           // login field may be an email
    return normalizePH(v) === RESERVED_PHONE;
  }

  function showError(form, input) {
    clearError(form, input);
    const box = document.createElement('div');
    box.className = 'modal-alert-error js-reserved-phone-error';
    box.innerHTML = '<div><i class="fas fa-exclamation-circle"></i> ' + RESERVED_MSG + '</div>';
    form.parentNode.insertBefore(box, form);
    input.classList.add('input-error');
    input.focus();
  }
  function clearError(form, input) {
    const old = form.parentNode.querySelector('.js-reserved-phone-error');
    if (old) old.remove();
    input.classList.remove('input-error');
  }

  function guard(formId, inputId) {
    const form  = document.getElementById(formId);
    const input = document.getElementById(inputId);
    if (!form || !input) return;

    form.addEventListener('submit', function (e) {
      if (isReserved(input.value)) {
        e.preventDefault();
        e.stopImmediatePropagation();
        showError(form, input);
      }
    }, true);

    input.addEventListener('input', function () {
      if (!isReserved(input.value)) clearError(form, input);
    });
  }

  guard('registerForm', 'regContact');   // Register: phone number field
  guard('loginForm',    'loginEmail');   // Login: phone number or email field
})();
</script>

<script>
// ── Search suggestions (header search bar) ───────────────────────────────
(function () {
  const input = document.getElementById('searchInput');
  const box   = document.getElementById('searchSuggest');
  const wrap  = document.getElementById('searchWrap');
  if (!input || !box) return;

  const url = box.dataset.url;
  let timer = null, ctrl = null, items = [], idx = -1;

  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const mark = (text, term) => {
    const t = esc(text), q = esc(term).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return q ? t.replace(new RegExp('(' + q + ')', 'ig'), '<mark>$1</mark>') : t;
  };
  const close = () => { box.classList.remove('open'); input.setAttribute('aria-expanded', 'false'); idx = -1; };

  function render(list, term) {
    items = [];
    if (!list.length) {
      box.innerHTML = '<div class="ss-empty">No matching products</div>';
    } else {
      box.innerHTML = list.map(p => `
        <a href="${esc(p.url)}" role="option">
          <span class="ss-img">${(p.images && p.images.length) ? `<img src="${esc(p.images[0])}" data-alts="${esc(JSON.stringify(p.images.slice(1)))}" alt="">` : '<i class="fas fa-box-open"></i>'}</span>
          <span class="ss-main">
            <span class="ss-name" style="display:block">${mark(p.name, term)}</span>
            ${(p.hint || p.generic) ? `<span class="ss-sub" style="display:block">${esc(p.hint || p.generic)}</span>` : ''}
          </span>
          <span class="ss-price">${esc(p.price)}</span>
        </a>`).join('') +
        `<a href="?query=${encodeURIComponent(term)}" class="ss-all">See all results for "${esc(term)}"</a>`;
      items = [...box.querySelectorAll('a')];
      // Try the next candidate URL if an image fails; fall back to an icon.
      box.querySelectorAll('.ss-img img').forEach(img => {
        img.addEventListener('error', () => {
          let alts = [];
          try { alts = JSON.parse(img.dataset.alts || '[]'); } catch (e) {}
          if (alts.length) { img.dataset.alts = JSON.stringify(alts.slice(1)); img.src = alts[0]; }
          else { img.replaceWith(Object.assign(document.createElement('i'), { className: 'fas fa-box-open' })); }
        });
      });
    }
    box.classList.add('open');
    input.setAttribute('aria-expanded', 'true');
    idx = -1;
  }

  function fetchSuggestions() {
    const term = input.value.trim();
    if (term.length < 2) { close(); return; }
    if (ctrl) ctrl.abort();
    ctrl = new AbortController();
    fetch(url + '?query=' + encodeURIComponent(term), { signal: ctrl.signal, headers: { 'Accept': 'application/json' } })
      .then(r => r.ok ? r.json() : [])
      .then(list => { if (input.value.trim() === term) render(list, term); })
      .catch(e => { if (e.name !== 'AbortError') close(); });
  }

  input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(fetchSuggestions, 200); });
  input.addEventListener('focus', () => { if (input.value.trim().length >= 2 && box.innerHTML) box.classList.add('open'); });
  input.addEventListener('keydown', e => {
    if (!box.classList.contains('open') || !items.length) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      idx = (idx + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
      items.forEach((a, i) => a.classList.toggle('active', i === idx));
      items[idx].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'Enter' && idx >= 0) {
      e.preventDefault();
      window.location = items[idx].href;
    } else if (e.key === 'Escape') { close(); }
  });
  document.addEventListener('click', e => { if (!wrap.contains(e.target)) close(); });
})();
</script>

@if(!empty($settings['chatbase_id']))
<script>
(function(){if(!window.chatbase||window.chatbase("getState")!=="initialized"){window.chatbase=(...arguments)=>{if(!window.chatbase.q){window.chatbase.q=[]}window.chatbase.q.push(arguments)};window.chatbase=new Proxy(window.chatbase,{get(target,prop){if(prop==="q"){return target.q}return(...args)=>target(prop,...args)}})}const onLoad=function(){const script=document.createElement("script");script.src="https://www.chatbase.co/embed.min.js";script.id="{{ $settings['chatbase_id'] }}";script.domain="www.chatbase.co";document.body.appendChild(script)};if(document.readyState==="complete"){onLoad()}else{window.addEventListener("load",onLoad)}})();
</script>
@endif
</body>
</html>