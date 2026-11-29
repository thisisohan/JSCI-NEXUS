<?php
/**
 * Template Name: App Orders Frontend
 */

defined('ABSPATH') || exit;

if ( ! defined( 'DONOTCACHEPAGE' ) ) {
    define( 'DONOTCACHEPAGE', true );
}
nocache_headers();

get_header();

if (!is_user_logged_in()) {

    wp_login_form();

    get_footer();

    return;
}

$app_roles_class = '\Snivertech\Sohan\App\Roles';
$app_access_class = '\Snivertech\Sohan\App\Access_Manager';

if ( ! class_exists( $app_roles_class ) || ! $app_roles_class::user_can_use_app() ) {

    echo '<div style="max-width:900px;margin:40px auto;padding:20px;background:#fff3cd;color:#664d03;border-radius:6px;">You do not have access to use this app.</div>';

    get_footer();

    return;
}

if ( ! class_exists( $app_access_class ) || ! $app_access_class::user_can_manage_order_action( get_current_user_id(), 'view' ) ) {

    echo '<div style="max-width:900px;margin:40px auto;padding:20px;background:#fff3cd;color:#664d03;border-radius:6px;">You do not have access to view the Orders page.</div>';

    get_footer();

    return;
}
?>

<div id="app-nexus-app" class="app-main-content"></div>

<style>

body{
    background:#f1f5f9;
}

#app-nexus-app{
    margin:0px auto;
}

.app-view{
    opacity:0;
    transform:translateY(18px);
    transition:
        opacity .24s ease,
        transform .24s ease;
    pointer-events:none;
    display:none;
}

.app-view--active{
    display:block;
    opacity:1;
    transform:translateY(0);
    pointer-events:auto;
}

.app-view--leaving{
    opacity:0;
    transform:translateY(12px);
    pointer-events:none;
}

.app-loader{
    padding:80px;
    text-align:center;
    font-size:15px;
    color:#64748b;
}

.app-card{
    background:#fff;
    border-radius:24px;
    border:1px solid #e2e8f0;
    overflow:hidden;
    /*box-shadow:0 10px 40px rgba(15,23,42,.06);*/
}



.app-table-wrap{
    width:100%;
    max-width:100%;
    overflow-x:auto;
    -webkit-overflow-scrolling:touch;
    border:1px solid #e2e8f0;
    border-radius:12px;
    background:#fff;
}

.app-table{
    width:100%;
    min-width:760px;
    border-collapse:collapse;
    background:#fff;
    overflow:hidden;
}

.app-table th{
    background:#C6F5F5;
    color:#000;
    padding:14px 12px;
    text-align:left;
    font-size:12px;
    line-height:1.25;
    text-transform:uppercase;
    white-space:nowrap;
}

.app-table td{
    padding:14px 12px;
    border-bottom:1px solid #e2e8f0;
    color:#0f172a;
    vertical-align:middle;
    overflow-wrap:anywhere;
}
.app-table tr td:first-child{
    border-left:0;
}

.app-table tbody tr:last-child td{
    border-bottom:0;
}

.app-field label{
    display:block;
    margin-bottom:10px;
    font-size:12px;
    font-weight:700;
    color:#64748b;
    text-transform:uppercase;
    letter-spacing:.8px;
}

.app-field input,
.app-field textarea{
    width:100%;
    border:1px solid #cbd5e1;
    border-radius:12px;
    background:#fff;
    padding:14px;
    font-size:14px;
    outline:none;
}

.app-size-row{
    display:flex;
    gap:12px;
    background:#ffffff;
    border:1px solid #e2e8f0;
    border-radius:18px;
    padding:18px;
    box-shadow:0 4px 10px rgba(15,23,42,.04);
    flex-direction:column;
    min-width:220px;
}

.app-remove-size{
    height:40px;
    border:none;
    border-radius:10px;
    background:#fee2e2;
    color:#991b1b;
    cursor:pointer;
    font-weight:700;
}

.app-notice{
    padding:16px;
    border-radius:12px;
    margin-top:20px;
}

.app-notice--success{
    background:#dcfce7;
    color:#166534;
}

.app-notice--error{
    background:#fee2e2;
    color:#991b1b;
}

.app-status-select {
    height: 40px;
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #0f172a;
    font-weight: 700;
    padding: 0 12px;
    min-width: 150px;
}

.app-order-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    min-width: 118px;
}

.app-modal{
    position:fixed;
    inset:0;
    z-index:99999;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
}

.app-modal__backdrop{
    position:absolute;
    inset:0;
    background:rgba(15,23,42,.68);
    backdrop-filter:blur(8px);
}

.app-modal__panel{
    position:relative;
    z-index:1;
    width:min(980px,100%);
    max-height:calc(100vh - 40px);
    overflow:auto;
    background:#fff;
    border-radius:28px;
    box-shadow:0 30px 90px rgba(15,23,42,.35);
}

.app-modal__panel--narrow{
    width:min(720px,100%);
}

.app-modal__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 26px 28px;
    background: linear-gradient(
180deg, #ff9191, #ffffff);
    color: #fff;
}

.app-modal__header h3{
    margin:0;
    font-size:24px;
    font-weight:900;
}

.app-modal__header p{
    margin:8px 0 0;
    color:rgba(255,255,255,.8);
}
.app-StatusChooser-modal .app-modal__header {
    background: linear-gradient(
0deg, #000000, #535353);
    color: #fff;
}
.app-modal__body{
    padding:22px;
}

#app-completion-modal .app-modal__panel{
    max-width: 960px;
}

#app-completion-modal .app-modal__body{
    background:#f8fafc;
}

.app-completion-top-grid{
    display:grid;
    grid-template-columns:minmax(190px,.8fr) minmax(260px,1.2fr);
    gap:12px;
    align-items:start;
}

.app-completion-section{
    border:1px solid #dbeafe;
    border-radius:8px;
    background:#fff;
    padding:12px;
}

.app-completion-section--accent{
    border-color:#99f6e4;
    background:#f0fdfa;
}

.app-completion-section-title{
    margin:0 0 8px;
    font-size:12px;
    line-height:1.2;
    font-weight:800;
    color:#0f172a;
    text-transform:uppercase;
}

.app-mode-switch{
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:8px;
}

.app-mode-switch label{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:6px;
    min-height:38px;
    padding:8px 10px;
    border:1px solid #cbd5e1;
    border-radius:6px;
    background:#fff;
    cursor:pointer;
    font-weight:800;
    font-size:12px;
    color:#334155;
}

.app-mode-switch label:has(input:checked){
    border-color:#0f766e;
    background:#ccfbf1;
    color:#134e4a;
}

.app-completion-tabs {
    display: flex;
    margin-top: 12px;
    flex-wrap: wrap;
    justify-content: flex-end;
}

.app-completion-tab{
    background: #fff;
    height:36px;
    padding:0 12px;
    color:#000000;
    cursor:pointer;
    font-weight:800;
    transition:.2s ease;
    border: 1px solid #cbcbcb;
    font-weight: normal;
}

.app-completion-tab:first-child {
    border-right: 0;
}

.app-completion-tab--active{
    background: #fff;
    color:#000;
    border-bottom: 1px solid #fff;
}

.app-completion-panels{
    margin-top:12px;
}

.app-completion-panel[hidden]{
    display:none;
}

.app-completion-summary-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(145px,1fr));
    gap:10px;
}

.app-completion-summary-card{
    border:1px solid #dbeafe;
    border-radius:8px;
    background:#fff;
    padding:10px;
}

.app-completion-card-title{
    margin-bottom:6px;
    font-size:12px;
    font-weight:900;
    color:#0f172a;
}

.app-completion-summary-card label{
    display:block;
    margin-bottom:8px;
    font-size:12px;
    font-weight:700;
    color:#64748b;
    text-transform:uppercase;
    letter-spacing:.8px;
}

.app-completion-summary-card input{
    height:36px;
    padding:0 10px;
    font-weight:800;
}

.app-completion-summary-note{
    margin-top:12px;
    color:#64748b;
    font-size:13px;
}

.app-completion-size-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(230px,1fr));
    gap:10px;
    margin-top:12px;
}

.app-completion-size-row{
    display:grid;
    grid-template-columns:1.2fr .9fr .9fr 1fr;
    gap:14px;
    align-items:end;
    padding:16px;
    border:1px solid #e2e8f0;
    border-radius:18px;
    background:#f8fafc;
}

.app-completion-size-row .app-field{
    margin-bottom:0;
}

.app-diff-text{
    font-weight:800;
    padding:12px 14px;
    border-radius:12px;
    background:#fff;
    border:1px solid #cbd5e1;
}

.app-diff-text--under{
    color:#b91c1c;
    background:#fef2f2;
    border-color:#fecaca;
}

.app-diff-text--over{
    color:#166534;
    background:#ecfdf5;
    border-color:#bbf7d0;
}

.app-completion-pair{
    display:grid;
    gap:8px;
}

.app-completion-pair-hint{
    font-size:12px;
    color:#64748b;
}

.app-completion-actions{
    position:sticky;
    bottom:0;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
    margin:16px -22px -22px;
    padding:12px 22px;
    border-top:1px solid #e2e8f0;
    background:rgba(255,255,255,.94);
}

@media (max-width: 760px) {
    .app-completion-top-grid,
    .app-mode-switch{
        grid-template-columns:1fr;
    }
}

@media (max-width: 700px) {
    #app-orders-list-view .app-page-head{
        align-items:stretch;
        display:grid;
        grid-template-columns:1fr;
        gap:12px;
        padding:16px 14px 14px;
        text-align:center;
    }

    #app-orders-list-view .app-page-head__actions{
        display:grid!important;
        grid-template-columns:1fr;
        gap:9px;
        width:100%;
        justify-content:stretch;
        padding:10px;
        border:1px solid rgba(255,255,255,.38);
        border-radius:12px;
        background:rgba(255,255,255,.14);
        box-shadow:inset 0 1px 0 rgba(255,255,255,.16);
    }

    #app-orders-list-view .app-page-head__actions > *,
    #app-order-search-form,
    #app-order-search-form .app-filter-select,
    #app-order-search-form button,
    #app-order-status-filter,
    #app-new-order{
        width:100%;
    }

    #app-order-search-form{
        display:grid;
        grid-template-columns:minmax(0,1fr) auto;
        gap:8px;
    }

    #app-order-search-clear{
        grid-column:1 / -1;
    }

    #app-orders-list-view .app-filter-select,
    #app-orders-list-view .simple-white-btn,
    #app-orders-list-view .app-new-order{
        height:42px;
        min-width:0;
        margin:0;
        border-radius:8px;
        font-size:13px;
    }

    #app-orders-list-view .simple-white-btn{
        padding:0 14px;
        white-space:nowrap;
    }

    #app-orders-list-view .app-new-order{
        display:flex!important;
        align-items:center;
        justify-content:center;
        padding:0 16px;
    }

    #app-orders-list-view .main-content-area{
        min-width:0;
    }

    .app-table-wrap--orders{
        overflow:visible;
        border:0;
        background:transparent;
    }

    .app-table--orders{
        min-width:0;
        border-collapse:separate;
        border-spacing:0 10px;
        background:transparent;
    }

    .app-table--orders thead{
        position:absolute;
        width:1px;
        height:1px;
        padding:0;
        margin:-1px;
        overflow:hidden;
        clip:rect(0,0,0,0);
        white-space:nowrap;
        border:0;
    }

    .app-table--orders tbody,
    .app-table--orders tr,
    .app-table--orders td{
        display:block;
        width:100%;
    }

    .app-table--orders tr{
        border:1px solid #dbe4ea;
        border-radius:12px;
        background:#fff;
        overflow:hidden;
        box-shadow:0 8px 20px rgba(15,23,42,.05);
    }

    .app-table--orders td{
        display:grid;
        grid-template-columns:minmax(92px,34%) minmax(0,1fr);
        gap:10px;
        align-items:center;
        min-height:42px;
        padding:10px 12px;
        border-bottom:1px solid #eef2f7;
        text-align:right;
    }

    .app-table--orders td::before{
        content:attr(data-label);
        color:#64748b;
        font-size:11px;
        font-weight:800;
        text-align:left;
        text-transform:uppercase;
        letter-spacing:.04em;
    }

    .app-table--orders td:last-child{
        border-bottom:0;
    }

    .app-table--orders td[data-label="Action"]{
        display:block;
        text-align:left;
    }

    .app-table--orders td[data-label="Action"]::before{
        display:block;
        margin-bottom:8px;
    }

    .app-table--orders .app-order-actions{
        display:grid;
        grid-template-columns:1fr;
        gap:8px;
        min-width:0;
    }

    .app-table--orders .app-order-actions .app-btn{
        width:100%;
        min-height:38px;
        padding-right:10px;
        padding-left:10px;
    }

    .app-table--orders .app-empty-cell{
        display:block;
        text-align:left;
    }

    .app-table--orders .app-empty-cell::before{
        display:none;
    }
}

