<?php

namespace Grocy\Services;

class FamilyCalendarService extends BaseService
{
	public function GetGroups()
	{
		return $this->DB->family_calendar_groups()->orderBy('sort_order')->orderBy('name');
	}

	public function GetGroup($groupId)
	{
		return $this->DB->family_calendar_groups()->where('id', $groupId)->fetch();
	}

	public function CreateGroup($name, $sortOrder = 0)
	{
		$row = $this->DB->family_calendar_groups()->createRow([
			'name' => $name,
			'sort_order' => $sortOrder
		]);
		$row->save();
		return $row;
	}

	public function UpdateGroup($groupId, $data)
	{
		$row = $this->DB->family_calendar_groups()->where('id', $groupId)->fetch();
		if (!$row) {
			throw new \Exception('Group not found');
		}
		$allowed = ['name', 'sort_order'];
		foreach ($allowed as $key) {
			if (array_key_exists($key, $data)) {
				$row[$key] = $data[$key];
			}
		}
		$row->save();
		return $row;
	}

	public function DeleteGroup($groupId)
	{
		$row = $this->DB->family_calendar_groups()->where('id', $groupId)->fetch();
		if (!$row) {
			throw new \Exception('Group not found');
		}
		$calendars = $this->DB->family_calendars()->where('group_id', $groupId);
		$defaultGroup = $this->DB->family_calendar_groups()->where('id', 1)->fetch();
		if ($defaultGroup) {
			foreach ($calendars as $cal) {
				$cal->group_id = 1;
				$cal->save();
			}
		}
		$row->delete();
	}

	public function GetCalendars($groupId = null)
	{
		$query = $this->DB->family_calendars();
		if ($groupId !== null) {
			$query = $query->where('group_id', $groupId);
		}
		return $query->orderBy('name');
	}

	public function GetCalendarsForUser($userId)
	{
		$owned = $this->DB->family_calendars()->where('owner_user_id', $userId);
		$sharedIds = [];
		$shares = $this->DB->family_calendar_shares()->where('user_id', $userId);
		foreach ($shares as $share) {
			$sharedIds[] = $share->calendar_id;
		}
		$shared = [];
		if (!empty($sharedIds)) {
			$shared = $this->DB->family_calendars()->where('id', $sharedIds);
		}

		$result = [];
		foreach ($owned as $cal) {
			$result[] = $cal;
		}
		foreach ($shared as $cal) {
			$result[] = $cal;
		}
		return $result;
	}

	public function GetCalendar($calendarId)
	{
		return $this->DB->family_calendars()->where('id', $calendarId)->fetch();
	}

	public function CreateCalendar($name, $groupId, $ownerUserId, $description = '', $color = null)
	{
		$row = $this->DB->family_calendars()->createRow([
			'name' => $name,
			'group_id' => $groupId,
			'owner_user_id' => $ownerUserId,
			'description' => $description,
			'color' => $color
		]);
		$row->save();
		return $row;
	}

	public function UpdateCalendar($calendarId, $data)
	{
		$row = $this->DB->family_calendars()->where('id', $calendarId)->fetch();
		if (!$row) {
			throw new \Exception('Calendar not found');
		}
		$allowed = ['name', 'description', 'color'];
		foreach ($allowed as $key) {
			if (array_key_exists($key, $data)) {
				$row[$key] = $data[$key];
			}
		}
		$row->save();
		return $row;
	}

	public function MoveCalendarToGroup($calendarId, $newGroupId)
	{
		$calendar = $this->DB->family_calendars()->where('id', $calendarId)->fetch();
		if (!$calendar) {
			throw new \Exception('Calendar not found');
		}
		$group = $this->DB->family_calendar_groups()->where('id', $newGroupId)->fetch();
		if (!$group) {
			throw new \Exception('Target group not found');
		}
		$calendar->group_id = $newGroupId;
		$calendar->save();
		return $calendar;
	}

	public function DeleteCalendar($calendarId)
	{
		$row = $this->DB->family_calendars()->where('id', $calendarId)->fetch();
		if (!$row) {
			throw new \Exception('Calendar not found');
		}
		$row->delete();
	}

	public function GetShares($calendarId)
	{
		return $this->DB->family_calendar_shares()->where('calendar_id', $calendarId);
	}

	public function ShareCalendar($calendarId, $userId, $permissionLevel = 'read')
	{
		$calendar = $this->DB->family_calendars()->where('id', $calendarId)->fetch();
		if (!$calendar) {
			throw new \Exception('Calendar not found');
		}
		if ($calendar->owner_user_id == $userId) {
			throw new \Exception('Cannot share with the owner');
		}
		$existing = $this->DB->family_calendar_shares()
			->where('calendar_id', $calendarId)
			->where('user_id', $userId)
			->fetch();
		if ($existing) {
			$existing->permission_level = $permissionLevel;
			$existing->save();
			return $existing;
		}
		$row = $this->DB->family_calendar_shares()->createRow([
			'calendar_id' => $calendarId,
			'user_id' => $userId,
			'permission_level' => $permissionLevel
		]);
		$row->save();
		return $row;
	}

	public function RevokeShare($calendarId, $userId)
	{
		$share = $this->DB->family_calendar_shares()
			->where('calendar_id', $calendarId)
			->where('user_id', $userId)
			->fetch();
		if ($share) {
			$share->delete();
		}
	}

	public function GetEvents($calendarId, $startDate = null, $endDate = null)
	{
		$query = $this->DB->family_calendar_events()->where('calendar_id', $calendarId);
		if ($startDate !== null) {
			$query = $query->where('start >= ?', $startDate);
		}
		if ($endDate !== null) {
			$query = $query->where('start <= ?', $endDate);
		}
		return $query->orderBy('start');
	}

	public function GetEvent($eventId)
	{
		return $this->DB->family_calendar_events()->where('id', $eventId)->fetch();
	}

	public function CreateEvent($calendarId, $title, $start, $createdByUserId, $description = '', $end = null, $allDay = false)
	{
		$row = $this->DB->family_calendar_events()->createRow([
			'calendar_id' => $calendarId,
			'title' => $title,
			'description' => $description,
			'start' => $start,
			'end' => $end,
			'all_day' => $allDay ? 1 : 0,
			'created_by_user_id' => $createdByUserId
		]);
		$row->save();
		return $row;
	}

	public function UpdateEvent($eventId, $data)
	{
		$row = $this->DB->family_calendar_events()->where('id', $eventId)->fetch();
		if (!$row) {
			throw new \Exception('Event not found');
		}
		$allowed = ['title', 'description', 'start', 'end', 'all_day'];
		foreach ($allowed as $key) {
			if (array_key_exists($key, $data)) {
				if ($key === 'all_day') {
					$row[$key] = $data[$key] ? 1 : 0;
				} else {
					$row[$key] = $data[$key];
				}
			}
		}
		$row->save();
		return $row;
	}

	public function DeleteEvent($eventId)
	{
		$row = $this->DB->family_calendar_events()->where('id', $eventId)->fetch();
		if ($row) {
			$row->delete();
		}
	}

	public function GetUsers()
	{
		return $this->DB->users()->orderBy('username');
	}
}
