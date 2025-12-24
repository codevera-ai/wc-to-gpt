<?php
/**
 * Maps WooCommerce products to OpenAI feed format.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Feed;

use WC_Product;
use WC_Product_Variation;

defined( 'ABSPATH' ) || exit;

/**
 * Product Mapper class.
 */
class Product_Mapper {

	/**
	 * Meta key prefix.
	 */
	private const META_PREFIX = '_wctogpt_';

	/**
	 * Plugin settings.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->settings = get_option( 'wctogpt_settings', array() );
	}

	/**
	 * Map a product to OpenAI feed format.
	 *
	 * @param WC_Product $product The WooCommerce product.
	 * @return array|null The mapped product data or null if should be skipped.
	 */
	public function map( WC_Product $product ) {
		// Check if excluded.
		if ( $this->is_excluded( $product ) ) {
			return null;
		}

		// Check for required identifiers.
		if ( ! $this->has_required_identifiers( $product ) ) {
			return null;
		}

		$data = array(
			'id'                 => (string) $product->get_id(),
			'title'              => $this->get_title( $product ),
			'description'        => $this->get_description( $product ),
			'link'               => $product->get_permalink(),
			'enable_search'      => true,
			'enable_checkout'    => false,
			'image_link'         => $this->get_image_link( $product ),
			'price'              => $this->format_price( $product->get_regular_price() ),
			'availability'       => $this->map_availability( $product->get_stock_status() ),
			'inventory_quantity' => $this->get_inventory_quantity( $product ),
			'product_category'   => $this->get_category_hierarchy( $product ),
			'seller_name'        => $this->get_seller_name(),
			'seller_url'         => home_url(),
			'condition'          => 'new',
		);

		// Add GTIN or MPN (required identifier).
		$gtin = $this->get_meta( $product, 'gtin' );
		if ( ! empty( $gtin ) ) {
			$data['gtin'] = $gtin;
		} else {
			$data['mpn'] = $this->get_mpn( $product );
		}

		// Add brand.
		$brand = $this->get_brand( $product );
		if ( ! empty( $brand ) ) {
			$data['brand'] = $brand;
		}

		// Add material.
		$material = $this->get_material( $product );
		if ( ! empty( $material ) ) {
			$data['material'] = $material;
		}

		// Add weight.
		$weight = $this->get_weight( $product );
		if ( ! empty( $weight ) ) {
			$data['weight'] = $weight;
		}

		// Add sale price if applicable.
		$sale_data = $this->get_sale_price_data( $product );
		if ( $sale_data ) {
			$data = array_merge( $data, $sale_data );
		}

		// Add additional images.
		$additional_images = $this->get_additional_images( $product );
		if ( ! empty( $additional_images ) ) {
			$data['additional_image_link'] = $additional_images;
		}

		// Add review data.
		$review_data = $this->get_review_data( $product );
		if ( $review_data ) {
			$data = array_merge( $data, $review_data );
		}

		return $data;
	}

