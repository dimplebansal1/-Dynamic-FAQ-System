<?php
/**
 * Plugin Name: Custom FAQ System
 * Description: Dynamic FAQ system with shortcode, accordion, schema, and live search.
 * Version: 1.0
 * Author: Your Name
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* =========================================
   REGISTER FAQ POST TYPE
========================================= */
function cfs_register_faq_post_type() {

    $labels = array(
        'name'               => 'FAQs',
        'singular_name'      => 'FAQ',
        'add_new'            => 'Add New FAQ',
        'add_new_item'       => 'Add New FAQ',
        'edit_item'          => 'Edit FAQ',
        'new_item'           => 'New FAQ',
        'view_item'          => 'View FAQ',
        'search_items'       => 'Search FAQs',
        'not_found'          => 'No FAQs found',
        'menu_name'          => 'FAQs',
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'menu_icon'          => 'dashicons-editor-help',
        // 'supports'           => array( 'title', 'editor' ),
        'supports' => array(
    'title',
    'editor',
    'page-attributes'
),
        'has_archive'        => false,
        'rewrite'            => array( 'slug' => 'faqs' ),
        'show_in_rest'       => true,
    );

    register_post_type( 'custom_faq', $args );
}
add_action( 'init', 'cfs_register_faq_post_type' );
/* =========================================
   FAQ CATEGORY TAXONOMY
========================================= */
function cfs_register_faq_taxonomy() {

    $labels = array(
        'name'              => 'FAQ Categories',
        'singular_name'     => 'FAQ Category',
        'search_items'      => 'Search Categories',
        'all_items'         => 'All Categories',
        'edit_item'         => 'Edit Category',
        'update_item'       => 'Update Category',
        'add_new_item'      => 'Add New Category',
        'new_item_name'     => 'New Category Name',
        'menu_name'         => 'FAQ Categories',
    );

    $args = array(
        'hierarchical'      => true,
        'labels'            => $labels,
        'show_ui'           => true,
        'show_admin_column' => true,
        'rewrite'           => array( 'slug' => 'faq-category' ),
        'show_in_rest'      => true,
    );

    register_taxonomy(
        'faq_category',
        'custom_faq',
        $args
    );
}
add_action( 'init', 'cfs_register_faq_taxonomy' );
/* =========================================
   FAQ SHORTCODE
========================================= */
function cfs_faq_shortcode( $atts ) {

    $atts = shortcode_atts(
        array(
            'category' => '',
        ),
        $atts
    );
/* CACHE START */

    $cache_key = 'custom_faq_' . md5( serialize( $atts ) );

    $cached_output = get_transient( $cache_key );

    if ( false !== $cached_output ) {
        return $cached_output;
    }

    /* CACHE END */
    // $args = array(
    //     'post_type'      => 'custom_faq',
    //     'posts_per_page' => -1,
    // );

    $args = array(
    'post_type'      => 'custom_faq',
    'posts_per_page' => -1,
    'orderby'        => 'menu_order',
    'order'          => 'ASC',
);

    if ( ! empty( $atts['category'] ) ) {

        $args['tax_query'] = array(
            array(
                'taxonomy' => 'faq_category',
                'field'    => 'slug',
                'terms'    => $atts['category'],
            )
        );
    }

    $query = new WP_Query( $args );

    ob_start();

    if ( $query->have_posts() ) :
?>

<div class="custom-faq-wrapper">
    <h2 class="faq-main-title">FAQs</h2>

    <!-- <input type="text" class="faq-search" placeholder="Search FAQs..."> -->

    <div class="custom-faq-list">

        <?php
        $schema = array(
            "@context" => "https://schema.org",
            "@type"    => "FAQPage",
            "mainEntity" => array()
        );

        while ( $query->have_posts() ) :
            $query->the_post();

            // $question = get_the_title();
            // $answer   = get_the_content();
            $question = get_the_title();
$answer   = apply_filters( 'the_content', get_the_content() );

            $schema['mainEntity'][] = array(
                "@type" => "Question",
                "name"  => wp_strip_all_tags( $question ),
                "acceptedAnswer" => array(
                    "@type" => "Answer",
                    // "text"  => wp_strip_all_tags( $answer )
                    "text" => wp_strip_all_tags( wp_unslash( $answer ) )
                )
            );
        ?>

        <div class="faq-item">

    <button class="faq-question" type="button">

    <span class="faq-question-text">
        <?php echo esc_html( $question ); ?>
    </span>

    <span class="faq-icon"></span>

</button>

    <div class="faq-answer">

        <div class="faq-answer-inner">
            <?php echo wp_kses_post( $answer ); ?>
        </div>

    </div>

</div>

        <?php endwhile; ?>

    </div>

</div>

<script type="application/ld+json">
<?php echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ); ?>
</script>

