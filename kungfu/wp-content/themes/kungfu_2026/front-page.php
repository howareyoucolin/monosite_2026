<?php
/**
 * Front page: every post as a chapter, in one table, newest first.
 *
 * @package kungfu_2026
 */

get_header();

akw_the_chapter_table( array_reverse( akw_get_chapter_index() ) );

get_footer();
