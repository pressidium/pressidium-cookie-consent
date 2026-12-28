<?php
/**
 * List cookies ability.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP\Abilities;

use Pressidium\WP\CookieConsent\MCP\Abstract_Ability;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * List declared cookies in a single consent category.
 *
 * @since 2.0.0
 */
final class List_Cookies_Ability extends Abstract_Ability {

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/list-cookies';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'List cookies', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'List declared cookies in a given consent category (name, domain, expiration, path, description, isRegex).', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        return array(
            'type'                 => 'object',
            'required'             => array( 'category' ),
            'properties'           => array(
                'category' => array(
                    'type'        => 'string',
                    'enum'        => array( 'necessary', 'analytics', 'targeting', 'preferences' ),
                    'description' => 'Consent category key.',
                ),
            ),
            'additionalProperties' => false,
        );
    }

    /**
     * Return the JSON schema of the payload `execute()` returns.
     *
     * @return array<string, mixed>
     */
    public function get_output_schema(): array {
        return array(
            'type'  => 'array',
            'items' => array(
                'type'       => 'object',
                'required'   => array( 'name', 'domain', 'expiration', 'path', 'description', 'isRegex' ),
                'properties' => array(
                    'name'        => array( 'type' => 'string' ),
                    'domain'      => array( 'type' => 'string' ),
                    'expiration'  => array( 'type' => 'string' ),
                    'path'        => array( 'type' => 'string' ),
                    'description' => array( 'type' => 'string' ),
                    'isRegex'     => array( 'type' => 'boolean' ),
                ),
            ),
        );
    }

    /**
     * Whether the ability only reads data, without modifying anything.
     *
     * @return bool
     */
    public function is_readonly(): bool {
        return true;
    }

    /**
     * Whether the ability may perform destructive updates (e.g. delete data).
     *
     * Only meaningful for abilities that are not read-only.
     *
     * @return bool
     */
    public function is_destructive(): bool {
        return false;
    }

    /**
     * Whether calling the ability repeatedly with the same input has no additional effect.
     *
     * @return bool
     */
    public function is_idempotent(): bool {
        return true;
    }

    /**
     * Execute the ability.
     *
     * @param array<string, mixed> $input Input arguments matching `input_schema`.
     *
     * @return list<array<string, mixed>> Payload matching `output_schema`.
     */
    public function execute( array $input ): array {
        $category = (string) ( $input['category'] ?? '' );
        $settings = $this->get_settings();
        $cookies  = $settings['pressidiumOptions']['cookieTable'][ $category ] ?? array();

        return array_values( $cookies );
    }

}