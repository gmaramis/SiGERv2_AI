<div wire:ignore class="card siger-calendar p-4 sm:p-6">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css">
    <div id="church-calendar" class="min-h-[32rem]"></div>

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    <script>
        document.addEventListener('livewire:navigated', initializeChurchCalendar);
        document.addEventListener('DOMContentLoaded', initializeChurchCalendar);

        function initializeChurchCalendar() {
            const calendarElement = document.getElementById('church-calendar');

            if (!calendarElement || calendarElement.dataset.initialized === 'true') {
                return;
            }

            calendarElement.dataset.initialized = 'true';
            const calendar = new FullCalendar.Calendar(calendarElement, {
                initialView: 'dayGridMonth',
                locale: 'id',
                height: 'auto',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,listWeek',
                },
                buttonText: {
                    today: 'Hari ini',
                    month: 'Bulan',
                    week: 'Minggu',
                    list: 'Daftar',
                },
                events: @json($events),
                eventDidMount(info) {
                    info.el.title = info.event.title;
                },
            });

            calendar.render();
        }
    </script>
</div>
