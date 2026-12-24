<script>
(function () {
    function hotelRowHtml() {
        return `
            <div class="border rounded p-3 mb-2 bg-light hotel-option-row">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Location / Nights</label>
                        <input type="text" class="form-control form-control-sm hotel-location" placeholder="e.g. Pattaya 2 Nights">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Hotel Name</label>
                        <input type="text" class="form-control form-control-sm hotel-name" placeholder="e.g. Hotel Name">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Room Category</label>
                        <input type="text" class="form-control form-control-sm hotel-room" placeholder="e.g. Standard">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Meal Plan</label>
                        <input type="text" class="form-control form-control-sm hotel-meal" placeholder="e.g. MAP">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="button" class="btn btn-danger btn-sm w-100 remove-option-row" title="Remove"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
            </div>`;
    }

    function simpleRowHtml(placeholder) {
        return `
            <div class="list-builder-item align-items-start simple-option-row">
                <div class="flex-grow-1">
                    <input type="text" class="form-control form-control-sm mb-1 option-title" placeholder="${placeholder}">
                    <input type="text" class="form-control form-control-sm option-desc" placeholder="Optional note">
                </div>
                <button type="button" class="btn btn-danger btn-sm remove-option-row"><i class="bi bi-dash"></i></button>
            </div>`;
    }

    function collectPackageOptions() {
        const hotels = [];
        $('#hotelsContainer .hotel-option-row').each(function () {
            hotels.push({
                location: $(this).find('.hotel-location').val().trim(),
                hotel_name: $(this).find('.hotel-name').val().trim(),
                room_category: $(this).find('.hotel-room').val().trim(),
                meal_plan: $(this).find('.hotel-meal').val().trim(),
            });
        });

        function collectSimple(selector) {
            const rows = [];
            $(selector + ' .simple-option-row').each(function () {
                rows.push({
                    title: $(this).find('.option-title').val().trim(),
                    description: $(this).find('.option-desc').val().trim(),
                });
            });
            return rows;
        }

        return {
            hotels: hotels,
            transfers: collectSimple('#transfersContainer'),
            sightseeing: collectSimple('#sightseeingContainer'),
            meals: collectSimple('#mealsContainer'),
        };
    }

    window.HK_PACKAGE_OPTIONS = {
        bind: function () {
            $('#addHotelRowBtn').on('click', function () {
                $('#hotelsContainer').append(hotelRowHtml());
            });
            $('#addTransferRowBtn').on('click', function () {
                $('#transfersContainer').append(simpleRowHtml('e.g. Airport to Hotel'));
            });
            $('#addSightseeingRowBtn').on('click', function () {
                $('#sightseeingContainer').append(simpleRowHtml('e.g. Coral Island Tour'));
            });
            $('#addMealRowBtn').on('click', function () {
                $('#mealsContainer').append(simpleRowHtml('e.g. Breakfast & Dinner'));
            });
            $(document).on('click', '.remove-option-row', function () {
                $(this).closest('.hotel-option-row, .simple-option-row').remove();
            });
        },
        serialize: function () {
            $('#package_options_json').val(JSON.stringify(collectPackageOptions()));
        }
    };
})();
</script>
