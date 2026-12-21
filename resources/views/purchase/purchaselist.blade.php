@extends('layout.app')

@section('title', 'Purchase List')

@section('content')
    <style>
        #DataTables_Table_0_info {
            float: left;
        }

        .table-scroll-top {
            display: none;
        }

        .input-groupicon.me-2.dateFilterclass {
            width: 105px !important;
        }

        .form-control {
            color: #595b5d !important;
        }

        .form-group {
            margin-bottom: 8px !important;
        }

        /* Status Badge Styles */
        .status-badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 500;
            text-transform: capitalize;
            display: inline-block;
            color: white !important;
            min-width: 80px;
            text-align: center;
        }

        .status-pending {
            background-color: #ea5455 !important;
        }

        .status-completed {
            background-color: #28c76f !important;
        }

        /* Vendor Name column - word wrap */
        .datanew td:nth-child(4) {
            white-space: normal !important;
            word-wrap: break-word;
            max-width: 200px;
            min-width: 120px;
        }

        .datanew th:nth-child(4) {
            white-space: normal;
            word-wrap: break-word;
        }

        .bill-vendor-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .bill-vendor-info .vendor-name-mobile {
            font-size: 11px;
            color: #595b5d;
            margin-top: 2px;
            word-break: break-word;
            white-space: normal;
        }

        .bill-vendor-info a {
            display: inline-block;
            font-weight: 500;
            text-decoration: none;
        }

        /* Hide vendor name sub-line on tablet and above */
        @media screen and (min-width: 768px) {
            .bill-vendor-info .vendor-name-mobile {
                display: none !important;
            }
        }

        /* Desktop and iPad view - show header buttons, hide filter row buttons */
        @media screen and (min-width: 768px) {
            .desktop-export-buttons {
                display: flex !important;
            }

            .mobile-export-buttons {
                display: none !important;
            }
        }

        /* Mobile view only - hide header buttons, show filter row buttons */
        @media screen and (max-width: 767px) {
            .desktop-export-buttons {
                display: none !important;
            }

            .mobile-export-buttons {
                display: flex !important;
            }
        }

        /* Extra small devices (phones, less than 576px) */
        @media screen and (max-width: 575.98px) {
            .search-set {
                width: 95% !important;
                margin: 0 0 10px 0 !important;
            }

            .search-input {
                width: 100%;
                margin-top: 10px;
            }

            .input-groupicon {
                width: 100% !important;
                margin: 0 0 10px 0 !important;
            }

            .input-groupicon select,
            .input-groupicon input {
                width: 100% !important;
                font-size: 14px;
            }

            .dateFilterclass {
                width: 100% !important;
            }

            .table-responsive {
                display: block !important;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                width: 100% !important;
            }

            .datanew {
                width: 100% !important;
                table-layout: fixed;
            }

            .datanew th:nth-child(1),
            .datanew td:nth-child(1) {
                width: 70% !important;
                text-align: left;
            }

            .datanew th:nth-child(2),
            .datanew td:nth-child(2) {
                width: 30% !important;
                text-align: center;
                display: table-cell !important;
            }

            .mobile-order-card {
                display: none;
            }

            #filter_inputs {
                display: none;
            }

            .datanew {
                font-size: 11px;
            }

            .datanew th,
            .datanew td {
                padding: 6px 3px;
            }

            .datanew th:nth-child(3),
            .datanew td:nth-child(3),
            .datanew th:nth-child(4),
            .datanew td:nth-child(4),
            .datanew th:nth-child(5),
            .datanew td:nth-child(5),
            .datanew th:nth-child(6),
            .datanew td:nth-child(6),
            .datanew th:nth-child(7),
            .datanew td:nth-child(7),
            .datanew th:nth-child(8),
            .datanew td:nth-child(8),
            .datanew th:nth-child(9),
            .datanew td:nth-child(9) {
                display: none;
            }

            .datanew th:nth-child(2),
            .datanew td:nth-child(2) {
                text-align: center;
                display: table-cell !important;
            }

            .filter-row .col-md-2 {
                flex: 0 0 calc(50% - 5px);
                max-width: calc(50% - 5px);
                padding: 0;
            }

            .filter-row .export-buttons-row {
                flex: 0 0 100%;
                max-width: 100%;
                margin-top: 5px;
            }

            .filter-row .export-buttons-row .d-flex {
                justify-content: flex-start !important;
                gap: 10px;
            }

            .filter-row .export-buttons-row button {
                flex: 1;
                font-size: 9px;
                padding: 5px 50px;
            }
        }

        /* Small devices (landscape phones, 576px and up) */
        @media screen and (min-width: 576px) and (max-width: 767.98px) {
            .search-set {
                width: 100% !important;
                margin: 0 0 10px 0 !important;
            }

            .input-groupicon {
                flex: 0 0 calc(50% - 5px);
                margin: 0 0 10px 0 !important;
            }

            .input-groupicon select,
            .input-groupicon input {
                width: 100% !important;
                font-size: 14px;
            }

            .dateFilterclass {
                width: 100% !important;
            }

            .table-responsive {
                display: block !important;
                overflow-x: auto;
                width: 100% !important;
            }

            .datanew {
                width: 100% !important;
                table-layout: fixed;
            }

            .datanew th:nth-child(1),
            .datanew td:nth-child(1) {
                width: 50% !important;
            }

            .datanew th:nth-child(2),
            .datanew td:nth-child(2) {
                width: 20% !important;
                text-align: center;
                display: table-cell !important;
            }

            .datanew th:nth-child(3),
            .datanew td:nth-child(3) {
                width: 30% !important;
            }

            .mobile-order-card {
                display: none;
            }

            #filter_inputs {
                display: none;
            }

            .datanew {
                font-size: 12px;
            }

            .datanew th,
            .datanew td {
                padding: 8px 4px;
            }

            .datanew th:nth-child(3),
            .datanew td:nth-child(3),
            .datanew th:nth-child(4),
            .datanew td:nth-child(4),
            .datanew th:nth-child(5),
            .datanew td:nth-child(5),
            .datanew th:nth-child(6),
            .datanew td:nth-child(6),
            .datanew th:nth-child(7),
            .datanew td:nth-child(7),
            .datanew th:nth-child(8),
            .datanew td:nth-child(8),
            .datanew th:nth-child(9),
            .datanew td:nth-child(9) {
                display: none;
            }

            .datanew th:nth-child(2),
            .datanew td:nth-child(2) {
                text-align: center;
                display: table-cell !important;
            }

            .filter-row .export-buttons-row {
                margin-top: 10px;
            }
        }

        /* Medium devices (tablets, 768px and up to 1199px) - covers iPad Mini, iPad Air, iPad Pro */
        @media screen and (min-width: 768px) and (max-width: 1199.98px) {
            .table-responsive {
                display: block !important;
                overflow-x: auto;
                width: 100% !important;
            }

            .mobile-order-card {
                display: none;
            }

            .datanew {
                font-size: 12px;
                width: 100% !important;
                table-layout: auto;
            }

            .datanew th,
            .datanew td {
                padding: 7px 5px;
                white-space: nowrap;
            }

            /* Hide Details toggle column on tablet - show all data columns */
            .datanew th:nth-child(2),
            .datanew td:nth-child(2) {
                display: none !important;
            }

            .order-details-row {
                display: none !important;
            }

            /* Filter row tablet layout - 2 column grid */
            .filter-row {
                display: grid !important;
                grid-template-columns: 1fr 1fr;
                gap: 8px;
                width: 100%;
                margin: 0 !important;
            }

            .filter-row > [class*="col-"] {
                width: 100% !important;
                max-width: 100% !important;
                flex: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            /* Total Pending/Paid - each takes 1 col, side by side, MOVED BELOW Date/Vendor */
            .purchase-responsive-summary {
                grid-column: span 1 !important;
                order: 10 !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                display: block !important;
            }

            .purchase-summary-box {
                width: 100% !important;
                min-width: 0 !important;
                justify-content: space-between !important;
                height: 35px !important;
                min-height: 35px !important;
                padding: 0 12px !important;
                font-size: 13px !important;
                white-space: nowrap;
            }

            /* Hide mobile export buttons on tablet */
            .filter-row > .col-12.export-buttons-row {
                display: none !important;
            }

            /* Make all selects/inputs consistent height */
            .filter-row input.form-control-sm,
            .filter-row select.form-control-sm,
            .filter-row .form-control {
                height: 34px !important;
                font-size: 13px !important;
            }

            .filter-row .search-input input {
                height: 34px !important;
            }
        }

        /* Desktop view - hide mobile Details toggle column */
        @media screen and (min-width: 1200px) {
            #order-table,
            #order-table_wrapper,
            .datanew {
                table-layout: auto !important;
                width: 100% !important;
                max-width: none !important;
            }

            #order-table th {
                overflow: visible;
                vertical-align: middle;
            }

            #order-table td {
                overflow: hidden;
                vertical-align: middle;
                white-space: nowrap;
            }

            #order-table td:last-child {
                overflow: visible;
            }

            #order-table th:nth-child(4),
            #order-table td:nth-child(4) {
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .datanew th:nth-child(2),
            .datanew td:nth-child(2) {
                display: none !important;
            }

            .order-details-row {
                display: none !important;
            }
        }

        /* Expandable row details */
        .order-details-row {
            display: none;
        }

        .order-details-row.show {
            display: table-row;
        }

        .order-details-content {
            padding: 15px;
            background: #fff;
            border-top: 2px solid #e0e0e0;
        }

        .order-details-list {
            margin-bottom: 15px;
        }

        .order-detail-row-simple {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .order-detail-row-simple:last-of-type {
            border-bottom: none;
        }

        .order-detail-label-simple {
            font-weight: 600;
            color: #595b5d;
            font-size: 14px;
        }

        .order-detail-value-simple {
            color: #1b2850;
            font-size: 14px;
            text-align: right;
        }

        .mobile-action-buttons-simple {
            display: flex;
            gap: 8px;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: center;
            padding-top: 12px;
            border-top: 1px solid #e0e0e0;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .mobile-action-buttons-simple > a.btn-icon-mobile,
        .mobile-action-buttons-simple > button.btn-icon-mobile {
            flex: 0 0 auto;
            min-width: 32px;
        }

        .mobile-action-buttons-simple > .btn {
            flex: 0 0 auto;
        }

        .mobile-action-buttons-simple > .btn {
            white-space: nowrap;
        }

        .mobile-action-buttons-simple .make-payment-btn {
            margin-right: 0 !important;
            padding: 5px 7px;
            font-size: 10px;
            line-height: 1.2;
        }

        .btn-icon-mobile,
        button.btn-icon-mobile {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: #1b2850;
            background: #f8f9fa;
            transition: all 0.3s;
            border: 0;
            cursor: pointer;
            padding: 0;
            margin: 0;
            box-sizing: border-box;
            line-height: 1;
            overflow: hidden;
            flex-shrink: 0;
        }

        button.btn-icon-mobile {
            border: 0;
            background: #f8f9fa;
        }

        .btn-icon-mobile:hover {
            background: #e9ecef;
            color: #1b2850;
            transform: translateY(-2px);
        }

        .btn-icon-mobile i {
            font-size: 13px;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-icon-mobile svg {
            width: 18px;
            height: 18px;
            display: block;
            flex-shrink: 0;
        }

        .btn-icon-mobile.btn-history i,
        .btn-icon-mobile.btn-history svg {
            font-size: 13px;
            width: 16px;
            height: 16px;
        }

        .btn-icon-mobile.btn-delete i {
            color: #dc3545;
        }

        .purchase-action-wrap {
            position: relative;
            display: inline-block;
        }

        .purchase-action-toggle {
            width: 34px;
            height: 28px;
            border: 1px solid #c9d3e0;
            border-radius: 4px;
            background: #f8fbff;
            color: #092C4C;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
            line-height: 1;
        }

        .purchase-action-toggle i {
            font-size: 14px;
        }

        .purchase-action-menu {
            min-width: 160px;
            padding: 8px 0;
            border: 1px solid #edf0f4;
            border-radius: 6px;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.12);
        }

        .purchase-action-menu .dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 14px;
            color: #1b2850;
            font-size: 13px;
            line-height: 1.2;
            text-decoration: none;
            background: transparent;
            border: 0;
            width: 100%;
            text-align: left;
        }

        .purchase-action-menu .dropdown-item i {
            width: 16px;
            color: #6b778c;
            text-align: center;
        }

        .purchase-action-menu .dropdown-item:hover {
            background: #f6f8fb;
            color: #1b2850;
        }

        .purchase-action-menu .dropdown-item.text-danger,
        .purchase-action-menu .dropdown-item.text-danger i {
            color: #ff3b3b !important;
        }

        .mobile-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            text-transform: capitalize;
        }

        .mobile-toggle-btn-table {
            background: #ff9f43;
            border: none;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: white;
            font-size: 18px;
            font-weight: bold;
            transition: all 0.3s;
        }

        .mobile-toggle-btn-table:hover {
            background: #ff8c2e;
        }

        .mobile-toggle-btn-table.minus {
            background: #dc3545;
        }

        .mobile-toggle-btn-table.minus:hover {
            background: #c82333;
        }

        @media screen and (min-width: 992px) {
            .order-details-content {
                padding: 20px;
            }

            .order-detail-label-simple,
            .order-detail-value-simple {
                font-size: 15px;
            }

            .btn-icon-mobile {
                width: 28px;
                height: 28px;
            }

            .btn-icon-mobile i {
                font-size: 13px;
            }
        }

        @media screen and (max-width: 768px) {
            .table-scroll-top {
                display: block;
            }

            .purchase-responsive-summary {
                display: block !important;
                flex: 0 0 100% !important;
                max-width: 100% !important;
                width: 100% !important;
                margin: 8px 0 0 0 !important;
                padding: 0 8px !important;
            }

            .purchase-summary-box {
                width: 100% !important;
                min-width: 0 !important;
                justify-content: space-between !important;
                min-height: 32px !important;
                height: 32px;
                padding: 0 12px !important;
                border-radius: 5px;
                font-size: 14px;
                line-height: 32px;
            }

            .purchase-summary-box span {
                margin-left: auto !important;
                text-align: right;
            }
        }

        /* FILTER UI SAME SIZE DESIGN */
        .total-box {
            color: #1b2850;
            border: 1px solid #0d1b3e;
            border-radius: 5px;
            padding: 4px 8px;
            font-size: 14px;
            font-weight: bold;
            height: 32px;
            display: flex;
            align-items: center;
        }

        #filtered-total {
            color: #ff9f43;
            margin-left: 5px;
        }

        .purchase-summary-box {
            border-radius: 5px;
            padding: 8px 12px;
            font-size: 14px;
            font-weight: bold;
            width: auto;
            min-width: 190px;
            min-height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
        }

        .purchase-responsive-summary {
            order: 10;
            flex: 0 0 auto !important;
            max-width: none !important;
            width: auto !important;
            margin-top: 8px;
            margin-right: 8px;
        }

        .purchase-total-pending {
            color: #ff4d4f;
            border: 1px solid #ffb3b3;
            background: #fff5f5;
        }

        .purchase-total-paid {
            color: #00b050;
            border: 1px solid #9be7b0;
            background: #f4fff7;
        }

        .filter-row input.form-control-sm,
        .filter-row select.form-control-sm {
            height: 32px !important;
            border-radius: 5px;
            font-size: 14px;
        }

        .filter-row .select2-container--default .select2-selection--single {
            height: 32px !important;
            border-radius: 5px !important;
            padding: 2px 8px;
        }

        .filter-row .select2-selection__rendered {
            line-height: 28px !important;
        }

        .filter-row .select2-selection__arrow {
            height: 30px !important;
        }

        .filter-row .mb-1 {
            margin-bottom: 4px !important;
        }

        /* MOBILE HEADER */
        @media (max-width: 767px) {
            .page-header {
                display: flex !important;
                flex-direction: row !important;
                /* justify-content: center !important; */
                align-items: center !important;
                flex-wrap: nowrap !important;
                gap: 20px;
                white-space: nowrap;
            }

            .page-header .page-title {
                width: auto !important;
                margin: 0 !important;
            }

            .page-header .page-title h4 {
                font-size: 16px;
                margin: 0;
                white-space: nowrap;
            }

            .page-header .header-actions {
                display: flex !important;
                flex-wrap: nowrap !important;
                justify-content: center !important;
                align-items: center !important;
                gap: 6px;
            }

            .page-header .btn {
                padding: 5px 8px;
                font-size: 12px;
                white-space: nowrap;
            }

            .page-header .btn i,
            .page-header .btn img {
                margin-right: 3px;
            }

            .filter-row .col-6 {
                flex: 0 0 50% !important;
                max-width: 50% !important;
            }

            #filter-date,
            .datetimepicker,
            input.datetimepicker {
                width: 95% !important;
                min-width: 90% !important;
                display: block !important;
                box-sizing: border-box !important;
            }

            #filter-date+span,
            .input-group,
            .input-groupicon {
                width: 110% !important;
            }
        }

        /* Search input styling */
        .search-input {
            position: relative;
            display: flex;
            align-items: center;
        }

        .btn-searchset {
            position: absolute;
            left: 10px;
            z-index: 10;
            padding: 0;
            top: 7px !important;
        }

        .search-input input {
            padding-left: 35px !important;
            border-radius: 5px;
        }

        /* Custom Pagination Styling */
        .pagination .page-item .page-link {
            background-color: #5d6d7e;
            color: #fff;
            border: none;
            margin: 0 4px;
            padding: 6px 15px;
            border-radius: 6px;
            font-weight: bold;
        }

        .pagination .page-item:first-child .page-link,
        .pagination .page-item:last-child .page-link {
            background-color: #fff;
            color: #6c757d;
            border: 1px solid #dee2e6;
        }

        .pagination .page-item:first-child .page-link:hover,
        .pagination .page-item:last-child .page-link:hover {
            background-color: #f8f9fa;
            color: #495057;
            border-color: #dee2e6;
        }

        .pagination .page-item.active .page-link {
            background-color: #ff9f43 !important;
            color: #fff;
        }

        .pagination .page-item .page-link:hover {
            background-color: #4a5766;
            color: #fff;
        }

        .pagination .page-item.active .page-link:hover {
            background-color: #e68a35 !important;
        }

        .pagination .page-item.disabled .page-link {
            background-color: #fff !important;
            color: #dee2e6 !important;
            border: 1px solid #dee2e6 !important;
            cursor: not-allowed !important;
            pointer-events: none !important;
        }

        .dataTables_filter,
        .dataTables_length,
        .dataTables_info,
        .dataTables_paginate {
            display: none !important;
        }

        .download-loader-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.35);
            z-index: 1060;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .download-loader-overlay.d-none {
            display: none !important;
        }

        .download-loader-box {
            width: min(460px, 100%);
            background: #fff;
            border-radius: 8px;
            padding: 24px 20px;
            text-align: center;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.2);
        }

        .download-loader-box h4 {
            margin: 0 0 18px 0;
            font-size: 34px;
            color: #2c3e50;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .download-loader-box h4 {
                font-size: 28px;
            }
        }

        /* ===== PURCHASE ACTION DROPDOWN ===== */
        .purch-action-wrap {
            position: relative;
            display: inline-block;
        }

        /* Allow dropdown to escape table overflow */
        .table-responsive {
            overflow: visible !important;
        }

        .datanew,
        .datanew tbody,
        .datanew tr,
        .datanew td:last-child {
            overflow: visible !important;
        }

        .purch-dots-btn {
            width: 38px;
            height: 38px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            background: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 18px;
            color: #1b2850;
            letter-spacing: 2px;
            line-height: 1;
            transition: background 0.15s;
            padding: 0;
        }

        .purch-dots-btn:hover {
            background: #f1f3f5;
        }

        .purch-dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 4px);
            z-index: 1055;
            min-width: 180px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.14);
            padding: 6px 0;
            border: 1px solid #f0f0f0;
        }

        .purch-dropdown-menu.show {
            display: block;
        }

        .purch-dropdown-menu a,
        .purch-dropdown-menu button {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            padding: 9px 16px;
            font-size: 14px;
            color: #333;
            background: none;
            border: none;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.12s;
            box-sizing: border-box;
            white-space: nowrap;
        }

        .purch-dropdown-menu a:hover,
        .purch-dropdown-menu button:hover {
            background: #f8f9fa;
            color: #1b2850;
        }

        .purch-dropdown-menu a i,
        .purch-dropdown-menu button i {
            width: 18px;
            text-align: center;
            font-size: 15px;
            color: #555;
            flex-shrink: 0;
        }

        .purch-dropdown-menu .purch-action-delete {
            color: #dc3545;
        }

        .purch-dropdown-menu .purch-action-delete i {
            color: #dc3545;
        }

        .purch-dropdown-menu .purch-action-delete:hover {
            background: #fff5f5;
        }

        @media (max-width: 575.98px) {
            .content {
                padding: 14px 14px 74px !important;
                background: #eef3fa;
            }

            .page-wrapper {
                background: #eef3fa;
            }

            .content .page-header {
                margin: 0 0 14px !important;
                gap: 8px !important;
                justify-content: space-between !important;
            }

            .content .page-header .page-title h4 {
                color: #061226;
                font-size: 16px;
                font-weight: 700;
            }

            .content .page-header .btn-added {
                height: 31px;
                border-radius: 4px;
                padding: 6px 10px !important;
                font-size: 12px !important;
                background: #ff9f43;
                border-color: #ff9f43;
            }

            .content .page-header .btn-added img {
                width: 14px;
                height: 14px;
            }

            .content>.card {
                border: 1px solid #dfe5ec;
                border-radius: 5px;
                box-shadow: none;
                margin: 0;
                background: #fff;
            }

            .content>.card>.card-body {
                padding: 12px 14px 14px !important;
            }

            .table-top {
                margin-bottom: 10px !important;
            }

            .filter-row {
                margin: 0 !important;
                row-gap: 4px;
            }

            .filter-row>[class*="col-"] {
                padding-left: 7px !important;
                padding-right: 7px !important;
            }

            .filter-row>.col-12:first-child,
            .filter-row>.col-md-2:nth-child(2),
            .filter-row>.export-buttons-row,
            .filter-row>.purchase-responsive-summary {
                flex: 0 0 100% !important;
                max-width: 100% !important;
            }

            .search-set,
            .search-input,
            .search-input input {
                width: 100% !important;
            }

            .search-input input,
            .filter-row input.form-control-sm,
            .filter-row select.form-control-sm,
            .filter-row .select2-container--default .select2-selection--single {
                height: 29px !important;
                min-height: 29px !important;
                border: 1px solid #d3dbe4 !important;
                border-radius: 5px !important;
                background: #fff !important;
                color: #516070 !important;
                font-size: 14px !important;
            }

            .search-input input {
                height: 30px !important;
                padding-left: 34px !important;
            }

            .btn-searchset {
                top: 6px !important;
                left: 10px;
            }

            .filter-row .col-6 {
                flex: 0 0 50% !important;
                max-width: 50% !important;
            }

            .filter-row .col-md-2:nth-child(2) .mb-1 {
                height: 30px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-color: #d3dbe4 !important;
                font-size: 14px !important;
                margin-top: 4px;
            }

            .purchase-responsive-summary {
                order: 20;
                flex: 0 0 100% !important;
                max-width: 100% !important;
                width: 100% !important;
                margin: 7px 0 0 !important;
                padding-left: 7px !important;
                padding-right: 7px !important;
            }

            .purchase-summary-box {
                height: 32px !important;
                min-height: 32px !important;
                padding: 0 10px !important;
                justify-content: space-between !important;
                font-size: 14px !important;
            }

            .export-buttons-row {
                order: 18;
                margin-top: 4px !important;
            }

            .export-buttons-row .d-flex {
                gap: 14px !important;
                padding: 0 7px;
            }

            .export-buttons-row .btn {
                height: 28px;
                padding: 4px 8px !important;
                border-radius: 3px;
                font-size: 10px !important;
                font-weight: 600;
            }

            .table-responsive.mt-3 {
                margin-top: 16px !important;
                overflow-x: visible !important;
            }

            #order-table {
                table-layout: fixed;
                width: 100% !important;
                max-width: none !important;
                margin-bottom: 0;
                border-collapse: collapse;
            }

            #order-table thead th {
                background: #fbfcfe !important;
                color: #061226 !important;
                font-size: 10px !important;
                font-weight: 700 !important;
                padding: 12px 8px !important;
                border: 0 !important;
            }

            #order-table tbody td {
                color: #1b2850;
                font-size: 11px !important;
                line-height: 1.35;
                padding: 9px 8px !important;
                border-bottom: 1px solid #edf0f4 !important;
                vertical-align: middle;
            }

            #order-table th:nth-child(1),
            #order-table td:nth-child(1) {
                width: 74% !important;
            }

            #order-table th:nth-child(2),
            #order-table td:nth-child(2) {
                width: 26% !important;
                text-align: center !important;
            }

            #order-table td:nth-child(1) a {
                color: #1b2850 !important;
                display: inline-block;
                max-width: 100%;
                white-space: normal;
                word-break: break-word;
            }

            .mobile-toggle-btn-table {
                width: 29px !important;
                height: 29px !important;
                min-width: 29px;
                font-size: 17px !important;
                line-height: 1;
                margin: 0 auto;
                background: #ff9f43 !important;
            }

            .order-details-content {
                padding: 10px 8px !important;
            }

            .pagination-controls {
                display: none !important;
            }
        }

        .pu-m-head,
        .pu-card-list,
        .pu-filter-btn,
        .pu-filter-backdrop,
        .pu-filter-sheet {
            display: none;
        }

        .pu-filter-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1040;
            background: rgba(16, 24, 40, 0.45);
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s ease;
        }
        .pu-filter-sheet {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1045;
            display: flex;
            flex-direction: column;
            max-height: 85vh;
            background: #fff;
            border-radius: 16px 16px 0 0;
            box-shadow: 0 -8px 24px rgba(16, 24, 40, 0.18);
            transform: translateY(105%);
            transition: transform .25s ease;
        }
        body.pu-filter-open .pu-filter-backdrop {
            opacity: 1;
            pointer-events: auto;
        }
        body.pu-filter-open .pu-filter-sheet {
            transform: translateY(0);
        }
        body.pu-filter-open {
            overflow: hidden;
        }
        body.pu-filter-open .mobile-bottom-nav,
        body.pu-filter-open .floating-calculator-wrapper {
            display: none !important;
        }
        .pu-filter-sheet-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 18px;
            border-bottom: 1px solid #eef0f4;
            font-size: 18px;
            font-weight: 600;
            color: #1b2850;
        }
        .pu-filter-sheet-close {
            border: 0;
            background: transparent;
            color: #2f6fd8;
            font-size: 20px;
            width: 32px;
            height: 32px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .pu-filter-sheet-body {
            flex: 1 1 auto;
            overflow-y: auto;
            padding: 4px 18px;
        }
        .pu-filter-sheet-body.is-picker-open {
            overflow: visible;
        }
        .pu-filter-sheet-body .pu-extra-filter {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            flex: none !important;
            padding: 12px 0 !important;
            border-bottom: 1px solid #eef0f4;
        }
        .pu-filter-sheet-body .pu-extra-filter.d-none {
            display: none !important;
        }
        .pu-filter-sheet-body .pu-extra-filter .mb-1 {
            margin: 0 !important;
        }
        .pu-filter-sheet-body .select2-container {
            width: 100% !important;
        }
        .pu-filter-sheet-body .form-control,
        .pu-filter-sheet-body .select2-container--default .select2-selection--single {
            height: 40px !important;
            border-radius: 8px !important;
        }
        .pu-filter-sheet-body .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 40px !important;
        }
        .pu-filter-sheet-body .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px !important;
        }
        .pu-filter-sheet-body #filter-date,
        .pu-filter-sheet-body .datetimepicker {
            width: 100% !important;
            min-width: 100% !important;
            height: 40px !important;
            border-radius: 8px !important;
        }
        .pu-sheet-label {
            display: none;
        }
        .pu-filter-sheet-body .pu-sheet-label {
            display: block;
            margin: 0 0 6px;
            font-size: 14px;
            color: #344054;
            font-weight: 500;
        }
        .pu-filter-sheet-foot {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            padding: 14px 18px calc(14px + env(safe-area-inset-bottom));
            border-top: 1px solid #eef0f4;
        }
        .pu-filter-clear,
        .pu-filter-apply {
            height: 46px;
            border: 0;
            border-radius: 24px;
            font-size: 15px;
            font-weight: 600;
        }
        .pu-filter-clear {
            background: #eef0f4;
            color: #475467;
        }
        .pu-filter-apply {
            background: #e8334a;
            color: #fff;
        }

        :root[data-theme="dark"] .pu-filter-sheet {
            background: #1e293b;
            color: #f8fafc;
            box-shadow: 0 -8px 24px rgba(0, 0, 0, 0.4);
        }
        :root[data-theme="dark"] .pu-filter-sheet-head {
            border-color: #334155;
            color: #f8fafc;
        }
        :root[data-theme="dark"] .pu-filter-sheet-body .pu-extra-filter {
            border-color: #334155;
        }
        :root[data-theme="dark"] .pu-filter-sheet-body .pu-sheet-label {
            color: #cbd5e1;
        }
        :root[data-theme="dark"] .pu-filter-sheet-foot {
            border-color: #334155;
        }
        :root[data-theme="dark"] .pu-filter-clear {
            background: #334155;
            color: #f8fafc;
        }

        @media (max-width: 1024.98px), (width: 1032px) and (height: 1376px), (width: 1280px) and (height: 800px), (width: 1368px) and (height: 912px) {
            .content.pu-page {
                padding: 8px 8px 90px !important;
            }

            .pu-page > .page-header,
            .pu-page .table-responsive,
            .pu-page .filter-row > .pu-total-col,
            .pu-page .filter-row > .purchase-responsive-summary,
            .pu-page .filter-row > .export-buttons-row,
            .pu-page #filter_inputs {
                display: none !important;
            }

            .pu-m-head {
                display: block;
                margin-bottom: 8px;
                padding: 12px 10px 10px;
                background: #fff;
                border-radius: 12px;
                box-shadow: 0 1px 3px rgba(16, 24, 40, .08);
            }

            .pu-m-head-top {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
            }

            .pu-m-title-wrap {
                min-width: 0;
            }

            .pu-m-title {
                margin-left: 2px;
                color: #1b2850;
                font-size: 15px;
                font-weight: 600;
            }

            .pu-m-count {
                margin: 1px 0 0 2px;
                color: #8a92a6;
                font-size: 11.5px;
            }

            .pu-m-count:empty {
                display: none;
            }

            .pu-m-new {
                flex-shrink: 0;
                display: inline-flex;
                align-items: center;
                gap: 6px;
                height: 32px;
                padding: 0 12px;
                border-radius: 8px;
                background: #ff9f43;
                color: #fff !important;
                font-size: 12px;
                font-weight: 600;
                text-decoration: none;
            }

            .pu-m-stats {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 6px;
                margin-top: 10px;
            }

            .pu-stat {
                min-width: 0;
                padding: 8px;
                border-radius: 10px;
                background: #f5f7fb;
            }

            .pu-stat span {
                display: block;
                color: #8a92a6;
                font-size: 10.5px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: .3px;
            }

            .pu-stat strong {
                display: block;
                overflow: hidden;
                margin-top: 2px;
                color: #1b2850;
                font-size: 13px;
                font-weight: 800;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .pu-stat.is-total { background: #fff5eb; }
            .pu-stat.is-total strong { color: #e8811e; }
            .pu-stat.is-pending { background: #fdecee; }
            .pu-stat.is-pending strong { color: #e5484d; }
            .pu-stat.is-paid { background: #e7f6ec; }
            .pu-stat.is-paid strong { color: #198754; }

            .pu-m-tools {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 6px;
                margin-top: 8px;
            }

            .pu-tool {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                height: 34px;
                border: 1px solid #e5e7eb;
                border-radius: 8px;
                background: #fff;
                color: #1b2850;
                font-size: 12px;
                font-weight: 600;
            }

            .pu-tool.is-excel i { color: #198754; }
            .pu-tool.is-pdf i { color: #e5484d; }

            .pu-page > .card {
                border: 0 !important;
                background: transparent !important;
                box-shadow: none !important;
            }

            .pu-page > .card > .card-body {
                padding: 0 !important;
            }

            .pu-page .table-top {
                margin-bottom: 8px !important;
                padding: 8px 10px;
                background: #fff;
                border-radius: 12px;
                box-shadow: 0 1px 3px rgba(16, 24, 40, .08);
            }

            .pu-page .filter-row {
                --bs-gutter-x: 8px;
                row-gap: 8px !important;
                margin: 0 !important;
                width: 100% !important;
            }

            .pu-page .filter-row > [class*="col-"] {
                padding-left: 0 !important;
                padding-right: 0 !important;
            }

            .pu-page .filter-row > .pu-search-col {
                flex: 0 0 100% !important;
                max-width: 100% !important;
                gap: 8px;
                margin-bottom: 0 !important;
            }

            .pu-page .search-input {
                position: relative;
            }

            .pu-page .search-input input {
                height: 40px !important;
                min-height: 40px !important;
                padding-left: 36px !important;
                border-radius: 10px !important;
                font-size: 13px !important;
            }

            .pu-page .search-input .btn-searchset {
                position: absolute !important;
                top: 50% !important;
                left: 8px !important;
                transform: translateY(-50%);
                z-index: 2;
            }

            .pu-filter-backdrop.d-md-none {
                display: block !important;
            }

            .pu-filter-sheet.d-md-none {
                display: flex !important;
            }

            .pu-page .filter-row > .pu-extra-filter {
                display: none !important;
            }

            .pu-filter-btn {
                position: relative;
                flex: 0 0 38px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 38px;
                height: 38px;
                padding: 0;
                border: 0;
                border-radius: 50%;
                background: #f05a6a;
                color: #fff;
                font-size: 15px;
                box-shadow: 0 2px 6px rgba(240, 90, 106, .35);
            }

            .pu-filter-btn.has-active {
                background: #e8334a;
            }

            .pu-filter-count {
                position: absolute;
                top: -4px;
                right: -4px;
                min-width: 18px;
                height: 18px;
                padding: 0 5px;
                border-radius: 999px;
                background: #1b2850;
                color: #fff;
                font-size: 11px;
                line-height: 18px;
                text-align: center;
            }

            .pu-card-list {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }

            .pu-card {
                padding: 12px;
                background: #fff;
                border-radius: 12px;
                box-shadow: 0 1px 3px rgba(16, 24, 40, .08);
            }

            .pu-top {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 10px;
            }

            .pu-bill {
                min-width: 0;
                color: #1b2850 !important;
                font-size: 14px;
                font-weight: 700;
                text-decoration: none;
                word-break: break-all;
            }

            .pu-amount {
                flex-shrink: 0;
                color: #1b2850;
                font-size: 14px;
                font-weight: 800;
            }

            .pu-sub {
                overflow: hidden;
                margin-top: 3px;
                color: #8a92a6;
                font-size: 12px;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .pu-sub b {
                color: #1b2850;
                font-weight: 600;
                text-transform: capitalize;
            }

            .pu-foot {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-top: 10px;
                padding-top: 10px;
                border-top: 1px dashed #e5e7eb;
            }

            .pu-status {
                display: inline-flex;
                align-items: center;
                height: 24px;
                padding: 0 10px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 700;
                text-transform: capitalize;
                white-space: nowrap;
            }

            .pu-status.is-ok { background: #e7f6ec; color: #198754; }
            .pu-status.is-due { background: #fdecee; color: #e5484d; }

            .pu-due {
                overflow: hidden;
                min-width: 0;
                color: #e5484d;
                font-size: 11.5px;
                font-weight: 600;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .pu-acts {
                display: flex;
                align-items: center;
                gap: 6px;
                margin-left: auto;
            }

            .pu-pay {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                height: 30px;
                padding: 0 12px;
                border: 0;
                border-radius: 8px;
                background: #1b2850;
                color: #fff;
                font-size: 12px;
                font-weight: 600;
            }

            .pu-card .purchase-action-toggle {
                width: 32px;
                height: 30px;
                border-color: #e5e7eb;
                border-radius: 8px;
                background: #fff;
            }
            /* Mobile / tablet: action icon aadu → ubhu (⋮) */
            .pu-card .purchase-action-toggle i {
                transform: rotate(90deg);
            }

            .pu-empty {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 8px;
                padding: 32px 12px;
                background: #fff;
                border-radius: 12px;
                color: #8a92a6;
                font-size: 13px;
            }

            .pu-empty i {
                color: #d0d5dd;
                font-size: 28px;
            }

            .pu-page .pagination-controls:not([style*="display: none"]) {
                display: flex !important;
                gap: 8px;
                margin-top: 10px !important;
                padding: 10px !important;
                background: #fff;
                border-radius: 12px;
                box-shadow: 0 1px 3px rgba(16, 24, 40, .08);
            }

            .pu-page .pagination-controls > .d-flex {
                flex-wrap: wrap;
                justify-content: center;
                margin-bottom: 0 !important;
                font-size: 12px;
            }

            :root[data-theme="dark"] .pu-m-head,
            :root[data-theme="dark"] .pu-page .table-top,
            :root[data-theme="dark"] .pu-card,
            :root[data-theme="dark"] .pu-empty,
            :root[data-theme="dark"] .pu-page .pagination-controls {
                background: #1e293b;
            }

            :root[data-theme="dark"] .pu-tool,
            :root[data-theme="dark"] .pu-card .purchase-action-toggle {
                border-color: #334155;
                background: #0f172a;
                color: #f8fafc;
            }

            :root[data-theme="dark"] .pu-m-title,
            :root[data-theme="dark"] .pu-bill,
            :root[data-theme="dark"] .pu-amount,
            :root[data-theme="dark"] .pu-sub b {
                color: #f8fafc !important;
            }
        }
        @media screen and (min-width: 768px) and (max-width: 1024.98px),
        screen and (width: 1032px) and (height: 1376px),
        screen and (width: 1280px) and (height: 800px),
        screen and (width: 1368px) and (height: 912px) {

        .page-wrapper:has(.pu-page) {
            padding-top: 0 !important;
        }

        .content.pu-page {
            padding: 6px 12px 100px !important;
        }

        /* Bootstrap d-md-none override */
        .pu-m-head.d-md-none {
            display: block !important;
        }

        .pu-filter-btn.d-md-none {
            display: inline-flex !important;
        }

        /* Cards: 2 columns */
        .pu-card-list.d-md-none {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            align-items: start;
        }

        .pu-card-list > .pu-empty {
            grid-column: 1 / -1;
        }

        /* Tablet block no grid override: pachhu flex (phone jevu) */
        .pu-page .filter-row {
            display: flex !important;
            flex-wrap: wrap;
        }

        /* Extra filters (Month, Year, Date, Vendor) ek row ma 4 */
        .pu-page .filter-row > .pu-extra-filter {
            flex: 0 0 calc(25% - 6px) !important;
            max-width: calc(25% - 6px) !important;
        }
        /* Tablet: search bar full width */
.pu-page .filter-row > .pu-search-col {
    flex: 0 0 100% !important;
    max-width: 100% !important;
    width: 100% !important;
}

.pu-page .pu-search-col .search-set {
    flex: 1 1 auto !important;
    width: auto !important;
    min-width: 0;
    margin: 0 !important;
}

.pu-page .pu-search-col .search-input {
    width: 100% !important;
}

.pu-page .pu-search-col .search-input input {
    width: 100% !important;
}
    }
    @media screen and (width: 1032px) and (height: 1376px),
        screen and (width: 1280px) and (height: 800px) {
        .content.pu-page {
            padding-top: 64px !important;
        }
    }
    
    </style>
    @if (session('error'))
        <div class="alert alert-danger" id="error-message">
            {{ session('error') }}
        </div>

        <style>
            .fade-out {
                opacity: 1;
                transition: opacity 0.5s ease-out;
            }

            .fade-out.hidden {
                opacity: 0;
            }
        </style>

        <script>
            setTimeout(function() {
                let alert = document.getElementById('error-message');
                if (alert) {
                    alert.classList.add('hidden'); // Triggers the fade-out transition
                    // Remove the element from DOM after fadeout (optional)
                    setTimeout(function() {
                        alert.style.display = 'none';
                    }, 500); // match the CSS transition duration (0.5s)
                }
            }, 4000);
        </script>
    @endif
    <div class="content pu-page">
        <div class="pu-m-head d-md-none">
            <div class="pu-m-head-top">
                <div class="pu-m-title-wrap">
                    <div class="pu-m-title">Purchases List</div>
                    <div class="pu-m-count" id="puCount"></div>
                </div>
                @if (app('hasPermission')(3, 'add'))
                    <a href="{{ route('purchase.add') }}" class="pu-m-new"><i class="fas fa-plus"></i> New Purchase</a>
                @endif
            </div>
            @if (in_array(auth()->user()->role, ['admin', 'sub-admin']))
                <div class="pu-m-stats">
                    <div class="pu-stat is-total"><span>Total</span><strong id="puStatTotal">&#8377;0.00</strong></div>
                    <div class="pu-stat is-pending"><span>Pending</span><strong id="puStatPending">&#8377;0.00</strong></div>
                    <div class="pu-stat is-paid"><span>Paid</span><strong id="puStatPaid">&#8377;0.00</strong></div>
                </div>
            @endif
            <div class="pu-m-tools">
                <button type="button" class="pu-tool is-excel" data-pu-proxy="#exportAllChallanMobile"><i class="fas fa-file-excel"></i> Excel</button>
                <button type="button" class="pu-tool is-pdf" data-pu-proxy="#exportPdfMobile"><i class="fas fa-file-pdf"></i> PDF</button>
            </div>
        </div>

        <div class="pu-filter-backdrop d-md-none" id="puFilterBackdrop"></div>
        <div class="pu-filter-sheet d-md-none" id="puFilterSheet" role="dialog" aria-modal="true" aria-labelledby="puFilterSheetTitle">
            <div class="pu-filter-sheet-head">
                <span id="puFilterSheetTitle">Filter By</span>
                <button type="button" class="pu-filter-sheet-close" id="puFilterSheetClose" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="pu-filter-sheet-body" id="puFilterSheetBody"></div>
            <div class="pu-filter-sheet-foot">
                <button type="button" class="pu-filter-clear" id="puFilterClear">Clear</button>
                <button type="button" class="pu-filter-apply" id="puFilterApply">Apply</button>
            </div>
        </div>

        <div class="page-header d-flex justify-content-between align-items-center">
            <div class="page-title">
                <h4>Purchases List</h4>
            </div>

            <div class="header-actions d-flex align-items-center gap-2">
                @if (app('hasPermission')(3, 'add'))
                    <a href="{{ route('purchase.add') }}" class="btn btn-sm btn-added">
                        <img src="{{ env('ImagePath') . 'admin/assets/img/icons/plus.svg' }}" alt="img">
                        New Purchases
                    </a>
                @endif
                {{-- <button id="exportAllChallan" class="btn btn-sm btn-success desk-res">
                    <i class="fas fa-file-excel"></i> Excel
                </button>

                <button id="exportPdf" class="btn btn-sm btn-danger">
                    <i class="fas fa-file-pdf"></i> PDF
                </button> --}}
                <!-- Desktop Export Buttons (visible only on desktop) -->
                <div class="desktop-export-buttons d-flex gap-2">
                    <button id="exportAllChallanDesktop" class="btn btn-sm btn-success">
                        <i class="fas fa-file-excel"></i> Excel
                    </button>
                    <button id="exportPdfDesktop" class="btn btn-sm btn-danger">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                </div>
            </div>

        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-top mb-3">
                    <div class="row w-100 align-items-center filter-row">
                        <!-- Search -->
                        <div class="col-md-2 col-12 d-flex align-items-center mb-1 mb-md-0 pu-search-col">
                            <div class="search-set w-100">
                                <div class="search-path"></div>
                                <div class="search-input d-flex align-items-center">
                                    <a class="btn btn-searchset">
                                        <img src="{{ env('ImagePath') . 'admin/assets/img/icons/search-white.svg' }}"
                                            alt="img">
                                    </a>
                                    <input type="text" id="search-input" class="form-control" placeholder="Search..."
                                        style="height: 35px">
                                </div>
                            </div>
                            <button type="button" class="pu-filter-btn d-md-none" id="puFilterToggle" aria-expanded="false" aria-label="Filters" title="Filters">
                                <i class="fas fa-filter"></i>
                                <span class="pu-filter-count d-none" id="puFilterCount">0</span>
                            </button>
                        </div>

                        <!-- Month Filter -->
                        <div class="col-md-2 col-6 pu-total-col">
                            <!-- Total (only for admin/sub-admin) -->
                            {{-- @if (in_array(auth()->user()->role, ['admin', 'sub-admin']))
                                <div class="mb-1"
                                    style="color: #1b2850;border: 1px solid #0d1b3e;border-radius: 5px;padding: 4px;font-size: 14px;     font-weight: bold;">
                                    Total: <span style="color: #ff9f43" id="filtered-total">&#8377;0.00</span>
                                </div>
                            @endif --}}

                            @if (in_array(auth()->user()->role, ['admin', 'sub-admin']))
                                <div class="mb-1"
                                    style="color: #1b2850;border: 1px solid #0d1b3e;border-radius: 5px;padding: 4px;font-size: 14px;font-weight: bold;width:100%;">
                                    Total: <span style="color: #ff9f43" id="filtered-total">&#8377;0.00</span>
                                </div>
                            @endif


                        </div>

                        @if (in_array(auth()->user()->role, ['admin', 'sub-admin']))
                            <div class="col-md-2 col-12 purchase-responsive-summary">
                                <div class="mb-1 purchase-summary-box purchase-total-pending">
                                    Total Pending: <span class="ms-1" id="purchase-total-pending">&#8377;0.00</span>
                                </div>
                            </div>

                            <div class="col-md-2 col-12 purchase-responsive-summary">
                                <div class="mb-1 purchase-summary-box purchase-total-paid">
                                    Total Paid: <span class="ms-1" id="purchase-total-paid">&#8377;0.00</span>
                                </div>
                            </div>
                        @endif


                        <!-- Month Filter -->
                        <div class="col-md-2 col-6 pu-extra-filter">
                            <div class="mb-1">
                                <!-- <label for="filter-month" class="form-label">Month</label> -->
                                <select id="filter-month" class="form-control form-control-sm ">
                                    <option value="all">All Months</option>
                                    <option value="01">January</option>
                                    <option value="02">February</option>
                                    <option value="03">March</option>
                                    <option value="04">April</option>
                                    <option value="05">May</option>
                                    <option value="06">June</option>
                                    <option value="07">July</option>
                                    <option value="08">August</option>
                                    <option value="09">September</option>
                                    <option value="10">October</option>
                                    <option value="11">November</option>
                                    <option value="12">December</option>
                                </select>
                            </div>
                        </div>

                        <!-- Year Filter -->
                        <div class="col-md-2 col-6 pu-extra-filter">
                            <div class="mb-1">
                                <!-- <label for="filter-year" class="form-label">Year</label> -->
                                <select id="filter-year" class="form-control form-control-sm">
                                    <option value="all">All Year</option>
                                </select>
                            </div>
                        </div>

                        <!-- Date -->
                        <div class="col-md-2 col-6 pu-extra-filter">
                            <div class="mb-1" style="width: 100%;">
                                <!-- <div class="form-group mb-0"> -->
                                <!-- <label for="filter-date" class="form-label">Date</label> -->
                                <input type="text" id="filter-date" placeholder="Date"
                                    class="datetimepicker form-control form-control-sm w-100">
                            </div>
                        </div>
                        <div class="col-md-2 col-6 pu-extra-filter">
                            <div class="mb-1">
                                <!-- <div class="form-group mb-0"> -->
                                <!-- <label for="filter-date" class="form-label">Date</label> -->
                                <select id="filter-customer" class="form-control form-control-sm">
                                    <option value="">-- Select Vendor --</option>
                                </select>
                            </div>
                        </div>
                        <!-- Mobile Export Buttons Row (visible only on mobile) -->
                        <div class="col-12 export-buttons-row mobile-export-buttons">
                            <div class="d-flex gap-3 justify-content-between align-items-center w-100">
                                <button id="exportAllChallanMobile" class="btn btn-sm btn-success flex-grow-1">
                                    <i class="fas fa-file-excel"></i> Excel
                                </button>
                                <button id="exportPdfMobile" class="btn btn-sm btn-danger flex-grow-1">
                                    <i class="fas fa-file-pdf"></i> PDF
                                </button>
                            </div>
                        </div>

                    </div>
                </div>


                <!-- Filter Inputs Card -->
                <div class="card" id="filter_inputs">
                    <div class="card-body pb-0">
                        <div class="row">
                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="form-group">
                                    <input type="text" placeholder="Enter Name" class="form-control">
                                </div>
                            </div>
                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="form-group">
                                    <input type="text" placeholder="Enter Reference No" class="form-control">
                                </div>
                            </div>
                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="form-group">
                                    <select class="form-select">
                                        <option>Completed</option>
                                        <option>Paid</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="form-group d-flex justify-content-end">
                                    <a class="btn btn-filters ms-auto">
                                        <img src="admin/assets/img/icons/search-whites.svg" alt="img">
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Orders Table -->
                {{-- <div class="table-scroll-top"
                    style="overflow-x: auto; overflow-y: hidden; height: 20px; margin-bottom: 5px;">
                    <div style="height: 1px;"></div> <!-- Adjust width to match your table width -->
                </div> --}}

                <div class="table-responsive mt-3" style="overflow-x: auto;">
                    <table class="table datanew" id="order-table" style="max-width: 2000px;">
                        <thead>
                            <tr>
                                <th>Bill No</th>
                                <th class="text-center">Details</th>
                                <th>Date</th>
                                <th>Vendor Name</th>
                                <th>Grand Total</th>
                                <th>Payment Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- JS will populate this -->
                        </tbody>

                    </table>
                </div>
                <div class="pu-card-list d-md-none" id="puCardList"></div>

                <!-- Pagination Controls -->
                <div
                    class="pagination-controls d-flex flex-column flex-md-row justify-content-between align-items-center mt-3">
                    <div class="d-flex align-items-center mb-3 mb-md-0">
                        <span class="me-2" style="font-size: 14px; color: #555;">Show per page :</span>
                        <select id="per-page-select" class="form-select form-select-sm"
                            style="width: auto; border: 1px solid #ddd;">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="ms-3" style="font-size: 14px; color: #555;">
                            <span id="pagination-from">0</span> - <span id="pagination-to">0</span> of <span
                                id="pagination-total">0</span> items
                        </span>
                    </div>
                    <nav aria-label="Page navigation">
                        <ul class="pagination pagination-sm mb-0" id="pagination-numbers">
                            <!-- Page numbers will be populated by JS -->
                        </ul>
                    </nav>
                </div>

                <!-- Mobile Order Cards -->
                <div class="mobile-order-card mt-3" id="mobile-order-container">
                    <!-- JS will populate this -->
                </div>


            </div>
        </div>

    </div>
    <form id="makePaymentForm">
        <div class="modal fade" id="makePaymentModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-body">

                        <div class="text-end mb-3">
                            <button type="button" class="btn btn-sm btn-cancel text-white" id="viewHistoryBtn">View
                                Payment History</button>
                        </div>

                        <!-- âœ… Payment History Container -->
                        <div id="paymentHistoryBox" class="border p-2 rounded bg-white d-none mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="mb-0">Payment History</h6>

                                <!-- ðŸ‘‡ Visible Close Button -->
                                <button type="button" class="btn btn-sm btn-danger" id="closeHistoryBtn">
                                    &times; <!-- This renders an â€œÃ—â€ symbol -->
                                </button>
                            </div>

                            <ul id="paymentHistoryList" class="list-unstyled mb-0"
                                style="max-height: 200px; overflow-y: auto;">
                                <!-- Populated via JavaScript -->
                            </ul>
                        </div>



                        <div class="border p-2 rounded bg-light">
                            <strong>Total Amount:</strong> &#8377;<span id="emiTotal"></span><br>
                            <strong>Remaining Amount:</strong> &#8377;<span id="remainingAmountDisplay">0.00</span><br>
                            <strong>Return Amount:</strong> &#8377;<span id="returnAmountDisplay">0.00</span>
                        </div>

                        <!-- âœ… View Payment History Button -->



                        <br>

                        <!-- Payment Method -->
                        <div class="mb-3" id="paymentMethodDiv">
                            <label for="paymentMethodSelect" class="form-label">Select Payment Method</label>
                            <select class="form-select" id="paymentMethodSelect" name="payment_method">
                                <option value="" selected disabled>Select</option>
                                <option value="cash">Cash</option>
                                <option value="online">Online</option>
                                <option value="cash_online">Cash + Online</option>

                            </select>
                            <div class="text-danger" id="paymentMethodError"></div>
                        </div>

                        <div class="mb-3 d-none" id="cashOnlineTypeDiv">
                            <label for="cashOnlineTypeSelect" class="form-label">Select Cash + Online Type</label>
                            <select class="form-select" id="cashOnlineTypeSelect" name="cash_online_type">
                                <option value="" selected disabled>Select</option>
                                <option value="cash_online_fully">Cash + Online Fully</option>
                                <option value="cash_online_partially">Cash + Online Partially</option>
                            </select>
                            <div class="text-danger" id="cashOnlineTypeError"></div>
                        </div>

                        <!-- Fully Cash + Online -->
                        <div class="mb-3 d-none" id="fullyCashOnlineFields">
                            <label>Cash Amount</label>
                            <input type="text" id="cashOnlineFullAmount" name="fully_cash_amount"
                                class="form-control">
                            <div class="text-danger" id="cashOnlineFullAmountError"></div>
                            <label class="mt-2">Online Amount</label>
                            <input type="text" id="upiOnlineFullAmount" name="full_online_amount"
                                class="form-control" readonly>
                            <div class="text-danger" id="upiOnlineFullAmountError"></div>
                        </div>

                        <!-- Partial Cash + Online -->
                        <div class="mb-3 d-none" id="partialCashOnlineFields">
                            <label>Cash Amount</label>
                            <input type="text" id="cashOnlinePartialAmount" name="cash_amount" class="form-control">
                            <div class="text-danger" id="cashOnlinePartialAmountError"></div>
                            <label class="mt-2">Online Amount</label>
                            <input type="text" id="upiOnlinePartialAmount" name="online_amount" class="form-control">
                            <div class="text-danger" id="upiOnlinePartialAmountError"></div>
                            <label class="mt-2">Remaining Amount</label>
                            <input type="text" id="remainingCashOnlineAmount" name="remaining_amount"
                                class="form-control" readonly>
                        </div>







                        <div class="mb-3 d-none" id="onlineTypeDiv">
                            <label for="onlineTypeSelect" class="form-label">Select Online Type</label>
                            <select class="form-select" id="onlineTypeSelect" name="online_type">
                                <option value="" selected disabled>Select</option>
                                <option value="online_fully">Online Fully</option>
                                <option value="online_partially">Online Partially</option>
                            </select>
                            <div class="text-danger" id="onlineTypeError"></div>
                        </div>

                        <!-- Paid Type Dropdown (Hidden by default) -->
                        <div class="mb-3 d-none" id="paidTypeDiv">
                            <label for="paidTypeSelect" class="form-label">Paid Type</label>
                            <select class="form-select" id="paidTypeSelect" name="paid_type">
                                <option value="" selected disabled>Select</option>
                                <option value="cash_partially">Cash Partially</option>
                                <option value="cash_fully">Cash Fully</option>
                            </select>
                            <div class="text-danger" id="paidTypeError"></div>
                        </div>

                        <!-- UPI Amount Input -->
                        <div class="mb-3 d-none" id="upiAmountDiv">
                            <label for="upiAmountInput" class="form-label">Online Amount</label>
                            <input type="text" class="form-control" id="upiAmountInput" name="upi_online_amount"
                                readonly>
                            <div class="text-danger" id="upiAmountError"></div>
                        </div>



                        <!-- Partially Paid Fields -->
                        <div class="mb-3 d-none" id="partialPaidFields">
                            <label for="partialAmount" class="form-label">Enter Amount</label>
                            <input type="text" class="form-control mb-2" id="partialAmount" name="amount">
                            <div class="text-danger" id="partialAmountError"></div>

                            <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                                <div style="flex: 1;">
                                    <label for="pendingAmount" class="form-label">Pending Amount</label>
                                    <input type="text" class="form-control" id="pendingAmount"
                                        name="cash_pending_amount" readonly>
                                </div>

                            </div>
                        </div>

                        <div class="mb-3 d-none" id="bank_container">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="bank_id" class="form-label mb-0">Select Bank</label>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="openAddBankModal" style="border-color:#ff9f43; color:#ff9f43;">
                                    Add Bank
                                </button>
                            </div>
                            <select name="bank_id" id="bank_id" class="form-select">
                                <option value="">Select Bank</option>
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank->id }}">{{ $bank->bank_name }}</option>
                                @endforeach
                            </select>
                            <div class="text-danger" id="bankError"></div>
                        </div>

                        <!-- Fully Paid Fields -->
                        <div class="mb-3 d-none" id="fullyPaidFields">
                            <label class="form-label">Cash Amount</label>
                            <input type="text" class="form-control" id="cashAmount" name="cashAmount">
                            <div class="text-danger" id="cashAmountError"></div>
                        </div>

                        <!-- Cleaned Hidden Inputs (no duplicate name attributes) -->
                        <input type="hidden" id="paymentJobCardId" name="purchase_id">
                        <input type="hidden" id="remainingAmountHidden" name="remaining_amount">
                        <input type="hidden" id="paymentMethodHidden" name="payment_type">

                        <div class="mb-3">
                            <label for="paymentRemarks" class="form-label">Remarks</label>
                            <textarea class="form-control" id="paymentRemarks" name="remarks" rows="3"
                                placeholder="Enter remarks (optional)"></textarea>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-submit text-white"
                                style="background-color: #ff9f43;">Submit Payment</button>
                            <button type="button" class="btn btn-secondary btn-cancel"
                                data-bs-dismiss="modal">Cancel</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- Global Payment History Modal -->
    <div class="modal fade" id="paymentHistoryModal" tabindex="-1" aria-labelledby="paymentHistoryLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentHistoryLabel">Payment History</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">x</button>
                </div>
                <div class="modal-body">
                    <ul id="globalPaymentHistoryList" class="list-group"></ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editPaymentModal" tabindex="-1" aria-labelledby="editPaymentLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 520px;">
            <div class="modal-content">
                <div class="modal-header" style="padding: 16px 18px 14px;">
                    <h5 class="modal-title" id="editPaymentLabel">Edit Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">x</button>
                </div>
                <div class="modal-body" style="padding: 18px;">
                    <input type="hidden" id="editPaymentId">
                    <input type="hidden" id="editPaymentOrderId">
                    <input type="hidden" id="editPaymentTotalValue" value="0">
                    <input type="hidden" id="editPaymentBaseRemaining" value="0">
                    <input type="hidden" id="editPaymentOriginalAmount" value="0">
                    <div class="border rounded-2 p-3 mb-3" style="background:#f8f9fc; border-color:#d9dfeb !important;">
                        <div class="fw-semibold" style="font-size:14px; color:#1f2937;">
                            Total Amount: <span id="editPaymentTotalAmount">&#8377;0.00</span>
                        </div>
                        <div class="fw-semibold" style="font-size:14px; color:#1f2937;">
                            Remaining Amount: <span id="editPaymentRemainingAmount">&#8377;0.00</span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="editPaymentDate" class="form-label">Payment Date</label>
                        <input type="date" class="form-control" id="editPaymentDate" style="height:44px;">
                    </div>
                    <div class="mb-3">
                        <label for="editPaymentMethod" class="form-label">Select Payment Method</label>
                        <select class="form-select" id="editPaymentMethod" style="height:44px;">
                            <option value="cash">Cash</option>
                            <option value="online">Online</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="editPaymentType" class="form-label">Paid Type</label>
                        <select class="form-select" id="editPaymentType" style="height:44px;">
                            <option value="fully">Cash Fully</option>
                            <option value="partially">Cash Partially</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="editPaymentAmount" class="form-label">Enter Amount</label>
                        <input type="number" class="form-control" id="editPaymentAmount" min="0" step="0.01" style="height:44px;">
                    </div>
                    <div class="mb-3">
                        <label for="editPaymentPendingAmount" class="form-label">Pending Amount</label>
                        <input type="text" class="form-control" id="editPaymentPendingAmount" readonly
                            style="height:44px; background:#e9edf2;">
                    </div>
                    <div class="mb-3">
                        <label for="editPaymentRemarks" class="form-label">Remark</label>
                        <textarea class="form-control" id="editPaymentRemarks" rows="4" style="resize:none;"></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="justify-content:flex-start; gap:8px; padding: 0 18px 18px;">
                    <button type="button" class="btn btn-warning" id="saveEditPaymentBtn" style="min-width: 140px; height: 48px;">Update Payment</button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal" style="min-width: 120px; height: 48px;">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <div id="downloadLoaderOverlay" class="download-loader-overlay d-none" aria-live="polite" aria-busy="true">
        <div class="download-loader-box">
            <h4 id="downloadLoaderText">Generating PDF...</h4>
            <div class="spinner-border text-primary" role="status" aria-hidden="true"></div>
        </div>
    </div>

    <!-- Add Bank Modal -->
    <div class="modal fade" id="addBankModal" tabindex="-1" aria-labelledby="addBankModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="addBankForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addBankModalLabel">Add Bank</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Bank Name</label>
                                <input type="text" class="form-control" id="add_bank_name" name="bank_name">
                                <div class="text-danger small" id="addBankNameError"></div>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Account Number</label>
                                <input type="text" class="form-control" id="add_account_number" name="account_number">
                                <div class="text-danger small" id="addAccountNumberError"></div>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">IFSC Code</label>
                                <input type="text" class="form-control" id="add_ifsc_code" name="ifsc_code">
                                <div class="text-danger small" id="addIfscCodeError"></div>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Branch Name</label>
                                <input type="text" class="form-control" id="add_branch_name" name="branch_name">
                                <div class="text-danger small" id="addBranchNameError"></div>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Opening Balance</label>
                                <input type="number" class="form-control" id="add_opening_balance" name="opening_balance" min="0" step="0.01" value="0">
                                <div class="text-danger small" id="addOpeningBalanceError"></div>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" id="add_bank_status" name="status">
                                    <option value="1" selected>Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                                <div class="text-danger small" id="addBankStatusError"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-submit text-white" id="saveBankBtn" style="background-color: #ff9f43;">Save Bank</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        // Global variables
        var purchaseTable;
        let currentPage = 1;
        let lastPage = 1;
        let perPage = 10;
        let searchQuery = '';
        let isLoading = false;
        let currentRequest = null;
        let debounceTimer = null;

        function formatCurrency(amount) {
            return parseFloat(amount || 0).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function parseCurrency(value) {

            if (!value) return 0;

            // remove currency symbol and commas
            value = value.toString().replace(/[₹,\s]/g, '');

            let number = parseFloat(value);

            return isNaN(number) ? 0 : number;
        }


        // Helper function to build expandable row content
        function buildPurchaseExpandableRowContent(purchase, currencySymbol, currencyPosition) {
            const amount = formatCurrency(purchase.grand_total || 0);
            const displayAmount = currencyPosition === 'right' ?
                amount + currencySymbol : currencySymbol + amount;

            let actionBtns = '';

            // Make Payment button (orange button) - only if there's remaining amount
            if (parseFloat(purchase.remaining_amount || 0) > 0) {
                actionBtns += `<button type="button" class="btn btn-sm btn-primary me-3 make-payment-btn"
                    data-bs-toggle="modal" data-bs-target="#makePaymentModal"
                    data-id="${purchase.id}"
                    data-amount="${purchase.remaining_amount}"
                    data-method="${purchase.payment_mode || ''}"
                    data-total-amount="${purchase.grand_total || 0}"
                    data-remaining-amount="${purchase.remaining_amount}"
                    style="background-color: #ff9f43; border-color: #ff9f43; color: white;">
                    Make Payment
                </button>`;
            }

            // Edit icon button
            @if (app('hasPermission')(3, 'edit'))
                if (parseFloat(purchase.total_return || 0) === 0) {
                    actionBtns += `<a class="btn-icon-mobile btn-edit" href="/edit-purchase/${purchase.id}" title="Edit Purchase">
                        <i class="fas fa-edit"></i>
                    </a>`;
                }
            @endif

            // History icon button
            actionBtns += `<button class="btn-icon-mobile btn-history open-history" data-id="${purchase.id}" title="Payment History">
                <i class="fas fa-history"></i>
            </button>`;

            // View icon button
            @if (app('hasPermission')(3, 'view'))
                actionBtns += `<a class="btn-icon-mobile btn-view" href="/purchase-view/${purchase.id}" title="View Purchase">
                    <i class="fas fa-eye"></i>
                </a>`;
            @endif

            // Print icon button
            @if (app('hasPermission')(3, 'view'))
                actionBtns += `<a class="btn-icon-mobile btn-print" href="javascript:void(0);" onclick="window.open('/purchase/invoice/pdf/' + ${purchase.id});" title="Print Invoice">
                    <i class="fas fa-print"></i>
                </a>`;
            @endif

            // Delete icon button
            @if (app('hasPermission')(3, 'delete'))
                actionBtns += `<a class="btn-icon-mobile btn-delete delete-order" href="javascript:void(0);" data-id="${purchase.id}" title="Delete">
                    <i class="fas fa-trash"></i>
                </a>`;
            @endif

            return `
                <td colspan="6" class="order-details-content">
                    <div class="order-details-list">
                        <div class="order-detail-row-simple">
                            <span class="order-detail-label-simple">Date:</span>
                            <span class="order-detail-value-simple">${formatDate(purchase.purchase_date || purchase.invoice_date || purchase.date || purchase.created_at)}</span>
                        </div>
                        <div class="order-detail-row-simple">
                            <span class="order-detail-label-simple">Vendor Name:</span>
                            <span class="order-detail-value-simple">${purchase.vendor_name || 'N/A'}</span>
                        </div>
                        <div class="order-detail-row-simple">
                            <span class="order-detail-label-simple">Payment Status:</span>
                            <span class="order-detail-value-simple">
                                <span class="mobile-badge bg-lightgreen">${purchase.payment_status || 'N/A'}</span>
                            </span>
                        </div>
                        <div class="order-detail-row-simple">
                            <span class="order-detail-label-simple">Grand Total:</span>
                            <span class="order-detail-value-simple" style="font-weight: bold; color: #ff9f43;">${displayAmount}</span>
                        </div>
                        <div class="order-detail-row-simple">
                            <span class="order-detail-label-simple">Return Amount:</span>
                            <span class="order-detail-value-simple" style="font-weight: bold; color: #ea5455;">
                                ${currencySymbol}${formatCurrency(purchase.total_return || 0)}
                            </span>
                        </div>
                    </div>
                    <div class="mobile-action-buttons-simple">
                        ${actionBtns}
                    </div>
                </td>
            `;
        }

        // Toggle function for table rows - must be global
        window.togglePurchaseRowDetails = function(purchaseId) {
            // Find the button that was clicked
            const btn = $(`.mobile-toggle-btn-table[data-purchase-id="${purchaseId}"]`);
            if (btn.length === 0) {
                // console.error('Toggle button not found for purchase:', purchaseId);
                return;
            }

            const row = btn.closest('tr');
            let detailsRow = row.next(`tr.order-details-row[data-purchase-id="${purchaseId}"]`);
            const icon = btn.find('.toggle-icon');

            // If expandable row doesn't exist, create it
            if (detailsRow.length === 0) {
                const purchaseData = window.purchaseDataMap && window.purchaseDataMap[purchaseId];
                if (purchaseData) {
                    detailsRow = $('<tr>')
                        .addClass('order-details-row')
                        .attr('data-purchase-id', purchaseId)
                        .html(buildPurchaseExpandableRowContent(purchaseData, purchaseData.currencySymbol, purchaseData
                            .currencyPosition));
                    row.after(detailsRow);
                } else {
                    // console.error('Purchase data not found for purchase:', purchaseId);
                    return;
                }
            }

            if (detailsRow.hasClass('show')) {
                detailsRow.removeClass('show');
                btn.removeClass('minus');
                icon.text('+');
            } else {
                detailsRow.addClass('show');
                btn.addClass('minus');
                icon.text('-');
            }
        }

        // Function to add expandable rows - must be global
        window.addPurchaseExpandableRows = function(dt) {
            if (!dt) return;

            const currentWidth = $(window).width();
            const isMobileOrTablet = currentWidth <= 1024;

            if (!isMobileOrTablet) {
                // Remove expandable rows on desktop
                $('tr.order-details-row').remove();
                return;
            }

            dt.rows().every(function() {
                const row = this.node();
                const toggleBtn = $(row).find('.mobile-toggle-btn-table');
                if (toggleBtn.length > 0) {
                    const purchaseId = toggleBtn.data('purchase-id');
                    const purchaseData = window.purchaseDataMap && window.purchaseDataMap[purchaseId];
                    if (purchaseData && !$(row).next('tr.order-details-row[data-purchase-id="' + purchaseId +
                            '"]').length) {
                        const expandableRow = $('<tr>')
                            .addClass('order-details-row')
                            .attr('data-purchase-id', purchaseId)
                            .html(buildPurchaseExpandableRowContent(purchaseData, purchaseData.currencySymbol,
                                purchaseData.currencyPosition));
                        $(row).after(expandableRow);
                    }
                }
            });
        };

        // Function to calculate total for visible rows - must be global
        function calculatePurchaseFilteredTotal() {
            if (!purchaseTable) {
                purchaseTable = $.fn.DataTable.isDataTable('#order-table')
                    ? $('#order-table').DataTable()
                    : $('#order-table').DataTable({ retrieve: true });
            }

            let total = 0;

            // Find the Grand Total column index by header name
            let totalColumnIndex = -1;
            purchaseTable.columns().every(function() {
                const header = $(this.header());
                if (header.text().trim() === 'Grand Total') {
                    totalColumnIndex = this.index();
                    return false; // break
                }
            });

            // If column not found by name, use index 4 as fallback
            if (totalColumnIndex === -1) {
                totalColumnIndex = 4;
            }

            purchaseTable.rows({
                filter: 'applied'
            }).every(function() {
                const row = this.data();
                if (row[totalColumnIndex]) {
                    const amountText = row[totalColumnIndex];
                    const rawAmount = parseFloat(amountText.replace(/[^0-9.-]+/g, '')) || 0;
                    total += rawAmount;
                }
            });

            const currencySymbol = "₹";
            $('#filtered-total').text(`${currencySymbol}${formatCurrency(total.toFixed(2))}`);
            $('#puStatTotal').text($('#filtered-total').text());
        }

        function updatePurchaseSummaryBoxes(purchases, currencySymbol) {
            let totalPending = 0;
            let totalPaid = 0;

            (purchases || []).forEach(function(purchase) {
                totalPending += parseFloat(purchase.remaining_amount || 0) || 0;
                totalPaid += parseFloat(purchase.total_paid || 0) || 0;
            });

            $('#purchase-total-pending').text(`${currencySymbol}${formatCurrency(totalPending)}`);
            $('#purchase-total-paid').text(`${currencySymbol}${formatCurrency(totalPaid)}`);
            $('#puStatPending').text($('#purchase-total-pending').text());
            $('#puStatPaid').text($('#purchase-total-paid').text());
        }

        $(document).on('focus',
            '#partialAmount, #cashAmount, #cashOnlineFullAmount, #cashOnlinePartialAmount, #upiOnlinePartialAmount',
            function() {
                let val = parseCurrency($(this).val());
                $(this).val(val > 0 ? val : '');
            });

        // $(document).on('blur',
        //     '#partialAmount, #cashAmount, #cashOnlineFullAmount, #cashOnlinePartialAmount, #upiOnlinePartialAmount',
        //     function() {
        //         let val = parseCurrency($(this).val());
        //         $(this).val(formatCurrency(val));
        //     });

        $(document).ready(function() {
            // Initialize table after data is loaded
            let currentYear = new Date().getFullYear();            for (let i = 0; i < 4; i++) {
                let year = currentYear - i;
                $("#filter-year").append(`<option value="${year}">${year}</option>`);
            }

            $("#filter-month").select2({
                placeholder: "-- Select Month --",
                allowClear: true,
                width: "100%"
            });
            $("#filter-year").select2({
                placeholder: "-- Year --",
                allowClear: true,
                width: "100%"
            });
            $("#filter-customer").select2({
                placeholder: "-- Select Vendor --",
                allowClear: true,
                width: "100%"
            });

            // âœ… On dropdown change â†’ filter table
            $("#filter-customer").on("change", function() {
                let selectedCustomer = $(this).val();
                if (purchaseTable) {
                    if (selectedCustomer) {
                        purchaseTable.column(3) // column index for vendor name (after Details column)
                            .search("^" + selectedCustomer + "$", true, false) // exact match
                            .draw();
                    } else {
                        purchaseTable.column(3).search("").draw(); // clear filter
                    }
                    setTimeout(() => calculatePurchaseFilteredTotal(), 100);
                }
            });


            // Month short names
            const monthNames = {
                "01": "Jan",
                "02": "Feb",
                "03": "Mar",
                "04": "Apr",
                "05": "May",
                "06": "Jun",
                "07": "Jul",
                "08": "Aug",
                "09": "Sep",
                "10": "Oct",
                "11": "Nov",
                "12": "Dec"
            };

            // Apply month/year filter whenever dropdown changes
            $("#filter-month, #filter-year").on("change", function() {
                applyMonthYearFilter();
                $(this).trigger("change.select2");
            });

            // function applyMonthYearFilter() {
            //     const selectedMonth = $("#filter-month").val();
            //     const selectedYear = $("#filter-year").val();

            //     let regex = "";
            //     if (selectedMonth && selectedYear) {
            //         regex = `${monthNames[selectedMonth]}.*${selectedYear}`;
            //     } else if (selectedMonth) {
            //         regex = `${monthNames[selectedMonth]}`;
            //     } else if (selectedYear) {
            //         regex = `${selectedYear}`;
            //     }

            //     console.log("Applied Filter Regex:", regex);

            //     // Use the DataTable instance
            //     if (purchaseTable) {
            //         purchaseTable.column(2).search(regex, true, false).draw(); // Date column is now index 2
            //         setTimeout(() => calculatePurchaseFilteredTotal(), 100);
            //     }
            // }
            function applyMonthYearFilter() {

                const selectedMonth = $("#filter-month").val();
                const selectedYear = $("#filter-year").val();

                let regex = "";

                // If both are ALL â†’ show all
                if (selectedMonth === "all" && selectedYear === "all") {
                    regex = "";
                }

                // Only year selected
                else if (selectedMonth === "all" && selectedYear !== "all") {
                    regex = selectedYear;
                }

                // Only month selected
                else if (selectedMonth !== "all" && selectedYear === "all") {
                    regex = `${monthNames[selectedMonth]}`;
                }

                // Both specific
                else if (selectedMonth && selectedYear) {
                    regex = `${monthNames[selectedMonth]}.*${selectedYear}`;
                }

                if (purchaseTable) {
                    purchaseTable.column(2).search(regex, true, false).draw();
                    setTimeout(() => calculatePurchaseFilteredTotal(), 100);
                }
            }

            // alert("Purchase List Page Loaded");
            const authToken = localStorage.getItem("authToken");
            const selectedSubAdminId = localStorage.getItem("selectedSubAdminId");
            // console.log("Selected Sub Admin ID:", selectedSubAdminId);




            $(document).on('click', '.make-payment-btn', function() {
                let jobCardId = $(this).data('id');
                let totalAmount = $(this).data('total-amount');
                let remainingAmount = $(this).data('remaining-amount');
                let returnAmount = $(this).data('return-amount') || 0;
                let method = $(this).data('method') || '';

                // âœ… Fill modal hidden inputs + text spans
                $('#paymentJobCardId').val(jobCardId);
                $('#emiTotal').text(parseFloat(totalAmount).toFixed(2));
                $('#remainingAmountDisplay').text(parseFloat(remainingAmount).toFixed(2));
                $('#returnAmountDisplay').text(parseFloat(returnAmount).toFixed(2));
                $('#remainingAmountHidden').val(remainingAmount);
                $('#paymentMethodHidden').val(method);

                // âœ… Reset payment method dropdown to default
                $('#paymentMethodSelect').val('');

                // âœ… Hide history box initially
                $('#paymentHistoryBox').addClass('d-none');
                $('#paymentHistoryList').html('');

                // âœ… Bind View History button
                $('#viewHistoryBtn').off('click').on('click', function() {
                    $.ajax({
                        url: '/api/purchase/payment-history/' + jobCardId,
                        method: 'GET',
                        headers: {
                            "Authorization": "Bearer " + authToken
                        },
                        success: function(response) {
                            const history = response.data;

                            if (!history || history.length === 0) {
                                $('#paymentHistoryList').html(
                                    '<li>No payment history found.</li>');
                            } else {
                                let historyHtml = '';
                                history.forEach(function(payment) {
                                    historyHtml += `
                                                                            <li class="mb-2">
                                                                                <strong>Amount:</strong> &#8377;${formatCurrency(payment.payment_amount)}<br>
                                                                                <strong>Date:</strong> ${payment.payment_date}<br>
                                                                                <strong>Method:</strong> ${payment.payment_method}<br>
                                                                                <strong>Payment Type:</strong> ${payment.payment_type ? payment.payment_type : 'N/A'}<br>
                                                                                <strong>Remarks:</strong> ${payment.remarks ? payment.remarks : 'N/A'}<br>
                                                                                ${payment.payment_type === 'emi' ? `<strong>EMI Months:</strong> ${payment.emi_month || 0}<br>` : ''}
                                                                            </li>
                                                                            <hr class="my-1"/>
                                                                        `;
                                });
                                $('#paymentHistoryList').html(historyHtml);
                            }

                            $('#paymentHistoryBox').removeClass('d-none');
                        },
                        error: function() {
                            $('#paymentHistoryList').html(
                                '<li class="text-danger">Failed to load payment history.</li>'
                            );
                            $('#paymentHistoryBox').removeClass('d-none');
                        }
                    });
                });

                // âœ… Close history
                $('#closeHistoryBtn').off('click').on('click', function() {
                    $('#paymentHistoryBox').addClass('d-none');
                });
            });

            $('#paymentMethodSelect').on('change', function() {
                let method = $(this).val();

                // Hide all optional sections first
                $('#cashOnlineTypeDiv, #fullyCashOnlineFields, #partialCashOnlineFields, #onlineTypeDiv, #paidTypeDiv, #upiAmountDiv, #partialPaidFields, #fullyPaidFields, #bank_container')
                    .addClass('d-none');
                $('#bank_id').val('');

                if (method === 'cash') {
                    $('#paidTypeDiv').removeClass('d-none'); // Show paid type options

                } else if (method === 'online') {
                    $('#onlineTypeDiv').removeClass('d-none'); // Show online type dropdown
                    $('#bank_container').removeClass('d-none');

                } else if (method === 'cash_online') {
                    $('#cashOnlineTypeDiv').removeClass('d-none'); // Show Cash + Online type dropdown
                    $('#bank_container').removeClass('d-none');
                }
            });

            $('#paidTypeSelect').on('change', function() {
                let type = $(this).val();
                let remaining = parseFloat($('#remainingAmountHidden').val()) || 0;

                // Hide both sections
                $('#partialPaidFields, #fullyPaidFields').addClass('d-none');

                // Disable all inputs first
                $('#partialPaidFields input, #fullyPaidFields input').prop('disabled', true);

                if (type === 'cash_partially') {
                    // Show partial fields
                    $('#partialPaidFields').removeClass('d-none');
                    $('#partialPaidFields input').prop('disabled', false);

                    // Clear & reset values
                    $('#partialAmount').val('');
                    $('#pendingAmount').val(parseFloat(remaining).toFixed(2));

                    // Remove any full cash amount
                    $('#cashAmount').val('').prop('readonly', false).prop('disabled', true);

                    // Live calculation for pending
                    $('#partialAmount').off('input').on('input', function() {
                        let entered = parseCurrency($(this).val()) || 0;
                        let newPending = Math.max(remaining - entered, 0);
                        $('#pendingAmount').val(newPending.toFixed(2));
                    });

                } else if (type === 'cash_fully') {
                    // Show fully fields
                    $('#fullyPaidFields').removeClass('d-none');
                    $('#fullyPaidFields input').prop('disabled', false);

                    // Fill full amount & disable editing
                    $('#cashAmount').val(parseFloat(remaining).toFixed(2)).prop('readonly', true);

                    // Reset partial fields
                    $('#partialAmount, #pendingAmount').val('');
                    $('#partialPaidFields input').prop('disabled', true);
                }
            });


            // âœ… Handle Online Type (when Payment Method = Online)
            $('#onlineTypeSelect').on('change', function() {
                let type = $(this).val();
                let remaining = parseFloat($('#remainingAmountHidden').val()) || 0;

                // Hide both sections
                $('#upiAmountDiv, #partialPaidFields').addClass('d-none');
                // Disable all inputs first
                $('#upiAmountDiv input, #partialPaidFields input').prop('disabled', true);

                if (type === 'online_partially') {
                    // Show partial fields
                    $('#partialPaidFields').removeClass('d-none');
                    $('#partialPaidFields input').prop('disabled', false);

                    // Reset values
                    $('#partialAmount').val('');
                    $('#pendingAmount').val(parseFloat(remaining).toFixed(2));

                    // Clear and disable UPI field
                    $('#upiAmountInput').val('').prop('readonly', false).prop('disabled', true);

                    // Live pending update
                    $('#partialAmount').off('input').on('input', function() {
                        let entered = parseFloat($(this).val()) || 0;
                        let newPending = Math.max(remaining - entered, 0);
                        $('#pendingAmount').val(newPending.toFixed(2));
                    });

                } else if (type === 'online_fully') {
                    // Show fully online section
                    $('#upiAmountDiv').removeClass('d-none');
                    $('#upiAmountDiv input').prop('disabled', false);

                    // Fill with remaining and lock editing
                    $('#upiAmountInput').val(parseFloat(remaining)).prop('readonly', true);

                    // Reset partial section
                    $('#partialAmount, #pendingAmount').val('');
                    $('#partialPaidFields input').prop('disabled', true);
                }
            });

            // âœ… Handle Cash + Online Type
            $('#cashOnlineTypeSelect').on('change', function() {
                let type = $(this).val();
                let remaining = parseFloat($('#remainingAmountHidden').val()) || 0;

                // Hide both sections
                $('#fullyCashOnlineFields, #partialCashOnlineFields').addClass('d-none');
                // Disable all inputs first
                $('#fullyCashOnlineFields input, #partialCashOnlineFields input').prop('disabled', true);

                if (type === 'cash_online_fully') {
                    // Show fully section
                    $('#fullyCashOnlineFields').removeClass('d-none');
                    $('#fullyCashOnlineFields input').prop('disabled', false);

                    // Reset values
                    $('#cashOnlineFullAmount').val('');
                    $('#upiOnlineFullAmount').val(parseFloat(remaining).toFixed(2));

                    // Live adjustment of online amount
                    $('#cashOnlineFullAmount').off('input').on('input', function() {
                        let cash = parseCurrency($(this).val()) || 0;
                        let online = Math.max(remaining - cash, 0);
                        $('#upiOnlineFullAmount').val(formatCurrency(online));
                    });

                    // Disable partial fields
                    $('#partialCashOnlineFields input').prop('disabled', true);

                } else if (type === 'cash_online_partially') {
                    // Show partial section
                    $('#partialCashOnlineFields').removeClass('d-none');
                    $('#partialCashOnlineFields input').prop('disabled', false);

                    // Reset values
                    $('#cashOnlinePartialAmount, #upiOnlinePartialAmount').val('');
                    $('#remainingCashOnlineAmount').val(parseFloat(remaining).toFixed(2));

                    // Live update on cash input
                    $('#cashOnlinePartialAmount').off('input').on('input', function() {
                        let cash = parseCurrency($(this).val()) || 0;
                        let online = parseCurrency($('#upiOnlinePartialAmount').val()) || 0;
                        let newRemaining = Math.max(remaining - cash - online, 0);
                        $('#remainingCashOnlineAmount').val(newRemaining.toFixed(2));
                    });

                    // Live update on online input
                    $('#upiOnlinePartialAmount').off('input').on('input', function() {
                        let online = parseCurrency($(this).val()) || 0;
                        let cash = parseCurrency($('#cashOnlinePartialAmount').val()) || 0;
                        let newRemaining = Math.max(remaining - cash - online, 0);
                        $('#remainingCashOnlineAmount').val(newRemaining.toFixed(2));
                    });

                    // Disable fully fields
                    $('#fullyCashOnlineFields input').prop('disabled', true);
                }
            });

            $('#makePaymentForm').on('submit', function(e) {
                e.preventDefault();


                let isValid = true;


                // Clear all previous errors
                $('.text-danger').text('');

                // Get values
                let paymentMethod = $('#paymentMethodSelect').val();
                let paymentTypeemionly = $('#paymentType').val();
                let paidType = $('#paidTypeSelect').val();
                let onlineType = $('#onlineTypeSelect').val();
                let cashOnlineType = $('#cashOnlineTypeSelect').val();
                let pendingAmount = $('#pendingAmount').val();

                // console.log(pendingAmount);
                // console.log(onlineType);

                // return false;
                // EMI Validation



                // Payment Method validation


                if (!paymentMethod) {
                    isValid = false;
                    // console.log("Validation failed: Payment method not selected");
                    $('#paymentMethodError').text("Please select a payment method.");
                    return false;
                } else {
                    // console.log("Payment method selected:", paymentMethod);
                }


                // Cash Payment Validation
                if (paymentMethod === 'cash') {
                    // console.log("Cash payment selected");

                    if (!paidType) {
                        isValid = false;
                        // console.log("Validation failed: Paid type not selected");
                        $('#paidTypeError').text("Please select paid type.");
                        return false;
                    } else {
                        // console.log("Paid type selected:", paidType);
                    }

                    if (paidType === 'cash_partially') {
                        let partialAmount = parseCurrency($('#partialAmount').val()) || 0;
                        let remainingAmount = parseCurrency($('#remainingAmountHidden').val()) || 0;

                        // console.log("Cash partially selected, entered amount:", partialAmount, "Remaining:",
                        //     remainingAmount);

                        if (!partialAmount || isNaN(partialAmount) || partialAmount <= 0) {
                            isValid = false;
                            $('#partialAmountError').text("Enter a valid positive partial cash amount.");
                            return false;
                        }

                        if (partialAmount > remainingAmount) {
                            isValid = false;
                            $('#partialAmountError').text(
                                "Partial cash amount cannot exceed remaining amount (" + remainingAmount
                                .toFixed(2) + ")."
                            );
                            return false;
                        }

                        if (partialAmount < 0) {
                            isValid = false;
                            $('#partialAmountError').text("Amount cannot be negative.");
                            return false;
                        }

                        // console.log("Partial cash amount valid");
                    } else {
                        let cashAmount = parseCurrency($('#cashAmount').val()) || 0;
                        // console.log("Cash fully selected, amount:", cashAmount);
                        if (!cashAmount || cashAmount <= 0) {
                            isValid = false;
                            // console.log("Validation failed: Invalid full cash amount");
                            $('#cashAmountError').text("Enter a valid cash amount.");
                            return false;
                        } else {
                            // console.log("Full cash amount valid");
                        }
                    }
                }

                // Online Payment Validation
                if (paymentMethod === 'online') {
                    // console.log("Online payment selected");

                    if (!onlineType) {
                        isValid = false;
                        // console.log("Validation failed: Online type not selected");
                        $('#onlineTypeError').text("Please select online type.");
                        return false;
                    } else {
                        // console.log("Online type selected:", onlineType);
                    }

                    if (!$("#bank_id").val()) {
                        isValid = false;
                        $("#bankError").text("Please select a bank");
                        return false;
                    }

                    let onlineAmount = parseCurrency($('#partialAmount').val()) || parseCurrency($(
                        '#upiAmountInput').val()) || 0;
                    let remainingAmount = parseCurrency($('#remainingAmountHidden').val()) || 0;

                    // console.log("Online amount entered:", onlineAmount, "Remaining:", remainingAmount);

                    // âœ… Check 1: Must be a valid positive number
                    if (!onlineAmount || isNaN(onlineAmount) || onlineAmount <= 0) {
                        isValid = false;
                        if (onlineType === 'online_partially') {
                            // console.log("Validation failed: Invalid partial online amount");
                            $('#partialAmountError').text("Enter a valid positive online partial amount.");
                        } else {
                            // console.log("Validation failed: Invalid full online amount");
                            $('#upiAmountError').text("Enter a valid positive online amount.");
                        }
                        return false;
                    }

                    // âœ… Check 2: Cannot exceed remaining
                    if (onlineType === 'online_partially' && onlineAmount > remainingAmount) {
                        // console.log(onlineType);
                        isValid = false;
                        // console.log("Validation failed: Partial online amount exceeds remaining");
                        $('#partialAmountError').text(
                            "Partial online amount cannot exceed remaining amount (" + remainingAmount
                            .toFixed(2) + ")."
                        );
                        return false;
                    }

                    // âœ… Check 3: Cannot be negative
                    if (onlineAmount < 0) {
                        isValid = false;
                        // console.log("Validation failed: Negative online amount");
                        $('#partialAmountError').text("Amount cannot be negative.");
                        return false;
                    }

                    // console.log("Online amount valid");
                }


                // Cash + Online Validation
                if (paymentMethod === 'cash_online') {
                    // console.log("Cash + Online payment selected");

                    if (!cashOnlineType) {
                        isValid = false;
                        // console.log("Validation failed: Cash + Online type not selected");
                        $('#cashOnlineTypeError').text("Please select Cash + Online type.");
                        return false;
                    } else {
                        // console.log("Cash + Online type selected:", cashOnlineType);
                    }

                    if (!$("#bank_id").val()) {
                        isValid = false;
                        $("#bankError").text("Please select a bank");
                        return false;
                    }

                    if (cashOnlineType === 'cash_online_fully') {
                        let cashAmt = parseCurrency($('#cashOnlineFullAmount').val()) || 0;
                        let onlineAmt = parseCurrency($('#upiOnlineFullAmount').val()) || 0;
                        // console.log("Cash+Online fully amounts:", cashAmt, onlineAmt);

                        if (!cashAmt || cashAmt <= 0 || !onlineAmt || onlineAmt <=
                            0) {
                            isValid = false;
                            // console.log("Validation failed: Invalid fully cash + online amounts");
                            $('#cashOnlineFullAmountError').text("Enter a valid cash amount.");
                            $('#upiOnlineFullAmountError').text("Enter a valid online amount.");
                            return false;
                        } else {
                            // console.log("Fully cash + online amounts valid");
                        }
                    }


                    if (cashOnlineType === 'cash_online_partially') {
                        let cashAmt = parseCurrency($('#cashOnlinePartialAmount').val()) || 0;
                        let onlineAmt = parseCurrency($('#upiOnlinePartialAmount').val()) || 0;

                        // Clean pending amount
                        let rawPending = $('#remainingCashOnlineAmount').val() || "0";
                        rawPending = rawPending.replace(/[₹,]/g, '').trim();
                        let pendingAmt = parseCurrency(rawPending) || 0;

                        // console.log("Cash+Online partially amounts:", cashAmt, onlineAmt, "Pending:",
                        //     pendingAmt);

                        // âœ… Check for invalid or negative input
                        if ((cashAmt <= 0 && onlineAmt <= 0)) {
                            isValid = false;
                            // console.log("Validation failed: Invalid partially cash + online amounts");
                            $('#cashOnlinePartialAmountError').text("Enter at least one valid amount.");
                            $('#upiOnlinePartialAmountError').text("Enter at least one valid amount.");
                            return false;
                        }

                        if (cashAmt < 0 || onlineAmt < 0) {
                            isValid = false;
                            // console.log("Validation failed: Negative amounts are not allowed");
                            $('#cashOnlinePartialAmountError').text("Negative amount not allowed.");
                            $('#upiOnlinePartialAmountError').text("Negative amount not allowed.");
                            return false;
                        }

                        // âœ… Total should not exceed pending amount
                        let total = cashAmt + onlineAmt;
                        // console.log("Total payment:", total, "Pending amount:", pendingAmt);

                        if (total > pendingAmt) {
                            isValid = false;
                            // console.log("Validation failed: Total exceeds pending amount");
                            $('#cashOnlinePartialAmountError').text(
                                "Total payment cannot exceed pending amount (" + pendingAmt.toFixed(2) +
                                ").");
                            $('#upiOnlinePartialAmountError').text(
                                "Total payment cannot exceed pending amount (" + pendingAmt.toFixed(2) +
                                ").");
                            return false;
                        }

                        // console.log("Partially cash + online amounts valid");
                    }

                }


                // console.log('done pay');


                if (isValid) {
                    // this.submit(); // submit the form
                }
                let selectedPaymentType = $('#paymentType').val();
                $('#paymentMethodHidden').val(selectedPaymentType);

                if ($("#paymentMethodDiv").hasClass("d-none")) {
                    $("#newEmiHidden").prop("disabled", true).val("");
                }



                let formElement = $(this)[0];
                let formData = new FormData(formElement);

                let submitButton = $(this).find('button[type="submit"]');
                submitButton.prop('disabled', true).text('Processing...');
                if (paymentMethodSelect === 'emi') {
                    let emiTotal = $('#emiTotalCalculated').val();
                    formData.append('emi_paid_value', emiTotal);
                }

                if (selectedPaymentType === 'emi') {
                    let emi_val = $('#emiTotalCalculated').val();
                    formData.append('amount', emi_val);
                }

                $.ajax({
                    url: "{{ route('make-payment.purchase') }}",
                    type: "POST",
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}",
                        "Authorization": "Bearer " + authToken
                    },
                    success: function(response) {
                        $('#makePaymentModal').modal('hide');
                        submitButton.prop('disabled', false).text('Submit Payment');
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: 'Payment submitted successfully.',
                            confirmButtonText: 'OK'
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        submitButton.prop('disabled', false).text('Submit Payment');

                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors;
                            let errorMsg = '';
                            $.each(errors, function(key, value) {
                                errorMsg += value + '\n';
                            });
                            Swal.fire({
                                icon: 'error',
                                title: 'Validation Error',
                                text: errorMsg
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Something went wrong. Please try again.'
                            });
                        }
                    }
                });
            });

            // Reset Make Payment Modal when closed
            $('#makePaymentModal').on('hidden.bs.modal', function() {

                // Reset form
                $('#makePaymentForm')[0].reset();

                // Hide all dynamic sections
                $('#cashOnlineTypeDiv, #fullyCashOnlineFields, #partialCashOnlineFields, #onlineTypeDiv, #paidTypeDiv, #upiAmountDiv, #partialPaidFields, #fullyPaidFields, #bank_container')
                    .addClass('d-none');

                // Clear error messages
                $('.text-danger').text('');

                // Clear payment history
                $('#paymentHistoryBox').addClass('d-none');
                $('#paymentHistoryList').html('');

                // Clear input values
                $('#cashOnlineFullAmount, #upiOnlineFullAmount, #cashOnlinePartialAmount, #upiOnlinePartialAmount, #remainingCashOnlineAmount')
                    .val('');
                $('#partialAmount, #pendingAmount, #cashAmount, #upiAmountInput').val('');
                $('#paymentRemarks').val('');

                // Reset dropdowns
                $('#paymentMethodSelect').val('').trigger('change');
                $('#cashOnlineTypeSelect').val('');
                $('#onlineTypeSelect').val('');
                $('#paidTypeSelect').val('');
                $('#bank_id').val('');

                // Reset display values
                $('#emiTotal').text('0.00');
                $('#remainingAmountDisplay').text('0.00');
                $('#returnAmountDisplay').text('0.00');

                // Reset hidden fields
                $('#paymentJobCardId').val('');
                $('#remainingAmountHidden').val('');
                $('#paymentMethodHidden').val('');
            });

            $(function() {

                function formatDate(dateStr) {
                    if (!dateStr) return 'N/A';
                    const d = new Date(dateStr);
                    const day = String(d.getDate()).padStart(2, '0');
                    const month = String(d.getMonth() + 1).padStart(2, '0');
                    const year = d.getFullYear(); let hours = d.getHours(); const minutes = String(d.getMinutes()).padStart(2, '0'); const ampm = hours >= 12 ? 'PM' : 'AM'; hours = hours % 12; hours = hours ? hours : 12; const strTime = hours + ':' + minutes + ' ' + ampm; return `${day}/${month}/${year} ${strTime}`;
                }

                function badge(text, okClass, warnClass) {
                    const positiveStatuses = ['paid', 'completed', 'delivered', 'success'];
                    const isPositive = positiveStatuses.includes(String(text).toLowerCase());
                    const cls = isPositive ? okClass : warnClass;
                    return `<span class="badges ${cls}" style="text-transform:capitalize;">${text}</span>`;
                }

                function actionLinks(o) {


                    let buttons = '';

                    // Show "Make Payment" button only if remaining amount > 0
                    if (parseFloat(o.remaining_amount) > 0) {

                        buttons += `
                            <button type="button"
                                class="dropdown-item make-payment-btn"
                                data-bs-toggle="modal"
                                data-bs-target="#makePaymentModal"
                                data-id="${o.id}"
                                data-amount="${o.remaining_amount}"
                                data-method="${o.payment_mode || ''}"
                                data-total-amount="${o.grand_total || 0}"
                                data-remaining-amount="${o.remaining_amount}"
                                data-return-amount="${o.total_return || 0}">
                                <i class="fas fa-money-bill-wave"></i>
                                <span>Pay</span>
                            </button>
                                                                            `;
                    }
                    // console.log(o);

                    // Other actions (always visible)
                    buttons += `
                        <button type="button" class="dropdown-item open-history" data-id="${o.id}" title="Payment History">
                            <i class="fas fa-history"></i>
                            <span>History</span>
                        </button>
                        @if (app('hasPermission')(3, 'view'))
                            <a class="dropdown-item" href="/purchase-view/${o.id}">
                                <i class="fas fa-eye"></i>
                                <span>View</span>
                            </a>
                            <a class="dropdown-item" href="/print-purchase/${o.id}">
                                <i class="fas fa-file-invoice"></i>
                                <span>Invoice</span>
                            </a>
                        @endif
                    `;

                    @if (app('hasPermission')(3, 'edit'))
                        if (parseFloat(o.total_return || 0) === 0) {
                            buttons += `
                                <a class="dropdown-item" href="/edit-purchase/${o.id}">
                                    <i class="fas fa-edit"></i>
                                    <span>Edit</span>
                                </a>`;
                        }
                    @endif


                    buttons += `
                        @if (app('hasPermission')(3, 'view'))
                            <a class="dropdown-item" href="javascript:void(0);" onclick="window.open('/purchase/invoice/pdf/' + ${o.id});">
                                <i class="fas fa-print"></i>
                                <span>Print Invoice</span>
                            </a>
                        @endif

                        @if (app('hasPermission')(3, 'delete'))
                            <a class="dropdown-item text-danger confirm-text delete-order" data-id="${o.id}" href="javascript:void(0);">
                                <i class="fas fa-trash"></i>
                                <span>Delete</span>
                            </a>
                        @endif
                    `;

                    return `
                        <div class="dropdown purchase-action-wrap">
                            <button type="button" class="purchase-action-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Actions">
                                <i class="fas fa-ellipsis-h"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end purchase-action-menu">
                                ${buttons}
                            </div>
                        </div>`;
                }

                function escPurchase(value) {
                    return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch) {
                        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
                    });
                }

                function renderPurchaseMessage(text, icon) {
                    $('#puCardList').html(
                        `<div class="pu-empty"><i class="fas ${icon || 'fa-file-invoice'}"></i><span>${escPurchase(text)}</span></div>`
                    );
                }

                function renderPurchaseCards(purchases, currencySymbol, currencyPosition) {
                    if (!purchases.length) {
                        renderPurchaseMessage('No purchases found');
                        return;
                    }
                    const money = (value) => {
                        const amount = formatCurrency(value || 0);
                        return currencyPosition === 'right' ? `${amount}${currencySymbol}` : `${currencySymbol}${amount}`;
                    };
                    const html = purchases.map(function(o) {
                        const remaining = parseFloat(o.remaining_amount || 0) || 0;
                        const extraPaid = parseFloat(o.extra_paid || 0) || 0;
                        const statusText = extraPaid > 0 ? `Extra Paid ${money(extraPaid)}` : (o.payment_status || '');
                        const isOk = extraPaid <= 0 && ['paid', 'completed', 'delivered', 'success'].includes(String(o.payment_status).toLowerCase());
                        const date = formatDate(o.purchase_date || o.invoice_date || o.date || o.created_at);
                        const payBtn = remaining > 0 ? `
                            <button type="button" class="pu-pay make-payment-btn" data-bs-toggle="modal" data-bs-target="#makePaymentModal"
                                data-id="${o.id}" data-amount="${remaining}" data-method="${escPurchase(o.payment_mode || '')}"
                                data-total-amount="${o.grand_total || 0}" data-remaining-amount="${remaining}"
                                data-return-amount="${o.total_return || 0}"><i class="fas fa-money-bill-wave"></i> Pay</button>` : '';
                        return `
                            <div class="pu-card">
                                <div class="pu-top">
                                    <a class="pu-bill" href="/print-purchase/${o.id}">${escPurchase(o.bill_no || '--')}</a>
                                    <span class="pu-amount">${money(o.grand_total)}</span>
                                </div>
                                <div class="pu-sub"><b>${escPurchase(o.vendor_name || '--')}</b> &middot; ${escPurchase(date)}</div>
                                <div class="pu-foot">
                                    ${statusText ? `<span class="pu-status ${isOk ? 'is-ok' : 'is-due'}">${escPurchase(statusText)}</span>` : ''}
                                    ${remaining > 0 ? `<span class="pu-due">Due ${money(remaining)}</span>` : ''}
                                    <div class="pu-acts">${payBtn}${actionLinks(o)}</div>
                                </div>
                            </div>`;
                    }).join('');
                    $('#puCardList').html(html);
                }

                function updatePurchaseFilterCount() {
                    let n = 0;
                    ['#filter-month', '#filter-year'].forEach(function(sel) {
                        const v = $(sel).val();
                        if (v && v !== 'all') n++;
                    });
                    if ($('#filter-date').val()) n++;
                    if ($('#filter-customer').val()) n++;
                    $('#puFilterCount').text(n).toggleClass('d-none', n === 0);
                    $('#puFilterToggle').toggleClass('has-active', n > 0);
                }

                var puSheetBody = document.getElementById('puFilterSheetBody');
                var puFilterRow = document.querySelector('.pu-page .filter-row');
                var puToggle = document.getElementById('puFilterToggle');

                var puFilterLabels = {
                    'filter-month': 'Month',
                    'filter-year': 'Year',
                    'filter-date': 'Date',
                    'filter-customer': 'Vendor'
                };

                function isPhoneFilter() {
                    return window.matchMedia('(max-width: 1024.98px), (width: 1032px) and (height: 1376px), (width: 1280px) and (height: 800px), (width: 1368px) and (height: 912px)').matches;
                }

                function placeFilterFields() {
                    if (!puSheetBody || !puFilterRow) return;
                    var phone = isPhoneFilter();
                    if (phone) {
                        puFilterRow.querySelectorAll('.pu-extra-filter').forEach(function(field) {
                            if (!field.querySelector('.pu-sheet-label')) {
                                var input = field.querySelector('select, input');
                                var text = input ? puFilterLabels[input.id] : '';
                                if (text) {
                                    var label = document.createElement('label');
                                    label.className = 'pu-sheet-label';
                                    label.setAttribute('for', input.id);
                                    label.textContent = text;
                                    field.insertBefore(label, field.firstChild);
                                }
                            }
                            puSheetBody.appendChild(field);
                        });
                    } else {
                        var mobileExport = puFilterRow.querySelector('.mobile-export-buttons');
                        puSheetBody.querySelectorAll('.pu-extra-filter').forEach(function(field) {
                            if (mobileExport) {
                                puFilterRow.insertBefore(field, mobileExport);
                            } else {
                                puFilterRow.appendChild(field);
                            }
                        });
                        closeFilterSheet();
                    }
                }

                function openFilterSheet() {
                    placeFilterFields();
                    document.body.classList.add('pu-filter-open');
                    if (puToggle) puToggle.setAttribute('aria-expanded', 'true');
                }

                function closeFilterSheet() {
                    document.body.classList.remove('pu-filter-open');
                    if (puToggle) puToggle.setAttribute('aria-expanded', 'false');
                }

                $(document).on('click', '#puFilterToggle', function(e) {
                    e.preventDefault();
                    if (isPhoneFilter() && puSheetBody) {
                        openFilterSheet();
                    }
                });

                ['puFilterSheetClose', 'puFilterBackdrop'].forEach(function(id) {
                    var el = document.getElementById(id);
                    if (el) el.addEventListener('click', closeFilterSheet);
                });

                $(document).on('click', '#puFilterApply', function(e) {
                    e.preventDefault();
                    closeFilterSheet();
                    loadPurchases(1);
                });

                $(document).on('click', '#puFilterClear', function(e) {
                    e.preventDefault();
                    $('#filter-month').val('all').trigger('change.select2').trigger('change');
                    $('#filter-year').val('all').trigger('change.select2').trigger('change');
                    $('#filter-date').val('').trigger('change');
                    $('#filter-customer').val('').trigger('change.select2').trigger('change');
                    updatePurchaseFilterCount();
                    loadPurchases(1);
                });

                window.addEventListener('resize', placeFilterFields);
                placeFilterFields();

                $('#filter-date').on('dp.show', function() {
                    if (puSheetBody) puSheetBody.classList.add('is-picker-open');
                }).on('dp.hide', function() {
                    if (puSheetBody) puSheetBody.classList.remove('is-picker-open');
                });

                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && document.body.classList.contains('pu-filter-open')) {
                        closeFilterSheet();
                    }
                });

                $(document).on('change dp.change', '#filter-month, #filter-year, #filter-date, #filter-customer', updatePurchaseFilterCount);

                $(document).on('click', '[data-pu-proxy]', function() {
                    $($(this).data('pu-proxy')).trigger('click');
                });

                // function loadPurchases() {
                //     const rawDate = $('#filter-date').val();
                //     const [day, month, year] = rawDate ? rawDate.split('-') : [null, null, null];
                //     const formattedDate = rawDate ? `${year}-${month}-${day}` : '';

                //     const filters = {
                //         date: formattedDate,
                //         selectedSubAdminId: selectedSubAdminId || null,
                //         vendor_name: $('#filter_inputs input[placeholder="Enter Name"]').val().trim(),
                //         reference_no: $('#filter_inputs input[placeholder="Enter Reference No"]').val()
                //             .trim(),
                //         status: $('#filter_inputs select').val()
                //     };

                //     $.ajax({
                //         url: "/api/purchase_list",
                //         type: "GET",
                //         dataType: "json",
                //         data: filters,
                //         headers: {
                //             "Authorization": "Bearer " + authToken
                //         },
                //         success: res => {
                //             const rows = [];

                //             if (res.success && Array.isArray(res.data)) {
                //                 const currencySymbol = res.currency_symbol || '&#8377;';
                //                 const currencyPosition = res.currency_position || 'left';

                //                 // Store purchase data for expandable rows
                //                 if (!window.purchaseDataMap) {
                //                     window.purchaseDataMap = {};
                //                 }

                //                 res.data.forEach(o => {
                //                     const amount = formatCurrency(o.grand_total || 0);
                //                     const formattedAmount = currencyPosition ===
                //                         'right' ?
                //                         `${amount}${currencySymbol}` :
                //                         `${currencySymbol}${amount}`;

                //                     // Store purchase data for expandable row
                //                     const purchaseData = {
                //                         ...o,
                //                         invoice_date: formatDate(o.invoice_date || o
                //                             .date || o.created_at),
                //                         displayAmount: formattedAmount,
                //                         currencySymbol: currencySymbol,
                //                         currencyPosition: currencyPosition
                //                     };
                //                     window.purchaseDataMap[o.id] = purchaseData;

                //                     rows.push([
                //                         `<a href="/purchase-view/${o.id}" style="text-decoration: none;">${o.invoice_number || ''}</a>`,
                //                         `<button class="mobile-toggle-btn-table" onclick="togglePurchaseRowDetails('${o.id}')" data-purchase-id="${o.id}">
            //                             <span class="toggle-icon">+</span>
            //                         </button>`,
                //                         formatDate(o.purchase_date || o.invoice_date || o.date || o
                //                             .created_at),
                //                         `<span style="text-transform:capitalize;">${o.vendor_name || ''}</span>`,
                //                         formattedAmount,
                //                         badge((o.purchase_status || o.status ||
                //                                 ''), 'bg-lightgreen',
                //                             'bg-lightred'),
                //                         (parseFloat(o.extra_paid || 0) > 0) ?
                //                         `<span class="badges bg-lightred" style="text-transform:capitalize;">Extra Paid: ${currencySymbol}${formatCurrency(o.extra_paid)}</span>` :
                //                         badge(o.payment_status, 'bg-lightgreen',
                //                             'bg-lightred'),
                //                         parseFloat(o.total_return || 0) > 0 ?
                //                         `<span class="status-badge status-pending">Returned</span>` :
                //                         `<span class="status-badge status-completed">No return</span>`,
                //                         actionLinks(o)
                //                     ]);
                //                 });

                //                 const $tbl = $('#order-table');

                //                 function updateTotal(dt) {
                //                     setTimeout(() => calculatePurchaseFilteredTotal(), 100);
                //                 }

                //                 if ($.fn.DataTable.isDataTable($tbl)) {
                //                     const dt = $tbl.DataTable();
                //                     dt.clear().rows.add(rows).draw();
                //                     dt.off('draw').on('draw', () => {
                //                         updateTotal(dt);
                //                         if (window.addPurchaseExpandableRows) {
                //                             window.addPurchaseExpandableRows(dt);
                //                         }
                //                     });
                //                     updateTotal(dt);
                //                     setTimeout(() => {
                //                         if (window.addPurchaseExpandableRows) {
                //                             window.addPurchaseExpandableRows(dt);
                //                         }
                //                     }, 100);
                //                 } else {
                //                     const dt = $tbl.DataTable({
                //                         data: rows,
                //                         responsive: true,
                //                         autoWidth: false,
                //                         pageLength: 10,
                //                         ordering: true,
                //                         searching: true,
                //                         language: {
                //                             searchPlaceholder: "Search purchases...",
                //                             search: ""
                //                         }
                //                     });
                //                     dt.on('draw', () => {
                //                         updateTotal(dt);
                //                         if (window.addPurchaseExpandableRows) {
                //                             window.addPurchaseExpandableRows(dt);
                //                         }
                //                     });
                //                     updateTotal(dt);
                //                     setTimeout(() => {
                //                         if (window.addPurchaseExpandableRows) {
                //                             window.addPurchaseExpandableRows(dt);
                //                         }
                //                     }, 100);
                //                 }

                //                 // Update global purchaseTable reference
                //                 purchaseTable = $tbl.DataTable();

                //                 // Populate customer dropdown after first draw
                //                 purchaseTable.one('draw', function() {
                //                     let customers = new Set();
                //                     purchaseTable.column(3, {
                //                         search: 'applied'
                //                     }).data().each(function(d) {
                //                         let name = $('<div>').html(d).text()
                //                             .trim();
                //                         customers.add(name);
                //                     });

                //                     let $filter = $("#filter-customer");
                //                     $filter.empty().append(
                //                         '<option value="">-- Select Vendor --</option>'
                //                     );
                //                     customers.forEach(function(name) {
                //                         $filter.append('<option value="' +
                //                             name + '">' + name + '</option>'
                //                         );
                //                     });
                //                     $filter.trigger('change');
                //                 });

                //                 // Scroll sync
                //                 //    const topScroll = document.querySelector('.table-scroll-top');
                //                 //    const tableResponsive = document.querySelector(
                //                 //       '.table-responsive');
                //                 //    const table = document.getElementById('order-table');
                //                 //     topScroll.querySelector('div').style.width = table.scrollWidth +
                //                 //       'px';
                //                 //
                //                 //  topScroll.onscroll = () => {
                //                 //       tableResponsive.scrollLeft = topScroll.scrollLeft;
                //                 //    };
                //                 //    tableResponsive.onscroll = () => {
                //                 //      topScroll.scrollLeft = tableResponsive.scrollLeft;
                //                 //  };
                //             }
                //         },
                //         error: xhr => console.error('purchase_list error:', xhr.responseText)
                //     });
                // }// Pagination state
                // let currentPage = 1;
                // let lastPage = 1;
                // let perPage = 10;
                // let searchQuery = '';

                function loadPurchases(page = 1) {
                    // âœ… Prevent concurrent requests
                    if (isLoading) {
                        if (currentRequest) {
                            currentRequest.abort();
                        }
                    }

                    isLoading = true;
                    renderPurchaseMessage('Loading purchases...', 'fa-spinner fa-spin');

                    const rawDate = $('#filter-date').val();
                    let formattedDate = '';
                    if (rawDate) {
                        const parts = rawDate.split(/[-\/]/);
                        if (parts.length === 3) {
                            if (parts[0].length <= 2 && parts[2].length === 4) {
                                // dd-mm-yyyy â†’ yyyy-mm-dd
                                formattedDate =
                                    `${parts[2]}-${parts[1].padStart(2,'0')}-${parts[0].padStart(2,'0')}`;
                            } else {
                                formattedDate = rawDate;
                            }
                        }
                    }
                    const selectedMonth = $('#filter-month').val();
                    const selectedYear = $('#filter-year').val();

                    const filters = {
                        page: page,
                        per_page: perPage,
                        date: formattedDate,
                        month: (selectedMonth && selectedMonth !== 'all') ? selectedMonth : '',
                        year: (selectedYear && selectedYear !== 'all') ? selectedYear : '',
                        selectedSubAdminId: selectedSubAdminId || null,
                        search: searchQuery || ''
                    };

                    currentRequest = $.ajax({
                        url: "/api/purchase_list",
                        type: "GET",
                        dataType: "json",
                        data: filters,
                        headers: {
                            "Authorization": "Bearer " + authToken
                        },
                        success: function(res) {
                            isLoading = false;
                            currentRequest = null;

                            const rows = [];

                            if (res.success && Array.isArray(res.data)) {
                                const currencySymbol = res.currency_symbol || '₹';
                                const currencyPosition = res.currency_position || 'left';
                                const pagination = res.pagination;

                                updatePurchaseSummaryBoxes(res.data, currencySymbol);
                                renderPurchaseCards(res.data, currencySymbol, currencyPosition);

                                if (pagination) {
                                    currentPage = pagination.current_page;
                                    lastPage = pagination.last_page;
                                    updatePaginationUI(pagination);
                                }

                                if (!window.purchaseDataMap) {
                                    window.purchaseDataMap = {};
                                }

                                res.data.forEach(function(o) {
                                    const amount = formatCurrency(o.grand_total || 0);
                                    const formattedAmount = currencyPosition ===
                                        'right' ?
                                        `${amount}${currencySymbol}` :
                                        `${currencySymbol}${amount}`;

                                    const purchaseData = {
                                        ...o,
                                        invoice_date: formatDate(o.purchase_date || o.invoice_date || o.date || o.created_at),
                                        displayAmount: formattedAmount,
                                        currencySymbol: currencySymbol,
                                        currencyPosition: currencyPosition
                                    };
                                    window.purchaseDataMap[o.id] = purchaseData;

                                    rows.push([
                                        `<div class="bill-vendor-info">
                                            <a href="/print-purchase/${o.id}">${o.bill_no || ''}</a>
                                            <div class="vendor-name-mobile">${o.vendor_name || ''}</div>
                                        </div>`,
                                        `<button class="mobile-toggle-btn-table" onclick="togglePurchaseRowDetails('${o.id}')" data-purchase-id="${o.id}">
                            <span class="toggle-icon">+</span>
                        </button>`,
                                        formatDate(o.purchase_date || o.invoice_date || o.date || o
                                            .created_at),
                                        `<span style="text-transform:capitalize;">${o.vendor_name || ''}</span>`,
                                        formattedAmount,
                                        (parseFloat(o.extra_paid || 0) > 0) ?
                                        `<span class="badges bg-lightred" style="text-transform:capitalize;">Extra Paid: ${currencySymbol}${formatCurrency(o.extra_paid)}</span>` :
                                        badge(o.payment_status, 'bg-lightgreen',
                                            'bg-lightred'),
                                        actionLinks(o)
                                    ]);
                                });

                                const $tbl = $('#order-table');

                                purchaseTable = $tbl.DataTable({
                                    destroy: true,
                                    data: rows,
                                    responsive: true,
                                    autoWidth: false,
                                    paging: false,
                                    ordering: true,
                                    searching: false,
                                    info: false,
                                    language: {
                                        searchPlaceholder: "Search purchases...",
                                        search: ""
                                    }
                                });
                                purchaseTable.on('draw', function() {
                                    setTimeout(function() {
                                        calculatePurchaseFilteredTotal();
                                    }, 100);
                                    if (window.addPurchaseExpandableRows) {
                                        window.addPurchaseExpandableRows(purchaseTable);
                                    }
                                });
                                setTimeout(function() {
                                    calculatePurchaseFilteredTotal();
                                }, 100);

                                // Populate vendor dropdown from current page results
                                let $filter = $("#filter-customer");
                                let currentVal = $filter.val();
                                $filter.empty().append(
                                    '<option value="">-- Select Vendor --</option>');
                                let vendors = new Set();
                                res.data.forEach(function(o) {
                                    if (o.vendor_name) vendors.add(o.vendor_name);
                                });
                                vendors.forEach(function(name) {
                                    $filter.append('<option value="' + name + '">' +
                                        name + '</option>');
                                });
                                if (currentVal) $filter.val(currentVal);
                                $filter.trigger('change.select2');
                                updatePurchaseFilterCount();
                            } else {
                                renderPurchaseMessage('No purchases found');
                            }
                        },
                        error: function(xhr) {
                            isLoading = false;
                            currentRequest = null;
                            if (xhr.statusText !== 'abort') {
                                console.error('purchase_list error:', xhr.responseText);
                                renderPurchaseMessage('Unable to load purchases.', 'fa-exclamation-circle');
                            }
                        }
                    });
                }

                // ============================================================
                // 3. REPLACE updatePaginationUI function:
                // ============================================================
                function updatePaginationUI(pagination) {
                    let from = (pagination.current_page - 1) * pagination.per_page + 1;
                    let to = pagination.current_page * pagination.per_page;
                    if (to > pagination.total) to = pagination.total;
                    if (pagination.total === 0) from = 0;

                    $('#pagination-from').text(from);
                    $('#pagination-to').text(to);
                    $('#pagination-total').text(pagination.total);
                    $('#puCount').text(pagination.total ? pagination.total + (Number(pagination.total) === 1 ? ' purchase' : ' purchases') : '');

                    let paginationHtml = '';

                    paginationHtml += `
                        <li class="page-item ${pagination.current_page === 1 ? 'disabled' : ''}">
                            <a class="page-link purchase-page-link" href="javascript:void(0);" data-page="${pagination.current_page - 1}">Previous</a>
                        </li>
                    `;

                    const visiblePageCount = 2;
                    let startPage = Math.floor((pagination.current_page - 1) / visiblePageCount) * visiblePageCount + 1;
                    let endPage = Math.min(pagination.last_page, startPage + visiblePageCount - 1);

                    if (startPage > 1) {
                        paginationHtml += `
                            <li class="page-item">
                                <a class="page-link purchase-page-link" href="javascript:void(0);" data-page="${startPage - 1}" data-action="prev-group">..</a>
                            </li>
                        `;
                    }

                    for (let i = startPage; i <= endPage; i++) {
                        paginationHtml += `
                            <li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                                <a class="page-link purchase-page-link" href="javascript:void(0);" data-page="${i}">${i}</a>
                            </li>
                        `;
                    }

                    if (endPage < pagination.last_page) {
                        paginationHtml += `
                            <li class="page-item">
                                <a class="page-link purchase-page-link" href="javascript:void(0);" data-page="${endPage + 1}" data-action="next-group">..</a>
                            </li>
                        `;
                    }

                    paginationHtml += `
                        <li class="page-item ${pagination.current_page === pagination.last_page || pagination.last_page === 0 ? 'disabled' : ''}">
                            <a class="page-link purchase-page-link" href="javascript:void(0);" data-page="${pagination.current_page + 1}">Next</a>
                        </li>
                    `;

                    $('#pagination-numbers').html(paginationHtml);
                    $('.pagination-controls').toggle(pagination.total > 0);
                }

                // ============================================================
                // 4. REPLACE all event bindings (put these ONCE inside $(document).ready):
                // ============================================================

                // âœ… Pagination click - single binding with .off() first
                $(document).off('click', '.purchase-page-link')
                    .on('click', '.purchase-page-link', function(e) {
                        e.preventDefault();
                        let page = $(this).data('page');
                        let action = $(this).data('action');

                        if (action === 'next-group') {
                            if (page && page <= lastPage) {
                                loadPurchases(page);
                            }
                            return;
                        }

                        if (action === 'prev-group') {
                            let prevStartPage = Math.max(1, page - 2);
                            if (prevStartPage >= 1 && prevStartPage <= lastPage) {
                                loadPurchases(prevStartPage);
                            }
                            return;
                        }

                        page = parseInt(page);
                        if (page && page !== currentPage && page >= 1 && page <= lastPage) {
                            loadPurchases(page);
                        }
                    });

                // âœ… Per-page selector
                $('#per-page-select').off('change').on('change', function() {
                    perPage = parseInt($(this).val());
                    loadPurchases(1);
                });

                // âœ… Search input with debounce (500ms) - ONLY fire after user stops typing
                $('#search-input').off('keyup input').on('keyup input', function() {
                    clearTimeout(debounceTimer);
                    const val = $(this).val();
                    debounceTimer = setTimeout(function() {
                        if (val !== searchQuery) {
                            searchQuery = val;
                            loadPurchases(1);
                        }
                    }, 500); // âœ… Wait 500ms after user stops typing
                });

                // âœ… Month/Year filter - single binding
                $('#filter-month, #filter-year').off('change.purchase').on('change.purchase', function() {
                    // Clear date filter when month/year is used
                    loadPurchases(1);
                });

                // âœ… Date filter - use change event, not dp.change (to avoid double firing)
                $('#filter-date').off('change.purchase').on('change.purchase', function() {
                    // Clear month/year when date is used
                    loadPurchases(1);
                });

                // âœ… Vendor/Customer filter
                $('#filter-customer').off('change.purchase').on('change.purchase', function() {
                    loadPurchases(1);
                });

                // âœ… Filter button
                $('.btn-filters').off('click.purchase').on('click.purchase', function(e) {
                    e.preventDefault();
                    loadPurchases(1);
                });

                // âœ… Initial load - called ONCE
                loadPurchases(1);


                $('#filter-date').off('change.purchase dp.change').on('change.purchase dp.change',
                    function() {
                        clearTimeout(debounceTimer);
                        debounceTimer = setTimeout(function() {
                            loadPurchases(1);
                        }, 300);
                    });
            });


            // Handle Add Bank Modal
            const addBankModalElement = document.getElementById('addBankModal');
            const addBankModal = addBankModalElement ? new bootstrap.Modal(addBankModalElement) : null;

            function resetAddBankForm() {
                $('#addBankForm')[0].reset();
                $('#add_opening_balance').val('0');
                $('#add_bank_status').val('1');
                $('#addBankForm .text-danger').text('');
            }

            function upsertBankOption(bank) {
                if (!bank || !bank.id) return;
                const bankId = String(bank.id);
                const bankName = bank.bank_name || 'Unnamed Bank';
                const existingOption = $('#bank_id option[value="' + bankId + '"]');
                if (existingOption.length) {
                    existingOption.text(bankName);
                } else {
                    $('#bank_id').append(new Option(bankName, bankId));
                }
                $('#bank_id').val(bankId).trigger('change');
            }

            $('#openAddBankModal').on('click', function() {
                resetAddBankForm();
                if (addBankModal) addBankModal.show();
            });

            $('#addBankModal').on('hidden.bs.modal', function() {
                if ($('#makePaymentModal').hasClass('show')) {
                    $('body').addClass('modal-open');
                }
            });

            $('#addBankForm').on('submit', function(e) {
                e.preventDefault();
                $('#addBankForm .text-danger').text('');

                const formData = new FormData(this);
                const selectedSubAdminId = localStorage.getItem('selectedSubAdminId');
                if (selectedSubAdminId) formData.append('selectedSubAdminId', selectedSubAdminId);

                const saveButton = $('#saveBankBtn');
                saveButton.prop('disabled', true).text('Saving...');

                $.ajax({
                    url: '/api/banks',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}",
                        "Authorization": "Bearer " + authToken
                    },
                    success: function(response) {
                        upsertBankOption(response.data || null);
                        if (addBankModal) addBankModal.hide();
                        Swal.fire({ icon: 'success', title: 'Success', text: response.message || 'Bank added successfully.', confirmButtonText: 'OK' });
                    },
                    error: function(xhr) {
                        const errors = xhr.responseJSON?.errors || {};
                        $('#addBankNameError').text(errors.bank_name ? errors.bank_name[0] : '');
                        $('#addAccountNumberError').text(errors.account_number ? errors.account_number[0] : '');
                        $('#addIfscCodeError').text(errors.ifsc_code ? errors.ifsc_code[0] : '');
                        $('#addBranchNameError').text(errors.branch_name ? errors.branch_name[0] : '');
                        $('#addOpeningBalanceError').text(errors.opening_balance ? errors.opening_balance[0] : '');
                        $('#addBankStatusError').text(errors.status ? errors.status[0] : '');
                        if (!Object.keys(errors).length) {
                            Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Failed to add bank.', confirmButtonText: 'OK' });
                        }
                    },
                    complete: function() {
                        saveButton.prop('disabled', false).text('Save Bank');
                    }
                });
            });

            // Handle delete action
            $(document).on("click", ".delete-order", function() {
                let orderId = $(this).data("id");

                Swal.fire({
                    title: "Are you sure?",
                    text: "You won't be able to revert this!",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#ff9f43", // Orange confirm button
                    cancelButtonColor: "#6c757d",
                    confirmButtonText: "Yes, delete it!"
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "/api/purchase_delete",
                            type: "POST",
                            data: {
                                id: orderId,
                                _token: "{{ csrf_token() }}"
                            },
                            headers: {
                                "Authorization": "Bearer " + authToken,
                            },
                            success: function(response) {
                                if (response.success) {
                                    Swal.fire({
                                        title: "Deleted!",
                                        text: response.message,
                                        icon: "success",
                                        confirmButtonColor: "#ff9f43"
                                    }).then(() => {
                                        location
                                            .reload(); // âœ… Reload page after user clicks OK
                                    });
                                } else {
                                    // âŒ Show backend error if success = false
                                    Swal.fire({
                                        title: "Error!",
                                        text: response.message,
                                        icon: "error",
                                        confirmButtonColor: "#ff9f43"
                                    });
                                }
                            },
                            error: function(xhr) {
                                // Try to show backend message from response JSON
                                let errorMessage = "Something went wrong. Try again.";
                                if (xhr.responseJSON && xhr.responseJSON.message) {
                                    errorMessage = xhr.responseJSON.message;
                                }

                                Swal.fire({
                                    title: "Error!",
                                    text: errorMessage,
                                    icon: "error",
                                    confirmButtonColor: "#ff9f43"
                                });

                                // console.error(xhr.responseText); // For debugging
                            }
                        });
                    }
                });
            });

            // Global history modal open
            $(document).on('click', '.open-history', function() {
                const jobCardId = $(this).data('id');
                $('#globalPaymentHistoryList').html('<li class="list-group-item">Loading...</li>');
                $.ajax({
                    url: '/api/purchase/payment-history/' + jobCardId,
                    method: 'GET',
                    headers: {
                        "Authorization": "Bearer " + authToken
                    },
                    success: function(response) {

                        const history = response.data || [];
                        const summary = response.summary || {};
                        let html = '';

                        if (history.length === 0) {
                            html = `<li class="list-group-item">No payment history found.</li>`;
                        } else {
                            html = history.map(p => `
            <li class="list-group-item">
                <div class="d-flex justify-content-between gap-3 align-items-start">
                    <div class="flex-grow-1">
                        <div class="fw-semibold">${p.payment_date || p.created_at}</div>
                        <div class="small text-muted">Method: ${p.payment_method || '-'} | Type: ${p.payment_type || '-'}</div>
                        <div class="small">Remarks: ${p.remarks ? p.remarks : 'N/A'}</div>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0 align-items-start">
                        <button type="button" class="btn btn-sm btn-outline-warning edit-payment-btn" data-payment-id="${p.id}" data-order-id="${p.order_id || ''}" title="Edit Payment">
                            <i class="fas fa-pen"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger delete-payment-btn" data-payment-id="${p.id}" data-order-id="${p.order_id || ''}" title="Delete Payment">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-2 fw-semibold fs-5">
                    &#8377;${formatCurrency(p.payment_amount)}${p.payment_method ? ` (${p.payment_method})` : ''}
                </div>
            </li>
        `).join('');
                        }

                        // Summary section (same as sales)
                        html += `
        <li class="list-group-item mt-2 bg-light">
            <strong>Purchase Total:</strong>
            &#8377;${formatCurrency(summary.order_total)}
        </li>

        <li class="list-group-item bg-light">
            <strong>Total Paid:</strong>
            &#8377;${formatCurrency(summary.total_paid)}
        </li>

        <li class="list-group-item bg-light">
            <strong>Total Return:</strong>
            &#8377;${formatCurrency(summary.total_return)}
        </li>
    `;

                        if (parseFloat(summary.extra_paid) > 0) {
                            html += `
            <li class="list-group-item bg-warning">
                <strong>Extra Paid:</strong>
                &#8377;${formatCurrency(summary.extra_paid)}
                <span class="text-danger">(Advance / Refund)</span>
            </li>
        `;
                        } else {
                            html += `
            <li class="list-group-item bg-light">
                <strong>Remaining:</strong>
                &#8377;${formatCurrency(summary.remaining)}
            </li>
        `;
                        }

                        $('#globalPaymentHistoryList').html(html);

                        new bootstrap.Modal(
                            document.getElementById('paymentHistoryModal')
                        ).show();
                    },
                    error: function() {
                        $('#globalPaymentHistoryList').html(
                            '<li class="list-group-item text-danger">Failed to load payment history.</li>'
                        );
                        const modal = new bootstrap.Modal(document.getElementById(
                            'paymentHistoryModal'));
                        modal.show();
                    }
                });
            });

            $(document).on('click', '.open-history', function() {
                setTimeout(function() {
                    const $list = $('#globalPaymentHistoryList');
                    $list.find('li.list-group-item').each(function() {
                        const $item = $(this);
                        if ($item.find('.edit-payment-btn, .delete-payment-btn').length) {
                            return;
                        }

                        const dateText = $.trim($item.find('span').first().clone().children().remove().end().text()) || '';
                        const remarkText = $.trim($item.find('small.text-muted').text().replace(/^Remarks:\s*/i, '')) || 'N/A';
                        const amountText = $.trim($item.find('span').last().text()) || '';
                        const paymentMethod = amountText.match(/\((.*?)\)/);
                        const amountOnly = amountText.replace(/\s*\(.*?\)\s*$/, '').trim();
                        const paymentId = $item.data('payment-id') || '';
                        const orderId = $item.data('order-id') || '';

                        if (!dateText || !amountOnly) {
                            return;
                        }

                        $item.removeClass('d-flex justify-content-between align-items-center').html(`
                            <div class="d-flex justify-content-between gap-3 align-items-start">
                                <div class="flex-grow-1">
                                    <div class="fw-semibold">${dateText}</div>
                                    <div class="small text-muted">Method: ${paymentMethod ? paymentMethod[1] : '-'} | Type: -</div>
                                    <div class="small">Remarks: ${remarkText}</div>
                                </div>
                                <div class="d-flex gap-2 flex-shrink-0 align-items-start">
                                    <button type="button" class="btn btn-sm btn-outline-warning edit-payment-btn" data-payment-id="${paymentId}" data-order-id="${orderId}" title="Edit Payment">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger delete-payment-btn" data-payment-id="${paymentId}" data-order-id="${orderId}" title="Delete Payment">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mt-2 fw-semibold fs-5">${amountOnly}</div>
                        `);
                    });
                }, 150);
            });

            $(document).on('click', '.delete-payment-btn', function(event) {
                event.preventDefault();
                event.stopImmediatePropagation();

                const paymentId = $(this).data('payment-id');
                const orderId = $(this).data('order-id');
                const authToken = localStorage.getItem("authToken");

                Swal.fire({
                    title: 'Delete this payment?',
                    text: 'This will soft delete the payment and recalculate the purchase balance.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Delete',
                    confirmButtonColor: '#ff9f43',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: '/api/payment-store/' + paymentId + '/delete',
                        method: 'POST',
                        headers: {
                            "Authorization": "Bearer " + authToken,
                            "X-CSRF-TOKEN": "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            if (response.status) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Deleted!',
                                    text: response.message || 'Payment deleted successfully.',
                                    confirmButtonColor: '#ff9f43'
                                }).then(() => {
                                    window.location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: response.message || 'Unable to delete payment.',
                                    confirmButtonColor: '#ff9f43'
                                });
                            }
                        },
                        error: function(xhr) {
                            const message = xhr.responseJSON?.message || 'Unable to delete payment.';
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: message,
                                confirmButtonColor: '#ff9f43'
                            });
                        }
                    });
                });
            });

            $(document).on('click', '.edit-payment-btn', function(event) {
                event.preventDefault();
                event.stopImmediatePropagation();

                const paymentId = $(this).data('payment-id');
                const authToken = localStorage.getItem("authToken");

                $.ajax({
                    url: '/api/payment-store/' + paymentId,
                    method: 'GET',
                    headers: {
                        "Authorization": "Bearer " + authToken
                    },
                    success: function(response) {
                        const payment = response.data || {};
                        const totalAmount = parseFloat(payment.order_total || payment.total_amount || 0);
                        const remainingAmount = parseFloat(payment.remaining_amount || 0);
                        const originalAmount = parseFloat(payment.payment_amount || 0);
                        const baseRemaining = remainingAmount + originalAmount;

                        $('#editPaymentId').val(payment.id || '');
                        $('#editPaymentOrderId').val(payment.order_id || '');
                        $('#editPaymentTotalValue').val(totalAmount || 0);
                        $('#editPaymentBaseRemaining').val(baseRemaining || 0);
                        $('#editPaymentOriginalAmount').val(originalAmount || 0);
                        $('#editPaymentTotalAmount').html(`&#8377;${totalAmount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`);
                        $('#editPaymentRemainingAmount').html(`&#8377;${remainingAmount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`);
                        $('#editPaymentMethod').val((payment.payment_method || 'cash').toLowerCase());
                        $('#editPaymentType').val((payment.payment_type || 'fully').toLowerCase());
                        $('#editPaymentAmount').val(originalAmount.toFixed(2));
                        $('#editPaymentDate').val(formatDateForInput(payment.payment_date || payment.created_at));
                        $('#editPaymentRemarks').val(payment.remarks || '');
                        $('#editPaymentPendingAmount').val(remainingAmount.toFixed(2));

                        new bootstrap.Modal(document.getElementById('editPaymentModal')).show();
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Unable to load payment details.'
                        });
                    }
                });
            });

            function formatDateForInput(dateString) {
                if (!dateString) return '';
                const date = new Date(dateString);
                if (isNaN(date.getTime())) return '';
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            }

            function updateEditPaymentPendingAmount() {
                const baseRemaining = parseFloat($('#editPaymentBaseRemaining').val() || 0);
                const enteredAmount = parseFloat($('#editPaymentAmount').val() || 0);
                const updatedRemaining = Math.max(baseRemaining - enteredAmount, 0);

                $('#editPaymentPendingAmount').val(updatedRemaining.toFixed(2));
                $('#editPaymentRemainingAmount').html(`&#8377;${updatedRemaining.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`);
            }

            $(document).on('change input', '#editPaymentAmount', function() {
                updateEditPaymentPendingAmount();
            });

            $(document).on('click', '#saveEditPaymentBtn', function() {
                const paymentId = $('#editPaymentId').val();
                const authToken = localStorage.getItem("authToken");

                $.ajax({
                    url: '/api/payment-store/' + paymentId + '/update',
                    method: 'POST',
                    headers: {
                        "Authorization": "Bearer " + authToken,
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    data: {
                        payment_amount: $('#editPaymentAmount').val(),
                        payment_date: $('#editPaymentDate').val(),
                        payment_method: $('#editPaymentMethod').val(),
                        payment_type: $('#editPaymentType').val(),
                        remarks: $('#editPaymentRemarks').val()
                    },
                    success: function(response) {
                        if (response.status) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Updated',
                                text: response.message || 'Payment updated successfully.'
                            });
                            bootstrap.Modal.getInstance(document.getElementById('editPaymentModal')).hide();
                            window.location.reload();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message || 'Unable to update payment.'
                            });
                        }
                    },
                    error: function(xhr) {
                        const message = xhr.responseJSON?.message || 'Unable to update payment.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: message
                        });
                    }
                });
            });

            // Function to force CSS media query recalculation
            function forceCSSRecalculation() {
                // Create a temporary element to force reflow
                const temp = document.createElement('div');
                temp.style.width = '1px';
                temp.style.height = '1px';
                temp.style.position = 'absolute';
                temp.style.visibility = 'hidden';
                document.body.appendChild(temp);
                void temp.offsetWidth;
                void temp.offsetHeight;
                document.body.removeChild(temp);

                // Force reflow on viewport
                void window.innerWidth;
                void window.innerHeight;

                // Force reflow on document
                void document.documentElement.offsetWidth;
                void document.documentElement.offsetHeight;
            }

            // Resize handler for responsive behavior
            let resizeTimer;
            let lastWidth = $(window).width();

            function handlePurchaseResize() {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function() {
                    const currentWidth = $(window).width();

                    // Always process resize to ensure CSS updates
                    lastWidth = currentWidth;

                    // Force CSS media query recalculation first
                    forceCSSRecalculation();

                    // Force CSS recalculation by triggering multiple reflows
                    const table = document.getElementById('order-table');
                    const tableResponsive = document.querySelector('.table-responsive');
                    const tableTop = document.querySelector('.table-top');
                    const cardBody = document.querySelector('.card-body');
                    const card = document.querySelector('.card');

                    // Method 1: Force reflow on all key elements
                    [table, tableResponsive, tableTop, cardBody, card].forEach(function(el) {
                        if (el) {
                            void el.offsetHeight;
                            void el.offsetWidth;
                            // Force style recalculation
                            el.style.display = 'none';
                            void el.offsetHeight;
                            el.style.display = '';
                        }
                    });

                    // Method 2: Force CSS media query recalculation
                    if (document.body) {
                        const originalDisplay = document.body.style.display;
                        document.body.style.display = 'none';
                        void document.body.offsetHeight;
                        document.body.style.display = originalDisplay;
                    }

                    // Method 3: Force table and DataTables recalculation
                    if (purchaseTable && table) {
                        // Remove all existing expandable rows first
                        $('tr.order-details-row').remove();

                        // Force DataTables to recalculate
                        try {
                            // Multiple adjustments to ensure columns update
                            purchaseTable.columns.adjust();
                            void table.offsetHeight;

                            purchaseTable.draw(false);
                            void table.offsetHeight;

                            // Additional adjustment after draw
                            setTimeout(function() {
                                purchaseTable.columns.adjust();
                                purchaseTable.draw(false);

                                // Force one more reflow
                                void table.offsetHeight;

                                // Re-add expandable rows if needed
                                setTimeout(function() {
                                    if (window.addPurchaseExpandableRows) {
                                        window.addPurchaseExpandableRows(purchaseTable);
                                    }
                                    calculatePurchaseFilteredTotal();

                                    // Final CSS recalculation
                                    forceCSSRecalculation();
                                    void table.offsetHeight;
                                }, 100);
                            }, 100);
                        } catch (e) {
                            // console.error('DataTables adjustment error:', e);
                            // Fallback: just redraw
                            purchaseTable.draw(false);
                            setTimeout(function() {
                                if (window.addPurchaseExpandableRows) {
                                    window.addPurchaseExpandableRows(purchaseTable);
                                }
                                calculatePurchaseFilteredTotal();
                                forceCSSRecalculation();
                            }, 150);
                        }
                    } else {
                        // Even if no table, force CSS recalculation
                        forceCSSRecalculation();
                    }
                }, 50);
            }

            // Window resize handler with throttling - multiple listeners for reliability
            $(window).off('resize.purchase').on('resize.purchase', handlePurchaseResize);

            // Also add native window resize listener (remove old one if exists, then add new)
            if (window.purchaseResizeHandler) {
                window.removeEventListener('resize', window.purchaseResizeHandler);
            }
            window.purchaseResizeHandler = handlePurchaseResize;
            window.addEventListener('resize', window.purchaseResizeHandler, {
                passive: true
            });

            // Orientation change handler
            $(window).off('orientationchange.purchase').on('orientationchange.purchase', function() {
                setTimeout(function() {
                    lastWidth = $(window).width();
                    handlePurchaseResize();
                }, 300);
            });

            // Also add native orientation change listener
            window.addEventListener('orientationchange', function() {
                setTimeout(function() {
                    lastWidth = $(window).width();
                    handlePurchaseResize();
                }, 500);
            });

            // MatchMedia listeners for all breakpoint changes
            const queries = [
                window.matchMedia('(max-width: 575.98px)'),
                window.matchMedia('(min-width: 576px) and (max-width: 767.98px)'),
                window.matchMedia('(min-width: 768px) and (max-width: 1024px)'),
                window.matchMedia('(min-width: 1025px)')
            ];

            queries.forEach(function(query) {
                // Modern browsers
                if (query.addEventListener) {
                    query.addEventListener('change', function() {
                        setTimeout(handlePurchaseResize, 100);
                    });
                }
                // Legacy browsers
                else if (query.addListener) {
                    query.addListener(function() {
                        setTimeout(handlePurchaseResize, 100);
                    });
                }
            });

            // Initial width set
            lastWidth = $(window).width();

            // Call on initial load to ensure correct state
            $(window).on('load', function() {
                setTimeout(function() {
                    lastWidth = $(window).width();
                    handlePurchaseResize();
                }, 500);
            });

            // Also call after a short delay to ensure DOM is ready
            setTimeout(function() {
                if (purchaseTable) {
                    handlePurchaseResize();
                }
            }, 1000);

            // Make handler globally accessible for debugging
            window.handlePurchaseResize = handlePurchaseResize;

        });
        // const topScroll = document.querySelector('.table-scroll-top');
        // const tableResponsive = document.querySelector('.table-responsive');
        // const table = document.getElementById('order-table');

        // // Set top scrollbar inner div width to match table scroll width
        // function updateTopScrollbarWidth() {
        //     const topInnerDiv = topScroll.querySelector('div');
        //     topInnerDiv.style.width = table.scrollWidth + 'px';
        // }

        // // Update on load and window resize
        // window.addEventListener('load', updateTopScrollbarWidth);
        // window.addEventListener('resize', updateTopScrollbarWidth);

        // // Sync scrolling
        // topScroll.addEventListener('scroll', function() {
        //     tableResponsive.scrollLeft = topScroll.scrollLeft;
        // });
        // tableResponsive.addEventListener('scroll', function() {
        //     topScroll.scrollLeft = tableResponsive.scrollLeft;
        // });
        // $('#exportAllChallan').click(function() {
        //     let selectedYear = $('#filter-year').val() || '';
        //     let selectedMonth = $('#filter-month').val() || '';
        //     let selectedDate = $('#filter-date').val() || '';
        //     let selectedVendorId = $('#filter-customer').val() || '';
        //     const selectedSubAdminId = localStorage.getItem("selectedSubAdminId");
        //     let authToken = localStorage.getItem("authToken");

        //     let url =
        //         `/api/export-purchase?year=${selectedYear}&month=${selectedMonth}&date=${selectedDate}&customer_id=${selectedVendorId}&selectedSubAdminId=${selectedSubAdminId}`;

        //     $.ajax({
        //         url: url,
        //         method: "GET",
        //         headers: {
        //             "Authorization": "Bearer " + authToken
        //         },
        //         success: function(response) {
        //             if (response.status && response.file_url) {
        //                 // Trigger download
        //                 const link = document.createElement('a');
        //                 link.href = response.file_url;
        //                 link.download = response.file_name; // optional
        //                 document.body.appendChild(link);
        //                 link.click();
        //                 document.body.removeChild(link);
        //             } else {
        //                 Swal.fire({
        //                     icon: "warning",
        //                     title: "No Data Found",
        //                     text: response.message ||
        //                         "No purchase data available for selected filters."
        //                 });
        //             }
        //         },
        //         error: function(xhr) {
        //             // console.error("Export failed:", xhr.responseText);
        //             alert("Export failed. Please try again.");
        //         }
        //     });
        // });

        // $('#exportPdf').click(function() {
        //     let selectedYear = $('#filter-year').val() || '';
        //     let selectedMonth = $('#filter-month').val() || '';
        //     let selectedDate = $('#filter-date').val() || '';
        //     let selectedVendorId = $('#filter-customer').val() || '';
        //     const selectedSubAdminId = localStorage.getItem("selectedSubAdminId");
        //     let authToken = localStorage.getItem("authToken");

        //     $.ajax({
        //         url: `/api/export-purchase-pdf`,
        //         method: "GET",
        //         headers: {
        //             "Authorization": "Bearer " + authToken
        //         },
        //         data: {
        //             year: selectedYear,
        //             month: selectedMonth,
        //             date: selectedDate,
        //             customer_id: selectedVendorId,
        //             selectedSubAdminId: selectedSubAdminId
        //         },
        //         success: function(response) {
        //             if (response.status && response.file_url) {
        //                 // Download the PDF
        //                 let link = document.createElement('a');
        //                 link.href = response.file_url;
        //                 link.download = response.file_name || 'Purchases.pdf';
        //                 document.body.appendChild(link);
        //                 link.click();
        //                 document.body.removeChild(link);
        //             } else {
        //                 Swal.fire({
        //                     icon: "warning",
        //                     title: "No Data Found",
        //                     text: response.message ||
        //                         "No purchase data available for selected filters."
        //                 });
        //             }
        //         },
        //         error: function(xhr) {
        //             // console.error(xhr);
        //             alert("Failed to generate PDF. Please try again.");
        //         }
        //     });
        // });
        $(document).ready(function() {
            const $downloadLoader = $("#downloadLoaderOverlay");
            const $downloadLoaderText = $("#downloadLoaderText");
            const $downloadButtons = $(
                "#exportAllChallanDesktop, #exportAllChallanMobile, #exportPdfDesktop, #exportPdfMobile"
            );

            function toggleDownloadLoader(isLoading, message) {
                if (isLoading) {
                    $downloadLoaderText.text(message || "Generating report...");
                    $downloadLoader.removeClass("d-none");
                    $downloadButtons.prop("disabled", true).addClass("disabled").attr("aria-disabled", "true");
                } else {
                    $downloadLoader.addClass("d-none");
                    $downloadButtons.prop("disabled", false).removeClass("disabled").removeAttr(
                        "aria-disabled");
                }
            }

            // Function to handle Excel export
            function handleExcelExport() {
                let selectedYear = $('#filter-year').val() || '';
                let selectedMonth = $('#filter-month').val() || '';
                let selectedDate = $('#filter-date').val() || '';
                let selectedVendorId = $('#filter-customer').val() || '';
                const selectedSubAdminId = localStorage.getItem("selectedSubAdminId");
                let authToken = localStorage.getItem("authToken");

                let url =
                    `/api/export-purchase?year=${selectedYear}&month=${selectedMonth}&date=${selectedDate}&customer_id=${selectedVendorId}&selectedSubAdminId=${selectedSubAdminId}`;

                $.ajax({
                    url: url,
                    method: "GET",
                    beforeSend: function() {
                        toggleDownloadLoader(true, "Generating Excel...");
                    },
                    headers: {
                        "Authorization": "Bearer " + authToken
                    },
                    success: function(response) {
                        if (response.status && response.file_url) {
                            const link = document.createElement('a');
                            link.href = response.file_url;
                            link.download = response.file_name;
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                        } else {
                            Swal.fire({
                                icon: "warning",
                                title: "No Data Found",
                                text: response.message ||
                                    "No purchase data available for selected filters."
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: "error",
                            title: "Export Failed",
                            text: "Failed to export data. Please try again."
                        });
                    },
                    complete: function() {
                        toggleDownloadLoader(false);
                    }
                });
            }

            // Function to handle PDF export
            function handlePdfExport() {
                let selectedYear = $('#filter-year').val() || '';
                let selectedMonth = $('#filter-month').val() || '';
                let selectedDate = $('#filter-date').val() || '';
                let selectedVendorId = $('#filter-customer').val() || '';
                const selectedSubAdminId = localStorage.getItem("selectedSubAdminId");
                let authToken = localStorage.getItem("authToken");

                $.ajax({
                    url: `/api/export-purchase-pdf`,
                    method: "GET",
                    beforeSend: function() {
                        toggleDownloadLoader(true, "Generating PDF...");
                    },
                    headers: {
                        "Authorization": "Bearer " + authToken
                    },
                    data: {
                        year: selectedYear,
                        month: selectedMonth,
                        date: selectedDate,
                        customer_id: selectedVendorId,
                        selectedSubAdminId: selectedSubAdminId
                    },
                    success: function(response) {
                        if (response.status && response.file_url) {
                            let link = document.createElement('a');
                            link.href = response.file_url;
                            link.download = response.file_name || 'Purchases.pdf';
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                        } else {
                            Swal.fire({
                                icon: "warning",
                                title: "No Data Found",
                                text: response.message ||
                                    "No purchase data available for selected filters."
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: "error",
                            title: "Export Failed",
                            text: "Failed to generate PDF. Please try again."
                        });
                    },
                    complete: function() {
                        toggleDownloadLoader(false);
                    }
                });
            }

            // Bind desktop export buttons
            $('#exportAllChallanDesktop, #exportAllChallanMobile').off('click').on('click', function(e) {
                e.preventDefault();
                handleExcelExport();
            });

            // Bind PDF export buttons
            $('#exportPdfDesktop, #exportPdfMobile').off('click').on('click', function(e) {
                e.preventDefault();
                handlePdfExport();
            });
        });
    </script>
@endpush






@include('partials.draggable-columns')
