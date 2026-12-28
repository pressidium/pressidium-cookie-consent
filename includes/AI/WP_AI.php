<?php
/**
 * WordPress native AI provider.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\AI;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * WP_AI class.
 *
 * Uses the provider-agnostic AI client that ships with WordPress >= 7.0
 * (`wp_ai_client_prompt()`). Credentials and model selection are handled at
 * the WordPress level (Settings -> Connectors), so this provider does not
 * accept an API key and does not expose a model list.
 *
 * @since 2.0.0
 */
final class WP_AI extends AI {

    /**
     * Initialize the `WP_AI` instance.
     *
     * The WordPress native AI client manages credentials at the site level,
     * so the API key argument is ignored here.
     *
     * @param string $api_key API key (ignored).
     *
     * @return WP_AI
     */
    public function init( string $api_key ): WP_AI {
        return $this; // chainable
    }

    /**
     * Return the default model.
     *
     * The model is chosen by WordPress based on the site owner's connector
     * configuration, so we have no default to suggest.
     *
     * @return string
     */
    public function get_default_model(): string {
        return '';
    }

    /**
     * Return the models the provider supports.
     *
     * @return array<array<string, string>>
     */
    protected function get_provider_models(): array {
        return array();
    }

    /**
     * Return the allowed models to filter the list of models returned by the provider.
     *
     * @return string[]
     */
    protected function get_allowed_models(): array {
        return array();
    }

    /**
     * Return all available models.
     *
     * Model selection is handled by WordPress for this provider.
     *
     * @return array<array<string, string>>
     */
    public function get_models(): array {
        return array();
    }

    /**
     * Whether the WordPress native AI client is available and supports text generation.
     *
     * @return bool
     */
    public function is_available(): bool {
        if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
            // Function does not exist, we are probably running on a version prior to 7.0
            return false;
        }

        // @phpstan-ignore-next-line function.notFound
        $builder = wp_ai_client_prompt( 'test' );

        return (bool) $builder->is_supported_for_text_generation();
    }

    /**
     * Send a message to the WordPress native AI client.
     *
     * @throws RuntimeException If the WordPress native AI client is unavailable.
     * @throws RuntimeException If the AI client returns a `WP_Error`.
     *
     * @param string $text Message to send.
     *
     * @return string AI response.
     */
    public function prompt( string $text ): string {
        if ( ! $this->is_available() ) {
            throw new RuntimeException( 'WordPress native AI client is not available' );
        }

        // @phpstan-ignore-next-line function.notFound
        $result = wp_ai_client_prompt( $text )
            ->using_system_instruction( $this->system_prompt )
            ->generate_text();

        if ( is_wp_error( $result ) ) {
            throw new RuntimeException( $result->get_error_message() );
        }

        return (string) $result;
    }

    /**
     * Send a message to the WordPress native AI client and request structured JSON output.
     *
     * @throws RuntimeException If the WordPress native AI client is unavailable.
     * @throws RuntimeException If the AI client returns a `WP_Error`.
     *
     * @param string                $text   Message to send.
     * @param array<string, mixed>  $schema JSON schema describing the expected response shape.
     *
     * @return string AI response (JSON string).
     */
    public function prompt_json( string $text, array $schema ): string {
        if ( ! $this->is_available() ) {
            throw new RuntimeException( 'WordPress native AI client is not available' );
        }

        // @phpstan-ignore-next-line function.notFound
        $result = wp_ai_client_prompt( $text )
            ->using_system_instruction( $this->system_prompt )
            ->as_json_response( $schema )
            ->generate_text();

        if ( is_wp_error( $result ) ) {
            throw new RuntimeException( $result->get_error_message() );
        }

        return (string) $result;
    }

}
