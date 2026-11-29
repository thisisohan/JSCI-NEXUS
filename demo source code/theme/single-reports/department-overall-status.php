<?php
defined( 'ABSPATH' ) || exit;
?>

<div class="app-main-content-inner">
    <div class="app-department-status-report">
        <section class="app-single-report-controls app-department-status-controls">
            <label class="app-department-status-order">
                <span>Order</span>
                <select id="app-department-status-order">
                    <option value="">Loading orders...</option>
                </select>
            </label>
            <button type="button" id="app-department-status-refresh">Refresh</button>
        </section>

        <section class="app-department-status-summary" id="app-department-status-summary">
            <article>
                <span>Required Qty</span>
                <strong>--</strong>
            </article>
            <article>
                <span>Sent Qty</span>
                <strong>--</strong>
            </article>
            <article>
                <span>Sent Outside Qty</span>
                <strong>--</strong>
            </article>
            <article>
                <span>Shipped Qty</span>
                <strong>--</strong>
            </article>
            <article>
                <span>Remaining Shipment Qty</span>
                <strong>--</strong>
            </article>
        </section>

        <div class="app-department-status-table-wrap">
            <table class="app-department-status-table">
                <thead>
                    <tr id="app-department-status-head-row">
                        <th tabindex="0" data-tooltip="Departments name. All the departments who are used for this order.">Department</th>
                        <th tabindex="0" data-tooltip="Required amount determined for the department. Total of all size wise required quantity or fabric kg for that department.">Required Qty</th>
                        <th tabindex="0" data-tooltip="Remaining Required Quantity: required quantity still not sent or used. KG rows subtract sent KG plus fabric KG used by conversion.">Remaining Required Qty</th>
                        <th tabindex="0" data-tooltip="Received Quantity: confirmed quantity received into this department, including direct receive and transfers from another department.">Received Qty</th>
                        <th tabindex="0" data-tooltip="External Processed Return Quantity: quantity received back by the same department from an outside organization through the manual receive form.">External Processed Return Qty</th>
                        <th tabindex="0" data-tooltip="Process Gain: additional quantity recorded when outside work is received back.">Process gain</th>
                        <th tabindex="0" data-tooltip="Process Loss: lost quantity recorded when outside work is received back.">Process loss</th>
                        <th tabindex="0" data-tooltip="Pre-Production Stock: quantity available before production. For KG rows, fabric used by Fabric to Piece conversion is deducted here.">Pre-Pro. Stock</th>
                        <th tabindex="0" data-tooltip="Before Production Rejected Quantity: confirmed rejected quantity recorded before production starts.">Pre-Pro. Reject Qty</th>
                        <th tabindex="0" data-tooltip="Produced Quantity: confirmed production output. Fabric to Piece conversion counts its size-wise pieces here on the piece row.">Produced Qty</th>
                        <th tabindex="0" data-tooltip="After Production Rejected Quantity: confirmed rejected quantity recorded after production.">Post pro. Reject Qty</th>
                        <th tabindex="0" data-tooltip="Stock or Available for Send Quantity: produced quantity remaining after after-production rejection, sent quantity, and pending sent quantity.">Stock / Available for send Qty.</th>
                        <th tabindex="0" data-tooltip="Sent Quantity: confirmed internal department-to-department sends only.">Sent Qty</th>
                        <th tabindex="0" data-tooltip="Sent Outside Quantity: confirmed send-outside-factory quantity, including shipment and other outside purposes.">Sent Outside Qty</th>
                        <th tabindex="0" data-tooltip="Used for Conversion: fabric KG consumed by Fabric to Piece conversion.">Used for conversion</th>
                        <th tabindex="0" data-tooltip="Target Achieved Quantity: internal sent quantity plus only outside purposes allowed to complete this department target. KG rows also include fabric used by conversion.">Target Achieved Qty</th>
                        <th tabindex="0" data-tooltip="Deadline: department deadline date for this selected order.">Deadline</th>
                        <th tabindex="0" data-tooltip="Status: current department status based on sent or used progress, production activity, received activity, and deadline.">Status</th>
                    </tr>
                </thead>
                <tbody id="app-department-status-body">
                    <tr><td colspan="18">Loading department status...</td></tr>
                </tbody>
            </table>
        </div>

        <div id="app-department-status-detail-overlay" class="app-department-status-detail-overlay" hidden>
            <section class="app-department-status-detail-panel" role="dialog" aria-modal="true" aria-labelledby="app-department-status-detail-title">
                <div class="app-department-status-detail-actions">
                    <button type="button" class="app-department-status-detail-close" id="app-department-status-detail-close" aria-label="Close department details">Close</button>
                </div>
                <div id="app-department-status-detail-content"></div>
            </section>
        </div>
    </div>
</div>

