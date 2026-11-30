<?php

namespace Domos\Core;

/**
 * The color of the plugin's lists and exposé pages, chosen in the settings (tab "Darstellung").
 */
enum ColorChoice: string
{
	/** The primary brand color of the immocore tenant */
	case Primary = 'primary';

	/** The secondary brand color of the immocore tenant */
	case Secondary = 'secondary';

	/** A color of the website owner's choice (CustomColorOption) */
	case Custom = 'custom';
}
