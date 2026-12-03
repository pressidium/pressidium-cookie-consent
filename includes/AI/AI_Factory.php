<?php
/**
 * AI Factory.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2025 Pressidium
 */

namespace Pressidium\WP\CookieConsent\AI;

use InvalidArgumentException;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * AI_Factory class.
 *
 * @since 1.8.0
 */
final class AI_Factory {

    /**
     * Create an AI instance.
     *
     * @throws InvalidArgumentException If the AI type is invalid.
     *
     * @param string $type AI type.
     *
     * @return AI
     */
    public static function create( string $type ): AI {
        switch ( $type ) {
            case 'gpt':
                return new GPT();
            case 'gemini':
                return new Gemini();
            case 'wp':
                return new WP_AI();
            default:
                throw new InvalidArgumentException( 'Invalid AI type' );
        }
    }

    /**
     * Whether the WordPress native AI client is available on this site.
     *
     * @since 2.0.0
     *
     * @return bool
     */
    public static function is_wp_native_available(): bool {
        return ( new WP_AI() )->is_available();
    }

}
