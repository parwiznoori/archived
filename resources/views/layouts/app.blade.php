<!DOCTYPE html>
<!--[if IE 8]> <html lang="en" class="ie8 no-js"> <![endif]-->
<!--[if IE 9]> <html lang="en" class="ie9 no-js"> <![endif]-->
<!--[if !IE]><!-->
<html lang="{{ app()->getLocale() === 'pa' ? 'ps-AF' : 'fa-AF' }}" dir="rtl">
<!--<![endif]-->
<!-- BEGIN HEAD -->

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta content="width=device-width, initial-scale=1" name="viewport" />
    <meta content="Higher Education Management Information System" name="description" />
    <meta content="MCIT Team" name="author" />

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'HEMIS') }} </title>
    <link rel="shortcut icon" href="{{ asset('img/favicon.ico') }}" />
    <link href="https://fonts.googleapis.com/css?family=Montserrat" rel="stylesheet">

    <link href="{{ asset('css/summernote/dist/summernote.css')}}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('css/list-view.css') }}" rel="stylesheet">
    <link href="{{ asset('css/all.css') }}" rel="stylesheet">

    <link href="{{ asset('css/archive-column-filters.css') }}" rel="stylesheet">
    <link href="{{ asset('css/vendor/tabler-1.8.6.css') }}" rel="stylesheet">
    <link href="{{ asset('css/archive-workspace.css') }}?v={{ filemtime(public_path('css/archive-workspace.css')) }}" rel="stylesheet">
    @stack('styles')
    <style>
        .ltr {
                direction: ltr;
                text-align: left;                
            }
        .shamsi-date , .role
        {
            float: left;
            margin-right: 20px;
            vertical-align: middle;
            text-align: center;
            padding-top: 10px;
        }
        .dataTables_wrapper > .top {
            padding-bottom: 40px;
        }
        .portlet.light .dataTables_wrapper .top .dt-buttons
        {
            margin-top: 0px;
        }

        </style>

    <!-- Global site tag (gtag.js) - Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=UA-124746908-1"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());

        gtag('config', 'UA-124746908-1');
        </script>
        
    <script src="https://code.highcharts.com/highcharts.src.js"></script>
    <script src="https://code.highcharts.com/modules/exporting.js"></script>
    <script src="https://code.highcharts.com/modules/export-data.js"></script>

    <!-- this is used to start the counter  -->
    <!-- <script src="{{ asset('js/jquery.min.js') }}"></script> -->
    



    <!-- <script src="{{ asset('js/highcharts.src.js') }}"></script>
    <script src="{{ asset('js/highcharts.exporting.js') }}"></script>
    <script src="{{ asset('js/highcharts.export-data.js') }}"></script> -->

</head>
<!-- END HEAD -->

