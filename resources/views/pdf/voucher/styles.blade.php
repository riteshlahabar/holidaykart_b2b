{{--
    dompdf has no flexbox or grid, so columns are tables. Its line-height is a share of the font's own height,
    which is 1.3 times the font size here: 1.1 looks like 1.45.
    Colours: deep sea #0b3a42, lagoon #0f7c7c, mist #dff0ee, coral #c8431f.
--}}
<style>
    @page { margin: 16mm 16mm 20mm 16mm; }
    body { margin: 0; font-family: 'Barlow', 'Hind', 'DejaVu Sans', sans-serif; font-size: 10.5pt; line-height: 1.1; color: #24393d; }
    table { width: 100%; border-collapse: collapse; border-spacing: 0; }
    td, th { padding: 0; vertical-align: top; text-align: left; font-weight: normal; }
    h1, h2, h3, p { margin: 0; }
    h1, h2, .title, .date, .num { font-family: 'Barlow Condensed', 'Hind', 'DejaVu Sans', sans-serif; }
    h2 { font-size: 21pt; line-height: 0.9; font-weight: bold; color: #0b3a42; margin-bottom: 3mm; page-break-after: avoid; }
    h3 { font-size: 13.5pt; line-height: 0.95; font-weight: bold; color: #0b3a42; }
    .wrap { overflow-wrap: anywhere; }
    .new-page { page-break-after: always; height: 0; }
    .section { margin-bottom: 10mm; }
    .soft { color: #5c7377; }

    .footer { position: fixed; bottom: -11.3mm; left: 0; right: 32mm; height: 4.4mm; font-size: 8.5pt; line-height: 1; color: #5c7377; white-space: nowrap; overflow: hidden; }
    .footer strong { color: #0b3a42; }

    /* Cover */
    .cover { position: absolute; top: -16mm; left: -16mm; width: 210mm; height: 112mm; background: #0b3a42; overflow: hidden; }
    .cover.plain { height: 100mm; }
    .cover.plain div.sun { position: absolute; background: #ffffff; opacity: 0.05; }
    .cover-photo { position: absolute; top: 0; left: 0; width: 210mm; height: 112mm; }
    .cover-text { position: absolute; left: 16mm; right: 16mm; bottom: 9mm; color: #ffffff; }
    .cover-text h1 { font-weight: bold; line-height: 0.82; margin-bottom: 2mm; }
    .cover-text p { font-size: 13pt; line-height: 1; }
    .cover-space { height: 104mm; }
    .cover-space.plain { height: 92mm; }
    .brand { position: absolute; top: -16mm; left: 0; background: #ffffff; padding: 9mm 6mm 5mm 6mm; }
    .brand img { max-width: 58mm; max-height: 17mm; }
    .brand .title { max-width: 80mm; font-size: 19pt; line-height: 0.85; font-weight: bold; color: #0b3a42; }

    .client { margin-bottom: 6mm; }
    .client .soft { font-size: 11pt; }
    .client .title { line-height: 0.88; font-weight: bold; color: #0b3a42; }
    .facts { margin-bottom: 10mm; }
    .facts td { border-top: 0.5mm solid #0f7c7c; padding: 1.8mm 0 0 0; }
    .facts .gap { border: 0; width: 6mm; padding: 0; }
    .facts p { font-size: 9pt; color: #5c7377; }
    .facts strong { font-size: 12pt; color: #0b3a42; }

    /* Calendar */
    .calendar { table-layout: fixed; }
    .calendar tr { page-break-inside: avoid; }
    .calendar th { font-size: 9pt; color: #5c7377; padding: 0 0 1.2mm 2mm; }
    .calendar td { height: 31mm; border-right: 1.2mm solid #ffffff; border-bottom: 1.2mm solid #ffffff; background: #f3f6f6; padding: 1.8mm 1.2mm 1mm 2mm; }
    .calendar.long td { height: 22mm; }
    .calendar td.last { border-right: 0; }
    .calendar td.trip { background: #dff0ee; }
    .calendar .num { font-size: 15pt; line-height: 0.8; font-weight: bold; color: #0b3a42; }
    .calendar .month { font-size: 8.5pt; color: #45625f; }
    .calendar .out { color: #a9b8ba; font-size: 11pt; }
    .calendar p { font-family: 'Barlow Condensed', 'Hind', 'DejaVu Sans', sans-serif; font-size: 10pt; line-height: 0.88; margin-top: 1.2mm; }
    .calendar .soft { color: #45625f; }

    /* Day by day */
    .days { margin-bottom: 4mm; }
    .day { position: relative; padding: 0 0 7mm 31mm; min-height: 22mm; }
    .keep { page-break-inside: avoid; }
    .date { position: absolute; top: 0.8mm; left: 0; width: 23mm; text-align: center; background: #dff0ee; color: #0b3a42; }
    .date .weekday { background: #0f7c7c; color: #ffffff; font-size: 10pt; line-height: 0.95; padding: 0.7mm 0 0.9mm; }
    .date .num { font-size: 23pt; line-height: 0.8; font-weight: bold; padding-top: 1.2mm; }
    .date .month { font-size: 10pt; line-height: 0.9; padding-bottom: 1.6mm; }
    .day-no { font-size: 10pt; line-height: 1; color: #c8431f; font-weight: bold; }
    .day-no .soft { font-weight: normal; }
    .day p { margin-top: 0.8mm; }
    .day .next { margin-top: 3mm; }

    /* Lists */
    .stays th { font-size: 9pt; color: #5c7377; padding: 0 4mm 1.2mm 0; border-bottom: 0.5mm solid #0f7c7c; }
    .stays td { padding: 2.2mm 4mm 2.4mm 0; border-bottom: 0.2mm solid #cfdcdd; }
    .stays tr, .pair tr { page-break-inside: avoid; }
    .stays strong, .pair strong { color: #0b3a42; }
    .pair { table-layout: fixed; }
    .pair .half { width: 47%; }
    .pair .gap { width: 6%; }
    .pair h2 { margin: 0; }
    .pair .head { padding-bottom: 2mm; border-bottom: 0.5mm solid #0f7c7c; }
    .pair .cell { padding: 1.9mm 0 2.1mm; border-bottom: 0.2mm solid #cfdcdd; }
    .pair .cell p { font-size: 10pt; line-height: 1.04; color: #48605f; }
    .mark { position: relative; padding-left: 6mm; }
    .mark span { position: absolute; left: 0; top: 0.8mm; font-family: 'DejaVu Sans'; font-size: 9pt; }
    .yes span { color: #0f7c7c; }
    .no span { color: #c8431f; }

    .notes { border-left: 1.2mm solid #c8431f; padding-left: 5mm; }
    .notes h2 { margin-bottom: 1.5mm; }

    .contact { background: #0b3a42; color: #ffffff; padding: 7mm 8mm; page-break-inside: avoid; }
    .contact h2 { color: #ffffff; margin-bottom: 1.5mm; }
    .contact td { width: 50%; }
    .contact .title { font-weight: bold; font-size: 19pt; line-height: 0.9; margin-bottom: 1mm; }
    .contact .details { padding-left: 8mm; }
</style>
