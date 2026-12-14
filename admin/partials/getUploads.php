<?php

/*
*	returns all uploaded icons as select options
*
*/

echo BreedIcons::getOptionsHtml(BreedIcons::getAll());

wp_die();