<style>
    .app-main-content-inner {
    background: none;
}
.app-single-report-canvas--department-overall-status{padding:0;border:0;background:transparent;box-shadow:none}
.app-department-status-report{display:grid;grid-template-columns:minmax(0,1fr);gap:16px}
.app-department-status-report>*{min-width:0}
.app-department-status-controls{display:flex;width:100%;min-width:0;align-items:end;justify-content:space-between;gap:12px;flex-wrap:wrap}
.app-department-status-order{display:grid;gap:7px;min-width:min(100%,520px);font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#475569}
.app-department-status-order select{width:100%;max-width:100%;height:42px;padding:0 11px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;color:#0f172a}
.app-department-status-controls button{height:42px;padding:0 18px;border:0;border-radius:10px;background:#0f766e;color:#fff;font-weight:800;cursor:pointer}
.app-department-status-summary{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.app-department-status-summary article{padding:14px 16px;border:1px solid #dbe4ea;border-radius:8px;background:#fff}
.app-department-status-summary span{display:block;color:#64748b;font-size:11px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
.app-department-status-summary strong{display:block;margin-top:6px;color:#0f172a;font-size:22px;line-height:1.1}
.app-department-status-table-wrap{width:100%;min-width:0;max-width:100%;overflow-x:auto;border:1px solid #dbe4ea;border-radius:8px;background:#fff}
.app-department-status-table{width:100%;min-width:1640px;table-layout:fixed;border-collapse:separate;border-spacing:0;font-size:12px}
.app-department-status-table th {position: sticky;top: 0;z-index: 1;/* padding: 10px 7px; */background: #0f766e;color: #fff;text-align: left;/* font-size: 10px; *//* font-weight: 900; *//* text-transform: uppercase; */line-height: 1.25;vertical-align: bottom;cursor: help;outline: none;}
.app-department-status-table th[data-tooltip]:hover,.app-department-status-table th[data-tooltip]:focus{z-index:5;background:#0b665f}
.app-department-status-table th[data-tooltip]:before{content:attr(data-tooltip);position:absolute;left:8px;top:calc(100% + 8px);z-index:20;display:none;width:240px;max-width:min(240px,calc(100vw - 32px));padding:10px 11px;border-radius:8px;background:#0f172a;color:#fff;box-shadow:0 14px 32px rgba(15,23,42,.24);font-size:11px;font-weight:700;letter-spacing:0;line-height:1.4;text-transform:none;white-space:normal;pointer-events:none}
.app-department-status-table th[data-tooltip]:after{content:'';position:absolute;left:18px;top:100%;z-index:21;display:none;border:6px solid transparent;border-bottom-color:#0f172a;pointer-events:none}
.app-department-status-table th[data-tooltip]:hover:before,.app-department-status-table th[data-tooltip]:hover:after,.app-department-status-table th[data-tooltip]:focus:before,.app-department-status-table th[data-tooltip]:focus:after{display:block}
.app-department-status-table th,.app-department-status-table td{width:5.555556%;overflow-wrap:anywhere}
.app-department-status-table td {padding: 10px 10px;border-bottom: 1px solid #e2e8f0;color: #334155;vertical-align: middle;cursor: pointer;border-radius: 10px;box-shadow: inset 0 0 0 2px #ffffff;}
.app-department-status-table td:hover, .app-department-status-table td:focus {background: #ffcea2;color: #0f172a;outline: none;}
.app-department-status-table tbody tr:nth-child(even){background:#f8fafc}
.app-department-status-table tbody tr.is-kg-row{background:#f0fdfa}
.app-department-status-table tbody tr:last-child td{border-bottom:0}
.app-department-status-table td:first-child {color: #0f172a;font-weight: 900;position: sticky;left: 0;background: #fff7f7;padding-left: 15px;}
.app-department-status-table td:first-child:hover,.app-department-status-table td:first-child:focus{background:#ffecec}
.app-department-status-table tr.is-kg-row td:first-child{padding-left:24px;color:#115e59}
.app-department-status-num{text-align:right;font-variant-numeric:tabular-nums}
.app-department-status-variance-percentage{display:block;margin-top:2px;color:#474747;font-size:9px;font-weight:700;line-height:1.15}
.app-department-status-badge{display:inline-flex;align-items:center;justify-content:center;max-width:100%;min-height:28px;padding:5px 10px;border-radius:999px;background:#e2e8f0;color:#334155;font-size:11px;line-height:1.2;text-align:center}
.app-department-status-badge.is-completed{background:#dcfce7;color:#166534}
.app-department-status-badge.is-delayed{background:#fee2e2;color:#991b1b}
.app-department-status-badge.is-in-production{background:#dbeafe;color:#1d4ed8}
.app-department-status-badge.is-received{background:#ccfbf1;color:#115e59}
.app-department-status-badge.is-not-applicable{background:#f1f5f9;color:#64748b}
.app-department-status-empty{padding:18px 20px;border:1px solid #fdba74;border-radius:8px;background:#fff7ed;color:#9a3412}
.app-department-status-detail-overlay{position:fixed;inset:0;z-index:9999;display:flex;align-items:stretch;justify-content:flex-end;background:rgba(15,23,42,.48)}
.app-department-status-detail-overlay[hidden]{display:none}
.app-department-status-detail-panel{width:min(920px,100%);height:100%;overflow:auto;background:#f8fafc;box-shadow:-18px 0 48px rgba(15,23,42,.24);padding:22px}
.app-department-status-detail-actions{display:flex;justify-content:flex-end;gap:8px;margin-bottom:14px}
.app-department-status-detail-close{height:38px;padding:0 14px;border:1px solid #cbd5e1;border-radius:9px;background:#fff;color:#0f172a;font-weight:800;cursor:pointer}
.app-department-status-detail-head{display:grid;gap:8px;margin:4px 0 18px}
.app-department-status-detail-head p{margin:0;color:#64748b;font-size:13px;font-weight:700}
.app-department-status-detail-head h2{margin:0;color:#0f172a;font-size:24px;line-height:1.2}
.app-department-status-detail-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-bottom:16px}
.app-department-status-detail-card{padding:13px 14px;border:1px solid #dbe4ea;border-radius:10px;background:#fff}
.app-department-status-detail-card.is-selected{border-color:#0f766e;background:#f0fdfa;box-shadow:0 10px 24px rgba(15,118,110,.1)}
.app-department-status-detail-card span{display:block;color:#64748b;font-size:10px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
.app-department-status-detail-card strong{display:block;margin-top:6px;color:#0f172a;font-size:16px}
.app-department-status-detail-card.is-selected span{color:#0f766e}
.app-department-status-detail-card.is-selected strong{font-size:24px;line-height:1.05}
.app-department-status-countdown{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:16px;align-items:center;margin-bottom:16px;padding:20px;border:1px solid #99f6e4;border-radius:10px;background:linear-gradient(135deg,#ecfdf5,#fff)}
.app-department-status-countdown span{display:block;color:#0f766e;font-size:11px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
.app-department-status-countdown strong{display:block;margin-top:6px;color:#0f172a;font-size:46px;line-height:1}
.app-department-status-countdown em{font-style:normal;color:#64748b;font-size:13px;font-weight:900}
.app-department-status-countdown.is-late{border-color:#fecaca;background:linear-gradient(135deg,#fef2f2,#fff)}
.app-department-status-countdown.is-late span{color:#b91c1c}
.app-department-status-countdown.is-today{border-color:#fed7aa;background:linear-gradient(135deg,#fff7ed,#fff)}
.app-department-status-countdown.is-today span{color:#c2410c}
.app-department-status-detail-section{padding:15px;border:1px solid #dbe4ea;border-radius:10px;background:#fff}
.app-department-status-detail-section + .app-department-status-detail-section{margin-top:14px}
.app-department-status-detail-section h3{margin:0 0 12px;color:#0f172a;font-size:15px}
.app-department-status-detail-section p{margin:0;color:#334155;font-size:13px;font-weight:700;line-height:1.5}
.app-department-status-detail-list {display: flex;gap: 10px;margin: 0;padding: 0;list-style: none;flex-direction: row;justify-content: flex-start;flex-wrap: wrap;}
.app-department-status-detail-list li {display: flex;align-items: flex-start;justify-content: space-between;padding: 5px 10px;background: #ffeded;color: #334155;font-size: 13px;font-weight: 700;gap: 7px;}
.app-department-status-detail-list li:last-child{border-bottom:0}
.app-department-status-detail-list span{color:#64748b}
.app-department-status-detail-list strong{color:#0f172a;text-align:right}
.app-department-status-detail-loading{min-height:calc(100vh - 120px);display:flex;align-items:center;justify-content:center;color:#0f766e;font-size:18px;font-weight:900}
.app-department-status-detail-transactions{display:grid;gap:24px;margin-top:16px;padding:14px;border-radius:10px;background:#f8fafc}
.app-department-status-detail-entry{border:1px solid #dbe4ea;border-left:4px solid #14b8a6;border-radius:8px;background:#fff;overflow:hidden;box-shadow:0 10px 24px rgba(15,23,42,.04)}
.app-department-status-detail-entry.is-send-outside{border-color:#fecaca;border-left-color:#ef4444;background:#fff7f7}
.app-department-status-detail-entry__head{display:grid;grid-template-columns:240px minmax(220px,1fr) 180px;align-items:stretch;min-height:88px;background:#fff}
.app-department-status-detail-entry.is-send-outside .app-department-status-detail-entry__head{background:#fff5f5}
.app-department-status-detail-entry__identity,.app-department-status-detail-entry__route,.app-department-status-detail-entry__amount{display:flex;min-width:0;flex-direction:column;justify-content:center;padding:13px 15px}
.app-department-status-detail-entry__route,.app-department-status-detail-entry__amount{border-left:1px solid #e2e8f0}
.app-department-status-detail-entry__identity h3{margin:0;color:#0f172a;font-size:15px;font-weight:900}
.app-department-status-detail-entry__meta{margin-top:4px;color:#64748b;font-size:12px;font-weight:700}
.app-department-status-detail-entry__route{align-items:center;gap:8px;text-align:center;color:#334155;font-size:13px;font-weight:800;overflow-wrap:anywhere}
.app-department-status-detail-entry__route strong{font-size:16px;color:#0f172a;line-height:1.25}
.app-department-status-detail-entry__route strong span{padding:0 6px;color:#0f766e;font-size:22px}
.app-department-status-detail-entry__badges{display:flex;flex-wrap:wrap;justify-content:center;gap:6px}
.app-department-status-detail-entry__type{display:inline-flex;min-height:24px;align-items:center;padding:0 8px;border:1px solid #dbe4ea;border-radius:3px;background:#f8fafc;color:#334155;font-size:10px;font-weight:900;text-transform:uppercase;white-space:nowrap}
.app-department-status-detail-entry__type.is-action{background:#dcfce7;color:#166534;border-color:#bbf7d0}
.app-department-status-detail-entry__amount{text-align:center}
.app-department-status-detail-entry__amount span{display:block;color:#64748b;font-size:10px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
.app-department-status-detail-entry__amount strong{display:block;margin-top:4px;color:#0f172a;font-size:18px;font-weight:900;font-variant-numeric:tabular-nums}
.app-department-status-detail-entry__body{display:grid;grid-template-columns:minmax(0,1fr) minmax(330px,.9fr);gap:0;border-top:1px solid #e2e8f0;background:#fff}
.app-department-status-detail-items{display:flex;flex-wrap:wrap;gap:7px;align-content:start;padding:13px 15px;border-right:1px solid #e2e8f0}
.app-department-status-detail-item{display:inline-flex;align-items:center;gap:7px;min-height:32px;padding:0 10px;border:1px solid #dbe7ee;border-radius:6px;background:#fff;color:#475569;font-size:11px;font-weight:800}
.app-department-status-detail-item strong{color:#0f172a;font-size:12px;font-variant-numeric:tabular-nums}
.app-department-status-detail-item small{color:#b45309;font-size:10px;font-weight:900}
.app-department-status-detail-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
.app-department-status-detail-fact{min-height:56px;padding:10px 12px;border-right:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;background:#fff}
.app-department-status-detail-fact:nth-child(2n){border-right:0}
.app-department-status-detail-fact:nth-last-child(-n+2){border-bottom:0}
.app-department-status-detail-fact span{display:block;color:#64748b;font-size:10px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
.app-department-status-detail-fact strong{display:block;margin-top:5px;color:#0f172a;font-size:13px}
.app-department-status-detail-size-table{width:100%;border-collapse:separate;border-spacing:0;font-size:12px}
.app-department-status-detail-size-table th,.app-department-status-detail-size-table td{padding:9px 10px;border-bottom:1px solid #e2e8f0;text-align:left}
.app-department-status-detail-size-table th{color:#475569;font-size:10px;text-transform:uppercase;letter-spacing:.08em}
.app-department-status-detail-size-table tr:last-child td{border-bottom:0}
.app-department-status-breakdown-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:16px}
.app-department-status-breakdown{padding:11px 12px;border:1px solid #dbe4ea;border-radius:10px;background:#fff}
.app-department-status-breakdown h3{margin:0 0 8px;color:#0f172a;font-size:13px;line-height:1.2}
.app-department-status-breakdown-list{display:flex;flex-wrap:wrap;gap:6px;margin:0;padding:0;list-style:none}
.app-department-status-breakdown-list li{display:inline-flex;align-items:center;gap:6px;min-height:26px;padding:4px 8px;border:1px solid #dbe4ea;border-radius:999px;background:#f8fafc;color:#334155;font-size:11px;font-weight:800;line-height:1.15}
.app-department-status-breakdown-list span{color:#64748b}
.app-department-status-breakdown-list strong{color:#0f172a;font-variant-numeric:tabular-nums}
.app-department-status-computed-table-wrap{overflow-x:auto;border:1px solid #dbe4ea;border-radius:10px;background:#fff}
.app-department-status-computed-table{width:100%;border-collapse:separate;border-spacing:0;font-size:12px}
.app-department-status-computed-table.is-uniform{table-layout:fixed}
.app-department-status-computed-table th,.app-department-status-computed-table td{padding:9px 10px;border-bottom:1px solid #e2e8f0;text-align:left;white-space:nowrap}
.app-department-status-computed-table.is-uniform th,.app-department-status-computed-table.is-uniform td{width:auto;overflow:hidden;text-overflow:ellipsis}
.app-department-status-computed-table th {background: #f8fafc;color: #475569;font-size: 12px;font-weight: 900;text-transform: uppercase;white-space: normal;}
.app-department-status-computed-table tr:last-child td{border-bottom:0}
.app-department-status-computed-table td.is-num{text-align:right;font-variant-numeric:tabular-nums}
.app-department-status-computed-badge{display:inline-flex;align-items:center;min-height:24px;padding:3px 8px;border-radius:999px;background:#e2e8f0;color:#334155;font-size:11px;font-weight:900}
.app-department-status-computed-badge.is-passed{background:#dcfce7;color:#166534}
.app-department-status-computed-badge.is-failed{background:#fee2e2;color:#991b1b}
.app-department-status-computed-badge.is-running{background:#dbeafe;color:#1d4ed8}
.app-department-status-row-overview{display:grid;gap:14px}
.app-department-status-row-hero{padding:18px;border:1px solid #99f6e4;border-radius:10px;background:linear-gradient(135deg,#f0fdfa 0%,#fff 58%,#ecfeff 100%)}
.app-department-status-row-hero span{display:block;color:#0f766e;font-size:11px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
.app-department-status-row-hero h3{margin:6px 0 0;color:#0f172a;font-size:28px;line-height:1.1}
.app-department-status-row-hero p{margin:8px 0 0;color:#64748b;font-size:13px;font-weight:800}
.app-department-status-row-metrics{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:7px}
.app-department-status-row-metric{position:relative;overflow:hidden;padding:8px 9px;border:1px solid #dbe4ea;border-radius:8px;background:#fff}
.app-department-status-row-metric:before{content:'';position:absolute;inset:0 0 auto 0;height:3px;background:#0f766e;opacity:.55}
.app-department-status-row-metric span{display:block;color:#64748b;font-size:9px;font-weight:900;letter-spacing:.04em;text-transform:uppercase;line-height:1.2}
.app-department-status-row-metric strong{display:block;margin-top:4px;color:#0f172a;font-size:14px;line-height:1.15}
.app-department-status-row-metric.is-status strong{font-size:12px}
.app-department-status-row-metric.is-emphasis{border-color:#99f6e4;background:#f0fdfa}
.app-department-status-row-metric.is-warning{border-color:#fed7aa;background:#fff7ed}
.app-department-status-detail-note{grid-column:1/-1;margin:0;padding:11px 12px;border-radius:8px;background:#fffbeb;color:#92400e;font-size:12px}
@media (max-width:920px){.app-department-status-detail-entry__head{grid-template-columns:1fr 1fr}.app-department-status-detail-entry__amount{grid-column:1/-1;border-left:0;border-top:1px solid #e2e8f0;text-align:left}.app-department-status-detail-entry__body{grid-template-columns:1fr}.app-department-status-detail-items{border-right:0;border-bottom:1px solid #e2e8f0}}
@media (max-width:1180px){.app-department-status-row-metrics{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:760px){.app-department-status-controls{align-items:stretch}.app-department-status-order,.app-department-status-controls button{width:100%}.app-department-status-summary,.app-department-status-detail-grid,.app-department-status-breakdown-grid,.app-department-status-countdown,.app-department-status-row-metrics{grid-template-columns:1fr}.app-department-status-detail-panel{padding:16px}.app-department-status-detail-entry__head,.app-department-status-detail-facts{grid-template-columns:1fr}.app-department-status-detail-entry__route,.app-department-status-detail-entry__amount{border-left:0;border-top:1px solid #e2e8f0}.app-department-status-detail-fact,.app-department-status-detail-fact:nth-child(2n){border-right:0}}
</style>

<script>
(function(){
    const apiBase = <?php echo wp_json_encode( esc_url_raw( rest_url( 'app-nexus-by_sohan/v1' ) ) ); ?>;
    const nonce = <?php echo wp_json_encode( wp_create_nonce( 'wp_rest' ) ); ?>;
    const initialOrderId = <?php echo wp_json_encode( (int) ( $app_report_order_id ?? 0 ) ); ?>;
    const orderField = document.getElementById('app-department-status-order');
    const refreshButton = document.getElementById('app-department-status-refresh');
    const body = document.getElementById('app-department-status-body');
    const headRow = document.getElementById('app-department-status-head-row');
    const summary = document.getElementById('app-department-status-summary');
    const detailOverlay = document.getElementById('app-department-status-detail-overlay');
    const detailContent = document.getElementById('app-department-status-detail-content');
    const detailClose = document.getElementById('app-department-status-detail-close');
    let latestReport = null;
    let detailHistoryStateActive = false;
    const metricColumns = [
        { key: 'department_name', label: 'Department', type: 'text', tooltip: 'Departments name. All the departments who are used for this order.' },
        { key: 'required_qty', label: 'Required Qty', type: 'qty', tooltip: 'Required amount determined for the department. Total of all size wise required quantity or fabric kg for that department.' },
        { key: 'remaining_required_qty', label: 'Remaining Required Qty', type: 'qty', tooltip: 'Remaining Required Quantity: required quantity still not sent or used. KG rows subtract sent KG plus fabric KG used by conversion.' },
        { key: 'received_qty', label: 'Received Qty', type: 'qty', tooltip: 'Received Quantity: confirmed quantity received into this department, including direct receive and transfers from another department.' },
        { key: 'returned_qty', label: 'External Processed Return Qty', type: 'qty', tooltip: 'External Processed Return Quantity: quantity received back by the same department from an outside organization through the manual receive form.' },
        { key: 'process_gain_qty', label: 'Process gain', type: 'qty', tooltip: 'Process Gain: additional quantity recorded when outside work is received back.' },
        { key: 'process_loss_qty', label: 'Process loss', type: 'qty', tooltip: 'Process Loss: lost quantity recorded when outside work is received back.' },
        { key: 'pre_production_stock', label: 'Pre-Pro. Stock', type: 'qty', tooltip: 'Pre-Production Stock: quantity available before production. For KG rows, fabric used by Fabric to Piece conversion is deducted here.' },
        { key: 'before_production_rejected_qty', label: 'Pre-Pro. Reject Qty', type: 'qty', tooltip: 'Before Production Rejected Quantity: confirmed rejected quantity recorded before production starts.' },
        { key: 'produced_qty', label: 'Produced Qty', type: 'qty', tooltip: 'Produced Quantity: confirmed production output. Fabric to Piece conversion counts its size-wise pieces here on the piece row.' },
        { key: 'after_production_rejected_qty', label: 'Post pro. Reject Qty', type: 'qty', tooltip: 'After Production Rejected Quantity: confirmed rejected quantity recorded after production.' },
        { key: 'available_for_send_qty', label: 'Stock / Available for send Qty.', type: 'qty', tooltip: 'Stock or Available for Send Quantity: produced quantity remaining after after-production rejection, sent quantity, and pending sent quantity.' },
        { key: 'pending_sent_qty', label: 'Pending Sent Qty', type: 'qty', conditional: true, tooltip: 'Pending Sent Quantity: internal sends and outside sends waiting for confirmation.' },
        { key: 'sent_qty', label: 'Sent Qty', type: 'qty', tooltip: 'Sent Quantity: confirmed internal department-to-department sends only.' },
        { key: 'sent_outside_qty', label: 'Sent Outside Qty', type: 'qty', tooltip: 'Sent Outside Quantity: confirmed send-outside-factory quantity, including shipment and other outside purposes.' },
        { key: 'conversion_used_qty', label: 'Used for conversion', type: 'qty', tooltip: 'Used for Conversion: fabric KG consumed by Fabric to Piece conversion.' },
        { key: 'target_achieved_qty', label: 'Target Achieved Qty', type: 'qty', tooltip: 'Target Achieved Quantity: internal sent quantity plus only outside purposes allowed to complete this department target. KG rows also include fabric used by conversion.' },
        { key: 'deadline', label: 'Deadline', type: 'date', tooltip: 'Deadline: department deadline date for this selected order.' },
        { key: 'status_label', label: 'Status', type: 'text', tooltip: 'Status: current department status based on sent or used progress, production activity, received activity, and deadline.' }
    ];

    function esc(value) {
        const span = document.createElement('span');
        span.textContent = value == null ? '' : String(value);
        return span.innerHTML;
    }

    function formatNumber(value) {
        return new Intl.NumberFormat().format(Math.round(Number(value || 0)));
    }

    function formatQuantity(value, unit) {
        if (value === null || value === undefined || value === '') {
            return '-';
        }

        const number = Number(value || 0);

        if (unit === 'kg') {
            return new Intl.NumberFormat(undefined, {
                minimumFractionDigits: number % 1 === 0 ? 0 : 3,
                maximumFractionDigits: 3
            }).format(number);
        }

        return formatNumber(number);
    }

    function formatDate(value) {
        return window.AppDateTime?.formatDate(value, '--') || '--';
    }

    function formatDateTime(value) {
        return window.AppDateTime?.formatDateTime(value, '--') || '--';
    }

    function displayMetric(row, column) {
        if (column.key === 'required_qty' && row.required_display) {
            return row.required_display;
        }

        if (column.type === 'qty') {
            return formatQuantity(row[column.key], row.unit);
        }

        if (column.type === 'date') {
            return formatDate(row[column.key]);
        }

        return row[column.key] || '--';
    }

    function renderSummary(data) {
        const totals = data?.summary || {};
        const cards = [
            ['Required Qty', totals.required_qty],
            ['Sent Qty', totals.sent_qty],
            ['Sent Outside Qty', totals.sent_outside_qty],
            ['Shipped Qty', totals.shipped_qty],
            ['Remaining Shipment Qty', totals.remaining_required_qty]
        ];

        summary.innerHTML = cards.map(card => [
            '<article>',
            '<span>' + esc(card[0]) + '</span>',
            '<strong>' + esc(formatNumber(card[1])) + '</strong>',
            '</article>'
        ].join('')).join('');
    }

    function renderOrders(orders, selectedOrderId) {
        if (!Array.isArray(orders) || !orders.length) {
            orderField.innerHTML = '<option value="">No orders found</option>';
            return;
        }

        orderField.innerHTML = orders.map(order => (
            '<option value="' + esc(order.id) + '"' + (Number(order.id) === Number(selectedOrderId) ? ' selected' : '') + '>' + esc(order.label || ((order.order_number || '--') + ' | Ref: ' + (order.reference_number || '-') + ' | ID: ' + order.id)) + '</option>'
        )).join('');
    }

    function activeMetricColumns(rows) {
        return metricColumns.filter(column => !column.conditional || rows.some(row => Number(row[column.key] || 0) > 0));
    }

    function renderHeader(columns) {
        headRow.innerHTML = columns.map(column => (
            '<th tabindex="0" data-tooltip="' + esc(column.tooltip || column.label) + '">' + esc(column.label) + '</th>'
        )).join('');
    }

    function emptyRow(message, columns) {
        return '<tr><td colspan="' + esc(columns.length || metricColumns.length) + '">' + message + '</td></tr>';
    }

    function renderRows(rows) {
        const columns = activeMetricColumns(Array.isArray(rows) ? rows : []);
        renderHeader(columns);

        if (!Array.isArray(rows) || !rows.length) {
            body.innerHTML = emptyRow('No department rows found for this order.', columns);
            return;
        }

        body.innerHTML = rows.map((row, rowIndex) => [
            '<tr class="' + (row.unit === 'kg' ? 'is-kg-row' : '') + '">',
            columns.map((column, columnIndex) => renderCell(row, column, rowIndex, columnIndex)).join(''),
            '</tr>'
        ].join('')).join('');
    }

    function renderCell(row, column, rowIndex, columnIndex) {
        if (column.key === 'status_label') {
            return '<td tabindex="0" data-row-index="' + rowIndex + '" data-column-index="' + columnIndex + '"><span class="app-department-status-badge is-' + esc(row.status || 'not-started') + '">' + esc(row.status_label || 'Not started') + '</span></td>';
        }

        if (column.type === 'qty') {
            if (column.key === 'process_gain_qty' || column.key === 'process_loss_qty') {
                return varianceNumberCell(row, column, rowIndex, columnIndex);
            }

            if (column.key === 'required_qty' && row.required_display) {
                return textCell(row.required_display, rowIndex, columnIndex);
            }

            return numberCell(row[column.key], row.unit, rowIndex, columnIndex);
        }

        if (column.type === 'date') {
            return textCell(formatDate(row[column.key]), rowIndex, columnIndex);
        }

        return textCell(row[column.key] || '--', rowIndex, columnIndex);
    }

    function textCell(value, rowIndex, columnIndex) {
        return '<td tabindex="0" data-row-index="' + rowIndex + '" data-column-index="' + columnIndex + '">' + esc(value) + '</td>';
    }

    function numberCell(value, unit, rowIndex, columnIndex) {
        return '<td tabindex="0" data-row-index="' + rowIndex + '" data-column-index="' + columnIndex + '" class="app-department-status-num">' + esc(formatQuantity(value, unit)) + '</td>';
    }

    function varianceNumberCell(row, column, rowIndex, columnIndex) {
        const varianceValue = Number(row[column.key] || 0);
        const externalReceivedValue = Number(row.returned_qty || 0) + Number(row.process_gain_qty || 0);
        const percentage = varianceValue > 0 && externalReceivedValue > 0
            ? ((varianceValue / externalReceivedValue) * 100).toLocaleString(undefined, {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2
            })
            : '';
        const percentageMarkup = percentage
            ? '<small class="app-department-status-variance-percentage">(' + esc(percentage) + '%)</small>'
            : '';

        return '<td tabindex="0" data-row-index="' + rowIndex + '" data-column-index="' + columnIndex + '" class="app-department-status-num">' + esc(formatQuantity(varianceValue, row.unit)) + percentageMarkup + '</td>';
    }

    function detailStat(label, value, selected = false) {
        return [
            '<article class="app-department-status-detail-card' + (selected ? ' is-selected' : '') + '">',
            '<span>' + esc(label) + '</span>',
            '<strong>' + esc(value) + '</strong>',
            '</article>'
        ].join('');
    }

    function metricCard(row, column, selectedColumn) {
        const selected = column.key === selectedColumn.key;

        return [
            detailStat(column.label, displayMetric(row, column), selected)
        ].join('');
    }

    function renderDetailList(items) {
        return '<ul class="app-department-status-detail-list">' + items.map(item => [
            '<li>',
            '<span>' + esc(item[0]) + '</span>',
            '<strong>' + esc(item[1]) + '</strong>',
            '</li>'
        ].join('')).join('') + '</ul>';
    }

    function renderNamedTotals(title, rows, unit) {
        if (!Array.isArray(rows) || !rows.length) {
            return [
                '<section class="app-department-status-breakdown">',
                '<h3>' + esc(title) + '</h3>',
                '<div class="app-department-status-empty">No breakdown found.</div>',
                '</section>'
            ].join('');
        }

        return [
            '<section class="app-department-status-breakdown">',
            '<h3>' + esc(title) + '</h3>',
            '<ul class="app-department-status-breakdown-list">',
            rows.map(row => '<li><span>' + esc(row.name || row.label || row.date || '--') + '</span><strong>' + esc(formatQuantity(row.value ?? row.quantity, unit)) + '</strong></li>').join(''),
            '</ul>',
            '</section>'
        ].join('');
    }

    function renderEntry(entry, unit) {
        const fromName = entry.from_department_name || (entry.external_organization_name ? entry.external_organization_name : '');
        const toName = entry.to_department_name || (entry.external_organization_name ? entry.external_organization_name : '');
        const arrow = '&rarr;';
        const route = fromName || toName ? [fromName || '--', toName || '--'] : ['--', '--'];
        const isConversion = entry.entry_mode === 'cutting';
        const routeLabel = isConversion
            ? esc(formatQuantity(entry.fabric_used_kg, 'kg') + ' KG') + ' <span>' + arrow + '</span> ' + esc(formatQuantity(entry.raw_quantity, 'pcs') + ' Pcs')
            : esc(route[0]) + ' <span>' + arrow + '</span> ' + esc(route[1]);
        const metricQty = Number(entry.quantity || 0);
        const rawQty = Number(entry.raw_quantity || 0);
        const facts = [
            { label: isConversion ? 'Fabric used KG' : 'Metric Qty', value: formatQuantity(entry.quantity, unit), raw: entry.quantity, numeric: true },
            { label: isConversion ? 'Produced Qty' : 'Raw Qty', value: formatQuantity(entry.raw_quantity, isConversion ? 'pcs' : unit), raw: entry.raw_quantity, numeric: true, showWhenDifferent: !isConversion },
            { label: 'Process loss', value: formatQuantity(entry.process_loss, unit), raw: entry.process_loss, numeric: true },
            { label: 'Process gain', value: formatQuantity(entry.process_gain, unit), raw: entry.process_gain, numeric: true },
            { label: 'Status', value: entry.status || '' },
            { label: 'Route', value: route === '--' ? '' : route },
            { label: 'Outside org', value: entry.external_organization_name || '' },
            { label: 'Purpose', value: entry.send_outside_purpose || '' },
            { label: 'Stock stage', value: entry.stock_stage || '' },
            { label: 'Line', value: entry.line_number || '' },
            { label: 'Created by', value: entry.created_by_name || '' },
            { label: 'Confirmed by', value: entry.confirmed_by_name || '' }
        ].filter(fact => {
            if (fact.showWhenDifferent && Math.abs(metricQty - rawQty) < 0.0001) {
                return false;
            }

            return fact.numeric ? Number(fact.raw || 0) > 0 : String(fact.value || '').trim() !== '';
        });

        return [
            '<article class="app-department-status-detail-entry' + (entry.tx_type === 'send_outside_factory' ? ' is-send-outside' : '') + '">',
            '<div class="app-department-status-detail-entry__head">',
            '<div class="app-department-status-detail-entry__identity">',
            '<h3>' + esc(entry.tx_number || ('#' + entry.id)) + '</h3>',
            '<div class="app-department-status-detail-entry__meta">' + esc(formatDateTime(entry.activity_datetime || entry.confirmed_at || entry.created_at)) + '</div>',
            '</div>',
            '<div class="app-department-status-detail-entry__route">',
            '<strong>' + routeLabel + '</strong>',
            '<div class="app-department-status-detail-entry__badges">',
            '<span class="app-department-status-detail-entry__type is-action">' + esc(entry.type_label || entry.tx_type || '--') + '</span>',
            entry.send_outside_purpose ? '<span class="app-department-status-detail-entry__type">' + esc(entry.send_outside_purpose) + '</span>' : '',
            entry.status ? '<span class="app-department-status-detail-entry__type">' + esc(entry.status) + '</span>' : '',
            '</div>',
            '</div>',
            '<div class="app-department-status-detail-entry__amount">',
            '<span>' + esc(isConversion ? 'Fabric used KG' : 'Metric Quantity') + '</span>',
            '<strong>' + esc(formatQuantity(entry.quantity, unit)) + ' ' + esc(unit === 'kg' ? 'KG' : 'Pcs') + '</strong>',
            '</div>',
            '</div>',
            '<div class="app-department-status-detail-entry__body">',
            renderItems(entry.items || [], isConversion ? 'pcs' : unit),
            '<div class="app-department-status-detail-facts">',
            facts.map(fact => '<div class="app-department-status-detail-fact"><span>' + esc(fact.label) + '</span><strong>' + esc(fact.value) + '</strong></div>').join(''),
            '</div>',
            entry.notes ? '<p class="app-department-status-detail-note">' + esc(entry.notes) + '</p>' : '',
            '</div>',
            '</article>'
        ].join('');
    }

    function renderItems(items, unit) {
        if (!Array.isArray(items) || !items.length) {
            return '<div class="app-department-status-empty">No item rows found.</div>';
        }

        return [
            '<div class="app-department-status-detail-items">',
            items.map(item => [
                '<span class="app-department-status-detail-item">',
                esc(item.size_label || '--'),
                '<strong>' + esc(formatQuantity(item.quantity, unit)) + '</strong>',
                Number(item.process_loss || 0) > 0 ? '<small>Loss ' + esc(formatQuantity(item.process_loss, unit)) + '</small>' : '',
                Number(item.process_gain || 0) > 0 ? '<small>Gain ' + esc(formatQuantity(item.process_gain, unit)) + '</small>' : '',
                '</span>'
            ].join('')).join(''),
            '</div>'
        ].join('');
    }

    function renderComputedRows(data, unit, row) {
        const rows = Array.isArray(data.computed_rows) ? data.computed_rows : [];

        if (!rows.length) {
            return '<div class="app-department-status-empty">' + esc(data.message || 'No computed details found.') + '</div>';
        }

        if (data.metric === 'pre_production_stock') {
            const hasBreakdownValues = rows.some(item => [
                item.stock_received_qty,
                item.pre_produced_qty,
                item.fabric_used_kg,
                item.pre_rejected_qty,
                item.pre_outside_qty,
                item.pending_pre_outside_qty
            ].some(value => value !== null && value !== undefined && value !== ''));
            const sourceBaseRows = hasBreakdownValues ? rows : rows.map(item => {
                const received = Number(row.received_qty || 0);
                const returned = Number(row.returned_qty || 0);
                const processGain = Number(row.process_gain_qty || 0);
                const stockReceived = received + returned + processGain;
                const produced = Number(row.produced_qty || 0);
                const fabricUsed = Number(row.conversion_used_qty || 0);
                const preRejected = Number(row.before_production_rejected_qty || 0);
                const preStock = Number(row.pre_production_stock || item.pre_production_stock || item.value || 0);
                const outsideDeduction = Math.max(0, stockReceived - produced - fabricUsed - preRejected - preStock);

                return Object.assign({}, item, {
                    received_qty: received,
                    returned_qty: returned,
                    process_gain_qty: processGain,
                    stock_received_qty: 0,
                    pre_produced_qty: produced,
                    fabric_used_kg: fabricUsed,
                    pre_rejected_qty: preRejected,
                    pre_outside_qty: outsideDeduction,
                    pending_pre_outside_qty: 0,
                    pre_production_stock: preStock
                });
            });
            const activeRows = sourceBaseRows.filter(item => [
                item.stock_received_qty,
                item.pre_produced_qty,
                item.fabric_used_kg,
                item.pre_rejected_qty,
                item.pre_outside_qty,
                item.pending_pre_outside_qty,
                item.pre_production_stock
            ].some(value => Number(value || 0) > 0));
            const sourceRows = activeRows.length ? activeRows : sourceBaseRows;
            const columns = [
                { key: 'received_qty', label: 'Received Qty', unit: unit },
                { key: 'returned_qty', label: 'External Processed Return Qty', unit: unit },
                { key: 'process_gain_qty', label: 'Process gain', unit: unit },
                { key: 'stock_received_qty', label: 'Received Stock', unit: unit },
                { key: 'pre_produced_qty', label: 'Produced', unit: unit },
                { key: 'fabric_used_kg', label: 'Fabric Used KG', unit: 'kg' },
                { key: 'pre_rejected_qty', label: 'Pre-Pro. Reject', unit: unit },
                { key: 'pre_outside_qty', label: 'Pre-Pro. Outside Sent', unit: unit },
                { key: 'pending_pre_outside_qty', label: 'Pending Outside', unit: unit }
            ].filter(column => sourceRows.some(item => Number(item[column.key] || 0) > 0));

            return [
                '<section class="app-department-status-detail-section">',
                '<h3>Pre-Pro. Stock Details</h3>',
                '<div class="app-department-status-computed-table-wrap">',
                '<table class="app-department-status-computed-table is-uniform">',
                '<thead><tr>',
                '<th>Item</th>',
                columns.map(column => '<th>' + esc(column.label) + '</th>').join(''),
                '<th>Pre-Pro. Stock</th>',
                '</tr></thead>',
                '<tbody>',
                sourceRows.map(item => [
                    '<tr>',
                    '<td>' + esc(item.label || '--') + '</td>',
                    columns.map(column => '<td class="is-num">' + esc((column.key === 'required_qty' && item.required_display) ? item.required_display : formatQuantity(Number(item[column.key] || 0), column.unit)) + '</td>').join(''),
                    '<td class="is-num"><strong>' + esc(formatQuantity(item.pre_production_stock == null ? item.value : item.pre_production_stock, unit)) + '</strong></td>',
                    '</tr>'
                ].join('')).join(''),
                '</tbody>',
                '</table>',
                '</div>',
                '</section>'
            ].join('');
        }

        if (data.metric === 'available_for_send_qty') {
            const availableRows = rows.filter(item => Number(item.available_for_send_qty || item.value || 0) > 0);

            return [
                '<section class="app-department-status-detail-section">',
                '<h3>Available for Send</h3>',
                '<div class="app-department-status-computed-table-wrap">',
                '<table class="app-department-status-computed-table is-uniform">',
                '<thead><tr>',
                '<th>Item</th>',
                '<th>Available Qty</th>',
                '<th>Deadline to Send</th>',
                '</tr></thead>',
                '<tbody>',
                availableRows.map(item => [
                    '<tr>',
                    '<td>' + esc(item.label || '--') + '</td>',
                    '<td class="is-num"><strong>' + esc(formatQuantity(item.available_for_send_qty == null ? item.value : item.available_for_send_qty, unit)) + '</strong></td>',
                    '<td>' + esc(formatDate(item.deadline)) + '</td>',
                    '</tr>'
                ].join('')).join(''),
                '<tr>',
                '<td><strong>Total</strong></td>',
                '<td class="is-num"><strong>' + esc(formatQuantity(data.total_quantity, unit)) + '</strong></td>',
                '<td>' + esc(formatDate(data.deadline)) + '</td>',
                '</tr>',
                '</tbody>',
                '</table>',
                '</div>',
                '</section>'
            ].join('');
        }

        if (data.metric === 'target_achieved_qty') {
            const targetRows = rows.filter(item => [
                item.required_qty,
                item.target_sent_qty,
                item.target_outside_qty,
                item.conversion_used_qty,
                item.target_achieved_qty,
                item.value
            ].some(value => Number(value || 0) > 0));
            const sourceRows = targetRows.length ? targetRows : rows;
            const showOutside = sourceRows.some(item => Number(item.target_outside_qty || 0) > 0);
            const showConversion = sourceRows.some(item => Number(item.conversion_used_qty || 0) > 0);
            const sumColumn = (key, fallbackKey = '') => sourceRows.reduce((total, item) => {
                const value = item[key] ?? (fallbackKey ? item[fallbackKey] : 0);
                return total + Number(value || 0);
            }, 0);

            return [
                '<section class="app-department-status-detail-section">',
                '<h3>Target Achieved Details</h3>',
                '<div class="app-department-status-computed-table-wrap">',
                '<table class="app-department-status-computed-table is-uniform">',
                '<thead><tr>',
                '<th>Item</th>',
                '<th>Total Target</th>',
                '<th>Sent</th>',
                showOutside ? '<th>Allowed Outside Target Sends</th>' : '',
                showConversion ? '<th>Conversion Used</th>' : '',
                '<th>Target Achieved</th>',
                '<th>Deadline</th>',
                '</tr></thead>',
                '<tbody>',
                sourceRows.map(item => [
                    '<tr>',
                    '<td>' + esc(item.label || '--') + '</td>',
                    '<td class="is-num">' + esc(item.required_display || formatQuantity(item.required_qty, unit)) + '</td>',
                    '<td class="is-num">' + esc(formatQuantity(item.target_sent_qty, unit)) + '</td>',
                    showOutside ? '<td class="is-num">' + esc(formatQuantity(item.target_outside_qty, unit)) + '</td>' : '',
                    showConversion ? '<td class="is-num">' + esc(formatQuantity(item.conversion_used_qty, unit)) + '</td>' : '',
                    '<td class="is-num"><strong>' + esc(formatQuantity(item.target_achieved_qty == null ? item.value : item.target_achieved_qty, unit)) + '</strong></td>',
                    '<td>' + esc(formatDate(item.deadline)) + '</td>',
                    '</tr>'
                ].join('')).join(''),
                '<tr>',
                '<td><strong>Total</strong></td>',
                '<td class="is-num"><strong>' + esc(formatQuantity(sumColumn('required_display_qty', 'required_qty'), unit)) + '</strong></td>',
                '<td class="is-num"><strong>' + esc(formatQuantity(sumColumn('target_sent_qty'), unit)) + '</strong></td>',
                showOutside ? '<td class="is-num"><strong>' + esc(formatQuantity(sumColumn('target_outside_qty'), unit)) + '</strong></td>' : '',
                showConversion ? '<td class="is-num"><strong>' + esc(formatQuantity(sumColumn('conversion_used_qty'), unit)) + '</strong></td>' : '',
                '<td class="is-num"><strong>' + esc(formatQuantity(data.total_quantity, unit)) + '</strong></td>',
                '<td>' + esc(formatDate(data.deadline)) + '</td>',
                '</tr>',
                '</tbody>',
                '</table>',
                '</div>',
                '</section>'
            ].join('');
        }

        return [
            '<section class="app-department-status-detail-section">',
            '<h3>Size / KG Details</h3>',
            '<div class="app-department-status-computed-table-wrap">',
            '<table class="app-department-status-computed-table">',
            '<thead><tr>',
            '<th>Item</th>',
            '<th>Required</th>',
            '<th>Target Achieved</th>',
            '<th>Remaining</th>',
            '<th>Pre-Pro. Stock</th>',
            '<th>Available</th>',
            '<th>Deadline</th>',
            '<th>Status</th>',
            '<th>Time</th>',
            '</tr></thead>',
            '<tbody>',
            rows.map(item => [
                '<tr>',
                '<td>' + esc(item.label || '--') + '</td>',
                '<td class="is-num">' + esc(item.required_display || formatQuantity(item.required_qty, unit)) + '</td>',
                '<td class="is-num">' + esc(formatQuantity(item.target_achieved_qty, unit)) + '</td>',
                '<td class="is-num">' + esc(formatQuantity(item.remaining_required_qty, unit)) + '</td>',
                '<td class="is-num">' + esc(formatQuantity(item.pre_production_stock, unit)) + '</td>',
                '<td class="is-num">' + esc(formatQuantity(item.available_for_send_qty, unit)) + '</td>',
                '<td>' + esc(formatDate(item.deadline)) + '</td>',
                '<td><span class="app-department-status-computed-badge is-' + esc(item.status || 'running') + '">' + esc(item.status_label || '--') + '</span></td>',
                '<td>' + esc(item.days_left == null ? '--' : (Number(item.days_left) < 0 ? Math.abs(Number(item.days_left)) + ' days late' : Number(item.days_left) + ' days left')) + '</td>',
                '</tr>'
            ].join('')).join(''),
            '</tbody>',
            '</table>',
            '</div>',
            '</section>'
        ].join('');
    }

    function renderPendingSentDetails(data, unit) {
        const rows = Array.isArray(data.size_totals) ? data.size_totals.filter(item => Number(item.value || 0) > 0) : [];

        return [
            '<section class="app-department-status-detail-section">',
            '<h3>Pending Sent Details</h3>',
            '<div class="app-department-status-computed-table-wrap">',
            '<table class="app-department-status-computed-table is-uniform">',
            '<thead><tr>',
            '<th>Item</th>',
            '<th>Pending Qty</th>',
            '</tr></thead>',
            '<tbody>',
            rows.map(item => [
                '<tr>',
                '<td>' + esc(item.name || item.label || '--') + '</td>',
                '<td class="is-num"><strong>' + esc(formatQuantity(item.value, unit)) + '</strong></td>',
                '</tr>'
            ].join('')).join(''),
            '<tr>',
            '<td><strong>Total</strong></td>',
            '<td class="is-num"><strong>' + esc(formatQuantity(data.total_quantity, unit)) + '</strong></td>',
            '</tr>',
            '</tbody>',
            '</table>',
            '</div>',
            '</section>',
            '<section class="app-department-status-detail-transactions">',
            Array.isArray(data.entries) && data.entries.length
                ? data.entries.map(entry => renderEntry(entry, unit)).join('')
                : '<div class="app-department-status-empty">' + esc(data.message || 'No pending sent transactions found for this selected cell.') + '</div>',
            '</section>'
        ].join('');
    }

    function renderCountdown(data) {
        if (data.metric !== 'deadline') {
            return '';
        }

        const countdown = data.countdown || {};
        const daysLeft = countdown.days_left;
        const status = countdown.status || 'unset';
        let label = 'No deadline set';
        let value = '--';
        let meta = data.deadline ? formatDate(data.deadline) : '--';

        if (daysLeft != null) {
            if (Number(daysLeft) < 0) {
                value = Math.abs(Number(daysLeft));
                label = value === 1 ? 'Day late' : 'Days late';
            } else if (Number(daysLeft) === 0) {
                value = 'Today';
                label = 'Deadline';
            } else {
                value = Number(daysLeft);
                label = Number(daysLeft) === 1 ? 'Day left' : 'Days left';
            }
        }

        return [
            '<section class="app-department-status-countdown is-' + esc(status) + '">',
            '<div>',
            '<span>' + esc(label) + '</span>',
            '<strong>' + esc(value) + '</strong>',
            '</div>',
            '<em>' + esc(meta) + '</em>',
            '</section>'
        ].join('');
    }

    function rowOverviewCard(row, column, index) {
        const value = displayMetric(row, column);
        const className = [
            'app-department-status-row-metric',
            ['required_qty', 'target_achieved_qty', 'available_for_send_qty'].includes(column.key) ? 'is-emphasis' : '',
            ['remaining_required_qty', 'before_production_rejected_qty', 'after_production_rejected_qty', 'process_loss_qty'].includes(column.key) ? 'is-warning' : '',
            column.key === 'status_label' ? 'is-status' : ''
        ].filter(Boolean).join(' ');

        return [
            '<article class="' + esc(className) + '">',
            '<span>' + esc(column.label) + '</span>',
            '<strong>' + esc(value) + '</strong>',
            '</article>'
        ].join('');
    }

    function renderDepartmentOverview(row, data = null) {
        const selectedOrder = orderField.options[orderField.selectedIndex]?.text || '';
        const overviewColumns = metricColumns.filter(column => column.key !== 'department_name');
        const entries = Array.isArray(data?.entries) ? data.entries : [];

        detailContent.innerHTML = [
            '<div class="app-department-status-detail-head">',
            '<p>' + esc(data?.order_label || selectedOrder || 'Department Overall Status') + '</p>',
            '<h2 id="app-department-status-detail-title">Department Row Details</h2>',
            '</div>',
            '<section class="app-department-status-row-overview">',
            '<div class="app-department-status-row-hero">',
            '<span>Department</span>',
            '<h3>' + esc(row.department_name || '--') + '</h3>',
            '<p>' + esc(row.unit === 'kg' ? 'KG row' : 'Piece row') + '</p>',
            '</div>',
            '<div class="app-department-status-row-metrics">',
            overviewColumns.map((column, index) => rowOverviewCard(row, column, index + 1)).join(''),
            '</div>',
            '</section>',
            '<section class="app-department-status-detail-transactions">',
            '<div class="app-department-status-detail-section">',
            '<h3>Department Transactions</h3>',
            '<p>' + esc(data ? ((data.totals?.transactions || 0) + ' transaction(s) found for this department row.') : 'Loading department transactions...') + '</p>',
            '</div>',
            data
                ? (entries.length
                    ? entries.map(entry => renderEntry(entry, data.unit || row.unit)).join('')
                    : '<div class="app-department-status-empty">' + esc(data.message || 'No transactions found for this department row.') + '</div>')
                : '<div class="app-department-status-detail-loading">Loading transactions...</div>',
            '</section>'
        ].join('');
    }

    function renderDetailData(row, column, data) {
        const selectedOrder = orderField.options[orderField.selectedIndex]?.text || '';
        const unit = data.unit || row.unit;
        const totals = data.totals || {};
        const isComputed = Array.isArray(data.computed_rows);
        const notApplicable = Boolean(data.target_not_applicable);
        const primaryLabel = data.metric === 'status_label' ? 'Target Achieved Total' : (data.metric_label || column.label);
        const gridCards = [
            detailStat(primaryLabel, notApplicable ? '-' : formatQuantity(data.total_quantity, unit), true)
        ];

        if (notApplicable) {
            gridCards.push(detailStat('Configured target', data.target_basis_label || '-'));
        } else {
            gridCards.push(detailStat(isComputed ? 'Total' : 'Transaction total', formatQuantity(data.total_quantity, unit)));
        }

        if (!isComputed && !notApplicable) {
            gridCards.push(detailStat('Transactions', totals.transactions || 0));
        }

        if (Number(totals.process_loss || 0) > 0) {
            gridCards.push(detailStat('Process loss', formatQuantity(totals.process_loss, unit)));
        }

        if (Number(totals.process_gain || 0) > 0) {
            gridCards.push(detailStat('Process gain', formatQuantity(totals.process_gain, unit)));
        }

        if (Number(totals.fabric_used_kg || 0) > 0) {
            gridCards.push(detailStat('Fabric used KG', formatQuantity(totals.fabric_used_kg, 'kg')));
        }

        const context = [
            ['Order', data.order_label || selectedOrder || '--'],
            ['Department', data.department_name || row.department_name || '--'],
            ['Unit', data.unit_label || (unit === 'kg' ? 'KG' : 'Pcs')],
            isComputed ? ['Rows', (data.computed_rows || []).length] : ['Transactions', totals.transactions || 0],
            ['Formula', data.formula || 'Direct transaction total']
        ];

        detailContent.innerHTML = [
            '<div class="app-department-status-detail-head">',
            '<p>' + esc(data.order_label || selectedOrder || 'Department Overall Status') + '</p>',
            '<h2 id="app-department-status-detail-title">' + esc(data.metric_label || column.label) + ' - ' + esc(data.department_name || row.department_name || '') + '</h2>',
            '</div>',
            renderCountdown(data),
            '<section class="app-department-status-detail-grid">',
            gridCards.join(''),
            '</section>',
            '<section class="app-department-status-detail-section">',
            '<h3>Context</h3>',
            renderDetailList(context),
            '</section>',
            isComputed ? renderComputedRows(data, unit, row) : (data.metric === 'pending_sent_qty' ? renderPendingSentDetails(data, unit) : [
                '<section class="app-department-status-breakdown-grid">',
                renderNamedTotals('Size / Item Breakdown', data.size_totals || [], data.metric === 'conversion_used_qty' ? 'pcs' : unit),
                renderNamedTotals('Date Breakdown', data.date_totals || [], unit),
                '</section>',
                '<section class="app-department-status-detail-transactions">',
                Array.isArray(data.entries) && data.entries.length
                    ? data.entries.map(entry => renderEntry(entry, unit)).join('')
                    : '<div class="app-department-status-empty">' + esc(data.message || 'No transactions found for this selected cell.') + '</div>',
                '</section>'
            ].join(''))
        ].join('');
    }

    async function openDetail(row, column) {
        const orderId = latestReport?.selected_order_id || orderField.value || initialOrderId || '';
        const params = new URLSearchParams({
            order_id: orderId,
            department_id: row.department_id || '',
            unit: row.unit || 'pcs',
            metric: column.key
        });

        const wasHidden = detailOverlay.hidden;
        detailOverlay.hidden = false;
        document.body.style.overflow = 'hidden';

        if (wasHidden) {
            detailHistoryStateActive = true;
            window.history.pushState({ appDepartmentStatusDetail: true }, '', window.location.href);
        }

        if (column.key === 'department_name') {
            renderDepartmentOverview(row);
        } else {
            detailContent.innerHTML = '<div class="app-department-status-detail-loading">Loading details...</div>';
        }

        try {
            const response = await fetch(apiBase + '/frontend-reports/department-overall-status/details?' + params.toString(), {
                credentials: 'same-origin',
                headers: { 'X-WP-Nonce': nonce }
            });

            if (!response.ok) {
                const error = await response.json().catch(() => ({ message: response.statusText }));
                throw new Error(error.message || 'Could not load selected cell details.');
            }

            const data = await response.json();
            if (column.key === 'department_name') {
                renderDepartmentOverview(row, data);
            } else {
                renderDetailData(row, column, data);
            }
        } catch (error) {
            detailContent.innerHTML = '<div class="app-department-status-empty">' + esc(error.message) + '</div>';
        }
    }

    function closeDetail(fromPopState = false) {
        if (!fromPopState && detailHistoryStateActive) {
            window.history.back();
            return;
        }

        detailHistoryStateActive = false;
        detailOverlay.hidden = true;
        detailContent.innerHTML = '';
        document.body.style.overflow = '';
    }

    window.addEventListener('popstate', () => {
        if (!detailOverlay.hidden) {
            closeDetail(true);
        }
    });

    async function loadReport(orderId = '') {
        refreshButton.disabled = true;
        const defaultColumns = metricColumns.filter(column => !column.conditional);
        renderHeader(defaultColumns);
        body.innerHTML = emptyRow('Loading department status...', defaultColumns);

        const params = new URLSearchParams();

        if (orderId) {
            params.set('order_id', orderId);
        } else if (initialOrderId) {
            params.set('order_id', initialOrderId);
        }

        try {
            const response = await fetch(apiBase + '/frontend-reports/department-overall-status?' + params.toString(), {
                credentials: 'same-origin',
                headers: { 'X-WP-Nonce': nonce }
            });

            if (!response.ok) {
                const error = await response.json().catch(() => ({ message: response.statusText }));
                throw new Error(error.message || 'Could not load department status.');
            }

            const data = await response.json();
            latestReport = data;
            renderOrders(data.orders || [], data.selected_order_id || 0);
            renderSummary(data);
            renderRows(data.rows || []);
        } catch (error) {
            const columns = activeMetricColumns(latestReport?.rows || []);
            body.innerHTML = '<tr><td colspan="' + esc(columns.length || metricColumns.length) + '"><div class="app-department-status-empty">' + esc(error.message) + '</div></td></tr>';
        } finally {
            refreshButton.disabled = false;
        }
    }

    orderField.addEventListener('change', () => loadReport(orderField.value));
    refreshButton.addEventListener('click', () => loadReport(orderField.value));
    body.addEventListener('click', event => {
        const cell = event.target.closest('td[data-row-index][data-column-index]');

        if (!cell) {
            return;
        }

        const row = latestReport?.rows?.[Number(cell.dataset.rowIndex)];
        const column = activeMetricColumns(latestReport?.rows || [])[Number(cell.dataset.columnIndex)];

        if (row && column) {
            openDetail(row, column);
        }
    });
    body.addEventListener('keydown', event => {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }

        const cell = event.target.closest('td[data-row-index][data-column-index]');

        if (!cell) {
            return;
        }

        event.preventDefault();
        const row = latestReport?.rows?.[Number(cell.dataset.rowIndex)];
        const column = activeMetricColumns(latestReport?.rows || [])[Number(cell.dataset.columnIndex)];

        if (row && column) {
            openDetail(row, column);
        }
    });
    detailClose.addEventListener('click', () => closeDetail());
    detailOverlay.addEventListener('click', event => {
        if (event.target === detailOverlay) {
            closeDetail();
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !detailOverlay.hidden) {
            closeDetail();
        }
    });

    loadReport();
})();
</script>
