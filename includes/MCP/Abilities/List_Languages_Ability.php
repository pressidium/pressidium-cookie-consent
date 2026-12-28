<?php
/**
 * List languages ability.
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
 * Lightweight enumeration of configured banner languages.
 *
 * Returns the `default` and `autoDetect` settings plus a list of configured
 * language codes (the keys of `language.translations`). To fetch a full
 * translation blob use the `get-translation` ability.
 *
 * @since 2.0.0
 */
final class List_Languages_Ability extends Abstract_Ability {

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/list-languages';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'List languages', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'List configured banner languages: the default code, the auto-detect strategy, and an array of configured language codes.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        return array(
            'type'                 => 'object',
            'properties'           => new \stdClass(),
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
            'type'       => 'object',
            'required'   => array( 'default', 'autoDetect', 'languages' ),
            'properties' => array(
                'default'    => array( 'type' => 'string' ),
                'autoDetect' => array( 'type' => 'string' ),
                'languages'  => array(
                    'type'  => 'array',
                    'items' => array( 'type' => 'string' ),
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
     * @return array{default: string, autoDetect: string, languages: list<string>} Payload matching `output_schema`.
     */
    public function execute( array $input ): array {
        $settings = $this->get_settings();
        $language = $settings['language'] ?? array();

        return array(
            'default'    => (string) ( $language['default'] ?? '' ),
            'autoDetect' => (string) ( $language['autoDetect'] ?? '' ),
            'languages'  => array_keys( $language['translations'] ?? array() ),
        );
    }

}