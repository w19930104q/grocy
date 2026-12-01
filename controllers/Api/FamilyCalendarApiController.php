<?php

namespace Grocy\Controllers\Api;

use Grocy\Services\FamilyCalendarService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class FamilyCalendarApiController extends BaseApiController
{
	public function GetGroups(Request $request, Response $response, array $args)
	{
		try {
			$groups = FamilyCalendarService::GetInstance()->GetGroups();
			return $this->ApiResponse($response, iterator_to_array($groups));
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function CreateGroup(Request $request, Response $response, array $args)
	{
		try {
			$body = $request->getParsedBody();
			$group = FamilyCalendarService::GetInstance()->CreateGroup(
				$body['name'],
				$body['sort_order'] ?? 0
			);
			return $this->ApiResponse($response, $group->getData());
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function UpdateGroup(Request $request, Response $response, array $args)
	{
		try {
			$body = $request->getParsedBody();
			$group = FamilyCalendarService::GetInstance()->UpdateGroup($args['groupId'], $body);
			return $this->ApiResponse($response, $group->getData());
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function DeleteGroup(Request $request, Response $response, array $args)
	{
		try {
			FamilyCalendarService::GetInstance()->DeleteGroup($args['groupId']);
			return $this->EmptyApiResponse($response);
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function GetCalendars(Request $request, Response $response, array $args)
	{
		try {
			$groupId = $args['groupId'] ?? null;
			$calendars = FamilyCalendarService::GetInstance()->GetCalendars($groupId);
			return $this->ApiResponse($response, iterator_to_array($calendars));
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function CreateCalendar(Request $request, Response $response, array $args)
	{
		try {
			$body = $request->getParsedBody();
			$calendar = FamilyCalendarService::GetInstance()->CreateCalendar(
				$body['name'],
				$body['group_id'],
				$body['owner_user_id'],
				$body['description'] ?? '',
				$body['color'] ?? null
			);
			return $this->ApiResponse($response, $calendar->getData());
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function UpdateCalendar(Request $request, Response $response, array $args)
	{
		try {
			$body = $request->getParsedBody();
			$calendar = FamilyCalendarService::GetInstance()->UpdateCalendar($args['calendarId'], $body);
			return $this->ApiResponse($response, $calendar->getData());
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function MoveCalendar(Request $request, Response $response, array $args)
	{
		try {
			$body = $request->getParsedBody();
			$calendar = FamilyCalendarService::GetInstance()->MoveCalendarToGroup(
				$args['calendarId'],
				$body['group_id']
			);
			return $this->ApiResponse($response, $calendar->getData());
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function DeleteCalendar(Request $request, Response $response, array $args)
	{
		try {
			FamilyCalendarService::GetInstance()->DeleteCalendar($args['calendarId']);
			return $this->EmptyApiResponse($response);
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function GetShares(Request $request, Response $response, array $args)
	{
		try {
			$shares = FamilyCalendarService::GetInstance()->GetShares($args['calendarId']);
			return $this->ApiResponse($response, iterator_to_array($shares));
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function ShareCalendar(Request $request, Response $response, array $args)
	{
		try {
			$body = $request->getParsedBody();
			$share = FamilyCalendarService::GetInstance()->ShareCalendar(
				$args['calendarId'],
				$body['user_id'],
				$body['permission_level'] ?? 'read'
			);
			return $this->ApiResponse($response, $share->getData());
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function RevokeShare(Request $request, Response $response, array $args)
	{
		try {
			FamilyCalendarService::GetInstance()->RevokeShare(
				$args['calendarId'],
				$args['userId']
			);
			return $this->EmptyApiResponse($response);
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function GetEvents(Request $request, Response $response, array $args)
	{
		try {
			$params = $request->getQueryParams();
			$events = FamilyCalendarService::GetInstance()->GetEvents(
				$args['calendarId'],
				$params['start'] ?? null,
				$params['end'] ?? null
			);
			return $this->ApiResponse($response, iterator_to_array($events));
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function CreateEvent(Request $request, Response $response, array $args)
	{
		try {
			$body = $request->getParsedBody();
			$event = FamilyCalendarService::GetInstance()->CreateEvent(
				$args['calendarId'],
				$body['title'],
				$body['start'],
				$body['created_by_user_id'],
				$body['description'] ?? '',
				$body['end'] ?? null,
				$body['all_day'] ?? false
			);
			return $this->ApiResponse($response, $event->getData());
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function UpdateEvent(Request $request, Response $response, array $args)
	{
		try {
			$body = $request->getParsedBody();
			$event = FamilyCalendarService::GetInstance()->UpdateEvent($args['eventId'], $body);
			return $this->ApiResponse($response, $event->getData());
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function DeleteEvent(Request $request, Response $response, array $args)
	{
		try {
			FamilyCalendarService::GetInstance()->DeleteEvent($args['eventId']);
			return $this->EmptyApiResponse($response);
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function GetUsers(Request $request, Response $response, array $args)
	{
		try {
			$users = FamilyCalendarService::GetInstance()->GetUsers();
			$result = [];
			foreach ($users as $user) {
				$result[] = [
					'id' => $user->id,
					'username' => $user->username,
					'display_name' => $user->display_name ?? $user->username
				];
			}
			return $this->ApiResponse($response, $result);
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function GetUserCalendars(Request $request, Response $response, array $args)
	{
		try {
			$calendars = FamilyCalendarService::GetInstance()->GetCalendarsForUser($args['userId']);
			$result = [];
			foreach ($calendars as $cal) {
				$result[] = $cal->getData();
			}
			return $this->ApiResponse($response, $result);
		} catch (\Exception $ex) {
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}
}