	/**
	 * Map a product variation to OpenAI feed format.
	 *
	 * @param WC_Product_Variation $variation The variation.
	 * @param WC_Product           $parent    The parent product.
	 * @return array|null
	 */
	public function map_variation( WC_Product_Variation $variation, WC_Product $parent ) {
		// Check if parent is excluded.
		if ( $this->is_excluded( $parent ) ) {
			return null;
		}

		// Check for required identifiers (check both variation and parent).
		if ( ! $this->has_required_identifiers( $variation, $parent ) ) {
			return null;
		}

		$data = array(
			'id'                 => (string) $variation->get_id(),
			'item_group_id'      => (string) $parent->get_id(),
			'title'              => $this->get_variation_title( $variation, $parent ),
			'description'        => $this->get_description( $parent ),
			'link'               => $variation->get_permalink(),
			'enable_search'      => true,
			'enable_checkout'    => false,
			'image_link'         => $this->get_image_link( $variation ) ?: $this->get_image_link( $parent ),
			'price'              => $this->format_price( $variation->get_regular_price() ),
			'availability'       => $this->map_availability( $variation->get_stock_status() ),
			'inventory_quantity' => $this->get_inventory_quantity( $variation ),
			'product_category'   => $this->get_category_hierarchy( $parent ),
			'seller_name'        => $this->get_seller_name(),
			'seller_url'         => home_url(),
			'condition'          => 'new',
		);

		// Add GTIN or MPN.
		$gtin = $this->get_meta( $variation, 'gtin' ) ?: $this->get_meta( $parent, 'gtin' );
		if ( ! empty( $gtin ) ) {
			$data['gtin'] = $gtin;
		} else {
			$data['mpn'] = $this->get_mpn( $variation, $parent );
		}

		// Add brand (inherit from parent if not set on variation).
		$brand = $this->get_brand( $parent );
		if ( ! empty( $brand ) ) {
			$data['brand'] = $brand;
		}

		// Add material (inherit from parent if not set on variation).
		$material = $this->get_material( $parent );
		if ( ! empty( $material ) ) {
			$data['material'] = $material;
		}

		// Add weight.
		$weight = $this->get_weight( $variation );
		if ( ! empty( $weight ) ) {
			$data['weight'] = $weight;
		}

		// Add variant attributes.
		$attributes = $variation->get_attributes();
		foreach ( $attributes as $attr_name => $attr_value ) {
			$normalized_name = $this->normalize_attribute_name( $attr_name );
			if ( in_array( $normalized_name, array( 'color', 'size' ), true ) ) {
				$data[ $normalized_name ] = $attr_value;
			}
		}

		// Add sale price if applicable.
		$sale_data = $this->get_sale_price_data( $variation );
		if ( $sale_data ) {
			$data = array_merge( $data, $sale_data );
		}

		return $data;
	}

	/**
	 * Check if a product is excluded from the feed.
	 *
	 * @param WC_Product $product The product.
	 * @return bool
	 */
	private function is_excluded( WC_Product $product ) {
		return 'yes' === get_post_meta( $product->get_id(), self::META_PREFIX . 'exclude', true );
	}

	/**
	 * Check if product has required identifiers (GTIN or MPN/SKU).
	 *
	 * Always returns true since we use product ID as fallback MPN.
	 *
	 * @param WC_Product      $product The product.
	 * @param WC_Product|null $parent  Optional parent product for variations.
	 * @return bool
	 */
	private function has_required_identifiers( WC_Product $product, WC_Product $parent = null ) {
		// Always return true - we use product ID as fallback MPN.
		return true;
	}

	/**
	 * Get product title.
	 *
	 * @param WC_Product $product The product.
	 * @return string
	 */
	private function get_title( WC_Product $product ) {
		return $product->get_name();
	}

	/**
	 * Get variation title with attributes.
	 *
	 * @param WC_Product_Variation $variation The variation.
	 * @param WC_Product           $parent    The parent product.
	 * @return string
	 */
	private function get_variation_title( WC_Product_Variation $variation, WC_Product $parent ) {
		$title      = $parent->get_name();
		$attributes = $variation->get_attributes();

		if ( ! empty( $attributes ) ) {
			$attr_parts = array();
			foreach ( $attributes as $attr_value ) {
				if ( ! empty( $attr_value ) ) {
					$attr_parts[] = $attr_value;
				}
			}
			if ( ! empty( $attr_parts ) ) {
				$title .= ' - ' . implode( ', ', $attr_parts );
			}
		}

		return $title;
	}

	/**
	 * Get product description.
	 *
	 * @param WC_Product $product The product.
	 * @return string
	 */
	private function get_description( WC_Product $product ) {
		// Check for custom description.
		$custom_desc = get_post_meta( $product->get_id(), self::META_PREFIX . 'custom_description', true );
		if ( ! empty( $custom_desc ) ) {
			return mb_substr( wp_strip_all_tags( $custom_desc ), 0, WCTOGPT_DESCRIPTION_MAX_LENGTH );
		}

		// Use product description or short description.
		$description = $product->get_description();
		if ( empty( $description ) ) {
			$description = $product->get_short_description();
		}

		return mb_substr( wp_strip_all_tags( $description ), 0, WCTOGPT_DESCRIPTION_MAX_LENGTH );
	}

