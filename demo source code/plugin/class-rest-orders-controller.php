<?php
/**
 * REST controller – Orders.
 *
 * Endpoints:
 *   GET    /app-nexus-by_sohan/v1/orders
 *   POST   /app-nexus-by_sohan/v1/orders
 *   GET    /app-nexus-by_sohan/v1/orders/{id}
 *   PUT    /app-nexus-by_sohan/v1/orders/{id}
 *   DELETE /app-nexus-by_sohan/v1/orders/{id}          (soft delete)
 *
 * @package Snivertech\Sohan\App
 */

namespace Snivertech\Sohan\App;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Class REST_Orders_Controller
 */
class REST_Orders_Controller {

    protected string $namespace = REST_Router::NAMESPACE;
    protected string $rest_base = 'orders';

    public function register_routes(): void {

        register_rest_route( $this->namespace, '/' . $this->rest_base, [
            [
                'methods'             => 'GET',
                'callback'            => [ $this, 'get_items' ],
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
                'args'                => $this->collection_params(),
            ],
            [
                'methods'             => 'POST',
                'callback'            => [ $this, 'create_item' ],
                'permission_callback' => [ $this, 'create_item_permissions_check' ],
                'args'                => $this->item_schema(),
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)', [
            [
                'methods'             => 'GET',
                'callback'            => [ $this, 'get_item' ],
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
            ],
            [
                'methods'             => 'PUT,PATCH',
                'callback'            => [ $this, 'update_item' ],
                'permission_callback' => [ $this, 'update_item_permissions_check' ],
                'args'                => $this->item_schema(),
            ],
            [
                'methods'             => 'DELETE',
                'callback'            => [ $this, 'delete_item' ],
                'permission_callback' => [ $this, 'delete_item_permissions_check' ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)/status', [
            [
                'methods'             => 'POST',
                'callback'            => [ $this, 'update_status' ],
                'permission_callback' => [ $this, 'change_status_permissions_check' ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)/technical-report', [
            [
                'methods'             => 'POST',
                'callback'            => [ $this, 'update_technical_report' ],
                'permission_callback' => [ $this, 'technical_report_permissions_check' ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>\d+)/complete', [
            [
                'methods'             => 'POST',
                'callback'            => [ $this, 'complete_order' ],
                'permission_callback' => [ $this, 'change_status_permissions_check' ],
            ],
        ] );
    }

    // ── Permission callbacks ──────────────────────────────────────────────────

    public function get_items_permissions_check( WP_REST_Request $request ): bool|WP_Error {
        $user_id = get_current_user_id();

        return (
            Access_Manager::user_can_manage_order_action( $user_id, 'view' )
            || Access_Manager::user_can_access_technical_report_entry( $user_id )
            || Access_Manager::user_can_access_accessories_stock_entry( $user_id )
        )
            ?: new WP_Error( 'app_forbidden', __( 'Insufficient permissions.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
    }

    public function create_item_permissions_check( WP_REST_Request $request ): bool|WP_Error {
        return Access_Manager::user_can_manage_order_action( get_current_user_id(), 'create' )
            ?: new WP_Error( 'app_forbidden', __( 'Insufficient permissions.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
    }

    public function update_item_permissions_check( WP_REST_Request $request ): bool|WP_Error {
        return Access_Manager::user_can_manage_order_action( get_current_user_id(), 'edit' )
            ?: new WP_Error( 'app_forbidden', __( 'Insufficient permissions.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
    }

    public function delete_item_permissions_check( WP_REST_Request $request ): bool|WP_Error {
        return Access_Manager::user_can_manage_order_action( get_current_user_id(), 'void' )
            ?: new WP_Error( 'app_forbidden', __( 'Insufficient permissions.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
    }

    public function change_status_permissions_check( WP_REST_Request $request ): bool|WP_Error {
        return Access_Manager::user_can_manage_order_action( get_current_user_id(), 'change_status' )
            ?: new WP_Error( 'app_forbidden', __( 'Insufficient permissions.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
    }

    public function technical_report_permissions_check( WP_REST_Request $request ): bool|WP_Error {
        $user_id = get_current_user_id();

        if (
            Access_Manager::user_can_access_technical_report_entry( $user_id )
            || Access_Manager::user_can_access_accessories_stock_entry( $user_id )
        ) {
            return true;
        }

        return new WP_Error( 'app_forbidden', __( 'You do not have access to Technical Report Entry.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
    }

    // ── Endpoint handlers ─────────────────────────────────────────────────────

    public function get_items( WP_REST_Request $request ): WP_REST_Response {
        global $wpdb;

        $orders_table = Database::orders();
        $sizes_table  = Database::order_sizes();
        $accessories_table = Database::order_accessories();

        $page     = max( 1, (int) $request->get_param( 'page' ) );
        $per_page = min( 100, max( 1, (int) ( $request->get_param( 'per_page' ) ?: 20 ) ) );
        $offset   = ( $page - 1 ) * $per_page;
        $status   = sanitize_key( $request->get_param( 'status' ) ?: '' );
        $search   = sanitize_text_field( $request->get_param( 'search' ) ?: '' );

        $show_voided = 'voided' === $status;
        $where  = $show_voided ? "WHERE o.deleted_at IS NOT NULL" : "WHERE o.deleted_at IS NULL";
        $params = [];

        if ( $status && ! $show_voided ) {
            $where   .= " AND o.status = %s";
            $params[] = $status;
        }

        if ( $search ) {
            $like     = '%' . $wpdb->esc_like( $search ) . '%';
            $where   .= " AND (o.buyer_name LIKE %s OR o.order_number LIKE %s OR o.reference_number LIKE %s)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM `{$orders_table}` o {$where}",
            ...$params
        ) );

        $params[] = $per_page;
        $params[] = $offset;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $orders = $wpdb->get_results( $wpdb->prepare(
            "SELECT o.* FROM `{$orders_table}` o {$where} ORDER BY o.created_at DESC LIMIT %d OFFSET %d",
            ...$params
        ) );

        // Attach sizes and accessories for each order.
        $order_ids = wp_list_pluck( $orders, 'id' );
        $sizes_map = [];
        $accessories_map = [];

        if ( $order_ids ) {
            $placeholders = implode( ',', array_fill( 0, count( $order_ids ), '%d' ) );
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $sizes = $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM `{$sizes_table}` WHERE order_id IN ({$placeholders}) ORDER BY sort_order ASC",
                ...$order_ids
            ) );
            foreach ( $sizes as $s ) {
                $sizes_map[ $s->order_id ][] = $s;
            }

            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $accessories = $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM `{$accessories_table}` WHERE order_id IN ({$placeholders}) ORDER BY sort_order ASC",
                ...$order_ids
            ) );
            foreach ( $accessories as $accessory ) {
                $accessories_map[ $accessory->order_id ][] = $accessory;
            }
        }

        $data = array_map( function ( $order ) use ( $sizes_map, $accessories_map ) {

            global $wpdb;

            $order->sizes = $sizes_map[ $order->id ] ?? [];
            $order->accessories = $accessories_map[ $order->id ] ?? [];

            $order->department_deadlines = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT d.*, dept.name AS department_name
                     FROM `" . Database::order_department_deadlines() . "` d
                     LEFT JOIN `" . Database::departments() . "` dept
                       ON dept.id = d.department_id
                     WHERE d.order_id = %d
                     ORDER BY dept.workflow_order ASC",
                    $order->id
                )
            );
            $order->outside_purpose_deadlines = $this->get_order_outside_purpose_deadlines( (int) $order->id );
            $order->is_voided = ! empty( $order->deleted_at );

            $frontend_url = $this->get_frontend_order_entry_url();
            $can_view_order = Access_Manager::user_can_manage_order_action( get_current_user_id(), 'view_order' );
            $can_edit_order = Access_Manager::user_can_manage_order_action( get_current_user_id(), 'edit' );
            $can_change_order_status = Access_Manager::user_can_manage_order_action( get_current_user_id(), 'change_status' );
            $can_void_order = Access_Manager::user_can_manage_order_action( get_current_user_id(), 'void' );
            $order->actions = [];

            if ( $can_view_order ) {
                $order->actions['view'] = [
                    'label' => __( 'View Order', 'app-nexus-by_sohan' ),
                    'method' => 'GET',
                ];
            }

            if ( $can_edit_order ) {
                $order->actions['edit'] = [
                    'label' => __( 'Edit Order', 'app-nexus-by_sohan' ),
                    'method' => 'GET',
                    'url'    => $frontend_url,
                ];
            }

            if ( $can_void_order ) {
                $order->actions['void'] = [
                    'label' => __( 'Void', 'app-nexus-by_sohan' ),
                    'method' => 'DELETE',
                    'endpoint' => rest_url(
                        REST_Router::NAMESPACE . '/orders/' . $order->id
                    ),
                ];
            }

            if ( $can_change_order_status && ! $order->is_voided && $frontend_url ) {
                $order->actions[ 'completed' === $order->status ? 'review' : 'status' ] = [
                    'action' => 'completed' === $order->status ? 'review' : 'status',
                    'label' => 'completed' === $order->status
                        ? __( 'Review', 'app-nexus-by_sohan' )
                        : __( 'Change Status', 'app-nexus-by_sohan' ),
                    'method'  => 'GET',
                    'url'     => $frontend_url,
                ];
            } elseif ( $order->is_voided && isset( $order->actions['edit'] ) ) {
                $order->actions['edit']['label'] = __( 'View Voided Order', 'app-nexus-by_sohan' );
                unset( $order->actions['void'] );
            }

            if ( 'completed' === $order->status ) {
                unset( $order->actions['edit'] );
            }

            return $order;

        }, $orders );

        $response = rest_ensure_response( $data );
        $response->header( 'X-WP-Total',      $total );
        $response->header( 'X-WP-TotalPages', (int) ceil( $total / $per_page ) );

        return $response;
    }

    public function get_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $id    = (int) $request->get_param( 'id' );
        $allow_deleted = rest_sanitize_boolean( $request->get_param( 'include_deleted' ) ?: false );
        $order = $wpdb->get_row( $wpdb->prepare(
            $allow_deleted
                ? "SELECT * FROM `" . Database::orders() . "` WHERE id = %d"
                : "SELECT * FROM `" . Database::orders() . "` WHERE id = %d AND deleted_at IS NULL",
            $id
        ) );

        if ( ! $order ) {
            return new WP_Error( 'app_not_found', __( 'Order not found.', 'app-nexus-by_sohan' ), [ 'status' => 404 ] );
        }

        $order->sizes = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM `" . Database::order_sizes() . "` WHERE order_id = %d ORDER BY sort_order ASC",
            $id
        ) );
        $order->accessories = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM `" . Database::order_accessories() . "` WHERE order_id = %d ORDER BY sort_order ASC",
            $id
        ) );
        $order->department_deadlines = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT d.*, dept.name AS department_name
                 FROM `" . Database::order_department_deadlines() . "` d
                 LEFT JOIN `" . Database::departments() . "` dept
                   ON dept.id = d.department_id
                 WHERE d.order_id = %d
                 ORDER BY dept.workflow_order ASC",
                $id
            )
        );
        $order->outside_purpose_deadlines = $this->get_order_outside_purpose_deadlines( $id );
        $order->completion = $this->get_order_completion( $id );
        $order->shipment_summary = $this->get_order_shipment_summary( $id, $order->sizes );
        $order->server_time = current_time( 'mysql' );
        $order->is_voided = ! empty( $order->deleted_at );
        $frontend_url = $this->get_frontend_order_entry_url();
        $can_view_order = Access_Manager::user_can_manage_order_action( get_current_user_id(), 'view_order' );
        $can_edit_order = Access_Manager::user_can_manage_order_action( get_current_user_id(), 'edit' );
        $can_change_order_status = Access_Manager::user_can_manage_order_action( get_current_user_id(), 'change_status' );
        $can_void_order = Access_Manager::user_can_manage_order_action( get_current_user_id(), 'void' );
        $order->actions = [];

        if ( $can_view_order ) {
            $order->actions['view'] = [
                'label' => __( 'View Order', 'app-nexus-by_sohan' ),
                'method' => 'GET',
            ];
        }

        if ( $can_edit_order ) {
            $order->actions['edit'] = [
                'label' => __( 'Edit Order', 'app-nexus-by_sohan' ),
                'method' => 'GET',
                'url'    => $frontend_url,
            ];
        }

        if ( $can_void_order ) {
            $order->actions['void'] = [
                'label' => __( 'Void', 'app-nexus-by_sohan' ),
                'method' => 'DELETE',
                'endpoint' => rest_url(
                    REST_Router::NAMESPACE . '/orders/' . $order->id
                ),
            ];
        }

        if ( $can_change_order_status && ! $order->is_voided && $frontend_url ) {
            $order->actions[ 'completed' === $order->status ? 'review' : 'status' ] = [
                'action' => 'completed' === $order->status ? 'review' : 'status',
                'label' => 'completed' === $order->status
                    ? __( 'Review', 'app-nexus-by_sohan' )
                    : __( 'Change Status', 'app-nexus-by_sohan' ),
                'method'  => 'GET',
                'url'     => $frontend_url,
            ];
        } elseif ( $order->is_voided && isset( $order->actions['edit'] ) ) {
            unset( $order->actions['void'] );
            $order->actions['edit']['label'] = __( 'View Voided Order', 'app-nexus-by_sohan' );
        }

        if ( 'completed' === $order->status ) {
            unset( $order->actions['edit'] );
        }

        return rest_ensure_response( $order );
    }

    public function create_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $data = $this->prepare_item_for_database( $request );
        if ( is_wp_error( $data ) ) {
            return $data;
        }

        $inserted = $wpdb->insert( Database::orders(), $data['order'], $data['order_format'] );
        $order_id = (int) $wpdb->insert_id;

        if ( false === $inserted || ! $order_id ) {
            $db_error = $wpdb->last_error ?: __( 'WordPress did not return a database error.', 'app-nexus-by_sohan' );

            return new WP_Error(
                'app_db_error',
                sprintf(
                    /* translators: %s: database error message. */
                    __( 'Could not create order. Database error: %s', 'app-nexus-by_sohan' ),
                    $db_error
                ),
                [
                    'status'  => 500,
                    'details' => $db_error,
                ]
            );
        }

        // Insert sizes.
        foreach ( ( $request->get_param( 'sizes' ) ?: [] ) as $idx => $size ) {
            $wpdb->insert( Database::order_sizes(), [
                'order_id'     => $order_id,
                'size_label'   => sanitize_text_field( $size['size_label'] ),
                'required_qty' => (int) $size['required_qty'],
                'sort_order'   => $idx,
            ], [ '%d', '%s', '%d', '%d' ] );
        }

        foreach ( ( $request->get_param( 'accessories' ) ?: [] ) as $idx => $accessory ) {
            $wpdb->insert( Database::order_accessories(), [
                'order_id'       => $order_id,
                'accessory_name' => sanitize_text_field( $accessory['accessory_name'] ?? '' ),
                'required_qty'   => (int) ( $accessory['required_qty'] ?? 0 ),
                'deadline_date'  => sanitize_text_field( $accessory['deadline_date'] ?? '' ) ?: null,
                'sort_order'     => $idx,
            ], [ '%d', '%s', '%d', '%s', '%d' ] );
        }

        // Insert department deadlines.
        foreach ( ( $request->get_param( 'department_deadlines' ) ?: [] ) as $row ) {

            $wpdb->insert(
                Database::order_department_deadlines(),
                [
                    'order_id'      => $order_id,
                    'department_id' => (int) $row['department_id'],
                    'deadline_date' => sanitize_text_field( $row['deadline_date'] ?? '' ) ?: null,
                    'extra_pct'     => ! empty( $row['add_extra'] ) ? (float) ( $row['extra_pct'] ?? 0 ) : 0,
                ],
                [ '%d', '%d', '%s', '%f' ]
            );
        }

        $this->sync_order_outside_purpose_deadlines(
            $order_id,
            $request->get_param( 'outside_purpose_deadlines' ) ?: []
        );

        Logger::log(
            Logger::ACTION_CREATE,
            Logger::TYPE_ORDER,
            $order_id,
            null,
            $this->order_audit_snapshot( $order_id )
        );

        Department_Target_Status::refresh_order( $order_id );

        $request->set_url_params( [ 'id' => $order_id ] );

        return rest_ensure_response( $this->get_item( $request ) );
    }

