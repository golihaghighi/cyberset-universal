<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="cs-skip" href="#main"><?php esc_html_e( 'Skip to content', 'cyberset-universal' ); ?></a>
<header class="cs-site">
    <div class="cs-wrap"><a class="cs-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></a></div>
</header>
<main id="main" class="cs-wrap">
<?php csu_breadcrumbs(); ?>
<?php if ( ! is_singular() ) : ?>
    <h1><?php echo esc_html( csu_list_title() ); ?></h1>
<?php endif; ?>
<?php if ( have_posts() ) : ?>
    <?php while ( have_posts() ) : the_post(); ?>
    <article <?php post_class(); ?>>
        <?php if ( is_singular() ) : ?>
            <h1><?php the_title(); ?></h1>
            <?php csu_post_credit(); ?>
            <div class="cs-content">
                <?php the_content(); wp_link_pages(); ?>
            </div>
        <?php else : ?>
            <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
            <?php the_excerpt(); ?>
        <?php endif; ?>
    </article>
    <?php endwhile; ?>
    <?php the_posts_pagination(); ?>
<?php else : ?>
    <p><?php esc_html_e( 'No content found.', 'cyberset-universal' ); ?></p>
<?php endif; ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
