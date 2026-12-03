<?php

namespace Tests\Unit;

use App\Support\Html\FormBuilder;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * The in-repo replacement for illuminate/html (ADR 0002): same markup, value precedence and escaping.
 */
class FormBuilderTest extends TestCase {

	protected function setUp(): void
	{
		parent::setUp();
		session()->start(); // StartSession does this for every web request
	}

	private function form(): FormBuilder
	{
		return app('form');
	}

	public function testOpenAddsTokenAndSpoofsMethods()
	{
		$html = (string) $this->form()->open(['url' => 'projects/3', 'method' => 'PATCH', 'class' => 'x']);

		$this->assertStringStartsWith('<form class="x" method="POST" action="http://localhost/projects/3" accept-charset="UTF-8">', $html);
		$this->assertStringContainsString('<input name="_token" type="hidden" value="'.session()->token().'">', $html);
		$this->assertStringContainsString('<input name="_method" type="hidden" value="PATCH">', $html);
	}

	public function testGetFormsHaveNoToken()
	{
		$html = (string) $this->form()->open(['url' => 'issues/search', 'method' => 'get']);

		$this->assertStringContainsString('method="GET"', $html);
		$this->assertStringNotContainsString('_token', $html);
	}

	public function testActionResolvesShortControllerNames()
	{
		// views use the 5.1 short form 'ProjectsController@update'
		$html = (string) $this->form()->open(['method' => 'PATCH', 'action' => ['ProjectsController@update', 7]]);

		$this->assertStringContainsString('action="http://localhost/projects/7"', $html);
	}

	public function testLabelGivesInputsAnId()
	{
		$form = $this->form();

		$this->assertSame('<label for="title">Title:</label>', (string) $form->label('title', 'Title:'));
		$this->assertSame('<input class="form-control" name="title" type="text" id="title">', (string) $form->text('title', null, ['class' => 'form-control']));
		$this->assertSame('<input name="other" type="text">', (string) $form->text('other'));
	}

	public function testValuePrecedenceOldInputThenValueThenModel()
	{
		$form = $this->form();
		$form->model((object) ['name' => 'from model', 'slug' => 'model-slug', 'issue_prefix' => 'MOD']);

		$this->assertStringContainsString('value="from model"', (string) $form->text('name'));
		$this->assertStringContainsString('value="explicit"', (string) $form->text('slug', 'explicit'));

		session()->flashInput(['issue_prefix' => 'OLD']);
		$this->assertStringContainsString('value="OLD"', (string) $form->text('issue_prefix', 'explicit'));

		$form->close();
		$this->assertStringNotContainsString('value=', (string) $form->text('name'));
	}

	public function testPasswordsAreNeverRepopulated()
	{
		session()->flashInput(['password' => 'secret']);

		$this->assertSame('<input name="password" type="password">', (string) $this->form()->input('password', 'password'));
	}

	public function testEverythingIsEscaped()
	{
		$xss = '"><script>alert(1)</script>';
		$form = $this->form();

		$this->assertStringNotContainsString('<script>', (string) $form->text('q', $xss, ['placeholder' => $xss]));
		$this->assertStringNotContainsString('<script>', (string) $form->label('q', $xss));
		$this->assertStringNotContainsString('<script>', (string) $form->textarea('q', $xss));
		$this->assertStringNotContainsString('<script>', (string) $form->select('q', [$xss => $xss]));
		$this->assertStringContainsString('&quot;&gt;&lt;script&gt;', (string) $form->text('q', $xss));
	}

	public function testTextareaDefaultsAndRequiredFlag()
	{
		$this->assertSame('<textarea name="d" cols="50" rows="10">a &amp; b</textarea>', (string) $this->form()->textarea('d', 'a & b'));
		$this->assertSame('<input required="required" name="n" type="text">', (string) $this->form()->text('n', null, ['required']));
	}

	public function testSelectAcceptsCollectionsAndMarksTheSelectedOption()
	{
		$html = (string) $this->form()->select('type_id', new Collection([1 => 'Bug', 2 => 'Task']), 2, ['class' => 'c']);

		$this->assertSame('<select class="c" name="type_id"><option value="1">Bug</option><option value="2" selected="selected">Task</option></select>', $html);
	}

	public function testSubmit()
	{
		$this->assertSame('<input class="btn" type="submit" value="Save">', (string) $this->form()->submit('Save', ['class' => 'btn']));
	}

}
