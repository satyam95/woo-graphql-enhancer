<?php

add_action( 'graphql_register_types', function() {
    register_graphql_field( 'ProductCategory', 'allAttributes', [
        'type' => [ 'list_of' => 'AttributeGroup' ], // Custom GraphQL type
        'description' => __( 'List of unique attributes for products in this category, including names and counts.', 'your-textdomain' ),
        'resolve' => function( $category ) {
            $category_slug = $category->slug; // Use category slug instead of ID

            // Retrieve all products in the category
            $products = wc_get_products([
                'category' => [$category_slug],
                'limit' => -1,
            ]);

            $attributes_data = [];

            foreach ($products as $product) {
                $attributes = $product->get_attributes();
                foreach ($attributes as $attribute) {
                    $taxonomy = $attribute->get_name(); // e.g., 'pa_color'

                    // Skip non-taxonomy attributes
                    if (!taxonomy_exists($taxonomy)) {
                        continue;
                    }

                    // Fetch taxonomy label (actual name, e.g., "Color" for `pa_color`)
                    $taxonomy_label = get_taxonomy($taxonomy)->labels->singular_name;

                    // Fetch term IDs and convert to names and counts
                    $term_ids = $attribute->get_options();
                    foreach ($term_ids as $term_id) {
                        $term = get_term($term_id);

                        if ($term) {
                            $term_name = $term->name;
                            $term_count = $term->count;

                            if (!isset($attributes_data[$taxonomy])) {
                                $attributes_data[$taxonomy] = [
                                    'label' => $taxonomy_label,
                                    'options' => [],
                                ];
                            }

                            // Ensure unique options and add counts
                            if (!isset($attributes_data[$taxonomy]['options'][$term_name])) {
                                $attributes_data[$taxonomy]['options'][$term_name] = [
                                    'name' => $term_name,
                                    'count' => $term_count,
                                ];
                            }
                        }
                    }
                }
            }

            // Format attributes for GraphQL
            $formatted_attributes = [];
            foreach ($attributes_data as $taxonomy => $data) {
                $formatted_options = array_map(function ($option) {
                    return $option;
                }, $data['options']);

                $formatted_attributes[] = [
                    'name' => $taxonomy,
                    'label' => $data['label'],
                    'options' => $formatted_options,
                ];
            }

            return $formatted_attributes;
        },
    ]);

    // Define the custom AttributeGroup type
    register_graphql_object_type( 'AttributeGroup', [
        'fields' => [
            'name' => [
                'type' => 'String',
                'description' => __( 'The taxonomy name (e.g., pa_color)', 'your-textdomain' ),
            ],
            'label' => [
                'type' => 'String',
                'description' => __( 'The human-readable name of the attribute (e.g., Color)', 'your-textdomain' ),
            ],
            'options' => [
                'type' => [ 'list_of' => 'AttributeOption' ],
                'description' => __( 'The available options for this attribute', 'your-textdomain' ),
            ],
        ],
    ]);

    // Define the custom AttributeOption type
    register_graphql_object_type( 'AttributeOption', [
        'fields' => [
            'name' => [
                'type' => 'String',
                'description' => __( 'The option name (e.g., Red)', 'your-textdomain' ),
            ],
            'count' => [
                'type' => 'Int',
                'description' => __( 'The number of products with this option', 'your-textdomain' ),
            ],
        ],
    ]);
});