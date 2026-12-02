<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

$currentRole = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';
$allowedRoles = ['owner', 'admin', 'staff', 'front_desk'];

if (!in_array($currentRole, $allowedRoles)) {
    header("Location: index.php?error=access_denied");
    exit;
}

include 'includes/header.php';
?>

<link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>

<style>
    body { background: #fdfdfb; }
    .fc-header-toolbar { margin-bottom: 2rem !important; }
    .fc-toolbar-title { font-family: 'Times New Roman', serif; font-weight: bold; }
    .fc-button-primary { background-color: #1a1a1a !important; border: none !important; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px; }
    .fc-button-primary:hover { background-color: #d4af37 !important; color: #000 !important; }
    
    /* Search Bar Styling */
    .search-container { position: relative; max-width: 300px; }
    .search-input { border-radius: 50px; padding: 10px 20px 10px 40px; border: 1px solid #ddd; font-size: 0.9rem; width: 100%; }
    .search-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #888; }

    .fc-daygrid-event { border: none !important; border-radius: 4px !important; padding: 2px 6px !important; font-size: 0.75rem !important; }
    .legend-dot { height: 10px; width: 10px; border-radius: 50%; display: inline-block; margin-right: 5px; }
    .bg-confirmed { background-color: #1a1a1a; }
    .bg-checked-in { background-color: #198754; }

    /* PRINT STYLES: Hides buttons/inputs when printing */
    @media print {
        .btn, .search-container, .fc-header-toolbar, .legend-dot, footer, nav { display: none !important; }
        .card { border: none !important; box-shadow: none !important; }
        body { background: white !important; }
    }
</style>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h6 style="color: #d4af37; text-transform: uppercase; letter-spacing: 3px; font-size: 0.8rem;">Visual Schedule</h6>
            <h1 class="fw-bold" style="font-family: 'Times New Roman', serif;">Reservation Calendar</h1>
        </div>
        
        <div class="d-flex flex-column align-items-end gap-3">
            <div class="d-flex gap-2">
                <button onclick="window.print()" class="btn btn-outline-dark rounded-pill px-3 shadow-sm">
                    <i class="bi bi-printer"></i> Print
                </button>
                <div class="search-container">
                    <input type="text" id="calendarSearch" class="search-input shadow-sm" placeholder="Search Room or Guest...">
                </div>
            </div>
            <div class="small">
                <span class="legend-dot bg-confirmed"></span> Confirmed
                <span class="legend-dot bg-checked-in ms-3"></span> Checked-In
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-lg rounded-4 p-4" style="background: white;">
        <div id='calendar'></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        dayMaxEvents: 2,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,listMonth'
        },
        events: 'booking_data.php?v=' + new Date().getTime(),
        eventTextColor: '#fff',
        height: 'auto',
        
        eventDidMount: function(info) {
            var searchTerm = document.getElementById('calendarSearch').value.toLowerCase();
            if (info.event.title.toLowerCase().indexOf(searchTerm) < 0) {
                info.el.style.display = 'none';
            }
        },

        eventClick: function(info) {
            window.location.href = 'bookings/edit.php?id=' + info.event.id;
        }
    });

    calendar.render();

    document.getElementById('calendarSearch').addEventListener('input', function() {
        calendar.render();
    });
});
</script>

<?php include 'includes/footer.php'; ?>