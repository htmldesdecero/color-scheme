<?php

/**
 * @package Color Scheme
 */
/*
Plugin Name: Color Scheme
Description: Color Scheme (For Alexynior)
Version: 1.3.0
Author: Thanh Minh
License: Private
*/

if (!defined('ABSPATH') && !defined('ALEXIS_CS_TEST')) {
    exit;
}

class AlexisColorScheme
{
    function __construct()
    {
        add_shortcode('color-scheme-table', array($this, 'color_scheme_table'));
        add_shortcode('color-scheme-picker', array($this, 'color_scheme_picker'));
    }

    function color_scheme_table()
    {
        ob_start();
        include __DIR__ . '/shortcode/colors-table.php';
        return ob_get_clean();
    }

    function color_scheme_picker()
    {
        ob_start();
        include __DIR__ . '/shortcode/color-picker.php';
        return ob_get_clean();
    }
}

$alexis_color_scheme = new AlexisColorScheme();
