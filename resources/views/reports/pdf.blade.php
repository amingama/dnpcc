<!DOCTYPE html>
<html lang="tet">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 25px 30px;
        }

        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 9pt;
            color: #1e293b;
            line-height: 1.3;
        }

        /* Government Header */
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0e2238;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .header-logo {
            width: 65px;
            text-align: center;
            vertical-align: middle;
        }

        .header-logo img {
            width: 58px;
            height: auto;
        }

        .header-text {
            text-align: center;
            vertical-align: middle;
        }

        .header-text h3 {
            margin: 0;
            font-size: 11pt;
            font-weight: bold;
            color: #0e2238;
            text-transform: uppercase;
        }

        .header-text h4 {
            margin: 2px 0;
            font-size: 10pt;
            font-weight: bold;
            color: #173254;
        }

        .header-text p {
            margin: 0;
            font-size: 8pt;
            color: #475569;
        }

        /* Report Title Block */
        .report-title-block {
            text-align: center;
            margin: 12px 0 10px;
        }

        .report-title {
            font-size: 11pt;
            font-weight: bold;
            color: #0e2238;
            text-transform: uppercase;
            margin: 0;
            text-decoration: underline;
        }

        .report-meta {
            font-size: 8pt;
            color: #475569;
            margin-top: 3px;
        }

        /* Summary Statistics Table */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .summary-table th, .summary-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            text-align: center;
            font-size: 8pt;
        }

        .summary-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #0e2238;
        }

        /* Data Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .data-table th, .data-table td {
            border: 1px solid #94a3b8;
            padding: 4px 6px;
            font-size: 7.5pt;
        }

        .data-table th {
            background-color: #0e2238;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
        }

        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        /* Signatory Block */
        .signature-table {
            width: 100%;
            margin-top: 25px;
            page-break-inside: avoid;
        }

        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5pt;
        }

        .sign-space {
            height: 60px;
        }

        .sign-name {
            font-weight: bold;
            text-decoration: underline;
        }

        .sign-title {
            color: #475569;
            font-size: 8pt;
        }

        /* Footer */
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            font-size: 7pt;
            color: #64748b;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            text-align: center;
        }
    </style>
</head>
<body>

    <!-- Header Instisionál -->
    <table class="header-table">
        <tr>
            <td class="header-logo">
                <img src="{{ public_path('images/logo.png') }}" alt="Logo RDTL">
            </td>
            <td class="header-text">
                <h3>REPÚBLIKA DEMOKRÁTIKA DE TIMOR-LESTE</h3>
                <h4>{{ $appData['ministry'] }}</h4>
                <p><strong>{{ $appData['directorate'] }}</strong></p>
                <p>{{ $appData['network'] }} | {{ $appData['address'] }}</p>
            </td>
        </tr>
    </table>

    <!-- Report Title -->
    <div class="report-title-block">
        <h2 class="report-title">{{ $title }}</h2>
        <div class="report-meta">
            @if($startDate && $endDate)
                Períodu: {{ date('d/m/Y', strtotime($startDate)) }} to'o {{ date('d/m/Y', strtotime($endDate)) }} |
            @endif
            @if($municipioName)
                Munisípiu: {{ $municipioName }} |
            @endif
            Data Emisaun: {{ date('d/m/Y H:i') }} | Emisór: {{ auth()->user()->name }} ({{ auth()->user()->role?->display_name }})
        </div>
    </div>

    <!-- Summary Statistics -->
    <table class="summary-table">
        <tr>
            <th>Total Kazu Rejistadu</th>
            <th>Kazu Ativu</th>
            <th>Iha Mediasaun</th>
            <th>Kazu Rezolvidu</th>
            <th>Kazu Arkivadu</th>
        </tr>
        <tr>
            <td><strong>{{ $totalCases }}</strong></td>
            <td style="color:#b91c1c;"><strong>{{ $activeCases }}</strong></td>
            <td style="color:#b45309;"><strong>{{ $inMediationCases }}</strong></td>
            <td style="color:#15803d;"><strong>{{ $resolvedCases }}</strong></td>
            <td style="color:#475569;"><strong>{{ $archivedCases }}</strong></td>
        </tr>
    </table>

    <!-- Data Table -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 20px;">No</th>
                <th style="width: 75px;">Númeru Kazu</th>
                <th style="width: 60px;">Loron</th>
                <th style="width: 75px;">Munisípiu</th>
                <th style="width: 70px;">Posto</th>
                <th style="width: 70px;">Suku</th>
                <th>Tipu Konflitu</th>
                <th style="width: 45px;">Nivel</th>
                <th>Disputante (A vs B)</th>
                <th style="width: 60px;">Status</th>
                <th style="width: 50px;">Akordu</th>
            </tr>
        </thead>
        <tbody>
            @forelse($cases as $idx => $c)
            <tr>
                <td style="text-align: center;">{{ $idx + 1 }}</td>
                <td style="font-weight: bold;">{{ $c->case_number }}</td>
                <td style="text-align: center;">{{ $c->registration_date ? $c->registration_date->format('d/m/Y') : '-' }}</td>
                <td>{{ $c->municipio_name ?? '-' }}</td>
                <td>{{ $c->posto_name ?? '-' }}</td>
                <td>{{ $c->suco_name ?? '-' }}</td>
                <td>{{ $c->classification?->conflict_type ?? 'Geral' }}</td>
                <td style="text-align: center;">{{ $c->classification?->conflict_level ?? '-' }}</td>
                <td>{{ $c->disputantA?->full_name ?? '-' }} vs {{ $c->disputantB?->full_name ?? '-' }}</td>
                <td style="text-align: center; font-weight: bold;">{{ $c->status }}</td>
                <td style="text-align: center;">{{ $c->agreement?->has_agreement ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="11" style="text-align: center; padding: 15px;">La iha dadus konflitus tuir filtru ne'ebé hili.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Signature Block -->
    <table class="signature-table">
        <tr>
            <td>
                <div>Aprova husi:</div>
                <div class="sign-space"></div>
                <div class="sign-name">Diretór Nasionál DNPCC</div>
                <div class="sign-title">Diresaun Nasionál Prevensaun Konflitus Komunitária</div>
            </td>
            <td>
                <div>Verifika no Emite husi:</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ auth()->user()->name }}</div>
                <div class="sign-title">{{ auth()->user()->role?->display_name }} - DNPCC</div>
            </td>
        </tr>
    </table>

    <!-- Footer -->
    <div class="footer">
        SIKK DNPCC © {{ date('Y') }} - Ministério do Interior | Relatóriu Ofisiál Sistema Informasaun Konflitus Komunitária | Timor-Leste
    </div>

</body>
</html>
