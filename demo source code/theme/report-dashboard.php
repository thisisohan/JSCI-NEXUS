<?php
/**
 * Template Name: App Report Dashboard
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( ! is_user_logged_in() ) {
    wp_login_form();
    get_footer();
    return;
}

$default_date_to = current_time( 'Y-m-d' );
$default_date_from = ( new DateTimeImmutable( $default_date_to, wp_timezone() ) )
    ->modify( '-30 days' )
    ->format( 'Y-m-d' );
$single_report_url = app_nexus_get_page_url_by_template( 'single-report.php' );
$production_performance_url = add_query_arg( 'app_report', 'production-performance', $single_report_url );
$department_overall_status_url = add_query_arg( 'app_report', 'department-overall-status', $single_report_url );
$department_target_status_url = add_query_arg( 'app_report', 'department-target-status', $single_report_url );
$external_activities_url = add_query_arg( 'app_report', 'external-activities', $single_report_url );
$yarn_outside_knitting_url = add_query_arg( 'app_report', 'yarn-outside-knitting', $single_report_url );
$yarn_used_knitting_url = add_query_arg( 'app_report', 'yarn-used-knitting', $single_report_url );
$yarn_stock_history_url = add_query_arg( 'app_report', 'yarn-stock-history', $single_report_url );
$can_view_production_performance_report = app_nexus_user_can_view_frontend_report( 'production-performance' );
$can_view_department_overall_status_report = app_nexus_user_can_view_frontend_report( 'department-overall-status' );
$access_manager_class = '\Snivertech\Sohan\App\Access_Manager';
$can_view_factory_overall_production_performance_card = class_exists( $access_manager_class )
    && $access_manager_class::user_can_access_report_card( get_current_user_id(), 'factory_overall_production_performance' );
$can_view_progress_status_card = class_exists( $access_manager_class )
    && $access_manager_class::user_can_access_report_card( get_current_user_id(), 'progress_status' );
$can_view_stock_status_card = class_exists( $access_manager_class )
    && $access_manager_class::user_can_access_report_card( get_current_user_id(), 'stock_status' );
$can_view_external_activities_card = class_exists( $access_manager_class )
    && $access_manager_class::user_can_access_report_card( get_current_user_id(), 'external_activities' );
$can_view_external_activities_report = app_nexus_user_can_view_frontend_report( 'external-activities' );
$can_view_yarn_outside_knitting_report = app_nexus_user_can_view_frontend_report( 'yarn-outside-knitting' )
    || (
        class_exists( $access_manager_class )
        && $access_manager_class::user_can_manage_yarn_action( get_current_user_id(), 'view_outside_job_detail' )
    );
$can_view_yarn_used_knitting_report = app_nexus_user_can_view_frontend_report( 'yarn-used-knitting' )
    || (
        class_exists( $access_manager_class )
        && $access_manager_class::user_can_manage_yarn_action( get_current_user_id(), 'view_order_wise_used_yarn_history' )
    );
$can_view_yarn_stock_history_report = app_nexus_user_can_view_frontend_report( 'yarn-stock-history' )
    || (
        class_exists( $access_manager_class )
        && $access_manager_class::user_can_manage_yarn_action( get_current_user_id(), 'view_single_yarn_use_history' )
    );
$can_view_target_status_card = class_exists( $access_manager_class )
    && (
        $access_manager_class::user_can_access_report_card( get_current_user_id(), 'target_status' )
        || $access_manager_class::user_can_access_any_department_target_status_report( get_current_user_id() )
    );
$can_view_accessories_stock_card = class_exists( $access_manager_class )
    && $access_manager_class::user_can_access_report_card( get_current_user_id(), 'accessories_stock' );
$can_view_factory_overall_statistics = class_exists( $access_manager_class )
    && $access_manager_class::user_can_access_report_card( get_current_user_id(), 'factory_overall_statistics' );
$current_report_user = wp_get_current_user();
$current_report_user_name = trim( (string) $current_report_user->display_name );
$current_report_user_designation = trim( (string) get_user_meta( (int) $current_report_user->ID, 'app_nexus_by_sohan_designation', true ) );

$summary_cards = [
    [
        'key'   => 'total_orders',
        'title' => 'Total Orders',
        'value' => '--',
        'meta'  => 'All time',
        'accent' => 'blue',
    ],
    [
        'key'   => 'total_quantity',
        'title' => 'Total Quantity (Pcs)',
        'value' => '--',
        'meta'  => 'All orders',
        'accent' => 'green',
    ],
    [
        'key'   => 'produced_quantity',
        'title' => 'Produced (Pcs)',
        'value' => '--',
        'meta'  => 'Summary frame',
        'accent' => 'sky',
    ],
    [
        'key'   => 'in_progress_quantity',
        'title' => 'In Progress (Pcs)',
        'value' => '--',
        'meta'  => 'Summary frame',
        'accent' => 'amber',
    ],
    [
        'key'   => 'shipped_quantity',
        'title' => 'Shipped (Pcs)',
        'value' => '--',
        'meta'  => 'Summary frame',
        'accent' => 'violet',
    ],
    [
        'key'   => 'on_time_delivery',
        'title' => 'On Time Delivery',
        'value' => '--',
        'meta'  => 'Summary frame',
        'accent' => 'emerald',
    ],
];
?>
<style>
.app-report-shell {font-family: Arial,Helvetica,sans-serif;}
.app-report-banner{display:flex;align-items:center;justify-content:space-between;gap:24px;padding:22px 24px 19px 24px;background:#19bac4}
.app-report-banner h1{margin:0;color:#fff;font-size:30px;letter-spacing:.45em}
.app-report-banner__user{display:grid;gap:3px;text-align:right;color:#fff}
.app-report-banner__user strong{font-size:14px;line-height:1.2}
.app-report-banner__user span{font-size:11px;font-weight:700;line-height:1.2;color:rgba(255,255,255,.8)}
.app-report-filters {padding: 16px;background: #fff;border: 1px solid #f1f1f1;border-top: 0;}
.app-report-filter-grid{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:14px;align-items:end}
.app-report-filter-grid label{display:grid;gap:8px}
.app-report-filter-grid span{font-size:12px;font-weight:800;color:#475569}
.app-report-filter-grid select,.app-report-filter-grid input{height:44px;border:1px solid #d8e2ea;border-radius:10px;padding:0 12px;background:#fff}
.app-report-date-range {display: grid;grid-template-columns: 1fr 1fr 1fr;gap: 8px;align-items: center;}
.app-report-filter-actions{display:flex;gap:10px;flex-wrap:wrap}
.app-report-filter-actions button{height:44px;padding:0 18px;border:0;border-radius:10px;background:#1369dd;color:#fff;font-weight:700;cursor:pointer}
.app-report-filter-actions .is-secondary{background:#fff;color:#334155;border:1px solid #d8e2ea}
.app-report-stats {justify-content: space-between;display: flex;gap: 10px;padding: 18px 0 0px 0;flex-direction: row;flex-wrap: wrap;}
.app-report-stat-card {display: flex;gap: 11px;align-items: center;padding: 10px 18px 10px 12px;border-radius: 10px;background: #fff;border: 1px solid #f1f1f1;}
.app-report-stat-card__icon {width: 40px;height: 40px;border-radius: 50%;position: relative;}
.app-report-stat-card__icon:before {font-family: 'FontAwesome';position: absolute;left: 50%;top: 50%;color: #fff;font-size: 16px;transform: translate(-50%, -50%);}
.app-report-stat-card__icon.is-blue{background:#1d7ef0}
.app-report-stat-card__icon.is-blue:before {
    content: '\f46d';
}
.app-report-stat-card__icon.is-green{background:#0ea64b}
.app-report-stat-card__icon.is-green:before {
    content: '\e695';
}
.app-report-stat-card__icon.is-sky{background:#2486ff}
.app-report-stat-card__icon.is-sky:before {
    content: '\f085';
}
.app-report-stat-card__icon.is-amber{background:#f59e0b}
.app-report-stat-card__icon.is-amber:before {
    content: '\f254';
}
.app-report-stat-card__icon.is-violet{background:#7c3aed}
.app-report-stat-card__icon.is-violet:before {
    content: '\f48b';
}
.app-report-stat-card__icon.is-emerald{background:#16a34a}
.app-report-stat-card__icon.is-emerald:before {
    content: '\f058';
}
.app-report-stat-card p{margin:0;color:#334155;font-size:12px;font-weight:700}
.app-report-stat-card h2{margin:4px 0;font-size:18px;line-height:1;color:#0f172a}
.app-report-stat-card span{color:#64748b;font-size:12px}
.app-order-selector-panel {
    margin: 0px 0 5px;
    padding: 5px 10px 16px 10px;
    background: linear-gradient(0deg, #ffffff 0%, #19bac4 100%);
}
.app-order-selector {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 16px;
}
.app-order-selector__mark{width:42px;height:42px;border-radius:50%;background:#19bac4;position:relative;flex:0 0 auto}
.app-order-selector__mark:before{content:'\f1b3';font-family:'FontAwesome';position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);color:#fff;font-size:17px}
.app-order-selector__body{display:grid;grid-template-columns:150px minmax(0,1fr);gap:12px;align-items:center;width:100%}
.app-order-selector__label{color:#0f766e;font-size:12px;font-weight:900;text-transform:uppercase;line-height:1.25}
.app-order-selector select{width:100%;height:46px;border:1px solid #99dfd7;border-radius:8px;background:#fff;color:#0f172a;font-size:14px;font-weight:800;padding:0 14px;box-shadow:inset 0 1px 0 rgba(255,255,255,.85)}
.app-order-summary {
    display: grid;
    grid-template-columns: minmax(150px,.75fr) minmax(150px,.75fr) minmax(170px,.85fr) minmax(280px,1.65fr);
    align-items: stretch;
}
.app-order-summary__metric {
    display: grid;
    align-content: center;
    gap: 5px;
    min-width: 0;
    padding: 14px 16px;
}
.app-order-summary__metric:last-child{border-right:0}
.app-order-summary__label{color:#64748b;font-size:10px;font-weight:900;text-transform:uppercase;line-height:1.2}
.app-order-summary__value{color:#0f172a;font-size:17px;font-weight:900;line-height:1.2}
.app-order-summary__countdown{color:#0f766e}
.app-order-summary__countdown.is-time-up{color:#b91c1c}
.app-order-summary__countdown.is-urgent{color:#c2410c}
.app-order-summary__progress{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;align-items:center}
.app-order-summary__progress-track{height:12px;border-radius:999px;background:#e2e8f0;box-shadow:inset 0 0 0 1px rgba(148,163,184,.22);overflow:hidden}
.app-order-summary__progress-bar{display:block;height:100%;width:0;border-radius:999px;background:linear-gradient(90deg,#19bac4,#16a34a);transition:width .28s ease}
.app-order-summary__progress-value{min-width:58px;color:#0f766e;font-size:16px;font-weight:900;text-align:right;white-space:nowrap}
.app-report-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(min(100%,500px),1fr));
    grid-auto-rows: 8px;
    grid-auto-flow: dense;
    row-gap: 14px;
    column-gap: 22px;
    padding: 4px 0 0 0;
    align-items: start;
}
.app-report-card {padding: 17px;border-radius: 10px;overflow: hidden;min-width: 500px !important;/* border: 1px solid #00000000; */background: #d8fdff3b;/* box-shadow: 0 0 10px -9px; */}
.app-report-card--performance{grid-column:1 / -1}
.app-report-card__head {display: flex;gap: 14px;margin-bottom: 12px;flex-direction: row;justify-content: space-between;align-items: center;align-content: center;flex-wrap: wrap;}



