<style>
.mr-page{max-width:1320px;margin:0 auto;padding:clamp(12px,2.4vw,28px);color:var(--app-text,#283142)}
.mr-hero{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;padding:clamp(18px,3vw,30px);border-radius:20px;color:#fff;background:radial-gradient(ellipse at 12% 15%,#6a1c19 0,#3a0f10 55%,#1d0809 100%);border:1px solid #d6ae6355;box-shadow:0 18px 50px #2a0a0a2e}
.mr-kicker{display:inline-flex;align-items:center;gap:6px;color:#e7c57f;font-size:10.5px;font-weight:900;letter-spacing:.14em}
.mr-kicker .material-icons{font-size:16px}
.mr-hero h1{margin:8px 0 6px;color:#fff;font-family:Georgia,'Times New Roman',serif;font-size:clamp(26px,3.8vw,40px);font-weight:700;line-height:1.1}
.mr-hero p{max-width:640px;margin:0;color:#f3e6e2bd;font-size:14px;line-height:1.55}
.mr-exports{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end}
.mr-export{display:inline-flex;align-items:center;gap:7px;min-height:42px;padding:9px 15px;border:1px solid #f3d08a88;border-radius:11px;background:#ffffff12;color:#fff;font-weight:800;font-size:13.5px;text-decoration:none;white-space:nowrap}
.mr-export:hover{background:#ffffff22;color:#fff;text-decoration:none}
.mr-export.is-primary{border-color:transparent;background:linear-gradient(115deg,#c99a4c,#fbe7b0 50%,#c99a4c);color:#3a0d0c}
.mr-export.is-primary:hover{color:#3a0d0c;filter:brightness(1.05)}
.mr-export .material-icons{font-size:18px}
.mr-filters{display:flex;flex-wrap:wrap;align-items:flex-end;gap:12px;margin-top:16px;padding:16px 18px;border:1px solid var(--app-border,#e3e6ec);border-radius:16px;background:var(--app-surface,#fff)}
.mr-field{display:grid;gap:5px;min-width:150px}
.mr-field label,.mr-field>span{margin:0;color:var(--app-muted,#6b7385);font-size:11.5px;font-weight:800;letter-spacing:.03em;text-transform:uppercase}
.mr-field select,.mr-field input{min-height:42px;padding:0 11px;border:1px solid var(--app-border,#dfe3ea);border-radius:10px;background:var(--app-surface,#fff);color:inherit;font-size:14px}
.mr-toggle{display:inline-flex;padding:3px;border:1px solid var(--app-border,#dfe3ea);border-radius:11px;background:var(--app-bg,#f5f6f8)}
.mr-toggle label{margin:0;padding:8px 13px;border-radius:8px;font-size:13px;font-weight:750;cursor:pointer;text-transform:none;letter-spacing:0;color:var(--app-text,#283142)}
.mr-toggle input{position:absolute;opacity:0;pointer-events:none}
.mr-toggle input:checked+span{color:#fff}
.mr-toggle label:has(input:checked){background:#8c1d1b;color:#fff}
.mr-submit{min-height:42px;padding:0 18px;border:0;border-radius:10px;background:#8c1d1b;color:#fff;font-weight:800;cursor:pointer}
.mr-years{display:flex;flex-wrap:wrap;gap:6px}
.mr-years a{padding:8px 14px;border:1px solid var(--app-border,#dfe3ea);border-radius:999px;color:var(--app-text,#283142);font-weight:800;font-size:13.5px;text-decoration:none}
.mr-years a.is-active{border-color:#8c1d1b;background:#8c1d1b;color:#fff}
.mr-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;margin-top:16px}
.mr-kpi{position:relative;display:grid;gap:3px;padding:16px 18px;border:1px solid var(--app-border,#e3e6ec);border-radius:16px;background:var(--app-surface,#fff);overflow:hidden}
.mr-kpi:before{position:absolute;inset:0 0 auto;height:3px;content:"";background:#8c1d1b}
.mr-kpi.is-gold:before{background:#d6ae63}.mr-kpi.is-green:before{background:#1d7a3e}
.mr-kpi small{color:var(--app-muted,#6b7385);font-size:11.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
.mr-kpi strong{font-size:clamp(20px,2.2vw,26px);line-height:1.2}
.mr-kpi span{color:var(--app-muted,#6b7385);font-size:12.5px}
.mr-pos{color:#1d7a3e}.mr-neg{color:#b42318}
.mr-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:14px}
.mr-card{margin-top:14px;padding:18px 20px;border:1px solid var(--app-border,#e3e6ec);border-radius:16px;background:var(--app-surface,#fff);min-width:0}
.mr-grid .mr-card{margin-top:0}
.mr-card h2{display:flex;align-items:center;gap:8px;margin:0 0 14px;font-size:16px;font-weight:850}
.mr-card h2 .material-icons{color:#9b6e2e;font-size:20px}
.mr-card h2 small{margin-left:auto;color:var(--app-muted,#6b7385);font-size:12px;font-weight:600}
.mr-legend{display:flex;gap:16px;margin-top:10px;color:var(--app-muted,#6b7385);font-size:12.5px}
.mr-legend i{display:inline-block;width:11px;height:11px;margin-right:6px;border-radius:3px;vertical-align:-1px}
.mr-empty{padding:22px;color:var(--app-muted,#6b7385);text-align:center}
.mr-table-wrap{overflow-x:auto}
.mr-table{width:100%;border-collapse:collapse;font-size:13.5px}
.mr-table th{padding:10px;border-bottom:2px solid var(--app-border,#e3e6ec);color:var(--app-muted,#6b7385);font-size:11px;letter-spacing:.04em;text-align:left;text-transform:uppercase;white-space:nowrap}
.mr-table td{padding:10px;border-bottom:1px solid var(--app-border,#eef0f4);vertical-align:top}
.mr-table .num{text-align:right;white-space:nowrap}
.mr-table tfoot td{border-top:2px solid #d6ae63;background:color-mix(in srgb,#d6ae63 10%,var(--app-surface,#fff));font-weight:850}
.mr-table small{display:block;color:var(--app-muted,#6b7385);font-size:12px}
.mr-search{min-height:38px;width:min(280px,100%);margin-left:auto;padding:0 11px;border:1px solid var(--app-border,#dfe3ea);border-radius:10px;background:var(--app-surface,#fff);color:inherit;font-size:13.5px}
.mr-note{display:flex;gap:8px;margin-top:14px;color:var(--app-muted,#6b7385);font-size:12.5px;line-height:1.55}
.mr-note .material-icons{flex:none;color:#9b6e2e;font-size:18px}
.rc-val{color:var(--app-muted,#6b7385);font-size:10px;line-height:14px;white-space:nowrap}
.rc-lbl{color:var(--app-muted,#6b7385);font-size:11.5px}
.rc-bar-label{color:var(--app-text,#283142);font-size:13px}
.rc-bar-value{color:var(--app-text,#283142);font-size:13px;font-weight:800}
.rc-bar-note{color:var(--app-muted,#6b7385);font-weight:600;font-size:12px}
.rc-bars td>div{height:13px!important}.rc-bars td>div>div{height:13px!important}
@media(max-width:900px){.mr-grid{grid-template-columns:1fr}.mr-hero{flex-direction:column;align-items:stretch}.mr-exports{justify-content:flex-start}}
@media(max-width:560px){.mr-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.mr-kpi{padding:12px}.mr-kpi strong{font-size:17px}.mr-kpi span{font-size:11.5px}.rc-val{font-size:8px}.rc-lbl{font-size:9.5px}.mr-filters>*{flex:1 1 100%}.mr-export{flex:1 1 30%;justify-content:center}.rc-bar-label,.rc-bar-value{font-size:12px}}
.mr-page a.mr-export,.mr-page a.mr-export:hover{color:#fff!important}
.mr-page a.mr-export.is-primary,.mr-page a.mr-export.is-primary:hover{color:#3a0d0c!important}
.mr-page .mr-years a{color:var(--app-text,#283142)!important}
.mr-page .mr-years a.is-active{color:#fff!important}
.mr-page .mr-years a:hover{border-color:#8c1d1b;text-decoration:none}
</style>
