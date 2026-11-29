<?php
/**
 * Persists department target deadline outcomes.
 *
 * @package Snivertech\Sohan\App
 */

namespace Snivertech\Sohan\App;

defined( 'ABSPATH' ) || exit;

final class Department_Target_Status {

    private const CRON_HOOK = 'app_nexus_by_sohan_refresh_department_target_statuses';

    public static function init(): void {
        add_action( self::CRON_HOOK, [ self::class, 'refresh_due_deadlines' ] );

        if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::CRON_HOOK );
        }
    }

    public static function refresh_due_deadlines(): void {
        global $wpdb;

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT order_id, department_id
                FROM `" . Database::order_department_deadlines() . "`
                WHERE deadline_date IS NOT NULL
                AND deadline_date < %s
                AND (target_status = '' OR target_status = 'failed_incomplete')",
                current_time( 'Y-m-d' )
            )
        ) ?: [];

        foreach ( $rows as $row ) {
            self::refresh( (int) $row->order_id, (int) $row->department_id );
        }
    }

    public static function refresh_order( int $order_id ): void {
        global $wpdb;

        if ( $order_id <= 0 ) {
            return;
        }

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT department_id FROM `" . Database::order_department_deadlines() . "` WHERE order_id = %d",
                $order_id
            )
        ) ?: [];

        foreach ( $rows as $row ) {
            self::refresh( $order_id, (int) $row->department_id );
        }
    }

    public static function refresh( int $order_id, int $department_id ): array {
        global $wpdb;

        $deadline = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT
                    odd.id,
                    odd.deadline_date,
                    COALESCE(odd.extra_pct, 0) AS extra_pct,
                    COALESCE(odd.target_status, '') AS target_status,
                    odd.target_completed_at,
                    d.has_piece_target,
                    d.has_kg_target,
                    o.required_fabric_qty
                FROM `" . Database::order_department_deadlines() . "` odd
                INNER JOIN `" . Database::departments() . "` d ON d.id = odd.department_id
                INNER JOIN `" . Database::orders() . "` o ON o.id = odd.order_id
                WHERE odd.order_id = %d
                AND odd.department_id = %d
                AND o.deleted_at IS NULL
                LIMIT 1",
                $order_id,
                $department_id
            )
        );

        if ( ! $deadline ) {
            return self::empty_result();
        }

        $targets = self::targets( $order_id, $deadline );
        if ( [] === $targets ) {
            return self::empty_result();
        }

        $completion = self::completion_snapshot( $order_id, $department_id, $targets );
        $status = self::resolve_status(
            (string) $deadline->deadline_date,
            $completion['is_complete'],
            $completion['completed_at']
        );

        if ( '' !== $status['key'] ) {
            self::save_status(
                (int) $deadline->id,
                $status['key'],
                $completion['completed_at'],
                $completion['target_qty'],
                $completion['achieved_qty']
            );
        } elseif ( '' !== (string) $deadline->target_status ) {
            self::clear_status( (int) $deadline->id );
        }

        return [
            'status' => '' !== $status['key'] ? $status['key'] : (string) $deadline->target_status,
            'status_label' => '' !== $status['key'] ? $status['label'] : self::label( (string) $deadline->target_status ),
            'completed_at' => $completion['completed_at'] ?: (string) $deadline->target_completed_at,
            'target_qty' => $completion['target_qty'],
            'achieved_qty' => $completion['achieved_qty'],
            'is_complete' => $completion['is_complete'],
        ];
    }

    public static function label( string $status ): string {
        return match ( $status ) {
            'pass' => __( 'Pass', 'app-nexus-by_sohan' ),
            'failed' => __( 'Failed', 'app-nexus-by_sohan' ),
            'failed_incomplete' => __( 'Failed and Incomplete', 'app-nexus-by_sohan' ),
            default => '',
        };
    }

    public static function report_status( string $saved_status, string $fallback_status, string $fallback_label ): array {
        if ( '' === $saved_status ) {
            return [
                'key' => $fallback_status,
                'label' => $fallback_label,
            ];
        }

        return [
            'key' => $saved_status,
            'label' => self::label( $saved_status ),
        ];
    }

    private static function targets( int $order_id, object $deadline ): array {
        global $wpdb;

        $targets = [];
        $use_kg = ! empty( $deadline->has_kg_target );
        $use_piece = ! empty( $deadline->has_piece_target ) || ! $use_kg;

        if ( $use_piece ) {
            $sizes = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT id, required_qty FROM `" . Database::order_sizes() . "` WHERE order_id = %d ORDER BY sort_order ASC, id ASC",
                    $order_id
                )
            ) ?: [];

            foreach ( $sizes as $size ) {
                $required_qty = max( 0, (float) $size->required_qty );
                $targets[ 'size:' . (int) $size->id ] = $required_qty;
            }
        }

        if ( $use_kg ) {
            $required_fabric_qty = max( 0, (float) $deadline->required_fabric_qty );
            $targets['kg:fabric'] = $required_fabric_qty > 0 ? round( $required_fabric_qty, 3 ) : 0.0;
        }

        return array_filter( $targets, static fn( float $target ): bool => $target > 0 );
    }

    private static function completion_snapshot( int $order_id, int $department_id, array $targets ): array {
        $events = self::completion_events( $order_id, $department_id );
        $totals = array_fill_keys( array_keys( $targets ), 0.0 );
        $completed_at_by_target = [];

        foreach ( $events as $event ) {
            $key = (string) $event['target_key'];

            if ( ! array_key_exists( $key, $targets ) ) {
                continue;
            }

            $totals[ $key ] += max( 0, (float) $event['quantity'] );

            if ( ! isset( $completed_at_by_target[ $key ] ) && $totals[ $key ] >= (float) $targets[ $key ] ) {
                $completed_at_by_target[ $key ] = (string) $event['activity_at'];
            }
        }

        $is_complete = count( $completed_at_by_target ) === count( $targets );
        $completed_at = '';

        if ( $is_complete ) {
            $completed_at = max( array_values( $completed_at_by_target ) );
        }

        return [
            'is_complete' => $is_complete,
            'completed_at' => $completed_at,
            'target_qty' => array_sum( $targets ),
            'achieved_qty' => array_sum( array_map(
                static fn( string $key ): float => min( (float) $totals[ $key ], (float) $targets[ $key ] ),
                array_keys( $targets )
            ) ),
        ];
    }

    private static function completion_events( int $order_id, int $department_id ): array {
        global $wpdb;

        $piece_outside_target_purposes = self::outside_target_completion_purposes( $department_id, 'size' );
        $piece_outside_sql = '';
        $piece_outside_params = [];

        if ( [] !== $piece_outside_target_purposes ) {
            $piece_outside_sql = " OR (tx.tx_type = 'send_outside_factory' AND tx.send_outside_purpose IN (" . implode( ',', array_fill( 0, count( $piece_outside_target_purposes ), '%s' ) ) . '))';
            $piece_outside_params = $piece_outside_target_purposes;
        }

        $piece_rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    CONCAT('size:', COALESCE(size_match.id, ti.order_size_id)) AS target_key,
                    ti.quantity,
                    COALESCE(tx.locked_at, tx.confirmed_at, tx.created_at) AS activity_at,
                    tx.id
                FROM `" . Database::transaction_items() . "` ti
                INNER JOIN `" . Database::transactions() . "` tx ON tx.id = ti.transaction_id
                LEFT JOIN `" . Database::order_sizes() . "` size_match
                    ON size_match.order_id = tx.order_id
                    AND LOWER(TRIM(size_match.size_label)) = LOWER(TRIM(ti.size_label))
                WHERE tx.deleted_at IS NULL
                AND tx.order_id = %d
                AND tx.from_dept_id = %d
                AND tx.entry_mode = 'size'
                AND (tx.tx_type = 'send'{$piece_outside_sql})
                AND tx.status IN ('confirmed','locked')",
                array_merge( [ $order_id, $department_id ], $piece_outside_params )
            ),
            ARRAY_A
        ) ?: [];

        $kg_outside_target_purposes = self::outside_target_completion_purposes( $department_id, 'kg' );
        $kg_outside_sql = '';
        $kg_outside_params = [];

        if ( [] !== $kg_outside_target_purposes ) {
            $kg_outside_sql = " OR (tx.tx_type = 'send_outside_factory' AND tx.send_outside_purpose IN (" . implode( ',', array_fill( 0, count( $kg_outside_target_purposes ), '%s' ) ) . '))';
            $kg_outside_params = $kg_outside_target_purposes;
        }

        $kg_item_rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    'kg:fabric' AS target_key,
                    ti.quantity,
                    COALESCE(tx.locked_at, tx.confirmed_at, tx.created_at) AS activity_at,
                    tx.id
                FROM `" . Database::transaction_items() . "` ti
                INNER JOIN `" . Database::transactions() . "` tx ON tx.id = ti.transaction_id
                WHERE tx.deleted_at IS NULL
                AND tx.order_id = %d
                AND tx.from_dept_id = %d
                AND tx.entry_mode = 'kg'
                AND (tx.tx_type = 'send'{$kg_outside_sql})
                AND tx.status IN ('confirmed','locked')",
                array_merge( [ $order_id, $department_id ], $kg_outside_params )
            ),
            ARRAY_A
        ) ?: [];

        $kg_cutting_rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    'kg:fabric' AS target_key,
                    tx.fabric_used_kg AS quantity,
                    COALESCE(tx.locked_at, tx.confirmed_at, tx.created_at) AS activity_at,
                    tx.id
                FROM `" . Database::transactions() . "` tx
                WHERE tx.deleted_at IS NULL
                AND tx.order_id = %d
                AND tx.to_dept_id = %d
                AND tx.entry_mode = 'cutting'
                AND tx.tx_type = 'produce'
                AND tx.status IN ('confirmed','locked')",
                $order_id,
                $department_id
            ),
            ARRAY_A
        ) ?: [];

        $events = array_merge( $piece_rows, $kg_item_rows, $kg_cutting_rows );
        usort(
            $events,
            static fn( array $a, array $b ): int => [ (string) $a['activity_at'], (int) $a['id'] ] <=> [ (string) $b['activity_at'], (int) $b['id'] ]
        );

        return $events;
    }

    private static function outside_target_completion_purposes( int $department_id, string $entry_mode ): array {
        global $wpdb;

        $column = 'kg' === $entry_mode
            ? 'send_outside_purpose_stock_sources_kg'
            : 'send_outside_purpose_stock_sources';
        $raw_sources = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT `{$column}` FROM `" . Database::departments() . "` WHERE id = %d",
                $department_id
            )
        );

        if ( ! is_string( $raw_sources ) || '' === $raw_sources || 'null' === $raw_sources ) {
            return [];
        }

        $sources = json_decode( $raw_sources, true );

        if ( ! is_array( $sources ) ) {
            return [];
        }

        $purposes = [];

        foreach ( $sources as $purpose => $source ) {
            if ( is_array( $source ) && ! empty( $source['complete_target'] ) ) {
                $purpose = sanitize_key( (string) $purpose );

                if ( '' !== $purpose ) {
                    $purposes[] = $purpose;
                }
            }
        }

        return array_values( array_unique( $purposes ) );
    }

    private static function resolve_status( string $deadline_date, bool $is_complete, string $completed_at ): array {
        $deadline_date = trim( $deadline_date );

        if ( $is_complete ) {
            if ( '' !== $deadline_date && substr( $completed_at, 0, 10 ) > $deadline_date ) {
                return [
                    'key' => 'failed',
                    'label' => self::label( 'failed' ),
                ];
            }

            return [
                'key' => 'pass',
                'label' => self::label( 'pass' ),
            ];
        }

        if ( '' !== $deadline_date && current_time( 'Y-m-d' ) > $deadline_date ) {
            return [
                'key' => 'failed_incomplete',
                'label' => self::label( 'failed_incomplete' ),
            ];
        }

        return [
            'key' => '',
            'label' => '',
        ];
    }

    private static function save_status( int $deadline_id, string $status, string $completed_at, float $target_qty, float $achieved_qty ): void {
        global $wpdb;

        $wpdb->update(
            Database::order_department_deadlines(),
            [
                'target_status' => $status,
                'target_completed_at' => '' !== $completed_at ? $completed_at : null,
                'target_status_recorded_at' => current_time( 'mysql' ),
                'target_status_target_qty' => $target_qty,
                'target_status_achieved_qty' => $achieved_qty,
            ],
            [ 'id' => $deadline_id ],
            [ '%s', '%s', '%s', '%f', '%f' ],
            [ '%d' ]
        );
    }

    private static function clear_status( int $deadline_id ): void {
        global $wpdb;

        $wpdb->update(
            Database::order_department_deadlines(),
            [
                'target_status' => '',
                'target_completed_at' => null,
                'target_status_recorded_at' => null,
                'target_status_target_qty' => 0,
                'target_status_achieved_qty' => 0,
            ],
            [ 'id' => $deadline_id ],
            [ '%s', '%s', '%s', '%f', '%f' ],
            [ '%d' ]
        );
    }

    private static function empty_result(): array {
        return [
            'status' => '',
            'status_label' => '',
            'completed_at' => '',
            'target_qty' => 0.0,
            'achieved_qty' => 0.0,
            'is_complete' => false,
        ];
    }
}
