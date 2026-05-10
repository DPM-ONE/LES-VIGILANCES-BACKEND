<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 16px;">
  <tr><td align="center">
    <table width="600" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.08);">

      <tr>
        <td style="background:linear-gradient(135deg,#009A44,#007a35);padding:28px 32px;">
          <p style="margin:0;font-size:11px;color:rgba(255,255,255,0.7);text-transform:uppercase;letter-spacing:1px;">Direction de la Pharmacie et du Médicament</p>
          <h1 style="margin:8px 0 0;font-size:22px;color:#fff;font-weight:700;">Les Vigilances du Congo</h1>
        </td>
      </tr>

      <tr>
        <td style="background:#fee2e2;padding:14px 32px;border-left:4px solid #dc2626;">
          <p style="margin:0;font-size:13px;font-weight:700;color:#b91c1c;">❌ Votre fiche a été rejetée — correction requise</p>
        </td>
      </tr>

      <tr>
        <td style="padding:32px;">
          <p style="margin:0 0 16px;font-size:15px;color:#1e293b;">
            Bonjour {{ $fiche->notificateur?->nom_complet ?? 'Docteur' }},
          </p>
          <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">
            Après examen par l'équipe de la Direction de la Pharmacie et du Médicament,
            votre fiche de notification a été <strong style="color:#b91c1c;">rejetée</strong>.
            Nous vous invitons à la corriger et à la soumettre à nouveau.
          </p>

          <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;margin-bottom:24px;">
            <tr style="background:#f1f5f9;">
              <td style="padding:10px 16px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;" colspan="2">Fiche concernée</td>
            </tr>
            <tr>
              <td style="padding:10px 16px;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;width:40%;">Code fiche</td>
              <td style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-top:1px solid #e2e8f0;">{{ $fiche->code_fiche }}</td>
            </tr>
            <tr>
              <td style="padding:10px 16px;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;">Type</td>
              <td style="padding:10px 16px;font-size:13px;color:#0f172a;border-top:1px solid #e2e8f0;">{{ $fiche->type_vigilance?->label() ?? '—' }}</td>
            </tr>
            <tr>
              <td style="padding:10px 16px;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;">Événement</td>
              <td style="padding:10px 16px;font-size:13px;color:#0f172a;border-top:1px solid #e2e8f0;">{{ $fiche->evenement_libelle ?? '—' }}</td>
            </tr>
            <tr>
              <td style="padding:10px 16px;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;">Rejetée le</td>
              <td style="padding:10px 16px;font-size:13px;color:#0f172a;border-top:1px solid #e2e8f0;">{{ now()->format('d/m/Y à H:i') }}</td>
            </tr>
          </table>

          <p style="margin:0 0 8px;font-size:13px;color:#475569;">
            Connectez-vous pour corriger et resoumettre votre fiche :
          </p>
          <a href="{{ config('app.frontend_url') }}/login?redirect=/fiches"
             style="display:inline-block;background:#009A44;color:#fff;padding:12px 24px;border-radius:10px;font-size:14px;font-weight:700;text-decoration:none;">
            Se connecter pour corriger ma fiche →
          </a>
        </td>
      </tr>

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
