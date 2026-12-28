<?php
/**
 * AI API.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2025 Pressidium
 */

namespace Pressidium\WP\CookieConsent\AI;

use Pressidium\WP\CookieConsent\Hooks\Actions;
use Pressidium\WP\CookieConsent\Logging\Logger;
use Pressidium\WP\CookieConsent\Options\Encryption_Exception;
use Pressidium\WP\CookieConsent\Options\Decryption_Exception;
use Pressidium\WP\CookieConsent\Options\Encrypted_Options;
use Pressidium\WP\CookieConsent\Settings;
use Pressidium\WP\CookieConsent\Emoji;

use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

use InvalidArgumentException;
use RuntimeException;
use Exception;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * AI_API class.
 *
 * @since 1.8.0
 */
final class AI_API implements Actions {

    /**
     * @var string REST route namespace.
     */
    const REST_NAMESPACE = 'pressidium-cookie-consent/v1';

    /**
     * @var string API key option key.
     */
    const API_KEY_OPTION_KEY = 'pressidium_cookie_consent_ai_api_key';

    /**
     * @var Logger `Logger` instance.
     */
    private Logger $logger;

    /**
     * @var Encrypted_Options `Encrypted_Options` instance.
     */
    private Encrypted_Options $encrypted_options;

    /**
     * @var Settings `Settings` instance.
     */
    private Settings $settings;

    /**
     * @var ?AI AI instance.
     */
    private ?AI $ai = null;

    /**
     * AI_API constructor.
     *
     * @param Logger            $logger
     * @param Encrypted_Options $encrypted_options
     * @param Settings          $settings
     */
    public function __construct(
        Logger $logger,
        Encrypted_Options $encrypted_options,
        Settings $settings
    ) {
        $this->logger            = $logger;
        $this->encrypted_options = $encrypted_options;
        $this->settings          = $settings;
    }

    /**
     * Return the value of the AI setting with the given key.
     *
     * @param string $key Setting key to retrieve.
     *
     * @return mixed Value of the setting, or `null` if not found.
     */
    private function get_ai_setting( string $key ) {
        $settings = Emoji::decode_array( $this->settings->get() );

        $ai_settings = $settings['pressidiumOptions']['ai'] ?? array();

        return $ai_settings[ $key ] ?? null;
    }

    /**
     * Update an AI setting.
     *
     * @param string $key   Setting key to update.
     * @param mixed  $value New value for the setting.
     *
     * @return bool Whether the setting was updated successfully.
     */
    private function update_ai_setting( string $key, $value ): bool {
        $settings = Emoji::decode_array( $this->settings->get() );

        $ai_settings         = $settings['pressidiumOptions']['ai'] ?? array();
        $ai_settings[ $key ] = $value;

        $settings['pressidiumOptions']['ai'] = $ai_settings;

        return $this->settings->set( $settings );
    }

    /**
     * Return the AI provider to use.
     *
     * Falls back to OpenAI when the WordPress native AI client is not available,
     * either because no provider is stored yet, or because the stored `wp` provider
     * is no longer available (e.g. its connector was removed, or the site was
     * downgraded to a WordPress version prior to 7.0). The stored provider is
     * kept as is, so the site goes back to it once it becomes available again.
     *
     * @return string
     */
    private function get_selected_provider(): string {
        $provider = $this->get_ai_setting( 'provider' );

        if ( is_null( $provider ) ) {
            // No provider stored yet, prefer the WordPress native AI client when available
            return AI_Factory::is_wp_native_available() ? 'wp' : 'openai';
        }

        if ( $provider === 'wp' && ! AI_Factory::is_wp_native_available() ) {
            // Fall back to OpenAI since the WordPress native AI client is not available
            return 'openai';
        }

        return $provider;
    }

    /**
     * Initialize the AI instance.
     *
     * @return AI|WP_Error AI instance, or a `WP_Error` describing why it could not be initialized.
     */
    private function init_ai() {
        try {
            $ai_provider = $this->get_selected_provider();

            if ( $ai_provider !== 'wp' && $this->get_ai_setting( 'provider' ) === 'wp' ) {
                $this->logger->warning( 'WordPress native AI client is not available, falling back to OpenAI' );
            }

            $provider_to_type_map = array(
                'openai' => 'gpt',
                'gemini' => 'gemini',
                'wp'     => 'wp',
            );

            $ai_type = $provider_to_type_map[ $ai_provider ] ?? $ai_provider;

            /*
             * The WordPress native client manages credentials itself,
             * so we skip the encrypted key lookup for it.
             */
            $api_key = $ai_type === 'wp' ? '' : $this->encrypted_options->get( self::API_KEY_OPTION_KEY );

            return AI_Factory::create( $ai_type )->init( $api_key );
        } catch ( InvalidArgumentException $exception ) {
            $this->logger->error( 'Could not instantiate AI instance' );

            return new WP_Error(
                'ai_provider_invalid',
                // phpcs:ignore Generic.Files.LineLength
                __( 'The selected AI provider is not supported. Please select a different provider.', 'pressidium-cookie-consent' )
            );
        } catch ( Decryption_Exception $exception ) {
            $this->logger->error( 'Could not decrypt API key' );

            return new WP_Error(
                'ai_api_key_undecryptable',
                // phpcs:ignore Generic.Files.LineLength
                __( 'The stored API key can no longer be decrypted, most likely because the security keys or salts of your site have changed. Please enter the API key again.', 'pressidium-cookie-consent' )
            );
        }
    }

