<?php
/**
 * Update colors ability.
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
 * Update the banner color palette (`pressidiumOptions.colors`).
 *
 * Only the supplied keys are overwritten; existing values for unmentioned
 * keys are preserved.
 *
 * @since 2.0.0
 */
final class Update_Colors_Ability extends Abstract_Ability {

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/update-colors';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'Update colors', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Update the banner color palette. Each key is a CSS variable name (e.g. "bg", "primary-color", "btn-primary-bg"); values are CSS color strings.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        return array(
            'type'                 => 'object',
            'properties'           => array(
                'bg'                             => array( 'type' => 'string' ),
                'primary-color'                  => array( 'type' => 'string' ),
                'btn-primary-bg'                 => array( 'type' => 'string' ),
                'btn-primary-color'              => array( 'type' => 'string' ),
                'btn-primary-hover-bg'           => array( 'type' => 'string' ),
                'btn-primary-hover-color'        => array( 'type' => 'string' ),
                'btn-secondary-bg'               => array( 'type' => 'string' ),
                'btn-secondary-color'            => array( 'type' => 'string' ),
                'btn-secondary-hover-bg'         => array( 'type' => 'string' ),
                'btn-secondary-hover-color'      => array( 'type' => 'string' ),
                'toggle-off-bg'                  => array( 'type' => 'string' ),
                'toggle-on-knob-bg'              => array( 'type' => 'string' ),
                'toggle-readonly-bg'             => array( 'type' => 'string' ),
                'toggle-knob-bg'                 => array( 'type' => 'string' ),
                'toggle-knob-icon-color'         => array( 'type' => 'string' ),
                'cookie-category-block-bg'       => array( 'type' => 'string' ),
                'cookie-category-block-hover-bg' => array( 'type' => 'string' ),
                'separator-border-color'         => array( 'type' => 'string' ),
                'block-text'                     => array( 'type' => 'string' ),
                'cookie-table-border'            => array( 'type' => 'string' ),
                'overlay-bg'                     => array( 'type' => 'string' ),
                'webkit-scrollbar-bg'            => array( 'type' => 'string' ),
                'webkit-scrollbar-bg-hover'      => array( 'type' => 'string' ),
                'btn-floating-bg'                => array( 'type' => 'string' ),
                'btn-floating-icon'              => array( 'type' => 'string' ),
                'btn-floating-hover-bg'          => array( 'type' => 'string' ),
                'btn-floating-hover-icon'        => array( 'type' => 'string' ),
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
            'type'       => 'object',
            'required'   => array( 'success' ),
            'properties' => array(
                'success' => array( 'type' => 'boolean' ),
            ),
        );
    }

    /**
     * Whether the ability only reads data, without modifying anything.
     *
     * @return bool
     */
    public function is_readonly(): bool {
        return false;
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
     * @return array{success: bool} Payload matching `output_schema`.
     */
    public function execute( array $input ): array {
        $settings = $this->get_settings();

        $settings['pressidiumOptions']['colors'] = array_merge(
            $settings['pressidiumOptions']['colors'] ?? array(),
            $input
        );

        return array( 'success' => $this->save_settings( $settings ) );
    }

}