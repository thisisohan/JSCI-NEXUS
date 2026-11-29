<?php
/**
 * Template Name: App Transactions Frontend
 */

defined( 'ABSPATH' ) || exit;

$app_roles_class       = '\Snivertech\Sohan\App\Roles';
$app_access_class      = '\Snivertech\Sohan\App\Access_Manager';
$app_rest_router_class = '\Snivertech\Sohan\App\REST_Router';

if ( defined( 'APP_NEXUS_URL' ) && defined( 'APP_NEXUS_VERSION' ) && class_exists( $app_access_class ) && class_exists( $app_rest_router_class ) ) {
    wp_enqueue_style(
        'app-nexus-admin',
        APP_NEXUS_URL . 'assets/css/admin.css',
        [],
        APP_NEXUS_VERSION
    );

    wp_enqueue_script(
        'app-nexus-admin',
        APP_NEXUS_URL . 'assets/js/admin.js',
        [ 'wp-api-fetch', 'wp-i18n' ],
        APP_NEXUS_VERSION,
        true
    );

    $transaction_access = [];

    foreach ( $app_access_class::transaction_management_access_keys() as $key ) {
        $transaction_access[ $key ] = $app_access_class::user_can_manage_transaction_action( get_current_user_id(), $key );
    }

    $transaction_access['void'] = false;

    wp_localize_script( 'app-nexus-admin', 'AppConfig', [
        'apiBase' => rest_url( $app_rest_router_class::NAMESPACE ),
        'nonce'   => wp_create_nonce( 'wp_rest' ),
        'version' => APP_NEXUS_VERSION,
        'currentUser' => [
            'id'                => get_current_user_id(),
            'role'              => implode( ', ', wp_get_current_user()->roles ),
            'caps'              => [],
            'orderAccess'       => [],
            'transactionAccess' => $transaction_access,
            'MessageAccess'     => false,
            'isFrontendTransactionsPage' => true,
        ],
        'accessManagement' => [
            'users'                    => [],
            'caps'                     => [],
            'productionEntryMatrix'    => [],
            'entryTypes'               => [],
            'orderAccessOptions'       => [],
            'transactionAccessOptions' => [],
            'MessageAccessOptions'     => [],
            'reportOptions'            => [],
            'roleOptions'              => [],
        ],
    ] );
}

get_header();

if ( ! is_user_logged_in() ) {
    wp_login_form();
    get_footer();
    return;
}

if ( ! class_exists( $app_roles_class ) || ! $app_roles_class::user_can_use_app() ) {
    echo '<div style="max-width:900px;margin:40px auto;padding:20px;background:#fff3cd;color:#664d03;border-radius:6px;">You do not have access to use this app.</div>';
    get_footer();
    return;
}

if ( ! class_exists( $app_access_class ) || ! $app_access_class::user_can_manage_transaction_action( get_current_user_id(), 'view' ) ) {
    echo '<div style="max-width:900px;margin:40px auto;padding:20px;background:#fff3cd;color:#664d03;border-radius:6px;">You do not have access to view the Transactions page.</div>';
    get_footer();
    return;
}
?>
<div class="app-main-content app-transactions-shell">
    <div class="app-page-head app_head transection_page_head">
        <div class="app-page-head__main app-head-flex">
            <i class="fa-solid fa-up-down app-page-head__icon report-icon"></i>
            <div class="app-page-head__content app-head-content">
                <h1 class="app-page-head__title report-title">Transactions</h1>
                <p>All the production transactions.</p>
            </div>
        </div>
    </div>
        <div class="Message"></div>
    <div class="app-main-content-inner">
        <div id="app-nexus-app" class="main-content-area" data-page="transactions"></div>
    </div>
</div>

<style>
body {
    background:
        radial-gradient(circle at top left, rgba(20, 184, 166, .10), transparent 26%),
        linear-gradient(180deg, #f7fbff 0%, #edf4fb 100%);
}

.transection_page_head{
    padding: 0;
}

.plugin_page_transection{
    display: none !important;
    opacity: 0 !important;
    visibility: hidden !important;
    height: 0 !important;
    width: 0 !important;
}

#app-nexus-app a[href="/home/"],
#app-nexus-app #app-voided-transactions-btn,
#app-nexus-app #app-rejected-voided-transactions-btn {
    display: none !important;
}

#app-nexus-app .app-nexus-wrap {
    max-width: 100%;
}
#app-active-transactions-btn{
    display: none;
}
#app-nexus-app .app-nexus-wrap > div:first-child {
    justify-content: space-between;
    background: #01C4C6;
    color: #fff;
    padding: 16px 20px;
    display: flex;
    flex-direction: row;
    align-items: center;
    padding: 29px 106px;
    position: relative;
}
#app-nexus-app .app-nexus-wrap > div:first-child:before {
    width: 65px;
    height: 65px;
    position: absolute;
    background: #ffffff;
    content: "";
    left: 24px;
    top: 17px;
    border-radius: 50px;
}
#app-nexus-app .app-nexus-wrap > div:first-child:after {
    content: "\f0ec";
    color: #01c4c6;
    position: absolute;
    left: 44px;
    top: 40px;
    font-size: 25px;
    font-family: 'FontAwesome';
}

#app-nexus-app .app-nexus-wrap > div:first-child h1 {
    color: #ffffff;
    font-size: 30px;
    font-weight: 800;
    letter-spacing: -.02em;
}

#app-nexus-app #app-active-transactions-btn {
    border-color: rgba(255, 255, 255, .18);
    background: rgba(255, 255, 255, .16);
    color: #ffffff;
    box-shadow: inset 0 0 0 1px rgba(255,255,255,.08);
}

#app-nexus-app .app-btn.app-btn--primary#app-active-transactions-btn {
    background: #ffffff;
    color: #0f172a;
    border-color: #ffffff;
}