    /**
     * Return the AI instance, initializing it on first use.
     *
     * @return AI|WP_Error AI instance, or a `WP_Error` describing why it could not be initialized.
     */
    private function get_ai() {
        if ( ! is_null( $this->ai ) ) {
            return $this->ai;
        }

        $ai = $this->init_ai();

        if ( $ai instanceof AI ) {
            $this->ai = $ai;
        }

        return $ai;
    }

    /**
     * Return a failed response for the given error.
     *
     * @param WP_Error $error Error describing why the request failed.
     *
     * @return WP_REST_Response
     */
    private function error_response( WP_Error $error ): WP_REST_Response {
        return rest_ensure_response(
            array(
                'success' => false,
                'code'    => $error->get_error_code(),
                'error'   => $error->get_error_message(),
            )
        );
    }

    /**
     * Update the selected AI provider.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function update_provider( WP_REST_Request $request ) {
        $provider = $request->get_param( 'provider' );
        $nonce    = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Updating AI provider failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $did_update = $this->update_ai_setting( 'provider', $provider );

        if ( ! $did_update ) {
            $this->logger->error( 'Could not update AI provider' );
            return rest_ensure_response( array( 'success' => false ) );
        }

        return rest_ensure_response( array( 'success' => true ) );
    }

    /**
     * Update the AI credentials.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function update_credentials( WP_REST_Request $request ) {
        $api_key = $request->get_param( 'api_key' );
        $nonce   = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Updating AI credentials failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $response = array( 'success' => false );

        /*
         * The WordPress native AI client manages credentials at the site level
         * (Settings -> Connectors), so we don't have to store our own API keys.
         */
        if ( $this->get_ai() instanceof WP_AI ) {
            return rest_ensure_response( array( 'success' => true ) );
        }

        try {
            $did_update = $this->encrypted_options->set( self::API_KEY_OPTION_KEY, $api_key );
            $did_update = $did_update && $this->update_ai_setting( 'model', null );

            if ( ! $did_update ) {
                $this->logger->error( 'Could not update AI API key' );
                return rest_ensure_response( $response );
            }
        } catch ( Encryption_Exception $exception ) {
            $this->logger->error( 'Could not encrypt AI API key' );
            return rest_ensure_response( $response );
        }

