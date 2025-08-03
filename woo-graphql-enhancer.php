<?php

/**
*
* Plugin Name: Woo GraphQL Enhancer
* Description: Extends WooGraphQL functionality.
* Plugin URI: https://github.com/satyam95/woo-graphql-enhancer
* Plugin Author: SATYAM SAGAR
* Author URI: https://satyam.works/
* Version: 1.0
* License:     GPL-2.0+
* License URI: http://www.gnu.org/licenses/gpl-2.0.txt
* Text Domain: custom-graphql-order-details
*
*/

if (! defined('ABSPATH')) {
  die;
}

require_once(plugin_dir_path(__FILE__).'/inc/wge_password_retrieve.php');
require_once(plugin_dir_path(__FILE__).'/inc/wge_product_category.php');
require_once(plugin_dir_path(__FILE__).'/inc/wge_country.php');
require_once(plugin_dir_path(__FILE__).'/inc/wge_order_by_id_and_email.php');
require_once(plugin_dir_path(__FILE__).'/inc/wge_orders_by_customer_id.php');

