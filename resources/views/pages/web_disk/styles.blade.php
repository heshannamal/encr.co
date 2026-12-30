<style nonce="{{ $nonce }}">
:root{color-scheme:light;--ink:#151b2b;--muted:#66738a;--accent:#5144df;--accent-soft:#efedff;--line:#e0e5ef;--canvas:#f5f6fa;--surface:#fff;--sidebar:#212629;--sidebar-text:#b5bdc6;--sidebar-active:#191d20;--sidebar-red:#f0787b;--danger:#b42318;--success:#16734a;font:14px/1.45 system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
*{box-sizing:border-box}
body{margin:0;color:var(--ink);background:var(--canvas)}
button,input,select{font:inherit}
a{color:var(--accent);text-decoration:none}
button,a,input{outline-offset:3px}
button:focus-visible,a:focus-visible,input:focus-visible{outline:2px solid var(--accent)}
button{cursor:pointer}
button:disabled{cursor:not-allowed;opacity:.5}
button{color:inherit}
h1,h2,h3,p{margin:0}
svg{width:20px;height:20px;flex:none;vertical-align:middle}
button svg{width:16px;height:16px} [hidden]{display:none!important}
.encore-logo{display:block;width:100%;max-width:190px;height:auto;max-height:64px;object-fit:contain}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:38px;padding:8px 13px;border:1px solid var(--line);border-radius:9px;background:#fff;font-weight:650;font-size:13px;white-space:nowrap}
.btn:hover:not(:disabled){background:#f7f8fb}
.btn.primary{background:var(--accent);color:white;border-color:var(--accent)}
.btn.primary:hover:not(:disabled){background:#4134d1}
.btn.danger{color:var(--danger)}
.btn.icon{padding:8px;min-width:38px}
.btn.ghost{background:transparent;border-color:transparent}
.field label{display:block;font-size:12px;font-weight:700;margin-bottom:7px;color:#435169}
.field input{width:100%;min-height:43px;padding:10px 13px;border:1px solid var(--line);border-radius:9px;background:#fff;color:var(--ink)}
.field input:focus{border-color:var(--accent)}
.muted{color:var(--muted)}
.tiny{font-size:12px}
.badge{display:inline-flex;gap:5px;align-items:center;color:var(--success);background:#e8f6ee;padding:5px 9px;border-radius:20px;font-size:11px;font-weight:700}
.badge.read-only{background:#fff3d8;color:#895a09}

/* Web Disk sign-in, using the EC brand surface. */
.login-shell{min-height:100vh;min-height:100dvh;display:grid;place-items:center;padding:24px;background:var(--canvas)}
.login-card{width:min(100%,440px);background:white;border:1px solid var(--line);border-radius:16px;overflow:hidden;box-shadow:0 16px 50px #1e2b5015}
.login-brand{background:var(--sidebar);color:#fff;display:flex;flex-direction:column;align-items:center;gap:16px;padding:28px 24px 24px;text-align:center}
.login-brand span{font-size:19px;font-weight:750}
.login-brand small{display:block;color:var(--sidebar-text);font-size:12px;font-weight:500;margin-top:4px}
.login-content{padding:28px 32px}
.login-card h1{font-size:26px;letter-spacing:-.6px;margin:0 0 6px}
.login-card form{display:grid;gap:17px;margin-top:24px}
.login-card .btn.primary{width:100%;min-height:44px}
.login-footer{padding-top:20px;margin-top:22px;border-top:1px solid var(--line);font-size:12px;color:var(--muted);line-height:1.7}
.login-footer p{margin-top:10px}
.error{color:var(--danger);border:1px solid #f6d1cd;background:#fff3f2;border-radius:9px;padding:11px 13px;margin-top:15px}

/* EC layout: one sidebar, a separate header, and a top-aligned workspace. */
.shell{display:grid;grid-template-columns:250px minmax(0,1fr);grid-template-rows:auto 1fr;grid-template-areas:"sidebar header" "sidebar main";min-height:100vh;min-height:100dvh;align-items:start}
.sidebar{grid-area:sidebar;position:sticky;top:0;height:100vh;height:100dvh;overflow:auto;background:var(--sidebar);color:var(--sidebar-text);display:flex;flex-direction:column;gap:24px;min-width:0}
.sidebar-brand{display:flex;justify-content:center;align-items:center;min-height:90px;padding:24px 22px 18px}
.sidebar-brand:focus-visible{outline-offset:-4px}
.sidebar-storage{min-width:0}
.nav-label{display:flex;align-items:center;gap:13px;color:var(--sidebar-red);background:var(--sidebar-active);border-left:3px solid var(--sidebar-red);padding:14px 21px;font-size:13px;font-weight:650}
.nav-label svg{width:18px;height:18px}
.nav{display:grid;gap:3px;margin:8px 0}
.nav button{display:flex;align-items:center;gap:11px;text-align:left;padding:12px 13px 12px 37px;background:transparent;border:0;border-left:3px solid transparent;color:var(--sidebar-text);font-size:13px;font-weight:550;min-width:0;overflow-wrap:anywhere}
.nav button:hover:not(:disabled){background:#2c3236;color:white}
.nav button.active{background:var(--sidebar-active);color:var(--sidebar-red);border-left-color:var(--sidebar-red);font-weight:700}
.nav button:focus-visible{outline-offset:-3px;outline-color:#c8c4ff}
.quota{margin:auto 16px 18px;padding:15px 13px;background:#292f33;border:1px solid #3a4248;border-radius:11px;min-width:0}
.quota-label{font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#c4cbd2}
.quota strong{display:block;margin:9px 0 5px;font-size:14px;color:white;overflow-wrap:anywhere}
.quota .muted{color:var(--sidebar-text);overflow-wrap:anywhere}
.quota progress{width:100%;height:7px;display:block;appearance:none;border:0;border-radius:6px;background:#41484f;accent-color:#9b92ff;margin:12px 0}
.quota progress::-webkit-progress-bar{background:#41484f;border-radius:6px}
.quota progress::-webkit-progress-value{background:#9b92ff;border-radius:6px}
.quota progress::-moz-progress-bar{background:#9b92ff;border-radius:6px}
.topbar{grid-area:header;min-width:0;min-height:68px;background:var(--surface);border-bottom:1px solid var(--line);display:grid;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);align-items:center;gap:12px;padding:10px 24px;position:sticky;top:0;z-index:5}
.header-home{display:inline-flex;align-items:center;justify-self:start;gap:8px;color:var(--ink);font-size:12px;font-weight:650;white-space:nowrap}
.header-home:hover{color:var(--accent)}
.header-home .back-icon{display:grid;place-items:center;border:1px solid var(--line);width:30px;height:30px;border-radius:50%}
.back-icon svg{transform:rotate(180deg);width:16px;height:16px}
.header-title{font-size:18px;font-weight:750;white-space:nowrap;text-align:center}
.mobile-brand{display:none}
.account{display:flex;align-items:center;justify-content:flex-end;gap:10px;min-width:0}
.account .badge,.account form{flex:none}
.avatar{width:34px;height:34px;flex:none;display:grid;place-items:center;border-radius:50%;background:var(--accent-soft);color:var(--accent);font-weight:750}
.account-name{min-width:0;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:700;font-size:13px}
.account-name small{display:block;color:var(--muted);font-weight:400;font-size:11px;overflow:hidden;text-overflow:ellipsis}
.main{grid-area:main;min-width:0;padding:26px 28px 42px;max-width:1600px;width:100%;margin:0 auto;align-self:start}
.eyebrow{font-size:11px;color:var(--muted);font-weight:750;letter-spacing:.85px;text-transform:uppercase}
.heading{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin:5px 0 16px}
.heading h1{font-size:29px;letter-spacing:-.8px;overflow-wrap:anywhere;min-width:0}
.heading-actions,.toolbar{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.breadcrumbs{display:flex;align-items:center;gap:5px;flex-wrap:wrap;margin:0 0 18px;color:var(--muted);font-size:13px}
.crumb{border:0;background:transparent;padding:4px 5px;border-radius:4px;color:var(--muted);overflow-wrap:anywhere}
.crumb:hover{background:var(--accent-soft);color:var(--accent)}
.crumb:last-child{font-weight:750;color:var(--ink)}
.panel{border:1px solid var(--line);border-radius:15px;background:var(--surface);min-width:0;overflow:hidden}
.toolbar{padding:13px 15px;border-bottom:1px solid var(--line);justify-content:space-between}
.search{display:flex;align-items:center;gap:8px;min-width:0;flex:1;max-width:550px;background:var(--canvas);border:1px solid var(--line);padding:0 12px;border-radius:9px;color:var(--muted)}
.search:focus-within{border-color:var(--accent)}
.search input{border:0;background:transparent;min-width:0;flex:1;width:100%;height:37px;outline:none;color:var(--ink)}
.view-toggle{display:flex;gap:4px}
.view-toggle .active{background:var(--accent-soft);color:var(--accent);border-color:#cac4ff}
.file-list{min-height:240px}
#itemCount{margin-top:9px}
.file-row{display:grid;grid-template-columns:minmax(0,1fr) 95px 155px 100px;align-items:center;gap:10px;padding:10px 15px;border-bottom:1px solid #edf0f5;min-height:57px}
.file-row:last-child{border-bottom:0}
.file-row.header{background:#f8f9fc;font-size:11px;text-transform:uppercase;letter-spacing:.5px;font-weight:700;color:var(--muted);min-height:38px}
.file-name{display:flex;align-items:center;text-align:left;gap:11px;min-width:0;padding:2px;border:0;background:transparent;font-weight:650;overflow:hidden}
.file-name span{overflow-wrap:anywhere;word-break:break-word;min-width:0}
.file-name:hover{color:var(--accent)}
.file-icon{display:grid;place-items:center;width:35px;height:35px;border-radius:9px;color:var(--accent);background:var(--accent-soft);flex:none}
.file-icon.folder{color:#b77a16;background:#fff4db}
.file-actions{display:flex;justify-content:flex-end;gap:5px;align-items:center}
.file-actions .btn{min-height:36px;min-width:36px;padding:6px 8px}
.file-row.header>:last-child{text-align:right}
.file-row .modified{overflow-wrap:anywhere}
.file-row:not(.header):hover{background:#fafbfe}
.file-name:focus-visible{outline-offset:0}
.file-list.grid .file-name span{max-width:100%}
.file-list.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,185px),1fr));gap:12px;padding:15px;align-content:start}
.file-list.grid .file-row{display:flex;flex-direction:column;align-items:stretch;justify-content:space-between;border:1px solid var(--line);border-radius:12px;padding:13px;gap:12px}
.file-list.grid .file-name{min-height:70px;flex-direction:column;align-items:flex-start}
.file-list.grid .file-icon{width:44px;height:44px}
.file-list.grid .file-row.header,.file-list.grid .modified{display:none}
.file-list.grid .file-actions{justify-content:flex-end}
.file-list.grid .empty{grid-column:1/-1}
.empty{padding:66px 20px;text-align:center;color:var(--muted);display:grid;justify-items:center;gap:9px}
.empty svg{width:44px;height:44px;color:#a9b3c6}
.empty strong{color:#46546b}
.status{font-size:12px;margin:0 0 13px;padding:10px 12px;border:1px solid var(--line);border-radius:9px;background:#fff;overflow-wrap:anywhere}
.status.error{color:var(--danger);background:#fff3f2;border-color:#f6d1cd}
.status.success{color:var(--success);background:#eefaf2;border-color:#c9ead5}
.upload-progress{width:100%;max-width:350px;accent-color:var(--accent);display:block;margin-top:7px}
dialog{border:1px solid var(--line);border-radius:16px;width:min(540px,calc(100vw - 28px));max-height:calc(100vh - 28px);max-height:calc(100dvh - 28px);padding:0;color:var(--ink);box-shadow:0 16px 55px #15223a33}
dialog[open]{display:flex;flex-direction:column;overflow:hidden}
#operationForm{display:flex;flex-direction:column;min-height:0;max-height:100%}
dialog::backdrop{background:#19223b70}
.dialog-head,.dialog-foot{flex:none;display:flex;align-items:center;gap:10px;justify-content:space-between;padding:16px 20px;border-bottom:1px solid var(--line)}
.dialog-head h2{font-size:17px;overflow-wrap:anywhere;min-width:0}
.dialog-head .btn{flex:none}
.dialog-body{padding:19px 20px;display:grid;gap:15px;overflow:auto;min-height:0;max-height:65vh;max-height:65dvh;overflow-wrap:anywhere}
.dialog-foot{border-bottom:0;border-top:1px solid var(--line);justify-content:flex-end;flex-wrap:wrap}
.row-menu{display:grid;gap:6px}
.row-menu .btn{justify-content:flex-start}
.tree{border:1px solid var(--line);border-radius:10px;padding:7px;max-height:260px;min-height:125px;overflow:auto}
.branch-child{margin-left:13px;padding-left:7px;border-left:1px solid var(--line)}
.tree-row{display:flex;align-items:center;gap:4px;border-radius:6px;min-height:34px}
.tree-row.selected{background:var(--accent-soft);color:var(--accent)}
.tree-row button{border:0;background:transparent;text-align:left;min-height:34px;padding:4px 5px}
.tree-row .twisty{width:25px;flex:none}
.tree-row .folder-select{flex:1;display:flex;align-items:center;gap:7px;min-width:0;overflow-wrap:anywhere}
.tree-row .folder-select svg{color:#b77a16}
.tree-selected{padding:10px 12px;background:var(--canvas);border-radius:8px;overflow-wrap:anywhere}
.preview-dialog{width:min(1050px,95vw)}
.preview-dialog .dialog-body{max-height:72vh;max-height:72dvh;min-height:0;background:#f1f3f8;display:flex;align-items:center;justify-content:center}
.preview-dialog img{max-width:100%;max-height:65vh;max-height:65dvh;object-fit:contain}
.preview-dialog iframe{width:100%;height:65vh;height:65dvh;min-height:120px;border:0;background:white}
.preview-dialog .dialog-head h2{max-width:80%;word-break:break-word}
.upload-zone{border:1px dashed var(--line);border-radius:12px;padding:12px}

/* Adapt to small laptops before collapsing the sidebar for tablets and phones. */
@media (max-width:1350px){
  .topbar{grid-template-columns:minmax(0,1fr) auto minmax(0,1.25fr);gap:10px;padding-inline:18px}
  .account{gap:7px}
  .account-name{max-width:110px}
}
@media (max-width:1150px){
  .shell{grid-template-columns:215px minmax(0,1fr)}
  .main{padding:22px 18px 36px}
  .account-name{display:none}
  .file-list:not(.grid) .file-row{grid-template-columns:minmax(0,1fr) 85px 100px;gap:8px}
  .file-list:not(.grid) .modified{display:none}
}
@media (max-width:900px){
  .shell{grid-template-columns:185px minmax(0,1fr)}
  .sidebar-brand{padding-inline:15px}
  .nav button{padding-left:22px}
  .topbar{padding-inline:14px;grid-template-columns:1fr auto 1fr}
  .header-home span:last-child,.account .avatar{display:none}
  .file-row{padding-inline:10px}
}
@media (max-width:780px){
  .shell{grid-template-columns:minmax(0,1fr);grid-template-rows:auto auto 1fr;grid-template-areas:"header" "sidebar" "main"}
  .topbar{position:static;display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px;padding:10px 14px;min-height:64px}
  .header-home,.sidebar-brand,.nav-label{display:none}
  .mobile-brand{display:flex;align-items:center;justify-content:center;width:140px;padding:8px;background:var(--sidebar);border-radius:6px;flex:none}
  .mobile-brand .encore-logo{max-height:38px}
  .header-title{font-size:16px;flex:1;white-space:normal;min-width:0;overflow-wrap:anywhere}
  .account{gap:8px}
  .sidebar{position:static;height:auto;overflow:visible;padding:10px 14px;gap:9px}
  .nav{display:flex;flex-wrap:wrap;gap:5px;margin:0}
  .nav button{justify-content:center;padding:10px 9px;flex:1 1 auto;border:1px solid transparent;border-radius:7px}
  .nav button.active{border:1px solid #75464a;background:var(--sidebar-active)}
  .quota{margin:0;padding:9px 12px;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);align-items:center;gap:5px 12px}
  .quota strong{margin:0;text-align:right;font-size:12px}
  .quota progress{margin:0}
  .quota .tiny{font-size:11px;text-align:right}
  .main{padding:19px 14px 28px}
  .heading{margin-bottom:12px}
  .heading h1{font-size:25px}
  .toolbar{padding:10px}
}
@media (max-width:520px){
  .topbar{padding:10px 12px;gap:8px}
  .mobile-brand{width:126px}
  .header-title{order:3;flex:1 0 100%;text-align:left;font-size:15px}
  .topbar .account{margin-left:auto}
  .topbar .btn{padding-inline:10px}
  .sidebar{padding:9px 10px}
  .nav button{font-size:12px;gap:6px;padding:9px 7px}
  .main{padding:16px 10px 26px}
  .heading-actions{width:100%;gap:6px}
  .heading-actions .btn{flex:1 1 auto;font-size:12px;padding:8px 9px;min-width:0}
  .toolbar{gap:6px}
  .search{padding:0 8px;max-width:none}
  .search input{font-size:13px}
  .file-list:not(.grid) .file-row{grid-template-columns:minmax(0,1fr) 80px;gap:5px;padding:9px 10px}
  .file-list:not(.grid) .file-size{display:none}
  .file-name{gap:8px}
  .file-actions{gap:3px}
  .file-list.grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;padding:9px}
  .file-list.grid .file-row{padding:10px;min-width:0}
  .file-list.grid .file-name{font-size:13px}
  .file-list.grid .file-name span{overflow-wrap:anywhere}
  .login-shell{padding:14px}
  .login-content{padding:22px}
  .dialog-body{padding:15px}
  .dialog-head,.dialog-foot{padding:12px 15px}
  .dialog-head h2{font-size:16px}
  .dialog-foot .btn{min-height:40px}
}
@media (max-width:360px){
  .topbar .account .badge{font-size:10px;padding:4px 6px}
  .mobile-brand{width:110px}
  .nav button{flex-basis:calc(50% - 5px)}
  .file-list.grid{grid-template-columns:minmax(0,1fr)}
  .heading-actions .btn{flex-basis:calc(50% - 6px)}
}
@media (max-height:530px){
  .login-shell{place-items:start center}
  .sidebar-brand{min-height:72px}
  .sidebar{gap:12px}
}
</style>
