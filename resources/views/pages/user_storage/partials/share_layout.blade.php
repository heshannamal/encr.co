<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#22272b">
    <title>@yield('title', 'Encore Cloud | Secure file sharing')</title>
    <style>
        :root{color-scheme:light;--ink:#202538;--muted:#606b7f;--muted-light:#8c95a4;--bg:#f4f5fa;--surface:#fff;--line:#e2e5ed;--soft:#f8f9fc;--accent:#5143df;--accent-dark:#4032c3;--accent-soft:#efedff;--sidebar:#22272b;--sidebar-alt:#1c2024;--green:#21734d;--green-soft:#eaf7ef;--radius:16px;--shadow:0 7px 24px rgba(27,34,55,.045)}
        *,*::before,*::after{box-sizing:border-box}
        html{min-height:100%;scroll-behavior:smooth}
        body{margin:0;background:var(--bg);color:var(--ink);font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Arial,sans-serif}
        button,input{font:inherit}button{cursor:pointer}a{color:var(--accent);text-decoration:none}
        a:focus-visible,button:focus-visible,input:focus-visible{outline:3px solid #a99fff;outline-offset:3px}
        [hidden]{display:none!important}
        .icon{display:inline-block;width:20px;height:20px;vertical-align:middle;flex:none;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
        .shell{display:grid;grid-template-columns:238px minmax(0,1fr);min-height:100vh}
        .sidebar{display:flex;flex-direction:column;min-width:0;position:sticky;top:0;height:100vh;padding:25px 18px 19px;background:var(--sidebar);color:#c1c6ce}
        .brand{display:flex;flex-direction:column;align-items:flex-start;gap:12px;padding:1px 9px 27px;border-bottom:1px solid #ffffff13}
        .brand-logo{display:block;width:174px;max-width:100%;height:46px;object-fit:contain;object-position:left center}
        .brand-fallback{color:white;font-size:20px;font-weight:800;letter-spacing:.04em}
        .brand-cloud{display:flex;align-items:center;gap:9px;color:#fff;font-size:15px;font-weight:650;letter-spacing:.01em}
        .brand-cloud .icon{color:#a89cff}
        .nav-label{margin:28px 10px 11px;color:#9da4ae;font-size:10px;font-weight:750;letter-spacing:.13em;text-transform:uppercase}
        .side-nav{display:grid;gap:5px;min-width:0}
        .side-link{display:flex;align-items:center;gap:10px;min-width:0;padding:11px 12px;border-radius:9px;color:#d3d6dc;font-weight:550;font-size:13px}
        .side-link .icon{width:18px;height:18px;color:#a9aeb7}
        .side-link:hover,.side-link:focus-visible{background:#ffffff0b;color:#fff}
        .side-link.active{background:#5143df;color:white;box-shadow:0 5px 14px #0805122b}
        .side-link.active .icon{color:white}
        .side-count{margin-left:auto;min-width:22px;text-align:center;border-radius:5px;background:#ffffff16;color:inherit;font-size:11px;padding:1px 6px}
        .sidebar-note{margin-top:auto;padding:15px 12px;background:var(--sidebar-alt);border:1px solid #ffffff0c;border-radius:12px;color:#aeb5bf;font-size:12px}
        .sidebar-note strong{display:flex;align-items:center;gap:8px;color:#eceef2;font-size:12px;margin-bottom:5px}
        .sidebar-note strong .icon{width:17px;height:17px;color:#88c9a6}
        .workspace{min-width:0;display:flex;flex-direction:column}
        .topbar{min-height:65px;background:var(--surface);border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px clamp(16px,3vw,36px)}
        .topbar-title{display:flex;align-items:center;gap:9px;font-weight:700;font-size:15px;min-width:0}
        .topbar-title .icon{color:var(--accent)}
        .topbar-status{display:flex;gap:8px;align-items:center;color:var(--muted);font-size:12px;min-width:0}
        .pill{display:inline-flex;align-items:center;gap:6px;border-radius:30px;padding:5px 10px;font-size:11px;font-weight:650;white-space:nowrap;color:#4b477a;background:var(--accent-soft)}
        .pill .icon{width:14px;height:14px}
        .pill.verified{background:var(--green-soft);color:var(--green)}
        .pill.neutral{background:#eff1f5;color:#506075}
        .content{width:100%;max-width:1440px;margin:0 auto;padding:30px clamp(16px,3vw,36px) 0;flex:1;min-width:0}
        .panel{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);min-width:0}
        .hero{position:relative;overflow:hidden;padding:clamp(19px,3vw,30px);margin-bottom:20px;isolation:isolate}
        .hero::after{content:"";position:absolute;z-index:-1;right:-80px;top:-160px;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,#eeebff 0%,#f6f5ff 42%,transparent 72%);pointer-events:none}
        .eyebrow{margin:0 0 10px;color:var(--muted);font-size:10px;letter-spacing:.14em;text-transform:uppercase;font-weight:750}
        .hero-row{display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap}
        .hero-identity{display:flex;align-items:center;gap:15px;min-width:0;flex:1 1 280px}
        .hero-text{min-width:0;flex:1}
        h1,h2,h3,p{margin:0}
        h1{font-size:clamp(23px,3vw,31px);font-weight:750;line-height:1.22;letter-spacing:-.025em;overflow-wrap:anywhere}
        h2{font-size:17px;font-weight:730;line-height:1.35;letter-spacing:-.015em}
        .muted{color:var(--muted)}
        .owner-line{margin:5px 0 0;color:var(--muted);font-size:13px;overflow-wrap:anywhere}
        .hero-meta{display:flex;align-items:center;gap:8px 15px;flex-wrap:wrap;margin-top:20px;padding-top:16px;border-top:1px solid var(--line);color:var(--muted);font-size:12px}
        .meta-part{display:inline-flex;align-items:center;gap:6px;min-width:0;overflow-wrap:anywhere}
        .meta-part .icon{width:16px;height:16px}
        .type-icon{display:grid;place-items:center;flex:none;width:44px;height:44px;border-radius:11px;background:#edf0f7;color:#596c95}
        .type-icon .icon{width:24px;height:24px}
        .type-icon.folder{background:#efedff;color:#5143df}
        .type-icon.image{background:#e7f5f1;color:#217b69}
        .type-icon.pdf{background:#ffeded;color:#ba4854}
        .type-icon.video,.type-icon.audio{background:#eeeafa;color:#7955b9}
        .type-icon.archive{background:#fff2de;color:#95601d}
        .type-icon.large{width:66px;height:66px;border-radius:16px}
        .type-icon.large .icon{width:34px;height:34px}
        .control{display:inline-flex;min-height:40px;align-items:center;justify-content:center;gap:8px;padding:8px 14px;border:1px solid #dce0e9;border-radius:9px;background:var(--surface);color:#343b50;font-weight:650;font-size:13px;line-height:1.3;text-align:center;transition:background .15s,border-color .15s}
        .control:hover{background:#f5f6fb;border-color:#c9cce0}
        .control .icon{width:17px;height:17px}
        .control.primary{background:var(--accent);border-color:var(--accent);color:#fff}
        .control.primary:hover{background:var(--accent-dark);border-color:var(--accent-dark)}
        .control.full{width:100%}
        .icon-button{width:38px;min-height:38px;padding:0;flex:none}
        .browser{overflow:hidden;scroll-margin-top:14px}
        .browser-top{padding:19px 22px 16px;border-bottom:1px solid var(--line)}
        .section-heading{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
        .breadcrumbs{display:flex;align-items:center;flex-wrap:wrap;gap:6px;color:var(--muted);font-size:12px;min-width:0;margin-bottom:15px}
        .breadcrumbs .icon{width:14px;height:14px;color:#949daf}
        .breadcrumbs a,.breadcrumbs strong{overflow-wrap:anywhere;min-width:0}
        .breadcrumbs a:hover{text-decoration:underline}
        .breadcrumbs strong{color:#424d63}
        .toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:14px;flex-wrap:wrap}
        .search{display:flex;align-items:center;gap:8px;min-width:0;max-width:410px;flex:1 1 200px;border:1px solid #dde1ea;border-radius:9px;background:var(--soft);padding:0 12px;color:#778195}
        .search:focus-within{border-color:var(--accent);background:white}
        .search .icon{width:17px;height:17px}
        .search input{width:100%;min-width:0;min-height:40px;border:0;background:transparent;color:var(--ink);outline:none;font-size:13px}
        .search input:focus-visible{outline:none}
        .view-controls{display:flex;gap:3px;background:#f2f3f7;border:1px solid var(--line);border-radius:10px;padding:3px;flex:none}
        .view-button{display:flex;align-items:center;justify-content:center;gap:5px;min-width:37px;min-height:34px;padding:4px 10px;border:1px solid transparent;border-radius:7px;background:transparent;color:#687389;font-size:12px;font-weight:600}
        .view-button .icon{width:17px;height:17px}
        .view-button[aria-pressed=true]{background:white;border-color:#dfdbfb;color:var(--accent);box-shadow:0 1px 4px #1c1a4510}
        .view-button:hover{color:var(--accent)}
        .entries{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,210px),1fr));gap:12px;padding:20px 22px;min-width:0}
        .entry{display:flex;flex-direction:column;border:1px solid var(--line);border-radius:12px;overflow:hidden;min-width:0;background:white;transition:box-shadow .15s,border-color .15s}
        .entry:hover{border-color:#c7bfff;box-shadow:0 4px 16px #5143df0d}
        .entry-link{display:flex;flex:1;flex-direction:column;align-items:flex-start;gap:12px;padding:15px 14px 12px;color:var(--ink);min-width:0}
        .entry-link:hover .entry-name{color:var(--accent)}
        .entry-info{min-width:0;max-width:100%}
        .entry-name{font-size:13px;font-weight:720;line-height:1.4;display:block;overflow-wrap:anywhere}
        .entry-detail{font-size:11px;color:var(--muted);display:block;margin-top:4px;overflow-wrap:anywhere}
        .entry-footer{display:flex;align-items:center;justify-content:space-between;gap:5px;padding:8px 11px 8px 14px;border-top:1px solid #eff0f5;color:var(--muted);min-height:52px}
        .entry-footer .modified{font-size:11px;min-width:0;overflow-wrap:anywhere}
        .entry-footer .icon-button{width:32px;min-height:32px;border-color:#e9e9f0;background:var(--soft)}
        .entry-footer .icon-button:hover{border-color:#c7bfff;color:var(--accent)}
        .entry-footer .icon-button .icon{width:16px;height:16px}
        .entries.list{display:flex;flex-direction:column;gap:0;padding:4px 22px}
        .entries.list .entry{flex-direction:row;align-items:center;border:0;border-bottom:1px solid var(--line);border-radius:0;overflow:visible}
        .entries.list .entry:last-child{border-bottom:0}
        .entries.list .entry:hover{box-shadow:none;background:#faf9ff}
        .entries.list .entry-link{flex-direction:row;align-items:center;min-width:0;padding:12px 4px;gap:11px}
        .entries.list .entry-footer{flex:none;border:0;padding:8px 4px 8px 12px;gap:16px}
        .entries.list .entry-footer .modified{min-width:95px}
        .count-text{font-size:12px;color:var(--muted);font-weight:550}
        .empty{grid-column:1/-1;text-align:center;padding:43px 16px;color:var(--muted)}
        .empty .type-icon{margin:0 auto 12px}
        .empty h3{font-size:15px;color:var(--ink);margin-bottom:4px}
        .empty p{font-size:13px}
        .preview-body{padding:20px 22px;min-width:0}
        .preview-stage{display:flex;align-items:center;justify-content:center;min-height:180px;max-width:100%;background:#f0f2f7;border:1px solid var(--line);border-radius:12px;overflow:hidden}
        .preview-stage .media{display:block;max-width:100%;max-height:72vh;object-fit:contain}
        .preview-stage audio.media{width:min(100%,520px);margin:20px}
        .preview-stage .preview-frame{display:block;width:100%;height:70vh;min-height:260px;border:0;background:white}
        .preview-caption{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:13px;font-size:12px;color:var(--muted)}
        .preview-caption a{display:inline-flex;gap:5px;align-items:center;font-weight:650}
        .preview-caption a .icon{width:15px;height:15px}
        .history{margin-top:20px;scroll-margin-top:14px}
        .history-heading{padding:20px 22px 16px;border-bottom:1px solid var(--line)}
        .history-title{display:flex;align-items:flex-start;gap:11px;min-width:0}
        .history-title .type-icon{width:37px;height:37px;border-radius:9px}
        .history-title .type-icon .icon{width:20px;height:20px}
        .history-title p{font-size:12px;margin-top:3px;color:var(--muted);overflow-wrap:anywhere}
        .history-list{display:grid;gap:9px;padding:16px 22px 22px}
        .history-item{display:flex;align-items:center;gap:12px;padding:12px 13px;border:1px solid var(--line);border-radius:11px;min-width:0}
        .history-item.current{background:#f8f7ff;border-color:#d8d3fb}
        .history-info{flex:1;min-width:0;overflow-wrap:anywhere}
        .history-info strong{font-size:13px;display:block}
        .history-info small{font-size:11px;color:var(--muted);display:block;line-height:1.6;margin-top:3px}
        .history-current{font-size:10px;color:var(--accent);font-weight:750;text-transform:uppercase;letter-spacing:.04em}
        .history-item .control{flex:none}
        .locked-wrap{min-height:calc(100vh - 165px);display:grid;place-items:center;padding:24px 0}
        .locked{width:min(100%,445px);margin:0 auto;padding:30px 28px;text-align:center}
        .locked .type-icon{margin:0 auto 16px}
        .locked h1{font-size:25px;margin-bottom:9px}
        .locked p{color:var(--muted);font-size:13px;line-height:1.65;overflow-wrap:anywhere}
        .locked .recipient{font-weight:750;color:var(--ink);overflow-wrap:anywhere}
        .locked form{text-align:left;margin-top:17px}
        .locked label{display:block;font-size:12px;font-weight:700;margin-bottom:7px}
        .field{width:100%;min-height:46px;padding:11px 13px;border:1px solid #dce0e9;background:var(--soft);border-radius:9px;color:var(--ink);margin-bottom:13px}
        .field.code{font-size:22px;text-align:center;letter-spacing:.35em;padding-left:calc(13px + .35em)}
        .locked .lock-note{display:flex;align-items:center;justify-content:center;gap:6px;border-top:1px solid var(--line);padding-top:17px;margin-top:22px;font-size:11px}
        .lock-note .icon{width:15px;height:15px;color:var(--green)}
        .notice{padding:11px 13px;border-radius:9px;margin-top:15px;text-align:left;overflow-wrap:anywhere;font-size:13px;background:#fff0f1;color:#a82a43}
        .notice.success{background:var(--green-soft);color:var(--green)}
        footer{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;color:var(--muted);font-size:11px;padding:23px clamp(16px,3vw,36px);width:100%;max-width:1440px;margin:0 auto}
        footer span:last-child{display:inline-flex;align-items:center;gap:5px}
        footer .icon{width:13px;height:13px}
        @media(max-width:900px){.shell{grid-template-columns:205px minmax(0,1fr)}.sidebar{padding:22px 13px}.brand-logo{width:158px}.content{padding-top:22px}}
        @media(max-width:720px){.shell{display:block}.sidebar{position:static;height:auto;padding:12px 15px;display:block}.brand{padding:0;border:0;flex-direction:row;align-items:center;justify-content:space-between;gap:12px}.brand-logo{width:130px;height:36px}.brand-cloud{font-size:13px;white-space:nowrap}.brand-cloud .icon{width:17px;height:17px}.nav-label,.sidebar-note{display:none}.side-nav:not(:empty){display:flex;flex-wrap:wrap;gap:5px;margin-top:10px}.side-link{padding:8px 10px;font-size:12px}.side-link .icon{width:16px;height:16px}.topbar{min-height:52px;padding:11px 15px}.topbar-title{font-size:13px}.topbar-title .icon{width:17px;height:17px}.topbar-status{font-size:11px}.topbar-status .status-label{display:none}.content{padding:15px 12px 0}.hero{margin-bottom:13px;padding:18px}.browser-top,.history-heading{padding:16px 14px 13px}.entries{padding:14px;gap:9px}.entries.list{padding:3px 14px}.history-list{padding:12px 14px 15px}.preview-body{padding:14px}.locked-wrap{min-height:0;padding:25px 0 35px}.locked{padding:25px 20px}.history{margin-top:14px}.hero-meta{margin-top:16px;padding-top:13px}}
        @media(max-width:440px){.hero-identity{flex-basis:100%;gap:10px}.type-icon.large{width:50px;height:50px;border-radius:12px}.type-icon.large .icon{width:27px;height:27px}.hero-row>.control{width:100%}.hero-row{gap:14px}.brand-logo{width:112px}.brand-cloud{font-size:12px}.topbar-title{font-size:12px}.entries{grid-template-columns:repeat(2,minmax(0,1fr))}.entry-link{padding:12px 10px 10px;gap:9px}.entry-footer{padding:7px 8px 7px 10px;min-height:46px}.entry-name{font-size:12px}.entries.list .entry-footer{padding-left:5px;gap:5px}.entries.list .entry-footer .modified{display:none}.view-button{padding:4px 7px}.toolbar{gap:8px}.history-item{flex-wrap:wrap;gap:8px;padding:10px}.history-info{flex:1 1 130px}.history-item .control{margin-left:auto}.preview-stage .preview-frame{height:58vh}.locked{padding:23px 17px}}
        @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*,*::before,*::after{transition:none!important}}
    </style>
</head>
<body>
<svg xmlns="http://www.w3.org/2000/svg" style="position:absolute;width:0;height:0;overflow:hidden" aria-hidden="true" focusable="false">
    <symbol id="i-cloud" viewBox="0 0 24 24"><path d="M20 16a4 4 0 0 0-1.5-7.7A7 7 0 0 0 5 10a3.5 3.5 0 0 0 .5 7H20"/><path d="m9 13 3-3 3 3M12 10v10"/></symbol>
    <symbol id="i-folder" viewBox="0 0 24 24"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></symbol>
    <symbol id="i-file" viewBox="0 0 24 24"><path d="M6 3h8l5 5v13H6zM14 3v6h5M9 13h7m-7 4h7"/></symbol>
    <symbol id="i-image" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m3 17 5-5 4 4 3-3 6 6"/></symbol>
    <symbol id="i-video" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="m10 8 6 4-6 4z"/></symbol>
    <symbol id="i-audio" viewBox="0 0 24 24"><path d="M9 18V5l11-2v13M9 18a3 3 0 1 1-3-3c1.7 0 3 1.3 3 3Zm11-2a3 3 0 1 1-3-3c1.7 0 3 1.3 3 3Z"/></symbol>
    <symbol id="i-archive" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="5" rx="1"/><path d="M6 9v11h12V9m-8 4h4"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24"><path d="m12 3 8 3v6c0 4-3.3 7-8 9-4.7-2-8-5-8-9V6z"/><path d="m9 12 2 2 4-4"/></symbol>
    <symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/></symbol>
    <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/></symbol>
    <symbol id="i-link" viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.1 0l3-3A5 5 0 0 0 13 2.9l-1.5 1.5M14 11a5 5 0 0 0-7.1 0l-3 3A5 5 0 0 0 11 21.1l1.5-1.5"/></symbol>
    <symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v2m1-15a3 3 0 0 1 0 6m2 2a5 5 0 0 1 3 5v2"/></symbol>
    <symbol id="i-download" viewBox="0 0 24 24"><path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></symbol>
    <symbol id="i-grid" viewBox="0 0 24 24"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></symbol>
    <symbol id="i-list" viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11M4 6h1M4 12h1M4 18h1"/></symbol>
    <symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></symbol>
    <symbol id="i-right" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
    <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.4-6 10-6 10 6 10 6-3.4 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="2.5"/></symbol>
    <symbol id="i-open" viewBox="0 0 24 24"><path d="M13 5h6v6m0-6-9 9m8-1v6H5V6h6"/></symbol>
    <symbol id="i-alert" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v6m0 4h.01"/></symbol>
</svg>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            @php
                // Inline the trusted application logo so the isolated sharing host
                // does not need to expose application asset routes or other hosts.
                $logoPath = base_path('argon/img/encore/logo.png');
                $logoBytes = is_readable($logoPath) ? @file_get_contents($logoPath) : false;
            @endphp
            @if ($logoBytes)
                <img class="brand-logo" src="data:image/png;base64,{{ base64_encode($logoBytes) }}" alt="Encore Custom">
            @else
                <strong class="brand-fallback">ENCORE CUSTOM</strong>
            @endif
            <span class="brand-cloud"><svg class="icon" aria-hidden="true"><use href="#i-cloud"/></svg>Encore Cloud</span>
        </div>
        @yield('navigation')
        <div class="sidebar-note">
            <strong><svg class="icon" aria-hidden="true"><use href="#i-shield"/></svg>Secure file sharing</strong>
            Open files shared with you without an Encore Cloud account.
        </div>
    </aside>
    <div class="workspace">
        <header class="topbar">
            <div class="topbar-title"><svg class="icon" aria-hidden="true"><use href="#i-cloud"/></svg>File sharing</div>
            <div class="topbar-status">
                @yield('status')
            </div>
        </header>
        <main class="content" id="main-content">
            @yield('content')
        </main>
        <footer>
            <span>Encore Custom &middot; Encore Cloud</span>
            <span><svg class="icon" aria-hidden="true"><use href="#i-shield"/></svg>Secure file sharing</span>
        </footer>
    </div>
</div>
@yield('scripts')
</body>
</html>
