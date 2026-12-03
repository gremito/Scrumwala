<?php namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Http\Requests\IssueRequest;
use Carbon\Carbon;
use App\Issue;
use App\Project;
use App\IssueType;
use App\IssueStatus;

class IssueStatusesController extends Controller {

	/**
	 * Return the collection of issue statuses
	 * @return Response
	 */
	public function index()
	{
		$issuestatuses = IssueStatus::all();
		return $issuestatuses;
	}

}
