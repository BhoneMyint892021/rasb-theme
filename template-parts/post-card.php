<?php
/**
 * Blog post card (design blog-page): 16:10 photo (or striped placeholder
 * with the logo mark), the post's theme topic as a yellow tag (0.9.16), title, ~20-word
 * excerpt, date · reading time, "Read →".
 *
 * @package RASB
 *
 * @var array $args { @type WP_Post $post Post. }
 */

defined( 'ABSPATH' ) || exit;

$rasb_post  = $args['post'];
$rasb_topic = rasb_post_topic( $rasb_post ); // 0.9.16: theme topic, not the category ("Motobike", "Uncategorized").
$rasb_label = '' !== $rasb_topic ? rasb_blog_topics()[ $rasb_topic ]['label'] : '';
?>
<li data-topic="<?php echo esc_attr( $rasb_topic ); ?>">
	<a class="post-card card" href="<?php echo esc_url( get_permalink( $rasb_post ) ); ?>">
		<span class="post-card__media">
			<?php rasb_post_image( $rasb_post, '(min-width: 1200px) 400px, (min-width: 700px) 45vw, 92vw' ); ?>
			<?php if ( '' !== $rasb_label ) : ?>
				<span class="post-card__tag"><?php echo esc_html( $rasb_label ); ?></span>
			<?php endif; ?>
		</span>
		<span class="post-card__body">
			<b class="post-card__title"><?php echo esc_html( get_the_title( $rasb_post ) ); ?></b>
			<?php $rasb_excerpt = rasb_post_excerpt( $rasb_post ); ?>
			<?php if ( '' !== $rasb_excerpt ) : ?>
				<span class="post-card__excerpt"><?php echo esc_html( $rasb_excerpt ); ?></span>
			<?php endif; ?>
			<span class="post-card__meta">
				<span><?php echo esc_html( rasb_post_meta_line( $rasb_post ) ); ?></span>
				<span class="post-card__read" aria-hidden="true"><?php esc_html_e( 'Read →', 'rasb' ); ?></span>
			</span>
		</span>
	</a>
</li>
