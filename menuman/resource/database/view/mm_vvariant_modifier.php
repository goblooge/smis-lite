<?php  
global $wpdb;
$query = "CREATE OR REPLACE view mm_vvariant_modifier AS 
                    SELECT 
                        mm_variant_modifier.id_variant,
                        mm_variant_modifier.id_modifier,
                        mm_variant_modifier.id_grup_modifier,
                        mm_variant_modifier.grup_modifier,
                        mm_variant_modifier.id_item,
                        mm_variant_modifier.price,
                        mm_variant_modifier.disable,
                        mm_variant_modifier.prop,
                        mm_modifier.name as name_modifier,
                        mm_modifier.order_number, 
                        mm_modifier.photo as photo, 
                        mm_modifier.price as mod_price 
                    FROM mm_variant_modifier LEFT JOIN mm_modifier ON mm_variant_modifier.id_modifier = mm_modifier.id 
                    ORDER BY mm_modifier.order_number ASC";
$wpdb->query($query);

