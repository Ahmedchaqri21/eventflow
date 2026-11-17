<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Billet — {{ $ticket->ticket_number }} — {{ $event->title }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
            padding: 24px;
            display: flex;
            justify-content: center;
        }

        .ticket-wrapper {
            max-width: 780px;
            width: 100%;
            background: #ffffff;
            border: 2px solid #0f172a;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }

        .ticket-header {
            background-color: #0f172a;
            color: #ffffff;
            padding: 20px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .brand span {
            color: #818cf8;
        }

        .ticket-type {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            background: #1e293b;
            padding: 6px 12px;
            border-radius: 9999px;
            border: 1px solid #334155;
        }

        .ticket-body {
            padding: 28px;
        }

        .event-title {
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 6px;
            color: #0f172a;
        }

        .event-subtitle {
            font-size: 13px;
            color: #475569;
            margin-bottom: 20px;
        }

        .grid-info {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 24px;
        }

        .info-cell label {
            display: block;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            margin-bottom: 4px;
        }

        .info-cell p {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }

        .info-cell span {
            font-size: 12px;
            color: #64748b;
        }

        .security-section {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            border-top: 2px dashed #cbd5e1;
            padding-top: 24px;
        }

        .qr-box {
            width: 170px;
            height: 170px;
            flex-shrink: 0;
            border: 2px solid #0f172a;
            border-radius: 12px;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
        }

        .qr-box svg {
            width: 100%;
            height: 100%;
        }

        .security-text {
            font-size: 11px;
            color: #475569;
            line-height: 1.6;
        }

        .security-meta {
            margin-top: 12px;
            font-family: monospace;
            font-size: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 8px 12px;
            border-radius: 8px;
        }

        .ticket-footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 14px 28px;
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            color: #64748b;
        }

        .no-print-bar {
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            max-width: 780px;
        }

        .btn-print {
            background: #4f46e5;
            color: white;
            padding: 10px 18px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 13px;
            text-decoration: none;
            cursor: pointer;
            border: none;
        }

        @media print {
            body {
                background: none;
                padding: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .ticket-wrapper {
                box-shadow: none;
                border: 1px solid #000000;
            }
        }
    </style>
</head>
<body>

    <div style="display: flex; flex-direction: column; align-items: center; width: 100%;">
        <div class="no-print-bar">
            <span style="font-size: 12px; color: #64748b;">EventFlow — Format officiel de billetterie</span>
            <button class="btn-print" onclick="window.print()">Imprimer / Télécharger en PDF</button>
        </div>

        <div class="ticket-wrapper">
            <div class="ticket-header">
                <div class="brand">Event<span>Flow</span></div>
                <div class="ticket-type">Billet Électronique Officiel</div>
            </div>

            <div class="ticket-body">
                <h1 class="event-title">{{ $event->title }}</h1>
                <p class="event-subtitle">{{ $venue->name }} — {{ $venue->address }}, {{ $venue->city }}</p>

                <div class="grid-info">
                    <div class="info-cell">
                        <label>Date & Heure</label>
                        <p>{{ $event->start_time->format('d/m/Y') }}</p>
                        <span>{{ $event->start_time->format('H:i') }}</span>
                    </div>

                    <div class="info-cell">
                        <label>Zone / Section</label>
                        <p>{{ $section->name }}</p>
                        <span>{{ number_format($section->price, 2) }} MAD</span>
                    </div>

                    <div class="info-cell">
                        <label>Siège Attribué</label>
                        <p>Rang {{ $seat->row_label }}</p>
                        <span>Place N° {{ $seat->seat_number }}</span>
                    </div>

                    <div class="info-cell">
                        <label>Titulaire</label>
                        <p>{{ $ticket->reservation->user->name }}</p>
                        <span>Réf: #{{ $ticket->reservation->reference }}</span>
                    </div>
                </div>

                <div class="security-section">
                    <div class="qr-box">
                        {!! $qrCodeSvg !!}
                    </div>

                    <div class="security-text">
                        <strong style="color: #0f172a; font-size: 13px;">Contrôle de Sécurité & Validité :</strong>
                        <p>Présentez ce QR code à l'entrée de la salle. Le billet sera scanné et vérifié cryptographiquement par le système de contrôle d'accès.</p>
                        <p style="margin-top: 4px;">Ce billet est strictement nominatif et personnel. Toute falsification ou duplication est passible de poursuites.</p>

                        <div class="security-meta">
                            <div><strong>N° Billet :</strong> {{ $ticket->ticket_number }}</div>
                            <div><strong>UUID :</strong> {{ $ticket->uuid }}</div>
                            <div><strong>Signature HMAC-SHA256 :</strong> {{ substr($ticket->hmac_signature, 0, 32) }}...</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ticket-footer">
                <span>Émis par EventFlow • Plateforme Sécurisée</span>
                <span>Statut : {{ strtoupper($ticket->status) }}</span>
            </div>
        </div>
    </div>

</body>
</html>