.app-report-card__button {font-size: 11px;font-weight: 800;letter-spacing: .12em;text-transform: uppercase;color: #475569;line-height: 1.55;background: none;text-align: right;text-decoration: underline;text-underline-offset: 2px;float: right;padding: 15px 0 0px 0;}



.app-report-card h2 {margin: 0;font-size: 15px;color: #19bac4;text-align: center;text-transform: uppercase;letter-spacing: .10em;}
.app-stock-card-title{display:grid;gap:5px}
.app-stock-card-title h2{text-align:left}
.app-stock-card-title__meta{margin:0;color:#64748b;font-size:12px;font-weight:800;line-height:1.35}
.app-stock-card-title__meta strong{color:#0f172a}
.app-line-chart{position:relative;height:230px;padding:12px 6px 4px}
.app-line-chart svg{width:100%;height:100%;display:block;overflow:visible}
.app-line-chart__tooltip{position:absolute;z-index:5;min-width:145px;padding:10px 12px;border-radius:12px;background:#0f172a85;color:#fff;box-shadow:0 16px 36px rgba(15,23,42,.24);font-size:12px;line-height:1.4;pointer-events:none;opacity:0;transform:translate(-50%,calc(-100% - 7px));transition:opacity .12s ease}
.app-line-chart__tooltip:after{content:'';position:absolute;left:50%;bottom:-7px;width:0;height:0;border-left:7px solid transparent;border-right:7px solid transparent;border-top:7px solid #0f172a85;transform:translateX(-50%)}
.app-line-chart__tooltip strong{display:block;font-size:16px}
.app-line-chart__tooltip span{color:#a7f3d0;text-transform:uppercase;letter-spacing:.08em;font-size:10px;font-weight:800}
.app-report-empty{margin:18px 14px 0;padding:18px 20px;border-radius:16px;background:#fff7ed;color:#9a3412;border:1px solid #fdba74}
.app-report-table-wrap{width:100%;overflow-x:auto}
.app-report-table{margin-bottom: 0;width:100%;table-layout:auto;border-collapse:separate;border-spacing:0;font-size:13px}
.app-report-table th {width: 1%;max-width: 65px;padding: 11px 8px;background: #19c49d;color: #ffffff;text-align: left;font-size: 11px;text-transform: uppercase;border: none;white-space: normal;overflow-wrap: anywhere;word-break: normal;}
.app-report-table td {width: 1%;max-width: 65px;padding: 12px 8px;color: #334155;vertical-align: middle;white-space: normal;overflow-wrap: anywhere;word-break: normal;font-size: 12px;border: none;border-bottom: 1px solid #f3f3f3;}
.app-report-table tbody tr:last-child td{border-bottom:0}
.app-report-status{display:inline-flex;align-items:center;min-height:28px;padding:0 10px;border-radius:999px;background:#e0f2fe;color:#075985;font-weight:800;font-size:11px}
.app-report-status.is-delayed,.app-report-status.is-delayed-complete{background:#fee2e2;color:#991b1b}
.app-report-status.is-completed{background:#dcfce7;color:#166534}
.app-report-status.is-in-queue{background:#fef3c7;color:#92400e}#
.app-report-status.is-on-progress{background:#dbeafe;color:#1d4ed8}
.app-report-progress{display:flex;align-items:center;gap:10px;min-width:auto;}
.app-report-progress__track{height:10px;flex:1;border-radius:999px;background:#e2e8f0;overflow:hidden}
.app-report-progress__bar{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#0ea5e9,#16a34a);width:0}
.app-target-fillup-progress{display:inline-flex;align-items:center;justify-content:center;min-width:64px;min-height:30px;padding:0 10px;border-radius:999px;background:#f8fafc;color:#0f172a;font-weight:900;letter-spacing:.02em}
.app-report-overall{padding:14px 2px 2px}
.app-report-overall__item + .app-report-overall__item{margin-top:12px}
.app-report-overall__text{margin:0 0 10px;font-size:13px;font-weight:700;color:#0f172a}
.app-report-overall__bar{height:6px;border-radius:999px;background:#e5e7eb;overflow:hidden}
.app-report-overall__bar span{display:block;height:100%;border-radius:999px;background:#19c49d;width:0}
.app-stock-sample-status {display: flex;gap: 10px;margin: 0 0 16px;padding: 9px 0;border-top: 1px solid #d7f3ef;background:#ffffff;border-bottom: 1px solid #d7f3ef;}
.app-stock-sample-status__item{flex:1;min-width:0;display:flex;align-items:center;justify-content:space-between;gap:8px;padding:9px 10px;border-radius:8px;background:#fff;border:1px solid #e6f4f1;box-shadow:0 6px 18px rgba(15,23,42,.04)}
button.app-stock-sample-status__item{width:100%;font:inherit;text-align:left;cursor:pointer;transition:border-color .15s ease,background-color .15s ease,transform .15s ease}
button.app-stock-sample-status__item:hover,button.app-stock-sample-status__item:focus-visible{border-color:#19bac4;background:#f4fffd;outline:0;transform:translateY(-1px)}
.app-stock-sample-status__label{min-width:0;color:#475569;font-size:10px;font-weight:900;text-transform:uppercase;line-height:1.25}
.app-stock-sample-status__badge{display:inline-flex;align-items:center;justify-content:center;min-width:66px;min-height:24px;padding:0 9px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:10px;font-weight:900;white-space:nowrap}
.app-stock-sample-status .app-stock-sample-status__item:nth-child(1) span:nth-child(2){background:#01c3c51a;color:#01C3C5}
.app-stock-sample-status .app-stock-sample-status__item:nth-child(2) span:nth-child(2){background:#c69c011a;color:#C69C01}
.app-stock-sample-status .app-stock-sample-status__item:nth-child(3) span:nth-child(2){background:#8301c51a;color:#8301C5}
.app-stock-sample-status__badge.is-empty{background:#f1f5f9;color:#94a3b8}
.app-stock-status{display:grid;grid-template-columns:190px 1fr;gap:18px;align-items:center}
.app-progress-status{display:grid;grid-template-columns:190px minmax(0,1fr);gap:18px;align-items:stretch}
.app-progress-sample-status{flex-direction:column;gap:8px;margin:0;padding:10px;border:1px solid #d7f3ef;border-radius:8px;background:linear-gradient(180deg,#f8fffe 0%,#fff 100%)}
.app-progress-sample-status .app-stock-sample-status__item{width:100%;flex:0 0 auto;min-height:48px;border-color:#dcefeb;box-shadow:none}
.app-progress-list{display:grid;align-content:start;gap:8px;margin:0;padding:0;list-style:none}
.app-progress-list li{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:10px;align-items:center;min-height:44px;padding:7px 10px;border:1px solid #e3efec;border-radius:8px;background:#fff;color:#0f172a;font-size:13px;font-weight:800}
.app-progress-list__name{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.app-progress-list__value{color:#1e293b;font-weight:900;white-space:nowrap}
.app-progress-list__main{display:grid;gap:5px;min-width:0}
.app-progress-list__bar{position:relative;height:7px;border-radius:999px;background:#e5e7eb;overflow:hidden}
.app-progress-list__bar span{position:absolute;inset:0 auto 0 0;height:100%;width:0;border-radius:999px;background:#19BAC4}
.app-progress-list__bar span.app-progress-list__bar-overfill{z-index:2;background:#F59E0B}
.app-external-activities-list{display:grid;gap:14px}
.app-external-purpose-section{--external-accent:#0f8f91;--external-border:#b9e3df;--external-soft:#eaf9f6;--external-body:#fbfffe;border:1px solid var(--external-border);border-radius:8px;background:var(--external-body);overflow:hidden}
.app-external-purpose-section.is-embroidery{--external-accent:#0f8f91;--external-border:#b9e3df;--external-soft:#e6f8f5;--external-body:#fbfffe}
.app-external-purpose-section.is-dyeing{--external-accent:#7e22ce;--external-border:#dfc5f3;--external-soft:#f5ecfc;--external-body:#fefbff}
.app-external-purpose-section.is-subcontract{--external-accent:#c2410c;--external-border:#f2c9ad;--external-soft:#fff1e8;--external-body:#fffdfb}
.app-external-purpose-section.is-all-over-print{--external-accent:#1d4ed8;--external-border:#bfd1f6;--external-soft:#eaf1ff;--external-body:#fbfcff}
.app-external-purpose-section__head{display:grid;gap:12px;padding:13px 14px;border-bottom:1px solid var(--external-border);background:var(--external-soft)}
.app-external-purpose-section__title{display:flex;align-items:center;justify-content:space-between;gap:14px}
.app-external-purpose-section__title-copy{display:grid;gap:2px;min-width:0}
.app-external-purpose-section__actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap}
.app-external-purpose-section__eyebrow{color:var(--external-accent);font-size:9px;font-weight:900;text-transform:uppercase}
.app-external-purpose-section__title h3{margin:0;color:#0f172a;font-size:16px;font-weight:900;line-height:1.25}
.app-external-purpose-section__report-footer{display:flex;justify-content:flex-end;padding:0 14px 12px;background:var(--external-body)}
.app-external-purpose-section__report-link{float:none;color:var(--external-accent);white-space:nowrap}
.app-external-purpose-section__report-link:hover,.app-external-purpose-section__report-link:focus-visible{color:var(--external-accent);opacity:.78;outline:0}
.app-external-purpose-section__deadline{display:grid;justify-items:end;gap:2px;min-width:112px;padding:6px 9px;border:1px solid var(--external-border);border-radius:6px;background:#fff;text-align:right}
.app-external-purpose-section__deadline strong{color:#0f172a;font-size:10px;font-weight:900}
.app-external-purpose-countdown{display:inline-flex;align-items:center;justify-content:center;min-height:20px;padding:0 7px;border-radius:4px;background:#f1f5f9;color:#64748b;font-size:10px;font-weight:900;white-space:nowrap}
.app-external-purpose-countdown.is-time_up{background:#fee2e2;color:#b91c1c}
.app-external-purpose-countdown.is-critical{background:#ffedd5;color:#c2410c}
.app-external-purpose-countdown.is-urgent{background:#fef3c7;color:#b45309}
.app-external-purpose-countdown.is-warning{background:#fef9c3;color:#a16207}
.app-external-purpose-countdown.is-on-track{background:#dcfce7;color:#15803d}
.app-external-purpose-section__summary{display:grid;grid-template-columns:auto minmax(0,1fr);gap:10px;align-items:center}
.app-external-purpose-section__summary-label{color:var(--external-accent);font-size:9px;font-weight:900;text-transform:uppercase;white-space:nowrap}
.app-external-purpose-section__totals{display:grid;grid-template-columns:repeat(auto-fit,minmax(390px,1fr));gap:7px}
.app-external-purpose-section__summary-empty{padding:8px 10px;border:1px dashed var(--external-border);border-radius:6px;background:rgba(255,255,255,.72);color:#64748b;font-size:11px;font-weight:800}
.app-external-purpose-section__organizations{display:grid;padding:4px 10px 8px;background:var(--external-body)}
.app-external-purpose-section__organizations-empty{padding:12px 4px 7px;color:#64748b;font-size:11px;font-weight:700}
.app-external-activity {display: grid;grid-template-columns: minmax(97px,.65fr) minmax(390px,1.6fr);gap: 12px;align-items: center;padding: 9px 4px;border-bottom: 1px solid #edf3f2;background: #fff;color: inherit;text-decoration: none;transition: background-color .18s ease;}
.app-external-activity:last-child{border-bottom:0}
.app-external-activity:hover,.app-external-activity:focus-visible{background:var(--external-soft);outline:0}
.app-external-activity__head{min-width:0}
.app-external-activity__identity{min-width:0}
.app-external-activity__name{min-width:0;color:#0f172a;font-size:13px;font-weight:900;line-height:1.3;overflow-wrap:anywhere}
.app-external-activity__totals{display:grid;grid-template-columns:repeat(auto-fit,minmax(390px,1fr));gap:6px}
.app-external-total{display:grid;grid-template-columns:48px repeat(var(--external-total-metrics,5),minmax(54px,1fr));gap:7px;align-items:center;padding-top:7px;border-top:1px solid #edf4f3}
.app-external-total.is-purpose-total{padding:7px;border:1px solid var(--external-border);border-radius:6px;background:#fff}
.app-external-total.is-organization-total{position:relative;grid-template-columns:repeat(var(--external-total-metrics,5),minmax(54px,1fr));gap:5px;border-top:0}
.app-external-total__unit{display:inline-flex;align-items:center;justify-content:center;min-height:26px;border-radius:6px;background:#0f766e;color:#fff;font-size:10px;font-weight:900}
.app-external-purpose-section .app-external-total.is-purpose-total .app-external-total__unit{background:var(--external-accent)}
.app-external-total.is-organization-total .app-external-total__unit {position: absolute;top: 4px;right: -2px;width: auto;min-height: 14px;padding: 2px 5px;border: 1px solid var(--external-border);border-radius: 3px;background: var(--external-soft);color: var(--external-accent);font-size: 9px;font-weight: 900;line-height: 1;}
.app-external-total__metric{display:grid;gap:2px;min-width:0}
.app-external-total__metric span{color:#64748b;font-size:9px;font-weight:900;text-transform:uppercase;line-height:1.1}
.app-external-total__metric strong{color:#0f172a;font-size:12px;font-weight:900;line-height:1.2;white-space:nowrap}
.app-external-total__percentage{margin-left:2px;color:#474747;font-size:10px;font-weight:700}
.app-external-total.is-purpose-total .app-external-total__metric{padding-left:7px;border-left:1px solid #e3efed}
.app-external-total.is-organization-total .app-external-total__metric{display:grid;align-content:center;gap:2px;min-height:34px;padding:4px 7px;border-radius:5px;background:#f8fafc}
.app-external-total.is-organization-total .app-external-total__metric span{font-size:9px}
.app-external-total.is-organization-total .app-external-total__metric strong{font-size:12px}
.app-external-total__metric.is-due strong{color:#b45309}
.app-external-total__metric.is-clear strong{color:#15803d}
.app-external-total__metric.is-loss strong{color:#b91c1c}
.app-external-total__metric.is-gain strong{color:#047857}
.app-report-card--yarn {
    grid-column: 1 / -1;
    padding: 18px;
    border: 1px solid #cbd5e1;
    box-shadow: 0 8px 22px rgba(15,23,42,.06);
    background-color: #fdfdfc;

    background-image:
        repeating-linear-gradient(
            45deg,
            rgba(90, 90, 90, 0.045) 0px,
            rgba(90, 90, 90, 0.045) 1px,
            transparent 1px,
            transparent 5px
        ),
        repeating-linear-gradient(
            -45deg,
            rgba(120, 120, 120, 0.028) 0px,
            rgba(120, 120, 120, 0.028) 1px,
            transparent 1px,
            transparent 5px
        ),
        radial-gradient(
            circle at 2px 2px,
            rgba(90, 90, 90, 0.035) 1px,
            transparent 1.5px
        );

    background-size:
        auto,
        auto,
        6px 6px;
}
.app-report-card--yarn .app-report-card__head{margin:0 0 14px;padding:0 0 12px;border-bottom:1px solid #dbe4ef}
.app-report-card--yarn .app-stock-card-title h2{color:#0f766e;text-align:left}
.app-report-card--yarn .app-stock-card-title__meta{color:#64748b}
.app-report-card--yarn .app-report-card__footer{display:flex;justify-content:flex-end;gap:10px;margin-top:14px;padding:12px 0 0;border-top:1px solid #dbe4ef}
.app-yarn-report-footer-metric{display:grid;gap:3px;min-width:170px;padding:10px 12px;border:1px solid #dbeeee;border-radius:8px;background:#fff}
.app-yarn-report-footer-metric strong{color:#0f172a;font-size:17px;font-weight:900;line-height:1.15;white-space:nowrap}
.app-yarn-report-footer-metric span{color:#64748b;font-size:9px;font-weight:900;text-transform:uppercase;line-height:1.2}
.app-yarn-report-footer-metric.is-made{border-color:#99f6e4;background:#ecfdf5;position: relative;}
.app-yarn-report-footer-metric.is-made strong{color:#0f766e}
.app-yarn-report-footer-label{display:inline-flex;align-items:center;gap:5px;position:relative;width:max-content;max-width:100%}
.app-yarn-report-info {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #01c4c6;
    color: #ffffff !important;
    font-size: 10px !important;
    font-weight: 600 !important;
    line-height: 1 !important;
    cursor: help;
    text-transform: none !important;
    position: absolute;
    right: 3px;
    top: 3px;
}
.app-yarn-report-info::after{content:attr(data-tip);position:absolute;right:0;bottom:calc(100% + 8px);z-index:20;width:240px;max-width:70vw;padding:9px 10px;border-radius:7px;background:#0f172a;color:#fff;font-size:11px;font-weight:800;line-height:1.35;text-transform:none;letter-spacing:0;box-shadow:0 12px 24px rgba(15,23,42,.2);opacity:0;pointer-events:none;transform:translateY(4px);transition:opacity .14s ease,transform .14s ease}
.app-yarn-report-info:hover::after,.app-yarn-report-info:focus::after{opacity:1;transform:translateY(0)}
.app-yarn-report{display:grid;gap:14px}
.app-yarn-stock-strip{display:flex;gap:10px;overflow-x:auto;padding:10px;border:1px solid #cfeeea;border-radius:8px;background:#fff}
.app-yarn-report-selected-order{display:grid;gap:9px;padding:9px 12px;border:1px solid #dbe4ef;border-radius:8px;background:#f8fafc;color:#0f172a;font-size:12px;font-weight:900}
.app-yarn-report-selected-order__main{display:flex;align-items:center;justify-content:space-between;gap:12px;min-width:0}
.app-yarn-report-selected-order span{color:#64748b;font-size:10px;text-transform:uppercase;letter-spacing:.06em}
.app-yarn-report-selected-order strong{min-width:0;text-align:right;overflow-wrap:anywhere}
.app-yarn-report-required-chips{display:flex;flex-wrap:wrap;gap:6px;padding-top:2px}
.app-yarn-report-required-chip{display:inline-flex;align-items:center;gap:6px;min-height:26px;padding:0 9px;border:1px solid #fed7aa;border-radius:999px;background:#fff7ed;color:#9a3412;font-size:11px;font-weight:900}
.app-yarn-report-required-chip span{max-width:150px;color:#0f172a;font-size:11px;letter-spacing:0;text-transform:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.app-yarn-report-required-chip strong{color:#9a3412;font-size:11px;white-space:nowrap;text-align:left}
.app-yarn-stock-pill{flex:0 0 154px;display:grid;gap:5px;padding:10px 12px;border:1px solid #dbeeee;border-radius:7px;background:linear-gradient(180deg,#ffffff 0%,#f4fffd 100%)}
a.app-yarn-stock-pill{color:inherit;text-decoration:none;cursor:pointer;transition:border-color .15s ease,transform .15s ease,box-shadow .15s ease}
a.app-yarn-stock-pill:hover,a.app-yarn-stock-pill:focus-visible{border-color:#0f766e;box-shadow:0 8px 18px rgba(15,118,110,.12);outline:0;transform:translateY(-1px)}
.app-yarn-stock-pill strong{min-width:0;color:#0f172a;font-size:12px;font-weight:900;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.app-yarn-stock-pill span{color:#0f766e;font-size:16px;font-weight:900;line-height:1}
.app-yarn-stock-pill.is-low span{color:#ca8a04}
.app-yarn-stock-pill.is-critical span{color:#dc2626}
.app-yarn-stock-pill small{color:#64748b;font-size:9px;font-weight:900;text-transform:uppercase}
.app-yarn-report-body{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.3fr);gap:14px;align-items:start}
.app-yarn-report-panel{display:grid;gap:10px;min-width:0;border:1px solid #dbeeee;border-radius:8px;background:#fff;overflow:hidden}
.app-yarn-report-panel__head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-bottom:1px solid #dbeeee;background:#ecfeff}
.app-yarn-report-panel__head h3{margin:0;color:#0f172a;font-size:14px;font-weight:900;text-transform:uppercase;letter-spacing:.06em}
.app-yarn-report-panel__head span{color:#0f766e;font-size:11px;font-weight:900}
.app-yarn-report-panel-left .app-yarn-report-panel__head {
    background: #ffcfcf;
}
.app-yarn-report-panel-left {
    background: linear-gradient(181deg, #ffd9d9 0%, #fff0f3 50%, #ffffff 100%);
    border: 2px solid #ffcfcf;
}
.app-yarn-report-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:8px;padding:0 12px}
.app-yarn-report-summary div{display:grid;gap:3px;padding:10px;border-radius:7px;background:#f8fafc;border:1px solid #edf2f7}
.app-yarn-report-summary strong{color:#0f172a;font-size:17px;font-weight:900}
.app-yarn-report-summary span{color:#64748b;font-size:9px;font-weight:900;text-transform:uppercase}
.app-yarn-use-list,.app-outside-knitting-list{display:grid;gap:8px;padding:0 12px 12px}
.app-yarn-report-subhead{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:2px 12px 0;padding:7px 10px;border-radius:6px;background:#fff;color:#0f172a;font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:.06em}
.app-yarn-report-subhead span{color:#64748b;font-size:10px;font-weight:900;text-transform:none;letter-spacing:0}
.app-yarn-use-row {
    display: grid;
    grid-template-columns: minmax(0,1fr) auto;
    gap: 10px;
    align-items: center;
    padding: 9px 10px;
    border: 1px solid #e7f0ef;
    border-radius: 7px;
    background: #fffbfb;
}
.app-yarn-use-row.is-required{background:#fff7ed;border-color:#fed7aa}
.app-yarn-use-row.is-actual{background:#f8fafc;border-color:#dbe4ef}
.app-yarn-use-row__name{min-width:0;color:#0f172a;font-size:13px;font-weight:900;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.app-yarn-use-row__metric{display:grid;gap:2px;text-align:right}
.app-yarn-use-row__metric strong{color:#0f172a;font-size:12px;font-weight:900;white-space:nowrap}
.app-yarn-use-row__metric span{color:#64748b;font-size:9px;font-weight:900;text-transform:uppercase;white-space:nowrap}
.app-outside-knitting-job{--yarn-job-accent:#2563eb;display:grid;gap:10px;border:1px solid #cfe0ff;border-radius:8px;background:#fbfdff;overflow:hidden}
a.app-outside-knitting-job{color:inherit;text-decoration:none;transition:transform .16s ease,box-shadow .16s ease,border-color .16s ease}
a.app-outside-knitting-job:hover,a.app-outside-knitting-job:focus-visible{transform:translateY(-1px);border-color:#93c5fd;box-shadow:0 10px 20px rgba(37,99,235,.12);outline:0}
.app-outside-knitting-job:nth-child(2n){--yarn-job-accent:#7e22ce;border-color:#dfc5f3;background:#fefbff}
.app-outside-knitting-job__head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:11px 12px;background:#eef4ff;border-bottom:1px solid #dbe7ff}
.app-outside-knitting-job:nth-child(2n) .app-outside-knitting-job__head{background:#f5ecfc;border-bottom-color:#dfc5f3}
.app-outside-knitting-job__title{display:grid;gap:2px;min-width:0}
.app-outside-knitting-job__title strong{color:#0f172a;font-size:14px;font-weight:900;line-height:1.25}
.app-outside-knitting-job__title span{color:var(--yarn-job-accent);font-size:10px;font-weight:900;text-transform:uppercase}
.app-outside-knitting-job__status{display:inline-flex;align-items:center;justify-content:center;min-height:24px;padding:0 8px;border-radius:999px;background:#fff;color:var(--yarn-job-accent);font-size:10px;font-weight:900;text-transform:uppercase;white-space:nowrap}
.app-outside-knitting-yarns{display:flex;gap:7px;flex-wrap:wrap;padding:0 12px}
.app-outside-knitting-yarn{display:inline-flex;gap:6px;align-items:center;min-height:26px;padding:0 9px;border-radius:999px;background:#fff7ed;color:#9a3412;font-size:11px;font-weight:900}
.app-outside-knitting-yarn span{color:#0f172a}
.app-outside-knitting-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:7px;padding:0 12px 12px}
.app-outside-knitting-metrics div{display:grid;gap:2px;min-width:0;padding:8px;border-radius:6px;background:#fff;border:1px solid #edf2f7}
.app-outside-knitting-metrics strong{color:#0f172a;font-size:12px;font-weight:900;white-space:nowrap}
.app-outside-knitting-metrics span{color:#64748b;font-size:9px;font-weight:900;text-transform:uppercase;line-height:1.15}
.app-outside-knitting-total{--yarn-job-accent:#0f766e;border:2px solid #0f766e;background:linear-gradient(180deg,#ecfdf5 0%,#ffffff 100%);box-shadow:0 10px 24px rgba(15,118,110,.12)}
.app-outside-knitting-total .app-outside-knitting-job__head{background:linear-gradient(90deg,#0f766e 0%,#19bac4 100%);border-bottom:0}
.app-outside-knitting-total .app-outside-knitting-job__title strong{color:#fff;font-size:15px}
.app-outside-knitting-total .app-outside-knitting-job__title span{color:rgba(255,255,255,.84)}
.app-outside-knitting-total .app-outside-knitting-job__status{background:rgba(255,255,255,.95);color:#0f766e}
.app-outside-knitting-total .app-outside-knitting-yarn{background:#dcfce7;color:#166534}
.app-outside-knitting-total .app-outside-knitting-metrics div{border-color:#bbf7d0;background:#f0fdf4}
.app-outside-knitting-total .app-outside-knitting-metrics strong{font-size:13px;color:#064e3b}
.app-stock-donut{--stock-chart:conic-gradient(#e5e7eb 0 100%);width:180px;height:180px;border-radius:50%;background:var(--stock-chart);position:relative;margin:0 auto}
.app-stock-donut:after{content:'';position:absolute;inset:42px;border-radius:50%;background:#fff}
.app-stock-donut__center{position:absolute;inset:48px;z-index:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;color:#111827;font-weight:800}
.app-stock-donut__center strong{font-size:26px;line-height:1}
.app-stock-donut__center span{font-size:12px;text-transform:uppercase;letter-spacing:.08em}
.app-stock-list{display:grid;gap:9px;margin:0;padding:0;list-style:none}
.app-stock-list li{display:grid;grid-template-columns:auto 1fr auto;gap:10px;align-items:center;color:#0f172a;font-size:13px;font-weight:700}
.app-stock-dot{width:14px;height:14px;border-radius:50%;background:var(--stock-color,#19c49d)}
.app-stock-value{color:#1e293b;font-weight:800;white-space:nowrap}
.app-accessories-stock-list{display:grid;gap:8px}
.app-accessories-stock-progress {display: grid;gap: 6px;background: #f8fffe;}
.app-accessories-stock-progress__top {display: flex;align-items: center;justify-content: flex-end;gap: 10px;color: #0f172a;font-size: 12px;font-weight: 900;}
.app-accessories-stock-progress__meta{color:#64748b;font-size:11px;font-weight:800;white-space:nowrap}
.app-accessories-stock-progress__track {height: 10px;border-radius: 999px;background: #e5e7eb;overflow: hidden;}
.app-accessories-stock-progress__bar{display:block;height:100%;width:0;border-radius:999px;background:#19BAC4}
.app-accessories-stock-item {display: grid;grid-template-columns: minmax(0,1.45fr) auto auto;gap: 10px;align-items: center;padding: 10px 12px;border: 1px solid #ebebeb;background: #fff;border-radius: 10px;}
.app-accessories-stock-item__name{min-width:0;color:#0f172a;font-size:13px;line-height:1.35}
.app-accessories-stock-item__name strong{display:block;color:#64748b;font-size:10px;font-weight:900;text-transform:uppercase;line-height:1.2}
.app-accessories-stock-item__stock{display:inline-flex;align-items:center;justify-content:center;min-width:86px;min-height:30px;padding:0 12px;border-radius:999px;background:#ecfeff;color:#0f766e;font-size:12px;white-space:nowrap}
.app-accessories-stock-item__deadline{display:grid;justify-items:end;gap:2px;text-align:right}
.app-accessories-stock-item__date{color:#0f172a;font-size:12px;line-height:1.2;white-space:nowrap}
.app-accessories-stock-item__meta{display:inline-flex;align-items:center;justify-content:center;min-width:78px;min-height:24px;padding:0 10px;border-radius:999px;background:#f8fafc;color:#475569;font-size:10px;white-space:nowrap}
.app-accessories-stock-item__meta.is-due-soon{background:#fef3c7;color:#92400e}
.app-accessories-stock-item__meta.is-time_up{background:#fee2e2;color:#991b1b}
.app-accessories-stock-item__meta.is-complete{background:#dcfce7;color:#166534}
.app-target-status-list{display:grid;gap:15px}
.app-target-status-item {display: grid;gap: 10px;padding: 15px 18px;border: 1px solid #e3efec;background: color-mix(in srgb,var(--target-status-color,#19c49d) 3%,#fff);cursor: pointer;text-decoration: none;transition: background .14s ease,border-color .14s ease,transform .14s ease;border-radius: 10px;}
.app-target-status-item:hover,.app-target-status-item:focus{background:color-mix(in srgb,var(--target-status-color,#19c49d) 5%,#fff);border-color:1px solid #e3efec;outline:0;transform:translateY(-1px)}
span.target-achieved {color: #64748b;font-weight: bold;font-size: 12px;margin: 3px 0 -2px 0px;/* text-align: center; */}
.app-target-status-item__top{display:flex;align-items:center;justify-content:space-between;gap:10px}
.app-target-status-item__name{display:flex;align-items:center;gap:8px;min-width:0;color:#0f172a;font-size:13px;font-weight:900}
.app-target-status-item__name span:last-child{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.app-target-status-item__stats {display: flex;gap: 7px;flex-wrap: wrap;color: #475569;font-size: 11px;align-items: center;}
.app-target-status-item__stats span {border: 1px solid #dfdfdf;padding: 4px 6px;border-radius: 4px;}
.app-target-status-item__stats strong{color:#0f172a;font-size:12px}
.app-target-status-bars {display: grid;gap: 4px;padding-bottom: 15px;border-bottom: 1px solid #c3c4c7;padding-top: 3px;}
.app-target-status-bar-row{display:grid;grid-template-columns:74px 1fr 48px;gap:8px;align-items:center;color:#64748b;font-size:10px;font-weight:900;text-transform:uppercase}
.app-target-status-item__bar{position:relative;height:7px;border-radius:999px;background:#e5e7eb;overflow:hidden}
.app-target-status-item__bar span{position:absolute;inset:0 auto 0 0;display:block;height:100%;width:0;border-radius:999px;background:#19BAC4}
.app-target-status-item__bar.is-production span{background:#19BAC4}
.app-target-status-item__bar span.app-target-status-item__bar-overfill{z-index:2;background:#F59E0B}
.app-target-status-item__pct{display:inline-flex;align-items:center;justify-content:center;min-width:56px;min-height:24px;padding:0 8px;border-radius:999px;background:color-mix(in srgb,var(--target-status-color,#19c49d) 14%,#fff);color:#0f172a;font-size:11px;font-weight:900;white-space:nowrap}
.app-report-muted{color:#94a3b8}
.app-technical-status-modal{position:fixed;inset:0;z-index:99999;display:none;align-items:center;justify-content:center;padding:20px}
.app-technical-status-modal.is-open{display:flex}
.app-technical-status-modal__backdrop{position:absolute;inset:0;background:rgba(15,23,42,.62)}
.app-technical-status-modal__dialog{position:relative;width:min(560px,100%);max-height:min(720px,calc(100vh - 40px));overflow:auto;border-radius:8px;background:#fff;box-shadow:0 24px 70px rgba(15,23,42,.35)}
.app-technical-status-modal__head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:18px 20px;border-bottom:1px solid #dcefeb;background:#f6fffd}
.app-technical-status-modal__heading{display:grid;gap:5px;min-width:0}
.app-technical-status-modal__heading h3{margin:0;color:#0f172a;font-size:18px;font-weight:900;line-height:1.25}
.app-technical-status-modal__heading p{margin:0;color:#64748b;font-size:11px;font-weight:800;line-height:1.35}
.app-technical-status-modal__close{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;flex:0 0 auto;border:1px solid #cbd5e1;border-radius:6px;background:#fff;color:#334155;font-size:22px;line-height:1;cursor:pointer}
.app-technical-status-modal__close:hover,.app-technical-status-modal__close:focus-visible{border-color:#19bac4;color:#0f766e;outline:0}
.app-technical-status-modal__body{display:grid;gap:16px;padding:20px}
.app-technical-status-modal__summary{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 14px;border:1px solid #dcefeb;border-radius:7px;background:#fbfffe}
.app-technical-status-modal__summary span:first-child{color:#64748b;font-size:11px;font-weight:900;text-transform:uppercase}
.app-technical-status-modal__facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.app-technical-status-modal__fact{display:grid;gap:4px;min-width:0;padding:11px 12px;border:1px solid #e5e7eb;border-radius:6px;background:#fff}
.app-technical-status-modal__fact span{color:#64748b;font-size:9px;font-weight:900;text-transform:uppercase;line-height:1.2}
.app-technical-status-modal__fact strong{color:#0f172a;font-size:12px;font-weight:800;line-height:1.4;overflow-wrap:anywhere}
.app-technical-status-modal__note{display:grid;gap:6px}
.app-technical-status-modal__note span{color:#64748b;font-size:9px;font-weight:900;text-transform:uppercase}
.app-technical-status-modal__note p{min-height:58px;margin:0;padding:12px;border:1px solid #e5e7eb;border-radius:6px;background:#f8fafc;color:#334155;font-size:13px;line-height:1.55;white-space:pre-wrap;overflow-wrap:anywhere}
.app-technical-status-modal__image{display:block;overflow:hidden;border:1px solid #dcefeb;border-radius:7px;background:#f8fafc}
.app-technical-status-modal__image img{display:block;width:100%;max-height:390px;object-fit:contain;background:#f8fafc}
.app-technical-status-modal__file{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:0 14px;border-radius:6px;background:#0f766e;color:#fff;font-size:12px;font-weight:900;text-decoration:none}
.app-technical-status-modal__file:hover,.app-technical-status-modal__file:focus-visible{background:#115e59;color:#fff;outline:0}
body.app-technical-status-modal-open{overflow:hidden}
.app-report-order-row-buyer-name{max-width: 100px}
.top-area {
    padding: 0px 10px 12px 10px;
    background: linear-gradient(1deg, rgba(237, 249, 249, 1) 0%, rgba(255, 255, 255, 1) 85%);
}
.app-report-overview{padding:10px 0 12px}
.app-report-overview h2{margin:0;color:#0f766e;font-size:15px;font-weight:900;text-transform:uppercase;letter-spacing:.12em}
@media (max-width:1180px){.app-report-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:900px){.app-order-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.app-order-summary__metric:nth-child(2){border-right:0}.app-order-summary__metric:nth-child(-n+2){border-bottom:1px solid #d9f1ee}}
@media (max-width:760px){.app-report-shell{padding-bottom:24px}.app-report-banner{padding-left:14px;padding-right:14px}.app-report-banner h1{font-size:24px;letter-spacing:.28em}.app-report-banner__user{max-width:48%}.app-report-filter-grid,.app-report-grid,.app-report-date-range,.app-order-selector__body{grid-template-columns:1fr}.app-report-grid{grid-auto-rows:auto}.app-report-card{grid-row-end:auto!important;min-width:0!important}.app-order-selector{align-items:flex-start}.app-order-summary{grid-template-columns:1fr}.app-order-summary__metric,.app-order-summary__metric:nth-child(2){border-right:0;border-bottom:1px solid #d9f1ee}.app-order-summary__metric:last-child{border-bottom:0}.app-stock-sample-status{flex-direction:column}.app-stock-status,.app-progress-status{grid-template-columns:1fr}.app-external-purpose-section__title{display:grid}.app-external-purpose-section__deadline{justify-items:start;text-align:left}.app-external-purpose-section__summary{grid-template-columns:1fr}.app-external-purpose-section__totals{grid-template-columns:1fr}.app-external-activity{grid-template-columns:1fr;gap:7px}.app-external-activity__totals{grid-template-columns:1fr}.app-external-total{grid-template-columns:42px repeat(var(--external-total-metrics,5),minmax(48px,1fr));gap:5px}.app-external-total__metric strong{font-size:12px}.app-external-total.is-organization-total{grid-template-columns:repeat(var(--external-total-metrics,5),minmax(48px,1fr))}.app-external-total.is-organization-total .app-external-total__metric strong{font-size:12px}.app-technical-status-modal{padding:10px}.app-technical-status-modal__dialog{max-height:calc(100vh - 20px)}.app-technical-status-modal__facts{grid-template-columns:1fr}}
@media (max-width:760px){.app-report-card--yarn .app-report-card__footer{justify-content:stretch;flex-wrap:wrap}.app-yarn-report-footer-metric{flex:1 1 180px}.app-yarn-report-body{grid-template-columns:1fr}.app-yarn-use-row{grid-template-columns:1fr 1fr}.app-yarn-use-row__name{grid-column:1 / -1;white-space:normal}.app-outside-knitting-metrics,.app-yarn-report-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.app-yarn-stock-pill{flex-basis:138px}}
</style>
<div class="app-report-shell app-report-dashboard app-main-content">
    <section class="app-report-banner">
        <h1>REPORTS</h1>
        <div class="app-report-banner__user">
            <strong><?php echo esc_html( $current_report_user_name ?: $current_report_user->user_login ); ?></strong>
            <span><?php echo esc_html( $current_report_user_designation ?: 'Designation not set' ); ?></span>
        </div>
    </section>
    <div class="Message" style="display: none;"></div>
    <?php if ( $can_view_factory_overall_statistics ) : ?>
    <div class="top-area">
        <section class="app-report-overview">
            <h2>Factory overall Statistics</h2>
        </section>
        <section class="app-report-filters">
            <div class="app-report-filter-grid">
                <label>
                    <div class="app-report-date-range">
                        <input id="app-report-date-from" type="date" value="<?php echo esc_attr( $default_date_from ); ?>">
                        <div>To</div>
                        <input id="app-report-date-to" type="date" value="<?php echo esc_attr( $default_date_to ); ?>">
                    </div>
                </label>
                <label>
                    <select id="app-report-buyer">
                        <option value="">All Buyers</option>
                    </select>
                </label>
                <label>
                    <select id="app-report-order">
                        <option value="">All Orders</option>
                    </select>
                </label>
                <div class="app-report-filter-actions">
                    <button type="button" id="app-report-filter-apply">Filter</button>
                    <button type="button" class="is-secondary" id="app-report-filter-reset">Reset</button>
                </div>
            </div>
        </section>

        <section class="app-report-stats">
            <?php foreach ( $summary_cards as $card ) : ?>
                <article class="app-report-stat-card" data-stat-key="<?php echo esc_attr( $card['key'] ); ?>">
                    <div class="app-report-stat-card__icon is-<?php echo esc_attr( $card['accent'] ); ?>"></div>
                    <div>
                        <p><?php echo esc_html( $card['title'] ); ?></p>
                        <h2 data-stat-value><?php echo esc_html( $card['value'] ); ?></h2>
                        <span data-stat-meta><?php echo esc_html( $card['meta'] ); ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    </div>
    <?php endif; ?>

    <section class="app-order-selector-panel">
        <div class="app-order-selector">
            <div class="app-order-selector__mark"></div>
            <label class="app-order-selector__body" for="app-report-selected-order">
                <span class="app-order-selector__label">Report order</span>
                <select id="app-report-selected-order">
                    <option value="">Loading orders...</option>
                </select>
            </label>
        </div>
        <div class="app-order-summary" id="app-order-summary">
            <div class="app-order-summary__metric">
                <span class="app-order-summary__label">Total required quantity</span>
                <strong class="app-order-summary__value" id="app-order-summary-required">--</strong>
            </div>
            <div class="app-order-summary__metric">
                <span class="app-order-summary__label">Shipment date</span>
                <strong class="app-order-summary__value" id="app-order-summary-date">--</strong>
            </div>
            <div class="app-order-summary__metric">
                <span class="app-order-summary__label">Shipment countdown</span>
                <strong class="app-order-summary__value app-order-summary__countdown" id="app-order-summary-countdown">--</strong>
            </div>
            <div class="app-order-summary__metric">
                <span class="app-order-summary__label">Overall progress</span>
                <div class="app-order-summary__progress">
                    <div class="app-order-summary__progress-track" role="progressbar" aria-label="Overall order progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="app-order-summary-progress">
                        <span class="app-order-summary__progress-bar" id="app-order-summary-progress-bar"></span>
                    </div>
                    <strong class="app-order-summary__progress-value" id="app-order-summary-progress-value">0%</strong>
                </div>
            </div>
        </div>
    </section>

    <section class="app-report-grid">

        <?php if ( $can_view_progress_status_card ) : ?>
        <article class="app-report-card">
            <div class="app-report-card__head">
                <div class="app-stock-card-title">
                    <h2>Sent Status</h2>
                    <p class="app-stock-card-title__meta" id="app-progress-order-meta">Select an order</p>
                </div>
            </div>
            <div class="app-progress-status">
                <div class="app-stock-sample-status app-progress-sample-status">
                    <button class="app-stock-sample-status__item" type="button" data-technical-status-trigger="pp_sample">
                        <span class="app-stock-sample-status__label">PP Sample</span>
                        <span class="app-stock-sample-status__badge is-empty" data-stock-sample-status="pp_sample">--</span>
                    </button>
                    <button class="app-stock-sample-status__item" type="button" data-technical-status-trigger="shipping_sample">
                        <span class="app-stock-sample-status__label">Shipping Sample</span>
                        <span class="app-stock-sample-status__badge is-empty" data-stock-sample-status="shipping_sample">--</span>
                    </button>
                    <button class="app-stock-sample-status__item" type="button" data-technical-status-trigger="inspection_report">
                        <span class="app-stock-sample-status__label">Inspection report</span>
                        <span class="app-stock-sample-status__badge is-empty" data-stock-sample-status="inspection_report">--</span>
                    </button>
                </div>
                <ul class="app-progress-list" id="app-progress-list">
                    <li class="app-report-muted">Select an order to view sent status.</li>
                </ul>
            </div>
            <?php if ( $can_view_department_overall_status_report ) : ?>
                <a class="app-report-card__button app-department-overall-report-link" href="<?php echo esc_url( $department_overall_status_url ); ?>">Full Report</a>
            <?php endif; ?>
        </article>
        <?php endif; ?>

        <?php if ( $can_view_stock_status_card ) : ?>
        <article class="app-report-card">
            <div class="app-report-card__head">
                <div class="app-stock-card-title">
                    <h2>Reject status</h2>
                    <p class="app-stock-card-title__meta" id="app-stock-order-meta">Select an order</p>
                </div>
            </div>
            <div class="app-stock-status">
                <div class="app-stock-donut" id="app-stock-donut">
                    <div class="app-stock-donut__center">
                        <strong id="app-stock-total">0</strong>
                        <span id="app-stock-center-label">Total reject</span>
                    </div>
                </div>
                <ul class="app-stock-list" id="app-stock-list">
                    <li class="app-report-muted">Select an order to view rejects.</li>
                </ul>
            </div>
            <?php if ( $can_view_department_overall_status_report ) : ?>
                <a class="app-report-card__button app-department-overall-report-link" href="<?php echo esc_url( $department_overall_status_url ); ?>">Full Report</a>
            <?php endif; ?>
        </article>
        <?php endif; ?>

        <?php if ( $can_view_target_status_card ) : ?>
        <article class="app-report-card">
            <div class="app-report-card__head">
                <h2>Target status</h2>
            </div>
            <div class="app-target-status-list" id="app-target-status-list">
                <div class="app-report-muted">Select an order to view target status.</div>
            </div>
        </article>
        <?php endif; ?>

        <?php if ( $can_view_external_activities_card ) : ?>
        <article class="app-report-card">
            <div class="app-report-card__head">
                <div class="app-stock-card-title">
                    <h2>External activities</h2>
                    <p class="app-stock-card-title__meta" id="app-external-activities-order-meta">Select an order</p>
                </div>
            </div>
            <div class="app-external-activities-list" id="app-external-activities-list">
                <div class="app-report-muted">Select an order to view external activities.</div>
            </div>
        </article>
        <?php endif; ?>

        <?php if ( $can_view_accessories_stock_card ) : ?>
        <article class="app-report-card">
            <div class="app-report-card__head">
                <h2>Accessories Stock</h2>
            </div>
            <div class="app-accessories-stock-list" id="app-accessories-stock-list">
                <div class="app-report-muted">Select an order to view accessories stock.</div>
            </div>
        </article>
        <?php endif; ?>

        <article class="app-report-card app-report-card--yarn">
            <div class="app-report-card__head">
                <div class="app-stock-card-title">
                    <h2>Yarn report</h2>
                    <p class="app-stock-card-title__meta">Current Stock and order wise report</p>
                </div>
            </div>
            <div class="app-yarn-report" id="app-yarn-report">
                <div class="app-report-muted">Loading yarn report...</div>
            </div>
            <div class="app-report-card__footer" id="app-yarn-report-footer"></div>
        </article>

        <?php if ( $can_view_factory_overall_production_performance_card ) : ?>
        <article class="app-report-card app-report-card--performance">
            <div class="app-report-card__head">
                <h2>Factory overall Production Performance</h2>
            </div>
            <div class="app-line-chart" id="app-production-performance-chart">
                <svg aria-label="Production performance over recent days" role="img"></svg>
                <div class="app-line-chart__tooltip" id="app-production-performance-tooltip"></div>
            </div>
            <?php if ( $can_view_production_performance_report ) : ?>
                <a class="app-report-card__button" href="<?php echo esc_url( $production_performance_url ); ?>">Full Report</a>
            <?php endif; ?>
        </article>
        <?php endif; ?>
    </section>
</div>

<div class="app-technical-status-modal" id="app-technical-status-modal" aria-hidden="true">
    <div class="app-technical-status-modal__backdrop" data-technical-status-close></div>
    <div class="app-technical-status-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="app-technical-status-modal-title">
        <div class="app-technical-status-modal__head">
            <div class="app-technical-status-modal__heading">
                <h3 id="app-technical-status-modal-title">Status details</h3>
                <p id="app-technical-status-modal-order">Selected order</p>
            </div>
            <button class="app-technical-status-modal__close" type="button" aria-label="Close status details" data-technical-status-close>&times;</button>
        </div>
        <div class="app-technical-status-modal__body" id="app-technical-status-modal-body"></div>
    </div>
</div>



<script>
(function(){
    const apiBase = <?php echo wp_json_encode( esc_url_raw( rest_url( 'app-nexus-by_sohan/v1' ) ) ); ?>;
    const nonce = <?php echo wp_json_encode( wp_create_nonce( 'wp_rest' ) ); ?>;
    const defaults = {
        dateFrom: <?php echo wp_json_encode( $default_date_from ); ?>,
        dateTo: <?php echo wp_json_encode( $default_date_to ); ?>
    };
    const departmentOverallStatusUrl = <?php echo wp_json_encode( esc_url_raw( $department_overall_status_url ) ); ?>;
    const departmentTargetStatusUrl = <?php echo wp_json_encode( esc_url_raw( $department_target_status_url ) ); ?>;
    const externalActivitiesReportUrl = <?php echo wp_json_encode( esc_url_raw( $external_activities_url ) ); ?>;
    const yarnOutsideKnittingReportUrl = <?php echo wp_json_encode( esc_url_raw( $yarn_outside_knitting_url ) ); ?>;
    const yarnUsedKnittingReportUrl = <?php echo wp_json_encode( esc_url_raw( $yarn_used_knitting_url ) ); ?>;
    const yarnStockHistoryReportUrl = <?php echo wp_json_encode( esc_url_raw( $yarn_stock_history_url ) ); ?>;
    const canViewExternalActivitiesReport = <?php echo wp_json_encode( $can_view_external_activities_report ); ?>;
    const canViewYarnOutsideKnittingReport = <?php echo wp_json_encode( $can_view_yarn_outside_knitting_report ); ?>;
    const canViewYarnUsedKnittingReport = <?php echo wp_json_encode( $can_view_yarn_used_knitting_report ); ?>;
    const canViewYarnStockHistoryReport = <?php echo wp_json_encode( $can_view_yarn_stock_history_report ); ?>;
    const fields = {
        dateFrom: document.getElementById('app-report-date-from'),
        dateTo: document.getElementById('app-report-date-to'),
        buyer: document.getElementById('app-report-buyer'),
        order: document.getElementById('app-report-order')
    };
    const applyButton = document.getElementById('app-report-filter-apply');
    const resetButton = document.getElementById('app-report-filter-reset');
    const orderSelector = document.getElementById('app-report-selected-order');
    const orderSummaryRequired = document.getElementById('app-order-summary-required');
    const orderSummaryDate = document.getElementById('app-order-summary-date');
    const orderSummaryCountdown = document.getElementById('app-order-summary-countdown');
    const orderSummaryProgress = document.getElementById('app-order-summary-progress');
    const orderSummaryProgressBar = document.getElementById('app-order-summary-progress-bar');
    const orderSummaryProgressValue = document.getElementById('app-order-summary-progress-value');
    const departmentOverallReportLinks = document.querySelectorAll('.app-department-overall-report-link');
    const targetStatusList = document.getElementById('app-target-status-list');
    const productionPerformanceChart = document.getElementById('app-production-performance-chart');
    const productionPerformanceSvg = productionPerformanceChart?.querySelector('svg');
    const productionPerformanceTooltip = document.getElementById('app-production-performance-tooltip');
    const stockOrderMeta = document.getElementById('app-stock-order-meta');
    const progressOrderMeta = document.getElementById('app-progress-order-meta');
    const externalActivitiesOrderMeta = document.getElementById('app-external-activities-order-meta');
    const stockDonut = document.getElementById('app-stock-donut');
    const stockTotal = document.getElementById('app-stock-total');
    const stockCenterLabel = document.getElementById('app-stock-center-label');
    const stockList = document.getElementById('app-stock-list');
    const progressList = document.getElementById('app-progress-list');
    const externalActivitiesList = document.getElementById('app-external-activities-list');
    const accessoriesStockList = document.getElementById('app-accessories-stock-list');
    const yarnReport = document.getElementById('app-yarn-report');
    const yarnReportFooter = document.getElementById('app-yarn-report-footer');
    const yarnReportOrderMeta = document.getElementById('app-yarn-report-order-meta');
    const technicalStatusModal = document.getElementById('app-technical-status-modal');
    const technicalStatusModalTitle = document.getElementById('app-technical-status-modal-title');
    const technicalStatusModalOrder = document.getElementById('app-technical-status-modal-order');
    const technicalStatusModalBody = document.getElementById('app-technical-status-modal-body');
    const technicalStatusTriggers = document.querySelectorAll('[data-technical-status-trigger]');
    const selectedOrderStorageKey = 'appReportDashboardSelectedOrderId';
    const stockColors = [
        '#001F3F', '#FFFF00', '#800080', '#00FFFF',
        '#1E90FF', '#FFA500', '#BA55D3', '#40E0D0', '#800000',
        '#4169E1', '#FFD700', '#DA70D6', '#008080',
        '#0047AB', '#F4A460', '#C8A2C8', '#7FFFD4', '#D2691E',
        '#191970', '#FFBF00', '#9966CC', '#7DF9FF', '#DB7093',
        '#007FFF', '#CD853F', '#DF73FF', '#00BFFF', '#800020',
        '#4682B4', '#F0E68C', '#E0B0FF', '#007BA7',
        '#6A5ACD', '#FFDAB9', '#DDA0DD', '#FA8072', '#120A8F',
        '#D2B48C', '#C9A0DC', '#FF6347', '#4B0082', '#FBCEB1',
        '#CCCCFF', '#FF69B4', '#8A2BE2', '#F7E7CE', '#B87333',
                   '#FF8C00', '#614051', '#CD7F32', '#FF7F50',
        '#A0522D', '#FF00CC', '#8B4513', '#FF00FF', '#FA8072'
    ];
    const stockFixedColors = {
        shipped: '#16a34a',
        'ready-to-ship': '#33df72',
        'not-started': '#cbd5e1'
    };
    let selectedOrderId = 0;
    let latestProductionPerformance = null;
    let latestTargetStatusRows = [];
    let targetStatusCountdownTimer = null;
    let externalActivitiesCountdownTimer = null;
    let orderSummaryCountdownTimer = null;
    let latestTechnicalStatuses = {};
    let latestOrderSelectorOptions = [];
    let latestSelectedOrderSummary = {};
    let technicalStatusModalTrigger = null;
    let latestYarnReportRequest = 0;

    function esc(value) {
        const span = document.createElement('span');
        span.textContent = value == null ? '' : String(value);
        return span.innerHTML;
    }

    function yarnDisplayName(item) {
        return String(item?.name || item?.yarn_name || item?.yarnName || 'Yarn');
    }

    function sortYarnList(items) {
        return [ ...(Array.isArray(items) ? items : []) ].sort((a, b) => (
            yarnDisplayName(a).localeCompare(yarnDisplayName(b), undefined, { sensitivity: 'base' })
        ));
    }

    function formatNumber(value) {
        const number = Number(value || 0);
        return new Intl.NumberFormat().format(Math.round(number));
    }

    function formatQty(value, unit) {
        const number = Number(value || 0);

        if (unit === 'KG') {
            return new Intl.NumberFormat(undefined, {
                minimumFractionDigits: 0,
                maximumFractionDigits: 3
            }).format(number) + ' KG';
        }

        return formatNumber(number) + ' Pcs';
    }

    function formatDate(value) {
        return window.AppDateTime?.formatDate(value, '--') || '--';
    }

    function formatDateTime(value) {
        return window.AppDateTime?.formatDateTime(value, '--') || '--';
    }

    function statusClass(status) {
        return 'is-' + String(status || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    }

    function savedSelectedOrderId() {
        return Number(window.localStorage.getItem(selectedOrderStorageKey) || 0);
    }

    function saveSelectedOrderId(orderId) {
        if (orderId) {
            window.localStorage.setItem(selectedOrderStorageKey, String(orderId));
        } else {
            window.localStorage.removeItem(selectedOrderStorageKey);
        }
    }

    function formatStat(key, value) {
        if (key === 'on_time_delivery') {
            return value == null ? '--' : Number(value).toFixed(2) + '%';
        }

        return formatNumber(value);
    }

    function formatTargetFillupPercent(value) {
        const number = Math.max(0, Number(value || 0));

        if (number > 100) {
            return (Math.abs(number - Math.round(number)) < 0.05 ? String(Math.round(number)) : number.toFixed(1)) + '%';
        }

        return number.toFixed(2) + '%';
    }

    async function api(path) {
        const response = await fetch(apiBase + path, {
            credentials: 'same-origin',
            headers: {
                'X-WP-Nonce': nonce
            }
        });

        if (!response.ok) {
            const error = await response.json().catch(() => ({ message: response.statusText }));
            throw new Error(error.message || 'Could not load report data.');
        }

        return response.json();
    }

    function currentParams(includeSelectedOrder) {
        const params = new URLSearchParams();
        params.set('date_from', fields.dateFrom?.value || defaults.dateFrom);
        params.set('date_to', fields.dateTo?.value || defaults.dateTo);

        if (fields.buyer?.value) {
            params.set('buyer', fields.buyer.value);
        }

        if (fields.order?.value) {
            params.set('order_id', fields.order.value);
        }

        if (includeSelectedOrder && selectedOrderId) {
            params.set('selected_order_id', selectedOrderId);
        }

        return params;
    }

    function reportParams(includeSelectedOrder) {
        const params = new URLSearchParams();

        if (includeSelectedOrder && selectedOrderId) {
            params.set('selected_order_id', selectedOrderId);
        }

        return params;
    }

    function populateOptions(filters) {
        if (!fields.buyer || !fields.order) {
            return;
        }

        fields.buyer.innerHTML = '<option value="">All Buyers</option>' + (filters.buyers || []).map(buyer => (
            '<option value="' + esc(buyer.name) + '">' + esc(buyer.name) + (buyer.is_active ? '' : ' (Inactive)') + '</option>'
        )).join('');

        fields.order.innerHTML = '<option value="">All Orders</option>' + (filters.orders || []).map(order => (
            '<option value="' + esc(order.id) + '">' + esc((order.order_number || '--') + ' | Ref: ' + (order.reference_number || '-') + ' | ID: ' + order.id) + '</option>'
        )).join('');

    }

    function renderStats(stats) {
        Object.keys(stats || {}).forEach(key => {
            const card = document.querySelector('[data-stat-key="' + key + '"]');

            if (!card) {
                return;
            }

            const stat = stats[key] || {};
            const value = card.querySelector('[data-stat-value]');
            const meta = card.querySelector('[data-stat-meta]');

            if (value) {
                value.textContent = formatStat(key, stat.value);
            }

            if (meta) {
                meta.textContent = stat.meta || '';
            }
        });
    }

    function renderOrderSelector(orders, selectedId) {
        if (!orderSelector) {
            return;
        }

        if (!Array.isArray(orders) || !orders.length) {
            orderSelector.innerHTML = '<option value="">No orders found</option>';
            return;
        }

        orderSelector.innerHTML = orders.map(order => {
            const label = order.label || ((order.order_number || '--') + ' | Ref: ' + (order.reference_number || '-') + ' | ID: ' + order.id + ' - ' + (order.buyer_name || '--') + ' (' + (order.status || '--') + ')');
            return '<option value="' + esc(order.id) + '">' + esc(label) + '</option>';
        }).join('');
        orderSelector.value = String(selectedId || orders[0]?.id || '');
    }

    function orderSummaryCountdownLabel(secondsLeft) {
        if (secondsLeft === null || secondsLeft === undefined || secondsLeft === '' || !Number.isFinite(Number(secondsLeft))) {
            return 'No date set';
        }

        const seconds = Math.floor(Number(secondsLeft));

        if (seconds <= 0) {
            return 'Time up';
        }

        const days = Math.floor(seconds / 86400);
        const hours = Math.floor((seconds % 86400) / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);

        return days + 'd ' + String(hours).padStart(2, '0') + 'h ' + String(minutes).padStart(2, '0') + 'm';
    }

    function syncOrderSummaryCountdown() {
        if (!orderSummaryCountdown || !orderSummaryCountdown.dataset.secondsLeft) {
            return;
        }

        const secondsLeft = Number(orderSummaryCountdown.dataset.secondsLeft);

        if (!Number.isFinite(secondsLeft)) {
            return;
        }

        const nextSecondsLeft = Math.max(0, secondsLeft - 1);
        orderSummaryCountdown.dataset.secondsLeft = String(nextSecondsLeft);
        orderSummaryCountdown.textContent = orderSummaryCountdownLabel(nextSecondsLeft);
        orderSummaryCountdown.classList.toggle('is-time-up', nextSecondsLeft <= 0);
        orderSummaryCountdown.classList.toggle('is-urgent', nextSecondsLeft > 0 && nextSecondsLeft <= 259200);

        if (nextSecondsLeft <= 0 && orderSummaryCountdownTimer) {
            window.clearInterval(orderSummaryCountdownTimer);
            orderSummaryCountdownTimer = null;
        }
    }

    function renderOrderSummary(summary) {
        if (orderSummaryCountdownTimer) {
            window.clearInterval(orderSummaryCountdownTimer);
            orderSummaryCountdownTimer = null;
        }

        const data = summary || {};
        const percentage = Math.max(0, Math.min(100, Number(data.overall_percentage || 0)));
        const secondsLeft = data.seconds_left === null || data.seconds_left === undefined || data.seconds_left === ''
            ? null
            : Number(data.seconds_left);

        if (orderSummaryRequired) {
            orderSummaryRequired.textContent = formatQty(data.total_required_quantity || 0, 'Pcs');
        }
        if (orderSummaryDate) {
            orderSummaryDate.textContent = formatDate(data.shipment_deadline);
        }
        if (orderSummaryCountdown) {
            orderSummaryCountdown.textContent = orderSummaryCountdownLabel(secondsLeft);
            orderSummaryCountdown.className = 'app-order-summary__value app-order-summary__countdown';
            orderSummaryCountdown.classList.toggle('is-time-up', Number.isFinite(secondsLeft) && secondsLeft <= 0);
            orderSummaryCountdown.classList.toggle('is-urgent', Number.isFinite(secondsLeft) && secondsLeft > 0 && secondsLeft <= 259200);

            if (Number.isFinite(secondsLeft)) {
                orderSummaryCountdown.dataset.secondsLeft = String(Math.floor(secondsLeft));
            } else {
                delete orderSummaryCountdown.dataset.secondsLeft;
            }
        }
        if (orderSummaryProgress) {
            orderSummaryProgress.setAttribute('aria-valuenow', percentage.toFixed(2));
        }
        if (orderSummaryProgressBar) {
            orderSummaryProgressBar.style.width = percentage.toFixed(2) + '%';
        }
        if (orderSummaryProgressValue) {
            orderSummaryProgressValue.textContent = percentage.toFixed(2) + '%';
        }

        if (Number.isFinite(secondsLeft) && secondsLeft > 0) {
            orderSummaryCountdownTimer = window.setInterval(syncOrderSummaryCountdown, 1000);
        }
    }

    function targetStatusBadgeLabel(row) {
        const status = String(row?.status || '').toLowerCase();
        const secondsLeft = Number(row?.seconds_left);

        if ((status === 'working' || status === 'not-started') && Number.isFinite(secondsLeft) && secondsLeft > 0) {
            const totalSeconds = Math.max(0, Math.floor(secondsLeft));
            const days = Math.floor(totalSeconds / 86400);
            const hours = Math.floor((totalSeconds % 86400) / 3600);
            const minutes = Math.floor((totalSeconds % 3600) / 60);
            const seconds = totalSeconds % 60;

            if (days > 0) {
                return days + 'd ' + String(hours).padStart(2, '0') + 'h ' + String(minutes).padStart(2, '0') + 'm ' + String(seconds).padStart(2, '0') + 's';
            }

            if (hours > 0) {
                return String(hours).padStart(2, '0') + 'h ' + String(minutes).padStart(2, '0') + 'm ' + String(seconds).padStart(2, '0') + 's';
            }

            return String(minutes).padStart(2, '0') + 'm ' + String(seconds).padStart(2, '0') + 's';
        }

        if (status === 'not-started') {
            return '--';
        }

        return row?.status_label || '--';
    }

    function syncTargetStatusCountdowns() {
        if (!targetStatusList) {
            return;
        }

        targetStatusList.querySelectorAll('[data-target-status-badge]').forEach((badge, index) => {
            badge.textContent = targetStatusBadgeLabel(latestTargetStatusRows[index] || {});
        });
    }

    function startTargetStatusCountdown() {
        if (targetStatusCountdownTimer) {
            window.clearInterval(targetStatusCountdownTimer);
            targetStatusCountdownTimer = null;
        }

        const hasActiveCountdown = latestTargetStatusRows.some(row => {
            const status = String(row?.status || '').toLowerCase();
            return status === 'working' && Number(row?.seconds_left) > 0;
        });

        if (!hasActiveCountdown) {
            return;
        }

        targetStatusCountdownTimer = window.setInterval(() => {
            latestTargetStatusRows = latestTargetStatusRows.map(row => ({
                ...row,
                seconds_left: Number.isFinite(Number(row?.seconds_left)) ? Number(row.seconds_left) - 1 : row?.seconds_left
            }));
            syncTargetStatusCountdowns();
        }, 1000);
    }

    function renderTargetStatus(rows) {
        if (!targetStatusList) {
            return;
        }

        if (!Array.isArray(rows) || !rows.length) {
            latestTargetStatusRows = [];
            if (targetStatusCountdownTimer) {
                window.clearInterval(targetStatusCountdownTimer);
                targetStatusCountdownTimer = null;
            }
            targetStatusList.innerHTML = '<div class="app-report-muted">No department target rows found for this order.</div>';
            return;
        }

        latestTargetStatusRows = rows.map(row => ({ ...row }));

        const colorContext = buildStockColorContext(rows.map(row => ({
            key: 'department-' + (row.department_id || ''),
            color_index: row.workflow_order
        })));

        targetStatusList.innerHTML = rows.map((row, index) => {
            const pct = Math.max(0, Number(row.percentage || 0));
            const pctBar = Math.min(100, pct);
            const pctOverfill = Math.min(100, Math.max(0, pct - 100));
            const productionPct = Math.max(0, Number(row.production_percentage || 0));
            const productionPctBar = Math.min(100, productionPct);
            const productionPctOverfill = Math.min(100, Math.max(0, productionPct - 100));
            const colorItem = {
                key: 'department-' + (row.department_id || ''),
                color_index: row.workflow_order
            };
            const color = stockColor(colorItem, index, colorContext);

            return [
                '<a class="app-target-status-item" href="' + esc(departmentTargetStatusHref(row.department_id || 0)) + '" data-department-id="' + esc(row.department_id || '') + '" style="--target-status-color:' + esc(color) + '">',
                '<div class="app-target-status-item__top">',
                '<div class="app-target-status-item__name">',
                '<span class="app-stock-dot" style="--stock-color:' + esc(color) + '"></span>',
                '<span>' + esc(row.department_name || '--') + '</span>',
                '</div>',
                '<span class="app-target-status-item__pct" data-target-status-badge>' + esc(targetStatusBadgeLabel(row)) + '</span>',
                '</div>',
                '<div class="app-target-status-item__stats">',
                '<span>Target: <strong>' + esc(row.sent_target_display || formatQty(row.sent_target, row.sent_unit || 'Pcs')) + '</strong></span>',
                '<span>Produced: <strong>' + esc(formatQty(row.produced_actual, row.production_unit || 'Pcs')) + '</strong></span>',
                '<span>Sent: <strong>' + esc(formatQty(row.department_sent_actual, row.sent_unit || 'Pcs')) + '</strong></span>',
                '<span>Sent Outside: <strong>' + esc(formatQty(row.sent_outside_actual, row.sent_unit || 'Pcs')) + '</strong></span>',
                '</div>',
                '<div class="app-target-status-bars">',
                '<div class="app-target-status-bar-row">',
                '<span>Produced</span>',
                '<div class="app-target-status-item__bar is-production" aria-label="' + esc(row.department_name || 'Department') + ' production progress">',
                '<span style="width:' + esc(productionPctBar) + '%"></span>',
                '<span class="app-target-status-item__bar-overfill" style="width:' + esc(productionPctOverfill) + '%"></span></div>',
                '<strong>' + esc(formatTargetFillupPercent(productionPct)) + '</strong>',
                '</div>',
                '<div class="app-target-status-bar-row">',
                '<span>Sent target</span>',
                '<div class="app-target-status-item__bar" aria-label="' + esc(row.department_name || 'Department') + ' target fill-up progress">',
                '<span style="width:' + esc(pctBar) + '%"></span>',
                '<span class="app-target-status-item__bar-overfill" style="width:' + esc(pctOverfill) + '%"></span></div>',
                '<strong>' + esc(formatTargetFillupPercent(pct)) + '</strong>',
                '</div>',
                '</div>',
                '<span class="target-achieved">Target Achieved: <strong>' + esc(formatQty(row.target_achieved_actual, row.sent_unit || 'Pcs')) + '</strong></span>',
                '</a>'
            ].join('');
        }).join('');

        startTargetStatusCountdown();
    }

    function departmentTargetStatusHref(departmentId) {
        const url = new URL(departmentTargetStatusUrl, window.location.origin);

        if (selectedOrderId) {
            url.searchParams.set('order_id', selectedOrderId);
            url.searchParams.set('app_report_order', selectedOrderId);
        }

        if (departmentId) {
            url.searchParams.set('department_id', departmentId);
        }

        return url.toString();
    }

    function departmentOverallStatusHref() {
        const url = new URL(departmentOverallStatusUrl, window.location.origin);

        if (selectedOrderId) {
            url.searchParams.set('order_id', selectedOrderId);
            url.searchParams.set('app_report_order', selectedOrderId);
        }

        return url.toString();
    }

    function updateDepartmentOverallReportLinks() {
        departmentOverallReportLinks.forEach(link => {
            link.href = departmentOverallStatusHref();
        });
    }

    function renderStockOrderMeta(orders, selectedId) {
        if (!stockOrderMeta && !progressOrderMeta && !externalActivitiesOrderMeta) {
            return;
        }

        const order = (Array.isArray(orders) ? orders : []).find(item => Number(item.id) === Number(selectedId));

        if (!order) {
            if (stockOrderMeta) {
                stockOrderMeta.textContent = 'Select an order';
            }
            if (progressOrderMeta) {
                progressOrderMeta.textContent = 'Select an order';
            }
            if (externalActivitiesOrderMeta) {
                externalActivitiesOrderMeta.textContent = 'Select an order';
            }
            return;
        }

        const orderMeta = '<strong>' + esc(order.order_number || '--') + '</strong> | Ref: ' + esc(order.reference_number || '-') + ' - ' + esc(order.buyer_name || '--');

        if (stockOrderMeta) {
            stockOrderMeta.innerHTML = orderMeta;
        }
        if (progressOrderMeta) {
            progressOrderMeta.innerHTML = orderMeta;
        }
        if (externalActivitiesOrderMeta) {
            externalActivitiesOrderMeta.innerHTML = orderMeta;
        }
    }

    function renderTechnicalStatuses(statuses) {
        latestTechnicalStatuses = statuses || {};

        document.querySelectorAll('[data-stock-sample-status]').forEach(badge => {
            const key = badge.dataset.stockSampleStatus;
            const value = statuses?.[key]?.status || '';

            badge.textContent = value || '--';
            badge.className = 'app-stock-sample-status__badge ' + technicalStatusClass(value);
        });
    }

    function technicalStatusClass(status) {
        const key = String(status || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

        return {
            ok: 'is-ok',
            sent: 'is-sent',
            'not-sent': 'is-not-sent'
        }[key] || 'is-empty';
    }

    function selectedOrderLabel() {
        const order = latestOrderSelectorOptions.find(item => Number(item.id) === Number(selectedOrderId));

        if (!order) {
            return 'Selected order';
        }

        return (order.order_number || '--') + ' | Ref: ' + (order.reference_number || '-') + ' - ' + (order.buyer_name || '--');
    }

    function openTechnicalStatusModal(key, trigger) {
        if (!technicalStatusModal || !technicalStatusModalTitle || !technicalStatusModalOrder || !technicalStatusModalBody) {
            return;
        }

        const detail = latestTechnicalStatuses?.[key] || {};
        const status = detail.status || '--';
        const changedFields = Array.isArray(detail.changed_fields) && detail.changed_fields.length
            ? detail.changed_fields.join(', ')
            : '--';
        const imagePreview = detail.file_url && detail.file_is_image
            ? '<a class="app-technical-status-modal__image" href="' + esc(detail.file_url) + '" target="_blank" rel="noopener" aria-label="Open full-size inspection image"><img src="' + esc(detail.file_url) + '" alt="' + esc((detail.label || 'Inspection report') + ' attachment') + '" loading="lazy"></a>'
            : '';
        const fileLink = detail.file_url
            ? '<a class="app-technical-status-modal__file" href="' + esc(detail.file_url) + '" target="_blank" rel="noopener">Open inspection file</a>'
            : '';

        technicalStatusModalTitle.textContent = detail.label || 'Status details';
        technicalStatusModalOrder.textContent = selectedOrderLabel();
        technicalStatusModalBody.innerHTML = [
            '<div class="app-technical-status-modal__summary">',
            '<span>Current status</span>',
            '<span class="app-stock-sample-status__badge ' + technicalStatusClass(status) + '">' + esc(status) + '</span>',
            '</div>',
            '<div class="app-technical-status-modal__facts">',
            '<div class="app-technical-status-modal__fact"><span>Last updated by</span><strong>' + esc(detail.last_updated_by || '--') + '</strong></div>',
            '<div class="app-technical-status-modal__fact"><span>Last updated</span><strong>' + esc(formatDateTime(detail.last_updated_at)) + '</strong></div>',
            '<div class="app-technical-status-modal__fact"><span>Sent date</span><strong>' + esc(formatDateTime(detail.sent_date)) + '</strong></div>',
            '<div class="app-technical-status-modal__fact"><span>OK date</span><strong>' + esc(formatDateTime(detail.ok_date)) + '</strong></div>',
            '<div class="app-technical-status-modal__fact"><span>Last changed fields</span><strong>' + esc(changedFields) + '</strong></div>',
            '</div>',
            '<div class="app-technical-status-modal__note"><span>Note</span><p>' + esc(detail.note || 'No note added.') + '</p></div>',
            imagePreview,
            fileLink
        ].join('');

        technicalStatusModalBody.querySelector('.app-technical-status-modal__image img')?.addEventListener('error', event => {
            event.currentTarget.closest('.app-technical-status-modal__image')?.remove();
        }, { once: true });

        technicalStatusModalTrigger = trigger || null;
        technicalStatusModal.classList.add('is-open');
        technicalStatusModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('app-technical-status-modal-open');
        technicalStatusModal.querySelector('[data-technical-status-close]')?.focus();
    }

    function closeTechnicalStatusModal() {
        if (!technicalStatusModal?.classList.contains('is-open')) {
            return;
        }

        technicalStatusModal.classList.remove('is-open');
        technicalStatusModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('app-technical-status-modal-open');
        technicalStatusModalTrigger?.focus();
        technicalStatusModalTrigger = null;
    }

    function renderRejectStatus(rejectStatus) {
        if (!stockDonut || !stockTotal || !stockCenterLabel || !stockList) {
            return;
        }

        const items = Array.isArray(rejectStatus?.items) ? rejectStatus.items.filter(item => Number(item.value || 0) > 0) : [];
        const itemTotal = items.reduce((sum, item) => sum + Number(item.value || 0), 0);
        const totalRejected = Number(rejectStatus?.total_rejected ?? itemTotal);
        const chartTotal = totalRejected > 0 ? totalRejected : itemTotal;
        const unit = rejectStatus?.unit || 'Pcs';

        stockTotal.textContent = formatNumber(totalRejected);
        stockCenterLabel.textContent = 'Total reject';

        if (!items.length || chartTotal <= 0) {
            stockDonut.style.setProperty('--stock-chart', 'conic-gradient(#e5e7eb 0 100%)');
            stockList.innerHTML = '<li class="app-report-muted">No piece rejects found for this order.</li>';
            return;
        }

        const stockColorContext = buildStockColorContext(items);
        let cursor = 0;
        const segments = items.map((item, index) => {
            const value = Number(item.value || 0);
            const start = cursor;
            const end = cursor + ((value / chartTotal) * 100);
            const color = stockColor(item, index, stockColorContext);
            cursor = end;
            return color + ' ' + start.toFixed(4) + '% ' + end.toFixed(4) + '%';
        });

        stockDonut.style.setProperty('--stock-chart', 'conic-gradient(' + segments.join(', ') + ')');
        stockList.innerHTML = items.map((item, index) => {
            const value = Number(item.value || 0);
            const color = stockColor(item, index, stockColorContext);

            return [
                '<li>',
                '<span class="app-stock-dot" style="--stock-color:' + esc(color) + '"></span>',
                '<span>' + esc(item.label || '--') + '</span>',
                '<span class="app-stock-value">' + esc(formatQty(value, unit)) + '</span>',
                '</li>'
            ].join('');
        }).join('');
    }

    function renderProgressStatus(rows) {
        if (!progressList) {
            return;
        }

        if (!Array.isArray(rows) || !rows.length) {
            progressList.innerHTML = '<li class="app-report-muted">No department sent status found for this order.</li>';
            return;
        }

        const colorContext = buildStockColorContext(rows.map(row => ({
            key: 'department-' + (row.department_id || ''),
            color_index: row.workflow_order
        })));

        progressList.innerHTML = rows.map((row, index) => {
            const percentage = Math.max(0, Number(row.percentage || 0));
            const percentageBar = Math.min(100, percentage);
            const percentageOverfill = Math.min(100, Math.max(0, percentage - 100));
            const colorItem = {
                key: 'department-' + (row.department_id || ''),
                color_index: row.workflow_order
            };
            const color = stockColor(colorItem, index, colorContext);

            return [
                '<li>',
                '<span class="app-stock-dot" style="--stock-color:' + esc(color) + '"></span>',
                '<span class="app-progress-list__main">',
                '<span class="app-progress-list__name">' + esc(row.department_name || '--') + '</span>',
                '<span class="app-progress-list__bar" aria-label="' + esc((row.department_name || 'Department') + ' sent status progress') + '">',
                '<span style="width:' + esc(percentageBar) + '%"></span>',
                '<span class="app-progress-list__bar-overfill" style="width:' + esc(percentageOverfill) + '%"></span>',
                '</span>',
                '</span>',
                '<span class="app-progress-list__value">' + esc(formatQty(row.target_achieved_actual, row.sent_unit || 'Pcs').replace(/\\s+(?:Pcs|KG)$/, '')) + ' (' + esc(formatTargetFillupPercent(percentage)) + ')</span>',
                '</li>'
            ].join('');
        }).join('');
    }

    function renderExternalActivities(externalActivities) {
        if (!externalActivitiesList) {
            return;
        }

        const groups = Array.isArray(externalActivities?.groups) ? externalActivities.groups : [];

        if (!groups.length) {
            stopExternalActivitiesCountdown();
            externalActivitiesList.innerHTML = '<div class="app-report-muted">No external activities found for this order.</div>';
            return;
        }

        function totalsMarkup(totals, variant) {
            const totalClass = variant === 'purpose' ? ' is-purpose-total' : ' is-organization-total';

            return (Array.isArray(totals) ? totals : []).map(total => {
                const unit = total.unit === 'KG' ? 'KG' : 'Pcs';
                const unitLabel = variant === 'purpose' || unit === 'KG' ? unit : 'Piece';
                const sentValue = Number(total.sent_qty || 0);
                const sent = formatQty(sentValue, unit).replace(/\s+(?:Pcs|KG)$/, '');
                const receivedValue = Number(total.received_qty || 0);
                const received = formatQty(receivedValue, unit).replace(/\s+(?:Pcs|KG)$/, '');
                const processLossValue = Number(total.process_loss || 0);
                const processGainValue = Number(total.process_gain || 0);
                const processLoss = formatQty(processLossValue, unit).replace(/\s+(?:Pcs|KG)$/, '');
                const processGain = formatQty(processGainValue, unit).replace(/\s+(?:Pcs|KG)$/, '');
                const processLossPercentage = variancePercentageMarkup(processLossValue, receivedValue);
                const processGainPercentage = variancePercentageMarkup(processGainValue, receivedValue);
                const due = formatQty(total.due_qty, unit).replace(/\s+(?:Pcs|KG)$/, '');
                const dueClass = Number(total.due_qty || 0) > 0 ? 'is-due' : 'is-clear';
                const metrics = [
                    '<span class="app-external-total__metric"><span>Sent Outside</span><strong>' + esc(sent) + '</strong></span>',
                    '<span class="app-external-total__metric"><span>Received</span><strong>' + esc(received) + '</strong></span>'
                ];

                if (processLossValue > 0) {
                    metrics.push('<span class="app-external-total__metric is-loss"><span>Loss</span><strong>' + esc(processLoss) + processLossPercentage + '</strong></span>');
                }

                if (processGainValue > 0) {
                    metrics.push('<span class="app-external-total__metric is-gain"><span>Gain</span><strong>' + esc(processGain) + processGainPercentage + '</strong></span>');
                }

                metrics.push('<span class="app-external-total__metric ' + dueClass + '"><span>Due</span><strong>' + esc(due) + '</strong></span>');

                return [
                    '<div class="app-external-total' + totalClass + '" style="--external-total-metrics:' + esc(String(metrics.length)) + '">',
                    '<span class="app-external-total__unit">' + esc(unitLabel) + '</span>',
                    metrics.join(''),
                    '</div>'
                ].join('');
            }).join('');
        }

        function variancePercentageMarkup(varianceValue, receivedValue) {
            if (receivedValue <= 0) {
                return '';
            }

            const percentage = (varianceValue / receivedValue) * 100;
            const formattedPercentage = percentage.toLocaleString(undefined, {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2
            });

            return '<small class="app-external-total__percentage">(' + esc(formattedPercentage) + '%)</small>';
        }

        externalActivitiesList.innerHTML = groups.map(group => {
            const organizations = Array.isArray(group.organizations) ? group.organizations : [];
            const deadlineDate = group.deadline_date ? formatDate(group.deadline_date) : '--';
            const secondsLeft = group.seconds_left === null || group.seconds_left === undefined || group.seconds_left === ''
                ? null
                : Number(group.seconds_left);
            const deadlineLabel = externalActivityCountdownLabel(secondsLeft);
            const deadlineClass = externalActivityCountdownClass(secondsLeft);
            const countdownAttributes = Number.isFinite(secondsLeft)
                ? ' data-external-countdown data-seconds-left="' + esc(Math.floor(secondsLeft)) + '"'
                : '';
            const purposeClass = String(group.key || '').replace(/[^a-z0-9]+/gi, '-').toLowerCase();
            const purposeReportUrl = new URL(externalActivitiesReportUrl, window.location.href);
            purposeReportUrl.searchParams.set('order_id', String(selectedOrderId || ''));
            purposeReportUrl.searchParams.set('purpose', String(group.key || ''));
            purposeReportUrl.searchParams.delete('organization');
            const purposeReportLink = canViewExternalActivitiesReport
                ? '<a class="app-report-card__button app-external-purpose-section__report-link" href="' + esc(purposeReportUrl.toString()) + '">Full Report</a>'
                : '';
            const purposeReportFooter = purposeReportLink
                ? '<div class="app-external-purpose-section__report-footer">' + purposeReportLink + '</div>'
                : '';
            const purposeTotalsMarkup = Array.isArray(group.totals) && group.totals.length
                ? totalsMarkup(group.totals, 'purpose')
                : '<div class="app-external-purpose-section__summary-empty">No transactions yet</div>';
            const organizationsMarkup = organizations.length ? organizations.map(item => {
                const reportUrl = new URL(externalActivitiesReportUrl, window.location.href);
                reportUrl.searchParams.set('order_id', String(selectedOrderId || ''));
                reportUrl.searchParams.set('organization', String(item.organization_name || ''));
                reportUrl.searchParams.set('purpose', String(group.key || ''));
                const tagName = canViewExternalActivitiesReport ? 'a' : 'article';
                const linkAttributes = canViewExternalActivitiesReport
                    ? ' href="' + esc(reportUrl.toString()) + '" aria-label="View ' + esc(group.label || '') + ' activity details for ' + esc(item.organization_name || '') + '"'
                    : '';

                return [
                    '<' + tagName + ' class="app-external-activity"' + linkAttributes + '>',
                    '<div class="app-external-activity__head">',
                    '<div class="app-external-activity__identity">',
                    '<span class="app-external-activity__name">' + esc(item.organization_name || '--') + '</span>',
                    '</div>',
                    '</div>',
                    '<div class="app-external-activity__totals">' + totalsMarkup(item.totals, 'organization') + '</div>',
                    '</' + tagName + '>'
                ].join('');
            }).join('') : '<div class="app-external-purpose-section__organizations-empty">No organization transactions recorded for this purpose.</div>';

            return [
                '<section class="app-external-purpose-section is-' + esc(purposeClass) + '">',
                '<div class="app-external-purpose-section__head">',
                '<div class="app-external-purpose-section__title">',
                '<div class="app-external-purpose-section__title-copy">',
                '<h3>' + esc(group.label || '--') + '</h3>',
                '<span class="app-external-purpose-section__eyebrow">Deadline: ' + esc(deadlineDate) + '</span>',
                '</div>',
                '<div class="app-external-purpose-section__actions">',
                '<span class="app-external-purpose-countdown ' + esc(deadlineClass) + '"' + countdownAttributes + '>' + esc(deadlineLabel) + '</span>',
                '</div>',
                '</div>',
                '<div class="app-external-purpose-section__summary">',
                '<span class="app-external-purpose-section__summary-label">Total</span>',
                '<div class="app-external-purpose-section__totals">' + purposeTotalsMarkup + '</div>',
                '</div>',
                '</div>',
                '<div class="app-external-purpose-section__organizations">' + organizationsMarkup + '</div>',
                purposeReportFooter,
                '</section>'
            ].join('');
        }).join('');

        startExternalActivitiesCountdown();
    }

    function externalActivityCountdownLabel(secondsLeft) {
        if (secondsLeft === null || secondsLeft === undefined || secondsLeft === '' || !Number.isFinite(Number(secondsLeft))) {
            return 'No deadline';
        }

        const seconds = Number(secondsLeft);

        if (seconds <= 0) {
            return 'Time Up';
        }

        const totalMinutes = Math.floor(seconds / 60);
        const days = Math.floor(totalMinutes / 1440);
        const hours = Math.floor((totalMinutes % 1440) / 60);
        const minutes = totalMinutes % 60;
        const value = days + 'd ' + String(hours).padStart(2, '0') + 'h ' + String(minutes).padStart(2, '0') + 'm';

        return value;
    }

    function externalActivityCountdownClass(secondsLeft) {
        if (secondsLeft === null || secondsLeft === undefined || secondsLeft === '' || !Number.isFinite(Number(secondsLeft))) {
            return '';
        }

        const seconds = Number(secondsLeft);

        if (seconds <= 0) {
            return 'is-time_up';
        }

        if (seconds <= 86400) {
            return 'is-critical';
        }

        if (seconds <= 259200) {
            return 'is-urgent';
        }

        if (seconds <= 604800) {
            return 'is-warning';
        }

        return 'is-on-track';
    }

    function syncExternalActivitiesCountdowns() {
        if (!externalActivitiesList) {
            return;
        }

        let hasActiveCountdown = false;

        externalActivitiesList.querySelectorAll('[data-external-countdown]').forEach(countdown => {
            const secondsLeft = Number(countdown.dataset.secondsLeft);

            if (!Number.isFinite(secondsLeft)) {
                return;
            }

            const nextSecondsLeft = Math.max(0, secondsLeft - 1);
            countdown.dataset.secondsLeft = String(nextSecondsLeft);
            countdown.textContent = externalActivityCountdownLabel(nextSecondsLeft);
            countdown.className = 'app-external-purpose-countdown ' + externalActivityCountdownClass(nextSecondsLeft);

            if (nextSecondsLeft > 0) {
                hasActiveCountdown = true;
            }
        });

        if (!hasActiveCountdown) {
            stopExternalActivitiesCountdown();
        }
    }

    function stopExternalActivitiesCountdown() {
        if (externalActivitiesCountdownTimer) {
            window.clearInterval(externalActivitiesCountdownTimer);
            externalActivitiesCountdownTimer = null;
        }
    }

    function startExternalActivitiesCountdown() {
        stopExternalActivitiesCountdown();

        const countdowns = externalActivitiesList?.querySelectorAll('[data-external-countdown]');
        const hasActiveCountdown = Array.from(countdowns || []).some(countdown => Number(countdown.dataset.secondsLeft) > 0);

        if (!hasActiveCountdown) {
            return;
        }

        externalActivitiesCountdownTimer = window.setInterval(syncExternalActivitiesCountdowns, 1000);
    }

    function accessoriesDeadlineClass(daysLeft) {
        if (daysLeft === null || daysLeft === undefined || daysLeft === '') {
            return '';
        }

        const days = Number(daysLeft);

        if (days < 0) {
            return ' is-time_up';
        }

        if (days <= 3) {
            return ' is-due-soon';
        }

        return ' is-complete';
    }

    function accessoriesDeadlineLabel(daysLeft) {
        if (daysLeft === null || daysLeft === undefined || daysLeft === '') {
            return 'No deadline';
        }

        const days = Number(daysLeft);

        if (days < 0) {
            return formatNumber(Math.abs(days)) + ' day late';
        }

        if (days === 0) {
            return 'Today';
        }

        if (days === 1) {
            return '1 day left';
        }

        return formatNumber(days) + ' days left';
    }

    function renderAccessoriesStock(accessoriesStock) {
        if (!accessoriesStockList) {
            return;
        }

        const items = Array.isArray(accessoriesStock?.items) ? accessoriesStock.items : [];

        if (!items.length) {
            accessoriesStockList.innerHTML = '<div class="app-report-muted">No accessories found for this order.</div>';
            return;
        }

        const totalRequired = items.reduce((total, item) => total + Number(item?.required_qty || 0), 0);
        const totalStock = items.reduce((total, item) => total + Number(item?.stock || 0), 0);
        const progressPct = totalRequired > 0 ? Math.max(0, (totalStock / totalRequired) * 100) : 0;
        const progressBarPct = Math.min(100, progressPct);
        const progressMarkup = [
            '<div class="app-accessories-stock-progress">',
            '<div class="app-accessories-stock-progress__top">',
            '<span class="app-accessories-stock-progress__meta">' + esc(formatNumber(totalStock)) + ' / ' + esc(formatNumber(totalRequired)) + ' Pcs (' + esc(formatTargetFillupPercent(progressPct)) + ')</span>',
            '</div>',
            '<div class="app-accessories-stock-progress__track"><span class="app-accessories-stock-progress__bar" style="width:' + esc(progressBarPct) + '%"></span></div>',
            '</div>'
        ].join('');

        accessoriesStockList.innerHTML = progressMarkup + items.map(item => {
            const stock = Number(item?.stock || 0);
            const deadlineDate = item?.deadline_date ? formatDate(item.deadline_date) : '--';
            const deadlineLabel = accessoriesDeadlineLabel(item?.days_left);
            const deadlineClass = accessoriesDeadlineClass(item?.days_left);

            return [
                '<div class="app-accessories-stock-item">',
                '<div class="app-accessories-stock-item__name"><strong>Accessory</strong>' + esc(item?.accessory_name || '--') + '</div>',
                '<div class="app-accessories-stock-item__stock">' + esc(formatNumber(stock)) + ' Pcs</div>',
                '<div class="app-accessories-stock-item__deadline">',
                '<span class="app-accessories-stock-item__date">' + esc(deadlineDate) + '</span>',
                '<span class="app-accessories-stock-item__meta' + deadlineClass + '">' + esc(deadlineLabel) + '</span>',
                '</div>',
                '</div>'
            ].join('');
        }).join('');
    }

    function fmtKg(value) {
        return Number(value || 0).toLocaleString(undefined, {
            minimumFractionDigits: 0,
            maximumFractionDigits: 1
        });
    }

    function selectedOrderText() {
        const order = latestOrderSelectorOptions.find(item => Number(item.id || 0) === Number(selectedOrderId || 0));

        if (!order) {
            return selectedOrderId ? 'Selected order #' + selectedOrderId : 'Select an order';
        }

        return [order.order_number, order.reference_number, order.buyer_name].filter(Boolean).join(' / ') || 'Selected order';
    }

    function selectedOrderRequiredFabricKg() {
        const order = latestOrderSelectorOptions.find(item => Number(item.id || 0) === Number(selectedOrderId || 0));

        return Number(
            order?.required_fabric_qty
            || latestSelectedOrderSummary?.required_fabric_qty
            || order?.required_fabric_kg
            || order?.fabric_required_kg
            || order?.fabric_kg
            || 0
        );
    }

    function renderYarnReportFooter(requiredFabricKg, totalMadeKg) {
        if (!yarnReportFooter) {
            return;
        }

        yarnReportFooter.innerHTML = [
            '<div class="app-yarn-report-footer-metric"><strong>' + esc(fmtKg(requiredFabricKg)) + ' KG</strong><span>Total required fabric kg</span></div>',
            '<div class="app-yarn-report-footer-metric is-made"><span class="app-yarn-report-info" tabindex="0" data-tip="This total fabric made is: from (knitting in factory) + (knitting outside factory)">i</span><strong>' + esc(fmtKg(totalMadeKg)) + ' KG</strong><span class="app-yarn-report-footer-label">Total fabric made</span></div>'
        ].join('');
    }

    function renderYarnReportLoading() {
        if (!yarnReport) {
            return;
        }

        if (yarnReportOrderMeta) {
            yarnReportOrderMeta.textContent = selectedOrderText();
        }

        yarnReport.innerHTML = '<div class="app-report-muted">Loading yarn report...</div>';
        renderYarnReportFooter(0, 0);
    }

    async function loadYarnReportCard() {
        if (!yarnReport) {
            return;
        }

        const requestId = ++latestYarnReportRequest;
        renderYarnReportLoading();

        try {
            const [stock, useEntries, outsideKnittingJobs, yarnRequirements] = await Promise.all([
                api('/yarn/stock'),
                selectedOrderId ? api('/yarn/stock/use-history') : Promise.resolve([]),
                selectedOrderId ? api('/yarn/outside-knitting') : Promise.resolve([]),
                selectedOrderId ? api('/order-yarn-requirements/' + encodeURIComponent(selectedOrderId)) : Promise.resolve({ items: [] }),
            ]);

            if (requestId !== latestYarnReportRequest) {
                return;
            }

            renderYarnReportCard(stock, useEntries, outsideKnittingJobs, yarnRequirements);
        } catch (error) {
            if (requestId !== latestYarnReportRequest) {
                return;
            }

            yarnReport.innerHTML = '<div class="app-report-muted">Could not load yarn report: ' + esc(error.message || 'Request failed') + '</div>';
            requestAnimationFrame(updateMasonryGrid);
        }
    }

    function sameOrderId(value) {
        return Number(value || 0) === Number(selectedOrderId || 0);
    }

    function yarnReportUseData(useEntries) {
        const entries = (Array.isArray(useEntries) ? useEntries : []).filter(entry => sameOrderId(entry.order_id));
        const yarnTotals = {};
        const transactionGroups = {};

        entries.forEach(entry => {
            const txKey = entry.transaction_id || entry.tx_number || 'entry-' + (entry.id || Math.random());

            if (!transactionGroups[txKey]) {
                transactionGroups[txKey] = {
                    fabric_kg: Number(entry.fabric_used_kg || 0),
                    process_loss_kg: Number(entry.process_loss_kg || 0),
                    entries: [],
                };
            }

            transactionGroups[txKey].entries.push(entry);
        });

        Object.values(transactionGroups).forEach(group => {
            const txYarnTotal = group.entries.reduce((total, entry) => total + Number(entry.quantity_kg || 0), 0);

            group.entries.forEach(entry => {
                const key = entry.yarn_type_id || entry.yarn_name || 'unknown';

                if (!yarnTotals[key]) {
                    yarnTotals[key] = {
                        yarn_type_id: entry.yarn_type_id || '',
                        name: entry.yarn_name || 'Yarn',
                        used_kg: 0,
                        produced_fabric_kg: 0,
                    };
                }

                const usedKg = Number(entry.quantity_kg || 0);
                yarnTotals[key].used_kg += usedKg;
                yarnTotals[key].produced_fabric_kg += txYarnTotal > 0
                    ? Number(group.fabric_kg || 0) * (usedKg / txYarnTotal)
                    : 0;
            });
        });

        return {
            rows: sortYarnList(Object.values(yarnTotals)),
            total_used_kg: Object.values(yarnTotals).reduce((total, item) => total + item.used_kg, 0),
            total_produced_fabric_kg: Object.values(transactionGroups).reduce((total, group) => total + Number(group.fabric_kg || 0), 0),
            total_process_loss_kg: Object.values(transactionGroups).reduce((total, group) => total + Number(group.process_loss_kg || 0), 0),
        };
    }

    function outsideKnittingYarnSummary(job) {
        if (Array.isArray(job?.yarn_totals) && job.yarn_totals.length) {
            return sortYarnList(job.yarn_totals.map(item => ({
                name: item.yarn_name || 'Unknown yarn',
                quantity: Number(item.quantity_kg || 0),
            })));
        }

        const totals = {};

        (job?.items || []).forEach(item => {
            const key = item.yarn_type_id || item.yarn_name || 'unknown';

            if (!totals[key]) {
                totals[key] = {
                    name: item.yarn_name || 'Unknown yarn',
                    quantity: 0,
                };
            }

            totals[key].quantity += Number(item.quantity_kg || 0);
        });

        return sortYarnList(Object.values(totals));
    }

    function yarnReportOutsideKnittingData(outsideKnittingJobs) {
        const jobs = (Array.isArray(outsideKnittingJobs) ? outsideKnittingJobs : [])
            .filter(job => sameOrderId(job.order_id) && String(job.status || '').toLowerCase() !== 'voided')
            .sort((a, b) => String(b.sent_at || b.created_at || '').localeCompare(String(a.sent_at || a.created_at || '')));
        const totals = {
            job_number: 'All Outside Knitting Together',
            external_organization_name: jobs.length + ' job' + (jobs.length === 1 ? '' : 's'),
            status: 'Total',
            total_yarn_kg: 0,
            produced_fabric_kg: 0,
            manual_process_loss_kg: 0,
            unmatched_kg: 0,
            yarns: {},
        };

        jobs.forEach(job => {
            totals.total_yarn_kg += Number(job.total_yarn_kg || 0);
            totals.produced_fabric_kg += Number(job.produced_fabric_kg || 0);
            totals.manual_process_loss_kg += Number(job.manual_process_loss_kg || 0);
            totals.unmatched_kg += Number(job.unmatched_kg || 0);

            outsideKnittingYarnSummary(job).forEach(item => {
                const key = item.name || 'Unknown yarn';

                if (!totals.yarns[key]) {
                    totals.yarns[key] = { name: key, quantity: 0 };
                }

                totals.yarns[key].quantity += Number(item.quantity || 0);
            });
        });

        return {
            jobs,
            total: {
                ...totals,
                yarn_totals: sortYarnList(Object.values(totals.yarns)),
            },
        };
    }

    function outsideKnittingMarkup(job, isTotal) {
        const yarns = isTotal ? sortYarnList(job.yarn_totals || []) : outsideKnittingYarnSummary(job);
        const knittingTitle = job.job_number || 'Outside Knitting';
        const organization = job.external_organization_name || '-';
        const status = job.status || '-';
        const totalClass = isTotal ? ' app-outside-knitting-total' : '';
        const tagName = !isTotal && canViewYarnOutsideKnittingReport ? 'a' : 'article';
        const jobReportUrl = !isTotal && canViewYarnOutsideKnittingReport
            ? new URL(yarnOutsideKnittingReportUrl, window.location.href)
            : null;

        if (jobReportUrl) {
            jobReportUrl.searchParams.set('order_id', String(job.order_id || selectedOrderId || ''));
            jobReportUrl.searchParams.set('job_id', String(job.id || ''));
        }

        return [
            '<' + tagName + ' class="app-outside-knitting-job' + totalClass + '"' + (jobReportUrl ? ' href="' + esc(jobReportUrl.toString()) + '" aria-label="View Outside Knitting report for ' + esc(knittingTitle) + '"' : '') + '>',
            '<div class="app-outside-knitting-job__head">',
            '<div class="app-outside-knitting-job__title">',
            '<strong>' + esc(knittingTitle) + '</strong>',
            '<span>' + esc(organization) + '</span>',
            '</div>',
            '<span class="app-outside-knitting-job__status">' + esc(status) + '</span>',
            '</div>',
            '<div class="app-outside-knitting-yarns">',
            yarns.map(item => '<span class="app-outside-knitting-yarn">' + esc(item.name || 'Yarn') + ' <span>' + esc(fmtKg(item.quantity)) + ' KG</span></span>').join('') || '<span class="app-report-muted">No yarn sent</span>',
            '</div>',
            '<div class="app-outside-knitting-metrics">',
            '<div><strong>' + esc(fmtKg(job.total_yarn_kg)) + ' KG</strong><span>Total sent</span></div>',
            '<div><strong>' + esc(fmtKg(job.produced_fabric_kg)) + ' KG</strong><span>Receive fabric</span></div>',
            '<div><strong>' + esc(fmtKg(job.manual_process_loss_kg)) + ' KG</strong><span>Total loss</span></div>',
            '<div><strong>' + esc(fmtKg(job.unmatched_kg)) + ' KG</strong><span>Unmatched balance</span></div>',
            '</div>',
            '</' + tagName + '>'
        ].join('');
    }

    function renderYarnReportCard(stock, useEntries, outsideKnittingJobs, yarnRequirements) {
        if (!yarnReport) {
            return;
        }

        if (yarnReportOrderMeta) {
            yarnReportOrderMeta.textContent = selectedOrderText();
        }

        const yarnTypes = (Array.isArray(stock) ? stock : []).filter(yarn => !yarn.is_voided);
        const stockMarkup = yarnTypes.length
            ? yarnTypes.map(yarn => {
                const stockKg = Number(yarn.stock_kg || 0);
                const stockClass = stockKg < 100 ? ' is-critical' : (stockKg < 200 ? ' is-low' : '');
                const stockHistoryUrl = canViewYarnStockHistoryReport
                    ? new URL(yarnStockHistoryReportUrl, window.location.href)
                    : null;
                const tagName = stockHistoryUrl ? 'a' : 'div';

                if (stockHistoryUrl) {
                    stockHistoryUrl.searchParams.set('yarn_type_id', String(yarn.id || yarn.yarn_type_id || ''));
                }

                return [
                '<' + tagName + ' class="app-yarn-stock-pill' + stockClass + '"' + (stockHistoryUrl ? ' href="' + esc(stockHistoryUrl.toString()) + '" aria-label="View stock history for ' + esc(yarn.name || 'Yarn') + '"' : '') + '>',
                '<strong title="' + esc(yarn.name || 'Yarn') + '">' + esc(yarn.name || 'Yarn') + '</strong>',
                '<span>' + esc(fmtKg(yarn.stock_kg)) + ' KG</span>',
                '<small>History</small>',
                '</' + tagName + '>'
                ].join('');
            }).join('')
            : '<div class="app-report-muted">No yarn stock found.</div>';
        const useData = selectedOrderId ? yarnReportUseData(useEntries) : { rows: [], total_used_kg: 0, total_produced_fabric_kg: 0, total_process_loss_kg: 0 };
        const requirementRows = sortYarnList(Array.isArray(yarnRequirements?.items) ? yarnRequirements.items : []);
        const requirementTotal = requirementRows.reduce((total, item) => total + Number(item.required_qty || 0), 0);
        const requiredUsedTotal = requirementRows.reduce((total, item) => {
            const usedRow = useData.rows.find(row => String(row.yarn_type_id || '') === String(item.yarn_type_id || ''));

            return total + Number(usedRow?.used_kg || 0);
        }, 0);
        const requiredFabricTotal = requirementRows.reduce((total, item) => {
            const usedRow = useData.rows.find(row => String(row.yarn_type_id || '') === String(item.yarn_type_id || ''));

            return total + Number(usedRow?.produced_fabric_kg || 0);
        }, 0);
        const requirementRowsMarkup = requirementRows.length
            ? requirementRows.map(item => {
                const usedRow = useData.rows.find(row => String(row.yarn_type_id || '') === String(item.yarn_type_id || ''));
                const usedKg = Number(usedRow?.used_kg || 0);

                return [
                '<div class="app-yarn-use-row is-required">',
                '<span class="app-yarn-use-row__name">' + esc(item.yarn_name || 'Yarn') + '</span>',
                '<span class="app-yarn-use-row__metric"><strong>' + esc(fmtKg(usedKg)) + ' KG</strong><span>Used yarn</span></span>',
                '</div>'
                ].join('');
            }).join('')
            : '<div class="app-report-muted">' + (selectedOrderId ? 'No type-wise required yarn quantity added for this order.' : 'Select an order to view required yarn.') + '</div>';
        const requirementChipsMarkup = requirementRows.length
            ? '<div class="app-yarn-report-required-chips">' + requirementRows.map(item => (
                '<span class="app-yarn-report-required-chip"><span title="' + esc(item.yarn_name || 'Yarn') + '">' + esc(item.yarn_name || 'Yarn') + '</span><strong>' + esc(fmtKg(item.required_qty)) + ' KG required</strong></span>'
            )).join('') + '</div>'
            : '';
        const outsideKnittingData = selectedOrderId ? yarnReportOutsideKnittingData(outsideKnittingJobs) : { jobs: [], total: null };
        const outsideKnittingMarkupHtml = outsideKnittingData.jobs.length
            ? (outsideKnittingData.jobs.length > 1 ? outsideKnittingMarkup(outsideKnittingData.total, true) : '') + outsideKnittingData.jobs.map(job => outsideKnittingMarkup(job, false)).join('')
            : '<div class="app-report-muted">' + (selectedOrderId ? 'No Outside Knitting found for this order.' : 'Select an order to view Outside Knitting.') + '</div>';
        const totalRequiredFabricKg = selectedOrderId ? selectedOrderRequiredFabricKg() : 0;
        const totalFabricMadeKg = Number(useData.total_produced_fabric_kg || 0) + Number(outsideKnittingData.total?.produced_fabric_kg || 0);
        const usedKnittingReportUrl = canViewYarnUsedKnittingReport && selectedOrderId
            ? new URL(yarnUsedKnittingReportUrl, window.location.href)
            : null;

        if (usedKnittingReportUrl) {
            usedKnittingReportUrl.searchParams.set('order_id', String(selectedOrderId || ''));
        }

        yarnReport.innerHTML = [
            '<div class="app-yarn-stock-strip"><h4>Current Stock</h4>' + stockMarkup + '</div>',
            '<div class="app-yarn-report-selected-order"><div class="app-yarn-report-selected-order__main"><span>Selected order</span><strong>' + esc(selectedOrderText()) + '</strong></div>' + requirementChipsMarkup + '</div>',
            '<div class="app-yarn-report-body">',
            '<section class="app-yarn-report-panel app-yarn-report-panel-left">',
            '<div class="app-yarn-report-panel__head"><div><h3>Yarn used by Knitting</h3><span>Selected order</span></div>' + (usedKnittingReportUrl ? '<a class="app-report-card__button" href="' + esc(usedKnittingReportUrl.toString()) + '">Full Report</a>' : '') + '</div>',
            '<div class="app-yarn-report-summary">',
            // '<div><strong>' + esc(fmtKg(requirementTotal)) + ' KG</strong><span>Total yarn required</span></div>',
            '<div><strong>' + esc(fmtKg(requiredUsedTotal)) + ' KG</strong><span>Total yarn used</span></div>',
            '<div><strong>' + esc(fmtKg(requiredFabricTotal)) + ' KG</strong><span>Total fabric made</span></div>',
            '<div><strong>' + esc(fmtKg(useData.total_process_loss_kg)) + ' KG</strong><span>Process loss</span></div>',
            '</div>',
            '<div class="app-yarn-report-subhead">Required yarn types <span>Used yarn</span></div>',
            '<div class="app-yarn-use-list">' + requirementRowsMarkup + '</div>',
            '</section>',
            '<section class="app-yarn-report-panel app-yarn-report-panel-right">',
            '<div class="app-yarn-report-panel__head"><h3>Outside Knitting</h3><span>External activities</span></div>',
            '<div class="app-outside-knitting-list">' + outsideKnittingMarkupHtml + '</div>',
            '</section>',
            '</div>'
        ].join('');

        renderYarnReportFooter(totalRequiredFabricKg, totalFabricMadeKg);
        requestAnimationFrame(updateMasonryGrid);
    }

    function buildStockColorContext(items) {
        const departmentMaxIndex = items.reduce((max, item) => {
            const key = String(item?.key || '');

            if (key.indexOf('department-') !== 0 || !Number.isFinite(Number(item?.color_index))) {
                return max;
            }

            return Math.max(max, Math.max(0, Number(item.color_index) - 1));
        }, -1);
        const nextColorByKey = {};
        let nextColorIndex = departmentMaxIndex + 1;

        items.forEach(item => {
            const key = String(item?.key || '');

            if (!key || stockFixedColors[key] || key.indexOf('department-') === 0 || nextColorByKey[key] !== undefined) {
                return;
            }

            nextColorByKey[key] = nextColorIndex;
            nextColorIndex += 1;
        });

        return nextColorByKey;
    }

    function stockColor(item, index, colorContext) {
        const key = String(item?.key || '');

        if (stockFixedColors[key]) {
            return stockFixedColors[key];
        }

        if (key.indexOf('department-') === 0 && Number.isFinite(Number(item?.color_index))) {
            const colorIndex = Math.max(0, Number(item.color_index) - 1);
            return stockColors[colorIndex] || departmentFallbackColor(colorIndex);
        }

        const colorIndex = Number.isFinite(Number(colorContext?.[key])) ? Number(colorContext[key]) : index;

        return stockColors[colorIndex] || departmentFallbackColor(colorIndex);
    }

    function departmentFallbackColor(index) {
        const safeHues = [220, 188, 265, 96, 172, 245, 198, 145, 285, 205, 112, 235, 182, 155, 275, 215];
        const cycle = Math.floor(index / safeHues.length);
        const hue = (safeHues[index % safeHues.length] + (cycle * 9)) % 360;
        const lightness = cycle % 2 ? 36 : 50;

        return 'hsl(' + hue + 'deg 88% ' + lightness + '%)';
    }

    function renderProductionPerformance(performance) {
        latestProductionPerformance = performance;
        const days = Array.isArray(performance?.days) ? performance.days : [];

        if (!productionPerformanceSvg || !days.length) {
            return;
        }

        const svgBounds = productionPerformanceSvg.getBoundingClientRect();
        const width = Math.max(320, Math.round(svgBounds.width || productionPerformanceChart.clientWidth || 520));
        const height = Math.max(210, Math.round(svgBounds.height || 210));
        const visibleDayCount = productionPerformanceDayCount(width, days.length);
        const visibleDays = days.slice(-visibleDayCount);
        const pad = { top: 22, right: 18, bottom: 38, left: 18 };
        const maxValue = Math.max(1, ...visibleDays.map(day => Number(day.value || 0)));
        const step = visibleDays.length > 1 ? (width - pad.left - pad.right) / (visibleDays.length - 1) : 0;
        const yFor = value => pad.top + (height - pad.top - pad.bottom) * (1 - (Number(value || 0) / maxValue));
        const points = visibleDays.map((day, index) => ({
            x: pad.left + (step * index),
            y: yFor(day.value),
            date: day.date,
            label: day.label,
            value: Number(day.value || 0)
        }));
        const linePath = points.map((point, index) => (index ? 'L' : 'M') + point.x.toFixed(2) + ' ' + point.y.toFixed(2)).join(' ');
        const areaPath = linePath + ' L ' + points[points.length - 1].x.toFixed(2) + ' ' + (height - pad.bottom) + ' L ' + points[0].x.toFixed(2) + ' ' + (height - pad.bottom) + ' Z';
        const zones = points.map((point, index) => {
            const left = index === 0 ? 0 : (points[index - 1].x + point.x) / 2;
            const right = index === points.length - 1 ? width : (point.x + points[index + 1].x) / 2;

            return '<rect class="app-line-hover-zone" data-index="' + index + '" x="' + left.toFixed(2) + '" y="0" width="' + Math.max(1, right - left).toFixed(2) + '" height="' + height + '" fill="transparent"></rect>';
        }).join('');
        const rotateLabels = step < 42;
        const xLabels = points.map((point, index) => {
            const label = esc(formatChartDayLabel(point.date));

            if (rotateLabels) {
                return '<text x="' + point.x.toFixed(2) + '" y="' + (height - 6) + '" text-anchor="end" fill="#94a3b8" font-size="10" font-weight="700" transform="rotate(-90 ' + point.x.toFixed(2) + ' ' + (height - 6) + ')">' + label + '</text>';
            }

            return '<text x="' + point.x.toFixed(2) + '" y="' + (height - 8) + '" text-anchor="middle" fill="#94a3b8" font-size="10" font-weight="700">' + label + '</text>';
        }).join('');

        productionPerformanceSvg.setAttribute('viewBox', '0 0 ' + width + ' ' + height);
        productionPerformanceSvg.setAttribute('preserveAspectRatio', 'none');
        productionPerformanceSvg.innerHTML = [
            '<defs>',
            '<linearGradient id="appProductionArea" x1="0" y1="0" x2="0" y2="1">',
            '<stop offset="0%" stop-color="#F59E0B" stop-opacity="0.28"></stop>',
            '<stop offset="100%" stop-color="#F59E0B" stop-opacity="0.02"></stop>',
            '</linearGradient>',
            '<filter id="appProductionGlow" x="-20%" y="-20%" width="140%" height="140%">',
            '<feGaussianBlur stdDeviation="3" result="blur"></feGaussianBlur>',
            '<feMerge><feMergeNode in="blur"></feMergeNode><feMergeNode in="SourceGraphic"></feMergeNode></feMerge>',
            '</filter>',
            '</defs>',
            '<path d="' + areaPath + '" fill="url(#appProductionArea)"></path>',
            '<line x1="' + pad.left + '" x2="' + (width - pad.right) + '" y1="' + (height - pad.bottom) + '" y2="' + (height - pad.bottom) + '" stroke="#e2e8f0" stroke-width="1"></line>',
            xLabels,
            '<path d="' + linePath + '" fill="none" stroke="#F59E0B" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" filter="url(#appProductionGlow)"></path>',
            points.map(point => '<circle cx="' + point.x.toFixed(2) + '" cy="' + point.y.toFixed(2) + '" r="3.5" fill="#fff" stroke="#F59E0B" stroke-width="2"></circle>').join(''),
            '<line id="app-production-hover-line" x1="0" x2="0" y1="0" y2="0" stroke="#ffa50d" stroke-width="1" stroke-dasharray="3 4" style="opacity:0;pointer-events:none"></line>',
            zones
        ].join('');

        productionPerformanceSvg.querySelectorAll('.app-line-hover-zone').forEach(zone => {
            zone.addEventListener('mouseenter', () => showProductionTooltip(points[Number(zone.dataset.index || 0)], height - pad.bottom));
            zone.addEventListener('mouseleave', hideProductionTooltip);
        });
    }

    function productionPerformanceDayCount(width, totalDays) {
        const targetPointGap = 48;
        const minDays = 10;
        const maxDays = 30;
        const calculatedDays = Math.floor(width / targetPointGap);

        return Math.max(minDays, Math.min(maxDays, totalDays, calculatedDays));
    }

    function formatChartDayLabel(dateValue) {
        const parts = String(dateValue || '').split('-');

        if (parts.length !== 3) {
            return dateValue || '';
        }

        return parts[2].padStart(2, '0') + '/' + parts[1].padStart(2, '0');
    }

    function showProductionTooltip(point, chartBottom) {
        if (!productionPerformanceTooltip || !point) {
            return;
        }

        const guide = productionPerformanceSvg?.querySelector('#app-production-hover-line');

        if (guide) {
            guide.setAttribute('x1', point.x.toFixed(2));
            guide.setAttribute('x2', point.x.toFixed(2));
            guide.setAttribute('y1', point.y.toFixed(2));
            guide.setAttribute('y2', chartBottom);
            guide.style.opacity = '1';
        }

        productionPerformanceTooltip.innerHTML = '<span>' + esc(point.date) + '</span><strong>' + esc(formatNumber(point.value)) + ' Pcs</strong><div>Total production</div>';
        const svgBox = productionPerformanceSvg.viewBox.baseVal;
        const svgBounds = productionPerformanceSvg.getBoundingClientRect();
        const chartBounds = productionPerformanceChart.getBoundingClientRect();
        const xRatio = svgBounds.width / svgBox.width;
        const yRatio = svgBounds.height / svgBox.height;
        const svgLeft = svgBounds.left - chartBounds.left;
        const svgTop = svgBounds.top - chartBounds.top;

        productionPerformanceTooltip.style.left = (svgLeft + (point.x * xRatio)) + 'px';
        productionPerformanceTooltip.style.top = (svgTop + (point.y * yRatio)) + 'px';
        productionPerformanceTooltip.style.opacity = '1';
    }

    function hideProductionTooltip() {
        const guide = productionPerformanceSvg?.querySelector('#app-production-hover-line');

        if (guide) {
            guide.style.opacity = '0';
        }

        if (productionPerformanceTooltip) {
            productionPerformanceTooltip.style.opacity = '0';
        }
    }

    function renderReports(reports) {
        const data = reports || {};
        selectedOrderId = Number(data.selected_order_id || 0);
        const selectorOrders = data.order_selector_orders || [];
        latestOrderSelectorOptions = Array.isArray(selectorOrders) ? selectorOrders : [];
        latestSelectedOrderSummary = data.selected_order_summary || {};
        saveSelectedOrderId(selectedOrderId);
        renderProductionPerformance(data.production_performance || {});
        renderOrderSelector(selectorOrders, selectedOrderId);
        renderOrderSummary(data.selected_order_summary || {});
        renderStockOrderMeta(selectorOrders, selectedOrderId);
        renderTargetStatus(data.target_status_rows || []);
        renderProgressStatus(data.progress_status_rows || []);
        renderTechnicalStatuses(data.technical_statuses || {});
        renderRejectStatus(data.stock_status || {});
        renderExternalActivities(data.external_activities || {});
        renderAccessoriesStock(data.accessories_stock || {});
        loadYarnReportCard();
        updateDepartmentOverallReportLinks();
        requestAnimationFrame(updateMasonryGrid);
    }

    function updateMasonryGrid() {
        const grid = document.querySelector('.app-report-grid');

        if (!grid) {
            return;
        }

        const rowHeight = parseFloat(window.getComputedStyle(grid).getPropertyValue('grid-auto-rows')) || 8;
        const rowGap = parseFloat(window.getComputedStyle(grid).getPropertyValue('row-gap')) || 14;

        grid.querySelectorAll('.app-report-card').forEach(card => {
            card.style.gridRowEnd = 'auto';
            const span = Math.ceil((card.getBoundingClientRect().height + rowGap) / (rowHeight + rowGap));
            card.style.gridRowEnd = 'span ' + span;
        });
    }

    async function loadStats() {
        if (!applyButton || !resetButton) {
            return;
        }

        applyButton.disabled = true;
        resetButton.disabled = true;

        try {
            const data = await api('/frontend-reports/dashboard?' + currentParams(false).toString());
            renderStats(data.stats || {});
        } finally {
            applyButton.disabled = false;
            resetButton.disabled = false;
        }
    }

    async function loadReports(preserveSelectedOrder, includeOptions) {
        const data = await api('/frontend-reports/dashboard?' + reportParams(preserveSelectedOrder).toString());

        if (includeOptions) {
            populateOptions(data.filters || {});
        }

        renderReports(data.reports || {});
    }

    async function loadDashboard(includeOptions, preserveSelectedOrder) {
        if (applyButton && resetButton) {
            applyButton.disabled = true;
            resetButton.disabled = true;
        }

        try {
            await loadReports(preserveSelectedOrder, includeOptions);
            if (applyButton && resetButton) {
                await loadStats();
            }
        } finally {
            if (applyButton && resetButton) {
                applyButton.disabled = false;
                resetButton.disabled = false;
            }
        }
    }

    applyButton?.addEventListener('click', () => {
        loadStats().catch(error => {
            if (applyButton) {
                applyButton.disabled = false;
            }
            if (resetButton) {
                resetButton.disabled = false;
            }
            alert(error.message);
        });
    });

    resetButton?.addEventListener('click', () => {
        if (fields.dateFrom) {
            fields.dateFrom.value = defaults.dateFrom;
        }
        if (fields.dateTo) {
            fields.dateTo.value = defaults.dateTo;
        }
        if (fields.buyer) {
            fields.buyer.value = '';
        }
        if (fields.order) {
            fields.order.value = '';
        }
        loadStats().catch(error => {
            if (applyButton) {
                applyButton.disabled = false;
            }
            if (resetButton) {
                resetButton.disabled = false;
            }
            alert(error.message);
        });
    });

    orderSelector?.addEventListener('change', () => {
        selectedOrderId = Number(orderSelector.value || 0);
        saveSelectedOrderId(selectedOrderId);
        updateDepartmentOverallReportLinks();
        loadReports(true).catch(error => alert(error.message));
    });

    technicalStatusTriggers.forEach(trigger => {
        trigger.addEventListener('click', () => openTechnicalStatusModal(trigger.dataset.technicalStatusTrigger, trigger));
    });
    technicalStatusModal?.querySelectorAll('[data-technical-status-close]').forEach(control => {
        control.addEventListener('click', closeTechnicalStatusModal);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeTechnicalStatusModal();
        }
    });

    selectedOrderId = savedSelectedOrderId();
    updateDepartmentOverallReportLinks();
    loadDashboard(true, true).catch(error => alert(error.message));
    window.addEventListener('resize', () => requestAnimationFrame(() => {
        if (latestProductionPerformance) {
            renderProductionPerformance(latestProductionPerformance);
        }
        updateMasonryGrid();
    }));
})();
</script>

<?php
get_footer();
?>
