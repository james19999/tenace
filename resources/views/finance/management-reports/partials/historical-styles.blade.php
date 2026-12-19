<style>
.hx-flash{margin:14px 0 0;padding:12px 15px;border-radius:12px;font-size:14px;font-weight:600}
.hx-flash.is-ok{background:#eaf6ee;border:1px solid #b9e0c5;color:#1d6b3a}
.hx-flash.is-error{background:#fdecec;border:1px solid #f3c2c0;color:#8c1d1b}
.hx-upload{display:flex;flex-wrap:wrap;align-items:flex-end;gap:14px}
.hx-upload label{display:grid;gap:5px;margin:0;font-size:12.5px;font-weight:800}
.hx-upload label small{font-weight:500;color:var(--app-muted,#748097)}
.hx-upload input{min-height:40px;padding:7px 10px;border:1px solid var(--app-border,#dfe3ea);border-radius:10px;background:var(--app-surface,#fff);color:inherit;font-size:14px}
.hx-upload .hx-file{flex:1 1 280px}
.hx-upload input[type=number]{width:130px}
.hx-help{margin:12px 0 0;color:var(--app-muted,#748097);font-size:13px}
.hx-chip{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11.5px;font-weight:800;white-space:nowrap}
.hx-chip.is-on{background:#eaf6ee;color:#1d6b3a}
.hx-chip.is-off{background:#eef0f4;color:#6b7383}
.hx-chip.is-warn{background:#fff3dc;color:#8a5a00}
.mr-table tr.hx-cancelled td{opacity:.6}
.mr-table tr.hx-conflict td{background:#fdecec}
.mr-table tr.hx-heading td{background:#faf6ec;font-weight:700;color:#5a3a12}
.mr-table td small{display:block;color:var(--app-muted,#748097);font-weight:500;font-size:11.5px;margin-top:2px}
.mr-table td small.hx-note{color:#8a5a00}
.hx-cancel{margin-top:6px}
.hx-cancel summary{cursor:pointer;color:#8c1d1b;font-size:12.5px;font-weight:700}
.hx-cancel form{display:flex;gap:6px;margin-top:6px;flex-wrap:wrap}
.hx-cancel input{flex:1 1 180px;min-height:34px;padding:5px 9px;border:1px solid var(--app-border,#dfe3ea);border-radius:8px;font-size:13px}
.hx-cancel button{min-height:34px;padding:5px 11px;border:0;border-radius:8px;background:#8c1d1b;color:#fff;font-size:12.5px;font-weight:700}
.hx-months{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.mr-page .hx-months a{display:grid;gap:1px;text-align:center}
.mr-page .hx-months a small{font-size:11px;font-weight:600;opacity:.8}
.hx-line-filters{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}
.hx-line-filters input,.hx-line-filters select{min-height:40px;padding:7px 10px;border:1px solid var(--app-border,#dfe3ea);border-radius:10px;background:var(--app-surface,#fff);color:inherit;font-size:14px}
.hx-line-filters input{flex:1 1 220px}
.hx-category select{min-height:34px;max-width:240px;padding:4px 8px;border:1px solid var(--app-border,#dfe3ea);border-radius:8px;background:var(--app-surface,#fff);color:inherit;font-size:12.5px}
.hx-warnings{margin:0;padding-left:18px;display:grid;gap:6px;font-size:13.5px}
.hx-month{border-top:1px solid var(--app-border,#eceff4);padding:10px 0}
.hx-month summary{cursor:pointer;font-size:14px}
.hx-month .mr-table-wrap{margin-top:10px}
.hx-actions{display:flex;justify-content:flex-end;align-items:center;gap:12px;margin:18px 0 8px;flex-wrap:wrap}
.hx-actions .hx-secondary{padding:10px 16px;border:1px solid var(--app-border,#dfe3ea);border-radius:10px;color:inherit;font-weight:700;text-decoration:none}
.hx-actions .mr-submit{display:inline-flex;align-items:center;gap:6px}
@media(max-width:640px){.hx-upload input[type=number]{width:100%}.hx-upload label{flex:1 1 100%}.hx-actions{justify-content:stretch}.hx-actions>*{flex:1 1 100%;text-align:center}.hx-actions .mr-submit{width:100%;justify-content:center}}
.hx-confirm-bar{position:sticky;top:64px;z-index:20;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin:14px 0 0;padding:14px 16px;border:1px solid #e8d6a8;border-left:4px solid #8c1d1b;border-radius:12px;background:#fffaf0;box-shadow:0 8px 22px rgba(60,20,10,.12)}
.hx-confirm-bar>div:first-child{display:grid;gap:2px}
.hx-confirm-bar strong{font-size:15px;color:#5a0e10}
.hx-confirm-bar span{font-size:13px;color:var(--app-muted,#748097)}
.hx-confirm-actions{display:flex;align-items:center;gap:10px}
.hx-confirm-actions .mr-submit{display:inline-flex;align-items:center;gap:6px}
.hx-confirm-actions .hx-secondary{padding:9px 14px;border:1px solid var(--app-border,#dfe3ea);border-radius:10px;color:inherit;font-weight:700;text-decoration:none;background:#fff}
@media(max-width:640px){.hx-confirm-bar{top:56px}.hx-confirm-actions{width:100%}.hx-confirm-actions>*{flex:1 1 0;text-align:center}.hx-confirm-actions .mr-submit{width:100%;justify-content:center}}
</style>
