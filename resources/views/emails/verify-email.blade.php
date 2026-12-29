<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body
    style="margin: 0; padding: 0; background-color: #FFF3E0; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;">
    <table width="100%" border="0" cellspacing="0" cellpadding="0" style="background-color: #FFF3E0; padding: 40px 0;">
        <tr>
            <td align="center">
                <table width="100%" border="0" cellspacing="0" cellpadding="0"
                    style="max-width: 500px; background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
                    <tr>
                        <td style="padding: 40px 36px;">
                            <h1 style="font-size: 22px; color: #1B1E1D; margin: 0 0 16px 0; font-weight: 700;">Confirmez
                                votre adresse e-mail</h1>
                            <p style="color: #4A4D4B; font-size: 15px; line-height: 1.6; margin: 0 0 28px 0;">
                                Bonjour {{ $user->name }}, merci de vous être inscrit sur Levaro. Cliquez sur le
                                bouton
                                ci-dessous pour activer votre compte.
                            </p>

                            <div style="text-align: center; margin: 32px 0;">
                                <a href="{{ $verificationUrl }}"
                                    style="background: #C54117; color: #FFFFFF; padding: 14px 32px; border-radius: 10px; text-decoration: none; font-weight: 600; display: inline-block; font-size: 15px;">
                                    Confirmer mon adresse
                                </a>
                            </div>

                            <p
                                style="color: #5B6472; font-size: 13px; margin: 0; border-top: 1px solid #FFF3E0; padding-top: 20px; text-align: center;">
                                Ce lien expire dans {{ $hours }} heures. Si vous n'avez pas créé de compte,
                                ignorez ce
                                message.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
