<?php
defined( 'ABSPATH' ) || exit;
?>

<script type="text/template" id="app-transfer-modal-template">
<div id="app-transfer-modal" style="
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.6);
    z-index:99999;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
">

    <div style="
        background:#fff;
        width:100%;
        max-width:650px;
        border-radius:10px;
        overflow:hidden;
        box-shadow:0 10px 30px rgba(0,0,0,0.25);
        max-height:90vh;
        display:flex;
        flex-direction:column;
    ">

        <div style="
            background:#2271b1;
            color:#fff;
            padding:16px 20px;
            display:flex;
            justify-content:space-between;
            align-items:center;
        ">
            <h2 style="margin:0;font-size:20px;">
                Incoming Transfer Details
            </h2>

            <button
                id="app-close-modal"
                style="
                    background:none;
                    border:none;
                    color:#fff;
                    font-size:28px;
                    cursor:pointer;
                "
            >
                &times;
            </button>
        </div>

        <div style="
            padding:20px;
            background:#f4f6f9;
            overflow-y:auto;
            flex:1;
        ">

            <div style="
                background:linear-gradient(135deg,#2271b1,#00b894);
                border-radius:12px;
                padding:18px 20px;
                color:#fff;
                margin-bottom:18px;
                box-shadow:0 4px 15px rgba(0,0,0,0.08);
            ">

                <div style="
                    font-size:20px;
                    font-weight:700;
                    display:flex;
                    align-items:center;
                    gap:10px;
                    flex-wrap:wrap;
                ">
                    <span>${tx.from_department_name || '-'}</span>
                        →
                    <span>${tx.to_department_name || '-'}</span>
                </div>

            </div>

            <div style="
                display:grid;
                grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
                gap:14px;
                margin-bottom:20px;
            ">

                <div style="
                    background:#fff;
                    border-radius:12px;
                    padding: 12px;
                    border:1px solid #e5e7eb;
                    max-width:100%;
                ">
                    <div style="
                        font-size:12px;
                        color:#6b7280;
                        text-transform:uppercase;
                    ">
                        Trx. no: <strong style="color:#000000;">${tx.tx_number || '-'}</strong>
                    </div>
                </div>

                <div style="
                    background:#fff;
                    border-radius:10px;
                    padding:12px;
                    border:1px solid #e5e7eb;
                ">
                    <div style="
                        font-size:12px;
                        color:#6b7280;
                        text-transform:uppercase;
                    ">
                        Trx. Time: <strong style="color:#000000;">${
                            window.AppDateTime?.formatDateTime(tx.created_at, '-') || '-'
                        }</strong>
                    </div>
                </div>

                <div style="
                    background:#fff;
                    border-radius:10px;
                    padding:12px;
                    border:1px solid #e5e7eb;
                ">
                    <div style="
                        font-size:12px;
                        color:#6b7280;
                        text-transform:uppercase;
                    ">
                        Order No: <strong style="color:#000000;">${escapeHtml(tx.order_number || ('#' + tx.order_id))}</strong>
                        ${tx.reference_number ? ` | Ref: <strong style="color:#000000;">${escapeHtml(tx.reference_number)}</strong>` : ''}
                    </div>
                </div>

                <div style="
                    background:#fff;
                    border-radius:10px;
                    padding:12px;
                    border:1px solid #e5e7eb;
                ">
                    <div style="
                        font-size:12px;
                        color:#6b7280;
                        text-transform:uppercase;
                    ">
                        Buyer Name: <strong style="color:#000000;">${tx.buyer_name || '-'}</strong>
                    </div>
                </div>

            </div>

            <div style="
                background:#fff;
                border-radius:12px;
                overflow:hidden;
                border:1px solid #e5e7eb;
            ">

                <div style="
                    padding:14px 18px;
                    border-bottom:1px solid #e5e7eb;
                    font-weight:700;
                    font-size:16px;
                    background:#fafafa;
                ">
                    Transfer Quantities
                </div>

                <table style="
                    width:100%;
                    border-collapse:collapse;
                ">
                    <thead>
                        <tr>
                            <th style="
                                padding:14px 18px;
                                text-align:left;
                                background:#f9fafb;
                                border-bottom:1px solid #e5e7eb;
                            ">
                                Size
                            </th>

                            <th style="
                                padding:14px 18px;
                                text-align:left;
                                background:#f9fafb;
                                border-bottom:1px solid #e5e7eb;
                            ">
                                Quantity
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        ${(tx.items || []).map(item => `
                            <tr>
                                <td style="
                                    padding:14px 18px;
                                    border-bottom:1px solid #f1f1f1;
                                ">
                                    ${item.size_label}
                                </td>

                                <td style="
                                    padding:14px 18px;
                                    border-bottom:1px solid #f1f1f1;
                                    font-weight:600;
                                    color:#2271b1;
                                ">
                                    ${item.quantity}
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>

            </div>

            <div style="
                padding: 14px 0 0 0;
            ">
                <button type="button"
                        class="app-accept-transfer"
                        data-id="${tx.id}"
                        style="background:#198754;color:#fff;border:none;padding:9px 80px;cursor:pointer;border-radius:4px;margin-left:6px">
                    Accept
                </button>
                <button type="button"
                        class="app-decline-transfer"
                        data-id="${tx.id}"
                        style="background:#dc3545;color:#fff;border:none;padding:8px 12px;cursor:pointer;border-radius:4px;margin-left:6px">
                    Decline
                </button>
            </div>

        </div>

    </div>

</div>
</script>