<body class="archive-workspace page-container-bg-solid page-header-fixed page-sidebar-closed-hide-logo page-sidebar-fixed">
    <a class="archive-skip-link" href="#archive-main">{{ __('general.main_content') }}</a>
    <!-- BEGIN HEADER -->
    @include('layouts.header')
    <!-- END HEADER -->
    <!-- BEGIN HEADER & CONTENT DIVIDER -->
    <div class="clearfix"> </div>
    <!-- END HEADER & CONTENT DIVIDER -->
    <!-- BEGIN CONTAINER -->
    <div class="page-container">
        <!-- BEGIN SIDEBAR -->
        <div class="page-sidebar-wrapper">
            <!-- BEGIN SIDEBAR -->
            <!-- DOC: Set data-auto-scroll="false" to disable the sidebar from auto scrolling/focusing -->
            <!-- DOC: Change data-auto-speed="200" to adjust the sub menu slide up/down speed -->
            <div id="archive-sidebar" class="page-sidebar navbar-collapse collapse">
                <!-- BEGIN SIDEBAR MENU -->
                <!-- DOC: Apply "page-sidebar-menu-light" class right after "page-sidebar-menu" to enable light sidebar menu style(without borders) -->
                <!-- DOC: Apply "page-sidebar-menu-hover-submenu" class right after "page-sidebar-menu" to enable hoverable(hover vs accordion) sub menu mode -->
                <!-- DOC: Apply "page-sidebar-menu-closed" class right after "page-sidebar-menu" to collapse("page-sidebar-closed" class must be applied to the body element) the sidebar sub menu mode -->
                <!-- DOC: Set data-auto-scroll="false" to disable the sidebar from auto scrolling/focusing -->
                <!-- DOC: Set data-keep-expand="true" to keep the submenues expanded -->
                <!-- DOC: Set data-auto-speed="200" to adjust the sub menu slide up/down speed -->
                @include('layouts.sidebar')
                <!-- END SIDEBAR MENU -->
            </div>
            <!-- END SIDEBAR -->
        </div>
        <!-- END SIDEBAR -->
        <!-- BEGIN CONTENT -->
        <div class="page-content-wrapper">
            <!-- BEGIN CONTENT BODY -->
            <main id="archive-main" class="page-content" tabindex="-1">
                <!-- BEGIN PAGE HEAD-->
                @if (filled($title ?? null) || filled($description ?? null))
                <div class="page-head">
                    <!-- BEGIN PAGE TITLE -->
                    <div class="page-title">
                        <h1>{{ $title ?? "" }} 
                            <small>{{ $description ?? "" }}</small>
                        </h1>
                    </div>
                    <!-- END PAGE TITLE -->
                 
                </div>
                @endif
                <!-- END PAGE HEAD-->
                <!-- BEGIN PAGE BASE CONTENT -->
                @yield('content')
                <!-- END PAGE BASE CONTENT -->
            </main>
            <!-- END CONTENT BODY -->
        </div>
        <!-- END CONTENT -->
    </div>
    <!-- END CONTAINER -->
    <!-- BEGIN FOOTER -->
    <div class="page-footer">
        <div class="page-footer-inner ltr"> {{ date('Y') }} &copy; Ministry of Higher Education </div>
        <div class="scroll-to-top">
            <i class="icon-arrow-up"></i>
        </div>
    </div>
    <!-- END FOOTER -->
    <!--[if lt IE 9]>
<script src="../assets/global/plugins/respond.min.js"></script>
<script src="../assets/global/plugins/excanvas.min.js"></script> 
<![endif]-->

    <script src="https://js.pusher.com/4.3/pusher.min.js"></script>
    <script>
        var BaseUrl = "{{ url('') }}"
        
        var pusher = new Pusher("{{ env('PUSHER_APP_KEY') }}", {
            cluster: 'ap2',
            forceTLS: true,
            encrypted: false
        });

        function doConfirm() {
            if (!confirm("آیا مایل به پیشروی هستید؟")) {
                event.preventDefault();
                return false;
            }
            return true;
        }
    </script>
    <script src="{{ asset('js/all.js') }}" type="text/javascript"></script>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/waypoints/4.0.1/jquery.waypoints.min.js"></script>
   <script src="{{ asset('js/counterup.min.js') }}"></script>
    <script src="{{ asset('css/summernote/dist/summernote.js')}}"></script> 
    <script>
 	    $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            $('.summernote').summernote({
                height: 400,
                width:800,
                toolbar: [
                    ['style', ['bold', 'italic', 'underline', 'clear']],
                    ['font', ['strikethrough', 'superscript', 'subscript', 'fontname']], // Font family dropdown
                    ['fontsize', ['fontsize']], // Font size dropdown
                    ['color', ['color']], // Color picker
                    ['para', ['ul', 'ol', 'paragraph']], // List and paragraph tools
                    ['height', ['height']], // Line height
                    ['table', ['table']], // Table creation
                    ['insert', ['link', 'picture', 'video']], // Insert options
                ],
                fontNames: [
                    'Arial',
                    'times',
                    'Verdana',
                    'Courier New',
                    'Comic Sans MS',
                    'Georgia',
                    'B Nazanin', // Custom font
                ],
                fontNamesIgnoreCheck: [
                    'Arial',
                    'times',
                    'Verdana',
                    'Courier New',
                    'Comic Sans MS',
                    'Georgia',
                    'B Nazanin', // Custom font
                ]
            });



        });
 	  </script>

    <script>
    $('.counter').counterUp({
        delay: 10,
        time: 1000
    });
    </script>
   
    
    
    <script src="{{ asset('js/notification.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/archive-column-filters.js') }}"></script>
    @stack('scripts')

</body>

</html>
