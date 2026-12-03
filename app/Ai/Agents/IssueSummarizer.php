<?php

namespace App\Ai\Agents;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * Minimal laravel/ai sample: summarises issue text in one sentence.
 *
 * Stateless on purpose (no conversation memory, no tools). Issue text is user data, so prompts and
 * responses are never logged here. Provider/model come from config/ai.php (AI_DEFAULT_PROVIDER).
 */
class IssueSummarizer implements Agent
{
	use Promptable;

	public function instructions(): Stringable|string
	{
		return 'You summarise Scrum issues. Reply with one sentence in the language of the issue text, '
			.'without adding facts that are not in the text.';
	}
}
