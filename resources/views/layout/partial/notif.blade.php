<script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
@if (session()->has('success'))
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: "{{ session('success') }}",
            showConfirmButton: false,
            timer: 30000
        });
    </script>
@elseif (session()->has('error'))
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: "{{ session('error') }}",
            showConfirmButton: false,
            timer: 30000
        });
    </script>
@elseif (session()->has('message'))
<script>
    Swal.fire({
        icon: 'info',
        title: 'Info!',
        text: "{{ session('message') }}",
        showConfirmButton: false,
        timer: 30000
    });
</script>
@endif
