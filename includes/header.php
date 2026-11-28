<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PLMUN LibSys</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        /* 1. Global Body & Font */
        body { 
            background-color: #F3F4F6; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            color: #374151;
        }

        /* 2. Custom Primary Color (Corporate Blue) */
        .bg-primary { background-color: #2563EB !important; }
        .text-primary { color: #2563EB !important; }
        .btn-primary { background-color: #2563EB; border-color: #2563EB; }
        .btn-primary:hover { background-color: #1D4ED8; border-color: #1D4ED8; }

        /* 3. Sidebar Styling */
        .sidebar {
            background-color: #FFFFFF !important;
            box-shadow: 2px 0 10px rgba(0,0,0,0.03);
            z-index: 100;
        }
        .sidebar .nav-link {
            font-weight: 500;
            color: #4B5563;
            transition: all 0.2s;
        }
        .sidebar .nav-link:hover {
            background-color: #EFF6FF; 
            color: #1D4ED8;
        }
        .sidebar .nav-link.bg-primary {
            color: #FFFFFF !important;
            box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2);
        }

        /* 4. Card Styling */
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03) !important;
            border: 1px solid #F3F4F6;
        }
        .card-header {
            border-bottom: 1px solid #F3F4F6 !important;
            border-radius: 12px 12px 0 0 !important;
        }

        /* 5. Table Styling */
        .table th {
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.75rem;
            color: #6B7280;
            border-bottom: 1px solid #E5E7EB;
        }
        .table td { vertical-align: middle; color: #374151; }

        /* 6. Topbar */
        .topbar {
            background-color: #FFFFFF;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            border-bottom: 1px solid #E5E7EB !important;
        }

        /* 7. Custom Pink Active Menu (NEW) */
        .bg-pink { 
            background-color: #E83E8C !important; 
            color: #FFFFFF !important; 
            box-shadow: 0 4px 6px -1px rgba(232, 62, 140, 0.3);
        }
        .sidebar .nav-link.bg-pink:hover {
            background-color: #D12A75 !important; 
            color: #FFFFFF !important;
        }
    </style>
</head>
<body>
    <div class="d-flex">