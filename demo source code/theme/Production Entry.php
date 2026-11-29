<?php
/**
 * Template Name: App Production Entry
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'app_nexus_receive_compatibility_balances' ) ) {
    function app_nexus_receive_compatibility_balances( wpdb $wpdb, int $order_id, string $purpose, string $organization, string $entry_mode ): array {
        $purpose = sanitize_key( $purpose );
        $organization = sanitize_text_field( $organization );
        $entry_mode = 'kg' === $entry_mode ? 'kg' : 'size';

        if ( ! $order_id || '' === $purpose ) {
            return [
                'kg'                => 0.0,
                'sizes'             => [],
                'kg_process_loss'   => 0.0,
                'kg_process_gain'   => 0.0,
                'kg_received_qty'   => 0.0,
                'size_process_loss' => [],
                'size_process_gain' => [],
                'size_received_qty' => [],
            ];
        }

        if ( 'kg' === $entry_mode ) {
            $sent_qty = (float) $wpdb->get_var( $wpdb->prepare(
                "
                SELECT COALESCE(SUM(ti.quantity),0)
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id
                WHERE tx.order_id = %d
                AND tx.entry_mode = 'kg'
                AND tx.tx_type = 'send_outside_factory'
                AND tx.send_outside_purpose = %s
                AND tx.external_organization_name IS NOT NULL
                AND tx.external_organization_name <> ''
                AND ( %s = '' OR tx.external_organization_name = %s )
                AND tx.status IN ('confirmed','locked')
                ",
                $order_id,
                $purpose,
                $organization,
                $organization
            ) );

            $received = $wpdb->get_row( $wpdb->prepare(
                "
                SELECT
                    COALESCE(SUM(ti.quantity + ti.process_loss),0) AS received_qty,
                    COALESCE(SUM(ti.quantity + ti.process_gain),0) AS entry_received_qty,
                    COALESCE(SUM(ti.process_loss),0) AS process_loss,
                    COALESCE(SUM(ti.process_gain),0) AS process_gain
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id
                WHERE tx.order_id = %d
                AND tx.entry_mode = 'kg'
                AND tx.tx_type = 'manual_receive'
                AND tx.send_outside_purpose = %s
                AND tx.external_organization_name IS NOT NULL
                AND tx.external_organization_name <> ''
                AND ( %s = '' OR tx.external_organization_name = %s )
                AND tx.status IN ('confirmed','locked')
                ",
                $order_id,
                $purpose,
                $organization,
                $organization
            ) );

            return [
                'kg'                => max( 0.0, $sent_qty - (float) ( $received->received_qty ?? 0 ) ),
                'sizes'             => [],
                'kg_process_loss'   => (float) ( $received->process_loss ?? 0 ),
                'kg_process_gain'   => (float) ( $received->process_gain ?? 0 ),
                'kg_received_qty'   => (float) ( $received->entry_received_qty ?? 0 ),
                'size_process_loss' => [],
                'size_process_gain' => [],
                'size_received_qty' => [],
            ];
        }

        $rows = $wpdb->get_results( $wpdb->prepare(
            "
            SELECT
                s.id AS order_size_id,
                COALESCE(sent.sent_qty,0) - COALESCE(received.received_qty,0) AS remaining_qty,
                COALESCE(received.entry_received_qty,0) AS entry_received_qty,
                COALESCE(received.process_loss,0) AS process_loss,
                COALESCE(received.process_gain,0) AS process_gain
            FROM {$wpdb->prefix}app_order_sizes s
            LEFT JOIN (
                SELECT
                    COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                    SUM(ti.quantity) AS sent_qty
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id
                LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                    ON size_match.order_id = tx.order_id
                    AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))
                WHERE tx.order_id = %d
                AND tx.entry_mode = 'size'
                AND tx.tx_type = 'send_outside_factory'
                AND tx.send_outside_purpose = %s
                AND tx.external_organization_name IS NOT NULL
                AND tx.external_organization_name <> ''
                AND ( %s = '' OR tx.external_organization_name = %s )
                AND tx.status IN ('confirmed','locked')
                GROUP BY COALESCE(size_match.id, ti.order_size_id)
            ) sent ON sent.order_size_id = s.id
            LEFT JOIN (
                SELECT
                    COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                    SUM(ti.quantity + ti.process_loss) AS received_qty,
                    SUM(ti.quantity + ti.process_gain) AS entry_received_qty,
                    SUM(ti.process_loss) AS process_loss,
                    SUM(ti.process_gain) AS process_gain
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id
                LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                    ON size_match.order_id = tx.order_id
                    AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))
                WHERE tx.order_id = %d
                AND tx.entry_mode = 'size'
                AND tx.tx_type = 'manual_receive'
                AND tx.send_outside_purpose = %s
                AND tx.external_organization_name IS NOT NULL
                AND tx.external_organization_name <> ''
                AND ( %s = '' OR tx.external_organization_name = %s )
                AND tx.status IN ('confirmed','locked')
                GROUP BY COALESCE(size_match.id, ti.order_size_id)
            ) received ON received.order_size_id = s.id
            WHERE s.order_id = %d
            ",
            $order_id,
            $purpose,
            $organization,
            $organization,
            $order_id,
            $purpose,
            $organization,
            $organization,
            $order_id
        ) );

        $sizes = [];
        $size_process_loss = [];
        $size_process_gain = [];
        $size_received_qty = [];

        foreach ( $rows ?: [] as $row ) {
            $size_id = (int) $row->order_size_id;
            $sizes[ $size_id ] = max( 0, (int) floor( (float) $row->remaining_qty ) );
            $size_process_loss[ $size_id ] = (int) $row->process_loss;
            $size_process_gain[ $size_id ] = (int) $row->process_gain;
            $size_received_qty[ $size_id ] = (int) $row->entry_received_qty;
        }

        return [
            'kg'                => 0.0,
            'sizes'             => $sizes,
            'kg_process_loss'   => 0.0,
            'kg_process_gain'   => 0.0,
            'kg_received_qty'   => 0.0,
            'size_process_loss' => $size_process_loss,
            'size_process_gain' => $size_process_gain,
            'size_received_qty' => $size_received_qty,
        ];
    }
}

if ( ! function_exists( 'app_nexus_receive_compatibility_organizations' ) ) {
    function app_nexus_receive_compatibility_organizations( wpdb $wpdb, int $order_id, string $purpose, string $entry_mode ): array {
        $purpose = sanitize_key( $purpose );
        $entry_mode = 'kg' === $entry_mode ? 'kg' : 'size';

        if ( ! $order_id || '' === $purpose ) {
            return [];
        }

        $rows = $wpdb->get_results( $wpdb->prepare(
            "
            SELECT
                sent.external_organization_name,
                sent.sent_qty - COALESCE(received.received_qty,0) AS remaining_qty
            FROM (
                SELECT tx.external_organization_name, SUM(ti.quantity) AS sent_qty
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id
                WHERE tx.order_id = %d
                AND tx.entry_mode = %s
                AND tx.tx_type = 'send_outside_factory'
                AND tx.send_outside_purpose = %s
                AND tx.external_organization_name IS NOT NULL
                AND tx.external_organization_name <> ''
                AND tx.status IN ('confirmed','locked')
                GROUP BY tx.external_organization_name
            ) sent
            LEFT JOIN (
                SELECT tx.external_organization_name, SUM(ti.quantity + ti.process_loss) AS received_qty
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id
                WHERE tx.order_id = %d
                AND tx.entry_mode = %s
                AND tx.tx_type = 'manual_receive'
                AND tx.send_outside_purpose = %s
                AND tx.external_organization_name IS NOT NULL
                AND tx.external_organization_name <> ''
                AND tx.status IN ('confirmed','locked')
                GROUP BY tx.external_organization_name
            ) received
                ON received.external_organization_name = sent.external_organization_name
            HAVING remaining_qty > 0
            ORDER BY sent.external_organization_name ASC
            ",
            $order_id,
            $entry_mode,
            $purpose,
            $order_id,
            $entry_mode,
            $purpose
        ) );

        return array_map(
            static fn( $row ) => sanitize_text_field( (string) $row->external_organization_name ),
            $rows ?: []
        );
    }
}

if ( ! function_exists( 'app_nexus_pre_outside_sent_balances' ) ) {
    function app_nexus_pre_outside_sent_balances( wpdb $wpdb, int $order_id, int $department_id, ?array $pre_purposes = null ): array {
        if ( $order_id <= 0 || $department_id <= 0 ) {
            return [
                'kg'    => 0.0,
                'sizes' => [],
            ];
        }

        $pre_purposes = null === $pre_purposes
            ? null
            : array_values( array_filter( array_map( 'sanitize_key', $pre_purposes ) ) );
        $purpose_sql = "AND COALESCE(tx.send_outside_purpose, '') <> 'shipment'";
        $purpose_params = [];

        if ( [] === $pre_purposes ) {
            $purpose_sql = 'AND 0 = 1';
        } elseif ( null !== $pre_purposes ) {
            $purpose_placeholders = implode( ',', array_fill( 0, count( $pre_purposes ), '%s' ) );
            $purpose_sql = "AND tx.send_outside_purpose IN ({$purpose_placeholders})";
            $purpose_params = $pre_purposes;
        }

        $kg = (float) $wpdb->get_var( $wpdb->prepare(
            "
            SELECT COALESCE(SUM(ti.quantity), 0)
            FROM {$wpdb->prefix}app_transaction_items ti
            INNER JOIN {$wpdb->prefix}app_transactions tx
                ON tx.id = ti.transaction_id
            WHERE tx.order_id = %d
            AND tx.entry_mode = 'kg'
            AND tx.tx_type = 'send_outside_factory'
            {$purpose_sql}
            AND tx.from_dept_id = %d
            AND tx.status IN ('confirmed','locked')
            ",
            array_merge( [ $order_id ], $purpose_params, [ $department_id ] )
        ) );

        $rows = $wpdb->get_results( $wpdb->prepare(
            "
            SELECT
                COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                COALESCE(SUM(ti.quantity), 0) AS sent_qty
            FROM {$wpdb->prefix}app_transaction_items ti
            INNER JOIN {$wpdb->prefix}app_transactions tx
                ON tx.id = ti.transaction_id
            LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                ON size_match.order_id = tx.order_id
                AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))
            WHERE tx.order_id = %d
            AND tx.entry_mode = 'size'
            AND tx.tx_type = 'send_outside_factory'
            {$purpose_sql}
            AND tx.from_dept_id = %d
            AND tx.status IN ('confirmed','locked')
            GROUP BY COALESCE(size_match.id, ti.order_size_id)
            ",
            array_merge( [ $order_id ], $purpose_params, [ $department_id ] )
        ) ) ?: [];

        $sizes = [];
        foreach ( $rows as $row ) {
            $sizes[ (int) $row->order_size_id ] = (float) $row->sent_qty;
        }

        return [
            'kg'    => $kg,
            'sizes' => $sizes,
        ];
    }
}

if ( ! function_exists( 'app_nexus_send_outside_purpose_sent_balances' ) ) {
    function app_nexus_send_outside_purpose_sent_balances( wpdb $wpdb, int $order_id, int $department_id, string $purpose ): array {
        $purpose = sanitize_key( $purpose );

        if ( $order_id <= 0 || $department_id <= 0 || '' === $purpose ) {
            return [
                'kg'    => 0.0,
                'sizes' => [],
            ];
        }

        $kg = (float) $wpdb->get_var( $wpdb->prepare(
            "
            SELECT COALESCE(SUM(ti.quantity), 0)
            FROM {$wpdb->prefix}app_transaction_items ti
            INNER JOIN {$wpdb->prefix}app_transactions tx
                ON tx.id = ti.transaction_id
            WHERE tx.order_id = %d
            AND tx.entry_mode = 'kg'
            AND tx.tx_type = 'send_outside_factory'
            AND tx.send_outside_purpose = %s
            AND tx.from_dept_id = %d
            AND tx.status IN ('confirmed','locked')
            ",
            $order_id,
            $purpose,
            $department_id
        ) );

        $rows = $wpdb->get_results( $wpdb->prepare(
            "
            SELECT
                COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                COALESCE(SUM(ti.quantity), 0) AS sent_qty
            FROM {$wpdb->prefix}app_transaction_items ti
            INNER JOIN {$wpdb->prefix}app_transactions tx
                ON tx.id = ti.transaction_id
            LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                ON size_match.order_id = tx.order_id
                AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))
            WHERE tx.order_id = %d
            AND tx.entry_mode = 'size'
            AND tx.tx_type = 'send_outside_factory'
            AND tx.send_outside_purpose = %s
            AND tx.from_dept_id = %d
            AND tx.status IN ('confirmed','locked')
            GROUP BY COALESCE(size_match.id, ti.order_size_id)
            ",
            $order_id,
            $purpose,
            $department_id
        ) ) ?: [];

        $sizes = [];
        foreach ( $rows as $row ) {
            $sizes[ (int) $row->order_size_id ] = (float) $row->sent_qty;
        }

        return [
            'kg'    => $kg,
            'sizes' => $sizes,
        ];
    }
}

if ( ! function_exists( 'app_nexus_send_destination_balances' ) ) {
    function app_nexus_send_destination_balances( wpdb $wpdb, int $order_id, int $from_department_id, int $to_department_id ): array {
        if ( $order_id <= 0 || $from_department_id <= 0 || $to_department_id <= 0 ) {
            return [
                'kg_sent'      => 0.0,
                'kg_pending'   => 0.0,
                'size_sent'    => [],
                'size_pending' => [],
            ];
        }

        $kg_row = $wpdb->get_row( $wpdb->prepare(
            "
            SELECT
                COALESCE(SUM(CASE WHEN tx.status IN ('confirmed','locked') THEN ti.quantity ELSE 0 END), 0) AS sent_qty,
                COALESCE(SUM(CASE WHEN tx.status = 'pending' THEN ti.quantity ELSE 0 END), 0) AS pending_qty
            FROM {$wpdb->prefix}app_transaction_items ti
            INNER JOIN {$wpdb->prefix}app_transactions tx
                ON tx.id = ti.transaction_id
            WHERE tx.order_id = %d
            AND tx.entry_mode = 'kg'
            AND tx.tx_type = 'send'
            AND tx.from_dept_id = %d
            AND tx.to_dept_id = %d
            ",
            $order_id,
            $from_department_id,
            $to_department_id
        ) );

        $size_rows = $wpdb->get_results( $wpdb->prepare(
            "
            SELECT
                COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                COALESCE(SUM(CASE WHEN tx.status IN ('confirmed','locked') THEN ti.quantity ELSE 0 END), 0) AS sent_qty,
                COALESCE(SUM(CASE WHEN tx.status = 'pending' THEN ti.quantity ELSE 0 END), 0) AS pending_qty
            FROM {$wpdb->prefix}app_transaction_items ti
            INNER JOIN {$wpdb->prefix}app_transactions tx
                ON tx.id = ti.transaction_id
            LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                ON size_match.order_id = tx.order_id
                AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))
            WHERE tx.order_id = %d
            AND tx.entry_mode = 'size'
            AND tx.tx_type = 'send'
            AND tx.from_dept_id = %d
            AND tx.to_dept_id = %d
            GROUP BY COALESCE(size_match.id, ti.order_size_id)
            ",
            $order_id,
            $from_department_id,
            $to_department_id
        ) ) ?: [];

        $size_sent = [];
        $size_pending = [];
        foreach ( $size_rows as $row ) {
            $size_id = (int) $row->order_size_id;
            $size_sent[ $size_id ] = (float) $row->sent_qty;
            $size_pending[ $size_id ] = (float) $row->pending_qty;
        }

        return [
            'kg_sent'      => (float) ( $kg_row->sent_qty ?? 0 ),
            'kg_pending'   => (float) ( $kg_row->pending_qty ?? 0 ),
            'size_sent'    => $size_sent,
            'size_pending' => $size_pending,
        ];
    }
}

if ( ! function_exists( 'app_nexus_target_sent_balances' ) ) {
    function app_nexus_target_sent_balances( wpdb $wpdb, int $order_id, int $department_id, array $piece_outside_purposes = [], array $kg_outside_purposes = [] ): array {
        if ( $order_id <= 0 || $department_id <= 0 ) {
            return [
                'kg'    => 0.0,
                'sizes' => [],
            ];
        }

        $piece_outside_purposes = array_values( array_filter( array_map( 'sanitize_key', $piece_outside_purposes ) ) );
        $kg_outside_purposes = array_values( array_filter( array_map( 'sanitize_key', $kg_outside_purposes ) ) );
        $piece_outside_sql = '';
        $piece_outside_params = [];
        $kg_outside_sql = '';
        $kg_outside_params = [];

        if ( [] !== $piece_outside_purposes ) {
            $piece_outside_sql = " OR (tx.tx_type = 'send_outside_factory' AND tx.send_outside_purpose IN (" . implode( ',', array_fill( 0, count( $piece_outside_purposes ), '%s' ) ) . '))';
            $piece_outside_params = $piece_outside_purposes;
        }

        if ( [] !== $kg_outside_purposes ) {
            $kg_outside_sql = " OR (tx.tx_type = 'send_outside_factory' AND tx.send_outside_purpose IN (" . implode( ',', array_fill( 0, count( $kg_outside_purposes ), '%s' ) ) . '))';
            $kg_outside_params = $kg_outside_purposes;
        }

        $kg = (float) $wpdb->get_var( $wpdb->prepare(
            "
            SELECT COALESCE(SUM(ti.quantity), 0)
            FROM {$wpdb->prefix}app_transaction_items ti
            INNER JOIN {$wpdb->prefix}app_transactions tx
                ON tx.id = ti.transaction_id
            WHERE tx.order_id = %d
            AND tx.entry_mode = 'kg'
            AND (tx.tx_type = 'send'{$kg_outside_sql})
            AND tx.from_dept_id = %d
            AND tx.status IN ('confirmed','locked')
            ",
            array_merge( [ $order_id ], $kg_outside_params, [ $department_id ] )
        ) );

        $rows = $wpdb->get_results( $wpdb->prepare(
            "
            SELECT
                COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                COALESCE(SUM(ti.quantity), 0) AS sent_qty
            FROM {$wpdb->prefix}app_transaction_items ti
            INNER JOIN {$wpdb->prefix}app_transactions tx
                ON tx.id = ti.transaction_id
            LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                ON size_match.order_id = tx.order_id
                AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))
            WHERE tx.order_id = %d
            AND tx.entry_mode = 'size'
            AND (tx.tx_type = 'send'{$piece_outside_sql})
            AND tx.from_dept_id = %d
            AND tx.status IN ('confirmed','locked')
            GROUP BY COALESCE(size_match.id, ti.order_size_id)
            ",
            array_merge( [ $order_id ], $piece_outside_params, [ $department_id ] )
        ) ) ?: [];

        $sizes = [];
        foreach ( $rows as $row ) {
            $sizes[ (int) $row->order_size_id ] = (float) $row->sent_qty;
        }

        return [
            'kg'    => $kg,
            'sizes' => $sizes,
        ];
    }
}

if ( ! function_exists( 'app_nexus_department_sent_balances' ) ) {
    function app_nexus_department_sent_balances( wpdb $wpdb, int $order_id, int $department_id ): array {
        if ( $order_id <= 0 || $department_id <= 0 ) {
            return [
                'kg_sent' => 0.0,
                'kg_sent_outside' => 0.0,
                'size_sent' => [],
                'size_sent_outside' => [],
            ];
        }

        $kg_row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT
                    COALESCE(SUM(CASE WHEN tx.tx_type = 'send' THEN ti.quantity ELSE 0 END), 0) AS sent_qty,
                    COALESCE(SUM(CASE WHEN tx.tx_type = 'send_outside_factory' THEN ti.quantity ELSE 0 END), 0) AS sent_outside_qty
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx ON tx.id = ti.transaction_id
                WHERE tx.deleted_at IS NULL
                AND tx.order_id = %d
                AND tx.from_dept_id = %d
                AND tx.entry_mode = 'kg'
                AND tx.tx_type IN ('send','send_outside_factory')
                AND tx.status IN ('confirmed','locked')",
                $order_id,
                $department_id
            )
        );
        $size_rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                    COALESCE(SUM(CASE WHEN tx.tx_type = 'send' THEN ti.quantity ELSE 0 END), 0) AS sent_qty,
                    COALESCE(SUM(CASE WHEN tx.tx_type = 'send_outside_factory' THEN ti.quantity ELSE 0 END), 0) AS sent_outside_qty
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx ON tx.id = ti.transaction_id
                LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                    ON size_match.order_id = tx.order_id
                    AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))
                WHERE tx.deleted_at IS NULL
                AND tx.order_id = %d
                AND tx.from_dept_id = %d
                AND tx.entry_mode = 'size'
                AND tx.tx_type IN ('send','send_outside_factory')
                AND tx.status IN ('confirmed','locked')
                GROUP BY COALESCE(size_match.id, ti.order_size_id)",
                $order_id,
                $department_id
            )
        ) ?: [];
        $size_sent = [];
        $size_sent_outside = [];

        foreach ( $size_rows as $row ) {
            $size_id = (int) $row->order_size_id;
            $size_sent[ $size_id ] = (float) $row->sent_qty;
            $size_sent_outside[ $size_id ] = (float) $row->sent_outside_qty;
        }

        return [
            'kg_sent' => (float) ( $kg_row->sent_qty ?? 0 ),
            'kg_sent_outside' => (float) ( $kg_row->sent_outside_qty ?? 0 ),
            'size_sent' => $size_sent,
            'size_sent_outside' => $size_sent_outside,
        ];
    }
}

if ( ! function_exists( 'app_nexus_decode_send_outside_stock_sources' ) ) {
    function app_nexus_decode_send_outside_stock_sources( mixed $raw_sources, array $allowed_purposes ): array {
        $allowed_purposes = array_values( array_filter( array_map( 'sanitize_key', $allowed_purposes ) ) );

        if ( is_string( $raw_sources ) ) {
            $decoded = json_decode( $raw_sources, true );
            $raw_sources = is_array( $decoded ) ? $decoded : [];
        }

        $sources = [];
        foreach ( $allowed_purposes as $purpose ) {
            $raw_source = is_array( $raw_sources ) ? ( $raw_sources[ $purpose ] ?? [] ) : [];
            $pre = is_array( $raw_source ) ? ! empty( $raw_source['pre'] ) : false;
            $post = is_array( $raw_source ) ? ! empty( $raw_source['post'] ) : false;
            $complete_target = is_array( $raw_source ) ? ! empty( $raw_source['complete_target'] ) : false;

            if ( ! $pre && ! $post ) {
                $pre = 'shipment' !== $purpose;
                $post = 'shipment' === $purpose;
            }

            $sources[ $purpose ] = [
                'pre'             => $pre,
                'post'            => $post,
                'complete_target' => $complete_target,
            ];
        }

        return $sources;
    }
}

if ( isset( $_GET['app_receive_orgs_ajax'] ) ) {

    require_once dirname( __FILE__, 4 ) . '/wp-load.php';

    global $wpdb;
    $roles_class = '\Snivertech\Sohan\App\Roles';

    if ( ! is_user_logged_in() || ! class_exists( $roles_class ) || ! $roles_class::user_can_use_app() ) {
        wp_send_json_error( [ 'message' => 'You do not have access to use this app.' ], 403 );
    }

    wp_send_json( [
        'organizations' => app_nexus_receive_compatibility_organizations(
            $wpdb,
            intval( $_GET['order_id'] ?? 0 ),
            sanitize_key( $_GET['receive_purpose'] ?? '' ),
            sanitize_key( $_GET['entry_mode'] ?? 'size' )
        ),
    ] );
}

if ( isset( $_GET['app_stock_ajax'] ) ) {

    require_once dirname( __FILE__, 4 ) . '/wp-load.php';

    global $wpdb;
    $roles_class = '\Snivertech\Sohan\App\Roles';

    if ( ! is_user_logged_in() || ! class_exists( $roles_class ) || ! $roles_class::user_can_use_app() ) {
        wp_send_json_error( [ 'message' => 'You do not have access to use this app.' ], 403 );
    }

    $dept_id  = intval( $_GET['department_id'] );
    $order_id = intval( $_GET['order_id'] );
    $send_to_department_id = intval( $_GET['send_to_department_id'] ?? 0 );
    $receive_purpose = sanitize_key( $_GET['receive_purpose'] ?? '' );
    $send_outside_purpose = sanitize_key( $_GET['send_outside_purpose'] ?? '' );
    $external_organization_name = sanitize_text_field( wp_unslash( $_GET['external_organization_name'] ?? '' ) );
    $entry_mode = sanitize_key( $_GET['entry_mode'] ?? 'size' );
    $target_status_class = '\Snivertech\Sohan\App\Department_Target_Status';
    $send_outside_purpose_options_for_stock = array_merge(
        array_fill_keys(
            class_exists( '\Snivertech\Sohan\App\REST_Outside_Purposes_Controller' )
                ? \Snivertech\Sohan\App\REST_Outside_Purposes_Controller::active_keys()
                : [ 'embroidery', 'dyeing', 'subcontract', 'all_over_print' ],
            true
        ),
        [ 'shipment' => true ]
    );
    $department_stock_config = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT send_outside_purposes, send_outside_purpose_stock_sources, send_outside_purposes_kg, send_outside_purpose_stock_sources_kg FROM {$wpdb->prefix}app_departments WHERE id = %d",
            $dept_id
        )
    );
    $decode_stock_purposes = static function ( $raw_purposes ) use ( $send_outside_purpose_options_for_stock ): array {
        if ( null === $raw_purposes || '' === $raw_purposes || 'null' === $raw_purposes ) {
            return array_keys( $send_outside_purpose_options_for_stock );
        }

        $decoded_purposes = json_decode( (string) $raw_purposes, true );

        return is_array( $decoded_purposes )
            ? array_values( array_intersect( array_keys( $send_outside_purpose_options_for_stock ), array_map( 'sanitize_key', $decoded_purposes ) ) )
            : [];
    };
    $uses_kg_stock = in_array( $entry_mode, [ 'kg', 'cutting' ], true );
    $piece_stock_allowed_purposes = $decode_stock_purposes( $department_stock_config->send_outside_purposes ?? null );
    $kg_stock_allowed_purposes = $decode_stock_purposes( $department_stock_config->send_outside_purposes_kg ?? null );
    $piece_stock_sources = app_nexus_decode_send_outside_stock_sources(
        $department_stock_config->send_outside_purpose_stock_sources ?? null,
        $piece_stock_allowed_purposes
    );
    $kg_stock_sources = app_nexus_decode_send_outside_stock_sources(
        $department_stock_config->send_outside_purpose_stock_sources_kg ?? null,
        $kg_stock_allowed_purposes
    );
    $stock_sources = $uses_kg_stock ? $kg_stock_sources : $piece_stock_sources;
    $pre_source_purposes = array_keys( array_filter(
        $stock_sources,
        static fn( array $source ): bool => ! empty( $source['pre'] )
    ) );
    $piece_target_source_purposes = array_keys( array_filter(
        $piece_stock_sources,
        static fn( array $source ): bool => ! empty( $source['complete_target'] )
    ) );
    $kg_target_source_purposes = array_keys( array_filter(
        $kg_stock_sources,
        static fn( array $source ): bool => ! empty( $source['complete_target'] )
    ) );

    if ( class_exists( $target_status_class ) ) {
        $target_status_class::refresh( $order_id, $dept_id );
    }

    $sizes = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT

                s.id,
                s.size_label,
                s.required_qty,
                o.required_fabric_qty,
                odd.deadline_date AS department_deadline_date,
                COALESCE(odd.target_status,'') AS department_target_status,
                odd.target_completed_at AS department_target_completed_at,
                odd.target_status_recorded_at AS department_target_status_recorded_at,
                activity.first_activity_at AS department_first_activity_at,
                completion.last_completion_at AS department_last_completion_at,
                COALESCE(kg_rec.received_qty,0) AS kg_received_qty,
                COALESCE(kg_prod.produced_qty,0) AS kg_produced_qty,
                COALESCE(cutting.fabric_used_kg,0) AS kg_cutting_used_qty,
                COALESCE(kg_rej.rejected_qty,0) AS kg_rejected_qty,
                COALESCE(kg_rej.before_rejected_qty,0) AS kg_before_rejected_qty,
                COALESCE(kg_rej.after_rejected_qty,0) AS kg_after_rejected_qty,
                COALESCE(kg_sent.sent_qty,0) AS kg_sent_qty,
                COALESCE(kg_shipped.shipped_qty,0) AS kg_shipped_qty,
                COALESCE(kg_pending_sent.pending_sent_qty,0) AS kg_pending_sent_qty,
                (
                    COALESCE(kg_rec.received_qty,0)
                    - COALESCE(kg_prod.produced_qty,0)
                    - COALESCE(cutting.fabric_used_kg,0)
                    - COALESCE(kg_rej.before_rejected_qty,0)
                ) AS kg_pre_production_stock,
                (
                    COALESCE(kg_prod.produced_qty,0)
                    - COALESCE(kg_rej.after_rejected_qty,0)
                    - COALESCE(kg_sent.sent_qty,0)
                ) AS kg_current_stock_qty,
                (
                    COALESCE(kg_prod.produced_qty,0)
                    - COALESCE(kg_rej.after_rejected_qty,0)
                    - COALESCE(kg_sent.sent_qty,0)
                    - COALESCE(kg_pending_sent.pending_sent_qty,0)
                ) AS kg_balance_qty,
                (
                    COALESCE(kg_rec.received_qty,0)
                    - COALESCE(cutting.fabric_used_kg,0)
                    - COALESCE(kg_rej.before_rejected_qty,0)
                    - COALESCE(kg_rej.after_rejected_qty,0)
                    - COALESCE(kg_sent.sent_qty,0)
                    - COALESCE(kg_pending_sent.pending_sent_qty,0)
                ) AS kg_outside_send_balance_qty,
                COALESCE(odd.extra_pct,0) AS department_extra_pct,
                CEIL(s.required_qty * COALESCE(odd.extra_pct,0) / 100) AS department_extra_qty,
                (
                    s.required_qty
                    + CEIL(s.required_qty * COALESCE(odd.extra_pct,0) / 100)
                ) AS adjusted_required_qty,

                COALESCE(rec.received_qty,0) AS received_qty,

                COALESCE(prod.produced_qty,0) AS produced_qty,

                COALESCE(rej.rejected_qty,0) AS rejected_qty,
                COALESCE(rej.before_rejected_qty,0) AS before_rejected_qty,
                COALESCE(rej.after_rejected_qty,0) AS after_rejected_qty,

                COALESCE(sent.sent_qty,0) AS sent_qty,

                COALESCE(shipped.shipped_qty,0) AS shipped_qty,

                COALESCE(pending_sent.pending_sent_qty,0) AS pending_sent_qty,

                (
                    COALESCE(rec.received_qty,0)
                    - COALESCE(prod.size_produced_qty,0)
                    - COALESCE(rej.before_rejected_qty,0)
                ) AS pre_production_stock,

                (
                    COALESCE(prod.produced_qty,0)
                    - COALESCE(rej.after_rejected_qty,0)
                    - COALESCE(sent.sent_qty,0)
                ) AS current_stock_qty,

                (
                    COALESCE(prod.produced_qty,0)
                    - COALESCE(rej.after_rejected_qty,0)
                    - COALESCE(sent.sent_qty,0)
                    - COALESCE(pending_sent.pending_sent_qty,0)
                ) AS balance_qty

            FROM {$wpdb->prefix}app_order_sizes s
            INNER JOIN {$wpdb->prefix}app_orders o
                ON o.id = s.order_id

            LEFT JOIN {$wpdb->prefix}app_order_department_deadlines odd
                ON odd.order_id = s.order_id
                AND odd.department_id = %d

            LEFT JOIN (
                SELECT
                    MIN(COALESCE(tx.locked_at, tx.confirmed_at, tx.created_at)) AS first_activity_at
                FROM {$wpdb->prefix}app_transactions tx
                WHERE tx.order_id = %d
                AND (tx.to_dept_id = %d OR tx.from_dept_id = %d)
                AND tx.status IN ('confirmed','locked')
            ) activity ON 1=1

            LEFT JOIN (
                SELECT
                    MAX(COALESCE(tx.locked_at, tx.confirmed_at, tx.created_at)) AS last_completion_at
                FROM {$wpdb->prefix}app_transactions tx
                WHERE tx.order_id = %d
                AND tx.from_dept_id = %d
                AND (
                    tx.tx_type = 'send'
                    OR (
                        tx.tx_type = 'send_outside_factory'
                        AND (
                            tx.send_outside_purpose = 'shipment'
                            OR tx.stock_stage = 'post_production'
                        )
                    )
                )
                AND tx.status IN ('confirmed','locked')
            ) completion ON 1=1

            LEFT JOIN (
                SELECT SUM(
                    CASE
                        WHEN tx.tx_type = 'manual_receive'
                            THEN ti.quantity + ti.process_gain
                        ELSE ti.quantity
                    END
                ) AS received_qty
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id
                WHERE tx.order_id = %d
                AND tx.entry_mode = 'kg'
                AND (
                    ( tx.tx_type IN ('receive','manual_receive') AND tx.to_dept_id = %d )
                    OR ( tx.tx_type = 'send' AND tx.to_dept_id = %d )
                )
                AND tx.status IN ('confirmed','locked')
            ) kg_rec ON 1=1

            LEFT JOIN (
                SELECT SUM(ti.quantity) AS produced_qty
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id
                WHERE tx.order_id = %d
                AND tx.entry_mode = 'kg'
                AND tx.tx_type = 'produce'
                AND tx.to_dept_id = %d
                AND tx.status IN ('confirmed','locked')
            ) kg_prod ON 1=1

            LEFT JOIN (
                SELECT SUM(tx.fabric_used_kg) AS fabric_used_kg
                FROM {$wpdb->prefix}app_transactions tx
                WHERE tx.order_id = %d
                AND tx.entry_mode = 'cutting'
                AND tx.tx_type = 'produce'
                AND tx.to_dept_id = %d
                AND tx.status IN ('confirmed','locked')
            ) cutting ON 1=1

            LEFT JOIN (
                SELECT
                    SUM(ti.quantity) AS rejected_qty,
                    SUM(CASE WHEN tx.reject_stage = 'before_production' THEN ti.quantity ELSE 0 END) AS before_rejected_qty,
                    SUM(CASE WHEN tx.reject_stage = 'after_production' OR tx.reject_stage IS NULL THEN ti.quantity ELSE 0 END) AS after_rejected_qty
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id
                WHERE tx.order_id = %d
                AND tx.entry_mode = 'kg'
                AND tx.tx_type = 'reject'
                AND tx.to_dept_id = %d
                AND tx.status IN ('confirmed','locked')
            ) kg_rej ON 1=1

            LEFT JOIN (
                SELECT SUM(ti.quantity) AS sent_qty
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id
                WHERE tx.order_id = %d
                AND tx.entry_mode = 'kg'
                AND (
                    tx.tx_type = 'send'
                    OR (
                        tx.tx_type = 'send_outside_factory'
                        AND (
                            tx.send_outside_purpose = 'shipment'
                            OR tx.stock_stage = 'post_production'
                        )
                    )
                )
                AND tx.from_dept_id = %d
                AND tx.status IN ('confirmed','locked')
            ) kg_sent ON 1=1

            LEFT JOIN (
                SELECT SUM(ti.quantity) AS shipped_qty
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id
                WHERE tx.order_id = %d
                AND tx.entry_mode = 'kg'
                AND tx.tx_type = 'send_outside_factory'
                AND tx.send_outside_purpose = 'shipment'
                AND tx.from_dept_id = %d
                AND tx.status IN ('confirmed','locked')
            ) kg_shipped ON 1=1

            LEFT JOIN (
                SELECT SUM(ti.quantity) AS pending_sent_qty
                FROM {$wpdb->prefix}app_transaction_items ti
                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id
                WHERE tx.order_id = %d
                AND tx.entry_mode = 'kg'
                AND (
                    tx.tx_type = 'send'
                    OR (
                        tx.tx_type = 'send_outside_factory'
                        AND (
                            tx.send_outside_purpose = 'shipment'
                            OR tx.stock_stage = 'post_production'
                        )
                    )
                )
                AND tx.from_dept_id = %d
                AND tx.status = 'pending'
            ) kg_pending_sent ON 1=1

            LEFT JOIN (

                SELECT
                    COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                    SUM(
                        CASE
                            WHEN tx.tx_type = 'manual_receive'
                                THEN ti.quantity + ti.process_gain
                            ELSE ti.quantity
                        END
                    ) AS received_qty

                FROM {$wpdb->prefix}app_transaction_items ti

                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id

                LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                    ON size_match.order_id = tx.order_id
                    AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))

                WHERE (
                    ( tx.tx_type IN ('receive','manual_receive') AND tx.to_dept_id = %d )
                    OR ( tx.tx_type = 'send' AND tx.to_dept_id = %d )
                )
                AND tx.status IN ('confirmed','locked')

                GROUP BY COALESCE(size_match.id, ti.order_size_id)

            ) rec
                ON rec.order_size_id = s.id

            LEFT JOIN (

                SELECT
                    COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                    SUM(ti.quantity) AS produced_qty,
                    SUM(CASE WHEN tx.entry_mode = 'size' THEN ti.quantity ELSE 0 END) AS size_produced_qty

                FROM {$wpdb->prefix}app_transaction_items ti

                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id

                LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                    ON size_match.order_id = tx.order_id
                    AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))

                WHERE tx.tx_type = 'produce'
                AND tx.to_dept_id = %d
                AND tx.status IN ('confirmed','locked')

                GROUP BY COALESCE(size_match.id, ti.order_size_id)

            ) prod
                ON prod.order_size_id = s.id

            LEFT JOIN (

                SELECT
                    COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                    SUM(ti.quantity) AS rejected_qty,
                    SUM(
                        CASE
                            WHEN tx.reject_stage = 'before_production'
                                THEN ti.quantity
                            ELSE 0
                        END
                    ) AS before_rejected_qty,
                    SUM(
                        CASE
                            WHEN tx.reject_stage = 'after_production'
                                OR tx.reject_stage IS NULL
                                THEN ti.quantity
                            ELSE 0
                        END
                    ) AS after_rejected_qty

                FROM {$wpdb->prefix}app_transaction_items ti

                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id

                LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                    ON size_match.order_id = tx.order_id
                    AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))

                WHERE tx.tx_type = 'reject'
                AND tx.to_dept_id = %d
                AND tx.status IN ('confirmed','locked')

                GROUP BY COALESCE(size_match.id, ti.order_size_id)

            ) rej
                ON rej.order_size_id = s.id

            LEFT JOIN (

                SELECT
                    COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                    SUM(ti.quantity) AS sent_qty

                FROM {$wpdb->prefix}app_transaction_items ti

                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id

                LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                    ON size_match.order_id = tx.order_id
                    AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))

                WHERE (
                    tx.tx_type = 'send'
                    OR (
                        tx.tx_type = 'send_outside_factory'
                        AND (
                            tx.send_outside_purpose = 'shipment'
                            OR tx.stock_stage = 'post_production'
                        )
                    )
                )
                AND tx.from_dept_id = %d
                AND tx.status IN ('confirmed','locked')

                GROUP BY COALESCE(size_match.id, ti.order_size_id)

            ) sent
                ON sent.order_size_id = s.id

            LEFT JOIN (

                SELECT
                    COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                    SUM(ti.quantity) AS shipped_qty

                FROM {$wpdb->prefix}app_transaction_items ti

                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id

                LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                    ON size_match.order_id = tx.order_id
                    AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))

                WHERE tx.tx_type = 'send_outside_factory'
                AND tx.send_outside_purpose = 'shipment'
                AND tx.from_dept_id = %d
                AND tx.status IN ('confirmed','locked')

                GROUP BY COALESCE(size_match.id, ti.order_size_id)

            ) shipped
                ON shipped.order_size_id = s.id

            LEFT JOIN (

                SELECT
                    COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                    SUM(ti.quantity) AS pending_sent_qty

                FROM {$wpdb->prefix}app_transaction_items ti

                INNER JOIN {$wpdb->prefix}app_transactions tx
                    ON tx.id = ti.transaction_id

                LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                    ON size_match.order_id = tx.order_id
                    AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))

                WHERE (
                    tx.tx_type = 'send'
                    OR (
                        tx.tx_type = 'send_outside_factory'
                        AND (
                            tx.send_outside_purpose = 'shipment'
                            OR tx.stock_stage = 'post_production'
                        )
                    )
                )
                AND tx.from_dept_id = %d
                AND tx.status = 'pending'

                GROUP BY COALESCE(size_match.id, ti.order_size_id)

            ) pending_sent
                ON pending_sent.order_size_id = s.id

            WHERE s.order_id = %d

            ORDER BY s.sort_order ASC
            ",
            $dept_id,  // odd.department_id
            $order_id, // activity.order_id
            $dept_id,  // activity.to_dept_id
            $dept_id,  // activity.from_dept_id
            $order_id, // completion.order_id
            $dept_id,  // completion.from_dept_id
            $order_id, // kg_rec.order_id
            $dept_id,  // kg_rec.receive/manual_receive.to_dept_id
            $dept_id,  // kg_rec.send.to_dept_id
            $order_id, // kg_prod.order_id
            $dept_id,  // kg_prod.to_dept_id
            $order_id, // cutting.order_id
            $dept_id,  // cutting.to_dept_id
            $order_id, // kg_rej.order_id
            $dept_id,  // kg_rej.to_dept_id
            $order_id, // kg_sent.order_id
            $dept_id,  // kg_sent.from_dept_id
            $order_id, // kg_shipped.order_id
            $dept_id,  // kg_shipped.from_dept_id
            $order_id, // kg_pending_sent.order_id
            $dept_id,  // kg_pending_sent.from_dept_id
            $dept_id,  // rec.receive/manual_receive.to_dept_id
            $dept_id,  // rec.send.to_dept_id
            $dept_id,  // prod.to_dept_id
            $dept_id,  // rej.to_dept_id
            $dept_id,  // sent.from_dept_id
            $dept_id,  // shipped.from_dept_id
            $dept_id,  // pending_sent.from_dept_id
            $order_id  // s.order_id
        )
    );

    $pre_outside_sent_balances = app_nexus_pre_outside_sent_balances( $wpdb, $order_id, $dept_id, $pre_source_purposes );
    $selected_outside_sent_balances = app_nexus_send_outside_purpose_sent_balances( $wpdb, $order_id, $dept_id, $send_outside_purpose );
    $selected_send_destination_balances = app_nexus_send_destination_balances( $wpdb, $order_id, $dept_id, $send_to_department_id );
    $target_sent_balances = app_nexus_target_sent_balances( $wpdb, $order_id, $dept_id, $piece_target_source_purposes, $kg_target_source_purposes );
    $department_sent_balances = app_nexus_department_sent_balances( $wpdb, $order_id, $dept_id );

    foreach ( $sizes ?: [] as $size ) {
        $pre_outside_sent_qty = (float) ( $pre_outside_sent_balances['sizes'][ (int) $size->id ] ?? 0 );
        $size_id = (int) $size->id;
        $size->post_stock_sent_qty = (float) ( $size->sent_qty ?? 0 );
        $size->kg_post_stock_sent_qty = (float) ( $size->kg_sent_qty ?? 0 );
        $size->sent_qty = (float) ( $department_sent_balances['size_sent'][ $size_id ] ?? 0 );
        $size->sent_outside_qty = (float) ( $department_sent_balances['size_sent_outside'][ $size_id ] ?? 0 );
        $size->kg_sent_qty = (float) $department_sent_balances['kg_sent'];
        $size->kg_sent_outside_qty = (float) $department_sent_balances['kg_sent_outside'];
        $size->pre_outside_sent_qty = $pre_outside_sent_qty;
        $size->kg_pre_outside_sent_qty = (float) $pre_outside_sent_balances['kg'];
        $size->send_outside_purpose_sent_qty = (float) ( $selected_outside_sent_balances['sizes'][ $size_id ] ?? 0 );
        $size->kg_send_outside_purpose_sent_qty = (float) $selected_outside_sent_balances['kg'];
        $size->selected_destination_sent_qty = (float) ( $selected_send_destination_balances['size_sent'][ $size_id ] ?? 0 );
        $size->selected_destination_pending_sent_qty = (float) ( $selected_send_destination_balances['size_pending'][ $size_id ] ?? 0 );
        $size->kg_selected_destination_sent_qty = (float) $selected_send_destination_balances['kg_sent'];
        $size->kg_selected_destination_pending_sent_qty = (float) $selected_send_destination_balances['kg_pending'];
        $size->target_sent_qty = (float) ( $target_sent_balances['sizes'][ $size_id ] ?? 0 );
        $size->kg_target_sent_qty = (float) $target_sent_balances['kg'] + (float) ( $size->kg_cutting_used_qty ?? 0 );
        $size->pre_production_stock = max( 0.0, (float) $size->pre_production_stock - $pre_outside_sent_qty );
        $size->kg_pre_production_stock = max( 0.0, (float) $size->kg_pre_production_stock - (float) $pre_outside_sent_balances['kg'] );
        $size->send_outside_stock_stage = ! empty( $stock_sources[ $send_outside_purpose ]['post'] ) ? 'post_production' : 'pre_production';
    }

    if ( $receive_purpose ) {
        $receive_balances = [
            'kg'                => 0.0,
            'sizes'             => [],
            'kg_process_loss'   => 0.0,
            'kg_process_gain'   => 0.0,
            'kg_received_qty'   => 0.0,
            'size_process_loss' => [],
            'size_process_gain' => [],
            'size_received_qty' => [],
        ];

        $receive_balances = app_nexus_receive_compatibility_balances(
            $wpdb,
            $order_id,
            $receive_purpose,
            $external_organization_name,
            $entry_mode
        );

        foreach ( $sizes ?: [] as $size ) {
            $size->receive_compatibility_qty = (float) ( $receive_balances['sizes'][ (int) $size->id ] ?? 0 );
            $size->kg_receive_compatibility_qty = (float) ( $receive_balances['kg'] ?? 0 );
            $size->receive_process_loss = (float) ( $receive_balances['size_process_loss'][ (int) $size->id ] ?? 0 );
            $size->receive_process_gain = (float) ( $receive_balances['size_process_gain'][ (int) $size->id ] ?? 0 );
            $size->kg_receive_process_loss = (float) ( $receive_balances['kg_process_loss'] ?? 0 );
            $size->kg_receive_process_gain = (float) ( $receive_balances['kg_process_gain'] ?? 0 );
            $size->receive_received_qty = (float) ( $receive_balances['size_received_qty'][ (int) $size->id ] ?? 0 );
            $size->kg_receive_received_qty = (float) ( $receive_balances['kg_received_qty'] ?? 0 );
        }
    }

    wp_send_json( $sizes );
}

if ( isset( $_GET['app_history_ajax'] ) ) {

    require_once dirname( __FILE__, 4 ) . '/wp-load.php';

    global $wpdb;
    $access_manager_class = '\Snivertech\Sohan\App\Access_Manager';
    $roles_class = '\Snivertech\Sohan\App\Roles';
    $history_user_id = get_current_user_id();

    if ( ! is_user_logged_in() ) {
        wp_send_json_error( [ 'message' => 'Please log in to view history.' ], 401 );
    }

    if ( ! class_exists( $roles_class ) || ! $roles_class::user_can_use_app( $history_user_id ) ) {
        wp_send_json_error( [ 'message' => 'You do not have access to use this app.' ], 403 );
    }

    $history_tx_id = isset( $_GET['transaction_id'] )
        ? intval( $_GET['transaction_id'] )
        : 0;
    $history_scope = sanitize_key( $_GET['history_scope'] ?? 'user' );
    $history_department_id = isset( $_GET['department_id'] )
        ? intval( $_GET['department_id'] )
        : 0;
    $is_department_history = 'department' === $history_scope;
    $history_limit = $is_department_history ? 5 : 3;

    if ( $history_department_id <= 0 ) {
        wp_send_json_error( [ 'message' => 'Please select a department first.' ], 422 );
    }

    if ( class_exists( $access_manager_class ) ) {
        $has_history_access = $is_department_history
            ? $access_manager_class::user_can_access_department_history_scope( $history_user_id, $history_department_id )
            : $access_manager_class::user_can_access_department_history( $history_user_id, $history_department_id );

        if ( ! $has_history_access ) {
            wp_send_json_error( [ 'message' => 'You do not have access to view this history.' ], 403 );
        }
    }

    $declined_history_condition = $wpdb->prepare(
        "
        tx.tx_type = 'send'
        AND tx.status = 'voided'
        AND EXISTS (
            SELECT 1
            FROM {$wpdb->prefix}app_logs history_decline_log
            WHERE history_decline_log.object_type = 'transaction'
            AND history_decline_log.object_id = tx.id
            AND history_decline_log.action = 'void'
            AND history_decline_log.new_value LIKE %s
        )
        ",
        '%\"reason\":\"declined\"%'
    );
    $visible_history_condition = "(
        tx.deleted_at IS NULL
        OR ({$declined_history_condition})
    )";

    if ( $history_tx_id > 0 ) {
        $detail_where = "{$visible_history_condition} AND tx.id = %d";
        $detail_params = [ $history_tx_id ];

        $detail_where .= " AND (tx.from_dept_id = %d OR tx.to_dept_id = %d)";
        $detail_params[] = $history_department_id;
        $detail_params[] = $history_department_id;

        if ( ! $is_department_history ) {
            $detail_where .= " AND tx.created_by = %d";
            $detail_params[] = $history_user_id;
        }

        $transaction = $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT
                    tx.id,
                    tx.tx_number,
                    tx.order_id,
                    tx.from_dept_id,
                    tx.to_dept_id,
                    tx.tx_type,
                    tx.entry_mode,
                    tx.fabric_used_kg,
                    tx.yarn_used_kg,
                    tx.line_number,
                    tx.reject_stage,
                    tx.send_outside_purpose,
                    tx.external_organization_name,
                    tx.status,
                    tx.created_at,
                    tx.created_by,
                    tx.confirmed_by,
                    tx.confirmed_at,
                    tx.locked_at,
                    tx.notes,
                    CASE
                        WHEN {$declined_history_condition} THEN 1
                        ELSE 0
                    END AS is_declined,
                    o.order_number,
                    o.reference_number,
                    o.buyer_name,
                    from_dept.name AS from_department_name,
                    to_dept.name AS to_department_name
                FROM {$wpdb->prefix}app_transactions tx
                LEFT JOIN {$wpdb->prefix}app_orders o
                    ON o.id = tx.order_id
                LEFT JOIN {$wpdb->prefix}app_departments from_dept
                    ON from_dept.id = tx.from_dept_id
                LEFT JOIN {$wpdb->prefix}app_departments to_dept
                    ON to_dept.id = tx.to_dept_id
                WHERE {$detail_where}
                ",
                ...$detail_params
            )
        );

        if ( ! $transaction ) {
            wp_send_json_error( [ 'message' => 'Transaction not found.' ], 404 );
        }

        $created_user = get_userdata( (int) $transaction->created_by );
        $confirmed_user = $transaction->confirmed_by
            ? get_userdata( (int) $transaction->confirmed_by )
            : null;

        $transaction->created_by_name = $created_user ? $created_user->display_name : '';
        $transaction->confirmed_by_name = $confirmed_user ? $confirmed_user->display_name : '';
        $transaction->declined_by_name = '';
        $transaction->declined_at = '';

        if ( ! empty( $transaction->is_declined ) ) {
            $decline_log = $wpdb->get_row(
                $wpdb->prepare(
                    "
                    SELECT declined_user.display_name, history_decline_log.created_at
                    FROM {$wpdb->prefix}app_logs history_decline_log
                    LEFT JOIN {$wpdb->users} declined_user
                        ON declined_user.ID = history_decline_log.user_id
                    WHERE history_decline_log.object_type = 'transaction'
                    AND history_decline_log.object_id = %d
                    AND history_decline_log.action = 'void'
                    AND history_decline_log.new_value LIKE %s
                    ORDER BY history_decline_log.created_at DESC, history_decline_log.id DESC
                    LIMIT 1
                    ",
                    $history_tx_id,
                    '%\"reason\":\"declined\"%'
                )
            );

            if ( $decline_log ) {
                $transaction->declined_by_name = $decline_log->display_name ?: '';
                $transaction->declined_at = $decline_log->created_at ?: '';
            }
        }

        $transaction->items = $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT id, order_size_id, size_label, quantity, process_loss, process_gain, created_at
                FROM {$wpdb->prefix}app_transaction_items
                WHERE transaction_id = %d
                ORDER BY id ASC
                ",
                $history_tx_id
            )
        );
        $transaction->yarn_items = $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT
                    m.yarn_type_id,
                    COALESCE(yt.name, 'Yarn') AS yarn_name,
                    ABS(m.quantity_kg) AS quantity_kg
                FROM {$wpdb->prefix}app_yarn_stock_movements m
                LEFT JOIN {$wpdb->prefix}app_yarn_types yt
                    ON yt.id = m.yarn_type_id
                WHERE m.transaction_id = %d
                AND m.movement_type = 'conversion_use'
                AND m.deleted_at IS NULL
                ORDER BY m.id ASC
                ",
                $history_tx_id
            )
        ) ?: [];

        wp_send_json( $transaction );
    }

    $history_where = $visible_history_condition;
    $history_params = [ $history_department_id, $history_department_id ];

    $history_where .= " AND (tx.from_dept_id = %d OR tx.to_dept_id = %d)";

    if ( ! $is_department_history ) {
        $history_where .= " AND tx.created_by = %d";
        $history_params[] = $history_user_id;
    }

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
                tx.id,
                tx.tx_number,
                tx.order_id,
                tx.from_dept_id,
                tx.to_dept_id,
                tx.tx_type,
                tx.entry_mode,
                tx.fabric_used_kg,
                tx.yarn_used_kg,
                tx.line_number,
                tx.reject_stage,
                tx.send_outside_purpose,
                tx.external_organization_name,
                tx.status,
                tx.created_at,
                tx.created_by,
                CASE
                    WHEN {$declined_history_condition} THEN 1
                    ELSE 0
                END AS is_declined,
                o.order_number,
                o.reference_number,
                from_dept.name AS from_department_name,
                to_dept.name AS to_department_name,
                COALESCE(items.total_qty,0) AS total_qty
            FROM {$wpdb->prefix}app_transactions tx
            LEFT JOIN {$wpdb->prefix}app_orders o
                ON o.id = tx.order_id
            LEFT JOIN {$wpdb->prefix}app_departments from_dept
                ON from_dept.id = tx.from_dept_id
            LEFT JOIN {$wpdb->prefix}app_departments to_dept
                ON to_dept.id = tx.to_dept_id
            LEFT JOIN (
                SELECT transaction_id, SUM(quantity) AS total_qty
                FROM {$wpdb->prefix}app_transaction_items
                GROUP BY transaction_id
            ) items
                ON items.transaction_id = tx.id
            WHERE {$history_where}
            ORDER BY tx.created_at DESC, tx.id DESC
            LIMIT %d
            ",
            ...array_merge( $history_params, [ $history_limit ] )
        )
    );

    foreach ( $rows ?: [] as $row ) {
        $created_user = get_userdata( (int) $row->created_by );
        $row->created_by_name = $created_user ? $created_user->display_name : '';
    }

    wp_send_json( $rows ?: [] );
}

global $wpdb;

$roles_class = '\Snivertech\Sohan\App\Roles';
if ( ! is_user_logged_in() ) {
    get_header();
    wp_login_form();
    get_footer();
    return;
}

if ( ! class_exists( $roles_class ) || ! $roles_class::user_can_use_app() ) {
    get_header();
    echo '<div style="max-width:900px;margin:40px auto;padding:20px;background:#fff3cd;color:#664d03;border-radius:6px;">You do not have access to use this app.</div>';
    get_footer();
    return;
}

$access_manager_class = '\Snivertech\Sohan\App\Access_Manager';
$current_user_id = get_current_user_id();
$saved_production_entry_access = class_exists( $access_manager_class )
    ? $access_manager_class::get_user_production_entry_access( $current_user_id )
    : [];
$use_restricted_production_entry_access = class_exists( $access_manager_class );
$default_entry_types = [ 'receive', 'produce', 'send', 'reject' ];
$transfer_accept_key = 'accept_transfers';
$outside_purposes_class = '\Snivertech\Sohan\App\REST_Outside_Purposes_Controller';
$outside_purpose_rows = class_exists( $outside_purposes_class )
    ? $outside_purposes_class::active()
    : [];
$receive_purpose_options = [];
$outside_purpose_variance = [];

foreach ( $outside_purpose_rows as $outside_purpose ) {
    $purpose_key = sanitize_key( (string) $outside_purpose->slug );

    if ( '' === $purpose_key || 'shipment' === $purpose_key ) {
        continue;
    }

    $receive_purpose_options[ $purpose_key ] = sanitize_text_field( (string) $outside_purpose->name );
    $outside_purpose_variance[ $purpose_key ] = [
        'kg_loss'    => ! empty( $outside_purpose->allow_kg_process_loss ),
        'kg_gain'    => ! empty( $outside_purpose->allow_kg_process_gain ),
        'piece_loss' => ! empty( $outside_purpose->allow_piece_process_loss ),
        'piece_gain' => ! empty( $outside_purpose->allow_piece_process_gain ),
    ];
}

$send_outside_purpose_options = $receive_purpose_options;
$send_outside_purpose_options['shipment'] = 'SHIPMENT';
$reject_stage_options = [
    'before_production' => 'Before-Production',
    'after_production'  => 'After-Production',
];

$departments = $wpdb->get_results(
    "SELECT * FROM {$wpdb->prefix}app_departments
     WHERE is_active = 1
     ORDER BY workflow_order ASC"
);
$all_departments = $departments;

$department_lines_rows = $wpdb->get_results(
    "SELECT department_id, line_number
     FROM {$wpdb->prefix}app_department_lines
     WHERE is_active = 1
     ORDER BY department_id ASC, sort_order ASC, id ASC"
);

$department_lines = [];

foreach ( $department_lines_rows ?: [] as $line_row ) {
    $department_lines[ (int) $line_row->department_id ][] = $line_row->line_number;
}

$department_entry_types = [];
$department_entry_modes = [];
$department_line_access = [];
$department_transfer_accept_access = [];
$department_history_access = [];
$department_department_history_access = [];
$department_target_progress_access = [];
$department_form_statistics_access = [];
$department_compatibility_types = [];
$department_view_required_qty = [];
$department_targets = [];
$department_send_destinations = [];
$department_send_destinations_kg = [];
$department_send_to_all = [];
$department_send_to_all_kg = [];
$department_send_outside_purposes = [];
$department_send_outside_purposes_kg = [];
$department_send_outside_purpose_stock_sources = [];
$department_send_outside_purpose_stock_sources_kg = [];
$department_receive_purposes = [];
$department_receive_purposes_kg = [];
$department_reject_stages = [];
$department_reject_stages_kg = [];
$accessible_department_ids = [];
$yarn_types = [];
$order_yarn_requirements = [];

if ( class_exists( '\Snivertech\Sohan\App\Database' ) ) {
    $yarn_types_table = \Snivertech\Sohan\App\Database::yarn_types();
    $yarn_stock_table = \Snivertech\Sohan\App\Database::yarn_stock();
    $yarn_types = $wpdb->get_results(
        "SELECT yt.id, yt.name, yt.description, COALESCE(ys.stock_kg,0) AS stock_kg
         FROM `{$yarn_types_table}` yt
         LEFT JOIN `{$yarn_stock_table}` ys ON ys.yarn_type_id = yt.id
         WHERE yt.is_active = 1
         AND yt.is_voided = 0
         ORDER BY yt.name ASC"
    ) ?: [];
}

foreach ( $departments ?: [] as $department ) {
    $dept_id = (int) $department->id;
    $allowed_entry_types = [];

    if ( ! empty( $department->allow_manual_entry ) ) {
        $allowed_entry_types[] = 'receive';
    }

    if ( ! empty( $department->allow_manual_entry_kg ) && ! in_array( 'receive', $allowed_entry_types, true ) ) {
        $allowed_entry_types[] = 'receive';
    }

    if ( ! empty( $department->allow_production_entry ) ) {
        $allowed_entry_types[] = 'produce';
    }

    if ( ! empty( $department->allow_production_entry_kg ) && ! in_array( 'produce', $allowed_entry_types, true ) ) {
        $allowed_entry_types[] = 'produce';
    }

    if ( ! empty( $department->allow_fabric_to_piece_conversion_entry ) && ! in_array( 'produce', $allowed_entry_types, true ) ) {
        $allowed_entry_types[] = 'produce';
    }

    if ( ! empty( $department->allow_yarn_to_fabric_conversion_entry ) && ! in_array( 'produce', $allowed_entry_types, true ) ) {
        $allowed_entry_types[] = 'produce';
    }

    if ( ! empty( $department->allow_send_entry ) ) {
        $allowed_entry_types[] = 'send';
    }

    if ( ! empty( $department->allow_send_entry_kg ) && ! in_array( 'send', $allowed_entry_types, true ) ) {
        $allowed_entry_types[] = 'send';
    }

    if ( ! empty( $department->allow_send_outside_factory_entry ) ) {
        $allowed_entry_types[] = 'send_outside_factory';
    }

    if ( ! empty( $department->allow_send_outside_factory_entry_kg ) && ! in_array( 'send_outside_factory', $allowed_entry_types, true ) ) {
        $allowed_entry_types[] = 'send_outside_factory';
    }

    if ( ! empty( $department->allow_reject_entry ) ) {
        $allowed_entry_types[] = 'reject';
    }

    if ( ! empty( $department->allow_reject_entry_kg ) && ! in_array( 'reject', $allowed_entry_types, true ) ) {
        $allowed_entry_types[] = 'reject';
    }

    $department_entry_types[ $dept_id ] = $allowed_entry_types;
    $department_entry_modes[ $dept_id ] = [
        'receive' => array_values( array_filter( [
            ! empty( $department->allow_manual_entry ) ? 'size' : '',
            ! empty( $department->allow_manual_entry_kg ) ? 'kg' : '',
        ] ) ),
        'produce' => array_values( array_filter( [
            ! empty( $department->allow_production_entry ) ? 'size' : '',
            ! empty( $department->allow_fabric_to_piece_conversion_entry ) ? 'cutting' : '',
            ! empty( $department->allow_yarn_to_fabric_conversion_entry ) ? 'yarn' : '',
            ! empty( $department->allow_production_entry_kg ) ? 'kg' : '',
        ] ) ),
        'send' => array_values( array_filter( [
            ! empty( $department->allow_send_entry ) ? 'size' : '',
            ! empty( $department->allow_send_entry_kg ) ? 'kg' : '',
        ] ) ),
        'send_outside_factory' => array_values( array_filter( [
            ! empty( $department->allow_send_outside_factory_entry ) ? 'size' : '',
            ! empty( $department->allow_send_outside_factory_entry_kg ) ? 'kg' : '',
        ] ) ),
        'reject' => array_values( array_filter( [
            ! empty( $department->allow_reject_entry ) ? 'size' : '',
            ! empty( $department->allow_reject_entry_kg ) ? 'kg' : '',
        ] ) ),
    ];
    $raw_compatibility_types = $department->compatibility_transaction_types ?? null;

    if ( null === $raw_compatibility_types || '' === $raw_compatibility_types || 'null' === $raw_compatibility_types ) {
        $compatibility_types = [ 'receive', 'produce', 'send', 'send_outside_factory', 'reject' ];
    } else {
        $decoded_compatibility_types = json_decode( $raw_compatibility_types, true );
        $compatibility_types = is_array( $decoded_compatibility_types )
            ? array_values( array_intersect( [ 'receive', 'produce', 'send', 'send_outside_factory', 'reject' ], array_map( 'sanitize_key', $decoded_compatibility_types ) ) )
            : [ 'receive', 'produce', 'send', 'send_outside_factory', 'reject' ];
    }

    $department_compatibility_types[ $dept_id ] = $compatibility_types;
    $department_view_required_qty[ $dept_id ] = isset( $department->view_required_qty )
        ? (int) $department->view_required_qty
        : 1;
    $department_targets[ $dept_id ] = [
        'piece' => ! empty( $department->has_piece_target ),
        'kg'    => ! empty( $department->has_kg_target ),
    ];

    $decode_send_outside_purposes = static function ( $raw_purposes ) use ( $send_outside_purpose_options ): array {
        if ( null === $raw_purposes || '' === $raw_purposes || 'null' === $raw_purposes ) {
            return array_keys( $send_outside_purpose_options );
        }

        $decoded_purposes = json_decode( $raw_purposes, true );

        return is_array( $decoded_purposes )
            ? array_values( array_intersect( array_keys( $send_outside_purpose_options ), array_map( 'sanitize_key', $decoded_purposes ) ) )
            : [];
    };

    $department_send_outside_purposes[ $dept_id ] = $decode_send_outside_purposes( $department->send_outside_purposes ?? null );
    $department_send_outside_purposes_kg[ $dept_id ] = $decode_send_outside_purposes( $department->send_outside_purposes_kg ?? null );
    $department_send_outside_purpose_stock_sources[ $dept_id ] = app_nexus_decode_send_outside_stock_sources(
        $department->send_outside_purpose_stock_sources ?? null,
        $department_send_outside_purposes[ $dept_id ]
    );
    $department_send_outside_purpose_stock_sources_kg[ $dept_id ] = app_nexus_decode_send_outside_stock_sources(
        $department->send_outside_purpose_stock_sources_kg ?? null,
        $department_send_outside_purposes_kg[ $dept_id ]
    );

    $decode_receive_purposes = static function ( $raw_purposes ) use ( $receive_purpose_options ): array {
        if ( null === $raw_purposes || '' === $raw_purposes || 'null' === $raw_purposes ) {
            return array_keys( $receive_purpose_options );
        }

        $decoded_purposes = json_decode( $raw_purposes, true );

        return is_array( $decoded_purposes )
            ? array_values( array_intersect( array_keys( $receive_purpose_options ), array_map( 'sanitize_key', $decoded_purposes ) ) )
            : [];
    };

    $department_receive_purposes[ $dept_id ] = $decode_receive_purposes( $department->receive_purposes ?? null );
    $department_receive_purposes_kg[ $dept_id ] = $decode_receive_purposes( $department->receive_purposes_kg ?? null );

    $decode_reject_stages = static function ( $raw_stages ) use ( $reject_stage_options ): array {
        if ( null === $raw_stages || '' === $raw_stages || 'null' === $raw_stages ) {
            return array_keys( $reject_stage_options );
        }

        $decoded_stages = json_decode( $raw_stages, true );

        return is_array( $decoded_stages )
            ? array_values( array_intersect( array_keys( $reject_stage_options ), array_map( 'sanitize_key', $decoded_stages ) ) )
            : [];
    };

    $department_reject_stages[ $dept_id ] = $decode_reject_stages( $department->reject_stages ?? null );
    $department_reject_stages_kg[ $dept_id ] = $decode_reject_stages( $department->reject_stages_kg ?? null );

    $department_send_to_all[ $dept_id ] = null === $department->send_to_department_ids || '' === $department->send_to_department_ids || 'null' === $department->send_to_department_ids;

    if ( $department_send_to_all[ $dept_id ] ) {
        $department_send_destinations[ $dept_id ] = [];
    } else {
        $decoded_destinations = json_decode( $department->send_to_department_ids, true );
        $department_send_destinations[ $dept_id ] = is_array( $decoded_destinations )
            ? array_values( array_filter( array_map( 'absint', $decoded_destinations ) ) )
            : [];
    }

    $department_send_to_all_kg[ $dept_id ] = null === $department->send_to_department_ids_kg || '' === $department->send_to_department_ids_kg || 'null' === $department->send_to_department_ids_kg;

    if ( $department_send_to_all_kg[ $dept_id ] ) {
        $department_send_destinations_kg[ $dept_id ] = [];
    } else {
        $decoded_destinations_kg = json_decode( $department->send_to_department_ids_kg, true );
        $department_send_destinations_kg[ $dept_id ] = is_array( $decoded_destinations_kg )
            ? array_values( array_filter( array_map( 'absint', $decoded_destinations_kg ) ) )
            : [];
    }
}

foreach ( $departments ?: [] as $department ) {
    $dept_id = (int) $department->id;

    if ( $use_restricted_production_entry_access ) {
        $department_access = $saved_production_entry_access[ $dept_id ] ?? null;

        if ( empty( $department_access['dept_access'] ) ) {
            unset(
                $department_entry_types[ $dept_id ],
                $department_line_access[ $dept_id ],
                $department_entry_modes[ $dept_id ],
                $department_transfer_accept_access[ $dept_id ],
                $department_history_access[ $dept_id ],
                $department_department_history_access[ $dept_id ],
                $department_target_progress_access[ $dept_id ],
                $department_form_statistics_access[ $dept_id ]
            );
            continue;
        }

        $accessible_department_ids[] = $dept_id;

        $saved_entry_types = array_values( $department_access['entry_types'] ?? [] );

        $department_transfer_accept_access[ $dept_id ] = in_array( $transfer_accept_key, $saved_entry_types, true );
        $saved_entry_form_types = array_values( array_filter(
            $saved_entry_types,
            static fn( string $entry_type ): bool => $transfer_accept_key !== $entry_type
        ) );

        $department_entry_types[ $dept_id ] = array_values( array_intersect(
            $department_entry_types[ $dept_id ] ?? [],
            $saved_entry_form_types
        ) );
        $department_line_access[ $dept_id ] = array_values( $department_access['line_access'] ?? [] );
        $department_history_access[ $dept_id ] = ! empty( $department_access['history_access'] );
        $department_department_history_access[ $dept_id ] = ! empty( $department_access['department_history_access'] );
        $department_target_progress_access[ $dept_id ] = ! empty( $department_access['target_progress_access'] );
        $department_form_statistics_access[ $dept_id ] = [
            'receive' => ! empty( $department_access['receive_form_statistics_access'] ),
            'produce' => ! empty( $department_access['production_form_statistics_access'] ),
            'send' => ! empty( $department_access['send_form_statistics_access'] ),
            'send_outside_factory' => ! empty( $department_access['send_outside_factory_form_statistics_access'] ),
            'reject' => ! empty( $department_access['reject_form_statistics_access'] ),
        ];
    } else {
        $accessible_department_ids[] = $dept_id;
        $department_line_access[ $dept_id ] = $department_lines[ $dept_id ] ?? [];
        $department_transfer_accept_access[ $dept_id ] = true;
        $department_history_access[ $dept_id ] = true;
        $department_department_history_access[ $dept_id ] = true;
        $department_target_progress_access[ $dept_id ] = true;
        $department_form_statistics_access[ $dept_id ] = [
            'receive' => true,
            'produce' => true,
            'send' => true,
            'send_outside_factory' => true,
            'reject' => true,
        ];

        if ( ! empty( $department_lines[ $dept_id ] ) ) {
            $department_line_access[ $dept_id ][] = 'Collective';
        }
    }
}

if ( $use_restricted_production_entry_access ) {
    $departments = array_values( array_filter(
        $departments ?: [],
        static fn( $department ): bool => in_array( (int) $department->id, $accessible_department_ids, true )
    ) );
}

$all_department_ids = array_map(
    static fn( $department ): int => (int) $department->id,
    $all_departments ?: []
);

$orders = $wpdb->get_results(
    "SELECT * FROM {$wpdb->prefix}app_orders
     WHERE deleted_at IS NULL
     AND status = 'active'
     ORDER BY created_at DESC"
);

$order_buyer_names = [];
foreach ( $orders ?: [] as $order ) {
    $order_buyer_names[ (int) $order->id ] = sanitize_text_field( $order->buyer_name ?? '' );
}

if (
    function_exists( 'theme_nexus_by_snivertech_order_yarn_requirements_option_key' )
    && function_exists( 'theme_nexus_by_snivertech_normalize_order_yarn_requirements' )
) {
    foreach ( $orders ?: [] as $order ) {
        $order_id = (int) ( $order->id ?? 0 );

        if ( $order_id <= 0 ) {
            continue;
        }

        $items = get_option( theme_nexus_by_snivertech_order_yarn_requirements_option_key( $order_id ), [] );
        $order_yarn_requirements[ $order_id ] = theme_nexus_by_snivertech_normalize_order_yarn_requirements(
            is_array( $items ) ? $items : []
        );
    }
}

$message = '';

if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['app_submit_tx'] ) ) {

    if (
        empty( $_POST['app_production_nonce'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['app_production_nonce'] ) ), 'app_production_entry' )
    ) {

        $message = '
            <div class="access-alert display-error-alert">
                Security check failed. Please reload the page and try again.
            </div>
        ';

    } else {

        $order_id   = intval( $_POST['order_id'] );
        $dept_id    = intval( $_POST['department_id'] );
        $tx_type    = sanitize_text_field( $_POST['tx_type'] );
        $entry_mode = sanitize_key( $_POST['entry_mode'] ?? 'size' );
        $line_no    = sanitize_text_field( $_POST['line_number'] ?? '' );
        $reject_stage = sanitize_key( $_POST['reject_stage'] ?? '' );
        $send_outside_purpose = sanitize_key( $_POST['send_outside_purpose'] ?? '' );
        $receive_purpose = 'receive' === $tx_type ? $send_outside_purpose : '';
        $external_organization_name = sanitize_text_field( wp_unslash( $_POST['external_organization_name'] ?? '' ) );
        $notes      = sanitize_textarea_field( $_POST['notes'] );
        $variance_settings = $outside_purpose_variance[ $receive_purpose ] ?? [
            'kg_loss' => false,
            'kg_gain' => false,
            'piece_loss' => false,
            'piece_gain' => false,
        ];

        $department = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}app_departments WHERE id = %d",
                $dept_id
            )
        );

        $send_to_department_id =
                ! empty( $_POST['send_to_department_id'] )
                    ? intval( $_POST['send_to_department_id'] )
                    : null;
        $compatibility_types = $department_compatibility_types[ $dept_id ] ?? [ 'receive', 'produce', 'send', 'send_outside_factory', 'reject' ];
        $enforce_produce_limit = in_array( 'produce', $compatibility_types, true );
        $enforce_receive_limit = in_array( 'receive', $compatibility_types, true );
        $enforce_send_limit = in_array( 'send', $compatibility_types, true );
        $enforce_send_outside_factory_limit = in_array( 'send_outside_factory', $compatibility_types, true );
        $enforce_reject_limit = in_array( 'reject', $compatibility_types, true );

        $active_lines = $department_lines[ $dept_id ] ?? [];
        $allowed_entry_types = $department_entry_types[ $dept_id ] ?? [];
        $allowed_entry_modes = $department_entry_modes[ $dept_id ][ $tx_type ] ?? [];

        if ( ! in_array( $entry_mode, [ 'size', 'kg', 'cutting', 'yarn' ], true ) ) {
            $entry_mode = 'size';
        }

        $uses_kg_stock = in_array( $entry_mode, [ 'kg', 'cutting', 'yarn' ], true );
        $allowed_send_outside_purposes = $uses_kg_stock
            ? ( $department_send_outside_purposes_kg[ $dept_id ] ?? array_keys( $send_outside_purpose_options ) )
            : ( $department_send_outside_purposes[ $dept_id ] ?? array_keys( $send_outside_purpose_options ) );
        $send_outside_stock_sources = $uses_kg_stock
            ? ( $department_send_outside_purpose_stock_sources_kg[ $dept_id ] ?? [] )
            : ( $department_send_outside_purpose_stock_sources[ $dept_id ] ?? [] );
        $send_outside_stock_stage = ! empty( $send_outside_stock_sources[ $send_outside_purpose ]['post'] )
            ? 'post_production'
            : 'pre_production';
        $pre_source_purposes = array_keys( array_filter(
            $send_outside_stock_sources,
            static fn( array $source ): bool => ! empty( $source['pre'] )
        ) );
        $allowed_receive_purposes = 'kg' === $entry_mode
            ? ( $department_receive_purposes_kg[ $dept_id ] ?? array_keys( $receive_purpose_options ) )
            : ( $department_receive_purposes[ $dept_id ] ?? array_keys( $receive_purpose_options ) );
        $allowed_reject_stages = 'kg' === $entry_mode
            ? ( $department_reject_stages_kg[ $dept_id ] ?? array_keys( $reject_stage_options ) )
            : ( $department_reject_stages[ $dept_id ] ?? array_keys( $reject_stage_options ) );

        if ( 'send_outside_factory' === $tx_type && 'shipment' === $send_outside_purpose ) {
            $external_organization_name = $order_buyer_names[ $order_id ] ?? '';
        }

        if ( 'cutting' === $entry_mode && 'produce' !== $tx_type ) {
            $message = '
                <div class="access-alert display-error-alert">
                    Fabric to Piece conversion form is only available for production entries.
                </div>
            ';
        }

        if ( 'yarn' === $entry_mode && 'produce' !== $tx_type ) {
            $message = '
                <div class="access-alert display-error-alert">
                    Yarn to Fabric conversion form is only available for production entries.
                </div>
            ';
        }
        $allowed_lines = $department_line_access[ $dept_id ] ?? [];

        if ( $use_restricted_production_entry_access ) {
            if ( ! isset( $department_entry_types[ $dept_id ] ) ) {
                $message = '
                    <div class="access-alert display-error-alert">
                        You do not have access to this department entry page.
                    </div>
                ';
            } elseif ( ! in_array( $tx_type, $allowed_entry_types, true ) ) {
                $message = '
                    <div class="access-alert display-error-alert">
                        You do not have access to this entry type for the selected department.
                    </div>
                ';
            }
        }

        if ( empty( $message ) && ! in_array( $tx_type, $allowed_entry_types, true ) ) {
            $message = '
                <div class="access-alert display-error-alert">
                    This department is not configured for the selected entry type.
                </div>
            ';
        }

        if ( empty( $message ) && ! in_array( $entry_mode, $allowed_entry_modes, true ) ) {
            $message = '
                <div class="access-alert display-error-alert">
                    This department is not configured for the selected quantity form.
                </div>
            ';
        }

        if ( empty( $message ) && $department && $tx_type === 'produce' && ! empty( $active_lines ) ) {
            if ( $line_no === '' ) {
                $message = '
                    <div class="access-alert display-error-alert">
                        Please select a production line.
                    </div>
                ';
            } elseif ( $line_no !== 'Collective' && ! in_array( $line_no, $active_lines, true ) ) {
                $message = '
                    <div class="access-alert display-error-alert">
                        Please select a valid production line.
                    </div>
                ';
            } elseif ( $use_restricted_production_entry_access && ! in_array( $line_no, $allowed_lines, true ) ) {
                $message = '
                    <div class="access-alert display-error-alert">
                        You do not have access to the selected line entry.
                    </div>
                ';
            }
        } else {
            $line_no = '';
        }

        if ( 'reject' === $tx_type ) {
            $line_no = '';
        }

        if ( ! empty( $message ) ) {

            // Validation message already prepared.

        } elseif ( ! $department ) {

            $message = '
                <div class="access-alert display-error-alert">
                    Please select a valid department.
                </div>
            ';

        } elseif ( $tx_type === 'send' && ! $send_to_department_id ) {

            $message = '
                <div class="access-alert display-error-alert">
                    Send To Department is required.
                </div>
            ';

        } elseif ( $tx_type === 'send' && ! in_array( $send_to_department_id, $all_department_ids, true ) ) {

            $message = '
                <div class="access-alert display-error-alert">
                    Please select a valid Send To Department.
                </div>
            ';

        } elseif ( $tx_type === 'send' && $send_to_department_id === $dept_id ) {

            $message = '
                <div class="access-alert display-error-alert">
                    You cannot send items to the same department.
                </div>
            ';

        } elseif (
            $tx_type === 'send'
            && 'kg' === $entry_mode
            && empty( $department_send_to_all_kg[ $dept_id ] )
            && ! in_array( $send_to_department_id, $department_send_destinations_kg[ $dept_id ] ?? [], true )
        ) {

            $message = '
                <div class="access-alert display-error-alert">
                    This department is not allowed to send kg items to the selected department.
                </div>
            ';

        } elseif (
            $tx_type === 'send'
            && 'size' === $entry_mode
            && empty( $department_send_to_all[ $dept_id ] )
            && ! in_array( $send_to_department_id, $department_send_destinations[ $dept_id ] ?? [], true )
        ) {

            $message = '
                <div class="access-alert display-error-alert">
                    This department is not allowed to send items to the selected department.
                </div>
            ';

        } elseif (
            $tx_type === 'send_outside_factory'
            && (
                ! in_array( $send_outside_purpose, array_keys( $send_outside_purpose_options ), true )
                || ! in_array( $send_outside_purpose, $allowed_send_outside_purposes, true )
            )
        ) {

            $message = '
                <div class="access-alert display-error-alert">
                    Please select a valid Send Outside Purpose.
                </div>
            ';

        } elseif ( $tx_type === 'send_outside_factory' && '' === $external_organization_name ) {

            $message = '
                <div class="access-alert display-error-alert">
                    External organization name is required.
                </div>
            ';

        } elseif (
            $tx_type === 'receive'
            && (
                ! in_array( $receive_purpose, array_keys( $receive_purpose_options ), true )
                || ! in_array( $receive_purpose, $allowed_receive_purposes, true )
            )
        ) {

            $message = '
                <div class="access-alert display-error-alert">
                    Please select a valid Receive Purpose.
                </div>
            ';

        } elseif ( $tx_type === 'receive' && '' === $external_organization_name ) {

            $message = '
                <div class="access-alert display-error-alert">
                    Receive from organization is required.
                </div>
            ';

        } elseif (
            $tx_type === 'reject'
            && (
                ! in_array( $reject_stage, array_keys( $reject_stage_options ), true )
                || ! in_array( $reject_stage, $allowed_reject_stages, true )
            )
        ) {

            $message = '
                <div class="access-alert display-error-alert">
                    Please select when this item was rejected.
                </div>
            ';

        }
     else {

        $from_dept_id = null;
        $to_dept_id   = null;

        if ( $tx_type === 'send' ) {

            $from_dept_id = $dept_id;
            $to_dept_id   = $send_to_department_id;

        } elseif ( $tx_type === 'send_outside_factory' ) {

            $from_dept_id = $dept_id;

        } elseif ( $tx_type === 'receive' ) {

            $to_dept_id = $dept_id;

        } elseif ( $tx_type === 'produce' ) {

            $to_dept_id = $dept_id;

        } elseif ( $tx_type === 'reject' ) {

            $to_dept_id = $dept_id;

        }

        $items = [];
        $fabric_used_kg = 0.0;
        $yarn_type_id = 0;
        $yarn_used_kg = 0.0;
        $yarn_items = [];
        $receive_compatibility_balances = ( 'receive' === $tx_type && $enforce_receive_limit )
            ? app_nexus_receive_compatibility_balances(
                $wpdb,
                $order_id,
                $receive_purpose,
                $external_organization_name,
                $entry_mode
            )
            : [
                'kg'    => 0.0,
                'sizes' => [],
            ];

        if ( 'kg' === $entry_mode ) {
            $kg_qty = isset( $_POST['fabric_kg_qty'] ) ? round( (float) $_POST['fabric_kg_qty'], 1 ) : 0;
            $process_loss = 'receive' === $tx_type && ! empty( $variance_settings['kg_loss'] )
                ? round( max( 0, (float) ( $_POST['fabric_kg_process_loss'] ?? 0 ) ), 1 )
                : 0.0;
            $process_gain = 'receive' === $tx_type && ! empty( $variance_settings['kg_gain'] )
                ? round( max( 0, (float) ( $_POST['fabric_kg_process_gain'] ?? 0 ) ), 1 )
                : 0.0;
            $compatibility_kg_qty = $kg_qty + $process_loss;
            $kg_stock = $wpdb->get_row(
                $wpdb->prepare(
                    "
                    SELECT
                        o.required_fabric_qty,
                        COALESCE(rec.received_qty,0) AS received_qty,
                        COALESCE(prod.produced_qty,0) AS produced_qty,
                        COALESCE(cutting.fabric_used_kg,0) AS cutting_used_qty,
                        COALESCE(rej.rejected_qty,0) AS rejected_qty,
                        COALESCE(rej.before_rejected_qty,0) AS before_rejected_qty,
                        COALESCE(rej.after_rejected_qty,0) AS after_rejected_qty,
                        COALESCE(sent.sent_qty,0) AS sent_qty,
                        COALESCE(pending_sent.pending_sent_qty,0) AS pending_sent_qty,
                        (
                            COALESCE(rec.received_qty,0)
                            - COALESCE(prod.produced_qty,0)
                            - COALESCE(cutting.fabric_used_kg,0)
                            - COALESCE(rej.before_rejected_qty,0)
                        ) AS pre_production_stock,
                        (
                            COALESCE(prod.produced_qty,0)
                            - COALESCE(rej.after_rejected_qty,0)
                            - COALESCE(sent.sent_qty,0)
                        ) AS current_stock_qty,
                        (
                            COALESCE(prod.produced_qty,0)
                            - COALESCE(rej.after_rejected_qty,0)
                            - COALESCE(sent.sent_qty,0)
                            - COALESCE(pending_sent.pending_sent_qty,0)
                        ) AS balance_qty,
                        (
                            COALESCE(rec.received_qty,0)
                            - COALESCE(cutting.fabric_used_kg,0)
                            - COALESCE(rej.before_rejected_qty,0)
                            - COALESCE(rej.after_rejected_qty,0)
                            - COALESCE(sent.sent_qty,0)
                            - COALESCE(pending_sent.pending_sent_qty,0)
                        ) AS outside_send_balance_qty
                    FROM {$wpdb->prefix}app_orders o
                    LEFT JOIN (
                        SELECT SUM(
                            CASE
                                WHEN tx.tx_type = 'manual_receive'
                                    THEN ti.quantity + ti.process_gain
                                ELSE ti.quantity
                            END
                        ) AS received_qty
                        FROM {$wpdb->prefix}app_transaction_items ti
                        INNER JOIN {$wpdb->prefix}app_transactions tx
                            ON tx.id = ti.transaction_id
                        WHERE tx.order_id = %d
                        AND tx.entry_mode = 'kg'
                        AND (
                            ( tx.tx_type IN ('receive','manual_receive') AND tx.to_dept_id = %d )
                            OR ( tx.tx_type = 'send' AND tx.to_dept_id = %d )
                        )
                        AND tx.status IN ('confirmed','locked')
                    ) rec ON 1=1
                    LEFT JOIN (
                        SELECT SUM(ti.quantity) AS produced_qty
                        FROM {$wpdb->prefix}app_transaction_items ti
                        INNER JOIN {$wpdb->prefix}app_transactions tx
                            ON tx.id = ti.transaction_id
                        WHERE tx.order_id = %d
                        AND tx.entry_mode = 'kg'
                        AND tx.tx_type = 'produce'
                        AND tx.to_dept_id = %d
                        AND tx.status IN ('confirmed','locked')
                    ) prod ON 1=1
                    LEFT JOIN (
                        SELECT SUM(tx.fabric_used_kg) AS fabric_used_kg
                        FROM {$wpdb->prefix}app_transactions tx
                        WHERE tx.order_id = %d
                        AND tx.entry_mode = 'cutting'
                        AND tx.tx_type = 'produce'
                        AND tx.to_dept_id = %d
                        AND tx.status IN ('confirmed','locked')
                    ) cutting ON 1=1
                    LEFT JOIN (
                        SELECT
                            SUM(ti.quantity) AS rejected_qty,
                            SUM(CASE WHEN tx.reject_stage = 'before_production' THEN ti.quantity ELSE 0 END) AS before_rejected_qty,
                            SUM(CASE WHEN tx.reject_stage = 'after_production' OR tx.reject_stage IS NULL THEN ti.quantity ELSE 0 END) AS after_rejected_qty
                        FROM {$wpdb->prefix}app_transaction_items ti
                        INNER JOIN {$wpdb->prefix}app_transactions tx
                            ON tx.id = ti.transaction_id
                        WHERE tx.order_id = %d
                        AND tx.entry_mode = 'kg'
                        AND tx.tx_type = 'reject'
                        AND tx.to_dept_id = %d
                        AND tx.status IN ('confirmed','locked')
                    ) rej ON 1=1
                    LEFT JOIN (
                        SELECT SUM(ti.quantity) AS sent_qty
                        FROM {$wpdb->prefix}app_transaction_items ti
                        INNER JOIN {$wpdb->prefix}app_transactions tx
                            ON tx.id = ti.transaction_id
                        WHERE tx.order_id = %d
                        AND tx.entry_mode = 'kg'
                        AND (
                            tx.tx_type = 'send'
                            OR (
                                tx.tx_type = 'send_outside_factory'
                                AND (
                                    tx.send_outside_purpose = 'shipment'
                                    OR tx.stock_stage = 'post_production'
                                )
                            )
                        )
                        AND tx.from_dept_id = %d
                        AND tx.status IN ('confirmed','locked')
                    ) sent ON 1=1
                    LEFT JOIN (
                        SELECT SUM(ti.quantity) AS pending_sent_qty
                        FROM {$wpdb->prefix}app_transaction_items ti
                        INNER JOIN {$wpdb->prefix}app_transactions tx
                            ON tx.id = ti.transaction_id
                        WHERE tx.order_id = %d
                        AND tx.entry_mode = 'kg'
                        AND (
                            tx.tx_type = 'send'
                            OR (
                                tx.tx_type = 'send_outside_factory'
                                AND (
                                    tx.send_outside_purpose = 'shipment'
                                    OR tx.stock_stage = 'post_production'
                                )
                            )
                        )
                        AND tx.from_dept_id = %d
                        AND tx.status = 'pending'
                    ) pending_sent ON 1=1
                    WHERE o.id = %d
                    AND o.deleted_at IS NULL
                    ",
                    $order_id,
                    $dept_id,
                    $dept_id,
                    $order_id,
                    $dept_id,
                    $order_id,
                    $dept_id,
                    $order_id,
                    $dept_id,
                    $order_id,
                    $dept_id,
                    $order_id,
                    $dept_id,
                    $order_id
                )
            );

            if ( $kg_stock ) {
                $pre_outside_sent_balances = app_nexus_pre_outside_sent_balances( $wpdb, $order_id, $dept_id, $pre_source_purposes );
                $kg_stock->pre_production_stock = max(
                    0.0,
                    (float) $kg_stock->pre_production_stock - (float) $pre_outside_sent_balances['kg']
                );
            }

            if (
                empty( $message )
                && $tx_type === 'receive'
                && $enforce_receive_limit
                && $compatibility_kg_qty > (float) ( $receive_compatibility_balances['kg'] ?? 0 )
            ) {
                $message = '
                    <div style="
                        background:#f8d7da;
                        color:#842029;
                        padding:15px;
                        border-radius:6px;
                        margin-bottom:20px;
                    ">
                        Entry quantity plus process loss cannot exceed the remaining sent outside quantity.
                    </div>
                ';
            }

            if ( empty( $message ) && $process_loss > 0 && $process_gain > 0 ) {
                $message = '<div class="access-alert display-error-alert">Enter either process loss or process gain, not both.</div>';
            }

            if (
                empty( $message )
                &&
                ( $kg_qty > 0 || $process_loss > 0 || $process_gain > 0 )
                && $kg_stock
                && ! (
                    $tx_type === 'receive'
                    && $enforce_receive_limit
                    && $compatibility_kg_qty > (float) ( $receive_compatibility_balances['kg'] ?? 0 )
                )
                && (
                    ! (
                        (
                            $tx_type === 'produce'
                            || ( $tx_type === 'reject' && $reject_stage === 'before_production' )
                        )
                        && (
                            $tx_type === 'produce'
                            ? $enforce_produce_limit
                            : $enforce_reject_limit
                        )
                        && $kg_qty > (float) $kg_stock->pre_production_stock
                    )
                )
                && (
                    ! (
                        (
                            in_array( $tx_type, [ 'send', 'send_outside_factory' ], true )
                            || ( $tx_type === 'reject' && $reject_stage === 'after_production' )
                        )
                        && (
                            'send_outside_factory' === $tx_type
                            ? $enforce_send_outside_factory_limit
                            : ( 'send' === $tx_type ? $enforce_send_limit : $enforce_reject_limit )
                        )
                        && $kg_qty > (float) (
                            'send_outside_factory' === $tx_type && 'pre_production' === $send_outside_stock_stage
                                ? $kg_stock->pre_production_stock
                                : $kg_stock->balance_qty
                        )
                    )
                )
            ) {
                $items[] = [
                    'order_size_id' => 0,
                    'size_label'    => 'Fabric KG',
                    'quantity'      => $kg_qty,
                    'process_loss'  => $process_loss,
                    'process_gain'  => $process_gain,
                ];
            }
        } elseif ( 'cutting' === $entry_mode ) {
            $fabric_used_kg = isset( $_POST['fabric_used_kg'] ) ? round( (float) $_POST['fabric_used_kg'], 1 ) : 0;
            $kg_stock = $wpdb->get_row(
                $wpdb->prepare(
                    "
                    SELECT
                        (
                            COALESCE(rec.received_qty,0)
                            - COALESCE(prod.produced_qty,0)
                            - COALESCE(cutting.fabric_used_kg,0)
                            - COALESCE(rej.before_rejected_qty,0)
                        ) AS pre_production_stock
                    FROM {$wpdb->prefix}app_orders o
                    LEFT JOIN (
                        SELECT SUM(
                            CASE
                                WHEN tx.tx_type = 'manual_receive'
                                    THEN ti.quantity + ti.process_gain
                                ELSE ti.quantity
                            END
                        ) AS received_qty
                        FROM {$wpdb->prefix}app_transaction_items ti
                        INNER JOIN {$wpdb->prefix}app_transactions tx
                            ON tx.id = ti.transaction_id
                        WHERE tx.order_id = %d
                        AND tx.entry_mode = 'kg'
                        AND (
                            ( tx.tx_type IN ('receive','manual_receive') AND tx.to_dept_id = %d )
                            OR ( tx.tx_type = 'send' AND tx.to_dept_id = %d )
                        )
                        AND tx.status IN ('confirmed','locked')
                    ) rec ON 1=1
                    LEFT JOIN (
                        SELECT SUM(ti.quantity) AS produced_qty
                        FROM {$wpdb->prefix}app_transaction_items ti
                        INNER JOIN {$wpdb->prefix}app_transactions tx
                            ON tx.id = ti.transaction_id
                        WHERE tx.order_id = %d
                        AND tx.entry_mode = 'kg'
                        AND tx.tx_type = 'produce'
                        AND tx.to_dept_id = %d
                        AND tx.status IN ('confirmed','locked')
                    ) prod ON 1=1
                    LEFT JOIN (
                        SELECT SUM(tx.fabric_used_kg) AS fabric_used_kg
                        FROM {$wpdb->prefix}app_transactions tx
                        WHERE tx.order_id = %d
                        AND tx.entry_mode = 'cutting'
                        AND tx.tx_type = 'produce'
                        AND tx.to_dept_id = %d
                        AND tx.status IN ('confirmed','locked')
                    ) cutting ON 1=1
                    LEFT JOIN (
                        SELECT SUM(CASE WHEN tx.reject_stage = 'before_production' THEN ti.quantity ELSE 0 END) AS before_rejected_qty
                        FROM {$wpdb->prefix}app_transaction_items ti
                        INNER JOIN {$wpdb->prefix}app_transactions tx
                            ON tx.id = ti.transaction_id
                        WHERE tx.order_id = %d
                        AND tx.entry_mode = 'kg'
                        AND tx.tx_type = 'reject'
                        AND tx.to_dept_id = %d
                        AND tx.status IN ('confirmed','locked')
                    ) rej ON 1=1
                    WHERE o.id = %d
                    AND o.deleted_at IS NULL
                    ",
                    $order_id,
                    $dept_id,
                    $dept_id,
                    $order_id,
                    $dept_id,
                    $order_id,
                    $dept_id,
                    $order_id,
                    $dept_id,
                    $order_id
                )
            );

            if ( $kg_stock ) {
                $pre_outside_sent_balances = app_nexus_pre_outside_sent_balances( $wpdb, $order_id, $dept_id, $pre_source_purposes );
                $kg_stock->pre_production_stock = max(
                    0.0,
                    (float) $kg_stock->pre_production_stock - (float) $pre_outside_sent_balances['kg']
                );
            }

            if ( $fabric_used_kg <= 0 ) {
                $message = '
                    <div style="
                        background:#f8d7da;
                        color:#842029;
                        padding:15px;
                        border-radius:6px;
                        margin-bottom:20px;
                    ">
                        Amount of fabric used (KG) is required.
                    </div>
                ';
            } elseif (
                $kg_stock
                && $enforce_produce_limit
                && $fabric_used_kg > (float) $kg_stock->pre_production_stock
            ) {
                $message = '
                    <div style="
                        background:#f8d7da;
                        color:#842029;
                        padding:15px;
                        border-radius:6px;
                        margin-bottom:20px;
                    ">
                        Amount of fabric used (KG) cannot exceed available fabric for production.
                    </div>
                ';
            }
        } elseif ( 'yarn' === $entry_mode ) {
            $fabric_produced_kg = isset( $_POST['fabric_kg_qty'] ) ? round( (float) $_POST['fabric_kg_qty'], 1 ) : 0;
            $posted_yarn_process_loss = isset( $_POST['fabric_kg_process_loss'] ) ? round( (float) $_POST['fabric_kg_process_loss'], 1 ) : 0;
            $yarn_process_loss = max( 0, $posted_yarn_process_loss );
            $posted_yarn_type_ids = isset( $_POST['yarn_type_id'] ) && is_array( $_POST['yarn_type_id'] )
                ? array_map( 'absint', $_POST['yarn_type_id'] )
                : [];
            $posted_yarn_used = isset( $_POST['yarn_used_kg'] ) && is_array( $_POST['yarn_used_kg'] )
                ? $_POST['yarn_used_kg']
                : [];
            $available_yarn_by_id = [];
            $combined_yarn_items = [];
            $stored_required_yarn_items = (
                function_exists( 'theme_nexus_by_snivertech_order_yarn_requirements_option_key' )
            )
                ? get_option( theme_nexus_by_snivertech_order_yarn_requirements_option_key( $order_id ), [] )
                : [];
            $required_yarn_items = (
                function_exists( 'theme_nexus_by_snivertech_normalize_order_yarn_requirements' )
            )
                ? theme_nexus_by_snivertech_normalize_order_yarn_requirements(
                    is_array( $stored_required_yarn_items ) ? $stored_required_yarn_items : []
                )
                : [];
            $required_yarn_type_ids = array_values( array_unique( array_map(
                'absint',
                array_column( $required_yarn_items, 'yarn_type_id' )
            ) ) );

            foreach ( $yarn_types as $yarn_type ) {
                $available_yarn_by_id[ (int) $yarn_type->id ] = (float) $yarn_type->stock_kg;
            }

            foreach ( $posted_yarn_type_ids as $index => $posted_yarn_type_id ) {
                $posted_qty = round( max( 0, (float) ( $posted_yarn_used[ $index ] ?? 0 ) ), 1 );

                if ( $posted_yarn_type_id <= 0 || $posted_qty <= 0 ) {
                    continue;
                }

                $combined_yarn_items[ $posted_yarn_type_id ] = ( $combined_yarn_items[ $posted_yarn_type_id ] ?? 0.0 ) + $posted_qty;
            }

            foreach ( $combined_yarn_items as $combined_yarn_type_id => $combined_qty ) {
                if ( [] === $required_yarn_type_ids || ! in_array( (int) $combined_yarn_type_id, $required_yarn_type_ids, true ) ) {
                    $message = '<div class="access-alert display-error-alert">Select only yarn types added as required yarn for this order.</div>';
                    break;
                }

                if ( ! isset( $available_yarn_by_id[ $combined_yarn_type_id ] ) ) {
                    $message = '<div class="access-alert display-error-alert">Select active yarn types only.</div>';
                    break;
                }

                if ( $enforce_produce_limit && $combined_qty > $available_yarn_by_id[ $combined_yarn_type_id ] ) {
                    $message = '<div class="access-alert display-error-alert">Yarn used (KG) cannot exceed available yarn stock.</div>';
                    break;
                }

                $yarn_items[] = [
                    'yarn_type_id' => (int) $combined_yarn_type_id,
                    'quantity_kg'  => (float) $combined_qty,
                ];
            }

            $yarn_used_kg = array_sum( array_column( $yarn_items, 'quantity_kg' ) );
            $yarn_type_id = 1 === count( $yarn_items ) ? (int) $yarn_items[0]['yarn_type_id'] : 0;

            if ( empty( $message ) ) {
                if ( [] === $required_yarn_type_ids ) {
                    $message = '<div class="access-alert display-error-alert">No required yarn types found for this order. Add required yarn in Order Entry first.</div>';
                } elseif ( [] === $yarn_items ) {
                    $message = '<div class="access-alert display-error-alert">Enter at least one yarn type and used quantity.</div>';
                } elseif ( $fabric_produced_kg <= 0 ) {
                    $message = '<div class="access-alert display-error-alert">Produced fabric (KG) is required.</div>';
                } elseif ( $posted_yarn_process_loss < -0.05 ) {
                    $message = '<div class="access-alert display-error-alert">Process loss cannot be negative. Produced fabric cannot be greater than yarn used.</div>';
                } elseif ( abs( $yarn_used_kg - $fabric_produced_kg - $yarn_process_loss ) > 0.05 ) {
                    $message = '<div class="access-alert display-error-alert">Total yarn used minus produced fabric minus process loss must be 0.</div>';
                } else {
                    $items[] = [
                        'order_size_id' => 0,
                        'size_label'    => 'Fabric KG',
                        'quantity'      => $fabric_produced_kg,
                        'process_loss'  => $yarn_process_loss,
                        'process_gain'  => 0,
                    ];
                }
            }
        }

        if ( empty( $message ) && ! in_array( $entry_mode, [ 'kg', 'yarn' ], true ) && ! empty( $_POST['size_qty'] ) ) {

            foreach ( $_POST['size_qty'] as $size_id => $qty ) {

                $qty = intval( $qty );
                $process_loss = 'receive' === $tx_type && ! empty( $variance_settings['piece_loss'] )
                    ? max( 0, intval( $_POST['size_process_loss'][ $size_id ] ?? 0 ) )
                    : 0;
                $process_gain = 'receive' === $tx_type && ! empty( $variance_settings['piece_gain'] )
                    ? max( 0, intval( $_POST['size_process_gain'][ $size_id ] ?? 0 ) )
                    : 0;
                $compatibility_qty = $qty + $process_loss;

                if ( $qty <= 0 && $process_loss <= 0 && $process_gain <= 0 ) {
                    continue;
                }

                $size = $wpdb->get_row(
                    $wpdb->prepare(
                        "
                        SELECT

                            s.*,
                            o.required_fabric_qty,
                            COALESCE(odd.extra_pct,0) AS department_extra_pct,
                            CEIL(s.required_qty * COALESCE(odd.extra_pct,0) / 100) AS department_extra_qty,
                            (
                                s.required_qty
                                + CEIL(s.required_qty * COALESCE(odd.extra_pct,0) / 100)
                            ) AS adjusted_required_qty,

                            COALESCE(rec.received_qty,0) AS received_qty,

                            COALESCE(prod.produced_qty,0) AS produced_qty,

                            COALESCE(rej.rejected_qty,0) AS rejected_qty,
                            COALESCE(rej.before_rejected_qty,0) AS before_rejected_qty,
                            COALESCE(rej.after_rejected_qty,0) AS after_rejected_qty,

                            COALESCE(sent.sent_qty,0) AS sent_qty,

                            COALESCE(pending_sent.pending_sent_qty,0) AS pending_sent_qty,

                            (
                                COALESCE(rec.received_qty,0)
                                - COALESCE(prod.size_produced_qty,0)
                                - COALESCE(rej.before_rejected_qty,0)
                            ) AS pre_production_stock,

                            (
                                COALESCE(prod.produced_qty,0)
                                - COALESCE(rej.after_rejected_qty,0)
                                - COALESCE(sent.sent_qty,0)
                            ) AS current_stock_qty,

                            (
                                COALESCE(prod.produced_qty,0)
                                - COALESCE(rej.after_rejected_qty,0)
                                - COALESCE(sent.sent_qty,0)
                                - COALESCE(pending_sent.pending_sent_qty,0)
                            ) AS balance_qty

                        FROM {$wpdb->prefix}app_order_sizes s
                        INNER JOIN {$wpdb->prefix}app_orders o
                            ON o.id = s.order_id

                        LEFT JOIN {$wpdb->prefix}app_order_department_deadlines odd
                            ON odd.order_id = s.order_id
                            AND odd.department_id = %d

                        LEFT JOIN (

                            SELECT
                                COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                                SUM(
                                    CASE
                                        WHEN tx.tx_type = 'manual_receive'
                                            THEN ti.quantity + ti.process_gain
                                        ELSE ti.quantity
                                    END
                                ) AS received_qty

                            FROM {$wpdb->prefix}app_transaction_items ti

                            INNER JOIN {$wpdb->prefix}app_transactions tx
                                ON tx.id = ti.transaction_id

                            LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                                ON size_match.order_id = tx.order_id
                                AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))

                            WHERE (
                                ( tx.tx_type IN ('receive','manual_receive') AND tx.to_dept_id = %d )
                                OR ( tx.tx_type = 'send' AND tx.to_dept_id = %d )
                            )
                            AND tx.status IN ('confirmed','locked')

                            GROUP BY COALESCE(size_match.id, ti.order_size_id)

                        ) rec
                            ON rec.order_size_id = s.id

                        LEFT JOIN (

                            SELECT
                                COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                                SUM(ti.quantity) AS produced_qty,
                                SUM(CASE WHEN tx.entry_mode = 'size' THEN ti.quantity ELSE 0 END) AS size_produced_qty

                            FROM {$wpdb->prefix}app_transaction_items ti

                            INNER JOIN {$wpdb->prefix}app_transactions tx
                                ON tx.id = ti.transaction_id

                            LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                                ON size_match.order_id = tx.order_id
                                AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))

                            WHERE tx.tx_type = 'produce'
                            AND tx.to_dept_id = %d
                            AND tx.status IN ('confirmed','locked')

                            GROUP BY COALESCE(size_match.id, ti.order_size_id)

                        ) prod
                            ON prod.order_size_id = s.id

                        LEFT JOIN (

                            SELECT
                                COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                                SUM(ti.quantity) AS rejected_qty,
                                SUM(
                                    CASE
                                        WHEN tx.reject_stage = 'before_production'
                                            THEN ti.quantity
                                        ELSE 0
                                    END
                                ) AS before_rejected_qty,
                                SUM(
                                    CASE
                                        WHEN tx.reject_stage = 'after_production'
                                            OR tx.reject_stage IS NULL
                                            THEN ti.quantity
                                        ELSE 0
                                    END
                                ) AS after_rejected_qty

                            FROM {$wpdb->prefix}app_transaction_items ti

                            INNER JOIN {$wpdb->prefix}app_transactions tx
                                ON tx.id = ti.transaction_id

                            LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                                ON size_match.order_id = tx.order_id
                                AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))

                            WHERE tx.tx_type = 'reject'
                            AND tx.to_dept_id = %d
                            AND tx.status IN ('confirmed','locked')

                            GROUP BY COALESCE(size_match.id, ti.order_size_id)

                        ) rej
                            ON rej.order_size_id = s.id

                        LEFT JOIN (

                            SELECT
                                COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                                SUM(ti.quantity) AS sent_qty

                            FROM {$wpdb->prefix}app_transaction_items ti

                            INNER JOIN {$wpdb->prefix}app_transactions tx
                                ON tx.id = ti.transaction_id

                            LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                                ON size_match.order_id = tx.order_id
                                AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))

                            WHERE (
                                tx.tx_type = 'send'
                                OR (
                                    tx.tx_type = 'send_outside_factory'
                                    AND (
                                        tx.send_outside_purpose = 'shipment'
                                        OR tx.stock_stage = 'post_production'
                                    )
                                )
                            )
                            AND tx.from_dept_id = %d
                            AND tx.status IN ('confirmed','locked')

                            GROUP BY COALESCE(size_match.id, ti.order_size_id)

                        ) sent
                            ON sent.order_size_id = s.id

                        LEFT JOIN (

                            SELECT
                                COALESCE(size_match.id, ti.order_size_id) AS order_size_id,
                                SUM(ti.quantity) AS pending_sent_qty

                            FROM {$wpdb->prefix}app_transaction_items ti

                            INNER JOIN {$wpdb->prefix}app_transactions tx
                                ON tx.id = ti.transaction_id

                            LEFT JOIN {$wpdb->prefix}app_order_sizes size_match
                                ON size_match.order_id = tx.order_id
                                AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))

                            WHERE (
                                tx.tx_type = 'send'
                                OR (
                                    tx.tx_type = 'send_outside_factory'
                                    AND (
                                        tx.send_outside_purpose = 'shipment'
                                        OR tx.stock_stage = 'post_production'
                                    )
                                )
                            )
                            AND tx.from_dept_id = %d
                            AND tx.status = 'pending'

                            GROUP BY COALESCE(size_match.id, ti.order_size_id)

                        ) pending_sent
                            ON pending_sent.order_size_id = s.id

                        WHERE s.id = %d
                        ",
                        $dept_id,
                        $dept_id,
                        $dept_id,
                        $dept_id,
                        $dept_id,
                        $dept_id,
                        $dept_id,
                        intval( $size_id )
                    )
                );

                if ( ! $size ) {
                    continue;
                }

                $pre_outside_sent_balances = app_nexus_pre_outside_sent_balances( $wpdb, $order_id, $dept_id, $pre_source_purposes );
                $size->pre_production_stock = max(
                    0.0,
                    (float) $size->pre_production_stock - (float) ( $pre_outside_sent_balances['sizes'][ intval( $size_id ) ] ?? 0 )
                );

                if (
                    $tx_type === 'receive'
                    && $enforce_receive_limit
                    && $compatibility_qty > (int) ( $receive_compatibility_balances['sizes'][ intval( $size_id ) ] ?? 0 )
                ) {
                    $message = '
                        <div style="
                            background:#f8d7da;
                            color:#842029;
                            padding:15px;
                            border-radius:6px;
                            margin-bottom:20px;
                        ">
                            Entry quantity plus process loss cannot exceed the remaining sent outside quantity.
                        </div>
                    ';
                    break;
                }

                if ( $process_loss > 0 && $process_gain > 0 ) {
                    $message = '<div class="access-alert display-error-alert">Enter either process loss or process gain for each size, not both.</div>';
                    break;
                }

                if (
                    (
                        $tx_type === 'produce'
                        || ( $tx_type === 'reject' && $reject_stage === 'before_production' )
                    )
                    && 'cutting' !== $entry_mode
                    && (
                        $tx_type === 'produce'
                        ? $enforce_produce_limit
                        : $enforce_reject_limit
                    )
                    && $qty > $size->pre_production_stock
                ) {
                    continue;
                }

                if (
                    (
                        in_array( $tx_type, [ 'send', 'send_outside_factory' ], true )
                        || ( $tx_type === 'reject' && $reject_stage === 'after_production' )
                    )
                    && (
                        'send_outside_factory' === $tx_type
                        ? $enforce_send_outside_factory_limit
                        : ( 'send' === $tx_type ? $enforce_send_limit : $enforce_reject_limit )
                    )
                    && $qty > (
                        'send_outside_factory' === $tx_type && 'pre_production' === $send_outside_stock_stage
                            ? $size->pre_production_stock
                            : $size->balance_qty
                    )
                ) {
                    continue;
                }

                $items[] = [
                    'order_size_id' => intval( $size_id ),
                    'size_label'    => $size->size_label,
                    'quantity'      => $qty,
                    'process_loss'  => $process_loss,
                    'process_gain'  => $process_gain,
                ];
            }
        }

        if ( empty( $message ) && empty( $items ) ) {

            $message = '
                <div style="
                    background:#f8d7da;
                    color:#842029;
                    padding:15px;
                    border-radius:6px;
                    margin-bottom:20px;
                ">
                    Please enter at least one valid quantity, process loss, or process gain.
                </div>
            ';

        } elseif ( empty( $message ) ) {

            $request = new WP_REST_Request( 'POST', '/app-nexus-by_sohan/v1/transactions' );

            $request->set_body_params( [
                'order_id'     => $order_id,
                'from_dept_id' => $from_dept_id,
                'to_dept_id'   => $to_dept_id,
                'tx_type'      => 'receive' === $tx_type ? 'manual_receive' : $tx_type,
                'entry_mode'   => $entry_mode,
                'fabric_used_kg' => $fabric_used_kg,
                'yarn_type_id' => $yarn_type_id,
                'yarn_used_kg' => $yarn_used_kg,
                'yarn_items'   => $yarn_items,
                'line_number'  => $line_no,
                'reject_stage' => 'reject' === $tx_type ? $reject_stage : '',
                'send_outside_purpose' => 'send_outside_factory' === $tx_type ? $send_outside_purpose : '',
                'receive_purpose' => 'receive' === $tx_type ? $receive_purpose : '',
                'external_organization_name' => in_array( $tx_type, [ 'receive', 'send_outside_factory' ], true ) ? $external_organization_name : '',
                'stock_stage'  => 'send_outside_factory' === $tx_type ? $send_outside_stock_stage : ( 'send' === $tx_type ? 'post_production' : '' ),
                'notes'        => $notes,
                'items'        => $items,
            ] );

            if ( 'send' !== $tx_type ) {
                $GLOBALS['app_nexus_by_sohan_auto_confirm_rest_request'] = true;
            }

            $response = rest_do_request( $request );
            unset( $GLOBALS['app_nexus_by_sohan_auto_confirm_rest_request'] );
            $status   = $response->get_status();
            $data     = $response->get_data();

            if ( $status >= 400 ) {

                $message_text = is_array( $data ) && ! empty( $data['message'] )
                    ? $data['message']
                    : 'Could not save report entry.';

                $message = '
                    <div style="
                        background:#f8d7da;
                        color:#842029;
                        padding:15px;
                        border-radius:6px;
                        margin-bottom:20px;
                    ">
                        ' . esc_html( $message_text ) . '
                    </div>
                ';

            } else {

                if ( is_array( $data ) ) {
                    $tx_number = ! empty( $data['tx_number'] ) ? $data['tx_number'] : '';
                } elseif ( is_object( $data ) ) {
                    $tx_number = ! empty( $data->tx_number ) ? $data->tx_number : '';
                } else {
                    $tx_number = '';
                }

                $saved_text = 'send' === $tx_type
                    ? 'Successful.✅\n It will affect stock after the receiving department accepts it.'
                    : ( 'send_outside_factory' === $tx_type
                        ? 'Successful'
                        : 'Report entry saved successfully.' );

                wp_safe_redirect(
                    add_query_arg(
                        [
                            'app_tx_saved'  => '1',
                            'app_tx_type'   => $tx_type,
                            'app_tx_number' => $tx_number,
                        ],
                        remove_query_arg(
                            [ 'app_tx_saved', 'app_tx_type', 'app_tx_number' ],
                            get_permalink()
                        )
                    )
                );
                exit;
            }
        }
    }
    }
}

get_header();

?>

<style>
    .app-head-content {
        margin: auto;
    }
    .app-stock-table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
    }

    .app-no-work-message {
        background: #fff7ed;
        border: 1px solid #fed7aa;
        border-radius: 6px;
        color: #9a3412;
        font-size: 16px;
        font-weight: 700;
        margin: 18px 0;
        padding: 16px 18px;
        text-align: center;
    }

    .app-mb-12 {
        margin-bottom: 12px;
    }

    .app-w-100-p-8 {
        width: 100%;
        padding: 8px;
    }

    .app-yarn-row-actions {
        display: flex;
        width: 100%;
        margin: 26px 0;
        justify-content: flex-end;
    }

    .app-yarn-fabric-summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 14px;
    }

    .app-yarn-fabric-stat {
        min-width: 0;
        padding: 14px 16px;
        border: 1px solid #a6ffce;
        border-radius: 8px;
        background: #ffffff;
        box-shadow: 0 10px 24px rgba(15, 23, 42, .07);
    }

    .app-yarn-fabric-stat.is-needed {
        border-color: #fff8a6;
        background: #fefdf7;
    }

    .app-yarn-fabric-stat__label {
        display: block;
        color: #475569;
        font-size: 12px;
        font-weight: 800;
        line-height: 1.25;
        margin-bottom: 8px;
    }

    .app-yarn-fabric-stat__value {
        display: flex;
        align-items: baseline;
        gap: 7px;
        color: #0f172a;
        font-size: 24px;
        font-weight: 900;
        line-height: 1;
    }

    .app-yarn-fabric-stat__unit {
        color: #64748b;
        font-size: 11px;
        font-weight: 900;
        text-transform: uppercase;
    }

    @media (max-width: 720px) {
        .app-yarn-fabric-summary {
            grid-template-columns: 1fr;
        }

        .app-yarn-fabric-stat__value {
            font-size: 22px;
        }
    }

    .app-add-yarn-row-btn,
    .app-remove-yarn-row {
        min-height: 36px;
        border-radius: 6px;
        border: 1px solid transparent;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
    }

    .app-add-yarn-row-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 0 14px;
        background: #ecfeff;
        border-color: #67e8f9;
        color: #155e75;
    }

    .app-add-yarn-row-btn::before {
        content: "+";
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: #0891b2;
        color: #ffffff;
        line-height: 1;
    }

    .app-add-yarn-row-btn:hover {
        background: #cffafe;
        border-color: #22d3ee;
    }

    .app-produced-fabric-control {
        display: grid;
        gap: 7px;
        min-width: 260px;
        padding: 12px;
        border: 1px solid #85ddff;
        border-radius: 8px;
        background: linear-gradient(135deg, #ffaf64, #ffffff);
    }

    .app-produced-fabric-label {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        color: #0f766e;
        font-size: 13px;
        font-weight: 900;
    }

    .app-produced-fabric-label::after {
        content: "KG";
        display: inline-flex;
        align-items: center;
        min-height: 22px;
        padding: 0 9px;
        border-radius: 999px;
        background: #0f766e;
        color: #ffffff;
        font-size: 11px;
        letter-spacing: .02em;
    }

    .app-produced-fabric-input {
        min-height: 42px;
        border: 1px solid #5eead4;
        border-radius: 7px;
        background: #ffffff;
        color: #0f172a;
        font-size: 17px;
        font-weight: 800;
        outline: none;
    }

    .app-produced-fabric-input:focus {
        border-color: #0f766e;
        box-shadow: 0 0 0 3px rgba(20, 184, 166, .18);
    }


    .app-produced-fabric-control__process-loss {
        max-width: 123px;
        align-self: flex-end;
        margin: 0 15px;
    }

    .app-produced-fabric-control__process-loss .app-produced-fabric-label {
        color: #9b0000;
        font-weight: 600;
        font-size: 13px;
        margin: 0 5px 3px 5px;
    }

    .app-produced-fabric-control__process-loss .app-produced-fabric-input {
        border: 1px solid #8f8f8f;
        background: #f1f5f9;
        color: #b91c1c;
        caret-color: transparent;
        font-size: 14px;
        pointer-events: none;
        user-select: none;
    }

    .app-produced-fabric-control__process-loss .app-produced-fabric-label::after{
        display: none;
    }

    .app-remove-yarn-row {
        padding: 0 12px;
        background: #fff1f2;
        border-color: #fecdd3;
        color: #be123c;
    }

    .app-remove-yarn-row:hover:not(:disabled) {
        background: #ffe4e6;
        border-color: #fda4af;
    }

    .app-add-yarn-row-btn:disabled,
    .app-remove-yarn-row:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    /* Dynamic Text & Badges Colors */
    .app-badge-header {
        display: inline-block;
        background: #01c4c6;
        padding: 8px 15px 5px 15px;
        font-size: 16px;
        margin-bottom: 0px;
        border: 1px solid #8ebebf !important;
        border-bottom: 0 !important;
        color: #fff;
    }

    .app-extra-pct-text {
        color: #b45309;
        font-weight: 600;
    }

    .app-adjusted-req-text {
        color: #166534;
        font-weight: 700;
    }

    /* Info Icon Styling */
    .app-info-icon {
        position: relative;
        display: inline-block;
        margin-left: 6px;
        width: 18px;
        height: 18px;
        line-height: 18px;
        border-radius: 50%;
        background: #2271b1;
        color: #fff;
        text-align: center;
        font-size: 12px;
        cursor: help;
    }
    .app-table-cell {
        border: 1px solid #ccc;
        padding: 10px;
    }
    .app-table-cell:last-child {
        min-width: 100px;
    }
    .app-history-row-item {
        cursor: pointer;
    }
    .app-history-table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
    }
    .app-modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 99999;
        background: rgba(0,0,0,.55);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .app-modal-card {
        width: min(980px, 96vw);
        max-height: 90vh;
        overflow: auto;
        background: #fff;
        border-radius: 6px;
        box-shadow: 0 20px 50px rgba(0,0,0,.25);
        padding: 24px;
    }
    .app-modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 18px;
    }
    .app-modal-title-wrap h2 {
        margin: 0 0 6px;
    }
    .app-modal-subtitle {
        color: #555;
    }
    .app-modal-close-btn {
        border: none;
        background: #842029;
        color: #fff;
        padding: 8px 12px;
        border-radius: 4px;
        cursor: pointer;
    }
    .app-mb-20 {
        margin-bottom: 20px;
    }
    .app-text-left {
        text-align: left;
    }
    .app-w-22 {
        width: 22%;
    }
    .app-text-center {
        text-align: center;
    }
    .app-mt-18 {
        margin-top: 18px;
    }
    .app-mt-6 {
        margin-top: 6px;
    }
    .app-pre-wrap {
        white-space: pre-wrap;
    }
    .display-error-alert {
        background: #f8d7da;
        color: #842029;
        padding: 15px;
        border-radius: 6px;
        margin-bottom: 20px;
    }
    .production-report-container {
        margin: 0;
    }
    .access-alert {
        background: #fff3cd;
        color: #664d03;
        padding: 15px;
        border-radius: 6px;
        margin-bottom: 20px;
    }
    .r-e-p-grid-top-row {
        display: grid;
        gap: 22px;
        align-items: center;
        grid-template-columns: repeat(auto-fit, minmax(357px, 1fr));
    }
    .order-select-input {
        width: 100%;
        max-width: 503px;
        padding: 10px;
        color: #000;
    }
    .button-group-right {
        text-align: right;
    }
    .skew-icon {
        transform: skew(21deg);
    }
    .grid-form-fields {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(241px, 241px));
        gap: 20px;
        margin: 25px 0 30px 0;
    }
    .field-label {
        padding: 0 5px;
    }
    .form-control-select {
        width: 100%;
        padding: 10px;
        margin-top: 3px;
    }
    .notes-textarea {
        width: 100%;
        padding: 10px;
        margin-top: 3px;
    }
    .incoming-transfer-section {
        margin: 60px 0;
    }
    .submit-report-btn {
        --main-color: rgb(46 213 208);
        --main-bg-color: rgb(46 213 206 / 36%);
        --pattern-color: rgba(46, 213, 116, 0.073);
        filter: hue-rotate(0deg);
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.2rem;
        background: radial-gradient(circle, var(--main-bg-color) 0%, rgba(0, 0, 0, 0) 95%), linear-gradient(var(--pattern-color) 1px, transparent 1px), linear-gradient(to right, var(--pattern-color) 1px, transparent 1px);
        background-size: cover, 15px 15px, 15px 15px;
        background-position: center center, center center, center center;
        border-image: radial-gradient(circle, var(--main-color) 0%, rgba(0, 0, 0, 0) 100%) 1;
        border-width: 1px 0 1px 0;
        color: var(--main-color);
        padding: 13px 3rem;
        font-weight: 700;
        font-size: 19px;
        transition: background-size 0.2s ease-in-out;
    }
    .history-wrap-section {
        margin-top: 20px;
    }
    .display-none {
        display: none;
    }

    select{
        border-radius: 6px;
    }

    table tr:nth-child(even) {
        background: #EDF9F9;
    }

    table thead {
        background: #ccfdfd;
    }

    table tr td {
        border: 1px solid #0f757678 !important;
        border-bottom: 0px;
        padding: 3px 10px !important;
    }

    .main-entry-fields-area td input{
        max-width: 200px;
    }

    .incoming-transaction table tr:nth-child(odd) {
        background: linear-gradient(135deg,#2271b1,#00b894);
    }

    .incoming-transaction table tr:nth-child(even) {
        background: linear-gradient(135deg, #367ab1, #21bb9d);
    }

    .incoming-transaction table thead {
        background: none;
    }

    .incoming-transaction table tr td {
        padding: 8px 10px !important;
        border: 1px solid #ffffff5e !important;
    }

    .incoming-transaction table tr:last-child {
        border-bottom: 0px !important;
    }


    .history-button {
        text-decoration: none;
        line-height: 1;
        padding: 0;
        overflow: hidden;
        position: relative;
        background-color: #fff;
        color: #121212;
        cursor: pointer;
        transform: skew(-21deg);
        border: 1px solid #01C4C6;
        margin: 4px 8px 4px 5px;
    }

    .history-button-button-decor {
      position: absolute;
      inset: 0;
      background-color: #01C4C6;
      transform: translateX(-100%);
      transition: transform .3s;
      z-index: 0;
    }

    .history-button-button-content {
        display: flex;
        align-items: center;
        font-weight: 600;
        position: relative;
        overflow: hidden;
    }

    .history-button-button__icon {
        width: 48px;
        height: 40px;
        background-color: #01C4C6;
        display: grid;
        place-items: center;
        color: #fff;
    }

    .history-button-button__text {
        display: inline-block;
        transition: color .2s;
        padding: 2px 1.5rem 2px;
        padding-left: .75rem;
        white-space: nowrap;
        text-overflow: ellipsis;
        transform: skew(
    21deg);
    }

    .history-button:hover .history-button-button__text {
      color: #fff;
    }

    .history-button:hover .history-button-button-decor {
      transform: translate(0);
    }

    .history-button.is-close .history-button-button__icon,
    .history-button.is-close:hover .history-button-button__icon, .history-button.is-close .history-button-button-decor {
      background: #ef8d4b !important;
      color: #fff !important;
    }

    @keyframes app-history-denied-shake {
      0%, 100% { transform: skew(-21deg) translateX(0); }
      20%, 60% { transform: skew(-21deg) translateX(-8px); }
      40%, 80% { transform: skew(-21deg) translateX(8px); }
    }

    .history-button.is-denied {
      animation: app-history-denied-shake .42s ease-in-out;
      border-color: #dc3545 !important;
    }

    .history-button.is-denied .history-button-button__icon,
    .history-button.is-denied:hover .history-button-button__icon,
    .history-button.is-denied .history-button-button-decor {
      background: #dc3545 !important;
      color: #fff !important;
    }

    .app-history-tooltip {
      position: fixed;
      z-index: 100000;
      background: #dc3545;
      color: #fff;
      padding: 8px 12px;
      border-radius: 4px;
      font-size: 13px;
      font-weight: 600;
      box-shadow: 0 8px 22px rgba(0,0,0,.22);
      pointer-events: none;
      max-width: 280px;
      text-align: center;
    }

    .app-history-tooltip::after {
      content: "";
      position: absolute;
      top: 100%;
      left: 50%;
      transform: translateX(-50%);
      border: 7px solid transparent;
      border-top-color: #dc3545;
    }
    .bottom-buttons-area {margin-top:25px;justify-content:center;display:flex;}
    input:hover, input[type=text]:focus, select:focus, select:hover, textarea:focus, textarea:hover {
        background: #f5ffff;
    }
    .app-history-row:hover {
        background: rgb(255 243 205);
    }
    .app_head.app-target-late {
        background: #dc2626 !important;
    }
    .app-target-status {
        min-width: 320px;
        max-width: 520px;
        display: none;
        flex-direction: column;
        gap: 9px;
        margin-left: auto;
    }
    .app-target-status.is-visible {
        display: flex;
    }
    .app-target-timer {
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 24px;
        font-weight: 800;
        line-height: 1;
        text-align: center;
        letter-spacing: 0;
        padding: 5px 0;
    }
    .app-target-caption {
        font-size: 15px;
        text-align: center;
        font-weight: bold;
        text-transform: uppercase;
    }
    .app-leadtime-card {
        display: grid;
        gap: 8px;
        padding: 14px 16px;
        color: #083344;
        background: linear-gradient(135deg, #ecfeff, #ccfbf1);
        border: 1px solid rgba(8,145,178,.18);
        border-radius: 10px;
        box-shadow: 0 14px 30px rgba(8,145,178,.18);
    }
    .app-leadtime-card__eyebrow {
        font-size: 12px;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
        text-align: center;
        color: #0f766e;
    }
    .app-leadtime-card__value {
        font-size: 26px;
        font-weight: 900;
        line-height: 1.05;
        text-align: center;
        color: #134e4a;
    }
    .app-leadtime-card__meta {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        font-size: 12px;
        color: #155e75;
        justify-content: center;
    }
    .app-target-progress-list {
        display: grid;
        gap: 7px;
    }
    .app-target-progress-wrap {
        position: relative;
    }
    .app-target-progress {
        position: relative;
        height: 24px;
        overflow: hidden;
        border-radius: 6px;
        background: rgba(255,255,255,.28);
        box-shadow: inset 0 0 0 1px rgba(255,255,255,.28);
    }
    .app-target-progress__bar {
        position: absolute;
        inset: 0 auto 0 0;
        height: 100%;
        width: 0;
        background: #16a34a;
        transition: width .25s ease;
    }
    .app-target-progress__overfill {
        position: absolute;
        inset: 0 auto 0 0;
        z-index: 2;
        height: 100%;
        width: 0;
        border-radius: 6px;
        background: linear-gradient(90deg,#f97316,#ef4444);
        transition: width .25s ease;
    }
    .app-target-progress__text {
        position: absolute;
        inset: 0;
        z-index: 3;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 8px;
        color: #fff;
        font-size: 12px;
        font-weight: 800;
        line-height: 1;
        text-shadow: 0 1px 2px rgba(0,0,0,.45);
        white-space: nowrap;
    }
    .app-size-progress-dropdown {
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        z-index: 40;
        display: none;
        width: min(420px, 82vw);
        max-height: 320px;
        overflow-y: auto;
        padding: 12px;
        color: #1f2937;
        background: #ffffff;
        border: 1px solid rgba(15,23,42,.14);
        border-radius: 8px;
        box-shadow: 0 18px 44px rgba(15,23,42,.24);
    }
    .app-target-progress-wrap:hover .app-size-progress-dropdown,
    .app-target-progress-wrap:focus-within .app-size-progress-dropdown {
        display: grid;
        gap: 10px;
    }
    .app-size-progress-dropdown::before {
        content: "";
        position: absolute;
        right: 18px;
        top: -7px;
        width: 12px;
        height: 12px;
        transform: rotate(45deg);
        background: #fff;
        border-left: 1px solid rgba(15,23,42,.14);
        border-top: 1px solid rgba(15,23,42,.14);
    }
    .app-size-progress-row {
        display: grid;
        gap: 5px;
    }
    .app-size-progress-row__meta {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        font-size: 12px;
        font-weight: 700;
    }
    .app-size-progress {
        position: relative;
        height: 18px;
        overflow: hidden;
        border-radius: 5px;
        background: #e5e7eb;
    }
    .app-size-progress__bar {
        position: absolute;
        inset: 0 auto 0 0;
        height: 100%;
        background: #16a34a;
    }
    .app-size-progress__overfill {
        position: absolute;
        inset: 0 auto 0 0;
        z-index: 2;
        height: 100%;
        border-radius: 5px;
        background: linear-gradient(90deg,#f97316,#ef4444);
    }
    .app-size-progress__bar.is-incomplete,
    .app-target-progress__bar.is-incomplete {
        background: #f59e0b;
    }
    @media (max-width: 800px) {
        .app_head {
            /*align-items: flex-start;*/
            flex-direction: column;
            /*gap: 14px;*/
        }
        .app-target-status {
            min-width: 0;
            max-width: none;
            width: 100%;
            margin-left: 0;
        }
        .app-target-timer,
        .app-target-caption {
            text-align: center;
        }
    }
</style>

<div class="production-report-container app-main-content">

    <div class="app-page-head app_head">
        <div class="app-page-head__main app-head-flex">
            <i class="fa-regular fa-file-lines app-page-head__icon report-icon"></i>
            <div class="app-page-head__content app-head-content">
                <h1 class="app-page-head__title report-title">Report Entry</h1>
                <p>Enter production details and quantities for the selected order.</p>
            </div>
        </div>
        <div class="app-page-head__actions">
            <div id="app-target-status" class="app-target-status" aria-live="polite"></div>
        </div>
    </div>
    <div class="Message"></div>
    <div class="app-main-content-inner">

    <?php if ( $use_restricted_production_entry_access && empty( $departments ) ) : ?>
        <div class="access-alert">
            You do not have any Production Report Entry access yet. Please contact an administrator.
        </div>
    <?php endif; ?>

    <div class="main-content-area">
        <form method="post" id="app-production-entry-form">

            <?php wp_nonce_field( 'app_production_entry', 'app_production_nonce' ); ?>

            <div class="r-e-p-grid-top-row">
                    <select class="order-select-input"
                            name="order_id"
                            id="order-select"
                            required>

                        <option value="">Select Order</option>

                        <?php foreach ( $orders as $order ) : ?>

                            <option value="<?php echo esc_attr( $order->id ); ?>">
                                <?php echo esc_html( $order->order_number . ' | Ref: ' . ( $order->reference_number ?: '-' ) . ' | ID: ' . $order->id . ( ! empty( $order->buyer_name ) ? ' ~ (' . $order->buyer_name . ')' : '' ) ); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                <div class="button-group-right">
                    <button class="history-button"
                            type="button"
                            id="app-history-button">
                            <span class="history-button-button-decor"></span>
                            <div class="history-button-button-content">
                                <div class="history-button-button__icon">
                                    <i class="fa-solid fa-arrows-rotate skew-icon"></i>
                                </div>
                                <span class="history-button-button__text">History</span>
                            </div>

                    </button>

                    <button class="history-button"
                            type="button"
                            id="app-department-history-button">
                            <span class="history-button-button-decor"></span>
                            <div class="history-button-button-content">
                                <div class="history-button-button__icon">
                                    <i class="fa-solid fa-arrows-spin skew-icon"></i>
                                </div>
                                <span class="history-button-button__text">Department History</span>
                            </div>
                    </button>
                </div>

            </div>

            <div class="grid-form-fields">

                <div>
                    <div class="dropdown-flax-mobile">
                        <label class="field-label"><strong>Current Department</strong></label>

                        <select name="department_id"
                                id="department-select"
                                required
                                class="form-control-select">

                            <option value="">Select Department</option>

                            <?php foreach ( $departments as $dept ) : ?>

                                <option value="<?php echo esc_attr( $dept->id ); ?>">
                                    <?php echo esc_html( $dept->name ); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>
                </div>

                <div>
                    <div class="dropdown-flax-mobile">
                        <label class="field-label"><strong>Transaction Type</strong></label>

                        <select name="tx_type"
                                id="tx-type"
                                required
                                class="form-control-select">

                            <option value="">Select Type</option>

                        </select>
                    </div>
                </div>

                <div id="send-to-wrap" class="display-none">
                    <div class="dropdown-flax-mobile">

                        <label class="field-label"><strong>Send To Department</strong></label>

                        <select name="send_to_department_id"
                                id="send-to-department"
                                class="form-control-select">

                            <option value="">Select Department</option>

                            <?php foreach ( $all_departments as $dept ) : ?>

                                <option value="<?php echo esc_attr( $dept->id ); ?>">
                                    <?php echo esc_html( $dept->name ); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

                <div id="entry-mode-wrap" class="display-none">
                    <div class="dropdown-flax-mobile">

                        <label class="field-label"><strong>Quantity Form</strong></label>

                        <select name="entry_mode"
                                id="entry-mode"
                                class="form-control-select">

                            <option value="size">Size wise quantity</option>
                            <option value="kg">Fabric KG quantity</option>
                            <option value="cutting">Fabric to Piece conversion form</option>
                            <option value="yarn">Yarn to Fabric conversion form</option>

                        </select>
                    </div>

                </div>

                <div id="send-outside-purpose-wrap" class="display-none">
                    <div class="dropdown-flax-mobile">

                        <label class="field-label"><strong id="send-outside-purpose-label">Send Outside Purpose</strong></label>

                        <select name="send_outside_purpose"
                                id="send-outside-purpose"
                                class="form-control-select">

                            <option value="">Select Purpose</option>
                            <?php foreach ( $send_outside_purpose_options as $purpose_key => $purpose_label ) : ?>
                                <option value="<?php echo esc_attr( $purpose_key ); ?>">
                                    <?php echo esc_html( $purpose_label ); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

                <div id="external-organization-wrap" class="display-none">
                    <div class="dropdown-flax-mobile">

                        <label class="field-label"><strong id="external-organization-label">External organization name</strong></label>

                        <select name="external_organization_name"
                                id="external-organization"
                                class="form-control-select">

                            <option value="">Select External organization</option>

                        </select>
                    </div>

                </div>

                <div id="reject-stage-wrap" class="display-none">
                    <div class="dropdown-flax-mobile">

                        <label class="field-label"><strong>Reject Stage</strong></label>

                        <select name="reject_stage"
                                id="reject-stage"
                                class="form-control-select">

                            <option value="">Select Stage</option>
                            <option value="before_production">Before-Production</option>
                            <option value="after_production">After-Production</option>

                        </select>
                    </div>

                </div>

                <div id="line-section" class="display-none">
                    <div class="dropdown-flax-mobile">

                        <label class="field-label"><strong>Line</strong></label>

                        <select name="line_number"
                                id="line-select"
                                class="form-control-select">

                            <option value="">Select Line</option>

                        </select>
                    </div>

                </div>

            </div>
                <div id="incoming-transfer-wrap" class="incoming-transfer-section"></div>
            <div class="main-entry-fields-area">
                <div id="size-table-wrap"></div>

                <div class="main-content-area">

                    <label class="field-label"><strong>Notes</strong></label>

                    <textarea name="notes"
                              rows="3"
                              class="notes-textarea"></textarea>

                </div>

            </div>

            <div class="bottom-buttons-area">
                <button type="submit"
                        name="app_submit_tx"
                        <?php disabled( $use_restricted_production_entry_access && empty( $departments ) ); ?>
                        class="submit-report-btn">
                    Submit Report
                </button>
            </div>

            <div id="app-history-wrap" class="history-wrap-section"></div>

        </form>
    </div>

</div>

</div>

<?php include_once __DIR__ . '/transfer-modal-template.php'; ?>

<script>

const AppEntry = {
    restBase: <?php echo wp_json_encode( esc_url_raw( rest_url( 'app-nexus-by_sohan/v1' ) ) ); ?>,
    nonce: <?php echo wp_json_encode( wp_create_nonce( 'wp_rest' ) ); ?>,
    departmentLines: <?php echo wp_json_encode( $department_lines ); ?>,
    departmentLineAccess: <?php echo wp_json_encode( $department_line_access ); ?>,
    departmentEntryTypes: <?php echo wp_json_encode( $department_entry_types ); ?>,
    departmentEntryModes: <?php echo wp_json_encode( $department_entry_modes ); ?>,
    departmentCompatibilityTypes: <?php echo wp_json_encode( $department_compatibility_types ); ?>,
    departmentViewRequiredQty: <?php echo wp_json_encode( $department_view_required_qty ); ?>,
    departmentTargets: <?php echo wp_json_encode( $department_targets ); ?>,
    departmentTargetProgressAccess: <?php echo wp_json_encode( $department_target_progress_access ); ?>,
    departmentFormStatisticsAccess: <?php echo wp_json_encode( $department_form_statistics_access ); ?>,
    departmentTransferAcceptAccess: <?php echo wp_json_encode( $department_transfer_accept_access ); ?>,
    departmentSendDestinations: <?php echo wp_json_encode( $department_send_destinations ); ?>,
    departmentSendToAll: <?php echo wp_json_encode( $department_send_to_all ); ?>,
    departmentSendDestinationsKg: <?php echo wp_json_encode( $department_send_destinations_kg ); ?>,
    departmentSendToAllKg: <?php echo wp_json_encode( $department_send_to_all_kg ); ?>,
    sendOutsidePurposeOptions: <?php echo wp_json_encode( $send_outside_purpose_options ); ?>,
    departmentSendOutsidePurposes: <?php echo wp_json_encode( $department_send_outside_purposes ); ?>,
    departmentSendOutsidePurposesKg: <?php echo wp_json_encode( $department_send_outside_purposes_kg ); ?>,
    receivePurposeOptions: <?php echo wp_json_encode( $receive_purpose_options ); ?>,
    outsidePurposeVariance: <?php echo wp_json_encode( $outside_purpose_variance ); ?>,
    departmentReceivePurposes: <?php echo wp_json_encode( $department_receive_purposes ); ?>,
    departmentReceivePurposesKg: <?php echo wp_json_encode( $department_receive_purposes_kg ); ?>,
    orderBuyerNames: <?php echo wp_json_encode( $order_buyer_names ); ?>,
    rejectStageOptions: <?php echo wp_json_encode( $reject_stage_options ); ?>,
    departmentRejectStages: <?php echo wp_json_encode( $department_reject_stages ); ?>,
    departmentRejectStagesKg: <?php echo wp_json_encode( $department_reject_stages_kg ); ?>,
    yarnTypes: <?php echo wp_json_encode( $yarn_types ); ?>,
    orderYarnRequirements: <?php echo wp_json_encode( $order_yarn_requirements ); ?>,
    departmentHistoryAccess: <?php echo wp_json_encode( $department_history_access ); ?>,
    departmentDepartmentHistoryAccess: <?php echo wp_json_encode( $department_department_history_access ); ?>,
    externalOrganizations: <?php echo wp_json_encode( array_values( array_filter( array_map( 'sanitize_text_field', (array) get_option( 'app_nexus_by_sohan_external_organizations', [] ) ) ) ) ); ?>,
    success: {
        saved: <?php echo wp_json_encode( isset( $_GET['app_tx_saved'] ) ); ?>,
        type: <?php echo wp_json_encode( sanitize_key( $_GET['app_tx_type'] ?? '' ) ); ?>,
        number: <?php echo wp_json_encode( sanitize_text_field( wp_unslash( $_GET['app_tx_number'] ?? '' ) ) ); ?>
    }
};

if (AppEntry.success.saved) {
    const successText = AppEntry.success.type === 'send'
        ? 'Transfer sent.\nIt will affect stock after the receiving department accepts it.'
        : AppEntry.success.type === 'send_outside_factory'
            ? 'Successful.'
        : 'Report entry saved successfully.';

    alert(successText + '\nTransaction Number: ' + AppEntry.success.number);

    document.querySelector('form')?.reset();

    const cleanUrl = new URL(window.location.href);
    cleanUrl.searchParams.delete('app_tx_saved');
    cleanUrl.searchParams.delete('app_tx_type');
    cleanUrl.searchParams.delete('app_tx_number');
    window.history.replaceState({}, document.title, cleanUrl.toString());
}

async function appRest(path, options = {}) {
    const response = await fetch(AppEntry.restBase + path, {
        ...options,
        headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': AppEntry.nonce,
            ...(options.headers || {})
        },
        body: options.body ? JSON.stringify(options.body) : undefined
    });

    const data = await response.json().catch(() => null);

    if (!response.ok) {
        throw new Error((data && data.message) || response.statusText);
    }

    return data;
}

function formatEntryType(tx, departmentId = '') {
    const labels = {
        receive: 'Receive',
        manual_receive: 'Manual Receive',
        produce: 'Production',
        send: 'Send',
        send_outside_factory: 'Send Outside Factory',
        reject: 'Reject'
    };

    if (
        tx.tx_type === 'send'
        && departmentId
        && String(tx.to_dept_id || '') === String(departmentId)
    ) {
        return 'Receive';
    }

    let label = labels[tx.tx_type] || tx.tx_type || '';

    if (parseFloat(tx.yarn_used_kg || 0) > 0) {
        label += ' (Yarn to Fabric conversion)';
    } else if (tx.entry_mode === 'cutting') {
        label += ' (Fabric to Piece conversion)';
    }

    if (tx.tx_type === 'reject' && tx.reject_stage) {
        label += tx.reject_stage === 'before_production'
            ? ' (Before-Production)'
            : ' (After-Production)';
    }

    if (tx.tx_type === 'send_outside_factory') {
        const purpose = formatSendOutsidePurpose(tx.send_outside_purpose);
        label += purpose ? ` (${purpose})` : '';
    }

    return label;
}

function formatSendOutsidePurpose(value) {
    const labels = AppEntry.sendOutsidePurposeOptions || {};

    return labels[value] || String(value || '')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, letter => letter.toUpperCase());
}

function selectedSendTargetLabel(txType, sendOutsidePurpose) {
    if (txType === 'send_outside_factory') {
        return 'Already Sent Outside to ' + (formatSendOutsidePurpose(sendOutsidePurpose) || 'Purpose');
    }

    if (txType === 'send') {
        const sendToSelect = document.getElementById('send-to-department');
        const selectedOption = sendToSelect?.selectedOptions?.[0];
        const departmentName = selectedOption && selectedOption.value
            ? selectedOption.textContent.trim()
            : 'Department';

        return 'Already Sent to ' + departmentName;
    }

    return 'Already Sent';
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function orderDisplayLabel(row) {
    const parts = [row.order_number || (row.order_id ? '#' + row.order_id : '-')];

    if (row.reference_number) {
        parts.push('Ref: ' + row.reference_number);
    }

    if (row.order_id) {
        parts.push('ID: ' + row.order_id);
    }

    return parts.join(' | ');
}

let appTargetTimerInterval = null;

function toNumber(value) {
    const parsed = parseFloat(value);
    return Number.isFinite(parsed) ? parsed : 0;
}

function formatTargetNumber(value, decimals = 0) {
    return toNumber(value).toLocaleString(undefined, {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function formatCountdown(deadlineDate) {
    if (!deadlineDate) {
        return 'No deadline';
    }

    const deadline = new Date(String(deadlineDate) + 'T23:59:59');
    const diff = deadline.getTime() - Date.now();
    const absolute = Math.abs(diff);
    const totalSeconds = Math.floor(absolute / 1000);
    const days = Math.floor(totalSeconds / 86400);
    const hours = Math.floor((totalSeconds % 86400) / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;
    const time = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;

    return diff < 0 ? `${days}d ${time} Over` : `${days}d ${time}`;
}

function formatDateTime(value) {
    return window.AppDateTime?.formatDateTime(value, '-') || '-';
}

function formatLeadTime(startValue, endValue) {
    if (!startValue || !endValue) {
        return 'Lead time unavailable';
    }

    const start = new Date(String(startValue).replace(' ', 'T'));
    const end = new Date(String(endValue).replace(' ', 'T'));

    if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end.getTime() < start.getTime()) {
        return 'Lead time unavailable';
    }

    let totalMinutes = Math.floor((end.getTime() - start.getTime()) / 60000);
    const days = Math.floor(totalMinutes / (60 * 24));
    totalMinutes -= days * 60 * 24;
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;
    const parts = [];

    if (days) {
        parts.push(`${days}d`);
    }

    if (hours || days) {
        parts.push(`${hours}h`);
    }

    parts.push(`${minutes}m`);

    return parts.join(' ');
}

function calculateTargetProgress(sizes = []) {
    const first = sizes[0] || {};
    const requiredPieces = sizes.reduce((sum, size) => sum + Math.max(0, toNumber(size.required_qty)), 0);
    const pieceSizes = sizes.map(size => {
        const target = Math.max(0, toNumber(size.required_qty));
        const achieved = Math.max(0, size.target_sent_qty === undefined ? toNumber(size.sent_qty) : toNumber(size.target_sent_qty));

        return {
            label: String(size.size_label || ''),
            target,
            achieved,
            cappedAchieved: Math.min(achieved, target),
            pct: target > 0 ? (achieved / target) * 100 : 0,
            isComplete: target <= 0 || achieved >= target
        };
    });
    const pieceTarget = pieceSizes.reduce((sum, size) => sum + size.target, 0) || requiredPieces;
    const pieceAchieved = pieceSizes.reduce((sum, size) => sum + size.achieved, 0);
    const pieceCappedAchieved = pieceSizes.reduce((sum, size) => sum + size.cappedAchieved, 0);
    const pieceComplete = pieceSizes.every(size => size.isComplete);
    const fabricQty = Math.max(0, toNumber(first.required_fabric_qty));
    const kgTarget = fabricQty;
    const kgAchieved = Math.max(0, first.kg_target_sent_qty === undefined ? toNumber(first.kg_sent_qty) : toNumber(first.kg_target_sent_qty));

    return {
        deadlineDate: first.department_deadline_date || '',
        savedStatus: first.department_target_status || '',
        savedCompletedAt: first.department_target_completed_at || '',
        savedRecordedAt: first.department_target_status_recorded_at || '',
        firstActivityAt: first.department_first_activity_at || '',
        completionAt: first.department_last_completion_at || '',
        piece: {
            target: pieceTarget,
            achieved: pieceAchieved,
            pct: pieceTarget > 0 ? (pieceAchieved / pieceTarget) * 100 : 0,
            isComplete: pieceComplete,
            sizes: pieceSizes
        },
        kg: {
            target: kgTarget,
            achieved: kgAchieved,
            pct: kgTarget > 0 ? (kgAchieved / kgTarget) * 100 : 0,
            isComplete: kgTarget <= 0 || kgAchieved >= kgTarget
        }
    };
}

function formatTargetFillupPercent(value) {
    const number = Math.max(0, Number(value || 0));

    if (number > 100) {
        return (Math.abs(number - Math.round(number)) < 0.05 ? String(Math.round(number)) : number.toFixed(1)) + '%';
    }

    return number.toFixed(2) + '%';
}

function targetOutcomeLabel(status) {
    return {
        pass: 'Pass',
        failed: 'Failed',
        failed_incomplete: 'Failed and Incomplete'
    }[status] || '';
}

function renderSizeProgressDropdown(sizes = []) {
    if (!sizes.length) {
        return '';
    }

    const rows = sizes.map(size => {
        const barPct = Math.min(100, Math.max(0, size.pct));
        const overfillPct = Math.min(100, Math.max(0, size.pct - 100));

        return `
        <div class="app-size-progress-row">
            <div class="app-size-progress-row__meta">
                <span>${escapeHtml(size.label || 'Size')}</span>
                <span>${formatTargetNumber(size.achieved, 0)} / ${formatTargetNumber(size.target, 0)}</span>
            </div>
            <div class="app-size-progress">
                <div
                    class="app-size-progress__bar ${size.isComplete ? '' : 'is-incomplete'}"
                    style="width:${barPct.toFixed(2)}%">
                </div>
                <div class="app-size-progress__overfill" style="width:${overfillPct.toFixed(2)}%"></div>
            </div>
        </div>
    `;
    }).join('');

    return `<div class="app-size-progress-dropdown">${rows}</div>`;
}

function renderTargetProgressBar(label, progress, decimals = 0, dropdown = '', displayMode = 'count') {
    const barPct = Math.min(100, Math.max(0, progress.pct));
    const overfillPct = Math.min(100, Math.max(0, progress.pct - 100));
    const displayText = displayMode === 'percent'
        ? `Progress: ${formatTargetFillupPercent(progress.pct)}`
        : `Progress (kg): ${formatTargetNumber(progress.achieved, decimals)} / ${formatTargetNumber(progress.target, decimals)}`;

    return `
        <div class="app-target-progress-wrap">
            <div class="app-target-progress" title="${label}" tabindex="0">
                <div class="app-target-progress__bar ${progress.isComplete ? '' : 'is-incomplete'}" style="width:${barPct.toFixed(2)}%"></div>
                <div class="app-target-progress__overfill" style="width:${overfillPct.toFixed(2)}%"></div>
                <div class="app-target-progress__text">
                    ${displayText}
                </div>
            </div>
            ${dropdown}
        </div>
    `;
}

function renderLeadTimeCard(progress, label = 'Pass') {
    return `
        <div class="app-leadtime-card">
            <div class="app-leadtime-card__value">${escapeHtml(String(label).toUpperCase())}</div>
            <div class="app-leadtime-card__meta">
                <span>${label === 'Pass' ? 'Thank you for doing work on time.' : 'Department has failed to complete the target on time.'}</span>
            </div>
        </div>
    `;
}

function clearTargetStatus() {
    const wrap = document.getElementById('app-target-status');
    const head = document.querySelector('.app_head');

    if (appTargetTimerInterval) {
        clearInterval(appTargetTimerInterval);
        appTargetTimerInterval = null;
    }

    if (wrap) {
        wrap.classList.remove('is-visible');
        wrap.innerHTML = '';
    }

    if (head) {
        head.classList.remove('app-target-late');
    }
}

function renderTargetStatus(sizes = []) {
    const deptId = document.getElementById('department-select')?.value || '';
    const orderId = document.getElementById('order-select')?.value || '';
    const targets = AppEntry.departmentTargets[String(deptId)] || {};
    const canView = !!AppEntry.departmentTargetProgressAccess[String(deptId)];
    const wrap = document.getElementById('app-target-status');
    const head = document.querySelector('.app_head');

    if (appTargetTimerInterval) {
        clearInterval(appTargetTimerInterval);
        appTargetTimerInterval = null;
    }

    if (!wrap || !head || !deptId || !orderId || !canView || (!targets.piece && !targets.kg) || !sizes.length) {
        clearTargetStatus();
        return;
    }

    const progress = calculateTargetProgress(sizes);
    const savedLabel = targetOutcomeLabel(progress.savedStatus);
    if (savedLabel) {
        wrap.innerHTML = renderLeadTimeCard(progress, savedLabel);
        wrap.classList.add('is-visible');
        head.classList.toggle('app-target-late', progress.savedStatus !== 'pass');
        return;
    }

    const completed = (!targets.piece || progress.piece.isComplete)
        && (!targets.kg || progress.kg.isComplete);

    if (completed) {
        wrap.innerHTML = renderLeadTimeCard(progress, 'Pass');
        wrap.classList.add('is-visible');
        head.classList.remove('app-target-late');
        return;
    }

    const bars = [
        targets.piece ? renderTargetProgressBar('Piece', progress.piece, 0, renderSizeProgressDropdown(progress.piece.sizes), 'percent') : '',
        targets.kg ? renderTargetProgressBar('KG', progress.kg, 1) : ''
    ].join('');
    const updateTimer = () => {
        const timer = wrap.querySelector('[data-target-timer]');
        const status = wrap.querySelector('[data-target-status]');
        const deadline = progress.deadlineDate ? new Date(String(progress.deadlineDate) + 'T23:59:59') : null;
        const isLate = !!deadline && Date.now() > deadline.getTime() && !completed;

        if (timer) {
            timer.textContent = formatCountdown(progress.deadlineDate);
        }

        if (status) {
            status.textContent = completed
                ? 'Target Completed'
                : isLate
                    ? 'Failed'
                    : 'Time Left';
        }

        head.classList.toggle('app-target-late', isLate);
    };

    wrap.innerHTML = `
        <div>
            <div class="app-target-caption" data-target-status></div>
            <div class="app-target-timer" data-target-timer>${formatCountdown(progress.deadlineDate)}</div>
            <div class="app-target-progress-list">${bars}</div>
        </div>
    `;
    wrap.classList.add('is-visible');
    updateTimer();
    appTargetTimerInterval = setInterval(updateTimer, 1000);
}

function getSelectedDepartmentName() {
    const departmentSelect = document.getElementById('department-select');
    const selectedOption = departmentSelect?.options[departmentSelect.selectedIndex];

    return (selectedOption?.textContent || 'This department').trim();
}

function departmentHasWorkInOrder(sizes = []) {
    if (!Array.isArray(sizes) || !sizes.length) {
        return false;
    }

    return sizes.some(size => String(size.department_deadline_date || '').trim() !== '');
}

function renderDepartmentNoWorkMessage() {
    const departmentName = escapeHtml(getSelectedDepartmentName());

    return `
        <div class="app-no-work-message">
            ${departmentName} has no work in this order
        </div>
    `;
}

function getHistoryDepartment(tx) {
    if (tx.tx_type === 'send') {
        return `${escapeHtml(tx.from_department_name || tx.from_dept_id || '')} &rarr; ${escapeHtml(tx.to_department_name || tx.to_dept_id || '')}`;
    }

    if (tx.tx_type === 'send_outside_factory') {
        return `${escapeHtml(tx.from_department_name || tx.from_dept_id || '')} &rarr; ${escapeHtml(tx.external_organization_name || 'Outside Factory')}`;
    }

    return escapeHtml(tx.to_department_name || tx.to_dept_id || '');
}

function isDeclinedHistoryTransaction(tx) {
    return tx.is_declined === true || String(tx.is_declined || '') === '1';
}

function historyStatusLabel(tx) {
    return isDeclinedHistoryTransaction(tx)
        ? 'Declined'
        : String(tx.status || '');
}

function renderHistoryRows(rows, options = {}) {
    const wrap = document.getElementById('app-history-wrap');
    const isDepartmentHistory = options.scope === 'department';
    const title = isDepartmentHistory
        ? 'Department Transactions History (Last 5)'
        : 'Transactions History (Last 3)';

    if (!rows.length) {
        wrap.innerHTML = '<p>No history found.</p>';
        return;
    }

    const tableRows = rows.map(tx => {
        const department = getHistoryDepartment(tx);
        const line = tx.line_number ? `<br><small>Line: ${escapeHtml(tx.line_number)}</small>` : '';

        return `
            <tr class="app-history-row app-history-row-item"
                data-id="${escapeHtml(tx.id)}"
                data-scope="${escapeHtml(options.scope || 'user')}"
                data-department-id="${escapeHtml(options.departmentId || '')}">
                <td class="app-table-cell">${escapeHtml(tx.tx_number)}</td>
                <td class="app-table-cell">${escapeHtml(orderDisplayLabel(tx))}</td>
                <td class="app-table-cell">${escapeHtml(formatEntryType(tx, options.departmentId))}${line}</td>
                <td class="app-table-cell">${department}</td>
                ${isDepartmentHistory ? `
                    <td class="app-table-cell">${escapeHtml(tx.created_by_name || tx.created_by || '')}</td>
                ` : ``}
                <td class="app-table-cell">
                    ${escapeHtml(tx.total_qty || 0)}
                    ${parseFloat(tx.fabric_used_kg || 0) > 0 ? `<br><small>Fabric: ${escapeHtml(parseFloat(tx.fabric_used_kg || 0).toFixed(1))} KG</small>` : ''}
                    ${parseFloat(tx.yarn_used_kg || 0) > 0 ? `<br><small>Yarn used: ${escapeHtml(parseFloat(tx.yarn_used_kg || 0).toFixed(1))} KG</small>` : ''}
                </td>
                <td class="app-table-cell">${escapeHtml(historyStatusLabel(tx))}</td>
                <td class="app-table-cell">${escapeHtml(formatDateTime(tx.created_at))}</td>
            </tr>
        `;
    }).join('');

    wrap.innerHTML = `
        <h2 class="app-badge-header">${title}</h2>
        <div style="overflow-x: auto;">
            <table class="app-history-table">
                <thead>
                    <tr>
                        <th class="app-table-cell">Transaction</th>
                        <th class="app-table-cell">Order</th>
                        <th class="app-table-cell">Type</th>
                        <th class="app-table-cell">Department</th>
                        ${isDepartmentHistory ? `
                            <th class="app-table-cell">User</th>
                        ` : ``}
                        <th class="app-table-cell">Total Qty</th>
                        <th class="app-table-cell">Status</th>
                        <th class="app-table-cell">Created At</th>
                    </tr>
                </thead>
                <tbody>${tableRows}</tbody>
            </table>
        </div>
    `;
}

function showHistoryModal(data) {
    document.getElementById('app-history-modal')?.remove();

    const department = getHistoryDepartment(data);
    const line = data.line_number || '';
    const totalQty = (data.items || []).reduce(
        (sum, item) => sum + (parseFloat(item.quantity) || 0),
        0
    );
    const isKgEntry = data.entry_mode === 'kg';
    const isCuttingEntry = data.entry_mode === 'cutting';
    const isYarnConversion = parseFloat(data.yarn_used_kg || 0) > 0;
    const isManualReceive = data.tx_type === 'manual_receive';
    const isDeclinedTransfer = isDeclinedHistoryTransaction(data);
    const unitLabel = (isKgEntry || isYarnConversion) ? 'KG' : 'Qty';
    const detailTitle = isYarnConversion ? 'Yarn to Fabric conversion form Details' : (isKgEntry ? 'Fabric KG Transaction Details' : (isCuttingEntry ? 'Fabric to Piece conversion form Details' : 'Size Wise Transaction Details'));
    const totalProcessLoss = (data.items || []).reduce(
        (sum, item) => sum + (parseFloat(item.process_loss) || 0),
        0
    );
    const totalQtyText = (isKgEntry || isYarnConversion) ? totalQty.toFixed(1) : totalQty.toFixed(0);
    const fabricUsedKgText = parseFloat(data.fabric_used_kg || 0).toFixed(1);
    const yarnUsedKgText = parseFloat(data.yarn_used_kg || 0).toFixed(1);
    const yarnMixText = Array.isArray(data.yarn_items) && data.yarn_items.length
        ? data.yarn_items.map(item => `${item.yarn_name || 'Yarn'}: ${(parseFloat(item.quantity_kg || 0)).toFixed(1)} KG`).join(', ')
        : `${yarnUsedKgText} KG`;
    const yarnRows = Array.isArray(data.yarn_items) && data.yarn_items.length
        ? data.yarn_items.map(item => `
            <tr>
                <td class="app-table-cell">${escapeHtml(item.yarn_name || 'Yarn')}</td>
                <td class="app-table-cell">${escapeHtml((parseFloat(item.quantity_kg || 0)).toFixed(1))} KG</td>
            </tr>
        `).join('')
        : `
            <tr>
                <td colspan="2" class="app-table-cell app-text-center">No yarn use details found.</td>
            </tr>
        `;
    const items = (data.items || []).map(item => `
        <tr>
            <td class="app-table-cell">${escapeHtml(item.size_label)}</td>
            <td class="app-table-cell">${escapeHtml((isKgEntry || isYarnConversion) ? (parseFloat(item.quantity || 0)).toFixed(1) : parseInt(item.quantity || 0, 10))}</td>
            ${isManualReceive || isYarnConversion ? `<td class="app-table-cell">${escapeHtml((isKgEntry || isYarnConversion) ? (parseFloat(item.process_loss || 0)).toFixed(1) : parseInt(item.process_loss || 0, 10))}</td>` : ''}
            ${isManualReceive ? `<td class="app-table-cell">${escapeHtml(isKgEntry ? (parseFloat(item.process_gain || 0)).toFixed(1) : parseInt(item.process_gain || 0, 10))}</td>` : ''}
            <td class="app-table-cell">${escapeHtml(formatDateTime(item.created_at))}</td>
        </tr>
    `).join('');
    const sendOutsideRows = data.tx_type === 'send_outside_factory' || isManualReceive
        ? `
            <tr>
                <th class="app-table-cell app-text-left">${isManualReceive ? 'Receive Purpose' : 'Send Outside Purpose'}</th>
                <td class="app-table-cell">${escapeHtml(formatSendOutsidePurpose(data.send_outside_purpose) || 'N/A')}</td>
                <th class="app-table-cell app-text-left">${isManualReceive ? 'Receive from organization' : 'External organization name'}</th>
                <td class="app-table-cell">${escapeHtml(data.external_organization_name || 'N/A')}</td>
            </tr>
        `
        : '';

    document.body.insertAdjacentHTML('beforeend', `
        <div id="app-history-modal" class="app-modal-overlay">
            <div class="app-modal-card">
                <div class="app-modal-header">
                    <div class="app-modal-title-wrap">
                        <h2>${escapeHtml(data.tx_number)}</h2>
                        <div class="app-modal-subtitle">${escapeHtml(formatEntryType(data, data.history_department_id || ''))}</div>
                    </div>
                    <button type="button" id="app-history-modal-close" class="app-modal-close-btn">
                        Close
                    </button>
                </div>

                <table class="app-history-table app-mb-20">
                    <tbody>
                        <tr>
                            <th class="app-table-cell app-text-left app-w-22">Order</th>
                            <td class="app-table-cell">${escapeHtml(orderDisplayLabel(data))}</td>
                            <th class="app-table-cell app-text-left app-w-22">Buyer</th>
                            <td class="app-table-cell">${escapeHtml(data.buyer_name || '')}</td>
                        </tr>
                        <tr>
                            <th class="app-table-cell app-text-left">Department</th>
                            <td class="app-table-cell">${department}</td>
                            <th class="app-table-cell app-text-left">Entry By Line</th>
                            <td class="app-table-cell">${escapeHtml(line || 'N/A')}</td>
                        </tr>
                        ${sendOutsideRows}
                        ${isYarnConversion ? `
                        <tr>
                            <th class="app-table-cell app-text-left">Yarn used</th>
                            <td class="app-table-cell">${escapeHtml(yarnMixText)}</td>
                            <th class="app-table-cell app-text-left">Process loss</th>
                            <td class="app-table-cell">${escapeHtml(totalProcessLoss.toFixed(1))} KG</td>
                        </tr>
                        ` : ''}
                        <tr>
                            <th class="app-table-cell app-text-left">Status</th>
                            <td class="app-table-cell">${escapeHtml(historyStatusLabel(data))}</td>
                            <th class="app-table-cell app-text-left">${isCuttingEntry ? 'Total Pieces' : `Total ${unitLabel}`}</th>
                            <td class="app-table-cell">
                                ${escapeHtml(totalQtyText)}
                                ${isCuttingEntry ? `<br><strong>Fabric used:</strong> ${escapeHtml(fabricUsedKgText)} KG` : ''}
                            </td>
                        </tr>
                        <tr>
                            <th class="app-table-cell app-text-left">Created By</th>
                            <td class="app-table-cell">${escapeHtml(data.created_by_name || data.created_by || '')}</td>
                            <th class="app-table-cell app-text-left">Created At</th>
                            <td class="app-table-cell">${escapeHtml(formatDateTime(data.created_at))}</td>
                        </tr>
                        ${isDeclinedTransfer ? `
                            <tr>
                                <th class="app-table-cell app-text-left">Declined By</th>
                                <td class="app-table-cell">${escapeHtml(data.declined_by_name || 'N/A')}</td>
                                <th class="app-table-cell app-text-left">Decline Time</th>
                                <td class="app-table-cell">${escapeHtml(formatDateTime(data.declined_at, '-'))}</td>
                            </tr>
                        ` : `
                            <tr>
                                <th class="app-table-cell app-text-left">Confirmed By</th>
                                <td class="app-table-cell">${escapeHtml(data.confirmed_by_name || data.confirmed_by || '')}</td>
                                <th class="app-table-cell app-text-left">Confirmed At</th>
                                <td class="app-table-cell">${escapeHtml(formatDateTime(data.confirmed_at, '-'))}</td>
                            </tr>
                        `}
                    </tbody>
                </table>

                <h3>${detailTitle}</h3>
                <table class="app-history-table">
                    <thead>
                        <tr>
                            <th class="app-table-cell">${isYarnConversion ? 'Target' : 'Size'}</th>
                            <th class="app-table-cell">${unitLabel}</th>
                            ${isManualReceive || isYarnConversion ? '<th class="app-table-cell">Process Loss</th>' : ''}
                            ${isManualReceive ? '<th class="app-table-cell">Process Gain</th>' : ''}
                            <th class="app-table-cell">At Time</th>
                        </tr>
                    </thead>
                    <tbody>${items || `
                        <tr>
                            <td colspan="${isManualReceive ? 5 : (isYarnConversion ? 4 : 3)}" class="app-table-cell app-text-center">No size items found.</td>
                        </tr>
                    `}</tbody>
                </table>

                ${isYarnConversion ? `
                    <h3 class="app-mt-18">Yarn used details</h3>
                    <table class="app-history-table">
                        <thead>
                            <tr>
                                <th class="app-table-cell">Yarn type</th>
                                <th class="app-table-cell">Used yarn</th>
                            </tr>
                        </thead>
                        <tbody>${yarnRows}</tbody>
                    </table>
                ` : ''}

                <div class="app-mt-18">
                    <strong>Notes:</strong>
                    <div class="app-mt-6 app-pre-wrap">${escapeHtml(data.notes || '')}</div>
                </div>
            </div>
        </div>
    `);
}

function setHistoryButtonText(button, text) {
    const textNode = button.querySelector('.history-button-button__text');

    if (textNode) {
        textNode.textContent = text;
    } else {
        button.textContent = text;
    }
}

function setHistoryButtonState(button, isClose) {
    const iconWrap = button.querySelector('.history-button-button__icon');
    const originalIcon = button.dataset.originalIcon || (iconWrap ? iconWrap.innerHTML : '');

    if (!button.dataset.originalIcon) {
        button.dataset.originalIcon = originalIcon;
    }

    if (iconWrap) {
        iconWrap.innerHTML = isClose
            ? '<i class="fa-solid fa-xmark" style="transform: skew(21deg);"></i>'
            : button.dataset.originalIcon;
    }

    button.classList.toggle('is-close', isClose);
}

function denyHistoryAccess(button, message) {
    button.classList.remove('is-denied');
    void button.offsetWidth;
    button.classList.add('is-denied');

    document.querySelectorAll('.app-history-tooltip').forEach(tooltip => tooltip.remove());

    const tooltip = document.createElement('div');
    tooltip.className = 'app-history-tooltip';
    tooltip.textContent = message;
    document.body.appendChild(tooltip);

    const buttonRect = button.getBoundingClientRect();
    const tooltipRect = tooltip.getBoundingClientRect();
    const top = Math.max(10, buttonRect.top - tooltipRect.height - 12);
    const left = Math.min(
        window.innerWidth - tooltipRect.width - 10,
        Math.max(10, buttonRect.left + (buttonRect.width / 2) - (tooltipRect.width / 2))
    );

    tooltip.style.top = top + 'px';
    tooltip.style.left = left + 'px';

    window.setTimeout(() => {
        button.classList.remove('is-denied');
        tooltip.remove();
    }, 650);
}

function setHistoryMode(isOpen, activeButton = null) {
    document.querySelectorAll('.main-entry-fields-area, .bottom-buttons-area').forEach(element => {
        element.style.display = isOpen ? 'none' : '';
    });

    const historyWrap = document.getElementById('app-history-wrap');
    historyWrap.style.display = isOpen ? 'block' : 'none';

    const historyButton = document.getElementById('app-history-button');
    const departmentHistoryButton = document.getElementById('app-department-history-button');

    historyButton.dataset.historyOpen = isOpen && activeButton === historyButton ? '1' : '0';
    departmentHistoryButton.dataset.historyOpen = isOpen && activeButton === departmentHistoryButton ? '1' : '0';

    setHistoryButtonState(historyButton, isOpen && activeButton === historyButton);
    setHistoryButtonState(departmentHistoryButton, isOpen && activeButton === departmentHistoryButton);

    setHistoryButtonText(
        historyButton,
        isOpen && activeButton === historyButton ? 'Close' : 'History'
    );
    setHistoryButtonText(
        departmentHistoryButton,
        isOpen && activeButton === departmentHistoryButton ? 'Close' : 'Department History'
    );

    if (!isOpen) {
        historyWrap.innerHTML = '';
    }
}

document.getElementById('app-history-button')
.addEventListener('click', async function() {
    const button = this;
    const wrap = document.getElementById('app-history-wrap');
    const deptId = document.getElementById('department-select').value;

    if (button.dataset.historyOpen === '1') {
        setHistoryMode(false);
        return;
    }

    if (!deptId) {
        alert('Please select a department first.');
        return;
    }

    if (!AppEntry.departmentHistoryAccess[String(deptId)]) {
        denyHistoryAccess(button, 'You do not have permission to see this history.');
        return;
    }

    button.disabled = true;
    setHistoryButtonText(button, 'Loading...');
    setHistoryMode(true, button);
    wrap.innerHTML = '<p>Loading history...</p>';

    try {
        const response = await fetch(
            window.location.pathname
            + '?app_history_ajax=1&department_id='
            + encodeURIComponent(deptId)
        );
        const data = await response.json();

        if (!response.ok) {
            throw new Error((data && data.data && data.data.message) || 'Could not load history.');
        }

        renderHistoryRows(Array.isArray(data) ? data : [], {
            scope: 'user',
            departmentId: deptId
        });
    } catch (err) {
        wrap.innerHTML = `<p style="color:#842029">${err.message}</p>`;
    } finally {
        button.disabled = false;
        setHistoryButtonText(button, button.dataset.historyOpen === '1' ? 'Close' : 'History');
    }
});

document.getElementById('app-department-history-button')
.addEventListener('click', async function() {
    const button = this;
    const wrap = document.getElementById('app-history-wrap');
    const deptId = document.getElementById('department-select').value;

    if (button.dataset.historyOpen === '1') {
        setHistoryMode(false);
        return;
    }

    if (!deptId) {
        alert('Please select a department first.');
        return;
    }

    if (!AppEntry.departmentDepartmentHistoryAccess[String(deptId)]) {
        denyHistoryAccess(button, 'You do not have permission to see this department history.');
        return;
    }

    button.disabled = true;
    setHistoryButtonText(button, 'Loading...');
    setHistoryMode(true, button);
    wrap.innerHTML = '<p>Loading department history...</p>';

    try {
        const response = await fetch(
            window.location.pathname
            + '?app_history_ajax=1&history_scope=department&department_id='
            + encodeURIComponent(deptId)
        );
        const data = await response.json();

        if (!response.ok) {
            throw new Error((data && data.data && data.data.message) || 'Could not load department history.');
        }

        renderHistoryRows(Array.isArray(data) ? data : [], {
            scope: 'department',
            departmentId: deptId
        });
    } catch (err) {
        wrap.innerHTML = `<p style="color:#842029">${escapeHtml(err.message)}</p>`;
    } finally {
        button.disabled = false;
        setHistoryButtonText(button, button.dataset.historyOpen === '1' ? 'Close' : 'Department History');
    }
});

document.addEventListener('click', async function(event) {
    const row = event.target.closest('.app-history-row');

    if (!row) {
        return;
    }

    const originalBackground = row.style.background;
    row.style.background = '#fff3cd';

    try {
        const query = new URLSearchParams({
            app_history_ajax: '1',
            transaction_id: row.dataset.id,
            history_scope: row.dataset.scope || 'user'
        });

        if (row.dataset.departmentId) {
            query.set('department_id', row.dataset.departmentId);
        }

        const response = await fetch(window.location.pathname + '?' + query.toString());
        const data = await response.json();

        if (!response.ok) {
            throw new Error((data && data.data && data.data.message) || 'Could not load transaction details.');
        }

        data.history_department_id = row.dataset.departmentId || '';
        showHistoryModal(data);
    } catch (err) {
        alert(err.message);
    } finally {
        row.style.background = originalBackground;
    }
});

document.addEventListener('click', function(event) {
    if (
        event.target.id === 'app-history-modal'
        || event.target.id === 'app-history-modal-close'
    ) {
        document.getElementById('app-history-modal')?.remove();
    }
});

function autoSelectSingleOption(select, shouldDispatchChange = false) {
    if (!select) {
        return false;
    }

    const options = Array.from(select.options).filter(option => option.value !== '');

    if (options.length === 1 && !select.value) {
        select.value = options[0].value;

        if (shouldDispatchChange) {
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        return true;
    }

    return false;
}

let receiveOrganizationRequestId = 0;
let departmentStockRequestId = 0;

function resetTransactionDependentFields(resetLine = true) {
    receiveOrganizationRequestId++;

    document.getElementById('send-to-department').value = '';
    document.getElementById('send-outside-purpose').value = '';
    document.getElementById('external-organization').value = '';
    document.getElementById('reject-stage').value = '';

    if (resetLine) {
        document.getElementById('line-select').value = '';
    }
}

function syncSendToDepartmentOptions() {
    const deptId = document.getElementById('department-select').value;
    const sendToSelect = document.getElementById('send-to-department');
    const entryMode = document.getElementById('entry-mode').value || 'size';
    const previousValue = sendToSelect.value;
    const sendToAll = entryMode === 'kg'
        ? !!AppEntry.departmentSendToAllKg[String(deptId)]
        : !!AppEntry.departmentSendToAll[String(deptId)];
    const allowedDestinations = (
        entryMode === 'kg'
            ? AppEntry.departmentSendDestinationsKg[String(deptId)]
            : AppEntry.departmentSendDestinations[String(deptId)]
    ) || [];
    const allowedDestinationIds = allowedDestinations.map(id => String(id));

    Array.from(sendToSelect.options).forEach(option => {
        if (option.value === '') {
            option.hidden = false;
            option.disabled = false;
            return;
        }

        const isCurrentDepartment = option.value === String(deptId);
        const isAllowedDestination = sendToAll || allowedDestinationIds.includes(option.value);
        option.hidden = isCurrentDepartment || !isAllowedDestination;
        option.disabled = isCurrentDepartment || !isAllowedDestination;
    });

    if (
        previousValue === String(deptId)
        || (
            previousValue
            && !sendToAll
            && !allowedDestinationIds.includes(previousValue)
        )
    ) {
        sendToSelect.value = '';
    } else if (
        previousValue
        && Array.from(sendToSelect.options).some(
            option => option.value === previousValue && !option.disabled
        )
    ) {
        sendToSelect.value = previousValue;
    }

    if (sendToSelect.required) {
        autoSelectSingleOption(sendToSelect, true);
    }
}

function syncSendOutsidePurposeOptions() {
    const txType = document.getElementById('tx-type').value;
    const purposeLabel = document.getElementById('send-outside-purpose-label');

    if (txType !== 'send_outside_factory' && txType !== 'receive') {
        document.getElementById('send-outside-purpose').value = '';

        document.getElementById('external-organization-wrap').style.display = 'none';
        document.getElementById('external-organization').required = false;
        document.getElementById('external-organization').value = '';

        return;
    }

    const deptId = document.getElementById('department-select').value;
    const purposeSelect = document.getElementById('send-outside-purpose');
    const entryMode = document.getElementById('entry-mode').value || 'size';
    const previousValue = purposeSelect.value;
    const isReceive = txType === 'receive';
    const options = isReceive
        ? (AppEntry.receivePurposeOptions || {})
        : (AppEntry.sendOutsidePurposeOptions || {});
    const allowedPurposes = isReceive
        ? (
            entryMode === 'kg'
                ? AppEntry.departmentReceivePurposesKg[String(deptId)]
                : AppEntry.departmentReceivePurposes[String(deptId)]
        ) || Object.keys(options)
        : (
            entryMode === 'kg'
                ? AppEntry.departmentSendOutsidePurposesKg[String(deptId)]
                : AppEntry.departmentSendOutsidePurposes[String(deptId)]
        ) || Object.keys(options);

    if (purposeLabel) {
        purposeLabel.textContent = isReceive ? 'Receive Purpose' : 'Send Outside Purpose';
    }

    purposeSelect.innerHTML = `<option value="">${isReceive ? 'Select Receive Purpose' : 'Select Purpose'}</option>`;

    allowedPurposes.forEach(purpose => {
        if (!Object.prototype.hasOwnProperty.call(options, purpose)) {
            return;
        }

        const option = document.createElement('option');
        option.value = purpose;
        option.textContent = options[purpose];
        purposeSelect.appendChild(option);
    });

    if (
        previousValue
        && Array.from(purposeSelect.options).some(option => option.value === previousValue)
    ) {
        purposeSelect.value = previousValue;
    } else {
        purposeSelect.value = '';
        autoSelectSingleOption(purposeSelect, true);
    }
}

function syncRejectStageOptions() {
    if (document.getElementById('tx-type').value !== 'reject') {
        document.getElementById('reject-stage').value = '';
        return;
    }

    const deptId = document.getElementById('department-select').value;
    const rejectStageSelect = document.getElementById('reject-stage');
    const entryMode = document.getElementById('entry-mode').value || 'size';
    const previousValue = rejectStageSelect.value;
    const options = AppEntry.rejectStageOptions || {};
    const allowedStages = (
        entryMode === 'kg'
            ? AppEntry.departmentRejectStagesKg[String(deptId)]
            : AppEntry.departmentRejectStages[String(deptId)]
    ) || Object.keys(options);

    rejectStageSelect.innerHTML = '<option value="">Select Reject Stage</option>';

    allowedStages.forEach(stage => {
        if (!Object.prototype.hasOwnProperty.call(options, stage)) {
            return;
        }

        const option = document.createElement('option');
        option.value = stage;
        option.textContent = options[stage];
        rejectStageSelect.appendChild(option);
    });

    if (
        previousValue
        && Array.from(rejectStageSelect.options).some(option => option.value === previousValue)
    ) {
        rejectStageSelect.value = previousValue;
    } else {
        rejectStageSelect.value = '';
        autoSelectSingleOption(rejectStageSelect, true);
    }
}

function syncHistoryButtons() {
    const deptId = document.getElementById('department-select').value;
    const historyButton = document.getElementById('app-history-button');
    const departmentHistoryButton = document.getElementById('app-department-history-button');

    historyButton.style.display = 'inline-block';
    departmentHistoryButton.style.display = 'inline-block';
}

function updateTransactionTypeDropdown() {
    const deptId = document.getElementById('department-select').value;
    const txTypeSelect = document.getElementById('tx-type');
    const allowedTypes = AppEntry.departmentEntryTypes[String(deptId)] || [];
    const typeLabels = {
        receive: 'Receive',
        produce: 'Production',
        send: 'Send',
        send_outside_factory: 'Send Outside Factory',
        reject: 'Reject'
    };
    const previousValue = txTypeSelect.value;

    txTypeSelect.innerHTML = '<option value="">Select Type</option>';

    allowedTypes.forEach(type => {
        const option = document.createElement('option');
        option.value = type;
        option.textContent = typeLabels[type] || type;
        txTypeSelect.appendChild(option);
    });

    if (allowedTypes.includes(previousValue)) {
        txTypeSelect.value = previousValue;
    } else {
        autoSelectSingleOption(txTypeSelect, true);
    }

    updateEntryModeDropdown();
}

function updateEntryModeDropdown() {
    const deptId = document.getElementById('department-select').value;
    const txType = document.getElementById('tx-type').value;
    const entryModeWrap = document.getElementById('entry-mode-wrap');
    const entryModeSelect = document.getElementById('entry-mode');
    const modes = (AppEntry.departmentEntryModes[String(deptId)] || {})[txType] || [];
    const previousValue = entryModeSelect.value;

    entryModeSelect.innerHTML = '';

    modes.forEach(mode => {
        const option = document.createElement('option');
        option.value = mode;
        option.textContent = mode === 'kg'
            ? 'Fabric KG quantity'
            : (mode === 'cutting' ? 'Fabric to Piece conversion form' : (mode === 'yarn' ? 'Yarn to Fabric conversion form' : 'Size wise quantity'));
        entryModeSelect.appendChild(option);
    });

    if (modes.includes(previousValue)) {
        entryModeSelect.value = previousValue;
    } else if (modes.length) {
        entryModeSelect.value = modes[0];
    } else {
        entryModeSelect.innerHTML = '<option value="size">Size wise quantity</option>';
        entryModeSelect.value = 'size';
    }

    entryModeWrap.style.display = modes.length > 1 ? 'block' : 'none';
}

function updateLineDropdown() {
    const deptId = document.getElementById('department-select').value;
    const txType = document.getElementById('tx-type').value;
    const lineSection = document.getElementById('line-section');
    const lineSelect = document.getElementById('line-select');
    const lines = AppEntry.departmentLines[String(deptId)] || [];
    const allowedLines = AppEntry.departmentLineAccess[String(deptId)] || [];

    lineSelect.innerHTML = '<option value="">Select Line</option>';

    if (txType === 'produce' && lines.length) {
        lines.forEach(line => {
            if (!allowedLines.includes(line)) {
                return;
            }
            const option = document.createElement('option');
            option.value = line;
            option.textContent = line;
            lineSelect.appendChild(option);
        });

        if (allowedLines.includes('Collective')) {
            const collectiveOption = document.createElement('option');
            collectiveOption.value = 'Collective';
            collectiveOption.textContent = 'Collective';
            lineSelect.appendChild(collectiveOption);
        }

        if (lineSelect.options.length > 1) {
            lineSection.style.display = 'block';
            lineSelect.required = true;
            autoSelectSingleOption(lineSelect, true);
        } else {
            lineSection.style.display = 'none';
            lineSelect.required = false;
            lineSelect.value = '';
        }
    } else {
        lineSection.style.display = 'none';
        lineSelect.required = false;
        lineSelect.value = '';
    }
}

function syncTransactionTypeFields() {
    const txType = document.getElementById('tx-type').value;
    const sendWrap = document.getElementById('send-to-wrap');
    const sendOutsidePurposeWrap = document.getElementById('send-outside-purpose-wrap');
    const externalOrganizationWrap = document.getElementById('external-organization-wrap');
    const rejectStageWrap = document.getElementById('reject-stage-wrap');
    const sendToSelect = document.getElementById('send-to-department');
    const sendOutsidePurposeSelect = document.getElementById('send-outside-purpose');
    const externalOrganizationSelect = document.getElementById('external-organization');
    const rejectStageSelect = document.getElementById('reject-stage');

    if ( txType === 'send' ) {

        sendWrap.style.display = 'block';

        sendToSelect.required = true;
        syncSendToDepartmentOptions();

    } else {

        sendWrap.style.display = 'none';

        sendToSelect.required = false;

        sendToSelect.value = '';

    }

    if ( txType === 'send_outside_factory' ) {

        sendOutsidePurposeWrap.style.display = 'block';
        sendOutsidePurposeSelect.required = true;
        syncSendOutsidePurposeOptions();
        syncExternalOrganizationField();

    } else if ( txType === 'receive' ) {

        sendOutsidePurposeWrap.style.display = 'block';
        sendOutsidePurposeSelect.required = true;
        syncSendOutsidePurposeOptions();
        syncExternalOrganizationField();

    } else {

        sendOutsidePurposeWrap.style.display = 'none';
        sendOutsidePurposeSelect.required = false;
        sendOutsidePurposeSelect.value = '';

        externalOrganizationWrap.style.display = 'none';
        externalOrganizationSelect.required = false;
        externalOrganizationSelect.value = '';

    }

    if ( txType === 'reject' ) {

        rejectStageWrap.style.display = 'block';

        rejectStageSelect.required = true;
        syncRejectStageOptions();

    } else {

        rejectStageWrap.style.display = 'none';

        rejectStageSelect.required = false;

        rejectStageSelect.value = '';

    }
}

function renderExternalOrganizationOptions(selectedValue = '') {
    const select = document.getElementById('external-organization');
    const txType = document.getElementById('tx-type')?.value || '';
    document.getElementById('external-organization-label').textContent = txType === 'receive'
        ? 'Receive from organization'
        : 'External organization name';

    select.innerHTML = `<option value="">${txType === 'receive' ? 'Select Receive from organization' : 'Select External organization'}</option>`;

    (AppEntry.externalOrganizations || []).forEach(name => {
        const option = document.createElement('option');
        option.value = name;
        option.textContent = name;
        select.appendChild(option);
    });

    if (selectedValue) {
        select.value = selectedValue;
    }
}

async function renderReceiveCompatibilityOrganizations(selectedValue = '') {
    const select = document.getElementById('external-organization');
    const orderId = document.getElementById('order-select').value;
    const purpose = document.getElementById('send-outside-purpose').value;
    const entryMode = document.getElementById('entry-mode').value || 'size';
    const requestId = ++receiveOrganizationRequestId;

    document.getElementById('external-organization-label').textContent = 'Receive from organization';
    select.innerHTML = '<option value="">Loading organizations...</option>';

    if (!orderId || !purpose) {
        select.innerHTML = '<option value="">Select Receive Purpose first</option>';
        select.value = '';
        return;
    }

    const query = new URLSearchParams({
        app_receive_orgs_ajax: '1',
        order_id: orderId,
        receive_purpose: purpose,
        entry_mode: entryMode
    });

    try {
        const response = await fetch(window.location.pathname + '?' + query.toString());
        const data = await response.json();
        const organizations = Array.isArray(data?.organizations) ? data.organizations : [];
        const selectionIsCurrent = requestId === receiveOrganizationRequestId
            && document.getElementById('tx-type').value === 'receive'
            && document.getElementById('order-select').value === orderId
            && document.getElementById('send-outside-purpose').value === purpose
            && (document.getElementById('entry-mode').value || 'size') === entryMode;

        if (!selectionIsCurrent) {
            return;
        }

        select.innerHTML = '<option value="">Select Receive from organization</option>';
        organizations.forEach(name => {
            const option = document.createElement('option');
            option.value = name;
            option.textContent = name;
            select.appendChild(option);
        });

        if (selectedValue && organizations.includes(selectedValue)) {
            select.value = selectedValue;
        } else {
            select.value = '';
            autoSelectSingleOption(select, true);
        }

        if (select.value) {
            fetchDepartmentStock();
        }
    } catch (error) {
        if (requestId !== receiveOrganizationRequestId) {
            return;
        }

        select.innerHTML = '<option value="">Could not load organizations</option>';
        select.value = '';
    }
}

function getSelectedOrderBuyerName() {
    const orderId = document.getElementById('order-select').value;
    return (AppEntry.orderBuyerNames || {})[String(orderId)] || '';
}

function renderShipmentBuyerOption() {
    const select = document.getElementById('external-organization');
    const buyerName = getSelectedOrderBuyerName();
    document.getElementById('external-organization-label').textContent = 'Buyer Name';

    select.innerHTML = '';

    const option = document.createElement('option');
    option.value = buyerName;
    option.textContent = buyerName || 'Select order with Buyer Name';
    select.appendChild(option);
    select.value = buyerName;
}

function syncExternalOrganizationField() {
    const purpose = document.getElementById('send-outside-purpose').value;
    const txType = document.getElementById('tx-type').value;
    const deptId = document.getElementById('department-select').value;
    const compatibilityTypes = AppEntry.departmentCompatibilityTypes[String(deptId)] || [ 'receive', 'produce', 'send', 'send_outside_factory', 'reject' ];
    const enforceReceiveCompatibility = txType === 'receive' && compatibilityTypes.includes('receive');
    const wrap = document.getElementById('external-organization-wrap');
    const select = document.getElementById('external-organization');

    if (!purpose) {
        receiveOrganizationRequestId++;
        wrap.style.display = 'none';
        select.required = false;
        select.value = '';
        return;
    }

    wrap.style.display = 'block';
    select.required = true;

    if (enforceReceiveCompatibility) {
        renderReceiveCompatibilityOrganizations(select.value);
        return;
    }

    receiveOrganizationRequestId++;

    if (purpose === 'shipment') {
        renderShipmentBuyerOption();
        return;
    }

    renderExternalOrganizationOptions(select.value);
}

document.getElementById('tx-type')
.addEventListener('change', function() {

    resetTransactionDependentFields();
    updateEntryModeDropdown();
    updateLineDropdown();
    syncTransactionTypeFields();

    fetchDepartmentStock();

});

document.getElementById('send-outside-purpose')
.addEventListener('change', function() {
    syncExternalOrganizationField();
    fetchDepartmentStock();
});

document.getElementById('external-organization')
.addEventListener('change', fetchDepartmentStock);

document.getElementById('send-to-department')
.addEventListener('change', fetchDepartmentStock);


async function fetchIncomingTransfers() {
    const deptId  = document.getElementById('department-select').value;
    const orderId = document.getElementById('order-select').value;
    const wrap = document.getElementById('incoming-transfer-wrap');
    const canAcceptTransfers = !!AppEntry.departmentTransferAcceptAccess[String(deptId)];

    if (!deptId || !canAcceptTransfers) {
        wrap.innerHTML = '';
        return;
    }

    wrap.innerHTML = '<p>Loading incoming transfers...</p>';

    try {
        const query = new URLSearchParams({
            status: 'pending',
            tx_type: 'send',
            to_dept_id: deptId,
            per_page: '100'
        });

        if (orderId) {
            query.set('order_id', orderId);
        }

        const transfers = await appRest('/transactions?' + query.toString());

        if (!transfers.length) {
            wrap.innerHTML = '';
            return;
        }

        const rows = transfers.map(tx => `
            <tr>
                <!-- <td style="border:1px solid #ccc;padding:10px">${tx.tx_number}</td> -->
                <td style="border:1px solid #ccc;padding:10px">${escapeHtml(orderDisplayLabel(tx))}</td>
                <td style="border:1px solid #ccc;padding:10px">${tx.buyer_name || '-'}</td>
                <td style="border:1px solid #ccc;padding:10px">${tx.from_department_name || tx.from_dept_id || '-'}</td>
                <td style="border:1px solid #ccc;padding:10px">${formatDateTime(tx.created_at)}</td>
                <td style="border:1px solid #ccc;padding:10px">
                    <div style="cursor: pointer;font-size: 14px;border-radius: 7px;border: none;padding: 2px;background: radial-gradient(circle 80px at 80% -10%, #ffffff, #c5c5c5);
    width: 76px;">
                    <button type="button"
                            class="app-view-transfer"
                            data-id="${tx.id}"
                            style="width: 72px;padding: 6px 6px;border-radius: 14px;color: #fff;z-index: 3;position: relative;background: radial-gradient(circle 80px at 80% -50%, #04af97, #124868)">
            View

                    </button>
                </div>
                </td>
            </tr>
        `).join('');

        wrap.innerHTML = `
            <div class="incoming-transaction">
            <h2 style="text-align: center;padding: 8px 0;text-transform: uppercase;font-size: 17px;background: #f75869;color: #fff;width: 235px;margin: 0 auto;border-radius: 5px 5px 0px 0px;">Incoming Transfers</h2>
            <div style="overflow-x: auto;">
            <table style="width:100%;border-collapse:collapse;background:#fff;color: #fff;">
                <thead>
                    <tr style="background:#2271B1;">
                        <!-- <th style="padding:10px">Transaction</th> -->
                        <th style="padding:10px">Order Number</th>
                        <th style="padding:10px">Buyer Name</th>
                        <th style="padding:10px">From Dept</th>
                        <th style="padding:10px">Sent At</th>
                        <th style="padding:10px">Action</th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>
            </div>
            </div>
        `;
    } catch (err) {
        wrap.innerHTML = `<p style="color:#842029">${err.message}</p>`;
    }
}

document.addEventListener('click', async function(event) {

    if (event.target.classList.contains('app-view-transfer')) {

        const button = event.target;
        const originalHTML = button.innerHTML;

        button.disabled = true;

        button.innerHTML = `
            <svg width="16" height="16" viewBox="0 0 50 45"
                 xmlns="http://www.w3.org/2000/svg">
                <circle
                    cx="25"
                    cy="25"
                    r="20"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="5"
                    stroke-linecap="round"
                    stroke-dasharray="90 150">
                    <animateTransform
                        attributeName="transform"
                        type="rotate"
                        from="0 25 25"
                        to="360 25 25"
                        dur="1s"
                        repeatCount="indefinite"/>
                </circle>
            </svg>
        `;

        try {

            const tx = await appRest('/transactions/' + button.dataset.id);

            const items = (tx.items || [])
                .map(item => `${item.size_label}: ${item.quantity}`)
                .join('\n');

            const modalTemplate = document.getElementById(
                'app-transfer-modal-template'
            ).innerHTML;

            const modalHtml = eval('`' + modalTemplate + '`');

            document.body.insertAdjacentHTML('beforeend', modalHtml);

            document.getElementById('app-close-modal')
                .addEventListener('click', function() {
                    document.getElementById('app-transfer-modal').remove();
                });

            document.getElementById('app-transfer-modal')
                .addEventListener('click', function(e) {
                    if (e.target.id === 'app-transfer-modal') {
                        this.remove();
                    }
                });

        } catch (err) {

            alert(err.message);

        } finally {

            button.disabled = false;
            button.innerHTML = originalHTML;

        }

        return;
    }

    if (
        !event.target.classList.contains('app-accept-transfer')
        && !event.target.classList.contains('app-decline-transfer')
    ) {
        return;
    }

    const selectedDepartmentId = document.getElementById('department-select').value;
    const canAcceptTransfers = !!AppEntry.departmentTransferAcceptAccess[String(selectedDepartmentId)];

    if (!canAcceptTransfers) {
        alert('You do not have access to accept incoming transfers for this department.');
        return;
    }

    const button = event.target;
    const id = button.dataset.id;
    const isDecline = button.classList.contains('app-decline-transfer');

    if (isDecline && !confirm('Decline this incoming transfer?')) {
        return;
    }

    button.disabled = true;
    button.textContent = isDecline ? 'Declining...' : 'Accepting...';

    try {
        await appRest('/transactions/' + id + (isDecline ? '/decline' : '/confirm'), {
            method: 'POST'
        });

        const modal = document.getElementById('app-transfer-modal');

        if (modal) {
            modal.remove();
        }

        await fetchIncomingTransfers();
        await fetchDepartmentStock();
    } catch (err) {
        alert(err.message);
        button.disabled = false;
        button.textContent = isDecline ? 'Decline' : 'Accept';
    }
});

async function fetchDepartmentStock() {

    const requestId = ++departmentStockRequestId;
    const deptId  = document.getElementById('department-select').value;
    const orderId = document.getElementById('order-select').value;
    const txType  = document.getElementById('tx-type').value;
    const entryMode = document.getElementById('entry-mode').value || 'size';
    const rejectStage = document.getElementById('reject-stage').value;
    const sendOutsidePurpose = document.getElementById('send-outside-purpose').value;
    const sendToDepartmentId = document.getElementById('send-to-department').value;
    const varianceSettings = AppEntry.outsidePurposeVariance[sendOutsidePurpose] || {};
    const showKgProcessLoss = txType === 'receive' && varianceSettings.kg_loss === true;
    const showKgProcessGain = txType === 'receive' && varianceSettings.kg_gain === true;
    const showPieceProcessLoss = txType === 'receive' && varianceSettings.piece_loss === true;
    const showPieceProcessGain = txType === 'receive' && varianceSettings.piece_gain === true;
    const externalOrganizationName = document.getElementById('external-organization').value;
    const lineSelect = document.getElementById('line-select');
    const hasLineChoices = document.getElementById('line-section').style.display !== 'none';
    const selectedLine = lineSelect ? lineSelect.value : '';
    const compatibilityTypes = AppEntry.departmentCompatibilityTypes[String(deptId)] || [ 'receive', 'produce', 'send', 'send_outside_factory', 'reject' ];
    const enforceCompatibilityLimit = compatibilityTypes.includes(txType);
    const enforceReceiveCompatibility = txType === 'receive' && enforceCompatibilityLimit;
    const formStatisticsAccess = AppEntry.departmentFormStatisticsAccess[String(deptId)] || {};
    const canViewFormStatistics = formStatisticsAccess[txType] === true;
    const canViewRequiredQty = canViewFormStatistics && AppEntry.departmentViewRequiredQty[String(deptId)] !== 0;
    const isSingleLineProduction = txType === 'produce'
        && hasLineChoices
        && selectedLine
        && selectedLine !== 'Collective';

    const wrap = document.getElementById('size-table-wrap');
    const stockUrl = window.location.pathname + '?app_stock_ajax=1'
        + '&department_id=' + deptId
        + '&order_id=' + orderId
        + '&entry_mode=' + encodeURIComponent(entryMode)
        + '&send_to_department_id=' + encodeURIComponent(txType === 'send' ? sendToDepartmentId : '')
        + '&send_outside_purpose=' + encodeURIComponent(txType === 'send_outside_factory' ? sendOutsidePurpose : '')
        + '&receive_purpose=' + encodeURIComponent(txType === 'receive' ? sendOutsidePurpose : '')
        + '&external_organization_name=' + encodeURIComponent(txType === 'receive' ? externalOrganizationName : '');
    let stockPromise = null;

    if (deptId && orderId) {
        const targetDeptId = String(deptId);
        const targetOrderId = String(orderId);

        stockPromise = fetch(stockUrl).then(response => response.json());
        stockPromise
            .then(sizes => {
                const currentDeptId = String(document.getElementById('department-select')?.value || '');
                const currentOrderId = String(document.getElementById('order-select')?.value || '');

                if (
                    requestId === departmentStockRequestId
                    && currentDeptId === targetDeptId
                    && currentOrderId === targetOrderId
                ) {
                    renderTargetStatus(Array.isArray(sizes) ? sizes : []);
                }
            })
            .catch(() => {
                if (requestId === departmentStockRequestId) {
                    clearTargetStatus();
                }
            });
    } else {
        clearTargetStatus();
    }

    const isReceiveViewOnly = txType === 'receive'
        && enforceReceiveCompatibility
        && !!sendOutsidePurpose
        && !externalOrganizationName;

    if (
        !deptId
        || !orderId
        || !txType
        || (txType === 'produce' && hasLineChoices && !selectedLine)
        || (txType === 'send' && !sendToDepartmentId)
        || (enforceReceiveCompatibility && !sendOutsidePurpose)
        || (txType === 'reject' && !rejectStage)
        || (txType === 'send_outside_factory' && !sendOutsidePurpose)
    ) {
        wrap.innerHTML = '';
        return;
    }

    wrap.innerHTML = '<p>Loading stock...</p>';

    const sizes = await (stockPromise || fetch(stockUrl).then(response => response.json()));

    if (requestId !== departmentStockRequestId) {
        return;
    }

    renderTargetStatus(Array.isArray(sizes) ? sizes : []);

    if (entryMode !== 'yarn' && !departmentHasWorkInOrder(sizes)) {
        wrap.innerHTML = renderDepartmentNoWorkMessage();
        return;
    }

    if (entryMode === 'yarn') {
        const kg = sizes[0] || {};
        const fmtKg = value => (parseFloat(value || 0)).toFixed(1);
        const fabricTarget = parseFloat(kg.required_fabric_qty || 0);
        const alreadyProducedFabric = parseFloat(kg.kg_produced_qty || 0);
        const moreRequiredFabric = Math.max(0, fabricTarget - alreadyProducedFabric);
        const requiredYarnItems = AppEntry.orderYarnRequirements[String(orderId)] || AppEntry.orderYarnRequirements[Number(orderId)] || [];
        const requiredYarnIds = new Set(requiredYarnItems.map(item => String(item.yarn_type_id || '')).filter(Boolean));
        const yarnTypes = (AppEntry.yarnTypes || []).filter(yarn => {
            const yarnId = String(yarn.id || '');

            return Number(yarn.id || 0) > 0 && requiredYarnIds.has(yarnId);
        });
        const yarnOptionItems = yarnTypes.map(yarn => ({
            id: String(yarn.id || ''),
            name: String(yarn.name || 'Yarn'),
            stock: parseFloat(yarn.stock_kg || 0)
        }));
        const yarnOptions = selectedId => yarnOptionItems.map(yarn => `
            <option value="${escapeHtml(yarn.id)}" data-stock="${escapeHtml(yarn.stock)}" ${String(selectedId || '') === yarn.id ? 'selected' : ''}>
                ${escapeHtml(yarn.name)} (${yarn.stock.toFixed(1)} KG)
            </option>
        `).join('');
        const yarnRow = index => `
            <tr class="app-yarn-mix-row">
                <td class="app-table-cell">
                    <select name="yarn_type_id[]" class="form-control-select app-yarn-type-select" ${yarnOptionItems.length ? '' : 'disabled'}>
                        <option value="">Select Yarn</option>
                        ${yarnOptions('')}
                    </select>
                </td>
                <td class="app-table-cell"><span class="app-yarn-available-kg">0.0</span></td>
                <td class="app-table-cell">
                    <input type="number"
                           name="yarn_used_kg[]"
                           min="0"
                           step="0.1"
                           inputmode="decimal"
                           value=""
                           class="app-w-100-p-8 app-yarn-used-input">
                </td>
                <td class="app-table-cell">
                    <button type="button" class="app-remove-yarn-row" title="Remove yarn row" ${index === 0 ? 'disabled' : ''}>Remove</button>
                </td>
            </tr>
        `;

        wrap.innerHTML = `
            <h2 class="app-badge-header formTitles"><span>Yarn to Fabric conversion form</span></h2>
            <div class="app-yarn-fabric-summary" aria-label="Fabric production summary">
                <div class="app-yarn-fabric-stat">
                    <span class="app-yarn-fabric-stat__label">Target Fabric Qty</span>
                    <span class="app-yarn-fabric-stat__value">${fmtKg(fabricTarget)} <span class="app-yarn-fabric-stat__unit">KG</span></span>
                </div>
                <div class="app-yarn-fabric-stat">
                    <span class="app-yarn-fabric-stat__label">Already Produced fabric Qty</span>
                    <span class="app-yarn-fabric-stat__value">${fmtKg(alreadyProducedFabric)} <span class="app-yarn-fabric-stat__unit">KG</span></span>
                </div>
                <div class="app-yarn-fabric-stat is-needed">
                    <span class="app-yarn-fabric-stat__label">More Required Qty</span>
                    <span class="app-yarn-fabric-stat__value">${fmtKg(moreRequiredFabric)} <span class="app-yarn-fabric-stat__unit">KG</span></span>
                </div>
            </div>
            <div style="overflow-x:auto;">
                <table class="app-stock-table app-mb-12">
                    <thead>
                        <tr>
                            <th class="app-table-cell">Yarn type</th>
                            <th class="app-table-cell">Available yarn (KG)</th>
                            <th class="app-table-cell">Yarn used (KG)</th>
                            <th class="app-table-cell">Action</th>
                        </tr>
                    </thead>
                    <tbody id="app-yarn-mix-body">${yarnRow(0)}</tbody>
                </table>
            </div>
            <div>
                <button type="button" class="app-add-yarn-row-btn" id="app-add-yarn-row" ${yarnOptionItems.length ? '' : 'disabled'}>Add Yarn</button>
            </div>
            <div class="app-yarn-row-actions">
                <div class="app-produced-fabric-control__process-loss">
                    <label class="app-produced-fabric-label">Process loss</label>
                    <input type="text"
                           readonly
                           data-yarn-process-loss-input="1"
                           value=""
                           class="app-w-100-p-8 app-produced-fabric-input">
                    <input type="hidden"
                           name="fabric_kg_process_loss"
                           data-yarn-process-loss-value="1"
                           value="0">
                </div>
                <div class="app-produced-fabric-control">
                    <label class="app-produced-fabric-label">Produced fabric</label>
                    <input type="number"
                           name="fabric_kg_qty"
                           min="0"
                           step="0.1"
                           inputmode="decimal"
                           required
                           data-yarn-produced-fabric-input="1"
                           value=""
                           class="app-w-100-p-8 app-produced-fabric-input">
                </div>
            </div>
            ${yarnOptionItems.length ? '' : '<div class="access-alert display-error-alert">No required yarn types found for this order. Add required yarn in Order Entry first.</div>'}
        `;

        const syncYarnProcessLoss = () => {
            const producedInput = wrap.querySelector('[data-yarn-produced-fabric-input="1"]');
            const processLossInput = wrap.querySelector('[data-yarn-process-loss-input="1"]');
            const processLossValue = wrap.querySelector('[data-yarn-process-loss-value="1"]');

            if (!processLossInput) {
                return;
            }

            const totalYarnUsed = Array.from(wrap.querySelectorAll('.app-yarn-used-input'))
                .reduce((sum, input) => sum + (parseFloat(input.value || 0) || 0), 0);
            const producedFabric = parseFloat(producedInput?.value || 0) || 0;
            const processLoss = totalYarnUsed - producedFabric;

            processLossInput.value = processLoss.toFixed(1);

            if (processLossValue) {
                processLossValue.value = processLoss.toFixed(1);
            }
        };

        const syncYarnRow = row => {
            const yarnSelect = row.querySelector('.app-yarn-type-select');
            const yarnUsedInput = row.querySelector('.app-yarn-used-input');
            const selected = yarnSelect?.selectedOptions?.[0];
            const stock = parseFloat(selected?.dataset.stock || 0);
            const display = row.querySelector('.app-yarn-available-kg');

            if (display) {
                display.textContent = stock.toFixed(1);
            }

            if (yarnUsedInput) {
                yarnUsedInput.max = enforceCompatibilityLimit ? stock.toFixed(1) : '';
            }
        };
        const syncYarnOptions = () => {
            const selects = Array.from(wrap.querySelectorAll('.app-yarn-type-select'));
            const addButton = document.getElementById('app-add-yarn-row');
            let selectedIds = new Set(selects.map(select => select.value).filter(Boolean));

            selects.forEach(select => {
                if (select.value) {
                    return;
                }

                const availableOptions = Array.from(select.options).filter(option => {
                    return option.value && !selectedIds.has(option.value);
                });

                if (availableOptions.length === 1) {
                    select.value = availableOptions[0].value;
                    selectedIds.add(select.value);
                    syncYarnRow(select.closest('.app-yarn-mix-row'));
                }
            });

            selectedIds = new Set(selects.map(select => select.value).filter(Boolean));

            selects.forEach(select => {
                const currentValue = select.value;

                Array.from(select.options).forEach(option => {
                    if (!option.value) {
                        return;
                    }

                    const usedInAnotherRow = selectedIds.has(option.value) && option.value !== currentValue;
                    option.hidden = usedInAnotherRow;
                    option.disabled = usedInAnotherRow;
                    option.style.display = usedInAnotherRow ? 'none' : '';
                });
            });

            if (addButton) {
                addButton.disabled = !yarnOptionItems.length || selectedIds.size >= yarnOptionItems.length;
            }
        };
        const bindYarnRows = () => {
            const rows = Array.from(wrap.querySelectorAll('.app-yarn-mix-row'));

            rows.forEach((row, index) => {
                const yarnSelect = row.querySelector('.app-yarn-type-select');
                const removeButton = row.querySelector('.app-remove-yarn-row');

                if (yarnSelect) {
                    yarnSelect.onchange = () => {
                        syncYarnRow(row);
                        syncYarnOptions();
                        syncYarnProcessLoss();
                    };
                }

                const yarnUsedInput = row.querySelector('.app-yarn-used-input');

                if (yarnUsedInput) {
                    yarnUsedInput.oninput = syncYarnProcessLoss;
                }

                if (removeButton) {
                    removeButton.onclick = () => {
                        row.remove();
                        bindYarnRows();
                        syncYarnProcessLoss();
                    };
                    removeButton.disabled = rows.length === 1;
                }

                syncYarnRow(row);
            });

            syncYarnOptions();
        };

        document.getElementById('app-add-yarn-row')?.addEventListener('click', () => {
            const body = document.getElementById('app-yarn-mix-body');

            if (!body) {
                return;
            }

            body.insertAdjacentHTML('beforeend', yarnRow(body.querySelectorAll('.app-yarn-mix-row').length));
            bindYarnRows();
            syncYarnProcessLoss();
        });
        bindYarnRows();
        wrap.querySelector('[data-yarn-produced-fabric-input="1"]')?.addEventListener('input', syncYarnProcessLoss);
        syncYarnProcessLoss();
        return;
    }

    if (entryMode === 'kg') {
        const kg = sizes[0] || {};
        const fabricTarget = parseFloat(kg.required_fabric_qty || 0);
        const formTitles = {
            receive: 'Receive KG Entry',
            produce: 'Production KG Entry',
            send: 'Send KG Entry',
            send_outside_factory: 'Send Outside Factory KG Entry',
            reject: 'Reject KG Entry'
        };
        const isRejectBeforeProduction = txType === 'reject'
            && rejectStage === 'before_production';
        const isRejectAfterProduction = txType === 'reject'
            && rejectStage === 'after_production';
        const showRequiredQty = canViewRequiredQty && txType !== 'reject';
        const showStatisticsColumns = canViewFormStatistics;
        const showSentStock = txType === 'send' || txType === 'send_outside_factory';
        const showPendingSent = txType === 'send';
        const alreadySentLabel = selectedSendTargetLabel(txType, sendOutsidePurpose);
        const showKgActualReceived = txType === 'receive' && (showKgProcessLoss || showKgProcessGain);
        const fmtKg = value => (parseFloat(value || 0)).toFixed(1);
        let stockValue = fabricTarget;
        let stockMax = '';

        if (enforceReceiveCompatibility) {
            stockValue = parseFloat(kg.kg_receive_compatibility_qty || 0);
            stockMax = stockValue;
        }

        if (txType === 'produce' || isRejectBeforeProduction) {
            stockValue = parseFloat(kg.kg_pre_production_stock || 0);
            stockMax = stockValue;
        }

        if (showSentStock || isRejectAfterProduction) {
            stockValue = Math.max(0, txType === 'send_outside_factory' && kg.send_outside_stock_stage === 'pre_production'
                ? parseFloat(kg.kg_pre_production_stock || 0)
                : parseFloat(kg.kg_balance_qty || 0));
            stockMax = stockValue;
        }

        if (!enforceCompatibilityLimit) {
            stockMax = '';
        }

        if (showKgProcessLoss || showKgProcessGain) {
            stockMax = '';
        }

        wrap.innerHTML = `
            <h2 class="app-badge-header formTitles"><span>${formTitles[txType] || 'Fabric KG Entry'}</span></h2>
            <div style="overflow-x: auto;">
                <table class="app-stock-table">
                    <thead>
                        <tr>
                            <th class="app-table-cell">Target</th>
                            ${showRequiredQty ? `
                                <th class="app-table-cell">Required KG</th>
                            ` : ``}
                            ${!showStatisticsColumns ? `` : isRejectAfterProduction ? `
                                <th class="app-table-cell">Rejected (After-Production)</th>
                                <th class="app-table-cell">Available in stock</th>
                            ` : showSentStock ? `
                                <th class="app-table-cell">${alreadySentLabel}</th>
                                ${showPendingSent ? `
                                    <th class="app-table-cell">Pending Sent</th>
                                ` : ``}
                                <th class="app-table-cell">Available for send</th>
                            ` : (txType === 'produce' || isRejectBeforeProduction) ? `
                                <th class="app-table-cell">${txType === 'reject' ? 'Rejected (Before-Production)' : 'Already Produced'}</th>
                                <th class="app-table-cell">Pre-Production Stock</th>
                            ` : txType === 'receive' ? `
                                ${enforceReceiveCompatibility ? `
                                    <th class="app-table-cell">Available for Receive</th>
                                    <th class="app-table-cell">Already received</th>
                                ` : `
                                    <th class="app-table-cell">Already Received</th>
                                `}
                                ${showKgActualReceived ? `<th class="app-table-cell">Actual received</th>` : ``}
                            ` : ``}
                            ${!showKgProcessLoss ? `` : `<th class="app-table-cell">Process Loss KG</th>`}
                            ${!showKgProcessGain ? `` : `<th class="app-table-cell">Process Gain KG</th>`}
                            ${isReceiveViewOnly ? `` : `<th class="app-table-cell">Entry KG</th>`}
                            ${isReceiveViewOnly || !showKgProcessLoss ? `` : `<th class="app-table-cell">Process Loss Entry KG</th>`}
                            ${isReceiveViewOnly || !showKgProcessGain ? `` : `<th class="app-table-cell">Process Gain Entry KG</th>`}
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="app-table-cell">Fabric KG</td>
                            ${showRequiredQty ? `
                                <td class="app-table-cell">${fmtKg(fabricTarget)}</td>
                            ` : ``}
                            ${!showStatisticsColumns ? `` : isRejectAfterProduction ? `
                                <td class="app-table-cell">${fmtKg(kg.kg_after_rejected_qty)}</td>
                                <td class="app-table-cell">${fmtKg(stockValue)}</td>
                            ` : showSentStock ? `
                                <td class="app-table-cell">${fmtKg(txType === 'send_outside_factory' ? kg.kg_send_outside_purpose_sent_qty : kg.kg_selected_destination_sent_qty)}</td>
                                ${showPendingSent ? `
                                    <td class="app-table-cell">${fmtKg(kg.kg_selected_destination_pending_sent_qty)}</td>
                                ` : ``}
                                <td class="app-table-cell">${fmtKg(stockValue)}</td>
                            ` : (txType === 'produce' || isRejectBeforeProduction) ? `
                                <td class="app-table-cell">${fmtKg(txType === 'reject' ? kg.kg_before_rejected_qty : kg.kg_produced_qty)}</td>
                                <td class="app-table-cell">${fmtKg(stockValue)}</td>
                            ` : txType === 'receive' ? `
                                ${enforceReceiveCompatibility ? `
                                    <td class="app-table-cell">${fmtKg(stockValue)}</td>
                                    <td class="app-table-cell">${fmtKg(kg.kg_receive_received_qty)}</td>
                                ` : `
                                    <td class="app-table-cell">${fmtKg(kg.kg_receive_received_qty)}</td>
                                `}
                                ${showKgActualReceived ? `
                                    <td class="app-table-cell">${fmtKg(Math.max(0, parseFloat(kg.kg_receive_received_qty || 0) - parseFloat(kg.kg_receive_process_gain || 0)))}</td>
                                ` : ``}
                            ` : ``}
                            ${!showKgProcessLoss ? `` : `
                                <td class="app-table-cell">${fmtKg(kg.kg_receive_process_loss)}</td>
                            `}
                            ${!showKgProcessGain ? `` : `
                                <td class="app-table-cell">${fmtKg(kg.kg_receive_process_gain)}</td>
                            `}
                            ${isReceiveViewOnly ? `` : `
                                <td class="app-table-cell">
                                    <input type="number"
                                           name="fabric_kg_qty"
                                           min="0"
                                           step="0.1"
                                           inputmode="decimal"
                                           ${stockMax !== '' ? `max="${fmtKg(stockMax)}"` : ''}
                                           ${enforceReceiveCompatibility ? `data-receive-compatibility-max="${fmtKg(stockValue)}"` : ''}
                                           value=""
                                           class="app-w-100-p-8">
                                </td>
                            `}
                            ${isReceiveViewOnly || !showKgProcessLoss ? `` : `
                                <td class="app-table-cell">
                                    <input type="number"
                                           name="fabric_kg_process_loss"
                                           min="0"
                                           step="0.1"
                                           inputmode="decimal"
                                           value=""
                                           class="app-w-100-p-8">
                                </td>
                            `}
                            ${isReceiveViewOnly || !showKgProcessGain ? `` : `
                                <td class="app-table-cell">
                                    <input type="number"
                                           name="fabric_kg_process_gain"
                                           min="0"
                                           step="0.1"
                                           inputmode="decimal"
                                           value=""
                                           class="app-w-100-p-8">
                                </td>
                            `}
                        </tr>
                    </tbody>
                </table>
            </div>
        `;
        return;
    }

    const isRejectBeforeProduction = txType === 'reject'
        && rejectStage === 'before_production';
    const isRejectAfterProduction = txType === 'reject'
        && rejectStage === 'after_production';
    const showRequiredQty = canViewRequiredQty && txType !== 'reject';
    const showStatisticsColumns = canViewFormStatistics;
    const formTitles = {
        receive: 'Receive Quantity Entry',
        produce: 'Production Quantity Entry',
        send: 'Send Quantity Entry',
        send_outside_factory: 'Send Outside Factory Quantity Entry',
        reject: 'Reject Quantity Entry'
    };
    const extraPct = sizes.reduce((pct, size) => {
        const sizePct = parseFloat(size.department_extra_pct) || 0;
        return sizePct > pct ? sizePct : pct;
    }, 0);
    const extraPctLabel = extraPct > 0
        ? ` <span class="app-extra-pct-text">(+${extraPct}%)</span>`
        : '';

    let tableTitle = '';

    if (txType === 'produce' || isRejectBeforeProduction) {
        tableTitle = 'Pre-Production Stock';
    }

    const showSentStock = txType === 'send' || txType === 'send_outside_factory';
    const showPendingSent = txType === 'send';
    const alreadySentLabel = selectedSendTargetLabel(txType, sendOutsidePurpose);
    const showPieceActualReceived = txType === 'receive' && (showPieceProcessLoss || showPieceProcessGain);
    const isCuttingEntry = entryMode === 'cutting';
    const cuttingKg = sizes[0] || {};
    const fmtKg = value => (parseFloat(value || 0)).toFixed(1);
    const fmtQty = value => {
        const number = parseFloat(value || 0);
        return Number.isFinite(number) ? Math.round(number) : 0;
    };
    const cuttingAvailableKg = parseFloat(cuttingKg.kg_pre_production_stock || 0);

    if (showSentStock || isRejectAfterProduction) {
        tableTitle = 'Available Qty';
    }

    let html = `
        <h2 class="app-badge-header formTitles"><span>${isCuttingEntry ? 'Fabric to Piece conversion form' : (formTitles[txType] || 'Size Quantity Entry')}</span></h2>

        ${isCuttingEntry ? `
            <div style="overflow-x: auto;">
                <table class="app-stock-table app-mb-12">
                    <thead>
                        <tr>
                            <th class="app-table-cell">Available for production (KG)</th>
                            <th class="app-table-cell">Already used for conversion (KG)</th>
                            <th class="app-table-cell">Fabric to used (KG)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="app-table-cell">${fmtKg(cuttingAvailableKg)}</td>
                            <td class="app-table-cell">${fmtKg(cuttingKg.kg_cutting_used_qty)}</td>
                            <td class="app-table-cell">
                                <input type="number"
                                       name="fabric_used_kg"
                                       min="0"
                                       step="0.1"
                                       inputmode="decimal"
                                       ${enforceCompatibilityLimit ? `max="${fmtKg(cuttingAvailableKg)}"` : ''}
                                       value=""
                                       class="app-w-100-p-8">
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        ` : ''}
        <div style="overflow-x: auto;">
        <table class="app-stock-table">
            <thead>
                <tr>
                    <th class="app-table-cell">Size</th>
                    ${showRequiredQty ? `
                        <th class="app-table-cell">Required Qty${txType === 'produce' ? extraPctLabel : ''}</th>
                    ` : ``}
                    ${isCuttingEntry && showRequiredQty ? `
                        <th class="app-table-cell">Production remaining</th>
                    ` : ``}
                    ${!showStatisticsColumns ? `` : isRejectAfterProduction ? `
                        <th class="app-table-cell">Rejected (After-Production)</th>
                        <th class="app-table-cell">Available in stock <span class="app-info-icon" title="Available stock = Produced - Already Sent - Pending Sent - Already Rejected">i</span></th>
                    ` : showSentStock ? `
                        <th class="app-table-cell">${alreadySentLabel}</th>
                        ${showPendingSent ? `
                            <th class="app-table-cell">Pending Sent</th>
                        ` : ``}
                        <th class="app-table-cell">Available for send</th>
                    ` : (txType === 'produce' || isRejectBeforeProduction) ? `
                        <th class="app-table-cell">${txType === 'reject' ? 'Rejected (Before-Production)' : 'Already Produced'}</th>
                        ${txType === 'produce' && !isCuttingEntry ? `<th class="app-table-cell">Due production</th>` : ``}
                        ${isCuttingEntry ? `` : `<th class="app-table-cell">${tableTitle}</th>`}
                    ` : txType === 'receive' ? `
                        ${enforceReceiveCompatibility ? `
                            <th class="app-table-cell">Available for Receive</th>
                            <th class="app-table-cell">Already received</th>
                        ` : `
                            <th class="app-table-cell">Already Received</th>
                        `}
                        ${showPieceActualReceived ? `<th class="app-table-cell">Actual received</th>` : ``}
                    ` : ``}
                    ${!showPieceProcessLoss ? `` : `<th class="app-table-cell">Process Loss</th>`}
                    ${!showPieceProcessGain ? `` : `<th class="app-table-cell">Process Gain</th>`}
                    ${isReceiveViewOnly ? `` : `<th class="app-table-cell">Entry Qty</th>`}
                    ${isReceiveViewOnly || !showPieceProcessLoss ? `` : `<th class="app-table-cell">Process Loss Entry</th>`}
                    ${isReceiveViewOnly || !showPieceProcessGain ? `` : `<th class="app-table-cell">Process Gain Entry</th>`}
                </tr>
            </thead>
            <tbody>
    `;

    sizes.forEach(size => {
        let stockValue = size.required_qty;
        let stockMax   = '';

        if (enforceReceiveCompatibility) {
            stockValue = fmtQty(size.receive_compatibility_qty);
            stockMax = fmtQty(size.receive_compatibility_qty);
        }

        if (txType === 'produce' || isRejectBeforeProduction) {
            stockValue = fmtQty(size.pre_production_stock);
            stockMax   = fmtQty(size.pre_production_stock);
        }

        let currentStock = '';
        let pendingSent = '';

        const baseRequired = parseInt(size.required_qty, 10) || 0;
        const extraQty = parseInt(size.department_extra_qty, 10) || 0;
        const adjustedRequired = parseInt(size.adjusted_required_qty, 10) || baseRequired;
        const requiredQty = extraQty > 0
            ? `${baseRequired}<span class="app-extra-pct-text">+${extraQty}</span><span class="app-adjusted-req-text">=${adjustedRequired}</span>`
            : `${baseRequired}`;
        let sentQty = fmtQty(txType === 'send_outside_factory' ? size.send_outside_purpose_sent_qty : size.selected_destination_sent_qty);
        let receivedQty = fmtQty(
            txType === 'receive' && sendOutsidePurpose
                ? size.receive_received_qty
                : size.received_qty
        );
        let producedQty = fmtQty(size.produced_qty);
        const productionRemaining = Math.max(0, adjustedRequired - producedQty);
        let beforeRejectedQty = fmtQty(size.before_rejected_qty);
        let afterRejectedQty = fmtQty(size.after_rejected_qty);

        if (showSentStock || isRejectAfterProduction) {
            const sendOutsideFromPreProduction = txType === 'send_outside_factory' && size.send_outside_stock_stage === 'pre_production';
            stockValue = sendOutsideFromPreProduction ? fmtQty(size.pre_production_stock) : fmtQty(size.balance_qty);
            stockMax   = stockValue;
            currentStock = fmtQty(size.current_stock_qty);
            pendingSent = fmtQty(txType === 'send' ? size.selected_destination_pending_sent_qty : size.pending_sent_qty);
        }

        if (isCuttingEntry) {
            stockMax = '';
        }

        if (!enforceCompatibilityLimit) {
            stockMax = '';
        }

        if (showPieceProcessLoss || showPieceProcessGain) {
            stockMax = '';
        }

        html += `
            <tr>
                <td class="app-table-cell">${size.size_label}</td>
                ${showRequiredQty ? `
                    <td class="app-table-cell">${requiredQty}</td>
                ` : ``}
                ${isCuttingEntry && showRequiredQty ? `
                    <td class="app-table-cell">${productionRemaining}</td>
                ` : ``}
                ${!showStatisticsColumns ? `` : isRejectAfterProduction ? `
                    <td class="app-table-cell">${afterRejectedQty}</td>
                    <td class="app-table-cell">${stockValue}</td>
                ` : showSentStock ? `
                    <td class="app-table-cell">${sentQty}</td>
                    ${showPendingSent ? `
                        <td class="app-table-cell">${pendingSent}</td>
                    ` : ``}
                    <td class="app-table-cell">${stockValue}</td>
                ` : (txType === 'produce' || isRejectBeforeProduction) ? `
                    <td class="app-table-cell">${txType === 'reject' ? beforeRejectedQty : producedQty}</td>
                    ${txType === 'produce' && !isCuttingEntry ? `<td class="app-table-cell">${productionRemaining}</td>` : ``}
                    ${isCuttingEntry ? `` : `<td class="app-table-cell">${stockValue}</td>`}
                ` : txType === 'receive' ? `
                    ${enforceReceiveCompatibility ? `
                        <td class="app-table-cell">${stockValue}</td>
                        <td class="app-table-cell">${receivedQty}</td>
                    ` : `
                        <td class="app-table-cell">${receivedQty}</td>
                    `}
                    ${showPieceActualReceived ? `
                        <td class="app-table-cell">${fmtQty(Math.max(0, parseFloat(size.receive_received_qty || 0) - parseFloat(size.receive_process_gain || 0)))}</td>
                    ` : ``}
                ` : ``}
                ${!showPieceProcessLoss ? `` : `
                    <td class="app-table-cell">${fmtQty(size.receive_process_loss)}</td>
                `}
                ${!showPieceProcessGain ? `` : `
                    <td class="app-table-cell">${fmtQty(size.receive_process_gain)}</td>
                `}
                ${isReceiveViewOnly ? `` : `
                    <td class="app-table-cell">
                        <input type="number"
                               name="size_qty[${size.id}]"
                               min="0"
                               step="1"
                               inputmode="numeric"
                               ${stockMax !== '' ? `max="${stockMax}"` : ''}
                               ${enforceReceiveCompatibility ? `data-receive-compatibility-max="${stockValue}"` : ''}
                               value=""
                               class="app-w-100-p-8">
                    </td>
                `}
                ${isReceiveViewOnly || !showPieceProcessLoss ? `` : `
                    <td class="app-table-cell">
                        <input type="number"
                               name="size_process_loss[${size.id}]"
                               min="0"
                               step="1"
                               inputmode="numeric"
                               value=""
                               class="app-w-100-p-8">
                    </td>
                `}
                ${isReceiveViewOnly || !showPieceProcessGain ? `` : `
                    <td class="app-table-cell">
                        <input type="number"
                               name="size_process_gain[${size.id}]"
                               min="0"
                               step="1"
                               inputmode="numeric"
                               value=""
                               class="app-w-100-p-8">
                    </td>
                `}
            </tr>
        `;
    });

    html += `
            </tbody>
        </table>
        </div>
    `;

    wrap.innerHTML = html;
    wrap.querySelectorAll('input[name="fabric_kg_qty"], input[name="fabric_used_kg"], input[name^="yarn_used_kg"], input[name="fabric_kg_process_loss"], input[name="fabric_kg_process_gain"]').forEach(input => {
        input.addEventListener('input', function() {
            this.value = this.value
                .replace(/[^\d.]/g, '')
                .replace(/(\..*)\./g, '$1')
                .replace(/^(\d*\.?\d?).*$/, '$1');
        });
    });

    wrap.querySelectorAll('input[name^="size_qty"], input[name^="size_process_loss"], input[name^="size_process_gain"]').forEach(input => {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^\d]/g, '');
        });
    });
}

function validateReceiveCompatibilityInput(entryInput, shouldReport = false) {
    const compatibilityMax = parseFloat(entryInput.dataset.receiveCompatibilityMax);

    if (!Number.isFinite(compatibilityMax)) {
        entryInput.setCustomValidity('');
        return true;
    }

    const entryQty = parseFloat(entryInput.value || 0) || 0;
    const processLossInput = entryInput.closest('tr')?.querySelector(
        'input[name="fabric_kg_process_loss"], input[name^="size_process_loss"]'
    );
    const processLoss = parseFloat(processLossInput?.value || 0) || 0;
    const exceedsCompatibility = entryQty + processLoss > compatibilityMax + 0.0001;

    entryInput.setCustomValidity(
        exceedsCompatibility
            ? 'Entry quantity plus process loss cannot exceed the remaining sent quantity.'
            : ''
    );

    if (exceedsCompatibility && shouldReport) {
        entryInput.reportValidity();
    }

    return !exceedsCompatibility;
}

const productionEntryForm = document.getElementById('app-production-entry-form');

productionEntryForm.addEventListener('input', function(event) {
    const changedInput = event.target.closest(
        'input[name="fabric_kg_qty"], input[name^="yarn_used_kg"], input[name="fabric_kg_process_loss"], input[name="fabric_kg_process_gain"], input[name^="size_qty"], input[name^="size_process_loss"], input[name^="size_process_gain"]'
    );

    if (!changedInput) {
        return;
    }

    if (
        changedInput.matches('[data-yarn-produced-fabric-input="1"]')
        && changedInput.value.trim() !== ''
    ) {
        changedInput.setCustomValidity('');
    }

    const entryInput = changedInput.matches('[data-receive-compatibility-max]')
        ? changedInput
        : changedInput.closest('tr')?.querySelector('[data-receive-compatibility-max]');

    if (entryInput) {
        validateReceiveCompatibilityInput(entryInput);
    }
});

productionEntryForm.addEventListener('submit', function(event) {
    const entryMode = document.getElementById('entry-mode').value || 'size';
    const yarnProducedFabricInput = this.querySelector('[data-yarn-produced-fabric-input="1"]');
    const yarnProcessLossInput = this.querySelector('[data-yarn-process-loss-input="1"]');

    if (
        entryMode === 'yarn'
        && yarnProducedFabricInput
        && yarnProducedFabricInput.value.trim() === ''
    ) {
        event.preventDefault();
        yarnProducedFabricInput.setCustomValidity('Produced fabric is required.');
        yarnProducedFabricInput.reportValidity();
        return;
    }

    if (yarnProducedFabricInput) {
        yarnProducedFabricInput.setCustomValidity('');
    }

    if (yarnProcessLossInput) {
        yarnProcessLossInput.setCustomValidity('');
    }

    if (entryMode === 'yarn' && yarnProducedFabricInput && yarnProcessLossInput) {
        const totalYarnUsed = Array.from(this.querySelectorAll('input[name^="yarn_used_kg"]'))
            .reduce((sum, input) => sum + (parseFloat(input.value || 0) || 0), 0);
        const producedFabric = parseFloat(yarnProducedFabricInput.value || 0) || 0;
        const processLoss = parseFloat(yarnProcessLossInput.value || 0) || 0;
        const isBalanced = Math.abs(totalYarnUsed - producedFabric - processLoss) <= 0.05;

        if (processLoss < -0.05) {
            event.preventDefault();
            yarnProducedFabricInput.setCustomValidity('Process loss cannot be negative. Produced fabric cannot be greater than yarn used.');
            yarnProducedFabricInput.reportValidity();
            return;
        }

        if (!isBalanced) {
            event.preventDefault();
            yarnProducedFabricInput.setCustomValidity('Total yarn used minus produced fabric minus process loss must be 0.');
            yarnProducedFabricInput.reportValidity();
            return;
        }
    }

    const compatibilityInputs = Array.from(
        this.querySelectorAll('[data-receive-compatibility-max]')
    );
    const invalidInput = compatibilityInputs.find(
        entryInput => !validateReceiveCompatibilityInput(entryInput)
    );

    if (!invalidInput) {
        return;
    }

    event.preventDefault();
    invalidInput.reportValidity();
});

document.getElementById('department-select')
.addEventListener('change', function() {
    resetTransactionDependentFields();
    updateTransactionTypeDropdown();
    updateEntryModeDropdown();
    updateLineDropdown();
    syncTransactionTypeFields();
    syncSendToDepartmentOptions();
    syncHistoryButtons();
    setHistoryMode(false);
    fetchDepartmentStock();
});
document.getElementById('department-select')
.addEventListener('change', fetchIncomingTransfers);

document.getElementById('order-select')
.addEventListener('change', function() {
    resetTransactionDependentFields();
    syncSendToDepartmentOptions();
    syncSendOutsidePurposeOptions();
    syncRejectStageOptions();
    syncTransactionTypeFields();
    fetchDepartmentStock();
});
document.getElementById('order-select')
.addEventListener('change', fetchIncomingTransfers);

document.getElementById('line-select')
.addEventListener('change', fetchDepartmentStock);

document.getElementById('entry-mode')
.addEventListener('change', function() {
    resetTransactionDependentFields(false);
    syncSendToDepartmentOptions();
    syncSendOutsidePurposeOptions();
    if (
        document.getElementById('tx-type').value === 'send_outside_factory'
        || document.getElementById('tx-type').value === 'receive'
    ) {
        syncExternalOrganizationField();
    }
    syncRejectStageOptions();
    fetchDepartmentStock();
});

document.getElementById('reject-stage')
.addEventListener('change', fetchDepartmentStock);

if (!autoSelectSingleOption(document.getElementById('department-select'), true)) {
    updateTransactionTypeDropdown();
    updateEntryModeDropdown();
    updateLineDropdown();
    syncSendToDepartmentOptions();
    syncTransactionTypeFields();
    syncHistoryButtons();
    fetchIncomingTransfers();
    fetchDepartmentStock();
}

</script>

<?php get_footer(); ?>
