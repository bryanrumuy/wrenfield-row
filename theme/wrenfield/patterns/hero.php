<?php
/**
 * Title: Hero with street elevation
 * Slug: wrenfield/hero
 * Categories: wrenfield
 * Inserter: true
 *
 * @package wrenfield
 */

?>
<!-- wp:group {"className":"wr-hero","backgroundColor":"sky","layout":{"type":"constrained"}} -->
<div class="wp-block-group wr-hero has-sky-background-color has-background"><!-- wp:group {"align":"wide","className":"wr-hero__top","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide wr-hero__top"><!-- wp:heading {"level":1,"className":"wr-hero__title","fontSize":"display"} -->
<h1 class="wp-block-heading wr-hero__title has-display-font-size">Eight houses on Wrenfield Row</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"wr-hero__lead","fontSize":"lead"} -->
<p class="wr-hero__lead has-lead-font-size">A short terrace of brick houses off Gloucester Road, Bishopston. Two and three bedrooms, a garden behind every one, ready to move into in spring 2027.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"wr-hero__price"} -->
<p class="wr-hero__price">Five left, from £469,500. <a href="#homes">See the schedule</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:image {"align":"wide","sizeSlug":"full","linkDestination":"none","className":"wr-drawing wr-hero__elevation"} -->
<figure class="wp-block-image alignwide size-full wr-drawing wr-hero__elevation"><img src="<?php echo wrenfield_drawing( 'street-elevation' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>" alt="Line drawing of the street elevation: eight two-storey brick houses under one slate roof, numbered 1 to 8, each front door painted a different colour."/><figcaption class="wp-element-caption">Front elevation by Ashby Lowe Architects. Completion planned for spring 2027.</figcaption></figure>
<!-- /wp:image --></div>
<!-- /wp:group -->
