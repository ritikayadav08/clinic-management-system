document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Calendar initialization (if FullCalendar is included)
    if (typeof FullCalendar !== 'undefined') {
        var calendarEl = document.getElementById('calendar');
        if (calendarEl) {
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: '/api/appointments.php',
                eventClick: function(info) {
                    // Handle event click
                    window.location.href = '/appointment.php?id=' + info.event.id;
                }
            });
            calendar.render();
        }
    }

    // Form validation
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // Dynamic date pickers
    $('.datepicker').datepicker({
        format: 'yyyy-mm-dd',
        autoclose: true,
        todayHighlight: true
    });

    // Time picker initialization
    $('.timepicker').timepicker({
        showMeridian: false,
        minuteStep: 15
    });

    // Auto-complete for patient search
    $('#patient-search').typeahead({
        source: function(query, process) {
            return $.get('/api/patients.php?q=' + query, function(data) {
                return process(data);
            });
        },
        minLength: 2
    });

    // Prescription auto-complete
    $('#medication-name').typeahead({
        source: function(query, process) {
            return $.get('/api/medications.php?q=' + query, function(data) {
                return process(data);
            });
        },
        minLength: 2
    });

    // Toggle password visibility
    $('.toggle-password').click(function() {
        $(this).toggleClass('bi-eye bi-eye-slash');
        var input = $($(this).attr('toggle'));
        if (input.attr('type') == 'password') {
            input.attr('type', 'text');
        } else {
            input.attr('type', 'password');
        }
    });
});