	/**
	 * Get the product image link.
	 *
	 * @param WC_Product $product The product.
	 * @return string
	 */
	private function get_image_link( WC_Product $product ) {
		$image_id = $product->get_image_id();
		if ( ! $image_id ) {
			return '';
		}

		return wp_get_attachment_url( $image_id ) ?: '';
	}

	/**
	 * Format price with currency.
	 *
	 * @param string|float $price The price.
	 * @return string
	 */
	private function format_price( $price ) {
		if ( empty( $price ) ) {
			return '';
		}

		$currency = get_woocommerce_currency();
		return number_format( (float) $price, 2, '.', '' ) . ' ' . $currency;
	}

	/**
	 * Map WooCommerce stock status to OpenAI availability.
	 *
	 * @param string $stock_status The WC stock status.
	 * @return string
	 */
	private function map_availability( $stock_status ) {
		switch ( $stock_status ) {
			case 'instock':
				return 'in_stock';
			case 'outofstock':
				return 'out_of_stock';
			case 'onbackorder':
				return 'backorder';
			default:
				return 'in_stock';
		}
	}

	/**
	 * Get inventory quantity.
	 *
	 * @param WC_Product $product The product.
	 * @return int|null
	 */
	private function get_inventory_quantity( WC_Product $product ) {
		if ( ! $product->managing_stock() ) {
			return null;
		}

		return (int) $product->get_stock_quantity();
	}

	/**
	 * Get product category hierarchy.
	 *
	 * @param WC_Product $product The product.
	 * @return string
	 */
	private function get_category_hierarchy( WC_Product $product ) {
		$terms = get_the_terms( $product->get_id(), 'product_cat' );

		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}

		// Find the deepest category.
		$deepest_term = null;
		$max_depth    = -1;

		foreach ( $terms as $term ) {
			$depth = $this->get_term_depth( $term );
			if ( $depth > $max_depth ) {
				$max_depth    = $depth;
				$deepest_term = $term;
			}
		}

		if ( ! $deepest_term ) {
			return '';
		}

		// Build hierarchy.
		$hierarchy = array( $deepest_term->name );
		$parent_id = $deepest_term->parent;

		while ( $parent_id ) {
			$parent_term = get_term( $parent_id, 'product_cat' );
			if ( ! $parent_term || is_wp_error( $parent_term ) ) {
				break;
			}
			array_unshift( $hierarchy, $parent_term->name );
			$parent_id = $parent_term->parent;
		}

