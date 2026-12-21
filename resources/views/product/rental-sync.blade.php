        // Rental fields toggle logic
        $(document).on('change', '#is_rent_available_top, #is_rent_available', function() {
            $('#is_rent_available_top, #is_rent_available').prop('checked', this.checked);
            $('.rental-fields').toggle(this.checked);
            $('.error_rent_period, .error_rent_price').empty();
            if (this.checked) {
                $('.error_price').empty();
            } else {
                $('#rent_period_top, #rent_period').val('').trigger('change.select2');
                $('#rent_price_top, #rent_price').val('');
            }
        });
        $(document).on('change', '#rent_period_top, #rent_period', function() {
            $('#rent_period_top, #rent_period').not(this).val(this.value).trigger('change.select2');
            $('.error_rent_period').empty();
        });
        $(document).on('input change', '#rent_price_top, #rent_price', function() {
            $('#rent_price_top, #rent_price').not(this).val(this.value);
            $('.error_rent_price').empty();
        });