.app-review-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(220px,1fr));
    gap: 0;
    margin-bottom: 20px;
}

.app-review-box {
    border: 1px solid #ffffff;
    border-radius: 3px;
    background: #fff1f1;
    padding: 7px 17px;
}

.app-review-box label{
    display:block;
    margin-bottom:6px;
    font-size:12px;
    font-weight:700;
    color:#64748b;
    text-transform:uppercase;
    letter-spacing:.8px;
}

.app-review-table{
    width:100%;
    border-collapse:collapse;
    margin-top:14px;
    overflow:hidden;
    border-radius:18px;
    background:#fff;
    box-shadow:0 8px 24px rgba(15,23,42,.06);
}

.app-review-table th {
    background: linear-gradient(180deg,#ffe1e1,#ffd1d1);
    color: #7f1d1d;
    padding: 14px 16px;
    text-align: left;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: .7px;
}

.app-review-table td{
    padding:14px 16px;
    border-bottom:1px solid #eef2f7;
    background:#fff;
}

.app-review-table tbody tr:nth-child(even) td{
    background:#fcfcfd;
}

.app-order-view-section-title{
    padding:8px 14px;
    margin:0 0 14px;
    border-radius:999px;
    background:linear-gradient(135deg,#ffe8e8,#ffe1f3);
    text-align:center;
    font-weight:800;
    color:#9f1239;
    letter-spacing:.4px;
}

.app-order-view-table-wrap{
    padding:14px;
    border-radius:22px;
    background:linear-gradient(180deg,#ffffff,#fff8f8);
    border:1px solid #f1d8d8;
    box-shadow:0 10px 30px rgba(15,23,42,.05);
}

.app-order-view-note{
    padding:18px 20px;
    border-radius:20px;
    background:linear-gradient(180deg,#ffffff,#fffafa);
    border:1px solid #f1d8d8;
    color:#334155;
    line-height:1.7;
}

.app-order-view-empty{
    padding:18px 20px;
    border-radius:18px;
    background:#fff;
    border:1px dashed #f0b6b6;
    color:#64748b;
}

@media print{
    html, body{
        background:#f1f5f9 !important;
        -webkit-print-color-adjust:exact;
        print-color-adjust:exact;
    }

    body > *:not(#app-review-modal){
        display:none !important;
    }

    #app-review-modal{
        display:block !important;
        position:static !important;
        inset:auto !important;
        padding:0 !important;
        background:#fff !important;
        -webkit-print-color-adjust:exact;
        print-color-adjust:exact;
    }

    #app-review-modal .app-modal__backdrop{
        display:none !important;
    }

    #app-review-modal .app-modal__panel{
        position:static !important;
        width:100% !important;
        max-height:none !important;
        overflow:visible !important;
        border-radius:24px !important;
        box-shadow:0 10px 40px rgba(15,23,42,.06) !important;
        border:1px solid #e2e8f0 !important;
    }

    #app-review-modal .app-modal__header{
        background:#fff !important;
        color:#000 !important;
        padding:22px 24px !important;
        border-bottom:1px solid #e2e8f0 !important;
    }

    #app-review-modal .app-modal__header p{
        color:#000 !important;
    }

    #app-review-modal .app-modal__body{
        padding:24px !important;
    }

    #app-review-modal .app-btn:not(.app-review-print-btn){
        display:none !important;
    }

    #app-review-modal .app-review-print-btn{
        display:none !important;
    }

    #app-review-modal *{
        box-shadow:none !important;
        text-shadow:none !important;
        -webkit-print-color-adjust:exact;
        print-color-adjust:exact;
    }

    @page{
        margin:12mm;
    }
}

.app-status-pill{
    display:inline-flex;
    align-items:center;
    padding:8px 12px;
    border-radius:999px;
    font-weight:800;
    text-transform:capitalize;
}

.app-status-pill--active{
    /*background:#dbeafe;*/
    color:#008000;
}

.app-status-pill--completed{
    /*background:#dcfce7;*/
    color:#166534;
}

.app-status-pill--cancelled{
    /*background:#fee2e2;*/
    color:#991b1b;
}

.app-status-pill--on-hold{
    /*background:#fef3c7;*/
    color:#92400e;
}

.app-status-pill--default{
    /*background:#e2e8f0;*/
    color:#334155;
}

.app-filter-select {
    border: 1px solid #cbd5e1;
    background: #f5f5f5;
    color: #0f172a;
    font-weight: 700;
    padding: 0 14px;
    height: 42px;
    min-width: 174px;
    font-size: 12px;
}
.app-filter-select:focus, .app-filter-select:hover{
    background: #ebebeb;
}

.app-action-btn{
    min-width:118px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
}

.app-action-btn--status {
    background: linear-gradient(135deg, #2196F3, #014881);
    color: #fff;
    border: none;
    border-radius:5px;
}

.app-action-btn--status:hover {
    transform: translateY(-1px);
}

.app-action-btn--review {
    width: 100%;
    min-width: 118px;
    max-width: 249px;
    border-radius: 5px;
    background: linear-gradient(180deg, #000000, #000000);
    color: #fff;
    border: none;
}

.app-action-btn--review:hover {
    transform: translateY(-1px);
}

.app-action-btn--view {
    background: linear-gradient(135deg, #0f766e, #134e4a);
    color: #fff;
    border: none;
    border-radius: 5px;
}

.app-action-btn--view:hover {
    transform: translateY(-1px);
}

.simple-white-btn {
    margin-top: -4px;
    height: 42px;
    background: #123552;
    border: 1px solid #ffffff;
    border-radius: 4px;
    color: #fff;
    padding: 0 15px;
}
.app-new-order {
    padding: 0 43px;
    height: 42px;
    background: #118c80;
    border: 1px solid #ffffff;
    border-radius: 4px;
    color: #fff;
    font-weight: bold;
}


.order-entry-header {
    background: linear-gradient(135deg, #00BCD4 0%, #00BCD4 55%, #03A9F4 100%);
    padding: 32px;
    color: #fff;
    position: relative;
}
.order-entry-header::before {
    content: "";
    position: absolute;
    inset: auto 50% 50% auto;
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: rgba(255, 255, 255, .12);
    pointer-events: none;
}
.order-entry-header::after {
    content: "";
    position: absolute;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    background: rgba(255, 255, 255, .12);
    pointer-events: none;
    bottom: -88px;
    left: 90px;
}
.order-entry-header-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:20px;
    flex-wrap:wrap;
}

.order-entry-title{
    margin:0;
    font-size:32px;
    font-weight:900;
    color:#fff;
}

.order-entry-subtitle{
    margin:10px 0 0;
    opacity:.8;
}

.order-btn-cancel{
    height:50px;
    padding:0 22px;
}

.order-content {
    padding: 32px;
    background: #1fc4d914;
}

.order-basic-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
    gap:20px;
    margin-bottom:30px;
}

.order-select{
    width:100%;
    min-height:53px;
    border:1px solid #cbd5e1;
    border-radius:12px;
    background:#fff;
    padding:14px;
    font-size:14px;
    outline:none;
}

.order-section-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:18px;
}

.order-section-title{
    margin:0;
    font-size:24px;
}

.order-btn-add-size{
    height:46px;
    padding:0 18px;
}

.order-sizes-wrap{
    display:flex;
    flex-wrap:wrap;
    gap:16px;
    margin-bottom:12px;
}

.order-btn-add-accessory{
    height:46px;
    padding:0 18px;
    background:#fff3e8;
    color:#9a3412;
    border:1px solid #fdba74;
    border-radius:999px;
    font-weight:800;
}

.order-accessories-wrap{
    display:grid;
    gap:14px;
    margin-bottom:12px;
}

.order-section-bottom-action{
    display:flex;
    justify-content:flex-end;
    margin:0 0 32px;
}
.order-section-yarn-bottom-action {
    display: flex;
    justify-content: space-between;
    margin: 0 0 32px;
    align-items: center;
    align-content: center;
    flex-wrap: wrap;
}

.order-yarn-requirements-wrap {
    display: grid;
    gap: 12px;
    margin-bottom: 10px;
    border: 1px solid #dbe4ef;
    border-radius: 12px;
    background: #fff;
    padding: 30px 30px 40px 30px;
}

.app-yarn-requirement-row {
    display: grid;
    grid-template-columns: minmax(220px,1.1fr) minmax(160px,.7fr) auto;
    gap: 12px;
    align-items: end;
}

.app-yarn-requirement-row label{
    display:block;
    margin-bottom:7px;
    color:#64748b;
    font-size:11px;
    font-weight:800;
    text-transform:uppercase;
}

.app-yarn-requirement-row input,
.app-yarn-requirement-row select{
    width:100%;
    min-height:42px;
    border:1px solid #cbd5e1;
    border-radius:8px;
    background:#fff;
    padding:9px 11px;
}

.app-remove-yarn-requirement{
    min-height:42px;
    border:0;
    border-radius:8px;
    background:#fee2e2;
    color:#991b1b;
    font-weight:800;
    cursor:pointer;
}

.order-btn-add-yarn {
    height: 46px;
    padding: 0 18px;
    color: #155e75;
    border: 1px solid #dfdfdf;
    border-radius: 9px;
    font-weight: 800;
    background-color: #fdfdfc;
    background-image: repeating-linear-gradient(45deg, rgba(90, 90, 90, 0.045) 0px, rgba(90, 90, 90, 0.045) 1px, transparent 1px, transparent 5px), repeating-linear-gradient(-45deg, rgba(120, 120, 120, 0.028) 0px, rgba(120, 120, 120, 0.028) 1px, transparent 1px, transparent 5px), radial-gradient(circle at 2px 2px, rgba(90, 90, 90, 0.035) 1px, transparent 1.5px);
    background-size: auto, auto, 6px 6px;
}

.app-yarn-requirement-summary{
    display:flex;
    justify-content:flex-end;
    gap:10px;
    flex-wrap:wrap;
}

.app-yarn-requirement-summary span{
    display:inline-flex;
    align-items:center;
    min-height:32px;
    padding:0 12px;
    border:1px solid #dbe4ef;
    border-radius:9px;
    background:#fff;
    color:#475569;
    font-size:12px;
    font-weight:800;
}

.app-yarn-requirement-summary strong{
    margin-left:5px;
    color:#0f766e;
}

@media (max-width: 700px) {
    .order-content{
        padding:18px 12px;
    }

    .order-section-header{
        align-items:stretch;
        gap:10px;
        flex-direction:column;
    }

    .order-btn-add-yarn{
        width:100%;
    }

    .order-yarn-requirements-wrap{
        gap:10px;
        margin-bottom:10px;
    }

    .app-yarn-requirement-row{
        grid-template-columns:1fr;
        gap:10px;
        padding:12px;
        border-radius:10px;
    }

    .app-yarn-requirement-row select,
    .app-yarn-requirement-row input,
    .app-remove-yarn-requirement{
        width:100%;
        min-height:44px;
    }

    .app-yarn-requirement-summary{
        justify-content:stretch;
        margin:0 0 12px;
    }

    .app-yarn-requirement-summary span{
        justify-content:space-between;
        width:100%;
    }

    .order-section-bottom-action{
        margin-bottom:26px;
    }

    .order-section-bottom-action button{
        width:100%;
    }
}

.order-department-title{
    margin:0 0 18px;
    font-size:24px;
}

.order-departments-wrap{
    display:flex;
    gap:16px;
    margin-bottom:30px;
    flex-direction:row;
    flex-wrap:wrap;
}

.app-department-item {
    display: flex;
    gap: 16px;
    padding: 20px;
    background: radial-gradient(circle, rgb(31 196 217 / 0%) 0%, rgb(0 188 212 / 16%) 100%);
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    align-items: center;
    width: calc(33.3% - 11px);
    min-width: 288px;
}

.app-outside-purpose-item {
    display: flex;
    gap: 16px;
    padding: 20px;
    background: radial-gradient(circle, rgb(31 196 217 / 0%) 0%, rgb(0 233 61 / 14%) 100%);
    border: 1px solid #f0e2e2;
    border-radius: 8px;
    align-items: center;
    width: 208px;
}

.order-notes {
    background: #e5fbff !important;
}

.department-label{
    display:block;
    margin-bottom:10px;
    font-weight:700;
}

.department-date{
    background:#fff;
}

.department-extra-wrap{
    display:flex;
    gap:12px;
    align-items:center;
    flex-direction:column;
}

.department-extra-label{
    display:flex;
    gap:8px;
    align-items:center;
    font-weight:700;
}

.department-extra-pct{
    width:90px;
}

.order-notes{
    margin-bottom:30px;
}

.order-actions {
    display: flex;
    justify-content: center;
    gap: 14px;
    flex-wrap: wrap;
    flex-direction: column-reverse;
}

.order-btn-save{
    height:50px;
    padding:0 26px;
}
.order-departments-wrap input {
    border: 2px solid #dbeafe;
    padding: 4px 5px;
    border-radius: 5px;
}
</style>

<script>

const $app = document.getElementById('app-nexus-app');

const API_ROOT = '<?php echo esc_url( rest_url('app-nexus-by_sohan/v1') ); ?>';

const API_NONCE = '<?php echo esc_js( wp_create_nonce('wp_rest') ); ?>';

const APP_ORDER_ACCESS = <?php
$app_order_access = [
    'view_order'    => false,
    'create'        => false,
    'edit'          => false,
    'change_status' => false,
    'void'          => false,
];
$app_access_manager_class = '\Snivertech\Sohan\App\Access_Manager';
if ( class_exists( $app_access_manager_class ) ) {
    foreach ( array_keys( $app_order_access ) as $app_order_access_key ) {
        $app_order_access[ $app_order_access_key ] = $app_access_manager_class::user_can_manage_order_action( get_current_user_id(), $app_order_access_key );
    }
}
echo wp_json_encode( $app_order_access );
?>;

let appModalKeydownHandler = null;
let appOrderStatusFilter = '';
let appOrdersPage = 1;
let appOrderSearch = '';
let appPendingLaunch = null;
let appOrderYarnTypes = [];

function getPendingLaunchFromUrl() {

    const params = new URLSearchParams(window.location.search);
    const orderId = params.get('app_order_id');
    const action = params.get('app_action');
    const includeDeleted = params.get('app_include_deleted') === '1';

    if (!action) {
        return null;
    }

    if (action !== 'new' && !orderId) {
        return null;
    }

    return {
        orderId,
        action,
        includeDeleted,
    };
}

function clearPendingLaunchParams() {

    const url = new URL(window.location.href);
    let changed = false;

    if (url.searchParams.has('app_order_id')) {
        url.searchParams.delete('app_order_id');
        changed = true;
    }

    if (url.searchParams.has('app_action')) {
        url.searchParams.delete('app_action');
        changed = true;
    }

    if (url.searchParams.has('app_include_deleted')) {
        url.searchParams.delete('app_include_deleted');
        changed = true;
    }

    if (changed) {
        window.history.replaceState({}, document.title, url.toString());
    }
}

appPendingLaunch = getPendingLaunchFromUrl();

function loader() {

    return `
        <div class="app-loader">
            Loading...
        </div>
    `;
}

function notice(message, type = 'success') {

    return `
        <div class="app-notice app-notice--${type}">
            ${message}
        </div>
    `;
}

async function api(endpoint, options = {}) {

    const response = await fetch(API_ROOT + endpoint, {

        method: options.method || 'GET',
        credentials: 'same-origin',

        headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': API_NONCE,
        },

        body: options.body
            ? JSON.stringify(options.body)
            : null,
    });

    const rawBody = await response.text();
    let data = null;

    if (rawBody) {
        try {
            data = JSON.parse(rawBody);
        } catch (err) {
            data = null;
        }
    }

    if (!response.ok) {
        const fallbackMessage = response.status === 403
            ? 'You do not have permission to complete this request. Please refresh the page, log in again, or ask admin to check your order access.'
            : 'API request failed';

        throw new Error(
            (data && data.message) || fallbackMessage
        );
    }

    if (options.returnMeta) {
        return {
            data,
            meta: {
                total: parseInt(response.headers.get('X-WP-Total') || '0', 10) || 0,
                totalPages: parseInt(response.headers.get('X-WP-TotalPages') || '1', 10) || 1,
            },
        };
    }

    return data;
}

