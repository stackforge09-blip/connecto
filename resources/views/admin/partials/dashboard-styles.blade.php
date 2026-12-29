<style>
    .hc-admin-overview,
    .hc-admin-toolbar {
        --hc-admin-border: #dce3ef;
        --hc-admin-muted: #535d73;
        --hc-admin-ink: #131b2e;
        color: var(--hc-admin-ink);
    }
    .hc-admin-toolbar {
        display: flex;
        min-height: 4.2rem;
        align-items: center;
        justify-content: space-between;
        gap: .7rem 1.2rem;
        padding: .55rem clamp(1rem, 2.5vw, 2rem);
        border-bottom: 1px solid var(--hc-admin-border);
        background: #fff;
    }
    .hc-admin-toolbar-identity,
    .hc-admin-toolbar-tools {
        display: flex;
        min-width: 0;
        align-items: center;
        gap: .85rem;
    }
    .hc-admin-toolbar-identity .breadcrumb { white-space: nowrap; }
    .hc-admin-search {
        width: 16rem;
        flex-wrap: nowrap;
    }
    .hc-admin-status {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        padding: .25rem .6rem;
        border-radius: 2rem;
        background: #eef2f6;
        color: #42526a;
        font-size: .95rem;
        font-weight: 600;
    }
    .hc-admin-status[data-state="ok"] { background: #e6f7ef; color: #176449; }
    .hc-admin-status[data-state="degraded"] { background: #fff3db; color: #764800; }
    .hc-admin-status::before {
        width: .42rem;
        height: .42rem;
        border-radius: 50%;
        background: currentColor;
        content: '';
    }
    .hc-admin-overview {
        max-width: 96rem;
    }
    .hc-admin-panel {
        min-width: 0;
        overflow: hidden;
        border: 1px solid var(--hc-admin-border);
        border-radius: 18px;
        box-shadow: 0 1px 2px rgb(19 43 71 / 4%);
    }
    .hc-admin-kpi-value {
        font-size: clamp(1.4rem, 2.25vw, 2rem);
        line-height: 1.2;
        letter-spacing: -.035em;
        overflow-wrap: anywhere;
    }
    .hc-admin-plot {
        --hc-admin-plot-height: 10rem;
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        gap: .55rem;
    }
    .hc-admin-scale {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: var(--hc-admin-plot-height);
        color: var(--hc-admin-muted);
        font-size: .9rem;
        text-align: end;
        font-variant-numeric: tabular-nums;
    }
    .hc-admin-scale li { line-height: 0; }
    .hc-admin-chart-track {
        position: relative;
        height: var(--hc-admin-plot-height);
        border-bottom: 1px solid var(--hc-admin-border);
        background: repeating-linear-gradient(to top, #ebeff5 0 1px, transparent 1px 25%);
    }
    .hc-admin-chart-line {
        display: block;
        width: 100%;
        height: 100%;
    }
    .hc-admin-chart-bars,
    .hc-admin-chart-labels {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        text-align: center;
    }
    .hc-admin-chart-bars {
        position: absolute;
        inset: 0;
        align-items: end;
        justify-items: center;
    }
    .hc-admin-chart-bar {
        display: block;
        width: min(64%, 3rem);
        border-radius: .3rem .3rem 0 0;
        background: linear-gradient(180deg, #1648c0, #6f97f2);
    }
    .hc-admin-chart-labels {
        margin-top: .4rem;
        color: var(--hc-admin-muted);
        font-size: .92rem;
        overflow-wrap: anywhere;
    }
    .hc-admin-chart-value {
        display: block;
        color: var(--hc-admin-ink);
        font-size: .92rem;
        font-variant-numeric: tabular-nums;
    }
    .hc-admin-queue-empty {
        padding: clamp(2rem, 5vw, 3.6rem) 1rem;
        border-top: 1px solid var(--hc-admin-border);
        text-align: center;
    }
    .hc-admin-queue-icon {
        display: inline-grid;
        place-items: center;
        width: 3.5rem;
        height: 3.5rem;
        border-radius: 50%;
        background: #dfe8fd;
        color: #1648c0;
        font-size: 1.5rem;
    }
    .hc-admin-status-row {
        display: grid;
        grid-template-columns: 11rem minmax(0, 1fr) 2.8rem;
        align-items: center;
        gap: .65rem;
        font-size: .97rem;
    }
    .hc-admin-status-track {
        height: .55rem;
        overflow: hidden;
        border-radius: 1rem;
        background: #e8edf4;
    }
    .hc-admin-status-fill {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: #798ca8;
    }
    .hc-admin-status-tag {
        width: fit-content;
        padding: .12rem .45rem;
        border-radius: 2rem;
        background: #eef2f6;
        color: #40526c;
    }
    .hc-admin-status-tag-published { background: #e2f5ef; color: #12614f; }
    .hc-admin-status-tag-pending_review { background: #fff2da; color: #805005; }
    .hc-admin-status-tag-suspended { background: #fcebed; color: #942f3b; }
    .hc-admin-status-fill-published { background: #1a8a5a; }
    .hc-admin-status-fill-pending_review { background: #f5b800; }
    .hc-admin-status-fill-suspended { background: #b94b55; }
    .hc-admin-account-avatar {
        display: inline-grid;
        width: 1.8rem;
        height: 1.8rem;
        flex: none;
        place-items: center;
        border-radius: 50%;
        background: #dfe8fd;
        color: #0e338f;
        font-size: .75rem;
        font-weight: 700;
    }
    .hc-admin-event {
        padding: .18rem .4rem;
        border-radius: .35rem;
        background: #eef4fb;
        color: #245687;
        font-size: .92rem;
    }
    html[data-hc-theme="dark"] .hc-admin-overview,
    html[data-hc-theme="dark"] .hc-admin-toolbar {
        --hc-admin-border: #344158;
        --hc-admin-muted: #aab5c8;
        --hc-admin-ink: #e8edf7;
        color: var(--hc-admin-ink);
    }
    html[data-hc-theme="dark"] .hc-admin-toolbar { background: #151e2e; }
    html[data-hc-theme="dark"] .hc-admin-search .input-group-text { border-color: #46536a; background: #101827 !important; color: #e8edf7; }
    html[data-hc-theme="dark"] .hc-admin-status { background: #26344a; color: #d6e0f0; }
    html[data-hc-theme="dark"] .hc-admin-chart-track { background: repeating-linear-gradient(to top, #2b374b 0 1px, transparent 1px 25%); }
    html[data-hc-theme="dark"] .hc-admin-status-track { background: #2b374b; }
    @media (max-width: 1100px) {
        .hc-admin-toolbar { align-items: flex-start; flex-direction: column; }
        .hc-admin-toolbar-tools { width: 100%; flex-wrap: wrap; }
        .hc-admin-search { width: min(24rem, 100%); flex: 1 1 14rem; }
    }
    @media (max-width: 575.98px) {
        .hc-admin-toolbar-identity { width: 100%; flex-wrap: wrap; gap: .5rem .75rem; }
        .hc-admin-toolbar-identity nav { width: 100%; padding-left: 3.4rem; }
        .hc-admin-toolbar-tools { gap: .45rem; }
        .hc-admin-status { flex: 1 1 auto; justify-content: center; }
    }
</style>
