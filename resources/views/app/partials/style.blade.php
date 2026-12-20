<style>
:root{--ink:#141616;--ink2:#1d1f1f;--muted:#6b6f70;--line:#e7e2d7;--bg:#f7f5f0;--gold:#b8924f;--gold2:#d9bd84;--ok:#1a7f37;--warn:#b7791f;--bad:#b42318;--blue:#1f6feb}
*{box-sizing:border-box;-webkit-tap-highlight-color:transparent}
html,body{margin:0}body{background:var(--bg);color:var(--ink2);font-family:"Noto Kufi Arabic","Noto Sans Arabic",Tahoma,"Segoe UI",sans-serif;font-size:16px;line-height:1.55;padding-bottom:calc(78px + env(safe-area-inset-bottom))}
a{color:inherit;text-decoration:none}
.hd{background:var(--ink);color:#fff;padding:14px 16px 16px;padding-top:calc(14px + env(safe-area-inset-top));display:flex;align-items:center;gap:12px;position:sticky;top:0;z-index:5}
.hd img{width:38px;height:38px}.hd .t{flex:1;min-width:0}.hd .t b{display:block;font-size:18px}.hd .t small{color:var(--gold2);font-size:12px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.bell{position:relative;font-size:20px}.bell i{position:absolute;top:-6px;left:-10px;background:var(--bad);color:#fff;font-style:normal;font-size:11px;border-radius:9px;padding:0 6px;font-weight:700}
.body{padding:12px 14px;display:flex;flex-direction:column;gap:10px;max-width:720px;margin:0 auto}
.tabs{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none;margin:0 -14px;padding:0 14px 2px}.tabs::-webkit-scrollbar{display:none}
.tabs a{padding:7px 14px;border-radius:99px;background:#fff;border:1px solid var(--line);font-size:13px;white-space:nowrap}.tabs a.on{background:var(--gold);border-color:var(--gold);color:#fff;font-weight:700}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:14px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.card.new{border:2px solid var(--gold)}.card.dim{opacity:.75}
.row{display:flex;align-items:center;gap:8px}.grow{flex:1;min-width:0}
.chip{font-size:12px;border-radius:99px;padding:2px 10px;font-weight:700;white-space:nowrap}
.c-new{background:#fff4dc;color:var(--warn)}.c-prog{background:#e3efff;color:var(--blue)}.c-ok{background:#ddf4e4;color:var(--ok)}.c-bad{background:#fde6e4;color:var(--bad)}.c-way{background:#f3e8ff;color:#7c3aed}.c-gray{background:#eef0f1;color:var(--muted)}
.muted{color:var(--muted);font-size:13px}.ltr{direction:ltr;unicode-bidi:isolate;display:inline-block}
.ref{font-family:ui-monospace,monospace;font-size:20px;font-weight:700;direction:ltr;text-align:right;letter-spacing:1px;word-break:break-all;user-select:all}
.amt{display:flex;gap:8px;margin:10px 0}.amt div{flex:1;background:var(--bg);border-radius:12px;padding:8px;text-align:center}.amt b{display:block;font-size:18px}.amt .miss{background:#fde6e4}.amt .miss b{color:var(--bad)}
.btns{display:flex;gap:8px;margin-top:10px;flex-wrap:wrap}.btns form{display:flex;flex:1;min-width:120px}
button,.b{font:inherit;border:0;flex:1;text-align:center;border-radius:12px;padding:12px;font-weight:700;font-size:15px;cursor:pointer;background:var(--gold);color:#fff;display:block;width:100%}
button:disabled{opacity:.6}
.b-ok{background:var(--ok)!important;color:#fff}.b-bad{background:#fff!important;color:var(--bad)!important;border:1.5px solid var(--bad)!important}.b-gh{background:#fff!important;color:var(--ink2)!important;border:1px solid var(--line)!important;font-weight:600}.b-dark{background:var(--ink)!important}
input,select,textarea{font:inherit;padding:11px 12px;border:1px solid var(--line);border-radius:12px;background:#fff;width:100%;color:var(--ink2)}
label{display:block;font-size:13px;color:var(--muted);margin:8px 0 4px}
details.more{margin-top:8px}details.more summary{list-style:none;color:var(--bad);font-weight:700;font-size:14px;cursor:pointer;padding:6px 0}details.more summary::-webkit-details-marker{display:none}
details.more form{display:flex;flex-direction:column;gap:8px;margin-top:6px}
.room{width:56px;height:56px;flex:0 0 56px;border-radius:14px;background:var(--ink);color:var(--gold2);display:flex;flex-direction:column;align-items:center;justify-content:center;font-weight:800;font-size:20px;line-height:1;text-align:center}.room small{font-size:10px;color:#ccc;font-weight:400;margin-top:3px}.room.sm{font-size:14px}
ul.items{padding-inline-start:20px;margin:8px 0}ul.items li{font-size:16px}
.note{background:#fff4dc;border-radius:10px;padding:6px 10px;font-size:13px;margin-top:6px}
.steps{display:flex;gap:4px;margin:10px 0 4px}.steps i{flex:1;height:5px;border-radius:3px;background:var(--line)}.steps i.on{background:var(--gold)}
.flash{background:#ddf4e4;color:var(--ok);border-radius:12px;padding:10px 12px;font-weight:700}
.err{background:#fde6e4;color:var(--bad);border-radius:12px;padding:10px 12px}
.empty{text-align:center;color:var(--muted);padding:50px 10px}.empty b{display:block;font-size:40px}
.nav{position:fixed;bottom:0;left:0;right:0;background:#fff;border-top:1px solid var(--line);display:flex;padding:8px 4px calc(10px + env(safe-area-inset-bottom));z-index:5}
.nav a{flex:1;text-align:center;font-size:12px;color:var(--muted);min-width:0}.nav a b{display:block;font-size:20px;line-height:1.3}.nav a.on{color:var(--gold);font-weight:700}
.nav a{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;padding-top:6px}.nav a b{position:relative;width:fit-content;margin:0 auto}
.nav a .n{position:absolute;top:-3px;left:-14px;background:var(--bad);color:#fff;border-radius:9px;padding:0 6px;font-size:10px;line-height:16px;font-weight:700}
.kv{display:grid;grid-template-columns:auto 1fr;gap:4px 12px;font-size:14px}.kv span{color:var(--muted)}
h3.sec{margin:6px 2px 0;font-size:15px;color:var(--muted)}
.grid2{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px}
.rm{background:#fff;border:1px solid var(--line);border-radius:14px;padding:12px;border-top:6px solid #ccc}.rm.ready{border-top-color:var(--ok)}.rm.dirty{border-top-color:var(--bad)}.rm.cleaning{border-top-color:var(--warn)}.rm.maintenance{border-top-color:#555}
.rm b{font-size:22px}.rm .st{font-size:13px;font-weight:700}.rm.ready .st{color:var(--ok)}.rm.dirty .st{color:var(--bad)}.rm.cleaning .st{color:var(--warn)}
.pager{display:flex;gap:8px}.pager a{flex:1}
</style>
