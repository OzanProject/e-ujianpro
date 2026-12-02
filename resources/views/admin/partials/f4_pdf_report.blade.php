<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle ?? 'Laporan Data' }} - {{ $institution->name ?? 'Sekolah' }}</title>
    <style>
        @page {
            size: 215mm 330mm portrait;
            margin: 10mm 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            line-height: 1.35;
            color: #1e293b;
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .no-print {
            background: #0f172a;
            color: #f8fafc;
            padding: 10px 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
        }

        .no-print .toolbar-info {
            font-size: 12px;
        }

        .no-print .toolbar-actions {
            display: flex;
            gap: 8px;
        }

        .btn-toolbar {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            border: none;
        }

        .btn-print-pdf {
            background: #2563eb;
            color: #ffffff;
        }

        .btn-back {
            background: #475569;
            color: #ffffff;
        }

        /* Paper preview container sized to F4 (215mm x 330mm) */
        .f4-wrapper {
            width: 215mm;
            min-height: 330mm;
            margin: 14px auto;
            padding: 10mm 12mm;
            background: #ffffff;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.18);
        }

        .f4-sheet {
            width: 100%;
            transform-origin: top left;
        }

        /* Compact Kop Surat adjustment for 1-page F4 precision */
        .header-table {
            margin-bottom: 10px !important;
            padding-bottom: 6px;
        }

        .header-table img {
            height: 68px !important;
            max-width: 68px !important;
        }

        .report-title-box {
            text-align: center;
            margin: 6px 0 10px;
            padding-bottom: 6px;
            border-bottom: 2px solid #1e293b;
        }

        .report-title-box h2 {
            margin: 0;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: #0f172a;
        }

        .report-title-box p {
            margin: 3px 0 0;
            font-size: 10.5px;
            color: #475569;
        }

        .summary-strip {
            display: table;
            width: 100%;
            table-layout: fixed;
            margin-bottom: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #f8fafc;
        }

        .summary-cell {
            display: table-cell;
            padding: 6px 8px;
            text-align: center;
            border-right: 1px solid #cbd5e1;
            vertical-align: middle;
        }

        .summary-cell:last-child {
            border-right: none;
        }

        .summary-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            display: block;
        }

        .summary-value {
            font-size: 13px;
            font-weight: 800;
            color: #0f172a;
            display: block;
            margin-top: 1px;
        }

        .f4-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .f4-table thead {
            display: table-header-group;
        }

        .f4-table tfoot {
            display: table-row-group;
        }

        .f4-table tr {
            page-break-inside: avoid;
        }

        .f4-table th {
            background: #1e293b;
            color: #ffffff;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 6px 6px;
            border: 1px solid #1e293b;
            text-align: left;
        }

        .f4-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            font-size: 10.5px;
            vertical-align: middle;
            color: #1e293b;
        }

        .f4-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .f4-table tfoot td {
            background-color: #f1f5f9;
            font-weight: bold;
            border-top: 2px solid #334155;
        }

        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .font-bold { font-weight: bold; }
        .text-muted { color: #64748b; font-size: 9.5px; }

        .status-pill {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-active { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .status-pending { background: #fef9c3; color: #854d0e; border: 1px solid #fde047; }
        .status-suspended { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

        .signature-row {
            width: 100%;
            margin-top: 12px;
            page-break-inside: avoid;
        }

        .signature-box {
            float: right;
            width: 220px;
            text-align: center;
            font-size: 10.5px;
        }

        .signature-qr {
            height: 64px;
            margin: 4px 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }

        @media print {
            body {
                background: #ffffff;
            }
            .no-print {
                display: none !important;
            }
            .f4-wrapper {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div class="toolbar-info">
            <strong>Export PDF Ukuran F4 / Folio (215 &times; 330 mm)</strong>
            &mdash; Pilih tujuan <em>Save as PDF</em> di dialog cetak dengan ukuran kertas <strong>F4 / Folio</strong>.
        </div>
        <div class="toolbar-actions">
            <button type="button" class="btn-toolbar btn-print-pdf" onclick="window.print()">Simpan PDF / Cetak (F4)</button>
            @if(!empty($backRoute))
                <a href="{{ $backRoute }}" class="btn-toolbar btn-back">Kembali</a>
            @endif
        </div>
    </div>

    <div class="f4-wrapper">
        <div class="f4-sheet" id="f4Sheet">
            @include('layouts.print_header', ['institution' => $institution])

            <div class="report-title-box">
                <h2>{{ $reportTitle ?? 'LAPORAN DATA' }}</h2>
                @if(!empty($reportSubtitle))
                    <p>{{ $reportSubtitle }}</p>
                @endif
            </div>

            @yield('f4_content')

            <div class="signature-row clearfix">
                <div class="signature-box">
                    <p style="margin: 0 0 2px;">
                        {{ $institution->city ?? 'Kota' }},
                        {{ (request('print_date') ? \Carbon\Carbon::parse(request('print_date')) : \Carbon\Carbon::now())->locale('id')->isoFormat('D MMMM Y') }}
                    </p>
                    <p style="margin: 0 0 4px;">Mengetahui,<br>Kepala Sekolah</p>

                    <div class="signature-qr">
                        @if(isset($institution) && ($institution->signature || $institution->stamp))
                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(58)->margin(1)->generate('Dokumen Sah & Valid: ' . ($institution->name ?? 'Sekolah') . ' | ' . \Carbon\Carbon::now()->format('d-m-Y H:i')) !!}
                        @else
                            <div style="height: 54px;"></div>
                        @endif
                    </div>

                    <p style="margin: 0; font-weight: bold; text-decoration: underline;">
                        {{ $institution->head_master ?? '.........................' }}
                    </p>
                    <p style="margin: 2px 0 0;">NIP. {{ $institution->nip_head_master ?? '-' }}</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            function fitToSingleF4Page() {
                const sheet = document.getElementById('f4Sheet');
                if (!sheet) {
                    return;
                }

                // Printable F4 height = 330mm - 20mm vertical margins = 310mm (~1171px at 96dpi)
                const maxSinglePageHeightPx = 1140;
                sheet.style.zoom = '1';
                const currentHeight = sheet.scrollHeight;

                if (currentHeight > maxSinglePageHeightPx) {
                    const ratio = maxSinglePageHeightPx / currentHeight;
                    // Auto-scale smoothly down to 0.72 so normal datasets fit cleanly onto 1 F4 page
                    if (ratio >= 0.72) {
                        sheet.style.zoom = ratio.toFixed(3);
                    }
                }
            }

            window.addEventListener('load', function () {
                fitToSingleF4Page();
                setTimeout(function () {
                    window.print();
                }, 250);
            });
            window.addEventListener('beforeprint', fitToSingleF4Page);
        })();
    </script>
</body>
</html>
