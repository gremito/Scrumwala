<?php

namespace Tests\Feature\Ai;

use App\Ai\Agents\IssueSummarizer;
use Laravel\Ai\Prompts\AgentPrompt;
use Tests\TestCase;

class IssueSummarizerTest extends TestCase {

	public function test_it_returns_the_provider_summary_for_issue_text(): void
	{
		// Faked gateway: no network call and no API key needed (spec FR-005).
		IssueSummarizer::fake(['Login redirects to the wrong page.'])->preventStrayPrompts();

		$response = (new IssueSummarizer)->prompt('After login the user lands on /home instead of /projects.');

		$this->assertSame('Login redirects to the wrong page.', (string) $response);
		IssueSummarizer::assertPromptedTimes(1);
		IssueSummarizer::assertPrompted(
			fn (AgentPrompt $prompt) => $prompt->contains('lands on /home instead of /projects')
		);
	}

	public function test_instructions_ask_for_a_one_sentence_summary(): void
	{
		$this->assertStringContainsString('one sentence', (string) (new IssueSummarizer)->instructions());
	}
}