<?php
    else :
        echo '<p>No FAQs found.</p>';
    endif;

    wp_reset_postdata();

    // return ob_get_clean();
    $output = ob_get_clean();

set_transient(
    $cache_key,
    $output,
    12 * HOUR_IN_SECONDS
);

return $output;
}
add_shortcode( 'custom_faq', 'cfs_faq_shortcode' );
/* =========================================
   ENQUEUE FILES
========================================= */
function cfs_enqueue_assets() {

    wp_enqueue_style(
        'custom-faq-style',
        plugin_dir_url( __FILE__ ) . 'assets/faq.css',
        array(),
        '1.0'
    );

    wp_enqueue_script(
        'custom-faq-script',
        plugin_dir_url( __FILE__ ) . 'assets/faq.js',
        array(),
        '1.0',
        true
    );
}
add_action( 'wp_enqueue_scripts', 'cfs_enqueue_assets' );

/* =========================================
   FAQ IMPORT / EXPORT MENU
========================================= */
function cfs_faq_import_export_menu() {

    add_submenu_page(
        'edit.php?post_type=custom_faq',
        'Import / Export FAQs',
        'Import / Export',
        'manage_options',
        'cfs-import-export',
        'cfs_import_export_page'
    );
}
add_action( 'admin_menu', 'cfs_faq_import_export_menu' );

function cfs_import_export_page() {
?>

<div class="wrap">
    <h1>Import / Export FAQs</h1>

    <!-- EXPORT -->
    <h2>Export FAQs</h2>

    <a href="<?php echo admin_url( 'edit.php?post_type=custom_faq&export_faq_csv=1' ); ?>" class="button button-primary">
        Export FAQs CSV
    </a>

    <hr>

    <!-- IMPORT -->
    <h2>Import FAQs</h2>

    <form method="post" enctype="multipart/form-data">

        <input type="file" name="faq_csv" accept=".csv" required>

        <?php submit_button( 'Import CSV' ); ?>

    </form>
</div>

<?php

    if (
        isset( $_FILES['faq_csv'] ) &&
        ! empty( $_FILES['faq_csv']['tmp_name'] )
    ) {

        cfs_handle_csv_import( $_FILES['faq_csv'] );
    }
}

function cfs_handle_csv_import( $file ) {

    $csv = fopen( $file['tmp_name'], 'r' );

    fgetcsv( $csv );

    while ( ( $row = fgetcsv( $csv ) ) !== false ) {

        $question = sanitize_text_field( $row[0] );
        $answer   = wp_kses_post( $row[1] );
        $category = sanitize_text_field( $row[2] );

        $post_id = wp_insert_post( array(
            'post_type'   => 'custom_faq',
            'post_title'  => $question,
            'post_content'=> $answer,
            'post_status' => 'publish',
        ) );

        if ( $category ) {

            wp_set_object_terms(
                $post_id,
                $category,
                'faq_category'
            );
        }
    }

    fclose( $csv );

    echo '<div class="notice notice-success"><p>FAQs Imported Successfully.</p></div>';
}

function cfs_export_faq_csv() {

    if ( ! isset( $_GET['export_faq_csv'] ) ) {
        return;
    }

    header( 'Content-Type: text/csv' );
    header( 'Content-Disposition: attachment; filename="faqs.csv"' );

    $output = fopen( 'php://output', 'w' );

    fputcsv( $output, array(
        'Question',
        'Answer',
        'Category'
    ) );

    $faqs = get_posts( array(
        'post_type' => 'custom_faq',
        'numberposts' => -1,
    ) );

    foreach ( $faqs as $faq ) {

        $terms = get_the_terms( $faq->ID, 'faq_category' );

        $category = '';

        if ( $terms && ! is_wp_error( $terms ) ) {
            $category = $terms[0]->name;
        }

        fputcsv( $output, array(
            $faq->post_title,
            $faq->post_content,
            $category
        ) );
    }

    fclose( $output );
    exit;
}
add_action( 'admin_init', 'cfs_export_faq_csv' );
function cfs_clear_faq_cache() {

    global $wpdb;

    $wpdb->query(
        "DELETE FROM $wpdb->options
         WHERE option_name LIKE '_transient_custom_faq_%'
         OR option_name LIKE '_transient_timeout_custom_faq_%'"
    );
}
add_action( 'save_post_custom_faq', 'cfs_clear_faq_cache' );