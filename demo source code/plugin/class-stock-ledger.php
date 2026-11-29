<?php
/**
 * Department pre-production and post-production stock calculations.
 *
 * @package Snivertech\Sohan\App
 */

namespace Snivertech\Sohan\App;

defined( 'ABSPATH' ) || exit;

final class Stock_Ledger {

    public const PRE_PRODUCTION  = 'pre_production';
    public const POST_PRODUCTION = 'post_production';

    public static function is_valid_stage( string $stage ): bool {
        return in_array( $stage, [ self::PRE_PRODUCTION, self::POST_PRODUCTION ], true );
    }

    public static function stage_label( string $stage ): string {
        return self::PRE_PRODUCTION === $stage
            ? __( 'Pre-Production Stock', 'app-nexus-by_sohan' )
            : __( 'After-Production Stock', 'app-nexus-by_sohan' );
    }

    /**
     * Returns one department item's authoritative stock balances.
     *
     * Internal transfers always arrive in the destination's pre-production
     * stock. Outside receives return to the stage selected on that receive.
     * Legacy sends without a stage remain post-production movements.
     *
     * @return array<string,float>
     */
    public static function balances(
        int $order_id,
        int $department_id,
        string $entry_mode,
        int $order_size_id = 0,
        string $size_label = '',
        int $exclude_transaction_id = 0
    ): array {
        global $wpdb;

        $entry_mode = 'kg' === $entry_mode ? 'kg' : 'size';

        if ( $order_id <= 0 || $department_id <= 0 ) {
            return self::empty_balances();
        }

        if ( 'kg' === $entry_mode ) {
            $item_match = "tx.entry_mode = 'kg'";
            $item_params = [];
            $pre_production_mode = "tx.entry_mode = 'kg'";
        } else {
            $item_match = "tx.entry_mode IN ('size','cutting')
                AND (
                    ti.order_size_id = %d
                    OR (
                        ti.order_size_id = 0
                        AND LOWER(TRIM(ti.size_label)) = LOWER(TRIM(%s))
                    )
                )";
            $item_params = [ $order_size_id, $size_label ];
            $pre_production_mode = "tx.entry_mode = 'size'";
        }

        $sql = "
            SELECT
                COALESCE(SUM(CASE
                    WHEN tx.status IN ('confirmed','locked')
                    AND (
                        (
                            tx.tx_type = 'send'
                            AND tx.to_dept_id = %d
                        )
                        OR (
                            tx.tx_type IN ('receive','manual_receive')
                            AND tx.to_dept_id = %d
                            AND COALESCE(NULLIF(tx.stock_stage,''), 'pre_production') = 'pre_production'
                        )
                    )
                    THEN ti.quantity + CASE WHEN tx.tx_type = 'manual_receive' THEN ti.process_gain ELSE 0 END
                    ELSE 0
                END), 0) AS pre_received_qty,
                COALESCE(SUM(CASE
                    WHEN tx.status IN ('confirmed','locked')
                    AND tx.tx_type IN ('receive','manual_receive')
                    AND tx.to_dept_id = %d
                    AND tx.stock_stage = 'post_production'
                    THEN ti.quantity + CASE WHEN tx.tx_type = 'manual_receive' THEN ti.process_gain ELSE 0 END
                    ELSE 0
                END), 0) AS post_received_qty,
                COALESCE(SUM(CASE
                    WHEN tx.status IN ('confirmed','locked')
                    AND tx.tx_type = 'produce'
                    AND tx.to_dept_id = %d
                    AND {$pre_production_mode}
                    THEN ti.quantity
                    ELSE 0
                END), 0) AS pre_produced_qty,
                COALESCE(SUM(CASE
                    WHEN tx.status IN ('confirmed','locked')
                    AND tx.tx_type = 'produce'
                    AND tx.to_dept_id = %d
                    THEN ti.quantity
                    ELSE 0
                END), 0) AS post_produced_qty,
                COALESCE(SUM(CASE
                    WHEN tx.status IN ('confirmed','locked')
                    AND tx.tx_type = 'reject'
                    AND tx.to_dept_id = %d
                    AND tx.reject_stage = 'before_production'
                    THEN ti.quantity
                    ELSE 0
                END), 0) AS pre_rejected_qty,
                COALESCE(SUM(CASE
                    WHEN tx.status IN ('confirmed','locked')
                    AND tx.tx_type = 'reject'
                    AND tx.to_dept_id = %d
                    AND (tx.reject_stage = 'after_production' OR tx.reject_stage IS NULL)
                    THEN ti.quantity
                    ELSE 0
                END), 0) AS post_rejected_qty,
                COALESCE(SUM(CASE
                    WHEN tx.status IN ('confirmed','locked')
                    AND tx.tx_type IN ('send','send_outside_factory')
                    AND tx.from_dept_id = %d
                    AND (
                        tx.stock_stage = 'pre_production'
                        OR (
                            tx.tx_type = 'send_outside_factory'
                            AND COALESCE(tx.send_outside_purpose, '') <> 'shipment'
                            AND tx.stock_stage IS NULL
                        )
                    )
                    THEN ti.quantity
                    ELSE 0
                END), 0) AS pre_sent_qty,
                COALESCE(SUM(CASE
                    WHEN tx.status = 'pending'
                    AND tx.tx_type IN ('send','send_outside_factory')
                    AND tx.from_dept_id = %d
                    AND (
                        tx.stock_stage = 'pre_production'
                        OR (
                            tx.tx_type = 'send_outside_factory'
                            AND COALESCE(tx.send_outside_purpose, '') <> 'shipment'
                            AND tx.stock_stage IS NULL
                        )
                    )
                    THEN ti.quantity
                    ELSE 0
                END), 0) AS pre_pending_sent_qty,
                COALESCE(SUM(CASE
                    WHEN tx.status IN ('confirmed','locked')
                    AND tx.tx_type IN ('send','send_outside_factory')
                    AND tx.from_dept_id = %d
                    AND (
                        tx.stock_stage = 'post_production'
                        OR (
                            tx.stock_stage IS NULL
                            AND (
                                tx.tx_type = 'send'
                                OR tx.send_outside_purpose = 'shipment'
                            )
                        )
                    )
                    THEN ti.quantity
                    ELSE 0
                END), 0) AS post_sent_qty,
                COALESCE(SUM(CASE
                    WHEN tx.status = 'pending'
                    AND tx.tx_type IN ('send','send_outside_factory')
                    AND tx.from_dept_id = %d
                    AND (
                        tx.stock_stage = 'post_production'
                        OR (
                            tx.stock_stage IS NULL
                            AND (
                                tx.tx_type = 'send'
                                OR tx.send_outside_purpose = 'shipment'
                            )
                        )
                    )
                    THEN ti.quantity
                    ELSE 0
                END), 0) AS post_pending_sent_qty
            FROM `" . Database::transaction_items() . "` ti
            INNER JOIN `" . Database::transactions() . "` tx ON tx.id = ti.transaction_id
            WHERE tx.order_id = %d
            AND tx.deleted_at IS NULL
            AND tx.id <> %d
            AND {$item_match}";

        $params = array_merge(
            [
                $department_id,
                $department_id,
                $department_id,
                $department_id,
                $department_id,
                $department_id,
                $department_id,
                $department_id,
                $department_id,
                $department_id,
                $department_id,
                $order_id,
                $exclude_transaction_id,
            ],
            $item_params
        );
        $row = $wpdb->get_row( $wpdb->prepare( $sql, $params ) );

        $balances = self::empty_balances();

        if ( $row ) {
            foreach ( array_keys( $balances ) as $key ) {
                if ( property_exists( $row, $key ) ) {
                    $balances[ $key ] = (float) $row->{$key};
                }
            }
        }

        if ( 'kg' === $entry_mode ) {
            $balances['cutting_used_qty'] = (float) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COALESCE(SUM(tx.fabric_used_kg), 0)
                    FROM `" . Database::transactions() . "` tx
                    WHERE tx.order_id = %d
                    AND tx.to_dept_id = %d
                    AND tx.tx_type = 'produce'
                    AND tx.entry_mode = 'cutting'
                    AND tx.status IN ('confirmed','locked')
                    AND tx.deleted_at IS NULL
                    AND tx.id <> %d",
                    $order_id,
                    $department_id,
                    $exclude_transaction_id
                )
            );
        }

        $balances['pre_current_qty'] = max(
            0.0,
            $balances['pre_received_qty']
            - $balances['pre_produced_qty']
            - $balances['cutting_used_qty']
            - $balances['pre_rejected_qty']
            - $balances['pre_sent_qty']
        );
        $balances['pre_available_qty'] = max(
            0.0,
            $balances['pre_current_qty'] - $balances['pre_pending_sent_qty']
        );
        $balances['post_current_qty'] = max(
            0.0,
            $balances['post_produced_qty']
            + $balances['post_received_qty']
            - $balances['post_rejected_qty']
            - $balances['post_sent_qty']
        );
        $balances['post_available_qty'] = max(
            0.0,
            $balances['post_current_qty'] - $balances['post_pending_sent_qty']
        );

        return $balances;
    }

    public static function available_quantity(
        int $order_id,
        int $department_id,
        string $entry_mode,
        string $stock_stage,
        int $order_size_id = 0,
        string $size_label = '',
        int $exclude_transaction_id = 0
    ): float {
        $balances = self::balances(
            $order_id,
            $department_id,
            $entry_mode,
            $order_size_id,
            $size_label,
            $exclude_transaction_id
        );

        return self::PRE_PRODUCTION === $stock_stage
            ? $balances['pre_available_qty']
            : $balances['post_available_qty'];
    }

    /**
     * @return array<string,float>
     */
    private static function empty_balances(): array {
        return [
            'pre_received_qty' => 0.0,
            'post_received_qty' => 0.0,
            'pre_produced_qty' => 0.0,
            'post_produced_qty' => 0.0,
            'cutting_used_qty' => 0.0,
            'pre_rejected_qty' => 0.0,
            'post_rejected_qty' => 0.0,
            'pre_sent_qty' => 0.0,
            'pre_pending_sent_qty' => 0.0,
            'post_sent_qty' => 0.0,
            'post_pending_sent_qty' => 0.0,
            'pre_current_qty' => 0.0,
            'pre_available_qty' => 0.0,
            'post_current_qty' => 0.0,
            'post_available_qty' => 0.0,
        ];
    }
}
