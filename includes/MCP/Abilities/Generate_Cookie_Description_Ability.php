<?php
/**
 * Generate cookie description ability.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP\Abilities;

use Pressidium\WP\CookieConsent\AI\AI_API;
use Pressidium\WP\CookieConsent\Logging\Logger;
use Pressidium\WP\CookieConsent\MCP\Abstract_Ability;
use Pressidium\WP\CookieConsent\Settings;

use WP_Error;

use Exception;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * Generate an AI-authored description for a cookie name.
 *
 * Delegates to `AI_API::describe_cookie()`, which the
 * `ai/generate-cookie-description` REST endpoint uses as well.
 *
 * @since 2.0.0
 */
final class Generate_Cookie_Description_Ability extends Abstract_Ability {

    /**
     * @var AI_API `AI_API` instance.
     */
    private AI_API $ai_api;

    /**
     * Generate_Cookie_Description_Ability constructor.
     *
     * @param Settings $settings
     * @param Logger   $logger
     * @param AI_API   $ai_api
     */
    public function __construct( Settings $settings, Logger $logger, AI_API $ai_api ) {
        parent::__construct( $settings, $logger );

        $this->ai_api = $ai_api;
    }

    /**
     * Ability ID (e.g. `pressidium-cookie-consent/list-cookies`).
     *
     * @return string
     */
    public function get_id(): string {
        return self::NAMESPACE_PREFIX . '/generate-cookie-description';
    }

    /**
     * Return the human-readable label of the ability.
     *
     * @return string
     */
    public function get_label(): string {
        return __( 'Generate cookie description', 'pressidium-cookie-consent' );
    }

    /**
     * Return a description of what the ability does.
     *
     * @return string
     */
    public function get_description(): string {
        return __( 'Generate a human-readable description for a cookie by name using the configured AI provider. Returns null if the AI cannot identify the cookie.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the JSON schema of the input arguments `execute()` accepts.
     *
     * @return array<string, mixed>
     */
    public function get_input_schema(): array {
        return array(
            'type'                 => 'object',
            'required'             => array( 'cookie_name' ),
            'properties'           => array(
                'cookie_name' => array(
                    'type'      => 'string',
                    'minLength' => 1,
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
            'type'       => 'object',
            'required'   => array( 'success' ),
            'properties' => array(
                'success'     => array( 'type' => 'boolean' ),
                'description' => array( 'type' => array( 'string', 'null' ) ),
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
        return false;
    }

    /**
     * Execute the ability.
     *
     * @param array<string, mixed> $input Input arguments matching `input_schema`.
     *
     * @return array{success: bool, description: string|null}|WP_Error Payload matching `output_schema`, or an error.
     */
    public function execute( array $input ) {
        $cookie_name = (string) ( $input['cookie_name'] ?? '' );

        try {
            $description = $this->ai_api->describe_cookie( $cookie_name );
        } catch ( Exception $exception ) {
            $this->logger->log_exception( $exception );

            return new WP_Error(
                'cookie_description_failed',
                __( 'Could not generate a cookie description. Check the logs of the plugin for details.', 'pressidium-cookie-consent' ),
                array( 'status' => 500 ) // 500 Internal Server Error
            );
        }

        if ( is_wp_error( $description ) ) {
            // The AI could not be initialized (e.g. no provider is configured)
            return $description;
        }

        return array(
            'success'     => true,
            'description' => $description,
        );
    }

}
