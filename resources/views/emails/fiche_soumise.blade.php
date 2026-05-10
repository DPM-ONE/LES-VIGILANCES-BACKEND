<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 16px;">
  <tr><td align="center">
    <table width="600" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.08);">

      <!-- En-tête -->
      <tr>
        <td style="background:linear-gradient(135deg,#009A44,#007a35);padding:28px 32px;">
          <p style="margin:0;font-size:11px;color:rgba(255,255,255,0.7);text-transform:uppercase;letter-spacing:1px;">Direction de la Pharmacie et du Médicament</p>
          <h1 style="margin:8px 0 0;font-size:22px;color:#fff;font-weight:700;">Les Vigilances du Congo</h1>
        </td>
      </tr>

      <!-- Bandeau statut -->
      <tr>
        <td style="background:#fef3c7;padding:14px 32px;border-left:4px solid #f59e0b;">
          <p style="margin:0;font-size:13px;font-weight:700;color:#92400e;">📋 Nouvelle fiche soumise — action requise</p>
        </td>
      </tr>

      <!-- Corps -->
      <tr>
        <td style="padding:32px;">
          <p style="margin:0 0 16px;font-size:15px;color:#1e293b;">Bonjour {{ $nomDestinataire }},</p>
          <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">
            Une nouvelle fiche de notification a été soumise et est en attente de traitement.
            Veuillez en prendre connaissance et procéder à son instruction.
          </p>

          <!-- Fiche info -->
          <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;margin-bottom:24px;">
            <tr style="background:#f1f5f9;">
              <td style="padding:10px 16px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;" colspan="2">Détails de la fiche</td>
            </tr>
            <tr>
              <td style="padding:10px 16px;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;width:40%;">Code fiche</td>
              <td style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-top:1px solid #e2e8f0;">{{ $fiche->code_fiche }}</td>
            </tr>
            <tr>
              <td style="padding:10px 16px;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;">Type</td>
              <td style="padding:10px 16px;font-size:13px;font-weight:600;color:#0f172a;border-top:1px solid #e2e8f0;">{{ $fiche->type_vigilance?->label() ?? '—' }}</td>
            </tr>
            <tr>
              <td style="padding:10px 16px;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;">Notificateur</td>
              <td style="padding:10px 16px;font-size:13px;font-weight:600;color:#0f172a;border-top:1px solid #e2e8f0;">{{ $fiche->notificateur?->nom_complet ?? '—' }}</td>
            </tr>
            <tr>
              <td style="padding:10px 16px;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;">Patient</td>
              <td style="padding:10px 16px;font-size:13px;color:#0f172a;border-top:1px solid #e2e8f0;">{{ $fiche->identite_patient }}</td>
            </tr>
            <tr>
              <td style="padding:10px 16px;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;">Événement</td>
              <td style="padding:10px 16px;font-size:13px;color:#0f172a;border-top:1px solid #e2e8f0;">{{ $fiche->evenement_libelle ?? '—' }}</td>
            </tr>
            <tr>
              <td style="padding:10px 16px;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;">Soumis le</td>
              <td style="padding:10px 16px;font-size:13px;color:#0f172a;border-top:1px solid #e2e8f0;">{{ now()->format('d/m/Y à H:i') }}</td>
            </tr>
            @if($fiche->est_grave)
            <tr>
              <td style="padding:10px 16px;border-top:1px solid #e2e8f0;" colspan="2">
                <span style="background:#fee2e2;color:#b91c1c;font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;">⚠ CAS GRAVE</span>
              </td>
            </tr>
            @endif
          </table>

          <p style="margin:0 0 8px;font-size:13px;color:#475569;">Connectez-vous à la plateforme pour instruire cette fiche :</p>
          <a href="{{ config('app.frontend_url') }}/login?redirect=/fiches"
             style="display:inline-block;background:#009A44;color:#fff;padding:12px 24px;border-radius:10px;font-size:14px;font-weight:700;text-decoration:none;">
            Se connecter pour instruire →
          </a>
        </td>
      </tr>

      <!-- Pied -->
      <tr>
        <td style="background:#f8fafc;padding:20px 32px;border-top:1px solid #e2e8f0;">
          <p style="margin:0;font-size:11px;color:#94a3b8;line-height:1.6;">
            Cet email est généré automatiquement par le système Les Vigilances du Congo.<br>
            Ministère de la Santé et de la Population (MSP) — République du Congo.<br>
            Direction de la Pharmacie et du Médicament (DPM) — Surveillance de la pharmacovigilance nationale.
          </p>
        </td>
      </tr>

    </table>
  </td></tr>
</table>
</body>
</html>
