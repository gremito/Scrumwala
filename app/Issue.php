<?php namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Issue extends Model {

	use HasFactory;

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array
	 */
	protected $fillable = [
		'title',
		'description',
		'deadline',
		'project_id',
		'user_id',
		'type_id',
		'status_id',
		'sprint_id',
		'priority_order',
		'sort_prev',
		'sort_next',
	];

	public function setDeadlineAttribute($date) {
		try {
			$this->attributes['deadline'] = Carbon::createFromFormat('Y-m-d', $date)->setTime(23, 55, 55);
		} catch (\Exception $e) {
			$this->attributes['deadline'] = NULL;
		}
	}

	public function getDeadlineAttribute($date) {
		if ($date != null) {
			return new Carbon($date);
		}
	}

	/**
	 * An issue belongs to a project
	 */
	public function project() {
		return $this->belongsTo('App\Project');
	}

	/**
	 * An issue belongs to a user
	 * @return type
	 */
	public function user() {
		return $this->belongsTo('App\User');
	}

	/**
	 * An issue has one issue type
	 */
	public function issueType() {
		return $this->hasOne('App\IssueType');
	}

	/**
	 * An issue has one sprint
	 */
	public function sprint() {
		return $this->hasOne('App\Sprint');
	}

	/**
	 * An issue status belongs to an issue
	 */
	public function issueStatus() {
		return $this->belongsTo('App\Issue');
	}

	/**
	 * Factory lives in database/factories (models are not under App\Models).
	 */
	protected static function newFactory() {
		return \Database\Factories\IssueFactory::new();
	}

}