		return implode( ' > ', $hierarchy );
	}

	/**
	 * Get the depth of a term in its taxonomy hierarchy.
	 *
	 * @param object $term The term object.
	 * @return int
	 */
	private function get_term_depth( $term ) {
		$depth     = 0;
		$parent_id = $term->parent;

		while ( $parent_id ) {
			$depth++;
			$parent = get_term( $parent_id, 'product_cat' );
			if ( ! $parent || is_wp_error( $parent ) ) {
				break;
			}
			$parent_id = $parent->parent;
		}

		return $depth;
	}

	/**
	 * Get the seller name.
	 *
	 * @return string
	 */
	private function get_seller_name() {
		return $this->settings['seller_name'] ?? get_bloginfo( 'name' );
	}

	/**
	 * Get product meta value.
	 *
	 * @param WC_Product $product The product.
	 * @param string     $key     The meta key (without prefix).
	 * @return string
	 */
	private function get_meta( WC_Product $product, $key ) {
		return get_post_meta( $product->get_id(), self::META_PREFIX . $key, true );
	}

	/**
	 * Get MPN with fallback to SKU, then product ID.
	 *
	 * @param WC_Product      $product The product.
	 * @param WC_Product|null $parent  Optional parent product.
	 * @return string
	 */
	private function get_mpn( WC_Product $product, WC_Product $parent = null ) {
		// Check for custom MPN.
		$mpn = $this->get_meta( $product, 'mpn' );
		if ( $parent && empty( $mpn ) ) {
			$mpn = $this->get_meta( $parent, 'mpn' );
		}

		// Fallback to SKU.
		if ( empty( $mpn ) ) {
			$mpn = $product->get_sku();
			if ( $parent && empty( $mpn ) ) {
				$mpn = $parent->get_sku();
			}
		}

		// Fallback to product ID.
		if ( empty( $mpn ) ) {
			$mpn = 'WC-' . $product->get_id();
		}

		return $mpn;
	}

	/**
	 * Get brand with fallback to default.
	 *
	 * @param WC_Product $product The product.
	 * @return string
	 */
	private function get_brand( WC_Product $product ) {
		$brand = $this->get_meta( $product, 'brand' );

		if ( empty( $brand ) ) {
			$brand = $this->settings['default_brand'] ?? '';
		}

		return $brand;
	}

	/**
	 * Get material with fallback to default.
	 *
	 * @param WC_Product $product The product.
	 * @return string
	 */
	private function get_material( WC_Product $product ) {
		$material = $this->get_meta( $product, 'material' );

		if ( empty( $material ) ) {
			$material = $this->settings['default_material'] ?? '';
		}

		return $material;
	}

	/**
	 * Get product weight formatted.
	 *
	 * @param WC_Product $product The product.
	 * @return string
	 */
	private function get_weight( WC_Product $product ) {
		$weight = $product->get_weight();
		if ( empty( $weight ) ) {
			return '';
		}

		$unit = get_option( 'woocommerce_weight_unit', 'kg' );
		return $weight . ' ' . $unit;
	}

	/**
	 * Get sale price data if product is on sale.
	 *
	 * @param WC_Product $product The product.
	 * @return array|null
	 */
	private function get_sale_price_data( WC_Product $product ) {
		if ( ! $product->is_on_sale() ) {
			return null;
		}

		$sale_price = $product->get_sale_price();
		if ( empty( $sale_price ) ) {
			return null;
		}

		$data = array(
			'sale_price' => $this->format_price( $sale_price ),
		);

		// Add effective dates if set.
		$date_from = $product->get_date_on_sale_from();
		$date_to   = $product->get_date_on_sale_to();

		if ( $date_from || $date_to ) {
			$from_str = $date_from ? $date_from->format( 'Y-m-d\TH:i:sP' ) : '';
			$to_str   = $date_to ? $date_to->format( 'Y-m-d\TH:i:sP' ) : '';

			if ( $from_str || $to_str ) {
				$data['sale_price_effective_date'] = $from_str . '/' . $to_str;
			}
		}

		return $data;
	}

	/**
	 * Get additional product images.
	 *
	 * @param WC_Product $product The product.
	 * @return array
	 */
	private function get_additional_images( WC_Product $product ) {
		$gallery_ids = $product->get_gallery_image_ids();
		if ( empty( $gallery_ids ) ) {
			return array();
		}

		$images = array();
		foreach ( $gallery_ids as $image_id ) {
			$url = wp_get_attachment_url( $image_id );
			if ( $url ) {
				$images[] = $url;
			}
		}

		return $images;
	}

	/**
	 * Get review data for the product.
	 *
	 * @param WC_Product $product The product.
	 * @return array|null
	 */
	private function get_review_data( WC_Product $product ) {
		$review_count = $product->get_review_count();
		if ( $review_count < 1 ) {
			return null;
		}

		$average_rating = $product->get_average_rating();
		if ( empty( $average_rating ) ) {
			return null;
		}

		return array(
			'product_review_rating' => (float) $average_rating,
			'product_review_count'  => (int) $review_count,
		);
	}

	/**
	 * Normalize attribute name to check for color/size.
	 *
	 * @param string $attr_name The attribute name.
	 * @return string
	 */
	private function normalize_attribute_name( $attr_name ) {
		// Remove 'pa_' prefix for global attributes.
		$name = str_replace( 'pa_', '', strtolower( $attr_name ) );

		// Common variations.
		$color_names = array( 'color', 'colour', 'farbe', 'couleur' );
		$size_names  = array( 'size', 'taille', 'grosse', 'groesse' );

		if ( in_array( $name, $color_names, true ) ) {
			return 'color';
		}

		if ( in_array( $name, $size_names, true ) ) {
			return 'size';
		}

		return $name;
	}
}
