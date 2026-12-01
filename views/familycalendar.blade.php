@extends('layout.default')

@section('title', $__t('Family Calendar'))

@section('content')
<div class="row">
	<div class="col">
		<div class="title-related-links">
			<h2 class="title">@yield('title')</h2>
		</div>
	</div>
</div>

<div class="row">
	<div class="col-12">
		<div class="d-flex justify-content-between align-items-center mb-3">
			<div>
				<button id="new-group-btn" class="btn btn-outline-primary btn-sm mr-2">
					<i class="fa-solid fa-plus"></i> {{ $__t('New Group') }}
				</button>
				<button id="new-calendar-btn" class="btn btn-outline-success btn-sm">
					<i class="fa-solid fa-calendar-plus"></i> {{ $__t('New Calendar') }}
				</button>
			</div>
		</div>

		<div id="family-calendar-container">
			@foreach ($groups as $group)
			<div class="calendar-group mb-4" data-group-id="{{ $group->id }}">
				<div class="calendar-group-header d-flex justify-content-between align-items-center p-2 bg-light rounded-top border">
					<h5 class="mb-0 group-name-text">{{ $group->name }}</h5>
					<div>
						<button class="btn btn-sm btn-outline-secondary rename-group-btn" data-group-id="{{ $group->id }}" title="{{ $__t('Rename') }}">
							<i class="fa-solid fa-pen-to-square"></i>
						</button>
						@if ($group->id != 1)
						<button class="btn btn-sm btn-outline-danger delete-group-btn" data-group-id="{{ $group->id }}" title="{{ $__t('Delete') }}">
							<i class="fa-solid fa-trash"></i>
						</button>
						@endif
					</div>
				</div>
				<div class="calendar-group-body border border-top-0 rounded-bottom p-2 calendar-drop-zone" data-group-id="{{ $group->id }}">
					@php
						$groupCalendars = [];
						foreach ($calendars as $cal) {
							if ($cal->group_id == $group->id) {
								$groupCalendars[] = $cal;
							}
						}
					@endphp
					@if (count($groupCalendars) > 0)
						@foreach ($groupCalendars as $cal)
						<div class="calendar-item d-flex justify-content-between align-items-center p-2 mb-1 bg-white border rounded"
							draggable="true"
							data-calendar-id="{{ $cal->id }}"
							data-group-id="{{ $cal->group_id }}"
							data-owner-id="{{ $cal->owner_user_id }}">
							<div class="d-flex align-items-center">
								<span class="drag-handle mr-2 text-muted" style="cursor: grab;">&#x2630;</span>
								@if ($cal->color)
								<span class="calendar-color-dot mr-2" style="display:inline-block;width:12px;height:12px;border-radius:50%;background:{{ $cal->color }};"></span>
								@endif
								<span class="calendar-name">{{ $cal->name }}</span>
								@if ($cal->owner_user_id == $currentUserId)
								<span class="badge badge-info ml-2">{{ $__t('Owner') }}</span>
								@else
								<span class="badge badge-secondary ml-2">{{ $__t('Shared') }}</span>
								@endif
							</div>
							<div>
								@if ($cal->owner_user_id == $currentUserId)
								<button class="btn btn-sm btn-outline-info manage-shares-btn" data-calendar-id="{{ $cal->id }}" title="{{ $__t('Manage Sharing') }}">
									<i class="fa-solid fa-users"></i>
								</button>
								@endif
								<button class="btn btn-sm btn-outline-primary view-events-btn" data-calendar-id="{{ $cal->id }}" title="{{ $__t('View Events') }}">
									<i class="fa-solid fa-eye"></i>
								</button>
								@if ($cal->owner_user_id == $currentUserId)
								<button class="btn btn-sm btn-outline-danger delete-calendar-btn" data-calendar-id="{{ $cal->id }}" title="{{ $__t('Delete') }}">
									<i class="fa-solid fa-trash"></i>
								</button>
								@endif
							</div>
						</div>
						@endforeach
					@else
						<div class="text-muted text-center py-2 empty-group-hint">{{ $__t('Drop calendars here or create a new one') }}</div>
					@endif
				</div>
			</div>
			@endforeach
		</div>
	</div>
</div>

{{-- Share management modal --}}
<div class="modal fade" id="share-modal" tabindex="-1" role="dialog">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">{{ $__t('Manage Sharing') }}: <span id="share-calendar-name"></span></h5>
				<button type="button" class="close" data-dismiss="modal">&times;</button>
			</div>
			<div class="modal-body">
				<div id="current-shares" class="mb-3"></div>
				<hr>
				<div class="form-inline">
					<select id="share-user-select" class="form-control form-control-sm mr-2">
						<option value="">{{ $__t('Select user...') }}</option>
						@foreach ($users as $user)
							@if ($user->id != $currentUserId)
							<option value="{{ $user->id }}">{{ $user->display_name ?? $user->username }}</option>
							@endif
						@endforeach
					</select>
					<select id="share-permission-select" class="form-control form-control-sm mr-2">
						<option value="read">{{ $__t('Read') }}</option>
						<option value="write">{{ $__t('Write') }}</option>
						<option value="admin">{{ $__t('Admin') }}</option>
					</select>
					<button id="add-share-btn" class="btn btn-sm btn-primary">{{ $__t('Share') }}</button>
				</div>
			</div>
		</div>
	</div>
</div>

{{-- Event view modal --}}
<div class="modal fade" id="events-modal" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">{{ $__t('Events') }}: <span id="events-calendar-name"></span></h5>
				<button type="button" class="close" data-dismiss="modal">&times;</button>
			</div>
			<div class="modal-body">
				<button id="add-event-btn" class="btn btn-sm btn-outline-success mb-3">
					<i class="fa-solid fa-plus"></i> {{ $__t('Add Event') }}
				</button>
				<div id="events-list"></div>
			</div>
		</div>
	</div>
</div>

{{-- Event edit modal --}}
<div class="modal fade" id="event-edit-modal" tabindex="-1" role="dialog">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="event-edit-title">{{ $__t('Event') }}</h5>
				<button type="button" class="close" data-dismiss="modal">&times;</button>
			</div>
			<div class="modal-body">
				<input type="hidden" id="event-id">
				<div class="form-group">
					<label>{{ $__t('Title') }}</label>
					<input type="text" id="event-title" class="form-control" required>
				</div>
				<div class="form-group">
					<label>{{ $__t('Description') }}</label>
					<textarea id="event-description" class="form-control" rows="2"></textarea>
				</div>
				<div class="form-group">
					<label>{{ $__t('Start') }}</label>
					<input type="datetime-local" id="event-start" class="form-control" required>
				</div>
				<div class="form-group">
					<label>{{ $__t('End') }}</label>
					<input type="datetime-local" id="event-end" class="form-control">
				</div>
				<div class="form-check mb-3">
					<input type="checkbox" id="event-all-day" class="form-check-input">
					<label class="form-check-label" for="event-all-day">{{ $__t('All day') }}</label>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-primary" id="save-event-btn">{{ $__t('Save') }}</button>
			</div>
		</div>
	</div>
</div>

@section('page-scripts')
<script>
	var Grocy = Grocy || {};
	Grocy.CurrentUserId = {{ $currentUserId }};
</script>
@endSection
@stop
