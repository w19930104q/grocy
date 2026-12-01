<?php

namespace Grocy\Controllers;

use Grocy\Services\FamilyCalendarService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class FamilyCalendarController extends BaseController
{
	public function Overview(Request $request, Response $response, array $args)
	{
		$groups = FamilyCalendarService::GetInstance()->GetGroups();
		$calendars = FamilyCalendarService::GetInstance()->GetCalendarsForUser(GROCY_USER_ID);
		$users = FamilyCalendarService::GetInstance()->GetUsers();

		return $this->RenderPage($response, 'familycalendar', [
			'groups' => $groups,
			'calendars' => $calendars,
			'users' => $users,
			'currentUserId' => GROCY_USER_ID
		]);
	}
}
