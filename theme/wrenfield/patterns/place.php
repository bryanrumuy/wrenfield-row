<?php
/**
 * Title: The street and the area
 * Slug: wrenfield/place
 * Categories: wrenfield
 * Inserter: true
 *
 * @package wrenfield
 */

?>
<!-- wp:group {"anchor":"place","className":"wr-section wr-place","layout":{"type":"constrained"}} -->
<div id="place" class="wp-block-group wr-section wr-place"><!-- wp:columns {"align":"wide","className":"wr-place__cols"} -->
<div class="wp-block-columns alignwide wr-place__cols"><!-- wp:column {"width":"50%"} -->
<div class="wp-block-column" style="flex-basis:50%"><!-- wp:heading {"fontSize":"title"} -->
<h2 class="wp-block-heading has-title-font-size">The street</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"lead"} -->
<p class="has-lead-font-size">Wrenfield Row is a no-through road, so the only cars are the neighbours'. Gloucester Road is at the top: independent bakers, greengrocers and coffee, and very few chains.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Walking times are measured from the front door of No. 4 at an easy pace.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"50%"} -->
<div class="wp-block-column" style="flex-basis:50%"><!-- wp:html -->
<table class="wr-times">
	<caption class="screen-reader-text">Walking and travel times from Wrenfield Row</caption>
	<tbody>
		<tr><th scope="row">Gloucester Road shops</th><td>3 min walk</td></tr>
		<tr><th scope="row">Bishop Road Primary School</th><td>7 min walk</td></tr>
		<tr><th scope="row">Horfield Common</th><td>9 min walk</td></tr>
		<tr><th scope="row">Montpelier station</th><td>16 min walk</td></tr>
		<tr><th scope="row">Bristol city centre</th><td>15 min by bus</td></tr>
		<tr><th scope="row">Temple Meads, for London</th><td>25 min by bus</td></tr>
	</tbody>
</table>
<!-- /wp:html --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:image {"align":"wide","sizeSlug":"full","linkDestination":"none","className":"wr-photo wr-place__photo"} -->
<figure class="wp-block-image alignwide size-full wr-photo wr-place__photo"><img src="<?php echo wrenfield_image( 'gloucester-road' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>" alt="Gloucester Road: a row of independent shops in Victorian brick buildings, a greengrocer with crates of vegetables outside and a café with tables on the pavement."/><figcaption class="wp-element-caption">Gloucester Road, three minutes from the front door. Illustrative image.</figcaption></figure>
<!-- /wp:image --></div>
<!-- /wp:group -->
