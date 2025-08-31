// Basic form validation and SweetAlert notifications
$(document).ready(function () {
    // Enable Bootstrap tooltips
    $('[data-toggle="tooltip"]').tooltip();

    // Form validation
    $('form').on('submit', function () {
        var form = $(this);
        var requiredFields = form.find('[required]');
        var valid = true;

        requiredFields.each(function () {
            if ($(this).val() === '') {
                $(this).addClass('is-invalid');
                valid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });

        return valid;
    });

    // Remove validation classes on input
    $('input, select, textarea').on('input change', function () {
        $(this).removeClass('is-invalid');
    });

    // Confirm before delete
    $('form[data-delete-form]').on('submit', function (e) {
        e.preventDefault();
        var form = $(this);
        var formData = form.serialize();

        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                // Submit the form via AJAX
                $.ajax({
                    type: 'POST',
                    url: form.attr('action'),
                    data: formData,
                    success: function (response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: 'Your item has been deleted.',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function () {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Something went wrong!'
                        });
                    }
                });
            }
        });
    });

    // Handle file input change
    $('.custom-file-input').on('change', function () {
        var fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').addClass("selected").html(fileName);
    });
});