function escapeHtml(value) {

    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function formatLocalDate(value, fallback = '-') {
    return window.AppDateTime?.formatDate(value, fallback) || fallback;
}

function formatLocalDateTime(value, fallback = '-') {
    return window.AppDateTime?.formatDateTime(value, fallback) || fallback;
}

function formatKg(value) {
    return Number(value || 0).toLocaleString(undefined, {
        minimumFractionDigits: 0,
        maximumFractionDigits: 3,
    });
}

async function loadOrderYarnTypes() {
    if (appOrderYarnTypes.length) {
        return appOrderYarnTypes;
    }

    const rows = await api('/order-yarn-types');
    appOrderYarnTypes = (Array.isArray(rows) ? rows : [])
        .filter(item => Number(item.is_active ?? 1) === 1 && Number(item.is_voided || 0) !== 1)
        .map(item => ({
            id: Number(item.id || 0),
            name: String(item.name || 'Yarn'),
        }))
        .filter(item => item.id > 0);

    return appOrderYarnTypes;
}

async function loadOrderYarnRequirements(orderId) {
    if (!orderId) {
        return [];
    }

    const result = await api('/order-yarn-requirements/' + encodeURIComponent(orderId));
    return Array.isArray(result?.items) ? result.items : [];
}

async function saveOrderYarnRequirements(orderId, items) {
    if (!orderId) {
        return null;
    }

    return api('/order-yarn-requirements/' + encodeURIComponent(orderId), {
        method: 'POST',
        body: { items },
    });
}

function yarnTypeNameById(yarnTypeId, fallback = 'Yarn') {
    const yarn = appOrderYarnTypes.find(item => String(item.id) === String(yarnTypeId));
    return yarn?.name || fallback;
}

function yarnRequirementOptions(selectedId = '') {
    const selectedValue = String(selectedId || '');

    return '<option value="">Select yarn type</option>'
        + appOrderYarnTypes.map(item => `
            <option value="${escapeHtml(item.id)}" ${selectedValue === String(item.id) ? 'selected' : ''}>
                ${escapeHtml(item.name)}
            </option>
        `).join('');
}

function yarnRequirementRow(index, item = {}) {
    return `
        <div class="app-yarn-requirement-row">
            <div>
                <label>Yarn type</label>
                <select class="app-yarn-requirement-type" required>
                    ${yarnRequirementOptions(item.yarn_type_id || '')}
                </select>
            </div>
            <div>
                <label>Required KG</label>
                <input class="app-yarn-requirement-qty" type="number" min="0" step="0.001" value="${escapeHtml(item.required_qty || '')}" required>
            </div>
            <button class="app-remove-yarn-requirement" type="button" ${index === 0 ? 'disabled' : ''}>Remove</button>
        </div>
    `;
}

function refreshYarnRequirementSelectors() {
    const rows = [...document.querySelectorAll('.app-yarn-requirement-row')];
    const selectedValues = rows
        .map(row => String(row.querySelector('.app-yarn-requirement-type')?.value || ''))
        .filter(Boolean);

    rows.forEach((row, rowIndex) => {
        const select = row.querySelector('.app-yarn-requirement-type');
        const removeButton = row.querySelector('.app-remove-yarn-requirement');

        if (!select) {
            return;
        }

        const currentValue = String(select.value || '');
        const unavailableValues = new Set(selectedValues.filter(value => value !== currentValue));
        select.innerHTML = '<option value="">Select yarn type</option>'
            + appOrderYarnTypes
                .filter(item => String(item.id) === currentValue || !unavailableValues.has(String(item.id)))
                .map(item => `
                    <option value="${escapeHtml(item.id)}" ${currentValue === String(item.id) ? 'selected' : ''}>
                        ${escapeHtml(item.name)}
                    </option>
                `).join('');

        if (removeButton) {
            removeButton.disabled = rows.length <= 1 || rowIndex === 0;
        }
    });

    const addButton = document.getElementById('app-add-yarn-requirement');
    if (addButton) {
        addButton.disabled = rows.length >= appOrderYarnTypes.length;
    }

    updateYarnRequirementSummary();
}

function updateYarnRequirementSummary() {
    const summary = document.getElementById('app-yarn-requirement-summary');

    if (!summary) {
        return;
    }

    const items = collectYarnRequirements();
    summary.innerHTML = `
        <span>Selected yarn types <strong>${escapeHtml(items.length)}</strong></span>
        <span>Total yarn quantity <strong>${escapeHtml(formatKg(yarnRequirementsTotal(items)))} KG</strong></span>
    `;
}

function collectYarnRequirements() {
    const totals = {};

    [...document.querySelectorAll('.app-yarn-requirement-row')].forEach(row => {
        const yarnTypeId = Number(row.querySelector('.app-yarn-requirement-type')?.value || 0);
        const requiredQty = Number(row.querySelector('.app-yarn-requirement-qty')?.value || 0);

        if (yarnTypeId <= 0 || requiredQty <= 0) {
            return;
        }

        if (!totals[yarnTypeId]) {
            totals[yarnTypeId] = {
                yarn_type_id: yarnTypeId,
                yarn_name: yarnTypeNameById(yarnTypeId),
                required_qty: 0,
            };
        }

        totals[yarnTypeId].required_qty += requiredQty;
    });

    return Object.values(totals);
}

function yarnRequirementsTotal(items) {
    return (Array.isArray(items) ? items : []).reduce((sum, item) => sum + Number(item.required_qty || 0), 0);
}

function labelStatus(status) {

    return {
        active: 'Active',
        completed: 'Completed',
        cancelled: 'Cancelled',
        on_hold: 'On Hold',
}[status] || status;
}

function orderSummaryLabel(order) {

    const parts = [order?.order_number || 'Order'];

    if (order?.reference_number) {
        parts.push('Ref: ' + order.reference_number);
    }

    if (order?.id) {
        parts.push('ID: ' + order.id);
    }

    return parts.join(' | ');
}

function completionModeLabel(mode) {

    return {
        auto: 'Auto Detect',
        full: 'Full Quantity',
        short: 'Short Quantity',
        over: 'Over Quantity',
    }[mode] || mode;
}

function statusBadgeClass(status) {

    return {
        active: 'app-status-pill--active',
        completed: 'app-status-pill--completed',
        cancelled: 'app-status-pill--cancelled',
        on_hold: 'app-status-pill--on-hold',
}[status] || 'app-status-pill--default';
}

function statusModalCopy(targetStatus) {

    if (targetStatus === 'active') {
        return {
            title: 'Change status',
            description: 'Set this order to active. A note is optional.',
            button: 'Save Status',
            noteRequired: false,
            noteLabel: 'Optional note',
            notePlaceholder: 'Add an optional note...',
        };
    }

    const isHoldOrCancel = targetStatus === 'cancelled' || targetStatus === 'on_hold';

    return {
        title: 'Change status',
        description: 'This status change requires a note before saving.',
        button: 'Save Status',
        noteRequired: isHoldOrCancel,
        noteLabel: isHoldOrCancel ? 'Note / reason *' : 'Note / reason',
        notePlaceholder: 'Write the reason for this...',
    };
}

function closeModal() {

    document.querySelectorAll('.app-modal')
        .forEach(modal => modal.remove());

    if (appModalKeydownHandler) {
        document.removeEventListener('keydown', appModalKeydownHandler);
        appModalKeydownHandler = null;
    }
}

function openModal(html) {

    closeModal();
    document.body.insertAdjacentHTML('beforeend', html);

    const modal = document.querySelector('.app-modal');

    modal?.addEventListener('click', event => {

        if (event.target.matches('[data-app-close-modal]')) {
            closeModal();
        }

    });

    if (appModalKeydownHandler) {
        document.removeEventListener('keydown', appModalKeydownHandler);
    }

    appModalKeydownHandler = event => {

        if (event.key === 'Escape') {
            closeModal();
        }

    };

    document.addEventListener('keydown', appModalKeydownHandler);
}

function requestCompletionConfirmation() {
    return new Promise(resolve => {
        const overlay = document.createElement('div');
        overlay.style.cssText = `
            position:fixed;
            inset:0;
            z-index:100001;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:20px;
            background:rgba(15,23,42,.5);
        `;

        overlay.innerHTML = `
            <div role="dialog" aria-modal="true" style="
                width:min(460px,100%);
                background:#fff;
                border-radius:8px;
                box-shadow:0 24px 70px rgba(15,23,42,.22);
                padding:22px;
            ">
                <h2 style="margin:0 0 8px;font-size:20px;line-height:1.3">Are you sure?</h2>
                <p style="margin:0 0 16px;color:#475569;line-height:1.6">
                    Please review everything carefully. Once an order is completed, it cannot be changed again.
                </p>
                <div style="display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap">
                    <button type="button" class="app-btn app-btn--secondary" id="app-complete-confirm-cancel">
                        No
                    </button>
                    <button type="button" class="app-btn app-btn--primary" id="app-complete-confirm-submit">
                        Yes
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(overlay);

        const close = value => {
            overlay.remove();
            resolve(value);
        };

        overlay.querySelector('#app-complete-confirm-cancel')
            ?.addEventListener('click', () => close(false));

        overlay.querySelector('#app-complete-confirm-submit')
            ?.addEventListener('click', () => close(true));

        overlay.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                close(false);
            }
        });
    });
}

function statusOptions(selected) {

    return [
        'active',
        'completed',
        'cancelled',
        'on_hold',
    ].map(status => `
        <option value="${status}" ${selected === status ? 'selected' : ''}>
            ${labelStatus(status)}
        </option>
    `).join('');
}

function completionRequiredTotal(order) {

    return (order.sizes || []).reduce((sum, size) => sum + (parseInt(size.required_qty, 10) || 0), 0);
}

function completionDifferenceLabel(mode, required, actual) {

    const diff = actual - required;

    if (0 === diff) {
        return 'Exact';
    }

    if (diff > 0) {
        return `Over by ${diff}`;
    }

    return `Under by ${Math.abs(diff)}`;
}

function completionDiffHeading(diff) {

    diff = parseInt(diff, 10) || 0;

    if (diff > 0) {
        return 'More';
    }

    if (diff < 0) {
        return 'Less';
    }

    return 'Exact';
}

function completionDiffValue(mode, required, actual) {

    return mode === 'short'
        ? required - actual
        : actual - required;
}

function completionActualFromDiff(mode, required, diff) {

    return mode === 'short'
        ? required - diff
        : required + diff;
}

function renderCompletionPairCard({ required, actualValue, diffValue, mode, title, scope, dataId, readonly = false }) {

    const diffLabel = completionModeLabel(mode);

    return `
        <div class="app-completion-pair app-completion-summary-card"
             data-app-completion-pair
             data-required="${required}"
             data-mode="${mode}"
             data-scope="${scope}"
             ${dataId ? `data-item-id="${escapeHtml(dataId)}"` : ''}>

            ${title ? `<div class="app-completion-card-title">${escapeHtml(title)}</div>` : ''}

            <div class="app-completion-summary-grid">

                <div>
                    <label>Required</label>
                    <input type="number" value="${required}" readonly>
                </div>

                <div class="app-field">
                    <label>${mode === 'auto' ? 'Actual Shipped' : 'Actual Produced'}</label>
                    <input
                        class="app-completion-actual"
                        type="number"
                        min="0"
                        value="${actualValue}"
                        ${readonly ? 'readonly' : ''}>
                </div>

                <div class="app-field">
                    <label>${mode === 'auto' ? escapeHtml(completionDiffHeading(diffValue)) : escapeHtml(diffLabel)}</label>
                    <input
                        class="app-completion-diff"
                        type="number"
                        value="${diffValue}"
                        ${readonly ? 'readonly' : ''}>
                </div>

            </div>

            <div class="app-completion-pair-hint app-completion-diff-hint">
                ${completionDifferenceLabel(mode, required, actualValue)}
            </div>

        </div>
    `;
}

function renderCompletionSizeRows(order, mode) {

    return (order.sizes || []).map(size => {

        const required = parseInt(size.required_qty, 10) || 0;

        return renderCompletionPairCard({
            required,
            actualValue: '',
            diffValue: '',
            mode,
            title: size.size_label,
            scope: 'size',
            dataId: size.id,
        });

    }).join('');
}

function renderCompletionSummaryBlock(order, mode) {

    const required = completionRequiredTotal(order);

    return renderCompletionPairCard({
        required,
        actualValue: required,
        diffValue: 0,
        mode,
        title: 'Total Quantity',
        scope: 'summary',
    });
}

function renderAutoCompletionBlock(order) {

    const summary = order.shipment_summary || {};
    const items = summary.items || [];
    const requiredTotal = parseInt(summary.required_qty_total, 10) || completionRequiredTotal(order);
    const actualTotal = parseInt(summary.actual_qty_total, 10) || 0;
    const diffTotal = parseInt(summary.qty_diff_total, 10) || (actualTotal - requiredTotal);

    const rows = items.map(item => renderCompletionPairCard({
        required: parseInt(item.required_qty, 10) || 0,
        actualValue: parseInt(item.actual_qty, 10) || 0,
        diffValue: parseInt(item.qty_diff, 10) || 0,
        mode: 'auto',
        title: item.size_label,
        scope: 'size',
        dataId: item.order_size_id,
        readonly: true,
    })).join('');

    return `
        <div class="app-notice app-notice--info" style="margin:12px 0 0">Final Shipped Quantities.</div>

        <div class="app-completion-summary-grid" style="margin-top:12px">
            <div class="app-completion-summary-card app-completion-section--accent">
                <div class="app-completion-card-title">Required Quantity</div>
                <strong>${escapeHtml(requiredTotal)}</strong>
            </div>
            <div class="app-completion-summary-card app-completion-section--accent">
                <div class="app-completion-card-title">Actual Shipped Quantity</div>
                <strong>${escapeHtml(actualTotal)}</strong>
            </div>
            <div class="app-completion-summary-card app-completion-section--accent">
                <div class="app-completion-card-title">${escapeHtml(completionDiffHeading(diffTotal))}</div>
                <strong>${escapeHtml(diffTotal === 0 ? 'Exact' : diffTotal > 0 ? `More ${diffTotal}` : `Less ${Math.abs(diffTotal)}`)}</strong>
            </div>
        </div>

        <div class="app-completion-size-grid" style="margin-top:16px">
            ${rows || '<div class="app-notice app-notice--warning">No shipment quantity found for this order.</div>'}
        </div>
    `;
}

function renderCompletionMode(order, mode = 'auto', detailMode = 'summary') {

    const detectedShippedDate = order.shipment_summary?.shipped_date || '';
    const sizeHtml = mode === 'auto'
        ? renderAutoCompletionBlock(order)
        : mode === 'full'
        ? `
            <div class="app-notice app-notice--success" style="margin-top:16px">
                Shipped Quantity is Exactly as order Quantity.
            </div>
        `
        : `
            <div class="app-completion-tabs">
                <button
                    type="button"
                    class="app-completion-tab ${detailMode === 'summary' ? 'app-completion-tab--active' : ''}"
                    data-app-completion-tab
                    data-detail-mode="summary">
                    Total Quantity
                </button>

                <button
                    type="button"
                    class="app-completion-tab ${detailMode === 'sizes' ? 'app-completion-tab--active' : ''}"
                    data-app-completion-tab
                    data-detail-mode="sizes">
                    Size by Size
                </button>
            </div>
            <div style="border-bottom: 1px solid #cbcbcb;margin-top: -1px;"></div>

            <div class="app-completion-panels">

                <div class="app-completion-panel" data-app-completion-panel="summary" ${detailMode === 'summary' ? '' : 'hidden'}>
                    ${renderCompletionSummaryBlock(order, mode)}
                </div>

                <div class="app-completion-panel" data-app-completion-panel="sizes" ${detailMode === 'sizes' ? '' : 'hidden'}>
                    <div class="app-completion-size-grid">
                        ${renderCompletionSizeRows(order, mode)}
                    </div>
                </div>

            </div>
        `;

    return `
        <div class="app-completion-top-grid" style="grid-template-columns:1fr">
            <div class="app-completion-section">
                <div class="app-completion-section-title">Dates</div>
                <div class="app-completion-summary-grid">
                    <div class="app-field">
                        <label>Completion time</label>
                        <input type="text" value="${escapeHtml(order.server_time || '')}" readonly>
                    </div>
                    <div class="app-field">
                        <label>Shipped date</label>
                        <input
                            id="app-completion-shipped-date"
                            type="date"
                            value="${escapeHtml(detectedShippedDate)}"
                            readonly>
                    </div>
                </div>
            </div>
        </div>

        <div id="app-completion-mode-wrap" class="app-completion-section" style="margin-top:12px">
            ${sizeHtml}
        </div>

        <div class="app-completion-section" style="margin-top:12px">
            <div class="app-field">

                <label>Remarks / Note</label>

                <textarea
                    id="app-completion-note"
                    rows="3"
                    placeholder="Write completion remarks..."></textarea>

            </div>
        </div>

        <div class="app-completion-actions">
            <div id="app-completion-notice"></div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">

                <button
                    type="button"
                    class="app-btn app-btn--secondary"
                    data-app-close-modal
                    style="height:40px;padding:0 16px">
                    Cancel
                </button>

                <button
                    type="button"
                    class="app-btn app-btn--primary"
                    id="app-submit-completion"
                    data-order-id="${order.id}"
                    style="height:40px;padding:0 18px">
                    Complete Order
                </button>

            </div>
        </div>
    `;
}

function renderStatusChooserModal(order) {

    return `
        <div class="app-modal" id="app-status-chooser-modal">

            <div class="app-modal__backdrop" data-app-close-modal></div>

            <div class="app-modal__panel app-StatusChooser-modal app-modal__panel--narrow">

                <div class="app-modal__header">

                    <div>
                        <h3>Change status</h3>
                        <p>${escapeHtml(orderSummaryLabel(order))}. Select a new status to continue.</p>
                    </div>

                    <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:flex-end">
                        <button class="app-btn app-btn--secondary" data-app-close-modal style="height:42px;padding:0 16px">
                            Close
                        </button>

                    </div>

                </div>

                <div class="app-modal__body">

                    <div class="app-field">
                        <label>Order status</label>
                        <select
                            id="app-status-picker"
                            class="app-filter-select"
                            style="width:100%;min-width:0">
                            ${statusOptions(order.status)}
                        </select>
                    </div>

                </div>

            </div>

        </div>
    `;
}

function renderStatusModal(order, targetStatus) {

    const copy = statusModalCopy(targetStatus);
    const submitLabel = targetStatus === 'active' && order.status !== 'active'
        ? 'Reactivate Order'
        : 'Save Status';

    return `
        <div class="app-modal" id="app-status-modal">

            <div class="app-modal__backdrop" data-app-close-modal></div>

            <div class="app-modal__panel app-StatusChooser-modal app-modal__panel--narrow">

                <div class="app-modal__header">

                    <div>
                        <h3>${escapeHtml(copy.title)}</h3>
                        <p>${escapeHtml(orderSummaryLabel(order))}. ${escapeHtml(copy.description)}</p>
                    </div>

                    <button class="app-btn app-btn--secondary" data-app-close-modal style="height:42px;padding:0 16px">
                        Close
                    </button>

                </div>

                <div class="app-modal__body">

                    <div class="app-field">
                        <label>Order status</label>
                        <select
                            id="app-status-picker"
                            class="app-filter-select"
                            style="width:100%;min-width:0">
                            ${statusOptions(targetStatus)}
                        </select>
                    </div>

                    <div class="app-field" style="margin-top:18px">
                        <label id="app-status-note-label">${escapeHtml(copy.noteLabel)}</label>
                        <textarea
                            id="app-status-note"
                            rows="4"
                            placeholder="${escapeHtml(copy.notePlaceholder)}"
                            ${copy.noteRequired ? 'required' : ''}></textarea>
                    </div>

                    <div style="margin-top:20px;display:flex;justify-content:flex-end">
                        <button
                            type="button"
                            class="app-btn app-btn--accent"
                            id="app-submit-status"
                            style="height:46px;padding:0 18px">
                            ${escapeHtml(submitLabel)}
                        </button>
                    </div>

                    <div id="app-status-notice"></div>

                </div>

            </div>

        </div>
    `;
}

function renderReviewModal(order) {

    const completion = order.completion || {};
    const items = completion.items || [];
    const isAutoCompletion = completion.quantity_mode === 'auto';
    const totalRequired = parseInt(completion.required_qty_total, 10) || items.reduce((sum, item) => sum + (parseInt(item.required_qty, 10) || 0), 0);
    const totalActual = parseInt(completion.actual_qty_total, 10) || items.reduce((sum, item) => sum + (parseInt(item.actual_qty, 10) || 0), 0);
    const totalDiff = parseInt(completion.qty_diff_total, 10) || (totalActual - totalRequired);
    const totalDiffLabel = totalDiff === 0
        ? 'Exact'
        : totalDiff > 0
            ? `More ${totalDiff}`
            : `Less ${Math.abs(totalDiff)}`;

    return `
        <div class="app-modal" id="app-review-modal">

            <div class="app-modal__backdrop" data-app-close-modal></div>

            <div class="app-modal__panel app-review-completed-area">

                <div class="app-modal__header">

                    <div>
                        <h3>Order Review</h3>
                        <p><span style="font-size: 12px;background: #ffffff;color: #000;padding: 5px 15px;">🚢 Shipment status: ${escapeHtml(completionModeLabel(completion.quantity_mode || 'full'))}</span></p>
                    </div>

                    <div>
                    <button class="app-btn app-btn--secondary app-review-print-btn" type="button" style="height:42px;padding:0 16px">
                        🖨 Print
                    </button>
                    <button class="app-btn app-btn--secondary" data-app-close-modal style="height:42px;padding:0 16px">
                        Close
                    </button>
                    </div>

                </div>

                <div class="app-modal__body">

                    <div style="padding: 1px 1px 2px 7px;background: #ffdfdf;margin: 0 1px;text-align: center;">Order Information</div>
                    <div class="app-review-grid">
                        <div class="app-review-box">
                            <label>Order Number</label>
                            <div>${escapeHtml(order.order_number)}</div>
                        </div>
                        <div class="app-review-box">
                            <label>Buyer Name</label>
                            <div>${escapeHtml(order.buyer_name || '-')}</div>
                        </div>
                        <div class="app-review-box">
                            <label>Reference Name</label>
                            <div>${escapeHtml(order.reference_number || '-')}</div>
                        </div>
                    </div>

                    <div style="padding: 1px 1px 2px 7px;background: #ffdfdf;margin: 0 1px;text-align: center;">Date Information</div>
                    <div class="app-review-grid">
                        <div class="app-review-box">
                            <label>Order Date</label>
                            <div>${escapeHtml(formatLocalDateTime(order.created_at))}</div>
                        </div>
                        <div class="app-review-box">
                            <label>Shipment Deadline</label>
                            <div>${escapeHtml(order.shipment_deadline || '-')}</div>
                        </div>
                        <div class="app-review-box">
                            <label>Actual Shipped Date</label>
                            <div>${escapeHtml(completion.shipped_date || '-')}</div>
                        </div>
                        <div class="app-review-box">
                            <label>Completion Date</label>
                            <div>${escapeHtml(completion.completed_at || '-')}</div>
                        </div>
                    </div>

                    <div style="padding: 1px 1px 2px 7px;background: #ffdfdf;margin: 0 1px;text-align: center;">${escapeHtml(isAutoCompletion ? 'Shipment Summary' : 'Production Summary')}</div>
                    <div class="app-review-grid">
                        <div class="app-review-box">
                            <label>Total Required</label>
                            <div>${escapeHtml(totalRequired)}</div>
                        </div>
                        <div class="app-review-box">
                            <label>${escapeHtml(isAutoCompletion ? 'Actual Shipped' : 'Actual Produced')}</label>
                            <div>${escapeHtml(totalActual)}</div>
                        </div>
                        <div class="app-review-box">
                            <label>${escapeHtml(completionDiffHeading(totalDiff))}</label>
                            <div>${escapeHtml(totalDiff === 0 ? 'Exact' : totalDiff > 0 ? `More ${totalDiff}` : `Less ${Math.abs(totalDiff)}`)}</div>
                        </div>
                    </div>

                    ${
                        completion.detail_mode === 'sizes' && items.length
                            ? `
                                <table class="app-review-table">
                                    <thead>
                                        <tr>
                                            <th colspan="4" style="
                                                text-align: center;
                                                background: #ffffff;
                                                color: #000000;
                                            "><span>Completion View: </span>${escapeHtml(completion.detail_mode === 'sizes' ? 'Size by Size' : 'Total Quantity')}</th>
                                        </tr>
                                        <tr>
                                            <th>Size</th>
                                            <th>Required</th>
                                            <th>${escapeHtml(isAutoCompletion ? 'Actual Shipped' : 'Actual Produced')}</th>
                                            <th>Difference</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${items.map(item => {
                                            const diff = parseInt(item.qty_diff, 10) || 0;
                                            const diffLabel = diff < 0
                                                ? `Less ${Math.abs(diff)}`
                                                : diff > 0
                                                    ? `More ${diff}`
                                                    : 'Exact';

                                            return `
                                                <tr>
                                                    <td>${escapeHtml(item.size_label)}</td>
                                                    <td>${escapeHtml(item.required_qty)}</td>
                                                    <td>${escapeHtml(item.actual_qty)}</td>
                                                    <td>${escapeHtml(diffLabel)}</td>
                                                </tr>
                                            `;
                                        }).join('')}
                                    </tbody>
                                </table>
                            `
                            : `
                                <table class="app-review-table">
                                    <thead>
                                        <tr>
                                            <th colspan="4" style="
                                                text-align: center;
                                                background: #ffffff;
                                                color: #000000;
                                            "><span>Completion View: </span>${escapeHtml(completion.detail_mode === 'sizes' ? 'Size by Size' : 'Total Quantity')}</th>
                                        </tr>
                                        <tr>
                                            <th>View</th>
                                            <th>Required</th>
                                            <th>${escapeHtml(isAutoCompletion ? 'Actual Shipped' : 'Actual Produced')}</th>
                                            <th>${escapeHtml(completionDiffHeading(totalDiff))}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>${escapeHtml(completion.detail_mode === 'sizes' ? 'Size by Size' : 'Total Quantity')}</td>
                                            <td>${escapeHtml(totalRequired)}</td>
                                            <td>${escapeHtml(totalActual)}</td>
                                            <td>${escapeHtml(totalDiffLabel)}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            `
                    }

                    <div class="app-field">
                        <label>Completion Note</label>
                        <p style="padding: 10px 10px;border: 1px solid #fff5f5;margin-bottom: 20px;">${escapeHtml(completion.completion_note || '')}</p>
                    </div>

                </div>

            </div>

        </div>
    `;
}

function renderViewOrderModal(order) {
    const yarnRequirements = Array.isArray(order.yarn_requirements) ? order.yarn_requirements : [];
    const yarnRequirementsHtml = yarnRequirements.length
        ? `
            <div class="app-order-view-table-wrap">
                <table class="app-review-table" style="margin-top:0">
                    <thead>
                        <tr>
                            <th>Yarn Type</th>
                            <th>Required KG</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${yarnRequirements.map(item => `
                            <tr>
                                <td><strong>${escapeHtml(item.yarn_name || yarnTypeNameById(item.yarn_type_id, 'Yarn'))}</strong></td>
                                <td>${escapeHtml(formatKg(item.required_qty))} KG</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `
        : `<div class="app-order-view-empty">No type-wise yarn quantity added.${Number(order.required_yarn_qty || 0) > 0 ? ` Previous total: ${escapeHtml(formatKg(order.required_yarn_qty))} KG.` : ''}</div>`;
    const sizesHtml = (order.sizes || []).length
        ? `
            <div class="app-order-view-table-wrap">
                <table class="app-review-table" style="margin-top:0">
                    <thead>
                        <tr>
                            <th>Size</th>
                            <th>Required Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${(order.sizes || []).map(size => `
                            <tr>
                                <td><strong>${escapeHtml(size.size_label || '-')}</strong></td>
                                <td>${escapeHtml(size.required_qty || 0)}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `
        : '<div class="app-order-view-empty">No size quantity added.</div>';

    const accessoriesHtml = (order.accessories || []).length
        ? `
            <div class="app-order-view-table-wrap">
                <table class="app-review-table" style="margin-top:0">
                    <thead>
                        <tr>
                            <th>Accessory</th>
                            <th>Required Qty</th>
                            <th>Deadline</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${(order.accessories || []).map(accessory => `
                            <tr>
                                <td><strong>${escapeHtml(accessory.accessory_name || '-')}</strong></td>
                                <td>${escapeHtml(accessory.required_qty || 0)}</td>
                                <td>${escapeHtml(formatLocalDate(accessory.deadline_date))}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `
        : '<div class="app-order-view-empty">No accessories added.</div>';

    const deadlinesHtml = (order.department_deadlines || []).length
        ? `
            <div class="app-order-view-table-wrap">
                <table class="app-review-table" style="margin-top:0">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Deadline</th>
                            <th>Extra %</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${(order.department_deadlines || []).map(item => `
                            <tr>
                                <td><strong>${escapeHtml(item.department_name || ('#' + item.department_id))}</strong></td>
                                <td>${escapeHtml(formatLocalDate(item.deadline_date))}</td>
                                <td>${escapeHtml(item.extra_pct || 0)}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `
        : '<div class="app-order-view-empty">No department deadline added.</div>';

    const outsidePurposeDeadlinesHtml = (order.outside_purpose_deadlines || []).length
        ? `
            <div class="app-order-view-table-wrap">
                <table class="app-review-table" style="margin-top:0">
                    <thead>
                        <tr>
                            <th>Outside Purpose</th>
                            <th>Deadline</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${(order.outside_purpose_deadlines || []).map(item => `
                            <tr>
                                <td><strong>${escapeHtml(item.purpose_label || item.purpose || '-')}</strong></td>
                                <td>${escapeHtml(formatLocalDate(item.deadline_date))}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `
        : '<div class="app-order-view-empty">No outside-purpose deadline added.</div>';

    return `
        <div class="app-modal" id="app-view-order-modal">

            <div class="app-modal__backdrop" data-app-close-modal></div>

            <div class="app-modal__panel">

                <div class="app-popup-header hbg-2">

                    <div>
                        <h3>Order Details</h3>
                        <p>${escapeHtml(orderSummaryLabel(order))}${order.buyer_name ? ` • Buyer: ${escapeHtml(order.buyer_name)}` : ''}</p>
                    </div>

                    <button class="app-btn app-btn--secondary" data-app-close-modal style="height:42px;padding:0 16px">
                        Close
                    </button>

                </div>

                <div class="app-modal__body" style="background:#f8fafc">

                    <div class="app-review-grid" style="margin-bottom:24px">
                        <div class="app-review-box">
                            <label>Order Number</label>
                            <div>${escapeHtml(order.order_number || '-')}</div>
                        </div>
                        <div class="app-review-box">
                            <label>Reference Number</label>
                            <div>${escapeHtml(order.reference_number || '-')}</div>
                        </div>
                        <div class="app-review-box">
                            <label>Buyer Name</label>
                            <div>${escapeHtml(order.buyer_name || '-')}</div>
                        </div>
                        <div class="app-review-box">
                            <label>Status</label>
                            <div>${escapeHtml(labelStatus(order.status || '-'))}</div>
                        </div>
                        <div class="app-review-box">
                            <label>Shipment Deadline</label>
                            <div>${escapeHtml(order.shipment_deadline || '-')}</div>
                        </div>
                        <div class="app-review-box">
                            <label>Created At</label>
                            <div>${escapeHtml(formatLocalDateTime(order.created_at))}</div>
                        </div>
                        <div class="app-review-box">
                            <label>Fabric Qty</label>
                            <div>${escapeHtml(order.required_fabric_qty || 0)}</div>
                        </div>
                        <div class="app-review-box">
                            <label>Total Yarn Qty</label>
                            <div>${escapeHtml(formatKg(yarnRequirementsTotal(yarnRequirements) || order.required_yarn_qty || 0))} KG</div>
                        </div>
                    </div>

                    <div class="app-order-view-section-title">Yarn Type Required Quantity</div>
                    ${yarnRequirementsHtml}

                    <div class="app-order-view-section-title">Size by Quantity</div>
                    ${sizesHtml}

                    <div class="app-order-view-section-title" style="margin-top:24px">Accessories Quantity</div>
                    ${accessoriesHtml}

                    <div class="app-order-view-section-title" style="margin-top:24px">Department Deadlines</div>
                    ${deadlinesHtml}

                    <div class="app-order-view-section-title" style="margin-top:24px">Outside Purpose Deadlines</div>
                    ${outsidePurposeDeadlinesHtml}

                    <div class="app-order-view-section-title" style="margin-top:24px">Notes</div>
                    <div class="app-order-view-note">
                        ${escapeHtml(order.notes || '-')}
                    </div>

                </div>

            </div>

        </div>
    `;
}

function bindReviewModalActions() {

    const modal = document.getElementById('app-review-modal');
    const printBtn = modal?.querySelector('.app-review-print-btn');

    if (!printBtn) {
        return;
    }

    printBtn.addEventListener('click', () => {
        window.print();
    });
}

async function openViewOrderModal(order) {
    try {
        await loadOrderYarnTypes();
        order.yarn_requirements = await loadOrderYarnRequirements(order.id);
    } catch (err) {
        order.yarn_requirements = [];
    }

    openModal(renderViewOrderModal(order));
}

function openCompletionModal(order, mode = 'auto') {

    openModal(`
        <div class="app-modal" id="app-completion-modal">

            <div class="app-modal__backdrop" data-app-close-modal></div>

            <div class="app-modal__panel app-StatusChooser-modal">

                <div class="app-modal__header">

                    <div>
                        <h3>Complete Order</h3>
                        <p>${escapeHtml(orderSummaryLabel(order))} is being marked as complete.</p>
                    </div>

                    <button class="app-btn app-btn--secondary" data-app-close-modal style="height:42px;padding:0 16px">
                        Close
                    </button>

                </div>

                <div class="app-modal__body">
                    ${renderCompletionMode(order, mode)}
                </div>

            </div>

        </div>
    `);

    bindCompletionModal(order);
}

function getCompletionDetailMode(modal) {

    return modal.querySelector('[data-app-completion-tab].app-completion-tab--active')
        ?.dataset.detailMode || 'summary';
}

function setCompletionDetailMode(modal, detailMode) {

    modal.querySelectorAll('[data-app-completion-tab]')
        .forEach(tab => {
            tab.classList.toggle('app-completion-tab--active', tab.dataset.detailMode === detailMode);
        });

    modal.querySelectorAll('[data-app-completion-panel]')
        .forEach(panel => {
            panel.hidden = panel.dataset.appCompletionPanel !== detailMode;
        });
}

function syncCompletionPair(pair, source = 'actual') {

    const required = parseInt(pair.dataset.required || '0', 10) || 0;
    const mode = pair.dataset.mode || 'short';
    const actualInput = pair.querySelector('.app-completion-actual');
    const diffInput = pair.querySelector('.app-completion-diff');
    const hint = pair.querySelector('.app-completion-diff-hint');

    if (!actualInput || !diffInput) {
        return;
    }

    if (source === 'actual') {
        if (actualInput.value === '') {
            diffInput.value = '';
            if (hint) {
                hint.textContent = '';
            }
            return;
        }

        diffInput.value = completionDiffValue(mode, required, parseInt(actualInput.value, 10) || 0);
    } else {
        if (diffInput.value === '') {
            actualInput.value = '';
            if (hint) {
                hint.textContent = '';
            }
            return;
        }

        actualInput.value = completionActualFromDiff(
            mode,
            required,
            parseInt(diffInput.value, 10) || 0
        );
    }

    if (hint) {
        hint.textContent = completionDifferenceLabel(
            mode,
            required,
            parseInt(actualInput.value, 10) || 0
        );
    }
}

function captureCompletionState(modal) {

    const state = {
        shippedDate: modal.querySelector('#app-completion-shipped-date')?.value || '',
        note: modal.querySelector('#app-completion-note')?.value || '',
        detailMode: getCompletionDetailMode(modal),
        summary: {},
        sizes: {},
    };

    const summaryPair = modal.querySelector('[data-app-completion-pair][data-scope="summary"]');
    if (summaryPair) {
        state.summary = {
            actual: summaryPair.querySelector('.app-completion-actual')?.value || '',
            diff: summaryPair.querySelector('.app-completion-diff')?.value || '',
        };
    }

    modal.querySelectorAll('[data-app-completion-pair][data-scope="size"]')
        .forEach(pair => {
            state.sizes[pair.dataset.itemId] = {
                actual: pair.querySelector('.app-completion-actual')?.value || '',
                diff: pair.querySelector('.app-completion-diff')?.value || '',
            };
        });

    return state;
}

function restoreCompletionState(modal, state) {

    const shippedInput = modal.querySelector('#app-completion-shipped-date');
    const noteInput = modal.querySelector('#app-completion-note');

    if (shippedInput) {
        shippedInput.value = state.shippedDate || '';
    }

    if (noteInput) {
        noteInput.value = state.note || '';
    }

    if (state.detailMode) {
        setCompletionDetailMode(modal, state.detailMode);
    }

    const summaryPair = modal.querySelector('[data-app-completion-pair][data-scope="summary"]');
    if (summaryPair && state.summary) {
        const actualInput = summaryPair.querySelector('.app-completion-actual');
        const diffInput = summaryPair.querySelector('.app-completion-diff');

        if (actualInput && state.summary.actual !== '') {
            actualInput.value = state.summary.actual;
        }

        if (diffInput && state.summary.diff !== '') {
            diffInput.value = state.summary.diff;
        }

        syncCompletionPair(summaryPair, state.summary.actual !== '' ? 'actual' : 'diff');
    }

    modal.querySelectorAll('[data-app-completion-pair][data-scope="size"]')
        .forEach(pair => {
            const saved = state.sizes[pair.dataset.itemId];
            if (!saved) {
                return;
            }

            const actualInput = pair.querySelector('.app-completion-actual');
            const diffInput = pair.querySelector('.app-completion-diff');

            if (actualInput && saved.actual !== '') {
                actualInput.value = saved.actual;
            }

            if (diffInput && saved.diff !== '') {
                diffInput.value = saved.diff;
            }

            syncCompletionPair(pair, saved.actual !== '' ? 'actual' : 'diff');
        });
}

function bindCompletionModal(order) {

    const modal = document.getElementById('app-completion-modal');

    if (!modal) {
        return;
    }

    modal.querySelectorAll('[data-app-completion-pair]')
        .forEach(pair => {
            const actualInput = pair.querySelector('.app-completion-actual');
            const diffInput = pair.querySelector('.app-completion-diff');

            if (actualInput) {
                actualInput.addEventListener('input', () => syncCompletionPair(pair, 'actual'));
            }

            if (diffInput) {
                diffInput.addEventListener('input', () => syncCompletionPair(pair, 'diff'));
            }

            syncCompletionPair(pair, 'actual');
        });

    modal.querySelectorAll('[data-app-completion-tab]')
        .forEach(tab => {
            tab.addEventListener('click', () => {
                setCompletionDetailMode(modal, tab.dataset.detailMode || 'summary');
            });
        });

    modal.querySelector('#app-submit-completion')
        ?.addEventListener('click', async () => {

            const btn = modal.querySelector('#app-submit-completion');
            const noticeWrap = modal.querySelector('#app-completion-notice');
            const note = modal.querySelector('#app-completion-note').value.trim();
            const shippedDate = modal.querySelector('#app-completion-shipped-date').value;
            const mode = 'auto';
            const detailMode = 'sizes';
            const summaryPair = modal.querySelector('[data-app-completion-pair][data-scope="summary"]');
            const summaryActual = summaryPair?.querySelector('.app-completion-actual')?.value || '';
            const summaryDiff = summaryPair?.querySelector('.app-completion-diff')?.value || '';

            const items = [];

            if (!await requestCompletionConfirmation()) {
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Completing...';

            try {
                await api('/orders/' + order.id + '/complete', {
                    method: 'POST',
                    body: {
                        quantity_mode: mode,
                        detail_mode: detailMode,
                        shipped_date: shippedDate,
                        note,
                        summary_actual_qty: summaryActual,
                        summary_diff_qty: summaryDiff,
                        items,
                    },
                });

                noticeWrap.innerHTML = notice('Order completed successfully.');

                setTimeout(() => {
                    closeModal();
                    renderOrders();
                }, 900);
            } catch (err) {
                noticeWrap.innerHTML = notice(err.message, 'error');
                btn.disabled = false;
                btn.textContent = 'Complete Order';
            }

        });
}

function openStatusChangeModal(order, targetStatus) {

    openModal(renderStatusModal(order, targetStatus));

    const modal = document.getElementById('app-status-modal');
    if (!modal) {
        return;
    }

    const picker = modal.querySelector('#app-status-picker');
    const note = modal.querySelector('#app-status-note');
    const noteLabel = modal.querySelector('#app-status-note-label');
    const submitBtn = modal.querySelector('#app-submit-status');
    const noticeWrap = modal.querySelector('#app-status-notice');
    const originalStatus = order.status;

    const syncNoteUI = () => {

        const selected = picker?.value || targetStatus;
        const copy = statusModalCopy(selected);

        if (noteLabel) {
            noteLabel.textContent = copy.noteLabel;
        }

        if (note) {
            note.placeholder = copy.notePlaceholder;
            note.required = !!copy.noteRequired;
        }

        if (submitBtn) {
            submitBtn.textContent = selected === 'active' && originalStatus !== 'active'
                ? 'Reactivate Order'
                : 'Save Status';
        }
    };

    picker?.addEventListener('change', () => {

        const selected = picker?.value || targetStatus;

        if ('completed' === selected) {
            closeModal();
            openCompletionModal(order, 'auto');
            return;
        }

        syncNoteUI();

    });
    syncNoteUI();

    submitBtn?.addEventListener('click', async () => {

            const selected = picker?.value || targetStatus;

            if ('completed' === selected) {
                closeModal();
                openCompletionModal(order, 'auto');
                return;
            }

            const copy = statusModalCopy(selected);
            const noteValue = note?.value.trim() || '';

            if (copy.noteRequired && !noteValue) {
                noticeWrap.innerHTML = notice('A note is required.', 'error');
                return;
            }

            submitBtn.disabled = true;
            submitBtn.textContent = selected === 'active' && originalStatus !== 'active'
                ? 'Reactivating...'
                : 'Saving...';

            try {
                await api('/orders/' + order.id + '/status', {
                    method: 'POST',
                    body: {
                        status: selected,
                        note: noteValue,
                    },
                });

                noticeWrap.innerHTML = notice('Status updated successfully.');

                setTimeout(() => {
                    closeModal();
                    renderOrders();
                }, 900);
            } catch (err) {
                noticeWrap.innerHTML = notice(err.message, 'error');
                submitBtn.disabled = false;
                submitBtn.textContent = selected === 'active' && originalStatus !== 'active'
                    ? 'Reactivate Order'
                    : 'Save Status';
            }

        });
}

function openStatusChooser(orderId) {

    api('/orders/' + orderId)
        .then(order => {
            openModal(renderStatusChooserModal(order));

            const modal = document.getElementById('app-status-chooser-modal');
            const select = modal?.querySelector('#app-status-picker');

            select?.addEventListener('change', async () => {

                const nextStatus = select.value;

                if (!nextStatus || nextStatus === order.status) {
                    return;
                }

                closeModal();

                if (nextStatus === 'completed') {
                    openCompletionModal(order, 'auto');
                    return;
                }

                openStatusChangeModal(order, nextStatus);
            });
        })
        .catch(err => alert(err.message));
}

async function openReviewOrderModal(orderId) {

    try {
        const order = await api('/orders/' + orderId);

        if (order.status !== 'completed' || !order.completion) {
            alert('This order is not completed yet.');
            return;
        }

        openModal(renderReviewModal(order));
        bindReviewModalActions();
    } catch (err) {
        alert(err.message);
    }
}

async function renderOrders() {

    $app.innerHTML = loader();

    try {

        const orderParams = new URLSearchParams({
            per_page: '25',
            page: String(appOrdersPage),
            status: appOrderStatusFilter,
        });

        if (appOrderSearch) {
            orderParams.set('search', appOrderSearch);
        }

        const ordersResponse = await api('/orders?' + orderParams.toString(), { returnMeta: true });
        const orders = ordersResponse.data;
        const totalPages = Math.max(1, ordersResponse.meta.totalPages);
        const currentPage = Math.min(appOrdersPage, totalPages);

        if (currentPage !== appOrdersPage) {
            appOrdersPage = currentPage;
            return renderOrders();
        }

        $app.innerHTML = `
            <div class="app-nexus-wrap">

                <div id="app-orders-list-view"
                     class="app-view app-view--active">

                    <div class="app-page-head app_head">

                        <div class="app-page-head__main app-head-flex">

                            <i class="fa-solid fa-file-invoice app-page-head__icon report-icon"></i>

                            <div class="app-page-head__content app-head-content">

                            <h1 class="app-page-head__title report-title">
                                Orders
                            </h1>

                            <p>
                                Production order management
                            </p>

                            </div>

                        </div>

                        <div class="app-page-head__actions">

                            <select id="app-order-status-filter"
                                    class="app-filter-select">

                                <option value="" ${appOrderStatusFilter === '' ? 'selected' : ''}>All Status</option>
                                <option value="active" ${appOrderStatusFilter === 'active' ? 'selected' : ''}>Active</option>
                                <option value="on_hold" ${appOrderStatusFilter === 'on_hold' ? 'selected' : ''}>On Hold</option>
                                <option value="completed" ${appOrderStatusFilter === 'completed' ? 'selected' : ''}>Completed</option>
                                <option value="cancelled" ${appOrderStatusFilter === 'cancelled' ? 'selected' : ''}>Cancelled</option>

                            </select>

                            <form id="app-order-search-form">
                                <input
                                    type="search"
                                    id="app-order-search"
                                    placeholder="Search"
                                    value="${escapeHtml(appOrderSearch)}"
                                    class="app-filter-select">
                                <button
                                    type="submit"
                                    class="simple-white-btn">
                                    Search
                                </button>
                                ${
                                    appOrderSearch
                                        ? `
                                            <button
                                                type="button"
                                                class="app-btn app-btn--secondary"
                                                id="app-order-search-clear">
                                                Clear
                                            </button>
                                        `
                                        : ''
                                }
                            </form>

                            ${
                                APP_ORDER_ACCESS.create
                                    ? `
                                        <button
                                            class="app-new-order"
                                            id="app-new-order"
                                            style="">
                                            + New Order
                                        </button>
                                    `
                                    : ''
                            }

                        </div>

                    </div>

                    <div class="Message"></div>
                    <div class="app-main-content-inner">
                        <div class="main-content-area">
                            ${ordersTable(orders)}
                            ${renderOrdersPagination(currentPage, totalPages, ordersResponse.meta.total)}
                        </div>
                    </div>

                </div>

                <div id="app-order-form-view"
                     class="app-view app-main-content-inner"></div>

            </div>
        `;

        document.getElementById('app-new-order')
            ?.addEventListener('click', () => {

                openOrderForm();

            });

        document.getElementById('app-order-status-filter')
            ?.addEventListener('change', event => {

                appOrderStatusFilter = event.target.value;
                appOrdersPage = 1;
                renderOrders();

            });

        document.getElementById('app-order-search-form')
            ?.addEventListener('submit', event => {

                event.preventDefault();
                appOrderSearch = document.getElementById('app-order-search')?.value.trim() || '';
                appOrdersPage = 1;
                renderOrders();

            });

        document.getElementById('app-order-search-clear')
            ?.addEventListener('click', () => {

                appOrderSearch = '';
                appOrdersPage = 1;
                renderOrders();

            });

        document.querySelectorAll('.app-orders-page-btn')
            .forEach(button => {

                button.addEventListener('click', function () {

                    const page = parseInt(this.dataset.page, 10);
                    if (Number.isFinite(page) && page > 0 && page !== appOrdersPage) {
                        appOrdersPage = page;
                        renderOrders();
                    }

                });

            });

        document.querySelectorAll('.edit-order-btn')
            .forEach(button => {

                button.addEventListener('click', async function () {

                    const order = await api(
                        '/orders/' + this.dataset.id
                    );

                    openOrderForm(order);

                });

            });

        document.querySelectorAll('.view-order-btn')
            .forEach(button => {

                button.addEventListener('click', function () {

                    const order = orders.find(candidate => String(candidate.id) === String(this.dataset.id));

                    if (!order) {
                        return;
                    }

                    openViewOrderModal(order);

                });

            });

        if (appPendingLaunch) {
            const pending = appPendingLaunch;
            appPendingLaunch = null;
            clearPendingLaunchParams();

            setTimeout(async () => {
                try {
                    if (pending.action === 'new') {
                        openOrderForm();
                        return;
                    }

                    if (pending.action === 'edit') {
                        const order = await api(
                            '/orders/' + pending.orderId + (pending.includeDeleted ? '?include_deleted=1' : '')
                        );

                        if (pending.includeDeleted) {
                            openViewOrderModal(order);
                            return;
                        }

                        openOrderForm(order);
                        return;
                    }

                    if (pending.action === 'review') {
                        openReviewOrderModal(pending.orderId);
                        return;
                    }

                    openStatusChooser(pending.orderId);
                } catch (err) {
                    document.querySelector('.Message')?.insertAdjacentHTML(
                        'afterbegin',
                        notice(err.message, 'error')
                    );
                }
            }, 0);
        }

    } catch (err) {

        $app.innerHTML = notice(err.message, 'error');

    }
}

function ordersTable(orders) {

    return `
        <div class="app-table-wrap app-table-wrap--orders">
            <table class="app-table app-table--orders">

                <thead>

                    <tr>
                        <th>Order ID</th>
                        <th>Order</th>
                        <th>Reference</th>
                        <th>Buyer</th>
                        <th>Shipment</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    ${orders.map(order => `

                        <tr>

                            <td data-label="Order ID">
                                ${escapeHtml(order.id || '-')}
                            </td>

                            <td data-label="Order">
                                <strong>${escapeHtml(order.order_number)}</strong>
                            </td>

                            <td data-label="Reference">
                                ${escapeHtml(order.reference_number || '-')}
                            </td>

                            <td data-label="Buyer">
                                ${escapeHtml(order.buyer_name || '-')}
                            </td>

                            <td data-label="Shipment">
                                ${escapeHtml(order.shipment_deadline || '-')}
                            </td>

                            <td data-label="Status">
                                <span class="app-status-pill ${statusBadgeClass(order.status)}">
                                    ${escapeHtml(String(order.status || '').replace('_', ' '))}
                                </span>
                            </td>

                            <td data-label="Action">
                                <div class="app-order-actions">

                                    ${
                                        order.actions?.view
                                            ? `
                                                <button
                                                    type="button"
                                                    class="app-btn app-btn--pill view-order-btn app-action-btn app-action-btn--view"
                                                    data-id="${order.id}">
                                                    ${escapeHtml(order.actions.view.label || 'View Order')}
                                                </button>
                                            `
                                            : ''
                                    }

                                    ${
                                        order.status === 'completed'
                                            ? `
                                                ${
                                                    order.actions?.review
                                                        ? `
                                                            <button
                                                                class="app-btn app-btn--pill app-btn--blue app-review-order-btn app-action-btn app-action-btn--review"
                                                                data-id="${order.id}">
                                                                Review
                                                            </button>
                                                        `
                                                        : ''
                                                }
                                            `
                                            : `
                                                ${
                                                    order.actions?.edit
                                                        ? `
                                                            <button
                                                                class="app-btn app-btn--primary app-btn--pill edit-order-btn app-action-btn"
                                                                data-id="${order.id}">
                                                                Edit
                                                            </button>
                                                        `
                                                        : ''
                                                }

                                                ${
                                                    order.actions?.status
                                                        ? `
                                                            <button
                                                                type="button"
                                                                class="app-btn app-btn--blue app-btn--pill app-status-toggle-btn app-action-btn app-action-btn--status"
                                                                data-order-id="${order.id}">
                                                                Change Status
                                                            </button>
                                                        `
                                                        : ''
                                                }
                                            `
                                    }

                                </div>

                            </td>

                        </tr>

                    `).join('') || `
                        <tr>
                            <td colspan="7" class="app-empty-cell">No orders found.</td>
                        </tr>
                    `}

                </tbody>

            </table>
        </div>
    `;
}

function renderOrdersPagination(currentPage, totalPages, total) {

    const prevDisabled = currentPage <= 1 ? 'disabled' : '';
    const nextDisabled = currentPage >= totalPages ? 'disabled' : '';

    return `
        <div style="
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
            flex-wrap:wrap;
            margin-top:16px;
            padding: 0 25px;
        ">
            <div style="font-size:13px;color:#50575e">
                Showing 25 per page. Page ${escapeHtml(currentPage)} of ${escapeHtml(totalPages)} (${escapeHtml(total)} orders)
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button
                    type="button"
                    class="app-btn app-btn--secondary app-orders-page-btn"
                    data-page="${currentPage - 1}"
                    ${prevDisabled}>
                    Previous
                </button>
                <button
                    type="button"
                    class="app-btn app-btn--secondary app-orders-page-btn"
                    data-page="${currentPage + 1}"
                    ${nextDisabled}>
                    Next
                </button>
            </div>
        </div>
    `;
}

function openOrderForm(existing = null) {

    const listView = document.getElementById(
        'app-orders-list-view'
    );

    const formView = document.getElementById(
        'app-order-form-view'
    );

    listView.classList.remove('app-view--active');

    listView.classList.add('app-view--leaving');

    setTimeout(() => {

        listView.style.display = 'none';

        listView.classList.remove('app-view--leaving');

        formView.style.display = 'block';

        requestAnimationFrame(() => {

            formView.classList.add('app-view--active');

        });

        showOrderForm(existing);

    }, 220);
}

function closeOrderForm() {

    const listView = document.getElementById(
        'app-orders-list-view'
    );

    const formView = document.getElementById(
        'app-order-form-view'
    );

    formView.classList.remove('app-view--active');

    formView.classList.add('app-view--leaving');

    setTimeout(() => {

        formView.style.display = 'none';

        formView.classList.remove('app-view--leaving');

        listView.style.display = 'block';

        requestAnimationFrame(() => {

            listView.classList.add('app-view--active');

        });

    }, 220);
}

async function showOrderForm(existing = null) {

    const wrap = document.getElementById(
        'app-order-form-view'
    );

    const [ departments, buyers, outsidePurposeRows, yarnTypeRows, existingYarnRequirementRows ] = await Promise.all([
        api('/departments'),
        api('/buyers'),
        api('/outside-purposes'),
        loadOrderYarnTypes(),
        existing?.id ? loadOrderYarnRequirements(existing.id) : Promise.resolve([]),
    ]);
    const existingYarnRequirements = existingYarnRequirementRows.length
        ? existingYarnRequirementRows
        : (
            existing?.required_yarn_qty && yarnTypeRows.length
                ? [ { yarn_type_id: yarnTypeRows[0].id, yarn_name: yarnTypeRows[0].name, required_qty: existing.required_yarn_qty } ]
                : [ {} ]
        );
    const activeBuyers = buyers.filter(buyer => buyer.is_active && !buyer.is_voided);
    const buyerOptions = activeBuyers.map(buyer => `
        <option value="${escapeHtml(buyer.name)}" ${buyer.name === (existing?.buyer_name || '') ? 'selected' : ''}>
            ${escapeHtml(buyer.name)}
        </option>
    `).join('');
    const outsidePurposes = (outsidePurposeRows || [])
        .filter(purpose => Number(purpose.is_active) === 1)
        .map(purpose => ({
            purpose: String(purpose.slug || ''),
            label: String(purpose.name || purpose.slug || ''),
        }));

    const title = existing
        ? `Edit Order #${existing.id}`
        : 'New Order';

    wrap.innerHTML = `

    <div class="app-card">

        <div class="order-entry-header">

            <div class="order-entry-header-top">

                <div>

                    <h2 class="order-entry-title">
                        ${title}
                    </h2>

                    <p class="order-entry-subtitle">
                        Production planning & scheduling
                    </p>

                </div>

                <button
                    id="app-cancel-order-top"
                    class="app-btn app-btn--secondary order-btn-cancel">
                    Cancel
                </button>

            </div>

        </div>

        <div class="order-content">

            <!-- BASIC -->

            <div class="order-basic-grid">

                ${field(
                    'Order Number *',
                    'f-order-number',
                    existing?.order_number || ''
                )}

                ${field(
                    'Reference Number',
                    'f-reference-number',
                    existing?.reference_number || ''
                )}

                <div class="app-field">
                    <label>Buyer Name</label>

                    <select
                        id="f-buyer-name"
                        class="order-select">

                        <option value="">Select Buyer</option>

                        ${buyerOptions}

                    </select>
                </div>

                ${field(
                    'Shipment Deadline',
                    'f-deadline',
                    existing?.shipment_deadline || '',
                    'date'
                )}

                ${field(
                    'Fabric Qty',
                    'f-fabric',
                    existing?.required_fabric_qty || '',
                    'number'
                )}

            </div>

            <!-- YARN REQUIREMENTS -->

            <div class="order-section-header">

                <h3 class="order-section-title">
                    Yarn Type Required Quantity
                </h3>

            </div>

            <div
                id="app-yarn-requirement-rows"
                class="order-yarn-requirements-wrap">

                ${existingYarnRequirements
                    .map((item, i) => yarnRequirementRow(i, item))
                    .join('')}

            </div>

            <div class="order-section-bottom-action order-section-yarn-bottom-action">
                <div class="app-yarn-requirement-summary" id="app-yarn-requirement-summary">
                    <span>Selected yarn types <strong>0</strong></span>
                    <span>Total yarn quantity <strong>0 KG</strong></span>
                </div>
                <button
                    id="app-add-yarn-requirement"
                    class="order-btn-add-yarn">
                    + Add Yarn Type
                </button>
            </div>

            <!-- SIZES -->

            <div class="order-section-header">

                <h3 class="order-section-title">
                    Sizes
                </h3>

            </div>

            <div
                id="app-sizes-rows"
                class="order-sizes-wrap">

                ${(existing?.sizes || [])
                    .map((s, i) => sizeRow(i, s))
                    .join('')}

            </div>

            <div class="order-section-bottom-action">
                <button
                    id="app-add-size"
                    class="app-btn app-btn--primary order-btn-add-size">
                    + Add Size
                </button>
            </div>

            <!-- ACCESSORIES -->

            <div class="order-section-header">

                <h3 class="order-section-title">
                    Accessories Quantity
                </h3>

            </div>

            <div
                id="app-accessories-rows"
                class="order-accessories-wrap">

                ${(existing?.accessories || [])
                    .map((accessory, i) => accessoryRow(i, accessory))
                    .join('')}

            </div>

            <div class="order-section-bottom-action">
                <button
                    id="app-add-accessory"
                    class="app-btn order-btn-add-accessory">
                    + Add Accessories
                </button>
            </div>

            <!-- DEPARTMENTS -->

            <h3 class="order-department-title">
                Department Deadlines
            </h3>

            <div class="order-departments-wrap">

                ${departments.map(dept => {

                    const existingDeadline =
                        (existing?.department_deadlines || [])
                        .find(d =>
                            parseInt(d.department_id,10) === parseInt(dept.id,10)
                        );

                    return `

                    <div class="app-department-item">

                        <input
                            class="app-dept-id"
                            type="hidden"
                            value="${dept.id}">

                        <div>

                            <label class="department-label">
                                ${dept.name}
                            </label>

                            <input
                                class="app-deadline-date department-date"
                                type="date"
                                value="${existingDeadline?.deadline_date || ''}">

                        </div>

                        <div class="department-extra-wrap">

                            <label class="department-extra-label">

                                <input
                                    class="app-add-extra"
                                    type="checkbox"

                                    ${
                                        parseFloat(existingDeadline?.extra_pct || 0) > 0
                                            ? 'checked'
                                            : ''
                                    }>

                                Add Extra

                            </label>

                            <input
                                class="app-extra-pct department-extra-pct"
                                type="number"
                                step="0.01"
                                placeholder="%"
                                value="${existingDeadline?.extra_pct || ''}"

                                style="${
                                    parseFloat(existingDeadline?.extra_pct || 0) > 0
                                        ? ''
                                        : 'display:none'
                                }">

                        </div>

                    </div>

                    `;

                }).join('')}

            </div>

            <!-- OUTSIDE PURPOSES -->

            <h3 class="order-department-title">
                Outside Purpose Deadlines
            </h3>

            <div class="order-departments-wrap">

                ${outsidePurposes.map(item => {

                    const existingDeadline =
                        (existing?.outside_purpose_deadlines || [])
                        .find(deadline => deadline.purpose === item.purpose);

                    return `

                    <div class="app-outside-purpose-item">

                        <input
                            class="app-outside-purpose"
                            type="hidden"
                            value="${item.purpose}">

                        <div>

                            <label class="department-label">
                                ${item.label}
                            </label>

                            <input
                                class="app-outside-purpose-deadline department-date"
                                type="date"
                                value="${existingDeadline?.deadline_date || ''}">

                        </div>

                    </div>

                    `;

                }).join('')}

            </div>

            <!-- NOTES -->

            <div class="app-field order-notes">

                <label>Notes</label>

                <textarea
                    id="f-notes"
                    rows="3">${existing?.notes || ''}</textarea>

            </div>

            <!-- ACTIONS -->

            <div class="order-actions">

                <button
                    id="app-cancel-order-bottom"
                    class="app-btn app-btn--secondary order-btn-cancel">
                    Cancel
                </button>

                <button
                    id="app-save-order"
                    class="app-btn app-btn--primary order-btn-save">
                    Save Order
                </button>

            </div>

            <div id="app-form-notice"></div>

        </div>

    </div>

    `;

    let sizeIdx = existing?.sizes?.length || 0;
    let accessoryIdx = existing?.accessories?.length || 0;
    let yarnRequirementIdx = existingYarnRequirements.length || 0;

    document.getElementById('app-add-size')
        ?.addEventListener('click', () => {

            document.getElementById('app-sizes-rows')
                .insertAdjacentHTML(
                    'beforeend',
                    sizeRow(sizeIdx++)
                );

        });

    document.getElementById('app-add-accessory')
        ?.addEventListener('click', () => {

            document.getElementById('app-accessories-rows')
                .insertAdjacentHTML(
                    'beforeend',
                    accessoryRow(accessoryIdx++)
                );

        });

    document.getElementById('app-add-yarn-requirement')
        ?.addEventListener('click', () => {

            if (document.querySelectorAll('.app-yarn-requirement-row').length >= appOrderYarnTypes.length) {
                return;
            }

            document.getElementById('app-yarn-requirement-rows')
                .insertAdjacentHTML(
                    'beforeend',
                    yarnRequirementRow(yarnRequirementIdx++)
                );

            refreshYarnRequirementSelectors();

        });

    document.addEventListener('click', e => {

        if (e.target.classList.contains('app-remove-size')) {

            e.target.closest('.app-size-row').remove();
            return;
        }

        if (e.target.classList.contains('app-remove-accessory')) {

            e.target.closest('.app-accessory-row').remove();
            return;
        }

        if (e.target.classList.contains('app-remove-yarn-requirement')) {

            e.target.closest('.app-yarn-requirement-row').remove();
            refreshYarnRequirementSelectors();
        }

    });

    document.getElementById('app-yarn-requirement-rows')
        ?.addEventListener('change', event => {

            if (event.target.classList.contains('app-yarn-requirement-type')) {
                refreshYarnRequirementSelectors();
            }

        });

    document.getElementById('app-yarn-requirement-rows')
        ?.addEventListener('input', event => {

            if (event.target.classList.contains('app-yarn-requirement-qty')) {
                updateYarnRequirementSummary();
            }

        });

    refreshYarnRequirementSelectors();

    document.querySelectorAll('.app-add-extra')
        .forEach(checkbox => {

            checkbox.addEventListener('change', () => {

                const input = checkbox
                    .closest('.app-department-item')
                    .querySelector('.app-extra-pct');

                input.style.display =
                    checkbox.checked
                        ? ''
                        : 'none';

                if (!checkbox.checked) {

                    input.value = '';
                }
            });

        });

    [
        'app-cancel-order-top',
        'app-cancel-order-bottom'
    ].forEach(id => {

        document.getElementById(id)
            ?.addEventListener('click', closeOrderForm);

    });

    document.getElementById('app-save-order')
        ?.addEventListener('click', async () => {

            const btn = document.getElementById(
                'app-save-order'
            );

            btn.disabled = true;

            btn.textContent = 'Saving...';

            try {

                const sizes = [
                    ...document.querySelectorAll('.app-size-row')
                ].map(row => ({

                    id:
                        parseInt(
                            row.querySelector('.app-size-id')
                            ?.value || '0',
                            10
                        ) || 0,

                    size_label:
                        row.querySelector('.app-size-label')
                        .value.trim(),

                    required_qty:
                        parseInt(
                            row.querySelector('.app-size-qty')
                            .value,
                            10
                        ) || 0,

                })).filter(s => s.size_label);

                const accessories = [
                    ...document.querySelectorAll('.app-accessory-row')
                ].map(row => ({

                    id:
                        parseInt(
                            row.querySelector('.app-accessory-id')
                            ?.value || '0',
                            10
                        ) || 0,

                    accessory_name:
                        row.querySelector('.app-accessory-name')
                        .value.trim(),

                    required_qty:
                        parseInt(
                            row.querySelector('.app-accessory-qty')
                            .value,
                            10
                        ) || 0,

                    deadline_date:
                        row.querySelector('.app-accessory-deadline')
                        .value,

                })).filter(accessory => accessory.accessory_name);

                const department_deadlines = [
                    ...document.querySelectorAll('.app-department-item')
                ].map(row => ({

                    department_id:
                        parseInt(
                            row.querySelector('.app-dept-id')
                            .value,
                            10
                        ),

                    deadline_date:
                        row.querySelector('.app-deadline-date')
                        .value,

                    add_extra:
                        row.querySelector('.app-add-extra')
                        .checked,

                    extra_pct:
                        parseFloat(
                            row.querySelector('.app-extra-pct')
                            .value
                        ) || 0,

                }));

                const outside_purpose_deadlines = [
                    ...document.querySelectorAll('.app-outside-purpose-item')
                ].map(row => ({

                    purpose:
                        row.querySelector('.app-outside-purpose')
                        .value,

                    deadline_date:
                        row.querySelector('.app-outside-purpose-deadline')
                        .value,

                }));

                const yarn_requirements = collectYarnRequirements();

                if (!yarn_requirements.length) {
                    throw new Error('Add at least one yarn type and required KG for this order.');
                }

                if (yarn_requirements.length > appOrderYarnTypes.length) {
                    throw new Error('Yarn type rows cannot be more than the available yarn types.');
                }

                const payload = {

                    order_number:
                        document.getElementById(
                            'f-order-number'
                        ).value.trim(),

                    reference_number:
                        document.getElementById(
                            'f-reference-number'
                        ).value.trim(),

                    buyer_name:
                        document.getElementById(
                            'f-buyer-name'
                        ).value,

                    shipment_deadline:
                        document.getElementById(
                            'f-deadline'
                        ).value,

                    required_fabric_qty:
                        parseFloat(
                            document.getElementById(
                                'f-fabric'
                            ).value
                        ) || 0,

                    required_yarn_qty:
                        yarnRequirementsTotal(yarn_requirements),

                    notes:
                        document.getElementById(
                            'f-notes'
                        ).value.trim(),

                    sizes,

                    accessories,

                    department_deadlines,

                    outside_purpose_deadlines,

                };

                const method = existing
                    ? 'PUT'
                    : 'POST';

                const path = existing
                    ? '/orders/' + existing.id
                    : '/orders';

                const savedOrder = await api(path, {
                    method,
                    body: payload,
                });

                const savedOrderId = existing?.id || savedOrder?.id || savedOrder?.order_id || 0;

                if (savedOrderId) {
                    await saveOrderYarnRequirements(savedOrderId, yarn_requirements);
                }

                document.getElementById(
                    'app-form-notice'
                ).innerHTML = notice(
                    'Order saved successfully.'
                );

                setTimeout(() => {

                    renderOrders();

                }, 1000);

            } catch (err) {

                document.getElementById(
                    'app-form-notice'
                ).innerHTML = notice(
                    err.message,
                    'error'
                );

                btn.disabled = false;

                btn.textContent = 'Save Order';

            }

        });

}

function field(
    label,
    id,
    value = '',
    type = 'text'
) {

    return `
        <div class="app-field">

            <label>${label}</label>

            <input
                id="${id}"
                type="${type}"
                value="${value}">

        </div>
    `;
}

function sizeRow(idx, existing = null) {

    return `
        <div class="app-size-row">

            <input
                class="app-size-id"
                type="hidden"
                value="${existing?.id || ''}">

            <div class="app-field">

                <label>Size Name</label>

                <input
                    class="app-size-label"
                    type="text"
                    value="${existing?.size_label || ''}">

            </div>

            <div class="app-field">

                <label>Required Qty</label>

                <input
                    class="app-size-qty"
                    type="number"
                    min="0"
                    value="${existing?.required_qty || ''}">

            </div>

            <button
                type="button"
                class="app-remove-size">
                Remove
            </button>

        </div>
    `;
}

function accessoryRow(idx, existing = null) {

    return `
        <div class="app-accessory-row"
             style="
                display:grid;
                grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
                gap:14px;
                align-items:end;
                padding:18px;
                border:1px solid #fed7aa;
                border-radius:18px;
                background:linear-gradient(180deg,#fff7ed 0%,#ffffff 100%);
             ">

            <input
                class="app-accessory-id"
                type="hidden"
                value="${existing?.id || ''}">

            <div class="app-field" style="margin-bottom:0">

                <label>Accessory Name</label>

                <input
                    class="app-accessory-name"
                    type="text"
                    value="${existing?.accessory_name || ''}">

            </div>

            <div class="app-field" style="margin-bottom:0">

                <label>Required Quantity</label>

                <input
                    class="app-accessory-qty"
                    type="number"
                    min="0"
                    value="${existing?.required_qty || ''}">

            </div>

            <div class="app-field" style="margin-bottom:0">

                <label>Deadline</label>

                <input
                    class="app-accessory-deadline"
                    type="date"
                    value="${existing?.deadline_date || ''}">

            </div>

            <button
                type="button"
                class="app-remove-accessory"
                style="
                    height:48px;
                    padding:0 18px;
                    border:1px solid #fecaca;
                    background:#fff1f2;
                    color:#b91c1c;
                    border-radius:14px;
                    font-weight:700;
                    cursor:pointer;
                ">
                Remove
            </button>

        </div>
    `;
}

document.addEventListener('click', event => {

    if (event.target.classList.contains('app-status-toggle-btn')) {
        openStatusChooser(event.target.dataset.orderId);
        return;
    }

    if (event.target.classList.contains('app-review-order-btn')) {
        openReviewOrderModal(event.target.dataset.id);
    }

});

renderOrders();

</script>

<?php get_footer(); ?>
