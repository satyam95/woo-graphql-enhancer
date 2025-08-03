<?php

add_action('graphql_register_types', function () {
    register_graphql_connection([
        'fromType'      => 'RootQuery',
        'toType'        => 'Order',
        'fromFieldName' => 'ordersByCustomerId',
        'connectionArgs' => [
            'customerId' => [
                'type'        => 'Int',
                'description' => 'Filter orders by customer ID.',
            ],
        ],
        'resolve' => function ($source, $args, $context, $info) {
            $customer_id = isset($args['customerId']) ? absint($args['customerId']) : 0;
            $resolver = new \WPGraphQL\WooCommerce\Data\Connection\Order_Connection_Resolver($source, $args, $context, $info);

            // Only add the filter if a valid customer ID is provided.
            if ( $customer_id > 0 ) {
                $resolver->set_query_arg('customer', $customer_id);
            }

            return $resolver->get_connection();
        },
    ]);
});