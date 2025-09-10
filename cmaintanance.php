<?php
/**
 * Plugin Name: Maintenance Mode
 * Plugin URI: https://example.com/
 * Description: Puts the site in a simple maintenance mode with a custom front page.
 * Version: 1.0
 * Author: Carlon van Spijker
 * Author URI: https://example.com/
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Redirects non-logged-in users to the maintenance page if mode is active.
 *
 * This function is hooked to the 'template_redirect' action, which fires
 * before any headers or template files are sent. This allows it to
 * completely replace the site's content.
 */
function activate_maintenance_mode() {
    // Get the maintenance mode setting. `get_option` will return false if the option doesn't exist.
    $maintenance_mode_active = get_option('maintenance_mode_active');
    error_log('Maintenance Mode: maintenance_mode_active option value is: ' . var_export($maintenance_mode_active, true));

    // Check if the current user can manage options (i.e., is an administrator).
    $is_admin = current_user_can('manage_options');
    error_log('Maintenance Mode: Is current user an admin? ' . var_export($is_admin, true));

    // Check if maintenance mode is active AND the user is not a logged-in administrator.
    if ($maintenance_mode_active && !$is_admin) {
        error_log('Maintenance Mode: Condition met. Displaying maintenance page.');
        // Output the maintenance page HTML.
        echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Under Maintenance</title>
    <style>
        @import url("https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap");
        body {
            background-color: #f7f7f7;
            font-family: "Inter", sans-serif;
            color: #333;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            text-align: center;
        }
        .container {
            background-color: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            max-width: 500px;
        }
        .icon {
            font-size: 80px;
            color: #ffc107;
            margin-bottom: 20px;
        }
        h1 {
            font-size: 2.5em;
            font-weight: 700;
            margin: 0 0 10px;
        }
        p {
            font-size: 1.1em;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">&#9881;</div>
        <h1>Sorry, we are currently under maintenance.</h1>
        <p>We are working to improve the website and will be back shortly. Thank you for your patience!</p>
    </div>
</body>
</html>';

        // Stop WordPress from loading the rest of the site.
        exit();
    } else {
        error_log('Maintenance Mode: Condition not met. Site will be displayed normally.');
    }
}
add_action('template_redirect', 'activate_maintenance_mode');

/**
 * Adds the settings page to the WordPress admin menu.
 */
function maintenance_mode_menu() {
    add_options_page(
        'Maintenance Mode Settings',
        'Maintenance Mode',
        'manage_options',
        'maintenance-mode-settings',
        'maintenance_mode_settings_page'
    );
}
add_action('admin_menu', 'maintenance_mode_menu');

/**
 * Renders the settings page content.
 */
function maintenance_mode_settings_page() {
    ?>
    <div class="wrap">
        <h1>Maintenance Mode Settings</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('maintenance-mode-options');
            do_settings_sections('maintenance-mode-settings');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

/**
 * Registers plugin settings and fields with WordPress.
 */
function maintenance_mode_settings() {
    // Register the setting and provide a sanitization callback to ensure the value is saved correctly.
    register_setting('maintenance-mode-options', 'maintenance_mode_active', 'sanitize_maintenance_mode_toggle');

    add_settings_section(
        'maintenance_mode_main_section',
        'Enable/Disable Maintenance Mode',
        'maintenance_mode_section_callback',
        'maintenance-mode-settings'
    );

    add_settings_field(
        'maintenance_mode_toggle',
        'Maintenance Mode',
        'maintenance_mode_field_callback',
        'maintenance-mode-settings',
        'maintenance_mode_main_section'
    );
}
add_action('admin_init', 'maintenance_mode_settings');

/**
 * Callback for the settings section description.
 */
function maintenance_mode_section_callback() {
    echo '<p>Use the checkbox below to enable or disable maintenance mode for your site.</p>';
}

/**
 * Callback for the settings field (the checkbox).
 *
 * A hidden input with the value '0' is added to ensure that a value is always
 * submitted, even if the checkbox is unchecked.
 */
function maintenance_mode_field_callback() {
    $maintenance_mode_active = get_option('maintenance_mode_active');
    ?>
    <input type="hidden" name="maintenance_mode_active" value="0" />
    <label for="maintenance_mode_active">
        <input type="checkbox" name="maintenance_mode_active" value="1" <?php checked(1, $maintenance_mode_active); ?> />
        Enable Maintenance Mode
    </label>
    <?php
}

/**
 * Sanitizes the maintenance mode toggle value.
 *
 * This function is used as a sanitization callback for the option.
 * It ensures the value is either 1 (enabled) or 0 (disabled).
 *
 * @param mixed $input The value from the form field.
 * @return int The sanitized value (1 or 0).
 */
function sanitize_maintenance_mode_toggle($input) {
    return ($input) ? 1 : 0;
}
