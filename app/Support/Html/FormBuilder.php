<?php namespace App\Support\Html;

use Illuminate\Contracts\Session\Session;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * Minimal replacement for the abandoned illuminate/html 5.0 FormBuilder (ADR 0002, research R4).
 * Implements only the methods the views use, with the same output and value precedence:
 * old input > explicit value > bound model attribute. Everything printed is escaped with e().
 */
class FormBuilder {

	/** @var UrlGenerator */
	protected $url;

	/** @var Session|null */
	protected $session;

	/** @var string|null */
	protected $csrfToken;

	/** @var mixed Model bound by model(), cleared by close(). */
	protected $model;

	/** @var string[] Names that got a label: their inputs receive a matching id. */
	protected $labels = [];

	/** Input types that never repopulate their value. */
	protected $skipValueTypes = ['file', 'password', 'checkbox', 'radio'];

	public function __construct(UrlGenerator $url, $csrfToken, ?Session $session = null)
	{
		$this->url = $url;
		$this->csrfToken = $csrfToken;
		$this->session = $session;
	}

	public function model($model, array $options = [])
	{
		$this->model = $model;

		return $this->open($options);
	}

	public function open(array $options = [])
	{
		$method = strtoupper($options['method'] ?? 'post');

		$attributes = [
			'method' => $method === 'GET' ? 'GET' : 'POST',
			'action' => $this->getAction($options),
			'accept-charset' => 'UTF-8',
		];

		$extra = array_diff_key($options, array_flip(['method', 'url', 'route', 'action', 'files']));
		$html = '<form'.$this->attributes(array_merge($extra, $attributes)).'>';

		if ($method !== 'GET') {
			$html .= $this->token();
		}
		if (in_array($method, ['PUT', 'PATCH', 'DELETE'], true)) {
			$html .= $this->hidden('_method', $method);
		}

		return $this->toHtml($html);
	}

	public function close()
	{
		$this->labels = [];
		$this->model = null;

		return $this->toHtml('</form>');
	}

	public function token()
	{
		$token = $this->session ? $this->session->token() : $this->csrfToken;

		return $this->hidden('_token', $token);
	}

	public function label($name, $value = null, array $options = [])
	{
		$this->labels[] = $name;
		$value = e($value ?? ucwords(str_replace('_', ' ', $name)));

		return $this->toHtml('<label for="'.e($name).'"'.$this->attributes($options).'>'.$value.'</label>');
	}

	public function input($type, $name, $value = null, array $options = [])
	{
		if (! isset($options['name'])) {
			$options['name'] = $name;
		}

		$id = $this->getIdAttribute($name, $options);

		if (! in_array($type, $this->skipValueTypes, true)) {
			$value = $this->getValueAttribute($name, $value);
		}

		$options = array_merge($options, compact('type', 'value', 'id'));

		return $this->toHtml('<input'.$this->attributes($options).'>');
	}

	public function text($name, $value = null, array $options = [])
	{
		return $this->input('text', $name, $value, $options);
	}

	public function hidden($name, $value = null, array $options = [])
	{
		return $this->input('hidden', $name, $value, $options);
	}

	public function submit($value = null, array $options = [])
	{
		return $this->input('submit', null, $value, $options);
	}

	public function textarea($name, $value = null, array $options = [])
	{
		if (! isset($options['name'])) {
			$options['name'] = $name;
		}

		$options['id'] = $this->getIdAttribute($name, $options);
		$value = (string) $this->getValueAttribute($name, $value);

		if (! isset($options['cols']) && ! isset($options['rows'])) {
			$options = array_merge($options, ['cols' => 50, 'rows' => 10]);
		}

		return $this->toHtml('<textarea'.$this->attributes($options).'>'.e($value).'</textarea>');
	}

	public function select($name, $list = [], $selected = null, array $options = [])
	{
		$selected = $this->getValueAttribute($name, $selected);
		$options['id'] = $this->getIdAttribute($name, $options);

		if (! isset($options['name'])) {
			$options['name'] = $name;
		}

		$html = [];
		foreach (is_iterable($list) ? $list : (array) $list as $value => $display) {
			$isSelected = ! is_null($selected) && (string) $value === (string) $selected;
			$html[] = '<option value="'.e($value).'"'.($isSelected ? ' selected="selected"' : '').'>'.e($display).'</option>';
		}

		return $this->toHtml('<select'.$this->attributes($options).'>'.implode('', $html).'</select>');
	}

	/**
	 * Value precedence of illuminate/html: old input, then the given value, then the bound model.
	 */
	public function getValueAttribute($name, $value = null)
	{
		if (is_null($name)) {
			return $value;
		}

		$key = $this->transformKey($name);

		if ($this->session && ! is_null($old = $this->session->getOldInput($key))) {
			return $old;
		}

		if (! is_null($value)) {
			return $value;
		}

		if (isset($this->model)) {
			return data_get($this->model, $key);
		}

		return null;
	}

	protected function getIdAttribute($name, array $attributes)
	{
		if (array_key_exists('id', $attributes)) {
			return $attributes['id'];
		}

		if (in_array($name, $this->labels, true)) {
			return $name;
		}

		return null;
	}

	protected function getAction(array $options)
	{
		if (isset($options['url'])) {
			$url = (array) $options['url'];

			return $this->url->to($url[0], array_slice($url, 1));
		}

		if (isset($options['route'])) {
			$route = (array) $options['route'];

			return $this->url->route($route[0], array_slice($route, 1));
		}

		if (isset($options['action'])) {
			$action = (array) $options['action'];
			[$controller, $method] = explode('@', $action[0]);
			if (strpos($controller, '\\') === false) {
				$controller = 'App\\Http\\Controllers\\'.$controller;
			}

			return $this->url->action([$controller, $method], array_slice($action, 1));
		}

		return $this->url->current();
	}

	/**
	 * Build an HTML attribute string. Numeric keys are boolean attributes (['required'] → required="required");
	 * null values are skipped.
	 */
	public function attributes(array $attributes)
	{
		$html = [];
		foreach ($attributes as $key => $value) {
			if (is_numeric($key)) {
				$key = $value;
			}
			if (! is_null($value)) {
				$html[] = e($key).'="'.e($value).'"';
			}
		}

		return count($html) > 0 ? ' '.implode(' ', $html) : '';
	}

	protected function transformKey($key)
	{
		return str_replace(['.', '[]', '[', ']'], ['_', '', '.', ''], $key);
	}

	protected function toHtml($html)
	{
		return new \Illuminate\Support\HtmlString($html);
	}

}