#app-nexus-app .app-transaction-filters {
    margin-bottom: 20px !important;
    padding: 14px 16px 16px;
    border-radius: 16px;
    border: 1px solid rgba(191, 219, 254, .72);
    background:
        radial-gradient(circle at top right, rgba(14, 165, 233, .08), transparent 24%),
        linear-gradient(180deg, rgba(255, 255, 255, .98) 0%, rgba(248, 251, 255, .98) 100%);
    box-shadow: 0 10px 24px rgba(15, 23, 42, .06);
}

#app-nexus-app .app-transaction-filters__title {
    font-size: 15px;
    margin: 0 0 2px;
}

#app-nexus-app .app-transaction-filters__subtitle {
    margin: 0;
    font-size: 11px;
    color: #64748b;
}

#app-nexus-app .app-transaction-filters__header {
    margin-bottom: 10px;
}

#app-nexus-app .app-transaction-filters__grid {
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 10px;
    align-items: end;
}

#app-nexus-app .app-transaction-filters__field label {
    margin-bottom: 4px;
    font-size: 11px;
    letter-spacing: .05em;
}

#app-nexus-app .app-transaction-filters__field input,
#app-nexus-app .app-transaction-filters__field select {
    height: 38px;
    border-radius: 10px;
    background: #ffffff;
    font-size: 12px;
    padding: 8px 10px;
}

#app-nexus-app .app-transaction-filters__actions {
    display: flex;
    gap: 8px;
    align-items: end;
    flex-wrap: nowrap;
}

#app-nexus-app #app-transaction-apply-filters,
#app-nexus-app #app-transaction-clear-filters {
    height: 38px;
    padding: 0 12px;
    font-size: 12px;
    white-space: nowrap;
}

#app-nexus-app .app-table {
    border: 1px solid #dbe5f0;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 18px 44px rgba(15, 23, 42, .08);
    background: rgba(255, 255, 255, .98);
}

#app-nexus-app .app-table thead th {
    background: linear-gradient(180deg, #f8fbff 0%, #eef5fb 100%);
    color: #334155;
    padding: 8px 13px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    border-bottom: 1px solid #d9e4ef;
}

#app-nexus-app .app-table tbody td {
    padding: 0px 10px;
    border-bottom: 1px solid #e8eef5;
    font-size: 13px;
    vertical-align: middle;
    color: #0f172a;
}

#app-nexus-app .app-table tbody tr {
    transition: transform .16s ease, box-shadow .16s ease, background-color .16s ease;
    height: 45px;
}

#app-nexus-app .app-table tbody tr:nth-child(even) td {
    background: #fcfdff;
}

#app-nexus-app .app-table tbody tr:hover td {
    background: #f3f9ff;
}

#app-nexus-app .app-table tbody td:first-child {
    font-weight: 700;
}



#app-nexus-app .app-table td code {
    display: inline-block;
    padding: 0px 0px 0 5px;
    border-radius: 12px;
    background: none;
    border: none;
    color: #494949;
    font-size: 11px !important;
    font-weight: 700;
}

#app-nexus-app .app-table td:last-child {
    min-width: 170px;
}

#app-nexus-app .app-table td:last-child .app-btn {
    margin-right: 0;
    margin-bottom: 0;
    min-width: 0;
    font-weight: 700;
    padding: 6px 14px;
    height: 30px;
}
.app-view-tx {
    background: #12a797;
    color: #fff;
}
.app-edit-tx {
    background: #FFC107;
    color: #795548;
}

#app-nexus-app .app-badge {
    padding: 0px 0px;
    font-size: 11px;
    box-shadow: none;
}
.app-badge--confirmed {
    /*background: none;*/
    color: #0f5132;
}
.app-badge--pending {
    background: none;
    color: #856404;
}

#app-nexus-app .app-transactions-page-btn,
#app-nexus-app #app-transaction-apply-filters,
#app-nexus-app #app-transaction-clear-filters,
#app-nexus-app .app-table .app-btn {
    border-radius: 12px;
}

@media (max-width: 1100px) {
    #app-nexus-app .app-table {
        display: block;
        overflow-x: auto;
        white-space: nowrap;
    }

    #app-nexus-app .app-transaction-filters__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    #app-nexus-app .app-transaction-filters__actions {
        flex-wrap: wrap;
    }
}

@media (max-width: 782px) {
    #app-nexus-app {
        padding: 14px 12px 34px;
    }

    #app-nexus-app .app-nexus-wrap > div:first-child {
        padding: 16px;
        border-radius: 20px;
    }

    #app-nexus-app .app-nexus-wrap > div:first-child h1 {
        font-size: 24px;
    }

    #app-nexus-app .app-transaction-filters {
        border-radius: 20px;
    }

    #app-nexus-app .app-transaction-filters__grid {
        grid-template-columns: 1fr;
    }

    #app-nexus-app .app-table {
        border-radius: 18px;
    }

}
</style>

<script>
document.addEventListener( 'DOMContentLoaded', () => {
    const app = document.getElementById( 'app-nexus-app' );

    if ( ! app ) {
        return;
    }

    const shortenSendOutsideFactoryLabel = () => {
        app.querySelectorAll( '.app-table tbody tr td:nth-child(3)' ).forEach( cell => {
            const text = ( cell.textContent || '' ).trim();

            if ( text.includes( 'Send Outside Factory' ) ) {
                cell.textContent = text.replace( 'Send Outside Factory', 'S.O.F.' );
            }
        } );
    };

    shortenSendOutsideFactoryLabel();

    const observer = new MutationObserver( () => shortenSendOutsideFactoryLabel() );
    observer.observe( app, { childList: true, subtree: true } );
} );
</script>

<?php
get_footer();
