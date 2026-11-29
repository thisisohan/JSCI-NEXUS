<?php
/**
 * Shared local date and time handling.
 *
 * @package Snivertech\Sohan\App
 */

namespace Snivertech\Sohan\App;

use DateTimeImmutable;
use Throwable;

defined( 'ABSPATH' ) || exit;

final class Date_Time {

    public const DATE_FORMAT = 'd/m/Y';
    public const DATETIME_FORMAT = 'd/m/Y h:i A';

    public static function sync_database_timezone(): void {
        global $wpdb;

        $offset = ( new DateTimeImmutable( 'now', wp_timezone() ) )->format( 'P' );
        $wpdb->query( $wpdb->prepare( 'SET time_zone = %s', $offset ) );
    }

    public static function now_mysql(): string {
        return current_time( 'mysql' );
    }

    public static function now_timestamp(): int {
        return ( new DateTimeImmutable( 'now', wp_timezone() ) )->getTimestamp();
    }

    public static function timestamp( ?string $value ): int|false {
        $value = trim( (string) $value );

        if ( '' === $value ) {
            return false;
        }

        try {
            return ( new DateTimeImmutable( $value, wp_timezone() ) )->getTimestamp();
        } catch ( Throwable $error ) {
            return false;
        }
    }

    public static function format_date( ?string $value, string $fallback = '-' ): string {
        return self::format( $value, self::DATE_FORMAT, $fallback );
    }

    public static function format_datetime( ?string $value, string $fallback = '-' ): string {
        return self::format( $value, self::DATETIME_FORMAT, $fallback );
    }

    public static function mysql_date( ?string $value, string $fallback = '' ): string {
        return self::format( $value, 'Y-m-d', $fallback );
    }

    public static function offset_date( string $value, string $modifier ): string {
        try {
            return ( new DateTimeImmutable( $value, wp_timezone() ) )
                ->modify( $modifier )
                ->format( 'Y-m-d' );
        } catch ( Throwable $error ) {
            return $value;
        }
    }

    private static function format( ?string $value, string $format, string $fallback ): string {
        $value = trim( (string) $value );

        if ( '' === $value || '0000-00-00' === $value || '0000-00-00 00:00:00' === $value ) {
            return $fallback;
        }

        try {
            return ( new DateTimeImmutable( $value, wp_timezone() ) )
                ->setTimezone( wp_timezone() )
                ->format( $format );
        } catch ( Throwable $error ) {
            return $value;
        }
    }
}
