<?php

add_action('graphql_register_types', function() {
    // Define supporting types with unique prefixes
    register_graphql_object_type('CustomImage', [
        'description' => __('Product image details.', 'your-text-domain'),
        'fields' => [
            'altText' => ['type' => 'String'],
            'id' => ['type' => 'ID'],
            'sourceUrl' => ['type' => 'String'],
        ],
    ]);

    register_graphql_object_type('CustomProductNode', [
        'description' => __('Product details.', 'your-text-domain'),
        'fields' => [
            'name' => ['type' => 'String'],
            'image' => ['type' => 'CustomImage'],
        ],
    ]);

    register_graphql_object_type('CustomLineItem', [
        'description' => __('A line item in the order.', 'your-text-domain'),
        'fields' => [
            'id' => ['type' => 'ID'],
            'quantity' => ['type' => 'Int'],
            'total' => ['type' => 'String'],
            'product' => ['type' => 'CustomProductNode'],
        ],
    ]);

    register_graphql_object_type('CustomLineItemEdge', [
        'description' => __('An edge in the CustomLineItem connection.', 'your-text-domain'),
        'fields' => [
            'node' => ['type' => 'CustomLineItem'],
            'cursor' => ['type' => 'String'],
        ],
    ]);

    register_graphql_object_type('CustomLineItemConnection', [
        'description' => __('Connection for CustomLineItems.', 'your-text-domain'),
        'fields' => [
            'nodes' => ['type' => ['list_of' => 'CustomLineItem']],
            'edges' => ['type' => ['list_of' => 'CustomLineItemEdge']],
            'pageInfo' => ['type' => 'PageInfo'], // Provided by WPGraphQL
        ],
    ]);

    register_graphql_object_type('CustomShippingLine', [
        'description' => __('A shipping line in the order.', 'your-text-domain'),
        'fields' => [
            'id' => ['type' => 'ID'],
            'orderId' => ['type' => 'ID'],
            'methodTitle' => ['type' => 'String'],
        ],
    ]);

    register_graphql_object_type('CustomShippingLineEdge', [
        'description' => __('An edge in the CustomShippingLine connection.', 'your-text-domain'),
        'fields' => [
            'node' => ['type' => 'CustomShippingLine'],
            'cursor' => ['type' => 'String'],
        ],
    ]);

    register_graphql_object_type('CustomShippingLineConnection', [
        'description' => __('Connection for CustomShippingLines.', 'your-text-domain'),
        'fields' => [
            'nodes' => ['type' => ['list_of' => 'CustomShippingLine']],
            'edges' => ['type' => ['list_of' => 'CustomShippingLineEdge']],
            'pageInfo' => ['type' => 'PageInfo'],
        ],
    ]);

    register_graphql_object_type('CustomShippingAddress', [
        'description' => __('Shipping address.', 'your-text-domain'),
        'fields' => [
            'address1' => ['type' => 'String'],
            'city' => ['type' => 'String'],
            'country' => ['type' => 'String'],
            'firstName' => ['type' => 'String'],
            'lastName' => ['type' => 'String'],
            'postcode' => ['type' => 'String'],
            'state' => ['type' => 'String'],
        ],
    ]);

    register_graphql_object_type('CustomOrderDetails', [
        'description' => __('Order details.', 'your-text-domain'),
        'fields' => [
            'id' => ['type' => 'ID'],
            'orderNumber' => ['type' => 'String'],
            'date' => ['type' => 'String'],
            'status' => ['type' => 'String'],
            'total' => ['type' => 'String'],
            'subtotal' => ['type' => 'String'],
            'shippingTotal' => ['type' => 'String'],
            'lineItems' => ['type' => 'CustomLineItemConnection'],
            'paymentMethodTitle' => ['type' => 'String'],
            'shipping' => ['type' => 'CustomShippingAddress'],
            'shippingLines' => ['type' => 'CustomShippingLineConnection'],
        ],
    ]);

    // Register the query field
    register_graphql_field('RootQuery', 'orderByIdAndEmail', [
        'type' => 'CustomOrderDetails',
        'description' => __('Get order details by order ID and billing email.', 'your-text-domain'),
        'args' => [
            'orderId' => ['type' => 'ID'],
            'billingEmail' => ['type' => 'String'],
        ],
        'resolve' => function($root, $args, $context, $info) {
            $order_id = $args['orderId'];
            $billing_email = $args['billingEmail'];
            $order = wc_get_order($order_id);

            // Validate order and billing email
            if (!$order || strtolower($order->get_billing_email()) !== strtolower($billing_email)) {
                return null;
            }

            // Prepare CustomLineItem nodes and edges
            $line_items_nodes = [];
            $line_items_edges = [];
            foreach ($order->get_items() as $item_id => $item) {
                $product = $item->get_product();
                $image = $product ? wp_get_attachment_image_src($product->get_image_id(), 'full') : null;
                $node = [
                    'id' => $item_id,
                    'quantity' => $item->get_quantity(),
                    'total' => $item->get_total(),
                    'product' => $product ? [
                        'name' => $product->get_name(),
                        'image' => $image ? [
                            'altText' => get_post_meta($product->get_image_id(), '_wp_attachment_image_alt', true),
                            'id' => $product->get_image_id(),
                            'sourceUrl' => $image[0],
                        ] : null,
                    ] : null,
                ];
                $line_items_nodes[] = $node;
                $line_items_edges[] = [
                    'node' => $node,
                    'cursor' => base64_encode($item_id),
                ];
            }

            // Prepare CustomShippingLine nodes and edges
            $shipping_lines_nodes = [];
            $shipping_lines_edges = [];
            foreach ($order->get_shipping_methods() as $shipping_item_id => $shipping_item) {
                $node = [
                    'id' => $shipping_item_id,
                    'orderId' => $order->get_id(),
                    'methodTitle' => $shipping_item->get_method_title(),
                ];
                $shipping_lines_nodes[] = $node;
                $shipping_lines_edges[] = [
                    'node' => $node,
                    'cursor' => base64_encode($shipping_item_id),
                ];
            }

            // Return the CustomOrderDetails object
            return [
                'id' => $order->get_id(),
                'orderNumber' => $order->get_order_number(),
                'date' => $order->get_date_created()->format('Y-m-d H:i:s'),
                'status' => $order->get_status(),
                'total' => $order->get_total(),
                'subtotal' => $order->get_subtotal(),
                'shippingTotal' => $order->get_shipping_total(),
                'lineItems' => [
                    'nodes' => $line_items_nodes,
                    'edges' => $line_items_edges,
                    'pageInfo' => [
                        'hasNextPage' => false,
                        'endCursor' => end($line_items_edges)['cursor'] ?? null,
                    ],
                ],
                'paymentMethodTitle' => $order->get_payment_method_title(),
                'shipping' => [
                    'address1' => $order->get_shipping_address_1(),
                    'city' => $order->get_shipping_city(),
                    'country' => $order->get_shipping_country(),
                    'firstName' => $order->get_shipping_first_name(),
                    'lastName' => $order->get_shipping_last_name(),
                    'postcode' => $order->get_shipping_postcode(),
                    'state' => $order->get_shipping_state(),
                ],
                'shippingLines' => [
                    'nodes' => $shipping_lines_nodes,
                    'edges' => $shipping_lines_edges,
                    'pageInfo' => [
                        'hasNextPage' => false,
                        'endCursor' => end($shipping_lines_edges)['cursor'] ?? null,
                    ],
                ],
            ];
        },
    ]);
});