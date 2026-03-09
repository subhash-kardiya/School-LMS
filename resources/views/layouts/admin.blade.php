<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- <img src="{{ asset('images/logo.png') }}" alt="Logo" class="logo"> --}}
    <title>School Management System</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/education-favicon.svg') }}?v=2">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    {{-- YOUR CSS (NO CHANGE) --}}
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-toast.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-confirm.css') }}">



    @stack('css')
</head>

<body data-flash-success="{{ session('success') }}" data-flash-error="{{ session('error') }}"
    data-flash-warning="{{ session('warning') }}" data-flash-info="{{ session('info') }}" data-flash-duration="4000">

    @include('layouts.sidebar')

    <div class="main-content">
        @include('layouts.header')
        @yield('content')
    </div>
    <div class="modal fade app-confirm-modal" id="appConfirmModal" tabindex="-1" aria-labelledby="appConfirmTitle"
        aria-hidden="true">
        <div class="modal-dialog app-confirm-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <div class="app-confirm-icon-wrap">
                        <div class="app-confirm-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                    </div>
                    <h5 class="app-confirm-title" id="appConfirmTitle">Confirm Action</h5>
                    <p class="app-confirm-message mb-0" id="appConfirmMessage">Are you sure you want to continue?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" id="appConfirmCancelBtn" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="appConfirmOkBtn">Yes, Continue</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>



    <script>
        // Global DataTable defaults for master pages
        if (window.jQuery && $.fn.DataTable) {
            $.extend(true, $.fn.dataTable.defaults, {
                pageLength: 20,
                lengthMenu: [20, 50, 100],
                pagingType: 'simple_numbers'
            });
        }
    </script>

    {{-- YOUR JS --}}
    <script src="{{ asset('js/main.js') }}"></script>
    <script src="{{ asset('js/app-toast.js') }}"></script>
    @stack('scripts')

</body>

</html>
