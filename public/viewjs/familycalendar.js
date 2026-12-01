(function () {
	"use strict";

	var currentShareCalendarId = null;
	var currentEventsCalendarId = null;

	function apiGet(url, callback) {
		Grocy.Api.Get(url, callback, function (xhr) {
			console.error("API GET error", url, xhr);
		});
	}

	function apiPost(url, data, callback) {
		Grocy.Api.Post(url, data, callback, function (xhr) {
			console.error("API POST error", url, xhr);
		});
	}

	function apiPut(url, data, callback) {
		Grocy.Api.Put(url, data, callback, function (xhr) {
			console.error("API PUT error", url, xhr);
		});
	}

	function apiDelete(url, callback) {
		Grocy.Api.Delete(url, callback, function (xhr) {
			console.error("API DELETE error", url, xhr);
		});
	}

	function refreshPage() {
		window.location.reload();
	}

	function toDatetimeLocal(dateStr) {
		if (!dateStr) return "";
		return dateStr.replace(" ", "T");
	}

	function fromDatetimeLocal(dtLocal) {
		if (!dtLocal) return "";
		return dtLocal.replace("T", " ") + ":00";
	}

	// === Group: New ===
	$("#new-group-btn").on("click", function () {
		bootbox.prompt({
			title: __t("New Group"),
			value: "",
			callback: function (name) {
				if (!name) return;
				apiPost("familycalendar/groups", { name: name }, function () {
					refreshPage();
				});
			}
		});
	});

	// === Group: Rename ===
	$(document).on("click", ".rename-group-btn", function () {
		var groupId = $(this).data("group-id");
		var currentName = $(this).closest(".calendar-group-header").find(".group-name-text").text();
		bootbox.prompt({
			title: __t("Rename Group"),
			value: currentName,
			callback: function (name) {
				if (!name) return;
				apiPut("familycalendar/groups/" + groupId, { name: name }, function () {
					refreshPage();
				});
			}
		});
	});

	// === Group: Delete ===
	$(document).on("click", ".delete-group-btn", function () {
		var groupId = $(this).data("group-id");
		bootbox.confirm({
			message: __t("Delete this group? Calendars inside will be moved to the Default group."),
			callback: function (confirmed) {
				if (!confirmed) return;
				apiDelete("familycalendar/groups/" + groupId, function () {
					refreshPage();
				});
			}
		});
	});

	// === Calendar: New ===
	$("#new-calendar-btn").on("click", function () {
		var groupSelect = '<select id="new-cal-group" class="form-control form-control-sm mb-2">';
		$(".calendar-group").each(function () {
			var gid = $(this).data("group-id");
			var gname = $(this).find(".group-name-text").text();
			groupSelect += '<option value="' + gid + '">' + gname + '</option>';
		});
		groupSelect += '</select>';

		var dialog = bootbox.dialog({
			title: __t("New Calendar"),
			message:
				'<div class="form-group"><label>' + __t("Name") + '</label><input type="text" id="new-cal-name" class="form-control"></div>' +
				'<div class="form-group"><label>' + __t("Group") + '</label>' + groupSelect + '</div>' +
				'<div class="form-group"><label>' + __t("Color") + '</label><input type="color" id="new-cal-color" class="form-control form-control-sm" value="#3a87ad"></div>',
			buttons: {
				ok: {
					label: __t("Create"),
					className: "btn-success",
					callback: function () {
						var name = $("#new-cal-name").val();
						var groupId = $("#new-cal-group").val();
						var color = $("#new-cal-color").val();
						if (!name) return;
						apiPost("familycalendar/calendars", {
							name: name,
							group_id: groupId,
							owner_user_id: Grocy.CurrentUserId,
							color: color
						}, function () {
							refreshPage();
						});
					}
				}
			}
		});
	});

	// === Calendar: Delete ===
	$(document).on("click", ".delete-calendar-btn", function () {
		var calId = $(this).data("calendar-id");
		bootbox.confirm({
			message: __t("Delete this calendar and all its events?"),
			callback: function (confirmed) {
				if (!confirmed) return;
				apiDelete("familycalendar/calendars/" + calId, function () {
					refreshPage();
				});
			}
		});
	});

	// === Drag & Drop: Move calendar between groups ===
	var dragSourceCalId = null;

	$(document).on("dragstart", ".calendar-item", function (e) {
		dragSourceCalId = $(this).data("calendar-id");
		e.originalEvent.dataTransfer.effectAllowed = "move";
		e.originalEvent.dataTransfer.setData("text/plain", dragSourceCalId);
		$(this).addClass("opacity-50");
	});

	$(document).on("dragend", ".calendar-item", function () {
		$(this).removeClass("opacity-50");
		dragSourceCalId = null;
	});

	$(document).on("dragover", ".calendar-drop-zone", function (e) {
		e.preventDefault();
		e.originalEvent.dataTransfer.dropEffect = "move";
		$(this).addClass("bg-light");
	});

	$(document).on("dragleave", ".calendar-drop-zone", function () {
		$(this).removeClass("bg-light");
	});

	$(document).on("drop", ".calendar-drop-zone", function (e) {
		e.preventDefault();
		$(this).removeClass("bg-light");
		var targetGroupId = $(this).data("group-id");
		var calId = dragSourceCalId;
		if (!calId || !targetGroupId) return;

		apiPut("familycalendar/calendars/" + calId + "/move", {
			group_id: targetGroupId
		}, function () {
			refreshPage();
		});
	});

	// === Sharing: Manage ===
	$(document).on("click", ".manage-shares-btn", function () {
		currentShareCalendarId = $(this).data("calendar-id");
		var calName = $(this).closest(".calendar-item").find(".calendar-name").text();
		$("#share-calendar-name").text(calName);
		$("#current-shares").html('<div class="text-center"><i class="fa-solid fa-spinner fa-spin"></i></div>');
		$("#share-modal").modal("show");

		apiGet("familycalendar/calendars/" + currentShareCalendarId + "/shares", function (shares) {
			var html = "";
			if (!shares || shares.length === 0) {
				html = '<div class="text-muted">' + __t("No shared members yet.") + '</div>';
			} else {
				shares.forEach(function (share) {
					html += '<div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">' +
						'<span>' + __t("User") + ' #' + share.user_id + ' (' + share.permission_level + ')</span>' +
						'<button class="btn btn-sm btn-outline-danger revoke-share-btn" data-user-id="' + share.user_id + '">' +
						'<i class="fa-solid fa-user-slash"></i> ' + __t("Revoke") + '</button>' +
						'</div>';
				});
			}
			$("#current-shares").html(html);
		});
	});

	// === Sharing: Add ===
	$("#add-share-btn").on("click", function () {
		var userId = $("#share-user-select").val();
		var perm = $("#share-permission-select").val();
		if (!userId) return;

		apiPost("familycalendar/calendars/" + currentShareCalendarId + "/shares", {
			user_id: userId,
			permission_level: perm
		}, function () {
			$(".manage-shares-btn[data-calendar-id='" + currentShareCalendarId + "']").trigger("click");
		});
	});

	// === Sharing: Revoke (only removes share, never deletes events) ===
	$(document).on("click", ".revoke-share-btn", function () {
		var userId = $(this).data("user-id");
		bootbox.confirm({
			message: __t("Revoke sharing for this user? Their access will be removed but all events will be preserved."),
			callback: function (confirmed) {
				if (!confirmed) return;
				apiDelete("familycalendar/calendars/" + currentShareCalendarId + "/shares/" + userId, function () {
					$(".manage-shares-btn[data-calendar-id='" + currentShareCalendarId + "']").trigger("click");
				});
			}
		});
	});

	// === Events: View ===
	$(document).on("click", ".view-events-btn", function () {
		currentEventsCalendarId = $(this).data("calendar-id");
		var calName = $(this).closest(".calendar-item").find(".calendar-name").text();
		$("#events-calendar-name").text(calName);
		$("#events-list").html('<div class="text-center"><i class="fa-solid fa-spinner fa-spin"></i></div>');
		$("#events-modal").modal("show");
		$("#events-modal").data("calendar-id", currentEventsCalendarId);

		loadEvents(currentEventsCalendarId);
	});

	function loadEvents(calendarId) {
		apiGet("familycalendar/calendars/" + calendarId + "/events", function (events) {
			var html = "";
			if (!events || events.length === 0) {
				html = '<div class="text-muted text-center">' + __t("No events yet.") + '</div>';
			} else {
				events.forEach(function (ev) {
					html += '<div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">' +
						'<div>' +
						'<strong>' + escapeHtml(ev.title) + '</strong><br>' +
						'<small class="text-muted">' + ev.start + (ev.end ? ' - ' + ev.end : '') + '</small>' +
						(ev.description ? '<br><small>' + escapeHtml(ev.description) + '</small>' : '') +
						'</div>' +
						'<div>' +
						'<button class="btn btn-sm btn-outline-secondary edit-event-btn" data-event-id="' + ev.id + '">' +
						'<i class="fa-solid fa-pen-to-square"></i></button>' +
						'<button class="btn btn-sm btn-outline-danger delete-event-btn" data-event-id="' + ev.id + '">' +
						'<i class="fa-solid fa-trash"></i></button>' +
						'</div>' +
						'</div>';
				});
			}
			$("#events-list").html(html);
		});
	}

	function escapeHtml(str) {
		var div = document.createElement("div");
		div.appendChild(document.createTextNode(str));
		return div.innerHTML;
	}

	// === Events: Add ===
	$("#add-event-btn").on("click", function () {
		$("#event-id").val("");
		$("#event-title").val("");
		$("#event-description").val("");
		$("#event-start").val("");
		$("#event-end").val("");
		$("#event-all-day").prop("checked", false);
		$("#event-edit-title").text(__t("Add Event"));
		$("#event-edit-modal").modal("show");
	});

	// === Events: Edit ===
	$(document).on("click", ".edit-event-btn", function () {
		var eventId = $(this).data("event-id");
		var calId = $("#events-modal").data("calendar-id");
		apiGet("familycalendar/calendars/" + calId + "/events", function (events) {
			var ev = events.find(function (e) { return e.id == eventId; });
			if (!ev) return;
			$("#event-id").val(ev.id);
			$("#event-title").val(ev.title);
			$("#event-description").val(ev.description || "");
			$("#event-start").val(toDatetimeLocal(ev.start));
			$("#event-end").val(toDatetimeLocal(ev.end));
			$("#event-all-day").prop("checked", ev.all_day == 1);
			$("#event-edit-title").text(__t("Edit Event"));
			$("#event-edit-modal").modal("show");
		});
	});

	// === Events: Save ===
	$("#save-event-btn").on("click", function () {
		var eventId = $("#event-id").val();
		var title = $("#event-title").val();
		var description = $("#event-description").val();
		var start = fromDatetimeLocal($("#event-start").val());
		var end = fromDatetimeLocal($("#event-end").val()) || null;
		var allDay = $("#event-all-day").prop("checked");
		var calId = $("#events-modal").data("calendar-id");

		if (!title || !start) return;

		if (eventId) {
			apiPut("familycalendar/events/" + eventId, {
				title: title,
				description: description,
				start: start,
				end: end,
				all_day: allDay
			}, function () {
				$("#event-edit-modal").modal("hide");
				loadEvents(calId);
			});
		} else {
			apiPost("familycalendar/calendars/" + calId + "/events", {
				title: title,
				description: description,
				start: start,
				end: end,
				all_day: allDay,
				created_by_user_id: Grocy.CurrentUserId
			}, function () {
				$("#event-edit-modal").modal("hide");
				loadEvents(calId);
			});
		}
	});

	// === Events: Delete ===
	$(document).on("click", ".delete-event-btn", function () {
		var eventId = $(this).data("event-id");
		var calId = $("#events-modal").data("calendar-id");
		bootbox.confirm({
			message: __t("Delete this event?"),
			callback: function (confirmed) {
				if (!confirmed) return;
				apiDelete("familycalendar/events/" + eventId, function () {
					loadEvents(calId);
				});
			}
		});
	});

})();
