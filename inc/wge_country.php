<?php

add_action( 'graphql_register_types', function() {
    // Define a custom Country type.
    register_graphql_object_type( 'Country', [
      'description' => __( 'A country object with a code and name', 'your-textdomain' ),
      'fields'      => [
        'code' => [
          'type'        => 'String',
          'description' => __( 'The country code', 'your-textdomain' ),
        ],
        'name' => [
          'type'        => 'String',
          'description' => __( 'The country name', 'your-textdomain' ),
        ],
      ],
    ] );
  
    // Register the shippingCountries field on the RootQuery.
    register_graphql_field( 'RootQuery', 'shippingCountries', [
      'type'        => ['list_of' => 'Country'],
      'description' => __( 'List of shipping countries available in WooCommerce', 'your-textdomain' ),
      'resolve'     => function() {
        if ( function_exists( 'WC' ) ) {
          $countries = WC()->countries->get_shipping_countries();
          $result = [];
          foreach ( $countries as $code => $name ) {
            $result[] = [ 'code' => $code, 'name' => $name ];
          }
          return $result;
        }
        return [];
      },
    ] );
  } );