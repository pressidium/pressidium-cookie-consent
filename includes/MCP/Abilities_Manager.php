<?php
/**
 * Abilities Manager.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP;

use Pressidium\WP\CookieConsent\Hooks\Actions;
use Pressidium\WP\CookieConsent\Logging\Logger;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * Collect `Ability` instances and register them via the Abilities API.
 *
 * @since 2.0.0
 */
final class Abilities_Manager implements Actions {

    /**
     * @var Ability[] Registered abilities.
     */
    private array $abilities = array();

    /**
     * @var Logger `Logger` instance.
     */
    private Logger $logger;

    /**
     * Abilities_Manager constructor.
     *
     * @param Logger $logger
     */
    public function __construct( Logger $logger ) {
        $this->logger = $logger;
    }

    /**
     * Register an ability.
     *
     * @param Ability $ability
     *
     * @return void
     */
    public function register( Ability $ability ): void {
        $this->abilities[] = $ability;
    }

    /**
     * Return the list of registered ability IDs.
     *
     * Used by `MCP_Server` to declare which abilities the MCP server exposes.
     *
     * @return string[]
     */
    public function get_ability_ids(): array {
        return array_map(
            function ( Ability $ability ) {
                return $ability->get_id();
            },
            $this->abilities
        );
    }

    /**
     * Register the plugin's ability category.
     *
     * Must run on `wp_abilities_api_categories_init`, before
     * abilities are registered on `wp_abilities_api_init`.
     *
     * @return void
     */
    public function register_category(): void {
        if ( ! function_exists( 'wp_register_ability_category' ) ) {
            return;
        }

        wp_register_ability_category(
            Abstract_Ability::CATEGORY,
            array(
                'label'       => __( 'Pressidium Cookie Consent', 'pressidium-cookie-consent' ),
                'description' => __( 'Abilities for managing cookie consent settings.', 'pressidium-cookie-consent' ),
            )
        );
    }

    /**
     * Register each ability with the Abilities API.
     *
     * @return void
     */
    public function register_all(): void {
        if ( ! function_exists( 'wp_register_ability' ) ) {
            return;
        }

        foreach ( $this->abilities as $ability ) {
            $args = array_merge(
                $ability->get_args(),
                array(
                    'execute_callback'    => array( $ability, 'execute' ),
                    'permission_callback' => array( $ability, 'has_permission' ),
                )
            );

            $registered = wp_register_ability( $ability->get_id(), $args );

            if ( is_null( $registered ) ) {
                $this->logger->error(
                    sprintf( 'Failed to register ability "%s".', $ability->get_id() )
                );
            }
        }
    }

    /**
     * Return the actions to register.
     *
     * @return array<string, array{0: string, 1?: int, 2?: int}>
     */
    public function get_actions(): array {
        return array(
            'wp_abilities_api_categories_init' => array( 'register_category' ),
            'wp_abilities_api_init'            => array( 'register_all' ),
        );
    }

}