        return rest_ensure_response( array( 'success' => true ) );
    }

    /**
     * Update the selected AI model.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function update_model( WP_REST_Request $request ) {
        $model = $request->get_param( 'model' );
        $nonce = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Updating AI model failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $response = array( 'success' => false );

        $did_update = $this->update_ai_setting( 'model', $model );

        if ( ! $did_update ) {
            $this->logger->error( 'Could not update AI model' );
            return rest_ensure_response( $response );
        }

        return rest_ensure_response( array( 'success' => true ) );
    }

    /**
     * Return the selected AI provider.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function get_provider( WP_REST_Request $request ) {
        $nonce = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Fetching the selected AI provider failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $response = array( 'success' => false );

        try {
            $provider = $this->get_selected_provider();
        } catch ( RuntimeException | Exception $exception ) {
            $this->logger->log_exception( $exception );
            return rest_ensure_response( $response );
        }

        $response = array(
            'success'             => true,
            'provider'            => $provider,
            'wp_native_available' => AI_Factory::is_wp_native_available(),
        );

        return rest_ensure_response( $response );
    }

    /**
     * Return the available AI models.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function get_models( WP_REST_Request $request ) {
        $nonce = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Fetching the available AI models failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $response = array( 'success' => false );

        $ai = $this->get_ai();

        if ( is_wp_error( $ai ) ) {
            return $this->error_response( $ai );
        }

        /*
         * The WordPress native client picks the model itself, so we have no
         * list to display. Return an empty list with `success: true` so the
         * frontend does not display a misleading error.
         */
        if ( $ai instanceof WP_AI ) {
            return rest_ensure_response(
                array(
                    'success' => true,
                    'models'  => array(),
                )
            );
        }

        try {
            $models = $ai->get_models();
        } catch ( RuntimeException | Exception $exception ) {
            $this->logger->log_exception( $exception );
            return rest_ensure_response( $response );
        }

        $response = array(
            'success' => true,
            'models'  => $models,
        );

        return rest_ensure_response( $response );
    }

    /**
     * Return the selected AI model.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function get_model( WP_REST_Request $request ) {
        $nonce = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Fetching the selected AI model failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $response = array( 'success' => false );

        try {
            $model = $this->get_ai_setting( 'model' );

            if ( empty( $model ) ) {
                // If no model is set, use the default model
                $ai = $this->get_ai();

                if ( is_wp_error( $ai ) ) {
                    return $this->error_response( $ai );
                }

                $model = $ai->get_default_model();
            }
        } catch ( RuntimeException | Exception $exception ) {
            $this->logger->log_exception( $exception );
            return rest_ensure_response( $response );
        }

        if ( empty( $model ) ) {
            return rest_ensure_response( $response );
        }

        $response = array(
            'success' => true,
            'model'   => $model,
        );

        return rest_ensure_response( $response );
    }

    /**
     * Translate the specified text to the specified language.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function translate( WP_REST_Request $request ) {
        $text  = $request->get_param( 'text' );
        $lang  = $request->get_param( 'lang' );
        $nonce = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Translating failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $response = array( 'success' => false );

        $ai = $this->get_ai();

        if ( is_wp_error( $ai ) ) {
            return $this->error_response( $ai );
        }

        try {
            // Prompt the AI to translate the text
            $translation = $ai
                // phpcs:ignore Generic.Files.LineLength
                ->set_system_prompt( AI::TRANSLATE_SYSTEM_PROMPT )
                ->select_model( $this->get_ai_setting( 'model' ) )
                ->prompt( sprintf( 'Target Language: "%s"\nText to translate: "%s"', $lang, $text ) );
        } catch ( RuntimeException | Exception $exception ) {
            $this->logger->log_exception( $exception );
            return rest_ensure_response( $response );
        }

        $response = array(
            'success'     => true,
            'translation' => $translation,
        );

        return rest_ensure_response( $response );
    }

    /**
     * Translate the specified string representation of a JSON object to the specified language.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function translate_all( WP_REST_Request $request ) {
        $json  = $request->get_param( 'json' );
        $lang  = $request->get_param( 'lang' );
        $nonce = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Translating failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $response = array( 'success' => false );

        $ai = $this->get_ai();

        if ( is_wp_error( $ai ) ) {
            return $this->error_response( $ai );
        }

        $user_prompt = sprintf( 'Target Language: "%s"\nJSON to translate:\n"%s"', $lang, $json );

        try {
            /*
             * The WordPress native client supports structured output, so we
             * ask for a JSON schema mirroring the input shape. This is most
             * likely more reliable than asking the model to return JSON
             * through the system prompt alone.
             */
            if ( $ai instanceof WP_AI ) {
                $schema = $this->build_translate_all_schema( $json );

                if ( ! empty( $schema ) ) {
                    $translation = $ai
                        ->set_system_prompt( AI::TRANSLATE_ALL_SYSTEM_PROMPT )
                        ->prompt_json( $user_prompt, $schema );

                    return rest_ensure_response(
                        array(
                            'success'     => true,
                            'translation' => $translation,
                        )
                    );
                }
            }

            // Fallback to prompt-only used by GPT, Gemini, and WP native (when we could not build the schema)
            $translation = $ai
                // phpcs:ignore Generic.Files.LineLength
                ->set_system_prompt( AI::TRANSLATE_ALL_SYSTEM_PROMPT )
                ->select_model( $this->get_ai_setting( 'model' ) )
                ->prompt( $user_prompt );
        } catch ( RuntimeException | Exception $exception ) {
            $this->logger->log_exception( $exception );
            return rest_ensure_response( $response );
        }

        $response = array(
            'success'     => true,
            'translation' => $translation,
        );

        return rest_ensure_response( $response );
    }

    /**
     * Build a JSON schema mirroring the structure of the given JSON string.
     *
     * Used to request structured output from the WordPress native AI client
     * for the `translate_all` endpoint.
     *
     * @param string $json JSON string to mirror.
     *
     * @return array<string, mixed> JSON schema, or an empty array if the input
     *                              could not be decoded.
     */
    private function build_translate_all_schema( string $json ): array {
        $decoded = json_decode( $json, true );

        if ( is_null( $decoded ) ) {
            return array();
        }

        return $this->build_schema_for_value( $decoded );
    }

    /**
     * Recursively build a JSON schema fragment describing the given decoded value.
     *
     * @param mixed $value Decoded JSON value.
     *
     * @return array<string, mixed>
     */
    private function build_schema_for_value( $value ): array {
        if ( is_array( $value ) ) {
            // Distinguish associative arrays (objects) from sequential arrays (lists).
            $is_list = array_keys( $value ) === range( 0, count( $value ) - 1 );

            if ( $is_list ) {
                $items = empty( $value ) ? array( 'type' => 'string' ) : $this->build_schema_for_value( $value[0] );

                return array(
                    'type'  => 'array',
                    'items' => $items,
                );
            }

            $properties = array();
            $required   = array();

            foreach ( $value as $key => $child_value ) {
                $properties[ $key ] = $this->build_schema_for_value( $child_value );
                $required[]         = (string) $key;
            }

            return array(
                'type'                 => 'object',
                'properties'           => $properties,
                'required'             => $required,
                'additionalProperties' => false,
            );
        }

        if ( is_bool( $value ) ) {
            return array( 'type' => 'boolean' );
        }

        if ( is_int( $value ) ) {
            return array( 'type' => 'integer' );
        }

        if ( is_float( $value ) ) {
            return array( 'type' => 'number' );
        }

        // Default to string for null/string leaves.
        return array( 'type' => 'string' );
    }

    /**
     * Generate a description for the cookie with the given name.
     *
     * @param string $cookie_name Name of the cookie to describe.
     *
     * @throws RuntimeException|Exception If prompting the AI failed.
     *
     * @return string|null|WP_Error Cookie description, `null` if the AI doesn't know what the cookie does,
     *                              or a `WP_Error` if the AI could not be initialized.
     */
    public function describe_cookie( string $cookie_name ) {
        $ai = $this->get_ai();

        if ( is_wp_error( $ai ) ) {
            return $ai;
        }

        // Prompt the AI to generate a cookie description
        $description = $ai
            ->set_system_prompt( AI::COOKIE_DESCRIPTION_SYSTEM_PROMPT )
            ->select_model( $this->get_ai_setting( 'model' ) )
            ->prompt( sprintf( 'Cookie name: %s', $cookie_name ) );

        if ( strtolower( trim( $description ) ) === 'n/a' ) {
            // The AI doesn't know what the cookie does
            return null;
        }

        return $description;
    }

    /**
     * Generate a cookie description for the specified cookie name.
     *
     * @param WP_REST_Request $request
     *
     * @return WP_Error|WP_REST_Response
     */
    public function generate_cookie_description( WP_REST_Request $request ) {
        $cookie_name = $request->get_param( 'cookie_name' );
        $nonce       = $request->get_param( 'nonce' );

        // Validate nonce
        if ( ! wp_verify_nonce( $nonce, 'pressidium_cookie_consent_rest' ) ) {
            $this->logger->error( 'Generating cookie description failed due to invalid nonce' );

            return new WP_Error(
                'invalid_nonce',
                __( 'Invalid nonce.', 'pressidium-cookie-consent' ),
                array( 'status' => 403 )
            );
        }

        $response = array( 'success' => false );

        try {
            $description = $this->describe_cookie( $cookie_name );
        } catch ( RuntimeException | Exception $exception ) {
            $this->logger->log_exception( $exception );
            return rest_ensure_response( $response );
        }

        if ( is_wp_error( $description ) ) {
            return $this->error_response( $description );
        }

        $response = array(
            'success'     => true,
            'description' => $description,
        );

        return rest_ensure_response( $response );
    }

    /**
     * Register REST routes.
     *
     * @return void
     */
    public function register_rest_routes(): void {
        $did_register_routes = register_rest_route(
            self::REST_NAMESPACE,
            '/ai/provider',
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'update_provider' ),
                'args'                => array(
                    'nonce'    => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'provider' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/ai/credentials',
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'update_credentials' ),
                'args'                => array(
                    'nonce'   => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'api_key' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/ai/model',
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'update_model' ),
                'args'                => array(
                    'nonce' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'model' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/ai/provider',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_provider' ),
                'args'                => array(
                    'nonce' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/ai/models',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_models' ),
                'args'                => array(
                    'nonce' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/ai/model',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_model' ),
                'args'                => array(
                    'nonce' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/ai/translate',
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'translate' ),
                'args'                => array(
                    'nonce' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'text'  => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'lang'  => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/ai/translate-all',
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'translate_all' ),
                'args'                => array(
                    'nonce' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'json'  => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'lang'  => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        $did_register_routes = $did_register_routes && register_rest_route(
            self::REST_NAMESPACE,
            '/ai/cookie-description',
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'generate_cookie_description' ),
                'args'                => array(
                    'nonce'       => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'cookie_name' => array(
                        'type'              => 'string',
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            )
        );

        if ( ! $did_register_routes ) {
            $this->logger->error( 'Could not register REST route(s)' );
        }
    }

    /**
     * Return the actions to register.
     *
     * @return array<string, array{0: string, 1?: int, 2?: int}>
     */
    public function get_actions(): array {
        return array(
            'rest_api_init' => array( 'register_rest_routes' ),
        );
    }

}
