<div class="thailand-clock-widget" id="thailand-clock-widget">
    <div class="clock-icon">
        <i class="bi bi-clock-fill"></i>
    </div>
    <div class="clock-text">
        <span class="clock-label">Thailand Local Time</span>
        <span class="clock-city">Bangkok (ICT - UTC+7)</span>
    </div>
    <div class="clock-display">
        <span class="clock-time" id="thailand-clock-time">--:--:--</span>
        <span class="clock-date" id="thailand-clock-date">—</span>
    </div>
</div>

<script>
(function() {
    var timeEl = document.getElementById('thailand-clock-time');
    var dateEl = document.getElementById('thailand-clock-date');
    if (!timeEl || !dateEl) return;
    var tz = 'Asia/Bangkok';
    function update() {
        var now = new Date();
        timeEl.textContent = new Intl.DateTimeFormat('en-GB', {
            timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
        }).format(now);
        var dateParts = new Intl.DateTimeFormat('en-GB', {
            timeZone: tz, weekday: 'short', day: '2-digit', month: '2-digit', year: 'numeric'
        }).formatToParts(now);
        var weekday = '', day = '', month = '', year = '';
        dateParts.forEach(function(p) {
            if (p.type === 'weekday') weekday = p.value;
            if (p.type === 'day') day = p.value;
            if (p.type === 'month') month = p.value;
            if (p.type === 'year') year = p.value;
        });
        dateEl.textContent = weekday + ', ' + day + '/' + month + '/' + year;
    }
    update();
    setInterval(update, 1000);
})();
</script>
