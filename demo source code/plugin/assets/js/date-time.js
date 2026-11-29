/**
 * Shared App local date and 12-hour time formatting.
 */

( function ( window ) {
    'use strict';

    function pad( value ) {
        return String( value ).padStart( 2, '0' );
    }

    function dateObjectParts( value ) {
        const timezone = window.AppDateTimeSettings?.timezone || '';

        if ( timezone && window.Intl?.DateTimeFormat ) {
            try {
                const formatter = new Intl.DateTimeFormat( 'en-CA', {
                    timeZone: timezone,
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit',
                    hourCycle: 'h23',
                } );
                const values = Object.fromEntries(
                    formatter.formatToParts( value ).map( part => [ part.type, part.value ] )
                );

                return {
                    year: Number( values.year ),
                    month: Number( values.month ),
                    day: Number( values.day ),
                    hour: Number( values.hour ),
                    minute: Number( values.minute ),
                };
            } catch ( error ) {
                // Fall through to the browser timezone.
            }
        }

        return {
            year: value.getFullYear(),
            month: value.getMonth() + 1,
            day: value.getDate(),
            hour: value.getHours(),
            minute: value.getMinutes(),
        };
    }

    function normalizedParts( value ) {
        if ( value instanceof Date && ! Number.isNaN( value.getTime() ) ) {
            return dateObjectParts( value );
        }

        const text = String( value || '' ).trim();
        const match = text.match(
            /^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2})(?::(\d{2}))?)?$/
        );

        if ( match ) {
            return {
                year: Number( match[1] ),
                month: Number( match[2] ),
                day: Number( match[3] ),
                hour: Number( match[4] || 0 ),
                minute: Number( match[5] || 0 ),
            };
        }

        const date = new Date( text );
        return Number.isNaN( date.getTime() ) ? null : normalizedParts( date );
    }

    function formatDate( value, fallback = '-' ) {
        const parts = normalizedParts( value );
        return parts
            ? `${ pad( parts.day ) }/${ pad( parts.month ) }/${ parts.year }`
            : fallback;
    }

    function formatDateTime( value, fallback = '-' ) {
        const parts = normalizedParts( value );
        if ( ! parts ) {
            return fallback;
        }

        const period = parts.hour >= 12 ? 'PM' : 'AM';
        const hour = parts.hour % 12 || 12;

        return `${ pad( parts.day ) }/${ pad( parts.month ) }/${ parts.year } `
            + `${ pad( hour ) }:${ pad( parts.minute ) } ${ period }`;
    }

    window.AppDateTime = Object.freeze( {
        formatDate,
        formatDateTime,
    } );
    window.APPDateTime = window.AppDateTime;
} )( window );
