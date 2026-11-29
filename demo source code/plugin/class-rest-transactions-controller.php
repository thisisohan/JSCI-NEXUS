<?php
/**
 * REST controller – Transactions.
 *
 * Endpoints:
 *   GET    /app-nexus-by_sohan/v1/transactions
 *   POST   /app-nexus-by_sohan/v1/transactions
 *   GET    /app-nexus-by_sohan/v1/transactions/{id}
 *   PUT    /app-nexus-by_sohan/v1/transactions/{id}
 *   POST   /app-nexus-by_sohan/v1/transactions/{id}/update
 *   POST   /app-nexus-by_sohan/v1/transactions/{id}/confirm
 *   POST   /app-nexus-by_sohan/v1/transactions/{id}/void
 *
 * @package Snivertech\Sohan\App
 */

namespace Snivertech\Sohan\App;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Class REST_Transactions_Controller
 */
class REST_Transactions_Controller {

    protected string $namespace = REST_Router::NAMESPACE;
    protected string $rest_base = 'transactions';

    public function register_routes(): void {

        register_rest_route( $this->namespace, '/' . $this->rest_base, [
            [
                'methods'             => 'GET',
                'callback'            => [ $this, 'get_items' ],
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
            ],
            [
                'methods'             => 'POST',
                'callback'            => [ $this, 'create_item' ],
                'permission_callback' => fn() => Roles::current_user_can( 'app_create_transaction' ),
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)', [
            [
                'methods'             => 'GET',
                'callback'            => [ $this, 'get_item' ],
                'permission_callback' => [ $this, 'get_item_permissions_check' ],
            ],
            [
                'methods'             => 'PUT,PATCH',
                'callback'            => [ $this, 'update_item' ],
                'permission_callback' => fn() => Access_Manager::user_can_manage_transaction_action( get_current_user_id(), 'edit' ),
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)/update', [
            [
                'methods'             => 'POST',
                'callback'            => [ $this, 'update_item' ],
                'permission_callback' => fn() => Access_Manager::user_can_manage_transaction_action( get_current_user_id(), 'edit' ),
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)/confirm', [
            [
                'methods'             => 'POST',
                'callback'            => [ $this, 'confirm_item' ],
                'permission_callback' => [ $this, 'confirm_or_decline_permissions_check' ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)/decline', [
            [
                'methods'             => 'POST',
                'callback'            => [ $this, 'decline_item' ],
                'permission_callback' => [ $this, 'confirm_or_decline_permissions_check' ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)/void', [
            [
                'methods'             => 'POST',
                'callback'            => [ $this, 'void_item' ],
                'permission_callback' => fn() => Access_Manager::user_can_manage_transaction_action( get_current_user_id(), 'void' ),
            ],
        ] );
    }

    // ── Handlers ──────────────────────────────────────────────────────────────

    public function get_items_permissions_check( WP_REST_Request $request ): bool {
        if ( Access_Manager::user_can_manage_transaction_action( get_current_user_id(), 'view' ) ) {
            return true;
        }

        return $this->request_is_accessible_incoming_transfer_collection( $request );
    }

    public function get_item_permissions_check( WP_REST_Request $request ): bool {
        if ( Access_Manager::user_can_manage_transaction_action( get_current_user_id(), 'view_transaction' ) ) {
            return true;
        }

        return $this->user_can_access_pending_incoming_transfer( (int) $request->get_param( 'id' ) );
    }

    public function confirm_or_decline_permissions_check( WP_REST_Request $request ): bool {
        if ( Roles::current_user_can( 'app_confirm_transaction' ) ) {
            return true;
        }

        return $this->user_can_access_pending_incoming_transfer( (int) $request->get_param( 'id' ) );
    }

    private function request_is_accessible_incoming_transfer_collection( WP_REST_Request $request ): bool {
        $to_dept_id = (int) $request->get_param( 'to_dept_id' );

        return $to_dept_id > 0
            && 'pending' === sanitize_key( (string) $request->get_param( 'status' ) )
            && 'send' === sanitize_key( (string) $request->get_param( 'tx_type' ) )
            && Access_Manager::user_can_access_department_type( get_current_user_id(), $to_dept_id, 'accept_transfers' );
    }

    private function user_can_access_pending_incoming_transfer( int $id ): bool {
        global $wpdb;

        $tx = $wpdb->get_row( $wpdb->prepare(
            "SELECT tx_type, status, to_dept_id FROM `" . Database::transactions() . "` WHERE id = %d AND deleted_at IS NULL",
            $id
        ) );

        return $tx
            && 'send' === $tx->tx_type
            && 'pending' === $tx->status
            && Access_Manager::user_can_access_department_type(
                get_current_user_id(),
                (int) $tx->to_dept_id,
                'accept_transfers'
            );
    }

    public function get_items( WP_REST_Request $request ): WP_REST_Response {
        global $wpdb;

        $table    = Database::transactions();
        $orders_table = Database::orders();
        $departments_table = Database::departments();
        $transaction_items_table = Database::transaction_items();
        $page     = max( 1, (int) $request->get_param( 'page' ) );
        $per_page = min( 100, max( 1, (int) ( $request->get_param( 'per_page' ) ?: 20 ) ) );
        $offset   = ( $page - 1 ) * $per_page;
        $include_voided = rest_sanitize_boolean( $request->get_param( 'include_voided' ) );
        $include_declined = rest_sanitize_boolean( $request->get_param( 'include_declined' ) );
        $declined_only = rest_sanitize_boolean( $request->get_param( 'declined_only' ) );
        $exclude_declined = rest_sanitize_boolean( $request->get_param( 'exclude_declined' ) );
        $department_id = (int) ( $request->get_param( 'department_id' ) ?: 0 );
        $created_date  = sanitize_text_field( (string) $request->get_param( 'created_date' ) );
        $tx_number     = sanitize_text_field( (string) $request->get_param( 'tx_number' ) );
        $order_number  = sanitize_text_field( (string) $request->get_param( 'order_number' ) );

        $declined_transaction_ids_sql = $wpdb->prepare(
            "
            SELECT log.object_id
            FROM `" . Database::logs() . "` log
            WHERE log.object_type = %s
            AND log.action = %s
            AND log.new_value LIKE %s
            ",
            Logger::TYPE_TRANSACTION,
            Logger::ACTION_VOID,
            '%\"reason\":\"declined\"%'
        );

        if ( $include_voided ) {
            $where = 'WHERE 1=1';
        } elseif ( $include_declined ) {
            $where = "WHERE (
                tx.deleted_at IS NULL
                OR tx.id IN ({$declined_transaction_ids_sql})
            )";
        } else {
            $where = 'WHERE tx.deleted_at IS NULL';
        }

        $params = [];

        if ( $v = $request->get_param( 'order_id' ) ) {
            $where   .= " AND tx.order_id = %d";
            $params[] = (int) $v;
        }
        if ( $v = $request->get_param( 'status' ) ) {
            $where   .= " AND tx.status = %s";
            $params[] = sanitize_key( $v );
        }
        if ( $v = $request->get_param( 'from_dept_id' ) ) {
            $where   .= " AND tx.from_dept_id = %d";
            $params[] = (int) $v;
        }
        if ( $v = $request->get_param( 'to_dept_id' ) ) {
            $where   .= " AND tx.to_dept_id = %d";
            $params[] = (int) $v;
        }
        if ( $v = $request->get_param( 'tx_type' ) ) {
            $where   .= " AND tx.tx_type = %s";
            $params[] = sanitize_key( $v );
        }
        if ( '' !== $tx_number ) {
            $search_like = '%' . $wpdb->esc_like( $tx_number ) . '%';
            $where   .= " AND ( tx.tx_number LIKE %s OR o.order_number LIKE %s )";
            $params[] = $search_like;
            $params[] = $search_like;
        }
        if ( '' !== $order_number ) {
            $where   .= " AND o.order_number LIKE %s";
            $params[] = '%' . $wpdb->esc_like( $order_number ) . '%';
        }
        if ( $department_id > 0 ) {
            $where   .= " AND ( tx.from_dept_id = %d OR tx.to_dept_id = %d )";
            $params[] = $department_id;
            $params[] = $department_id;
        }
        if ( '' !== $created_date && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $created_date ) ) {
            $where   .= " AND DATE(tx.created_at) = %s";
            $params[] = $created_date;
        }
        if ( $declined_only ) {
            $where .= " AND tx.id IN ({$declined_transaction_ids_sql})";
        } elseif ( $exclude_declined ) {
            $where .= " AND tx.id NOT IN ({$declined_transaction_ids_sql})";
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $total = (int) $wpdb->get_var(
            $params
                ? $wpdb->prepare(
                    "
                    SELECT COUNT(*)
                    FROM `{$table}` tx
                    LEFT JOIN `{$orders_table}` o
                        ON o.id = tx.order_id
                    {$where}
                    ",
                    ...$params
                )
                : "
                    SELECT COUNT(*)
                    FROM `{$table}` tx
                    LEFT JOIN `{$orders_table}` o
                        ON o.id = tx.order_id
                    {$where}
                "
        );

        $query_params   = array_merge( $params, [ $per_page, $offset ] );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $rows = $wpdb->get_results( $wpdb->prepare(
            "
            SELECT
                tx.*,
                o.order_number,
                o.reference_number,
                o.buyer_name,
                from_dept.name AS from_department_name,
                to_dept.name AS to_department_name,
                CASE
                    WHEN tx.id IN ({$declined_transaction_ids_sql}) THEN 1
                    ELSE 0
                END AS is_declined,
                COALESCE(item_totals.total_amount, 0) AS total_amount
            FROM `{$table}` tx
            LEFT JOIN `{$orders_table}` o
                ON o.id = tx.order_id
            LEFT JOIN `{$departments_table}` from_dept
                ON from_dept.id = tx.from_dept_id
            LEFT JOIN `{$departments_table}` to_dept
                ON to_dept.id = tx.to_dept_id
            LEFT JOIN (
                SELECT transaction_id, SUM(quantity) AS total_amount
                FROM `{$transaction_items_table}`
                GROUP BY transaction_id
            ) item_totals
                ON item_totals.transaction_id = tx.id
            {$where}
            ORDER BY tx.created_at DESC
            LIMIT %d OFFSET %d
            ",
            ...$query_params
        ) );

        $response = rest_ensure_response( $rows );
        $response->header( 'X-WP-Total',      $total );
        $response->header( 'X-WP-TotalPages', (int) ceil( $total / $per_page ) );

        return $response;
    }

    public function get_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $id = (int) $request->get_param( 'id' );
        $include_voided = rest_sanitize_boolean( $request->get_param( 'include_voided' ) );

        // Old //
        // $tx = $wpdb->get_row( $wpdb->prepare(
        //     "SELECT * FROM `" . Database::transactions() . "` WHERE id = %d AND deleted_at IS NULL",
        //     $id
        // ) );


        // New //
        $tx = $wpdb->get_row( $wpdb->prepare(
            "
            SELECT
                tx.*,
                o.order_number,
                o.reference_number,
                o.buyer_name,

                from_dept.name AS from_department_name,
                to_dept.name AS to_department_name,
                created_user.display_name AS created_by_name,
                confirmed_user.display_name AS confirmed_by_name

            FROM `" . Database::transactions() . "` tx

            LEFT JOIN `" . Database::orders() . "` o
                ON o.id = tx.order_id

            LEFT JOIN `" . Database::departments() . "` from_dept
                ON from_dept.id = tx.from_dept_id

             LEFT JOIN `" . Database::departments() . "` to_dept
                 ON to_dept.id = tx.to_dept_id

             LEFT JOIN `{$wpdb->users}` created_user
                 ON created_user.ID = tx.created_by

             LEFT JOIN `{$wpdb->users}` confirmed_user
                 ON confirmed_user.ID = tx.confirmed_by

             WHERE tx.id = %d
             " . ( $include_voided ? '' : 'AND tx.deleted_at IS NULL' ) . "
             ",
             $id
        ) );


        if ( ! $tx ) {
            return new WP_Error( 'app_not_found', __( 'Transaction not found.', 'app-nexus-by_sohan' ), [ 'status' => 404 ] );
        }

        $tx->items = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM `" . Database::transaction_items() . "` WHERE transaction_id = %d",
            $id
        ) );
        $tx->yarn_items = array_map(
            static fn( object $movement ): array => [
                'yarn_type_id' => (int) $movement->yarn_type_id,
                'yarn_name'    => (string) ( $movement->yarn_name ?? '' ),
                'quantity_kg'  => abs( (float) $movement->quantity_kg ),
            ],
            REST_Yarn_Controller::conversion_movements_for_transaction( $id )
        );

        $tx->is_declined      = false;
        $tx->declined_by_name = null;
        $tx->declined_at      = null;
        $tx->voided_by_name   = null;
        $tx->voided_at        = $tx->deleted_at ?: null;

        if ( 'voided' === $tx->status ) {
            $void_log = $wpdb->get_row( $wpdb->prepare(
                "
                SELECT user.display_name, log.created_at
                FROM `" . Database::logs() . "` log
                LEFT JOIN `{$wpdb->users}` user
                    ON user.ID = log.user_id
                WHERE log.object_type = %s
                AND log.object_id = %d
                AND log.action = %s
                ORDER BY log.created_at DESC, log.id DESC
                LIMIT 1
                ",
                Logger::TYPE_TRANSACTION,
                $id,
                Logger::ACTION_VOID
            ) );

            if ( $void_log ) {
                $tx->voided_by_name = $void_log->display_name ?: null;
                $tx->voided_at      = $void_log->created_at ?: $tx->voided_at;
            }
        }

        if ( 'send' === $tx->tx_type && 'voided' === $tx->status ) {
            $decline_log = $wpdb->get_row( $wpdb->prepare(
                "
                SELECT user.display_name, log.created_at
                FROM `" . Database::logs() . "` log
                LEFT JOIN `{$wpdb->users}` user
                    ON user.ID = log.user_id
                WHERE log.object_type = %s
                AND log.object_id = %d
                AND log.action = %s
                AND log.new_value LIKE %s
                ORDER BY log.created_at DESC, log.id DESC
                LIMIT 1
                ",
                Logger::TYPE_TRANSACTION,
                $id,
                Logger::ACTION_VOID,
                '%\"reason\":\"declined\"%'
            ) );

            if ( $decline_log ) {
                $tx->is_declined      = true;
                $tx->declined_by_name = $decline_log->display_name ?: null;
                $tx->declined_at      = $decline_log->created_at ?: $tx->voided_at;
            }
        }

        return rest_ensure_response( $tx );
    }

    public function create_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $order_id    = (int) $request->get_param( 'order_id' );
        $from_dept   = (int) ( $request->get_param( 'from_dept_id' ) ?: 0 );
        $to_dept     = (int) ( $request->get_param( 'to_dept_id' )   ?: 0 );
        $tx_type     = sanitize_key( $request->get_param( 'tx_type' ) );
        $entry_mode  = sanitize_key( $request->get_param( 'entry_mode' ) ?: 'size' );
        $fabric_used_kg = max( 0, (float) ( $request->get_param( 'fabric_used_kg' ) ?: 0 ) );
        $yarn_type_id = (int) ( $request->get_param( 'yarn_type_id' ) ?: 0 );
        $yarn_used_kg = max( 0, (float) ( $request->get_param( 'yarn_used_kg' ) ?: 0 ) );
        $yarn_items = [];
        $line_number = sanitize_text_field( $request->get_param( 'line_number' ) ?: '' );
        $reject_stage = sanitize_key( $request->get_param( 'reject_stage' ) ?: '' );
        $send_outside_purpose = sanitize_key( $request->get_param( 'send_outside_purpose' ) ?: '' );
        $receive_purpose = sanitize_key( $request->get_param( 'receive_purpose' ) ?: '' );
        $stock_stage = sanitize_key( $request->get_param( 'stock_stage' ) ?: '' );
        $external_organization_name = sanitize_text_field( $request->get_param( 'external_organization_name' ) ?: '' );
        $notes       = sanitize_textarea_field( $request->get_param( 'notes' )   ?: '' );
        $items       = $request->get_param( 'items' ) ?: [];

        if ( ! $order_id || ! $tx_type ) {
            return new WP_Error( 'app_missing_field', __( 'order_id and tx_type are required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        if ( ! in_array( $tx_type, [ 'receive', 'manual_receive', 'produce', 'send', 'send_outside_factory', 'reject', 'return' ], true ) ) {
            return new WP_Error( 'app_invalid_type', __( 'Invalid transaction type.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        if ( ! in_array( $entry_mode, [ 'size', 'kg', 'cutting', 'yarn' ], true ) ) {
            $entry_mode = 'size';
        }

        if ( 'cutting' !== $entry_mode ) {
            $fabric_used_kg = 0;
        } elseif ( 'produce' !== $tx_type ) {
            return new WP_Error( 'app_invalid_entry_mode', __( 'Fabric to Piece conversion form is only available for production entries.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        } elseif ( $fabric_used_kg <= 0 ) {
            return new WP_Error( 'app_missing_fabric_used', __( 'Amount of fabric used (KG) is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        if ( 'yarn' !== $entry_mode ) {
            $yarn_type_id = 0;
            $yarn_used_kg = 0;
        } elseif ( 'produce' !== $tx_type ) {
            return new WP_Error( 'app_invalid_entry_mode', __( 'Yarn to Fabric conversion form is only available for production entries.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        } else {
            $yarn_items = $this->validate_and_normalize_yarn_items(
                $request->get_param( 'yarn_items' ),
                $yarn_type_id,
                $yarn_used_kg
            );

            if ( is_wp_error( $yarn_items ) ) {
                return $yarn_items;
            }

            $yarn_used_kg = array_sum( array_column( $yarn_items, 'quantity_kg' ) );
            $yarn_type_id = 1 === count( $yarn_items ) ? (int) $yarn_items[0]['yarn_type_id'] : 0;
        }

        if ( 'reject' !== $tx_type ) {
            $reject_stage = '';
        } elseif ( ! in_array( $reject_stage, [ 'before_production', 'after_production' ], true ) ) {
            return new WP_Error( 'app_missing_field', __( 'Reject stage is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        } elseif ( ! $this->department_can_reject_stage( $to_dept, $reject_stage, $entry_mode ) ) {
            return new WP_Error( 'app_department_reject_stage_forbidden', __( 'This department is not allowed to use the selected Reject Stage.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
        }

        if ( '' === $receive_purpose && 'manual_receive' === $tx_type ) {
            $receive_purpose = $send_outside_purpose;
        }

        if ( 'send_outside_factory' === $tx_type ) {
            if ( ! $this->is_valid_send_outside_purpose( $send_outside_purpose ) ) {
                return new WP_Error( 'app_missing_field', __( 'Send outside purpose is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }

            if ( ! $this->department_can_send_outside_purpose( $from_dept, $send_outside_purpose, $entry_mode ) ) {
                return new WP_Error( 'app_department_send_outside_purpose_forbidden', __( 'This department is not allowed to use the selected Send Outside Purpose.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
            }

            if ( 'shipment' === $send_outside_purpose ) {
                $external_organization_name = $this->get_order_buyer_name( $order_id );
            }

            if ( '' === $external_organization_name ) {
                return new WP_Error( 'app_missing_field', __( 'External organization name is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }
        } elseif ( 'manual_receive' === $tx_type ) {
            if ( ! $this->is_valid_receive_purpose( $receive_purpose ) ) {
                return new WP_Error( 'app_missing_field', __( 'Receive purpose is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }

            if ( ! $this->department_can_receive_purpose( $to_dept, $receive_purpose, $entry_mode ) ) {
                return new WP_Error( 'app_department_receive_purpose_forbidden', __( 'This department is not allowed to use the selected Receive Purpose.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
            }

            if ( '' === $external_organization_name ) {
                return new WP_Error( 'app_missing_field', __( 'Receive from organization is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }

            $send_outside_purpose = $receive_purpose;
        } else {
            $send_outside_purpose = '';
            if ( ! in_array( $tx_type, [ 'receive', 'manual_receive' ], true ) ) {
                $external_organization_name = '';
            }
        }

        $stock_stage = $this->resolve_transaction_stock_stage( $tx_type, $from_dept, $send_outside_purpose, $entry_mode, $stock_stage );

        $access_check = $this->validate_production_entry_access( get_current_user_id(), $tx_type, $from_dept, $to_dept, $line_number, $entry_mode );
        if ( is_wp_error( $access_check ) ) {
            return $access_check;
        }

        $items = $this->validate_and_normalize_items(
            $items,
            $order_id,
            $tx_type,
            $entry_mode,
            $to_dept,
            $send_outside_purpose,
            $external_organization_name
        );

        if ( is_wp_error( $items ) ) {
            return $items;
        }

        if ( 'yarn' === $entry_mode ) {
            $balance_check = $this->validate_yarn_conversion_balance( $yarn_used_kg, $items );

            if ( is_wp_error( $balance_check ) ) {
                return $balance_check;
            }
        }

        // Resolve department prefix for the sequence.
        $dept_prefix = 'GEN';
        $sequence_dept = $from_dept ?: $to_dept;

        if ( $sequence_dept ) {
            $dept = $wpdb->get_row( $wpdb->prepare(
                "SELECT tx_prefix FROM `" . Database::departments() . "` WHERE id = %d",
                $sequence_dept
            ) );
            if ( $dept ) {
                $dept_prefix = $dept->tx_prefix;
            }
        }

        $type_abbrev = match ( $tx_type ) {
            'manual_receive'       => 'MANR',
            'send_outside_factory' => 'SOF',
            default                => strtoupper( substr( $tx_type, 0, 4 ) ),
        };
        $tx_number   = Sequence::next( $dept_prefix, $type_abbrev, $line_number ?: null );
        $stored_entry_mode = 'yarn' === $entry_mode ? 'kg' : $entry_mode;

        $transaction_data = [
            'tx_number'   => $tx_number,
            'order_id'    => $order_id,
            'from_dept_id' => $from_dept ?: null,
            'to_dept_id'   => $to_dept   ?: null,
            'tx_type'     => $tx_type,
            'entry_mode'  => $stored_entry_mode,
            'fabric_used_kg' => $fabric_used_kg,
            'yarn_type_id' => $yarn_type_id ?: null,
            'yarn_used_kg' => $yarn_used_kg,
            'line_number' => $line_number ?: null,
            'reject_stage' => $reject_stage ?: null,
            'send_outside_purpose' => $send_outside_purpose ?: null,
            'external_organization_name' => $external_organization_name ?: null,
            'stock_stage'  => $stock_stage ?: null,
            'status'      => 'pending',
            'notes'       => $notes,
            'created_by'  => get_current_user_id(),
        ];
        $transaction_format = [ '%s', '%d', '%d', '%d', '%s', '%s', '%f', '%d', '%f', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' ];

        if ( ! empty( $GLOBALS['app_nexus_by_sohan_auto_confirm_rest_request'] ) ) {
            $transaction_data['status']       = 'confirmed';
            $transaction_data['confirmed_by'] = get_current_user_id();
            $transaction_data['confirmed_at'] = Date_Time::now_mysql();
            $transaction_format[]             = '%d';
            $transaction_format[]             = '%s';
        }

        $wpdb->insert( Database::transactions(), $transaction_data, $transaction_format );

        $tx_id = (int) $wpdb->insert_id;
        if ( ! $tx_id ) {
            return new WP_Error( 'app_db_error', __( 'Could not create transaction.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
        }

        // Insert size-wise items.
        $saved_items = [];

        foreach ( $items as $item ) {
            $saved_item = [
                'transaction_id' => $tx_id,
                'order_size_id'  => (int) $item['order_size_id'],
                'size_label'     => sanitize_text_field( $item['size_label'] ),
                'quantity'       => (float) $item['quantity'],
                'process_loss'   => (float) ( $item['process_loss'] ?? 0 ),
                'process_gain'   => (float) ( $item['process_gain'] ?? 0 ),
            ];

            $wpdb->insert( Database::transaction_items(), $saved_item, [ '%d', '%d', '%s', '%f', '%f', '%f' ] );
            $saved_items[] = $saved_item;
        }

        Logger::log(
            Logger::ACTION_CREATE,
            Logger::TYPE_TRANSACTION,
            $tx_id,
            null,
            [
                'id'           => $tx_id,
                'tx_number'    => $tx_number,
                'order_id'     => $order_id,
                'from_dept_id' => $from_dept ?: null,
                'to_dept_id'   => $to_dept ?: null,
                'tx_type'      => $tx_type,
                'entry_mode'   => $stored_entry_mode,
                'fabric_used_kg' => $fabric_used_kg,
                'yarn_type_id' => $yarn_type_id ?: null,
                'yarn_used_kg' => $yarn_used_kg,
                'line_number'  => $line_number ?: null,
                'reject_stage' => $reject_stage ?: null,
                'send_outside_purpose' => $send_outside_purpose ?: null,
                'external_organization_name' => $external_organization_name ?: null,
                'stock_stage'  => $stock_stage ?: null,
                'status'       => $transaction_data['status'],
                'notes'        => $notes,
                'created_by'   => get_current_user_id(),
                'confirmed_by' => $transaction_data['confirmed_by'] ?? null,
                'confirmed_at' => $transaction_data['confirmed_at'] ?? null,
                'yarn_items'   => $yarn_items,
                'items'        => $saved_items,
            ]
        );

        if ( 'yarn' === $entry_mode ) {
            foreach ( $yarn_items as $yarn_item ) {
                $yarn_stock_result = REST_Yarn_Controller::apply_stock_movement(
                    (int) $yarn_item['yarn_type_id'],
                    -1 * (float) $yarn_item['quantity_kg'],
                    'conversion_use',
                    $tx_id,
                    sprintf(
                        /* translators: %s: transaction number */
                        __( 'Yarn to Fabric conversion via transaction %s.', 'app-nexus-by_sohan' ),
                        $tx_number
                    )
                );

                if ( is_wp_error( $yarn_stock_result ) ) {
                    return $yarn_stock_result;
                }
            }
        }

        if ( in_array( $tx_type, [ 'receive', 'manual_receive' ], true ) && $to_dept && $this->department_auto_produces_after_receive( $to_dept, $entry_mode ) ) {
            $this->create_auto_production_transaction(
                $order_id,
                $to_dept,
                $saved_items,
                $entry_mode,
                __( 'Auto production after receive.', 'app-nexus-by_sohan' )
            );
        }

        Department_Target_Status::refresh_order( $order_id );

        $new_request = new \WP_REST_Request( 'GET' );
        $new_request->set_url_params( [ 'id' => $tx_id ] );

        return rest_ensure_response( $this->get_item( $new_request ) );
    }

    public function update_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        if ( ! Access_Manager::user_can_manage_transaction_action( get_current_user_id(), 'edit' ) ) {
            return new WP_Error(
                'app_forbidden_transaction_edit',
                __( 'You do not have permission to edit transactions.', 'app-nexus-by_sohan' ),
                [ 'status' => 403 ]
            );
        }

        $id = (int) $request->get_param( 'id' );
        $tx = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `" . Database::transactions() . "` WHERE id = %d AND deleted_at IS NULL",
            $id
        ) );

        if ( ! $tx ) {
            return new WP_Error( 'app_not_found', __( 'Transaction not found.', 'app-nexus-by_sohan' ), [ 'status' => 404 ] );
        }

        if ( ! in_array( $tx->status, [ 'pending', 'confirmed' ], true ) && ! Roles::current_user_can( 'app_unlock_transaction' ) ) {
            return new WP_Error( 'app_invalid_status', __( 'Only pending or confirmed transactions can be edited.', 'app-nexus-by_sohan' ), [ 'status' => 409 ] );
        }

        $order_id    = (int) $request->get_param( 'order_id' );
        $from_dept   = (int) ( $request->get_param( 'from_dept_id' ) ?: 0 );
        $to_dept     = (int) ( $request->get_param( 'to_dept_id' )   ?: 0 );
        $tx_type     = sanitize_key( $request->get_param( 'tx_type' ) );
        $raw_entry_mode = $request->get_param( 'entry_mode' );
        $entry_mode  = sanitize_key( $raw_entry_mode ?: ( $tx->entry_mode ?? 'size' ) );
        $fabric_used_kg = max( 0, (float) ( $request->get_param( 'fabric_used_kg' ) ?: 0 ) );
        $old_yarn_movements = REST_Yarn_Controller::conversion_movements_for_transaction( $id );
        $is_existing_yarn_conversion = (float) ( $tx->yarn_used_kg ?? 0 ) > 0 || [] !== $old_yarn_movements;
        if ( null === $raw_entry_mode && $is_existing_yarn_conversion ) {
            $entry_mode = 'yarn';
        }
        $legacy_yarn_type_id = $is_existing_yarn_conversion ? (int) ( $tx->yarn_type_id ?? 0 ) : 0;
        $legacy_yarn_used_kg = $is_existing_yarn_conversion ? (float) ( $tx->yarn_used_kg ?? 0 ) : 0.0;
        $yarn_items = [];
        $yarn_type_id = 0;
        $yarn_used_kg = 0.0;
        $line_number = sanitize_text_field( $request->get_param( 'line_number' ) ?: '' );
        $reject_stage = sanitize_key( $request->get_param( 'reject_stage' ) ?: '' );
        $send_outside_purpose = sanitize_key( $request->get_param( 'send_outside_purpose' ) ?: '' );
        $receive_purpose = sanitize_key( $request->get_param( 'receive_purpose' ) ?: '' );
        $stock_stage = sanitize_key( $request->get_param( 'stock_stage' ) ?: '' );
        $external_organization_name = sanitize_text_field( $request->get_param( 'external_organization_name' ) ?: '' );
        $editable_created_at = sanitize_text_field( (string) $request->get_param( 'created_at' ) );
        $notes       = trim( sanitize_textarea_field( $request->get_param( 'notes' ) ?: '' ) );
        $items       = $request->get_param( 'items' ) ?: [];
        $created_at  = $tx->created_at;

        if ( ! $order_id || ! $tx_type ) {
            return new WP_Error( 'app_missing_field', __( 'order_id and tx_type are required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        if ( ! in_array( $tx_type, [ 'receive', 'manual_receive', 'produce', 'send', 'send_outside_factory', 'reject', 'return' ], true ) ) {
            return new WP_Error( 'app_invalid_type', __( 'Invalid transaction type.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        if ( ! in_array( $entry_mode, [ 'size', 'kg', 'cutting', 'yarn' ], true ) ) {
            $entry_mode = 'size';
        }

        if ( 'cutting' !== $entry_mode ) {
            $fabric_used_kg = 0;
        } elseif ( 'produce' !== $tx_type ) {
            return new WP_Error( 'app_invalid_entry_mode', __( 'Fabric to Piece conversion form is only available for production entries.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        } elseif ( $fabric_used_kg <= 0 ) {
            return new WP_Error( 'app_missing_fabric_used', __( 'Amount of fabric used (KG) is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        if ( 'yarn' === $entry_mode ) {
            if ( 'produce' !== $tx_type ) {
                return new WP_Error( 'app_invalid_entry_mode', __( 'Yarn to Fabric conversion form is only available for production entries.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }

            $available_yarn_credit = [];

            foreach ( $old_yarn_movements as $movement ) {
                $old_yarn_type_id = (int) ( $movement->yarn_type_id ?? 0 );

                if ( $old_yarn_type_id > 0 ) {
                    $available_yarn_credit[ $old_yarn_type_id ] = ( $available_yarn_credit[ $old_yarn_type_id ] ?? 0.0 ) + abs( (float) ( $movement->quantity_kg ?? 0 ) );
                }
            }

            if ( [] === $available_yarn_credit && $legacy_yarn_type_id > 0 && $legacy_yarn_used_kg > 0 ) {
                $available_yarn_credit[ $legacy_yarn_type_id ] = $legacy_yarn_used_kg;
            }

            $yarn_items = $this->validate_and_normalize_yarn_items(
                $request->get_param( 'yarn_items' ),
                $legacy_yarn_type_id,
                $legacy_yarn_used_kg,
                $available_yarn_credit
            );

            if ( is_wp_error( $yarn_items ) ) {
                return $yarn_items;
            }

            $yarn_used_kg = array_sum( array_column( $yarn_items, 'quantity_kg' ) );
            $yarn_type_id = 1 === count( $yarn_items ) ? (int) $yarn_items[0]['yarn_type_id'] : 0;
        }

        if ( 'reject' !== $tx_type ) {
            $reject_stage = '';
        } elseif ( ! in_array( $reject_stage, [ 'before_production', 'after_production' ], true ) ) {
            return new WP_Error( 'app_missing_field', __( 'Reject stage is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        } elseif ( ! $this->department_can_reject_stage( $to_dept, $reject_stage, $entry_mode ) ) {
            return new WP_Error( 'app_department_reject_stage_forbidden', __( 'This department is not allowed to use the selected Reject Stage.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
        }

        if ( 'manual_receive' === $tx_type ) {
            $locked_receive_purpose            = sanitize_key( (string) ( $tx->send_outside_purpose ?? '' ) );
            $locked_external_organization_name = sanitize_text_field( (string) ( $tx->external_organization_name ?? '' ) );

            $receive_purpose            = $locked_receive_purpose;
            $send_outside_purpose       = $locked_receive_purpose;
            $external_organization_name = $locked_external_organization_name;
        } elseif ( '' === $receive_purpose ) {
            $receive_purpose = $send_outside_purpose;
        }

        if ( 'send_outside_factory' === $tx_type ) {
            if ( ! $this->is_valid_send_outside_purpose( $send_outside_purpose, true ) ) {
                return new WP_Error( 'app_missing_field', __( 'Send outside purpose is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }

            if ( ! $this->department_can_send_outside_purpose( $from_dept, $send_outside_purpose, $entry_mode ) ) {
                return new WP_Error( 'app_department_send_outside_purpose_forbidden', __( 'This department is not allowed to use the selected Send Outside Purpose.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
            }

            if ( 'shipment' === $send_outside_purpose ) {
                $external_organization_name = $this->get_order_buyer_name( $order_id );
            }

            if ( '' === $external_organization_name ) {
                return new WP_Error( 'app_missing_field', __( 'External organization name is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }
        } elseif ( 'manual_receive' === $tx_type ) {
            if ( ! $this->is_valid_receive_purpose( $receive_purpose, true ) ) {
                return new WP_Error( 'app_missing_field', __( 'Receive purpose is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }

            if ( ! $this->department_can_receive_purpose( $to_dept, $receive_purpose, $entry_mode ) ) {
                return new WP_Error( 'app_department_receive_purpose_forbidden', __( 'This department is not allowed to use the selected Receive Purpose.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
            }

            if ( '' === $external_organization_name ) {
                return new WP_Error( 'app_missing_field', __( 'Receive from organization is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }

            $send_outside_purpose = $receive_purpose;
        } else {
            $send_outside_purpose = '';
            if ( ! in_array( $tx_type, [ 'receive', 'manual_receive' ], true ) ) {
                $external_organization_name = '';
            }
        }

        $stock_stage = $this->resolve_transaction_stock_stage( $tx_type, $from_dept, $send_outside_purpose, $entry_mode, $stock_stage );

        $behavior_check = $this->validate_department_behavior( $tx_type, $from_dept, $to_dept, $entry_mode );
        if ( is_wp_error( $behavior_check ) ) {
            return $behavior_check;
        }

        if ( 'produce' === $tx_type && $this->department_has_active_lines( $to_dept ) && '' === $line_number ) {
            return new WP_Error( 'app_missing_line', __( 'Production line is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        if ( '' !== $editable_created_at && Access_Manager::user_can_manage_transaction_action( get_current_user_id(), 'edit_datetime' ) ) {
            $editable_created_at = str_replace( 'T', ' ', $editable_created_at );

            if ( preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $editable_created_at ) ) {
                $created_at = $editable_created_at . ':00';
            } elseif ( preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $editable_created_at ) ) {
                $created_at = $editable_created_at;
            } else {
                return new WP_Error( 'app_invalid_created_at', __( 'Invalid transaction date and time.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }
        }

        $items = $this->validate_and_normalize_items(
            $items,
            $order_id,
            $tx_type,
            $entry_mode,
            $to_dept,
            $send_outside_purpose,
            $external_organization_name,
            $id
        );

        if ( is_wp_error( $items ) ) {
            return $items;
        }

        if ( 'yarn' === $entry_mode ) {
            $balance_check = $this->validate_yarn_conversion_balance( $yarn_used_kg, $items );

            if ( is_wp_error( $balance_check ) ) {
                return $balance_check;
            }
        }

        $old_items = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM `" . Database::transaction_items() . "` WHERE transaction_id = %d",
            $id
        ) );
        $old_audit_snapshot = $this->transaction_audit_snapshot( $tx, $old_items );
        $stored_entry_mode = 'yarn' === $entry_mode ? 'kg' : $entry_mode;

        $wpdb->query( 'START TRANSACTION' );

        $updated = $wpdb->update(
            Database::transactions(),
            [
                'order_id'      => $order_id,
                'from_dept_id'  => $from_dept ?: null,
                'to_dept_id'    => $to_dept   ?: null,
                'tx_type'       => $tx_type,
                'entry_mode'    => $stored_entry_mode,
                'fabric_used_kg' => $fabric_used_kg,
                'yarn_type_id'  => $yarn_type_id ?: null,
                'yarn_used_kg'  => $yarn_used_kg,
                'line_number'   => $line_number ?: null,
                'reject_stage'  => $reject_stage ?: null,
                'send_outside_purpose' => $send_outside_purpose ?: null,
                'external_organization_name' => $external_organization_name ?: null,
                'stock_stage'   => $stock_stage ?: null,
                'created_at'    => $created_at,
                'notes'         => $notes,
            ],
            [ 'id' => $id ],
            [ '%d', '%d', '%d', '%s', '%s', '%f', '%d', '%f', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ],
            [ '%d' ]
        );

        if ( false === $updated ) {
            $wpdb->query( 'ROLLBACK' );
            return new WP_Error( 'app_db_error', __( 'Could not update transaction.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
        }

        $deleted = $wpdb->query( $wpdb->prepare(
            "DELETE FROM `" . Database::transaction_items() . "` WHERE transaction_id = %d",
            $id
        ) );

        if ( false === $deleted ) {
            $wpdb->query( 'ROLLBACK' );
            return new WP_Error( 'app_db_error', __( 'Could not update transaction items.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
        }

        $saved_items = [];

        foreach ( $items as $item ) {
            $quantity = max( 0, (float) ( $item['quantity'] ?? 0 ) );

            if ( 0 === $quantity ) {
                continue;
            }

            $saved_item = [
                'transaction_id' => $id,
                'order_size_id'  => (int) ( $item['order_size_id'] ?? 0 ),
                'size_label'     => sanitize_text_field( $item['size_label'] ?? '' ),
                'quantity'       => $quantity,
                'process_loss'   => (float) ( $item['process_loss'] ?? 0 ),
                'process_gain'   => (float) ( $item['process_gain'] ?? 0 ),
            ];

            $inserted = $wpdb->insert( Database::transaction_items(), $saved_item, [ '%d', '%d', '%s', '%f', '%f', '%f' ] );

            if ( false === $inserted ) {
                $wpdb->query( 'ROLLBACK' );
                return new WP_Error( 'app_db_error', __( 'Could not update transaction items.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
            }

            $saved_items[] = $saved_item;
        }

        if ( $is_existing_yarn_conversion ) {
            if ( $old_yarn_movements ) {
                $movement_deleted_at = Date_Time::now_mysql();

                foreach ( $old_yarn_movements as $movement ) {
                    $returned = REST_Yarn_Controller::apply_stock_movement(
                        (int) $movement->yarn_type_id,
                        abs( (float) $movement->quantity_kg ),
                        'adjustment',
                        $id,
                        __( 'Yarn returned after editing conversion transaction.', 'app-nexus-by_sohan' )
                    );

                    if ( is_wp_error( $returned ) ) {
                        $wpdb->query( 'ROLLBACK' );
                        return $returned;
                    }

                    $movement_deleted = $wpdb->update(
                        Database::yarn_stock_movements(),
                        [ 'deleted_at' => $movement_deleted_at ],
                        [ 'id' => (int) $movement->id ],
                        [ '%s' ],
                        [ '%d' ]
                    );

                    if ( false === $movement_deleted ) {
                        $wpdb->query( 'ROLLBACK' );
                        return new WP_Error( 'app_yarn_stock_movement_save_failed', __( 'Could not update yarn stock movement.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
                    }
                }
            } elseif ( $legacy_yarn_type_id > 0 && $legacy_yarn_used_kg > 0 ) {
                $returned = REST_Yarn_Controller::apply_stock_movement(
                    $legacy_yarn_type_id,
                    $legacy_yarn_used_kg,
                    'adjustment',
                    $id,
                    __( 'Yarn returned after editing conversion transaction.', 'app-nexus-by_sohan' )
                );

                if ( is_wp_error( $returned ) ) {
                    $wpdb->query( 'ROLLBACK' );
                    return $returned;
                }
            }
        }

        if ( 'yarn' === $entry_mode ) {
            foreach ( $yarn_items as $yarn_item ) {
                $movement = REST_Yarn_Controller::apply_stock_movement(
                    (int) $yarn_item['yarn_type_id'],
                    -1 * (float) $yarn_item['quantity_kg'],
                    'conversion_use',
                    $id,
                    sprintf(
                        /* translators: %s: transaction number */
                        __( 'Yarn to Fabric conversion via transaction %s.', 'app-nexus-by_sohan' ),
                        (string) $tx->tx_number
                    ),
                    [
                        'order_id'   => $order_id,
                        'tx_number' => (string) $tx->tx_number,
                    ]
                );

                if ( is_wp_error( $movement ) ) {
                    $wpdb->query( 'ROLLBACK' );
                    return $movement;
                }
            }
        }

        $wpdb->query( 'COMMIT' );

        $new_audit_snapshot = $this->transaction_audit_snapshot(
            (object) [
                'id'                         => $tx->id,
                'tx_number'                  => $tx->tx_number,
                'order_id'                   => $order_id,
                'from_dept_id'               => $from_dept ?: null,
                'to_dept_id'                 => $to_dept ?: null,
                'tx_type'                    => $tx_type,
                'entry_mode'                 => $stored_entry_mode,
                'fabric_used_kg'             => $fabric_used_kg,
                'yarn_type_id'               => $yarn_type_id ?: null,
                'yarn_used_kg'               => $yarn_used_kg,
                'line_number'                => $line_number ?: null,
                'reject_stage'               => $reject_stage ?: null,
                'send_outside_purpose'       => $send_outside_purpose ?: null,
                'external_organization_name' => $external_organization_name ?: null,
                'stock_stage'                => $stock_stage ?: null,
                'status'                     => $tx->status,
                'notes'                      => $notes,
                'created_at'                 => $created_at,
            ],
            $saved_items
        );

        Logger::log(
            Logger::ACTION_UPDATE,
            Logger::TYPE_TRANSACTION,
            $id,
            $old_audit_snapshot,
            $new_audit_snapshot
        );

        Department_Target_Status::refresh_order( $order_id );

        return $this->get_item( $request );
    }

    public function confirm_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $id = (int) $request->get_param( 'id' );
        $tx = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `" . Database::transactions() . "` WHERE id = %d AND deleted_at IS NULL",
            $id
        ) );

        if ( ! $tx ) {
            return new WP_Error( 'app_not_found', __( 'Transaction not found.', 'app-nexus-by_sohan' ), [ 'status' => 404 ] );
        }
        if ( 'pending' !== $tx->status ) {
            return new WP_Error( 'app_invalid_status', __( 'Only pending transactions can be confirmed.', 'app-nexus-by_sohan' ), [ 'status' => 409 ] );
        }
        if (
            'send' === $tx->tx_type
            && ! Access_Manager::user_can_access_department_type( get_current_user_id(), (int) $tx->to_dept_id, 'accept_transfers' )
        ) {
            return new WP_Error(
                'app_forbidden_transfer_accept',
                __( 'You do not have access to accept incoming transfers for this department.', 'app-nexus-by_sohan' ),
                [ 'status' => 403 ]
            );
        }

        $now = Date_Time::now_mysql();
        $wpdb->update(
            Database::transactions(),
            [
                'status'       => 'confirmed',
                'confirmed_by' => get_current_user_id(),
                'confirmed_at' => $now,
                'locked_at'    => $now,
            ],
            [ 'id' => $id ],
            [ '%s', '%d', '%s', '%s' ], [ '%d' ]
        );

        Logger::log( Logger::ACTION_CONFIRM, Logger::TYPE_TRANSACTION, $id, [ 'status' => 'pending' ], [ 'status' => 'confirmed' ] );

        $entry_mode = in_array( $tx->entry_mode ?? 'size', [ 'size', 'kg', 'cutting' ], true ) ? $tx->entry_mode : 'size';

        if ( 'send' === $tx->tx_type && $tx->to_dept_id && $this->department_auto_produces_after_receive( (int) $tx->to_dept_id, $entry_mode ) ) {
            $items = $wpdb->get_results( $wpdb->prepare(
                "SELECT order_size_id, size_label, quantity FROM `" . Database::transaction_items() . "` WHERE transaction_id = %d",
                $id
            ), ARRAY_A ) ?: [];

            $this->create_auto_production_transaction(
                (int) $tx->order_id,
                (int) $tx->to_dept_id,
                $items,
                $entry_mode,
                __( 'Auto production after accepted transfer.', 'app-nexus-by_sohan' )
            );
        }

        Department_Target_Status::refresh_order( (int) $tx->order_id );

        return rest_ensure_response( [ 'confirmed' => true, 'id' => $id, 'tx_number' => $tx->tx_number ] );
    }

    public function decline_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $id = (int) $request->get_param( 'id' );
        $tx = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `" . Database::transactions() . "` WHERE id = %d AND deleted_at IS NULL",
            $id
        ) );

        if ( ! $tx ) {
            return new WP_Error( 'app_not_found', __( 'Transaction not found.', 'app-nexus-by_sohan' ), [ 'status' => 404 ] );
        }

        if ( 'send' !== $tx->tx_type || 'pending' !== $tx->status ) {
            return new WP_Error( 'app_invalid_status', __( 'Only pending transfer transactions can be declined.', 'app-nexus-by_sohan' ), [ 'status' => 409 ] );
        }
        if ( ! Access_Manager::user_can_access_department_type( get_current_user_id(), (int) $tx->to_dept_id, 'accept_transfers' ) ) {
            return new WP_Error(
                'app_forbidden_transfer_decline',
                __( 'You do not have access to accept incoming transfers for this department.', 'app-nexus-by_sohan' ),
                [ 'status' => 403 ]
            );
        }

        $wpdb->update(
            Database::transactions(),
            [ 'status' => 'voided', 'deleted_at' => Date_Time::now_mysql() ],
            [ 'id'     => $id ],
            [ '%s', '%s' ],
            [ '%d' ]
        );

        Logger::log( Logger::ACTION_VOID, Logger::TYPE_TRANSACTION, $id, [ 'status' => 'pending' ], [ 'status' => 'voided', 'reason' => 'declined' ] );

        Department_Target_Status::refresh_order( (int) $tx->order_id );

        return rest_ensure_response( [ 'declined' => true, 'id' => $id, 'tx_number' => $tx->tx_number ] );
    }

    public function void_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $id = (int) $request->get_param( 'id' );
        $tx = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `" . Database::transactions() . "` WHERE id = %d AND deleted_at IS NULL",
            $id
        ) );

        if ( ! $tx ) {
            return new WP_Error( 'app_not_found', __( 'Transaction not found.', 'app-nexus-by_sohan' ), [ 'status' => 404 ] );
        }
        if ( in_array( $tx->status, [ 'locked', 'voided' ], true ) && ! Roles::current_user_can( 'app_unlock_transaction' ) ) {
            return new WP_Error( 'app_forbidden', __( 'Cannot void a locked transaction.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
        }

        $yarn_movements = REST_Yarn_Controller::conversion_movements_for_transaction( $id );
        $voided_at = Date_Time::now_mysql();

        $wpdb->query( 'START TRANSACTION' );

        $voided = $wpdb->update(
            Database::transactions(),
            [ 'status' => 'voided', 'deleted_at' => $voided_at ],
            [ 'id'     => $id ],
            [ '%s', '%s' ], [ '%d' ]
        );

        if ( false === $voided ) {
            $wpdb->query( 'ROLLBACK' );
            return new WP_Error( 'app_db_error', __( 'Could not void transaction.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
        }

        if ( 'voided' !== $tx->status && ( $yarn_movements || (float) ( $tx->yarn_used_kg ?? 0 ) > 0 ) ) {
            if ( $yarn_movements ) {
                foreach ( $yarn_movements as $movement ) {
                    $returned = REST_Yarn_Controller::apply_stock_movement(
                        (int) $movement->yarn_type_id,
                        abs( (float) $movement->quantity_kg ),
                        'adjustment',
                        $id,
                        __( 'Yarn returned after voiding conversion transaction.', 'app-nexus-by_sohan' )
                    );

                    if ( is_wp_error( $returned ) ) {
                        $wpdb->query( 'ROLLBACK' );
                        return $returned;
                    }

                    $movement_deleted = $wpdb->update(
                        Database::yarn_stock_movements(),
                        [ 'deleted_at' => $voided_at ],
                        [ 'id' => (int) $movement->id ],
                        [ '%s' ],
                        [ '%d' ]
                    );

                    if ( false === $movement_deleted ) {
                        $wpdb->query( 'ROLLBACK' );
                        return new WP_Error( 'app_yarn_stock_movement_save_failed', __( 'Could not update yarn stock movement.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
                    }
                }
            } elseif ( (int) ( $tx->yarn_type_id ?? 0 ) > 0 ) {
                $returned = REST_Yarn_Controller::apply_stock_movement(
                    (int) $tx->yarn_type_id,
                    (float) $tx->yarn_used_kg,
                    'adjustment',
                    $id,
                    __( 'Yarn returned after voiding conversion transaction.', 'app-nexus-by_sohan' )
                );

                if ( is_wp_error( $returned ) ) {
                    $wpdb->query( 'ROLLBACK' );
                    return $returned;
                }
            }
        }

        $wpdb->query( 'COMMIT' );

        Logger::log( Logger::ACTION_VOID, Logger::TYPE_TRANSACTION, $id, [ 'status' => $tx->status ], [ 'status' => 'voided' ] );

        Department_Target_Status::refresh_order( (int) $tx->order_id );

        return rest_ensure_response( [ 'voided' => true, 'id' => $id ] );
    }

    /**
     * Keep transaction writes inside the user's saved Production Entry access.
     */
    private function validate_production_entry_access( int $user_id, string $tx_type, int $from_dept, int $to_dept, string $line_number, string $entry_mode = 'size' ): true|WP_Error {
        if ( ! class_exists( Access_Manager::class ) ) {
            return true;
        }

        if ( ! in_array( $tx_type, [ 'receive', 'manual_receive', 'produce', 'send', 'send_outside_factory', 'reject' ], true ) ) {
            return new WP_Error( 'app_invalid_type', __( 'Invalid transaction type.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        $access_tx_type = 'manual_receive' === $tx_type ? 'receive' : $tx_type;
        $department_id = in_array( $tx_type, [ 'send', 'send_outside_factory' ], true ) ? $from_dept : $to_dept;

        if ( ! $department_id ) {
            return new WP_Error( 'app_missing_department', __( 'Department is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        $behavior_check = $this->validate_department_behavior( $tx_type, $from_dept, $to_dept, $entry_mode );
        if ( is_wp_error( $behavior_check ) ) {
            return $behavior_check;
        }

        if ( ! Access_Manager::user_can_access_department_type( $user_id, $department_id, $access_tx_type ) ) {
            return new WP_Error(
                'app_forbidden_entry_type',
                __( 'You do not have access to this entry type for the selected department.', 'app-nexus-by_sohan' ),
                [ 'status' => 403 ]
            );
        }

        if ( 'produce' !== $tx_type || ! $this->department_has_active_lines( $department_id ) ) {
            return true;
        }

        if ( '' === $line_number ) {
            return new WP_Error( 'app_missing_line', __( 'Production line is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        if ( ! Access_Manager::user_can_access_department_line( $user_id, $department_id, $line_number ) ) {
            return new WP_Error(
                'app_forbidden_line',
                __( 'You do not have access to the selected line entry.', 'app-nexus-by_sohan' ),
                [ 'status' => 403 ]
            );
        }

        return true;
    }

    private function department_has_active_lines( int $department_id ): bool {
        global $wpdb;

        return (bool) $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM `" . Database::department_lines() . "` WHERE department_id = %d AND is_active = 1 LIMIT 1",
            $department_id
        ) );
    }

    private function validate_department_behavior( string $tx_type, int $from_dept, int $to_dept, string $entry_mode = 'size' ): true|WP_Error {
        $department_id = in_array( $tx_type, [ 'send', 'send_outside_factory' ], true ) ? $from_dept : $to_dept;
        $department = $this->get_department_behavior( $department_id );

        if ( ! $department ) {
            return new WP_Error( 'app_missing_department', __( 'Department is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        if ( 'cutting' === $entry_mode ) {
            $allowed = match ( $tx_type ) {
                'produce' => ! empty( $department->allow_fabric_to_piece_conversion_entry ),
                default => false,
            };
        } elseif ( 'yarn' === $entry_mode ) {
            $allowed = match ( $tx_type ) {
                'produce' => ! empty( $department->allow_yarn_to_fabric_conversion_entry ),
                default => false,
            };
        } elseif ( 'kg' === $entry_mode ) {
            $allowed = match ( $tx_type ) {
                'receive', 'manual_receive' => ! empty( $department->allow_manual_entry_kg ),
                'produce' => ! empty( $department->allow_production_entry_kg ),
                'reject' => ! empty( $department->allow_reject_entry_kg ),
                'send' => ! empty( $department->allow_send_entry_kg ),
                'send_outside_factory' => ! empty( $department->allow_send_outside_factory_entry_kg ),
                default => true,
            };
        } else {
            $allowed = match ( $tx_type ) {
                'receive', 'manual_receive' => ! empty( $department->allow_manual_entry ),
                'produce' => ! empty( $department->allow_production_entry ),
                'reject' => ! empty( $department->allow_reject_entry ),
                'send' => ! empty( $department->allow_send_entry ),
                'send_outside_factory' => ! empty( $department->allow_send_outside_factory_entry ),
                default => true,
            };
        }

        if ( ! $allowed ) {
            return new WP_Error(
                'app_department_behavior_forbidden',
                __( 'This department is not configured for the selected entry type.', 'app-nexus-by_sohan' ),
                [ 'status' => 403 ]
            );
        }

        if ( 'send' === $tx_type && ! $this->department_can_send_to( $department, $to_dept, $entry_mode ) ) {
            return new WP_Error(
                'app_department_send_destination_forbidden',
                __( 'This department is not allowed to send items to the selected department.', 'app-nexus-by_sohan' ),
                [ 'status' => 403 ]
            );
        }

        return true;
    }

    private function get_department_behavior( int $department_id ): ?object {
        global $wpdb;

        if ( ! $department_id ) {
            return null;
        }

        return $wpdb->get_row( $wpdb->prepare(
            "SELECT id, tx_prefix, allow_manual_entry, receive_purposes, allow_production_entry, allow_fabric_to_piece_conversion_entry, allow_yarn_to_fabric_conversion_entry, auto_produce_on_receive, allow_reject_entry, reject_stages, allow_send_entry, allow_send_outside_factory_entry, send_outside_purposes, send_outside_purpose_stock_sources, allow_manual_entry_kg, receive_purposes_kg, allow_production_entry_kg, auto_produce_on_receive_kg, allow_reject_entry_kg, reject_stages_kg, allow_send_entry_kg, allow_send_outside_factory_entry_kg, send_outside_purposes_kg, send_outside_purpose_stock_sources_kg, compatibility_transaction_types, send_to_department_ids, send_to_department_ids_kg FROM `" . Database::departments() . "` WHERE id = %d AND is_active = 1",
            $department_id
        ) );
    }

    private function resolve_transaction_stock_stage( string $tx_type, int $from_dept, string $purpose, string $entry_mode, string $requested_stage = '' ): string {
        if ( 'send' === $tx_type ) {
            return Stock_Ledger::POST_PRODUCTION;
        }

        if ( 'send_outside_factory' !== $tx_type ) {
            return '';
        }

        $department = $this->get_department_behavior( $from_dept );

        if ( ! $department ) {
            return Stock_Ledger::PRE_PRODUCTION;
        }

        $raw_sources = 'kg' === $entry_mode
            ? ( $department->send_outside_purpose_stock_sources_kg ?? null )
            : ( $department->send_outside_purpose_stock_sources ?? null );

        if ( is_string( $raw_sources ) ) {
            $decoded_sources = json_decode( $raw_sources, true );
            $raw_sources = is_array( $decoded_sources ) ? $decoded_sources : [];
        }

        $source = is_array( $raw_sources ) ? ( $raw_sources[ $purpose ] ?? [] ) : [];

        if ( is_array( $source ) && ! empty( $source['post'] ) ) {
            return Stock_Ledger::POST_PRODUCTION;
        }

        if ( is_array( $source ) && ! empty( $source['pre'] ) ) {
            return Stock_Ledger::PRE_PRODUCTION;
        }

        if ( Stock_Ledger::is_valid_stage( $requested_stage ) ) {
            return $requested_stage;
        }

        return 'shipment' === $purpose
            ? Stock_Ledger::POST_PRODUCTION
            : Stock_Ledger::PRE_PRODUCTION;
    }

    private function department_can_reject_stage( int $department_id, string $stage, string $entry_mode = 'size' ): bool {
        $department = $this->get_department_behavior( $department_id );

        if ( ! $department ) {
            return false;
        }

        $raw_stages = 'kg' === $entry_mode
            ? ( $department->reject_stages_kg ?? null )
            : ( $department->reject_stages ?? null );

        if ( null === $raw_stages || '' === $raw_stages || 'null' === $raw_stages ) {
            return in_array( $stage, [ 'before_production', 'after_production' ], true );
        }

        $allowed_stages = json_decode( $raw_stages, true );
        $allowed_stages = is_array( $allowed_stages )
            ? array_map( 'sanitize_key', $allowed_stages )
            : [];

        return in_array( $stage, $allowed_stages, true );
    }

    private function department_can_send_outside_purpose( int $department_id, string $purpose, string $entry_mode = 'size' ): bool {
        $department = $this->get_department_behavior( $department_id );

        if ( ! $department ) {
            return false;
        }

        $raw_purposes = 'kg' === $entry_mode
            ? ( $department->send_outside_purposes_kg ?? null )
            : ( $department->send_outside_purposes ?? null );

        if ( null === $raw_purposes || '' === $raw_purposes || 'null' === $raw_purposes ) {
            return $this->is_valid_send_outside_purpose( $purpose );
        }

        $allowed_purposes = json_decode( $raw_purposes, true );
        $allowed_purposes = is_array( $allowed_purposes )
            ? array_map( 'sanitize_key', $allowed_purposes )
            : [];

        return in_array( $purpose, $allowed_purposes, true );
    }

    private function department_can_receive_purpose( int $department_id, string $purpose, string $entry_mode = 'size' ): bool {
        $department = $this->get_department_behavior( $department_id );

        if ( ! $department ) {
            return false;
        }

        $raw_purposes = 'kg' === $entry_mode
            ? ( $department->receive_purposes_kg ?? null )
            : ( $department->receive_purposes ?? null );

        if ( null === $raw_purposes || '' === $raw_purposes || 'null' === $raw_purposes ) {
            return $this->is_valid_receive_purpose( $purpose );
        }

        $allowed_purposes = json_decode( $raw_purposes, true );
        $allowed_purposes = is_array( $allowed_purposes )
            ? array_map( 'sanitize_key', $allowed_purposes )
            : [];

        return in_array( $purpose, $allowed_purposes, true );
    }

    private function is_valid_send_outside_purpose( string $purpose, bool $allow_inactive = false ): bool {
        return 'shipment' === $purpose
            || null !== REST_Outside_Purposes_Controller::find( $purpose, ! $allow_inactive );
    }

    private function is_valid_receive_purpose( string $purpose, bool $allow_inactive = false ): bool {
        return 'shipment' !== $purpose
            && null !== REST_Outside_Purposes_Controller::find( $purpose, ! $allow_inactive );
    }

    private function validate_and_normalize_items(
        mixed $items,
        int $order_id,
        string $tx_type,
        string $entry_mode,
        int $to_dept,
        string $outside_purpose,
        string $organization,
        int $exclude_transaction_id = 0
    ): array|WP_Error {
        if ( ! is_array( $items ) ) {
            return new WP_Error(
                'app_invalid_transaction_items',
                __( 'Transaction items must be an array.', 'app-nexus-by_sohan' ),
                [ 'status' => 422 ]
            );
        }

        $purpose = 'manual_receive' === $tx_type
            ? REST_Outside_Purposes_Controller::find( $outside_purpose, false )
            : null;
        $is_kg = in_array( $entry_mode, [ 'kg', 'yarn' ], true );
        $allow_loss = $purpose && ! empty( $purpose->{ $is_kg ? 'allow_kg_process_loss' : 'allow_piece_process_loss' } );
        $allow_gain = $purpose && ! empty( $purpose->{ $is_kg ? 'allow_kg_process_gain' : 'allow_piece_process_gain' } );
        $enforce_compatibility = 'manual_receive' === $tx_type
            && $this->department_enforces_receive_compatibility( $to_dept );
        $normalized = [];
        $requested_quantity = [];

        foreach ( $items as $item ) {
            if ( ! is_array( $item ) ) {
                continue;
            }

            $quantity = max( 0, (float) ( $item['quantity'] ?? 0 ) );
            $raw_process_loss = (float) ( $item['process_loss'] ?? 0 );

            if ( 'produce' === $tx_type && 'yarn' === $entry_mode && $raw_process_loss < -0.0005 ) {
                return new WP_Error(
                    'app_negative_yarn_process_loss',
                    __( 'Process loss cannot be negative. Produced fabric cannot be greater than yarn used.', 'app-nexus-by_sohan' ),
                    [ 'status' => 422 ]
                );
            }

            $process_loss = 'manual_receive' === $tx_type || ( 'produce' === $tx_type && 'yarn' === $entry_mode )
                ? max( 0, $raw_process_loss )
                : 0.0;
            $process_gain = 'manual_receive' === $tx_type
                ? max( 0, (float) ( $item['process_gain'] ?? 0 ) )
                : 0.0;

            if ( $quantity <= 0 && $process_loss <= 0 && $process_gain <= 0 ) {
                continue;
            }

            if ( $process_loss > 0 && ! $allow_loss && 'yarn' !== $entry_mode ) {
                return new WP_Error(
                    'app_process_loss_not_allowed',
                    __( 'Process loss is not enabled for this outside purpose and quantity form.', 'app-nexus-by_sohan' ),
                    [ 'status' => 422 ]
                );
            }

            if ( $process_gain > 0 && ! $allow_gain ) {
                return new WP_Error(
                    'app_process_gain_not_allowed',
                    __( 'Process gain is not enabled for this outside purpose and quantity form.', 'app-nexus-by_sohan' ),
                    [ 'status' => 422 ]
                );
            }

            if ( $process_loss > 0 && $process_gain > 0 ) {
                return new WP_Error(
                    'app_process_variance_conflict',
                    __( 'Enter either process loss or process gain for an item, not both.', 'app-nexus-by_sohan' ),
                    [ 'status' => 422 ]
                );
            }

            $normalized_item = [
                'order_size_id' => $is_kg ? 0 : (int) ( $item['order_size_id'] ?? 0 ),
                'size_label' => sanitize_text_field( (string) ( $item['size_label'] ?? ( $is_kg ? 'Fabric KG' : '' ) ) ),
                'quantity' => $quantity,
                'process_loss' => $process_loss,
                'process_gain' => $process_gain,
            ];

            if ( $enforce_compatibility ) {
                $item_key = $is_kg
                    ? 'kg'
                    : ( $normalized_item['order_size_id'] ?: strtolower( trim( $normalized_item['size_label'] ) ) );
                $remaining = $this->manual_receive_remaining_sent_quantity(
                    $order_id,
                    $outside_purpose,
                    $organization,
                    $entry_mode,
                    $normalized_item['order_size_id'],
                    $normalized_item['size_label'],
                    $exclude_transaction_id
                );
                $requested_quantity[ $item_key ] = ( $requested_quantity[ $item_key ] ?? 0.0 )
                    + $quantity
                    + $process_loss;

                if ( $requested_quantity[ $item_key ] > $remaining + 0.0005 ) {
                    return new WP_Error(
                        'app_manual_receive_exceeds_sent',
                        __( 'Entry quantity plus process loss cannot exceed the remaining sent outside quantity for this purpose and organization.', 'app-nexus-by_sohan' ),
                        [
                            'status' => 422,
                            'remaining' => $remaining,
                        ]
                    );
                }
            }

            $normalized[] = $normalized_item;
        }

        if ( [] === $normalized ) {
            return new WP_Error(
                'app_missing_transaction_items',
                __( 'Enter at least one valid quantity, process loss, or process gain.', 'app-nexus-by_sohan' ),
                [ 'status' => 422 ]
            );
        }

        return $normalized;
    }

    private function validate_yarn_conversion_balance( float $yarn_used_kg, array $items ): bool|WP_Error {
        $produced_fabric_kg = round( array_sum( array_map(
            static fn( array $item ): float => (float) ( $item['quantity'] ?? 0 ),
            $items
        ) ), 3 );
        $process_loss_kg = round( array_sum( array_map(
            static fn( array $item ): float => (float) ( $item['process_loss'] ?? 0 ),
            $items
        ) ), 3 );
        $balance = round( $yarn_used_kg - $produced_fabric_kg - $process_loss_kg, 3 );

        if ( abs( $balance ) > 0.0005 ) {
            return new WP_Error(
                'app_yarn_conversion_balance_mismatch',
                __( 'Total yarn used minus produced fabric minus process loss must be 0.', 'app-nexus-by_sohan' ),
                [ 'status' => 422 ]
            );
        }

        return true;
    }

    private function validate_and_normalize_yarn_items( mixed $items, int $legacy_yarn_type_id = 0, float $legacy_yarn_used_kg = 0.0, array $available_credit_by_type = [] ): array|WP_Error {
        if ( ! is_array( $items ) || [] === $items ) {
            $items = $legacy_yarn_type_id > 0 && $legacy_yarn_used_kg > 0
                ? [
                    [
                        'yarn_type_id' => $legacy_yarn_type_id,
                        'quantity_kg'  => $legacy_yarn_used_kg,
                    ],
                ]
                : [];
        }

        $combined = [];

        foreach ( $items as $item ) {
            if ( ! is_array( $item ) ) {
                continue;
            }

            $yarn_type_id = (int) ( $item['yarn_type_id'] ?? $item['id'] ?? 0 );
            $quantity_kg = round( max( 0, (float) ( $item['quantity_kg'] ?? $item['yarn_used_kg'] ?? 0 ) ), 3 );

            if ( $yarn_type_id <= 0 || $quantity_kg <= 0 ) {
                continue;
            }

            if ( ! REST_Yarn_Controller::active_type_exists( $yarn_type_id ) ) {
                return new WP_Error( 'app_missing_yarn_type', __( 'Select active yarn types only.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }

            $combined[ $yarn_type_id ] = ( $combined[ $yarn_type_id ] ?? 0.0 ) + $quantity_kg;
        }

        if ( [] === $combined ) {
            return new WP_Error( 'app_missing_yarn_used', __( 'Enter at least one yarn type and used quantity.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        $normalized = [];

        foreach ( $combined as $yarn_type_id => $quantity_kg ) {
            $available_kg = REST_Yarn_Controller::stock_balance( (int) $yarn_type_id )
                + (float) ( $available_credit_by_type[ $yarn_type_id ] ?? 0 );

            if ( $quantity_kg > $available_kg + 0.0005 ) {
                return new WP_Error( 'app_yarn_stock_insufficient', __( 'Yarn stock is not enough for this conversion.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }

            $normalized[] = [
                'yarn_type_id' => (int) $yarn_type_id,
                'quantity_kg'  => round( (float) $quantity_kg, 3 ),
            ];
        }

        return $normalized;
    }

    private function department_enforces_receive_compatibility( int $department_id ): bool {
        $department = $this->get_department_behavior( $department_id );

        if ( ! $department ) {
            return false;
        }

        $raw_types = $department->compatibility_transaction_types ?? null;

        if ( null === $raw_types || '' === $raw_types || 'null' === $raw_types ) {
            return true;
        }

        $types = json_decode( (string) $raw_types, true );

        return is_array( $types ) && in_array( 'receive', array_map( 'sanitize_key', $types ), true );
    }

    private function manual_receive_remaining_sent_quantity(
        int $order_id,
        string $purpose,
        string $organization,
        string $entry_mode,
        int $order_size_id,
        string $size_label,
        int $exclude_transaction_id
    ): float {
        global $wpdb;

        $item_match = 'kg' === $entry_mode
            ? "tx.entry_mode = 'kg'"
            : "tx.entry_mode = 'size'
                AND (
                    ti.order_size_id = %d
                    OR (
                        ti.order_size_id = 0
                        AND LOWER(TRIM(ti.size_label)) = LOWER(TRIM(%s))
                    )
                )";
        $match_params = 'kg' === $entry_mode ? [] : [ $order_size_id, $size_label ];

        $sent_sql = "
            SELECT COALESCE(SUM(ti.quantity), 0)
            FROM `" . Database::transaction_items() . "` ti
            INNER JOIN `" . Database::transactions() . "` tx ON tx.id = ti.transaction_id
            WHERE tx.order_id = %d
            AND tx.tx_type = 'send_outside_factory'
            AND tx.send_outside_purpose = %s
            AND tx.external_organization_name = %s
            AND tx.status IN ('confirmed','locked')
            AND {$item_match}";
        $sent_params = array_merge( [ $order_id, $purpose, $organization ], $match_params );
        $sent = (float) $wpdb->get_var( $wpdb->prepare( $sent_sql, $sent_params ) );

        $received_sql = "
            SELECT COALESCE(SUM(ti.quantity + ti.process_loss), 0)
            FROM `" . Database::transaction_items() . "` ti
            INNER JOIN `" . Database::transactions() . "` tx ON tx.id = ti.transaction_id
            WHERE tx.order_id = %d
            AND tx.tx_type = 'manual_receive'
            AND tx.send_outside_purpose = %s
            AND tx.external_organization_name = %s
            AND tx.status IN ('confirmed','locked')
            AND tx.id <> %d
            AND {$item_match}";
        $received_params = array_merge(
            [ $order_id, $purpose, $organization, $exclude_transaction_id ],
            $match_params
        );
        $received = (float) $wpdb->get_var( $wpdb->prepare( $received_sql, $received_params ) );

        return max( 0.0, $sent - $received );
    }

    private function get_order_buyer_name( int $order_id ): string {
        global $wpdb;

        if ( ! $order_id ) {
            return '';
        }

        return sanitize_text_field( (string) $wpdb->get_var( $wpdb->prepare(
            "SELECT buyer_name FROM `" . Database::orders() . "` WHERE id = %d AND deleted_at IS NULL",
            $order_id
        ) ) );
    }

    private function department_can_send_to( object $department, int $to_department_id, string $entry_mode = 'size' ): bool {
        if ( ! $to_department_id || (int) $department->id === $to_department_id ) {
            return false;
        }

        $send_to_department_ids = 'kg' === $entry_mode
            ? ( $department->send_to_department_ids_kg ?? null )
            : ( $department->send_to_department_ids ?? null );

        if ( null === $send_to_department_ids || '' === $send_to_department_ids || 'null' === $send_to_department_ids ) {
            return true;
        }

        $allowed_departments = json_decode( $send_to_department_ids, true );
        $allowed_departments = is_array( $allowed_departments )
            ? array_map( 'absint', $allowed_departments )
            : [];

        return in_array( $to_department_id, $allowed_departments, true );
    }

    private function department_auto_produces_after_receive( int $department_id, string $entry_mode = 'size' ): bool {
        $department = $this->get_department_behavior( $department_id );

        if ( ! $department ) {
            return false;
        }

        return 'kg' === $entry_mode
            ? ! empty( $department->auto_produce_on_receive_kg )
            : ! empty( $department->auto_produce_on_receive );
    }

    private function create_auto_production_transaction( int $order_id, int $department_id, array $items, string $entry_mode, string $notes ): void {
        global $wpdb;

        $items = array_values(
            array_filter(
                array_map(
                    static function ( array $item ): array {
                        $item['quantity'] = max(
                            0.0,
                            (float) ( $item['quantity'] ?? 0 )
                            + (float) ( $item['process_gain'] ?? 0 )
                        );

                        return $item;
                    },
                    $items
                ),
                static fn( array $item ): bool => (float) $item['quantity'] > 0
            )
        );

        if ( ! $items ) {
            return;
        }

        $department = $this->get_department_behavior( $department_id );
        $dept_prefix = $department && ! empty( $department->tx_prefix ) ? $department->tx_prefix : 'GEN';
        $tx_number = Sequence::next( $dept_prefix, 'PROD' );
        $now = Date_Time::now_mysql();

        $wpdb->insert(
            Database::transactions(),
            [
                'tx_number'    => $tx_number,
                'order_id'     => $order_id,
                'from_dept_id' => null,
                'to_dept_id'   => $department_id,
                'tx_type'      => 'produce',
                'entry_mode'   => $entry_mode,
                'line_number'  => null,
                'reject_stage' => null,
                'status'       => 'confirmed',
                'notes'        => $notes,
                'created_by'   => get_current_user_id(),
                'confirmed_by' => get_current_user_id(),
                'confirmed_at' => $now,
            ],
            [ '%s', '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s' ]
        );

        $tx_id = (int) $wpdb->insert_id;

        if ( ! $tx_id ) {
            return;
        }

        $saved_items = [];

        foreach ( $items as $item ) {
            $saved_item = [
                'transaction_id' => $tx_id,
                'order_size_id'  => (int) ( $item['order_size_id'] ?? 0 ),
                'size_label'     => sanitize_text_field( $item['size_label'] ?? '' ),
                'quantity'       => (float) ( $item['quantity'] ?? 0 ),
            ];

            if ( $saved_item['quantity'] <= 0 || ( 'kg' !== $entry_mode && ! $saved_item['order_size_id'] ) ) {
                continue;
            }

            $wpdb->insert( Database::transaction_items(), $saved_item, [ '%d', '%d', '%s', '%f' ] );
            $saved_items[] = $saved_item;
        }

        Logger::log(
            Logger::ACTION_CREATE,
            Logger::TYPE_TRANSACTION,
            $tx_id,
            null,
            [
                'id'         => $tx_id,
                'tx_number'  => $tx_number,
                'order_id'   => $order_id,
                'to_dept_id' => $department_id,
                'tx_type'    => 'produce',
                'entry_mode' => $entry_mode,
                'status'     => 'confirmed',
                'notes'      => $notes,
                'items'      => $saved_items,
            ]
        );
    }

    private function transaction_audit_snapshot( object $transaction, array $items ): array {
        return [
            'tx_number'                  => $transaction->tx_number ?? '',
            'order_id'                   => isset( $transaction->order_id ) ? (int) $transaction->order_id : null,
            'order_number'               => $transaction->order_number ?? '',
            'reference_number'           => $transaction->reference_number ?? '',
            'buyer_name'                 => $transaction->buyer_name ?? '',
            'from_dept_id'               => ! empty( $transaction->from_dept_id ) ? (int) $transaction->from_dept_id : null,
            'to_dept_id'                 => ! empty( $transaction->to_dept_id ) ? (int) $transaction->to_dept_id : null,
            'tx_type'                    => $transaction->tx_type ?? '',
            'entry_mode'                 => $transaction->entry_mode ?? '',
            'fabric_used_kg'             => isset( $transaction->fabric_used_kg ) ? (float) $transaction->fabric_used_kg : 0.0,
            'yarn_type_id'               => ! empty( $transaction->yarn_type_id ) ? (int) $transaction->yarn_type_id : null,
            'yarn_used_kg'               => isset( $transaction->yarn_used_kg ) ? (float) $transaction->yarn_used_kg : 0.0,
            'line_number'                => $transaction->line_number ?? null,
            'reject_stage'               => $transaction->reject_stage ?? null,
            'send_outside_purpose'       => $transaction->send_outside_purpose ?? null,
            'external_organization_name' => $transaction->external_organization_name ?? null,
            'stock_stage'                => $transaction->stock_stage ?? null,
            'status'                     => $transaction->status ?? '',
            'notes'                      => $transaction->notes ?? '',
            'created_at'                 => $transaction->created_at ?? '',
            'items'                      => $this->transaction_items_audit_snapshot( $items ),
        ];
    }

    private function transaction_items_audit_snapshot( array $items ): array {
        $snapshot = [];

        foreach ( $items as $item ) {
            $row = is_array( $item ) ? (object) $item : $item;

            $snapshot[] = [
                'order_size_id' => isset( $row->order_size_id ) ? (int) $row->order_size_id : 0,
                'size_label'    => isset( $row->size_label ) ? (string) $row->size_label : '',
                'quantity'      => isset( $row->quantity ) ? (float) $row->quantity : 0.0,
                'process_loss'  => isset( $row->process_loss ) ? (float) $row->process_loss : 0.0,
                'process_gain'  => isset( $row->process_gain ) ? (float) $row->process_gain : 0.0,
            ];
        }

        usort( $snapshot, static function ( array $a, array $b ): int {
            return [ $a['order_size_id'], $a['size_label'] ] <=> [ $b['order_size_id'], $b['size_label'] ];
        } );

        return $snapshot;
    }
}
