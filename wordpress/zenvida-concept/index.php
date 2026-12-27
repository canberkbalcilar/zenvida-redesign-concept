<?php
/**
 * Journal (blog) list and fallback template.
 */
get_header();
global $wp_query;
?>
<main id="main">
<section class="block">
  <div class="wrap">
    <div class="sec-head journal-head"><div>
      <?php if ( is_category() ) : ?>
        <h1><?php echo esc_html( single_cat_title( '', false ) ); ?></h1><p class="journal-sub">Respiro Journal</p>
      <?php else : ?>
        <h1>Respiro Journal</h1><p class="journal-sub">Slow living in Madrid</p>
      <?php endif; ?>
      <?php if ( '' !== trim( (string) zv_opt( 'journal_intro' ) ) ) : ?><p class="journal-intro"><?php echo esc_html( zv_opt( 'journal_intro' ) ); ?></p><?php endif; ?>
      <a class="btn btn-dark" href="#subscribe">Subscribe</a>
    </div></div>
    <?php echo have_posts() ? zv_journal_cards( $wp_query->posts, 'h2' ) : '<p>No posts yet.</p>'; // phpcs:ignore ?>
    <div style="margin-top:40px"><?php the_posts_pagination(); ?></div>
  </div>
</section>
<section class="block" style="padding-top:0">
  <div class="wrap"><?php echo zv_journal_subscribe( false ); // phpcs:ignore ?></div>
</section>
</main>
<?php
get_footer();