    public function update_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $id = (int) $request->get_param( 'id' );
        $existing = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `" . Database::orders() . "` WHERE id = %d AND deleted_at IS NULL", $id
        ) );

        if ( ! $existing ) {
            return new WP_Error( 'app_not_found', __( 'Order not found.', 'app-nexus-by_sohan' ), [ 'status' => 404 ] );
        }

        if ( 'completed' === $existing->status ) {
            return new WP_Error(
                'app_invalid_status',
                __( 'Completed orders cannot be edited.', 'app-nexus-by_sohan' ),
                [ 'status' => 409 ]
            );
        }

        $requested_status = sanitize_key( $request->get_param( 'status' ) ?: '' );

        if (
            $requested_status
            && $requested_status !== $existing->status
            && ! Access_Manager::user_can_manage_order_action( get_current_user_id(), 'change_status' )
        ) {
            return new WP_Error(
                'app_forbidden',
                __( 'Insufficient permissions to change order status.', 'app-nexus-by_sohan' ),
                [ 'status' => 403 ]
            );
        }

        $old_audit_snapshot = $this->order_audit_snapshot( $id );

        $data = $this->prepare_item_for_database( $request, $existing->status, $existing );
        if ( is_wp_error( $data ) ) {
            return $data;
        }

        $data['order']['updated_by'] = get_current_user_id();
        $wpdb->update( Database::orders(), $data['order'], [ 'id' => $id ], $data['order_format'], [ '%d' ] );

        $this->sync_order_sizes( $id, $request->get_param( 'sizes' ) ?: [] );
        $this->sync_order_accessories( $id, $request->get_param( 'accessories' ) ?: [] );

        // Replace department deadlines.
        $wpdb->delete(
            Database::order_department_deadlines(),
            [ 'order_id' => $id ],
            [ '%d' ]
        );

        foreach ( ( $request->get_param( 'department_deadlines' ) ?: [] ) as $row ) {

            $wpdb->insert(
                Database::order_department_deadlines(),
                [
                    'order_id'      => $id,
                    'department_id' => (int) $row['department_id'],
                    'deadline_date' => sanitize_text_field( $row['deadline_date'] ?? '' ) ?: null,
                    'extra_pct'     => ! empty( $row['add_extra'] ) ? (float) ( $row['extra_pct'] ?? 0 ) : 0,
                ],
                [ '%d', '%d', '%s', '%f' ]
            );
        }

        if ( $request->has_param( 'outside_purpose_deadlines' ) ) {
            $this->sync_order_outside_purpose_deadlines(
                $id,
                $request->get_param( 'outside_purpose_deadlines' ) ?: []
            );
        }

        Logger::log(
            Logger::ACTION_UPDATE,
            Logger::TYPE_ORDER,
            $id,
            $old_audit_snapshot,
            $this->order_audit_snapshot( $id )
        );

        Department_Target_Status::refresh_order( $id );

        return $this->get_item( $request );
    }

    public function update_technical_report( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $id = (int) $request->get_param( 'id' );
        $existing = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `" . Database::orders() . "` WHERE id = %d AND deleted_at IS NULL",
            $id
        ) );

        if ( ! $existing ) {
            return new WP_Error( 'app_not_found', __( 'Order not found.', 'app-nexus-by_sohan' ), [ 'status' => 404 ] );
        }

        if ( 'completed' === $existing->status ) {
            return new WP_Error(
                'app_invalid_status',
                __( 'Completed orders cannot be edited.', 'app-nexus-by_sohan' ),
                [ 'status' => 409 ]
            );
        }

        $user_id = get_current_user_id();
        $now = current_time( 'mysql' );
        $old_audit_snapshot = $this->order_audit_snapshot( $id );
        $data = [ 'updated_by' => $user_id ];
        $formats = [ '%d' ];

        $report_sections = [
            'pp_sample' => [
                'label'  => __( 'PP Sample status', 'app-nexus-by_sohan' ),
                'access' => 'pp_sample',
                'free_status_access' => 'pp_sample_free_status_change',
                'note'   => 'pp_sample_note',
            ],
            'shipping_sample' => [
                'label'  => __( 'Shipping Sample status', 'app-nexus-by_sohan' ),
                'access' => 'shipping_sample',
                'free_status_access' => 'shipping_sample_free_status_change',
                'note'   => 'shipping_sample_note',
            ],
            'inspection_report' => [
                'label'  => __( 'Inspection report status', 'app-nexus-by_sohan' ),
                'access' => 'inspection_report',
                'free_status_access' => 'inspection_report_free_status_change',
                'note'   => 'inspection_report_note',
            ],
        ];

        foreach ( $report_sections as $prefix => $section ) {
            if ( ! Access_Manager::user_can_manage_technical_report_action( $user_id, $section['access'] ) ) {
                continue;
            }

            $status_field = $prefix . '_status';
            $status = $this->normalize_sample_status(
                $request->get_param( $status_field ) ?? ( $existing->{$status_field} ?? 'Not sent' ),
                $section['label']
            );

            if ( is_wp_error( $status ) ) {
                return $status;
            }

            $sequence_check = $this->validate_technical_status_sequence(
                (string) ( $existing->{$status_field} ?? 'Not sent' ),
                $status,
                $section['label'],
                Access_Manager::user_can_manage_technical_report_action( $user_id, $section['free_status_access'] )
            );

            if ( is_wp_error( $sequence_check ) ) {
                return $sequence_check;
            }

            $data[ $status_field ] = $status;
            $formats[] = '%s';
            $data[ $section['note'] ] = sanitize_textarea_field( $request->get_param( $section['note'] ) ?: '' ) ?: null;
            $formats[] = '%s';
            $this->apply_technical_status_date( $data, $formats, $existing, $prefix, $status, $now );
        }

        if ( Access_Manager::user_can_manage_technical_report_action( $user_id, 'inspection_report' ) ) {
            $uploaded_file_url = $this->handle_inspection_report_upload( $request );
            if ( is_wp_error( $uploaded_file_url ) ) {
                return $uploaded_file_url;
            }

            if ( $uploaded_file_url ) {
                $data['inspection_report_file'] = $uploaded_file_url;
                $formats[] = '%s';
            }
        }

        $accessories = [];
        if ( Access_Manager::user_can_manage_technical_report_action( $user_id, 'accessories_stock' ) ) {
            $accessories = $this->normalize_technical_accessories_payload(
                $request->get_param( 'accessories' ),
                $request->get_param( 'accessory_new_stock' ) ?: $request->get_param( 'accessory_stocked_qty' ),
                Access_Manager::user_can_manage_technical_report_action( $user_id, 'accessories_negative_stock' )
            );
            if ( is_wp_error( $accessories ) ) {
                return $accessories;
            }
        }

        if ( count( $data ) > 1 ) {
            $updated = $wpdb->update(
                Database::orders(),
                $data,
                [ 'id' => $id ],
                $formats,
                [ '%d' ]
            );

            if ( false === $updated ) {
                return new WP_Error( 'app_db_error', __( 'Could not save technical report.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
            }
        }

        if ( $accessories ) {
            $accessory_result = $this->update_technical_accessories( $id, $accessories );
            if ( is_wp_error( $accessory_result ) ) {
                return $accessory_result;
            }
        }

        Logger::log(
            Logger::ACTION_UPDATE,
            Logger::TYPE_ORDER,
            $id,
            $old_audit_snapshot,
            $this->order_audit_snapshot( $id )
        );

        return $this->get_item( $request );
    }

    public function delete_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $id = (int) $request->get_param( 'id' );
        $password = (string) ( $request->get_param( 'password' ) ?: '' );

        if ( '' === $password ) {
            return new WP_Error(
                'app_missing_password',
                __( 'Please re-enter your password to void this order.', 'app-nexus-by_sohan' ),
                [ 'status' => 422 ]
            );
        }

        $user = wp_get_current_user();
        if ( ! $user || ! $user->exists() || ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
            return new WP_Error(
                'app_invalid_password',
                __( 'The password you entered is incorrect.', 'app-nexus-by_sohan' ),
                [ 'status' => 403 ]
            );
        }

        $existing = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `" . Database::orders() . "` WHERE id = %d AND deleted_at IS NULL", $id
        ) );

        if ( ! $existing ) {
            return new WP_Error( 'app_not_found', __( 'Order not found.', 'app-nexus-by_sohan' ), [ 'status' => 404 ] );
        }

        $wpdb->update(
            Database::orders(),
            [ 'deleted_at' => Date_Time::now_mysql() ],
            [ 'id' => $id ],
            [ '%s' ], [ '%d' ]
        );

        Logger::log( Logger::ACTION_DELETE, Logger::TYPE_ORDER, $id, $existing, null );

        return rest_ensure_response( [ 'deleted' => true, 'id' => $id ] );
    }

    private function get_frontend_order_entry_url(): string {
        $templates = [ 'order entry.php', 'Production Entry.php' ];

        foreach ( $templates as $template ) {
            $pages = get_pages( [
                'number'      => 1,
                'post_status' => 'publish',
                'meta_key'    => '_wp_page_template',
                'meta_value'  => $template,
            ] );

            if ( ! empty( $pages[0]->ID ) ) {
                $url = get_permalink( (int) $pages[0]->ID );
                if ( $url ) {
                    return $url;
                }
            }
        }

        return '';
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function prepare_item_for_database( WP_REST_Request $request, ?string $existing_status = null, ?object $existing_order = null ): array|WP_Error {
        $order_number = sanitize_text_field( $request->get_param( 'order_number' ) );
        if ( ! $order_number ) {
            return new WP_Error( 'app_missing_field', __( 'order_number is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        $requested_status = sanitize_key( $request->get_param( 'status' ) ?: '' );
        $allowed_statuses  = [ 'active', 'cancelled', 'on_hold' ];
        $status            = $existing_status ?: 'active';

        if ( $requested_status ) {
            if ( 'completed' === $existing_status && 'completed' !== $requested_status ) {
                return new WP_Error(
                    'app_invalid_status',
                    __( 'Completed orders cannot be changed from the edit form.', 'app-nexus-by_sohan' ),
                    [ 'status' => 409 ]
                );
            }

            if ( 'completed' === $requested_status ) {
                if ( 'completed' !== $existing_status ) {
                    return new WP_Error(
                        'app_invalid_status',
                        __( 'Use the completion dialog to mark an order completed.', 'app-nexus-by_sohan' ),
                        [ 'status' => 422 ]
                    );
                }

                $status = 'completed';
            } elseif ( in_array( $requested_status, $allowed_statuses, true ) ) {
                $status = $requested_status;
            } elseif ( null === $existing_status ) {
                $status = 'active';
            }
        }

        $buyer_name = sanitize_text_field( $request->get_param( 'buyer_name' ) ?: '' );

        if ( '' === $buyer_name ) {
            return new WP_Error( 'app_missing_field', __( 'Buyer name is required.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        if ( ! REST_Buyers_Controller::active_buyer_exists( $buyer_name ) ) {
            return new WP_Error( 'app_invalid_buyer', __( 'Please select an active buyer from the Buyers page.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        $get_technical_value = static function ( string $field ) use ( $request, $existing_order ) {
            if ( $request->has_param( $field ) ) {
                return $request->get_param( $field );
            }

            return $existing_order->{$field} ?? null;
        };

        $pp_sample_status = $this->normalize_sample_status(
            $get_technical_value( 'pp_sample_status' ),
            __( 'PP Sample status', 'app-nexus-by_sohan' )
        );
        if ( is_wp_error( $pp_sample_status ) ) {
            return $pp_sample_status;
        }

        $shipping_sample_status = $this->normalize_sample_status(
            $get_technical_value( 'shipping_sample_status' ),
            __( 'Shipping Sample status', 'app-nexus-by_sohan' )
        );
        if ( is_wp_error( $shipping_sample_status ) ) {
            return $shipping_sample_status;
        }

        $inspection_report_status = $this->normalize_sample_status(
            $get_technical_value( 'inspection_report_status' ),
            __( 'Inspection report status', 'app-nexus-by_sohan' )
        );
        if ( is_wp_error( $inspection_report_status ) ) {
            return $inspection_report_status;
        }

        return [
            'order' => [
                'order_number'        => $order_number,
                'reference_number'    => sanitize_text_field( $request->get_param( 'reference_number' ) ?: '' ),
                'buyer_name'          => $buyer_name,
                'required_yarn_qty'   => (float) ( $request->get_param( 'required_yarn_qty' )   ?: 0 ),
                'required_fabric_qty' => (float) ( $request->get_param( 'required_fabric_qty' ) ?: 0 ),
                'cutting_extra_pct'   => (float) ( $request->get_param( 'cutting_extra_pct' )   ?: 0 ),
                'shipment_deadline'   => sanitize_text_field( $request->get_param( 'shipment_deadline' ) ?: '' ) ?: null,
                'pp_sample_status'    => $pp_sample_status,
                'pp_sample_sent_date' => sanitize_text_field( (string) ( $get_technical_value( 'pp_sample_sent_date' ) ?? '' ) ) ?: null,
                'pp_sample_ok_date'   => sanitize_text_field( (string) ( $get_technical_value( 'pp_sample_ok_date' ) ?? '' ) ) ?: null,
                'pp_sample_note'      => sanitize_textarea_field( (string) ( $get_technical_value( 'pp_sample_note' ) ?? '' ) ) ?: null,
                'shipping_sample_status'    => $shipping_sample_status,
                'shipping_sample_sent_date' => sanitize_text_field( (string) ( $get_technical_value( 'shipping_sample_sent_date' ) ?? '' ) ) ?: null,
                'shipping_sample_ok_date'   => sanitize_text_field( (string) ( $get_technical_value( 'shipping_sample_ok_date' ) ?? '' ) ) ?: null,
                'shipping_sample_note'      => sanitize_textarea_field( (string) ( $get_technical_value( 'shipping_sample_note' ) ?? '' ) ) ?: null,
                'inspection_report_status'    => $inspection_report_status,
                'inspection_report_sent_date' => sanitize_text_field( (string) ( $get_technical_value( 'inspection_report_sent_date' ) ?? '' ) ) ?: null,
                'inspection_report_ok_date'   => sanitize_text_field( (string) ( $get_technical_value( 'inspection_report_ok_date' ) ?? '' ) ) ?: null,
                'inspection_report_file'      => sanitize_text_field( (string) ( $get_technical_value( 'inspection_report_file' ) ?? '' ) ) ?: null,
                'inspection_report_note'      => sanitize_textarea_field( (string) ( $get_technical_value( 'inspection_report_note' ) ?? '' ) ) ?: null,
                'notes'               => sanitize_textarea_field( $request->get_param( 'notes' ) ?: '' ),
                'status'              => $status,
                'created_by'          => get_current_user_id(),
                'updated_by'          => get_current_user_id(),
            ],
            'order_format' => [ '%s', '%s', '%s', '%f', '%f', '%f', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d' ],
        ];
    }

    public function update_status( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $id     = (int) $request->get_param( 'id' );
        $status = sanitize_key( $request->get_param( 'status' ) ?: '' );
        $note   = sanitize_textarea_field( $request->get_param( 'note' ) ?: '' );

        if ( ! in_array( $status, [ 'active', 'cancelled', 'on_hold' ], true ) ) {
            return new WP_Error(
                'app_invalid_status',
                __( 'Only active, cancelled, and on hold can be selected from the status dropdown.', 'app-nexus-by_sohan' ),
                [ 'status' => 422 ]
            );
        }

        if ( in_array( $status, [ 'cancelled', 'on_hold' ], true ) && ! trim( $note ) ) {
            return new WP_Error(
                'app_missing_field',
                __( 'A note is required when setting an order to cancelled or on hold.', 'app-nexus-by_sohan' ),
                [ 'status' => 422 ]
            );
        }

        $existing = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `" . Database::orders() . "` WHERE id = %d AND deleted_at IS NULL",
            $id
        ) );

        if ( ! $existing ) {
            return new WP_Error( 'app_not_found', __( 'Order not found.', 'app-nexus-by_sohan' ), [ 'status' => 404 ] );
        }

        if ( 'completed' === $existing->status ) {
            return new WP_Error(
                'app_invalid_status',
                __( 'Completed orders cannot be moved back with the status dropdown.', 'app-nexus-by_sohan' ),
                [ 'status' => 409 ]
            );
        }

        $updated = $wpdb->update(
            Database::orders(),
            [
                'status'     => $status,
                'updated_by' => get_current_user_id(),
            ],
            [ 'id' => $id ],
            [ '%s', '%d' ],
            [ '%d' ]
        );

        if ( false === $updated ) {
            return new WP_Error( 'app_db_error', __( 'Could not update order status.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
        }

        $wpdb->insert(
            Database::order_status_history(),
            [
                'order_id'    => $id,
                'status'      => $status,
                'note'        => $note ?: null,
                'changed_by'  => get_current_user_id(),
                'changed_at'  => current_time( 'mysql' ),
            ],
            [ '%d', '%s', '%s', '%d', '%s' ]
        );

        Logger::log(
            Logger::ACTION_UPDATE,
            Logger::TYPE_ORDER,
            $id,
            [ 'status' => $existing->status ],
            [ 'status' => $status, 'note' => $note ]
        );

        $request->set_url_params( [ 'id' => $id ] );

        return $this->get_item( $request );
    }

    public function complete_order( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        global $wpdb;

        $id            = (int) $request->get_param( 'id' );
        $quantity_mode = sanitize_key( $request->get_param( 'quantity_mode' ) ?: '' );
        $detail_mode   = sanitize_key( $request->get_param( 'detail_mode' ) ?: 'summary' );
        $shipped_date  = '';
        $note          = sanitize_textarea_field( $request->get_param( 'note' ) ?: '' );

        if ( 'auto' !== $quantity_mode ) {
            return new WP_Error(
                'app_missing_field',
                __( 'Only Auto Detect completion is available right now.', 'app-nexus-by_sohan' ),
                [ 'status' => 422 ]
            );
        }

        if ( ! in_array( $detail_mode, [ 'summary', 'sizes' ], true ) ) {
            return new WP_Error(
                'app_invalid_field',
                __( 'Please choose a valid completion view.', 'app-nexus-by_sohan' ),
                [ 'status' => 422 ]
            );
        }

        if ( ! trim( $note ) ) {
            return new WP_Error(
                'app_missing_field',
                __( 'A note is required to complete this order.', 'app-nexus-by_sohan' ),
                [ 'status' => 422 ]
            );
        }

        $order = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `" . Database::orders() . "` WHERE id = %d AND deleted_at IS NULL",
            $id
        ) );

        if ( ! $order ) {
            return new WP_Error( 'app_not_found', __( 'Order not found.', 'app-nexus-by_sohan' ), [ 'status' => 404 ] );
        }

        if ( 'completed' === $order->status ) {
            return new WP_Error(
                'app_invalid_status',
                __( 'This order is already completed.', 'app-nexus-by_sohan' ),
                [ 'status' => 409 ]
            );
        }

        $sizes = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM `" . Database::order_sizes() . "` WHERE order_id = %d ORDER BY sort_order ASC",
            $id
        ) );

        if ( empty( $sizes ) ) {
            return new WP_Error(
                'app_missing_field',
                __( 'At least one size row is required to complete an order.', 'app-nexus-by_sohan' ),
                [ 'status' => 422 ]
            );
        }

        $items           = [];
        $required_total   = 0;
        $actual_total     = 0;

        foreach ( $sizes as $size ) {
            $required_total += max( 0, (int) $size->required_qty );
        }

        if ( 'auto' === $quantity_mode ) {
            $detail_mode = 'sizes';
            $shipment_summary = $this->get_order_shipment_summary( $id, $sizes );
            $shipped_date = sanitize_text_field( $shipment_summary['shipped_date'] ?? '' );

            if ( ! $shipped_date ) {
                return new WP_Error(
                    'app_missing_field',
                    __( 'No shipment transaction date was found for this order.', 'app-nexus-by_sohan' ),
                    [ 'status' => 422 ]
                );
            }

            if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $shipped_date ) ) {
                return new WP_Error(
                    'app_invalid_date',
                    __( 'The detected shipped date is invalid.', 'app-nexus-by_sohan' ),
                    [ 'status' => 422 ]
                );
            }

            foreach ( $shipment_summary['items'] as $item ) {
                $actual_total += (int) $item['actual_qty'];
                $items[] = [
                    'order_size_id' => (int) $item['order_size_id'],
                    'size_label'    => sanitize_text_field( $item['size_label'] ),
                    'required_qty'  => (int) $item['required_qty'],
                    'actual_qty'    => (int) $item['actual_qty'],
                    'qty_diff'      => (int) $item['qty_diff'],
                ];
            }
        } elseif ( 'full' === $quantity_mode ) {
            $actual_total = $required_total;
        } elseif ( 'summary' === $detail_mode ) {
            $summary_actual = $request->get_param( 'summary_actual_qty' );
            $summary_diff   = $request->get_param( 'summary_diff_qty' );
            $has_actual     = null !== $summary_actual && '' !== $summary_actual;
            $has_diff       = null !== $summary_diff && '' !== $summary_diff;

            if ( ! $has_actual && ! $has_diff ) {
                return new WP_Error(
                    'app_missing_field',
                    __( 'Please enter the total quantity for completion.', 'app-nexus-by_sohan' ),
                    [ 'status' => 422 ]
                );
            }

            if ( $has_actual ) {
                $actual_total = (int) $summary_actual;

                if ( $actual_total < 0 ) {
                    return new WP_Error(
                        'app_invalid_field',
                        __( 'Quantities cannot be negative.', 'app-nexus-by_sohan' ),
                        [ 'status' => 422 ]
                    );
                }
            } else {
                $summary_diff = (int) $summary_diff;

                if ( $summary_diff < 0 ) {
                    return new WP_Error(
                        'app_invalid_field',
                        __( 'Quantities cannot be negative.', 'app-nexus-by_sohan' ),
                        [ 'status' => 422 ]
                    );
                }

                $actual_total = 'short' === $quantity_mode
                    ? max( 0, $required_total - $summary_diff )
                    : $required_total + $summary_diff;
            }

            if ( 'short' === $quantity_mode && $actual_total > $required_total ) {
                return new WP_Error(
                    'app_invalid_field',
                    __( 'Short quantity cannot be greater than the required quantity.', 'app-nexus-by_sohan' ),
                    [ 'status' => 422 ]
                );
            }

            if ( 'over' === $quantity_mode && $actual_total < $required_total ) {
                return new WP_Error(
                    'app_invalid_field',
                    __( 'Over quantity must be equal to or greater than the required quantity.', 'app-nexus-by_sohan' ),
                    [ 'status' => 422 ]
                );
            }
        } else {
            $items_payload = $request->get_param( 'items' ) ?: [];
            $items_map     = [];

            foreach ( $items_payload as $item ) {
                if ( empty( $item['order_size_id'] ) ) {
                    continue;
                }
                $items_map[ (int) $item['order_size_id'] ] = $item;
            }

            foreach ( $sizes as $size ) {
                $required_qty = max( 0, (int) $size->required_qty );
                $actual_qty   = $required_qty;

                if ( in_array( $quantity_mode, [ 'short', 'over' ], true ) ) {
                    if ( empty( $items_map[ (int) $size->id ] ) ) {
                        return new WP_Error(
                            'app_missing_field',
                            __( 'Please enter a quantity for every size.', 'app-nexus-by_sohan' ),
                            [ 'status' => 422 ]
                        );
                    }

                    $raw_actual = $items_map[ (int) $size->id ]['actual_qty'] ?? null;
                    if ( null === $raw_actual || '' === $raw_actual ) {
                        return new WP_Error(
                            'app_missing_field',
                            __( 'Please enter a quantity for every size.', 'app-nexus-by_sohan' ),
                            [ 'status' => 422 ]
                        );
                    }

                    $actual_qty = (int) $raw_actual;

                    if ( $actual_qty < 0 ) {
                        return new WP_Error(
                            'app_invalid_field',
                            __( 'Quantities cannot be negative.', 'app-nexus-by_sohan' ),
                            [ 'status' => 422 ]
                        );
                    }

                    if ( 'short' === $quantity_mode && $actual_qty > $required_qty ) {
                        return new WP_Error(
                            'app_invalid_field',
                            __( 'Short quantity cannot be greater than the required quantity.', 'app-nexus-by_sohan' ),
                            [ 'status' => 422 ]
                        );
                    }

                    if ( 'over' === $quantity_mode && $actual_qty < $required_qty ) {
                        return new WP_Error(
                            'app_invalid_field',
                            __( 'Over quantity must be equal to or greater than the required quantity.', 'app-nexus-by_sohan' ),
                            [ 'status' => 422 ]
                        );
                    }
                }

                $items[] = [
                    'order_size_id' => (int) $size->id,
                    'size_label'    => sanitize_text_field( $size->size_label ),
                    'required_qty'  => $required_qty,
                    'actual_qty'    => $actual_qty,
                    'qty_diff'      => $actual_qty - $required_qty,
                ];

                $actual_total += $actual_qty;
            }
        }

        $qty_diff_total = $actual_total - $required_total;

        $completion_table = Database::order_completions();
        $items_table      = Database::order_completion_items();
        $history_table     = Database::order_status_history();
        $now              = current_time( 'mysql' );
        $current_user     = get_current_user_id();

        $wpdb->query( 'START TRANSACTION' );

        $completion_inserted = $wpdb->insert(
            $completion_table,
            [
                'order_id'           => $id,
                'quantity_mode'      => $quantity_mode,
                'detail_mode'        => $detail_mode,
                'shipped_date'       => $shipped_date,
                'completion_note'    => $note,
                'required_qty_total' => $required_total,
                'actual_qty_total'   => $actual_total,
                'qty_diff_total'     => $qty_diff_total,
                'completed_by'       => $current_user,
                'completed_at'       => $now,
            ],
            [ '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s' ]
        );

        if ( false === $completion_inserted ) {
            $wpdb->query( 'ROLLBACK' );
            return new WP_Error( 'app_db_error', __( 'Could not save order completion.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
        }

        $completion_id = (int) $wpdb->insert_id;

        foreach ( $items as $item ) {
            $ok = $wpdb->insert(
                $items_table,
                [
                    'completion_id' => $completion_id,
                    'order_size_id' => $item['order_size_id'],
                    'size_label'    => $item['size_label'],
                    'required_qty'  => $item['required_qty'],
                    'actual_qty'    => $item['actual_qty'],
                    'qty_diff'      => $item['qty_diff'],
                ],
                [ '%d', '%d', '%s', '%d', '%d', '%d' ]
            );

            if ( false === $ok ) {
                $wpdb->query( 'ROLLBACK' );
                return new WP_Error( 'app_db_error', __( 'Could not save order completion items.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
            }
        }

        $updated = $wpdb->update(
            Database::orders(),
            [
                'status'     => 'completed',
                'updated_by' => $current_user,
            ],
            [ 'id' => $id ],
            [ '%s', '%d' ],
            [ '%d' ]
        );

        if ( false === $updated ) {
            $wpdb->query( 'ROLLBACK' );
            return new WP_Error( 'app_db_error', __( 'Could not update order status.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
        }

        $history_ok = $wpdb->insert(
            $history_table,
            [
                'order_id'    => $id,
                'status'      => 'completed',
                'note'        => $note,
                'changed_by'  => $current_user,
                'changed_at'  => $now,
            ],
            [ '%d', '%s', '%s', '%d', '%s' ]
        );

        if ( false === $history_ok ) {
            $wpdb->query( 'ROLLBACK' );
            return new WP_Error( 'app_db_error', __( 'Could not record order history.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
        }

        $wpdb->query( 'COMMIT' );

        Logger::log(
            Logger::ACTION_UPDATE,
            Logger::TYPE_ORDER,
            $id,
            [ 'status' => $order->status ],
            [
                'status'         => 'completed',
                'quantity_mode'  => $quantity_mode,
                'detail_mode'    => $detail_mode,
                'shipped_date'   => $shipped_date,
                'completed_at'   => $now,
                'total_actual'   => $actual_total,
                'total_diff'     => $qty_diff_total,
            ]
        );

        $request->set_url_params( [ 'id' => $id ] );

        return $this->get_item( $request );
    }

    private function get_order_completion( int $order_id ): ?object {
        global $wpdb;

        $completion = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `" . Database::order_completions() . "` WHERE order_id = %d",
            $order_id
        ) );

        if ( ! $completion ) {
            return null;
        }

        $completion->items = $wpdb->get_results( $wpdb->prepare(
            "SELECT
                i.*,
                (i.actual_qty - i.required_qty) AS qty_diff
             FROM `" . Database::order_completion_items() . "` i
             WHERE i.completion_id = %d
             ORDER BY i.id ASC",
            $completion->id
        ) );

        if ( empty( $completion->required_qty_total ) && ! empty( $completion->items ) ) {
            $completion->required_qty_total = array_sum( array_map( static fn( $item ) => (int) $item->required_qty, $completion->items ) );
        }

        if ( empty( $completion->actual_qty_total ) && ! empty( $completion->items ) ) {
            $completion->actual_qty_total = array_sum( array_map( static fn( $item ) => (int) $item->actual_qty, $completion->items ) );
        }

        if ( ! isset( $completion->qty_diff_total ) || '' === $completion->qty_diff_total ) {
            $completion->qty_diff_total = (int) $completion->actual_qty_total - (int) $completion->required_qty_total;
        }

        return $completion;
    }

    private function get_order_shipment_summary( int $order_id, array $sizes ): array {
        global $wpdb;

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT
                ti.order_size_id,
                ti.size_label,
                SUM(ti.quantity) AS shipped_qty,
                MAX(DATE(COALESCE(tx.confirmed_at, tx.created_at))) AS shipped_date
             FROM `" . Database::transactions() . "` tx
             INNER JOIN `" . Database::transaction_items() . "` ti
                ON ti.transaction_id = tx.id
             WHERE tx.order_id = %d
               AND tx.tx_type = %s
               AND tx.send_outside_purpose = %s
               AND tx.status IN ('pending','confirmed','locked')
               AND tx.deleted_at IS NULL
             GROUP BY ti.order_size_id, ti.size_label",
            $order_id,
            'send_outside_factory',
            'shipment'
        ) );

        $shipped_by_size = [];
        $shipped_by_label = [];
        $shipped_date = '';
        foreach ( $rows as $row ) {
            $qty = (int) round( (float) $row->shipped_qty );
            $order_size_id = (int) $row->order_size_id;
            $size_label = sanitize_text_field( $row->size_label ?? '' );
            $row_shipped_date = sanitize_text_field( $row->shipped_date ?? '' );

            if ( $row_shipped_date && $row_shipped_date > $shipped_date ) {
                $shipped_date = $row_shipped_date;
            }

            if ( $order_size_id > 0 ) {
                $shipped_by_size[ $order_size_id ] = ( $shipped_by_size[ $order_size_id ] ?? 0 ) + $qty;
            }

            if ( '' !== $size_label ) {
                $label_key = strtolower( trim( $size_label ) );
                $shipped_by_label[ $label_key ] = ( $shipped_by_label[ $label_key ] ?? 0 ) + $qty;
            }
        }

        $items          = [];
        $required_total = 0;
        $actual_total   = 0;

        foreach ( $sizes as $size ) {
            $required_qty = max( 0, (int) $size->required_qty );
            $label_key    = strtolower( trim( (string) $size->size_label ) );
            $actual_qty   = $shipped_by_size[ (int) $size->id ] ?? ( $shipped_by_label[ $label_key ] ?? 0 );

            $required_total += $required_qty;
            $actual_total   += $actual_qty;

            $items[] = [
                'order_size_id' => (int) $size->id,
                'size_label'    => sanitize_text_field( $size->size_label ),
                'required_qty'  => $required_qty,
                'actual_qty'    => $actual_qty,
                'qty_diff'      => $actual_qty - $required_qty,
            ];
        }

        return [
            'required_qty_total' => $required_total,
            'actual_qty_total'   => $actual_total,
            'qty_diff_total'     => $actual_total - $required_total,
            'shipped_date'        => $shipped_date,
            'items'              => $items,
        ];
    }

    private function sync_order_sizes( int $order_id, array $sizes ): void {
        global $wpdb;

        $existing_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM `" . Database::order_sizes() . "` WHERE order_id = %d",
            $order_id
        ) );

        $existing_by_id = [];
        $existing_by_label = [];

        foreach ( $existing_rows ?: [] as $row ) {
            $existing_by_id[ (int) $row->id ] = $row;
            $existing_by_label[ strtolower( trim( (string) $row->size_label ) ) ] = $row;
        }

        $kept_ids = [];

        foreach ( $sizes as $idx => $size ) {
            $size_id = (int) ( $size['id'] ?? 0 );
            $size_label = sanitize_text_field( $size['size_label'] ?? '' );

            if ( '' === $size_label ) {
                continue;
            }

            $data = [
                'order_id'     => $order_id,
                'size_label'   => $size_label,
                'required_qty' => (int) ( $size['required_qty'] ?? 0 ),
                'sort_order'   => $idx,
            ];
            $format = [ '%d', '%s', '%d', '%d' ];

            $row = $existing_by_id[ $size_id ] ?? null;

            if ( ! $row ) {
                $row = $existing_by_label[ strtolower( trim( $size_label ) ) ] ?? null;
            }

            if ( $row ) {
                $wpdb->update(
                    Database::order_sizes(),
                    $data,
                    [ 'id' => (int) $row->id, 'order_id' => $order_id ],
                    $format,
                    [ '%d', '%d' ]
                );
                $kept_ids[] = (int) $row->id;
                continue;
            }

            $wpdb->insert( Database::order_sizes(), $data, $format );
            $kept_ids[] = (int) $wpdb->insert_id;
        }

        foreach ( $existing_rows ?: [] as $row ) {
            $row_id = (int) $row->id;

            if ( in_array( $row_id, $kept_ids, true ) ) {
                continue;
            }

            if ( $this->order_size_has_transactions( $row_id ) ) {
                $wpdb->update(
                    Database::order_sizes(),
                    [ 'sort_order' => 9999 ],
                    [ 'id' => $row_id, 'order_id' => $order_id ],
                    [ '%d' ],
                    [ '%d', '%d' ]
                );
                continue;
            }

            $wpdb->delete(
                Database::order_sizes(),
                [ 'id' => $row_id, 'order_id' => $order_id ],
                [ '%d', '%d' ]
            );
        }
    }

    private function sync_order_accessories( int $order_id, array $accessories ): void {
        global $wpdb;

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM `" . Database::order_accessories() . "` WHERE order_id = %d",
            $order_id
        ) );

        $existing_by_id = [];
        foreach ( $rows as $row ) {
            $existing_by_id[ (int) $row->id ] = $row;
        }

        $seen_ids = [];

        foreach ( $accessories as $idx => $accessory ) {
            $row_id = isset( $accessory['id'] ) ? (int) $accessory['id'] : 0;
            $data = [
                'accessory_name' => sanitize_text_field( $accessory['accessory_name'] ?? '' ),
                'required_qty'   => (int) ( $accessory['required_qty'] ?? 0 ),
                'deadline_date'  => sanitize_text_field( $accessory['deadline_date'] ?? '' ) ?: null,
                'sort_order'     => $idx,
            ];
            $format = [ '%s', '%d', '%s', '%d' ];

            if ( $row_id && isset( $existing_by_id[ $row_id ] ) ) {
                $seen_ids[] = $row_id;
                $wpdb->update(
                    Database::order_accessories(),
                    $data,
                    [ 'id' => $row_id, 'order_id' => $order_id ],
                    $format,
                    [ '%d', '%d' ]
                );
                continue;
            }

            $wpdb->insert(
                Database::order_accessories(),
                array_merge( [ 'order_id' => $order_id ], $data ),
                array_merge( [ '%d' ], $format )
            );
        }

        foreach ( $existing_by_id as $row_id => $row ) {
            if ( in_array( $row_id, $seen_ids, true ) ) {
                continue;
            }

            $wpdb->delete(
                Database::order_accessories(),
                [ 'id' => $row_id, 'order_id' => $order_id ],
                [ '%d', '%d' ]
            );
        }
    }

    private function order_size_has_transactions( int $order_size_id ): bool {
        global $wpdb;

        return (bool) $wpdb->get_var( $wpdb->prepare(
            "SELECT 1 FROM `" . Database::transaction_items() . "` WHERE order_size_id = %d LIMIT 1",
            $order_size_id
        ) );
    }

    private function order_audit_snapshot( int $order_id ): array {
        global $wpdb;

        $order = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `" . Database::orders() . "` WHERE id = %d",
            $order_id
        ) );

        if ( ! $order ) {
            return [];
        }

        return [
            'order_number'         => $order->order_number ?? '',
            'reference_number'     => $order->reference_number ?? '',
            'buyer_name'           => $order->buyer_name ?? '',
            'status'               => $order->status ?? '',
            'required_fabric_qty'  => isset( $order->required_fabric_qty ) ? (float) $order->required_fabric_qty : 0.0,
            'required_yarn_qty'    => isset( $order->required_yarn_qty ) ? (float) $order->required_yarn_qty : 0.0,
            'cutting_extra_pct'    => isset( $order->cutting_extra_pct ) ? (float) $order->cutting_extra_pct : 0.0,
            'shipment_deadline'    => $order->shipment_deadline ?? '',
            'pp_sample_status'     => $order->pp_sample_status ?? '',
            'pp_sample_sent_date'  => $order->pp_sample_sent_date ?? '',
            'pp_sample_ok_date'    => $order->pp_sample_ok_date ?? '',
            'pp_sample_note'       => $order->pp_sample_note ?? '',
            'shipping_sample_status'     => $order->shipping_sample_status ?? '',
            'shipping_sample_sent_date'  => $order->shipping_sample_sent_date ?? '',
            'shipping_sample_ok_date'    => $order->shipping_sample_ok_date ?? '',
            'shipping_sample_note'       => $order->shipping_sample_note ?? '',
            'inspection_report_status'     => $order->inspection_report_status ?? '',
            'inspection_report_sent_date'  => $order->inspection_report_sent_date ?? '',
            'inspection_report_ok_date'    => $order->inspection_report_ok_date ?? '',
            'inspection_report_file'       => $order->inspection_report_file ?? '',
            'inspection_report_note'       => $order->inspection_report_note ?? '',
            'shipped_date'         => $order->shipped_date ?? '',
            'completion_mode'      => $order->completion_mode ?? '',
            'completion_status'    => $order->completion_status ?? '',
            'completion_notes'     => $order->completion_notes ?? '',
            'notes'                => $order->notes ?? '',
            'sizes'                => $this->order_sizes_audit_snapshot( $order_id ),
            'accessories'          => $this->order_accessories_audit_snapshot( $order_id ),
            'department_deadlines' => $this->order_deadlines_audit_snapshot( $order_id ),
            'outside_purpose_deadlines' => $this->order_outside_purpose_deadlines_audit_snapshot( $order_id ),
        ];
    }

    private function order_sizes_audit_snapshot( int $order_id ): array {
        global $wpdb;

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT size_label, required_qty, sort_order
             FROM `" . Database::order_sizes() . "`
             WHERE order_id = %d
             ORDER BY sort_order ASC, id ASC",
            $order_id
        ) );

        return array_map(
            static function ( $row ): array {
                return [
                    'size_label'   => (string) ( $row->size_label ?? '' ),
                    'required_qty' => isset( $row->required_qty ) ? (int) $row->required_qty : 0,
                ];
            },
            $rows ?: []
        );
    }

    private function order_deadlines_audit_snapshot( int $order_id ): array {
        global $wpdb;

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT d.department_id, dept.name AS department_name, d.deadline_date, d.extra_pct
             FROM `" . Database::order_department_deadlines() . "` d
             LEFT JOIN `" . Database::departments() . "` dept
               ON dept.id = d.department_id
             WHERE d.order_id = %d
             ORDER BY dept.workflow_order ASC, d.department_id ASC",
            $order_id
        ) );

        return array_map(
            static function ( $row ): array {
                return [
                    'department_id'   => isset( $row->department_id ) ? (int) $row->department_id : 0,
                    'department_name' => (string) ( $row->department_name ?? '' ),
                    'deadline_date'   => $row->deadline_date ?? '',
                    'extra_pct'       => isset( $row->extra_pct ) ? (float) $row->extra_pct : 0.0,
                ];
            },
            $rows ?: []
        );
    }

    private function get_order_outside_purpose_deadlines( int $order_id ): array {
        global $wpdb;

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT purpose, deadline_date
             FROM `" . Database::order_outside_purpose_deadlines() . "`
             WHERE order_id = %d",
            $order_id
        ) );
        $deadlines = [];
        $outside_purposes = $this->outside_purpose_options( false );

        foreach ( $rows ?: [] as $row ) {
            $purpose = sanitize_key( $row->purpose ?? '' );

            if ( ! isset( $outside_purposes[ $purpose ] ) ) {
                continue;
            }

            $deadlines[ $purpose ] = [
                'purpose' => $purpose,
                'purpose_label' => $outside_purposes[ $purpose ],
                'deadline_date' => $row->deadline_date ?? '',
            ];
        }

        return array_values( $deadlines );
    }

    private function sync_order_outside_purpose_deadlines( int $order_id, array $deadlines ): void {
        global $wpdb;

        $wpdb->delete(
            Database::order_outside_purpose_deadlines(),
            [ 'order_id' => $order_id ],
            [ '%d' ]
        );

        $seen_purposes = [];
        $outside_purposes = $this->outside_purpose_options();

        foreach ( $deadlines as $row ) {
            $purpose = sanitize_key( $row['purpose'] ?? '' );

            if ( ! isset( $outside_purposes[ $purpose ] ) || isset( $seen_purposes[ $purpose ] ) ) {
                continue;
            }
            $seen_purposes[ $purpose ] = true;

            $wpdb->insert(
                Database::order_outside_purpose_deadlines(),
                [
                    'order_id' => $order_id,
                    'purpose' => $purpose,
                    'deadline_date' => sanitize_text_field( $row['deadline_date'] ?? '' ) ?: null,
                ],
                [ '%d', '%s', '%s' ]
            );
        }
    }

    private function order_outside_purpose_deadlines_audit_snapshot( int $order_id ): array {
        return $this->get_order_outside_purpose_deadlines( $order_id );
    }

    private function outside_purpose_options( bool $active_only = true ): array {
        $options = [];
        $rows = $active_only
            ? REST_Outside_Purposes_Controller::active()
            : REST_Outside_Purposes_Controller::all();

        foreach ( $rows as $row ) {
            $slug = sanitize_key( (string) ( $row->slug ?? '' ) );

            if ( '' !== $slug && 'shipment' !== $slug ) {
                $options[ $slug ] = sanitize_text_field( (string) ( $row->name ?? $slug ) );
            }
        }

        return $options;
    }

    private function order_accessories_audit_snapshot( int $order_id ): array {
        global $wpdb;

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT accessory_name, required_qty, stock, deadline_date, sort_order
             FROM `" . Database::order_accessories() . "`
             WHERE order_id = %d
             ORDER BY sort_order ASC, id ASC",
            $order_id
        ) );

        return array_map(
            static function ( $row ): array {
                return [
                    'accessory_name' => (string) ( $row->accessory_name ?? '' ),
                    'required_qty'   => isset( $row->required_qty ) ? (int) $row->required_qty : 0,
                    'stock'          => isset( $row->stock ) ? (int) $row->stock : 0,
                    'deadline_date'  => $row->deadline_date ?? '',
                ];
            },
            $rows ?: []
        );
    }

    private function normalize_sample_status( mixed $value, string $label ): string|WP_Error {
        $status = sanitize_text_field( (string) ( $value ?? '' ) );

        if ( '' === $status ) {
            return 'Not sent';
        }

        if ( ! in_array( $status, [ 'Not sent', 'Sent', 'OK' ], true ) ) {
            return new WP_Error(
                'app_invalid_field',
                sprintf(
                    /* translators: 1: field label, 2: allowed values */
                    __( '%1$s must be one of: %2$s.', 'app-nexus-by_sohan' ),
                    $label,
                    'Not sent, Sent, OK'
                ),
                [ 'status' => 422 ]
            );
        }

        return $status;
    }

    private function apply_technical_status_date( array &$data, array &$formats, object $existing, string $prefix, string $status, string $now ): void {
        $status_field = $prefix . '_status';

        if ( $status === (string) ( $existing->{$status_field} ?? '' ) ) {
            return;
        }

        if ( 'Sent' === $status ) {
            $data[ $prefix . '_sent_date' ] = $now;
            $formats[] = '%s';
        }

        if ( 'OK' === $status ) {
            $data[ $prefix . '_ok_date' ] = $now;
            $formats[] = '%s';
        }
    }

    private function validate_technical_status_sequence( string $old_status, string $new_status, string $label, bool $can_free_status_change ): true|WP_Error {
        if ( $can_free_status_change || $old_status === $new_status ) {
            return true;
        }

        $allowed_next = [
            'Not sent' => 'Sent',
            'Sent'     => 'OK',
            'OK'       => 'OK',
        ];

        if ( ( $allowed_next[ $old_status ] ?? '' ) === $new_status ) {
            return true;
        }

        return new WP_Error(
            'app_invalid_status_sequence',
            sprintf(
                /* translators: 1: field label */
                __( '%1$s can only move in sequence: Not sent to Sent to OK.', 'app-nexus-by_sohan' ),
                $label
            ),
            [ 'status' => 422 ]
        );
    }

    private function handle_inspection_report_upload( WP_REST_Request $request ): string|WP_Error {
        $files = $request->get_file_params();

        if ( empty( $files['inspection_report_file'] ) || empty( $files['inspection_report_file']['tmp_name'] ) ) {
            return '';
        }

        if ( ! function_exists( 'wp_handle_upload' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        $uploaded = wp_handle_upload(
            $files['inspection_report_file'],
            [
                'test_form' => false,
                'mimes'     => [
                    'jpg|jpeg|jpe' => 'image/jpeg',
                    'png'          => 'image/png',
                    'gif'          => 'image/gif',
                    'webp'         => 'image/webp',
                    'pdf'          => 'application/pdf',
                ],
            ]
        );

        if ( isset( $uploaded['error'] ) ) {
            return new WP_Error( 'app_upload_error', $uploaded['error'], [ 'status' => 422 ] );
        }

        return esc_url_raw( $uploaded['url'] ?? '' );
    }

    private function normalize_technical_accessories_payload( mixed $payload, mixed $new_stock_by_id = null, bool $allow_negative = false ): array|WP_Error {
        if ( is_array( $new_stock_by_id ) && $new_stock_by_id ) {
            $accessories = [];

            foreach ( $new_stock_by_id as $id => $new_stock ) {
                $new_stock = (int) $new_stock;

                if ( ! $allow_negative && $new_stock < 0 ) {
                    return new WP_Error( 'app_negative_stock_forbidden', __( 'You do not have access to enter minus stock values.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
                }

                $accessories[] = [
                    'id'        => (int) $id,
                    'new_stock' => $new_stock,
                ];
            }

            return $accessories;
        }

        if ( null === $payload || '' === $payload ) {
            return [];
        }

        if ( is_string( $payload ) ) {
            $decoded = json_decode( wp_unslash( $payload ), true );

            if ( ! is_array( $decoded ) ) {
                return new WP_Error( 'app_invalid_field', __( 'Accessories payload is invalid.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
            }

            $payload = $decoded;
        }

        if ( ! is_array( $payload ) ) {
            return new WP_Error( 'app_invalid_field', __( 'Accessories payload is invalid.', 'app-nexus-by_sohan' ), [ 'status' => 422 ] );
        }

        $accessories = array_map(
            static function ( $row ) use ( $allow_negative ): array|WP_Error {
                $new_stock = (int) ( $row['new_stock'] ?? $row['stocked_qty'] ?? 0 );

                if ( ! $allow_negative && $new_stock < 0 ) {
                    return new WP_Error( 'app_negative_stock_forbidden', __( 'You do not have access to enter minus stock values.', 'app-nexus-by_sohan' ), [ 'status' => 403 ] );
                }

                return [
                    'id'        => (int) ( $row['id'] ?? 0 ),
                    'new_stock' => $new_stock,
                ];
            },
            $payload
        );

        foreach ( $accessories as $accessory ) {
            if ( is_wp_error( $accessory ) ) {
                return $accessory;
            }
        }

        return $accessories;
    }

    private function update_technical_accessories( int $order_id, array $accessories ): bool|WP_Error {
        global $wpdb;

        $negative_stock_alerts = [];
        $edited_at = current_time( 'mysql' );

        foreach ( $accessories as $accessory ) {
            $row_id = (int) ( $accessory['id'] ?? 0 );

            if ( ! $row_id ) {
                continue;
            }

            $accessory_row = $wpdb->get_row( $wpdb->prepare(
                "SELECT
                    a.id,
                    a.accessory_name,
                    a.required_qty,
                    a.stock,
                    a.deadline_date,
                    o.order_number,
                    o.reference_number,
                    o.buyer_name
                FROM `" . Database::order_accessories() . "` a
                INNER JOIN `" . Database::orders() . "` o ON o.id = a.order_id
                WHERE a.id = %d
                AND a.order_id = %d",
                $row_id,
                $order_id
            ) );

            if ( ! $accessory_row ) {
                continue;
            }

            $current_stock = (int) $accessory_row->stock;
            $new_stock = (int) ( $accessory['new_stock'] ?? 0 );
            $updated_stock = max( 0, $current_stock + $new_stock );

            $updated = $wpdb->update(
                Database::order_accessories(),
                [
                    'stock' => $updated_stock,
                ],
                [
                    'id'       => $row_id,
                    'order_id' => $order_id,
                ],
                [ '%d' ],
                [ '%d', '%d' ]
            );

            if ( false === $updated ) {
                return new WP_Error( 'app_db_error', __( 'Could not save accessory stock quantities.', 'app-nexus-by_sohan' ), [ 'status' => 500 ] );
            }

            if ( $new_stock < 0 ) {
                $negative_stock_alerts[] = [
                    'order_id'         => $order_id,
                    'order_number'     => (string) $accessory_row->order_number,
                    'reference_number' => (string) ( $accessory_row->reference_number ?? '' ),
                    'buyer_name'       => (string) ( $accessory_row->buyer_name ?? '' ),
                    'accessory_id'     => $row_id,
                    'accessory_name'   => (string) ( $accessory_row->accessory_name ?? '' ),
                    'required_qty'     => (int) ( $accessory_row->required_qty ?? 0 ),
                    'deadline_date'    => (string) ( $accessory_row->deadline_date ?? '' ),
                    'old_stock'        => $current_stock,
                    'minus_amount'     => abs( $new_stock ),
                    'new_stock'        => $updated_stock,
                    'user_id'          => get_current_user_id(),
                    'edited_at'        => $edited_at,
                ];
            }
        }

        if ( ! empty( $negative_stock_alerts ) ) {
            Accessory_Negative_Stock_Email_Notifications::send( [
                'order_id'         => $order_id,
                'order_number'     => (string) ( $negative_stock_alerts[0]['order_number'] ?? '#' . $order_id ),
                'reference_number' => (string) ( $negative_stock_alerts[0]['reference_number'] ?? '' ),
                'buyer_name'       => (string) ( $negative_stock_alerts[0]['buyer_name'] ?? '' ),
                'user_id'          => get_current_user_id(),
                'edited_at'        => $edited_at,
                'accessories'      => $negative_stock_alerts,
            ] );
        }

        return true;
    }

    private function collection_params(): array {
        return [
            'page'     => [ 'type' => 'integer', 'default' => 1,    'minimum' => 1    ],
            'per_page' => [ 'type' => 'integer', 'default' => 20,   'minimum' => 1, 'maximum' => 100 ],
            'status'   => [ 'type' => 'string',  'default' => '',   'enum' => [ '', 'active', 'completed', 'cancelled', 'on_hold', 'voided' ] ],
            'search'   => [ 'type' => 'string',  'default' => '',   'sanitize_callback' => 'sanitize_text_field' ],
        ];
    }

    private function item_schema(): array {
        return [
            'order_number'        => [ 'type' => 'string', 'required' => true,  'sanitize_callback' => 'sanitize_text_field' ],
            'reference_number'    => [ 'type' => 'string', 'required' => false, 'sanitize_callback' => 'sanitize_text_field' ],
            'buyer_name'          => [ 'type' => 'string', 'required' => false, 'sanitize_callback' => 'sanitize_text_field' ],
            'required_yarn_qty'   => [ 'type' => 'number', 'required' => false  ],
            'required_fabric_qty' => [ 'type' => 'number', 'required' => false  ],
            'cutting_extra_pct'   => [ 'type' => 'number', 'required' => false  ],
            'shipment_deadline'   => [ 'type' => 'string', 'required' => false, 'format' => 'date' ],
            'pp_sample_status'    => [ 'type' => 'string', 'required' => false, 'enum' => [ 'Not sent', 'Sent', 'OK' ] ],
            'pp_sample_sent_date' => [ 'type' => 'string', 'required' => false ],
            'pp_sample_ok_date'   => [ 'type' => 'string', 'required' => false ],
            'pp_sample_note'      => [ 'type' => 'string', 'required' => false  ],
            'shipping_sample_status'    => [ 'type' => 'string', 'required' => false, 'enum' => [ 'Not sent', 'Sent', 'OK' ] ],
            'shipping_sample_sent_date' => [ 'type' => 'string', 'required' => false ],
            'shipping_sample_ok_date'   => [ 'type' => 'string', 'required' => false ],
            'shipping_sample_note'      => [ 'type' => 'string', 'required' => false  ],
            'inspection_report_status'    => [ 'type' => 'string', 'required' => false, 'enum' => [ 'Not sent', 'Sent', 'OK' ] ],
            'inspection_report_sent_date' => [ 'type' => 'string', 'required' => false ],
            'inspection_report_ok_date'   => [ 'type' => 'string', 'required' => false ],
            'inspection_report_file'      => [ 'type' => 'string', 'required' => false  ],
            'inspection_report_note'      => [ 'type' => 'string', 'required' => false  ],
            'notes'               => [ 'type' => 'string', 'required' => false  ],
            'status'              => [ 'type' => 'string', 'required' => false  ],
            'sizes'               => [ 'type' => 'array',  'required' => false  ],
            'accessories'         => [ 'type' => 'array',  'required' => false  ],
            'department_deadlines' => [ 'type' => 'array', 'required' => false ],
            'outside_purpose_deadlines' => [ 'type' => 'array', 'required' => false ],
        ];
    }
}
