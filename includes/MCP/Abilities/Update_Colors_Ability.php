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
     * @var string Pattern matching hex (e.g. `#fff`, `#3859d0`), `rgb()`/`rgba()`, and `hsl()`/`hsla()` colors.
     *
     * Colors are printed in a `<style>` block, so this also prevents CSS injection.
     */
    const COLOR_PATTERN = '^(#([0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})|(rgb|hsl)a?\([0-9.,%/ ]+\))$';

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
        return __( 'Update the banner color palette. Each key is a CSS variable name (e.g. "bg", "primary-color", "btn-primary-bg"); values are hex (e.g. "#3859d0"), rgb()/rgba(), or hsl()/hsla() colors.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        $color = array(
            'type'    => 'string',
            'pattern' => self::COLOR_PATTERN,
        );

        return array(
            'type'                 => 'object',
            'properties'           => array(
                'bg'                             => $color,
                'primary-color'                  => $color,
                'btn-primary-bg'                 => $color,
                'btn-primary-color'              => $color,
                'btn-primary-hover-bg'           => $color,
                'btn-primary-hover-color'        => $color,
                'btn-secondary-bg'               => $color,
                'btn-secondary-color'            => $color,
                'btn-secondary-hover-bg'         => $color,
                'btn-secondary-hover-color'      => $color,
                'toggle-off-bg'                  => $color,
                'toggle-on-knob-bg'              => $color,
                'toggle-readonly-bg'             => $color,
                'toggle-knob-bg'                 => $color,
                'toggle-knob-icon-color'         => $color,
                'cookie-category-block-bg'       => $color,
                'cookie-category-block-hover-bg' => $color,
                'separator-border-color'         => $color,
                'block-text'                     => $color,
                'cookie-table-border'            => $color,
                'overlay-bg'                     => $color,
                'webkit-scrollbar-bg'            => $color,
                'webkit-scrollbar-bg-hover'      => $color,
                'btn-floating-bg'                => $color,
                'btn-floating-icon'              => $color,
                'btn-floating-hover-bg'          => $color,
                'btn-floating-hover-icon'        => $color,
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
