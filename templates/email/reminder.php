<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Reminder</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f8; font-family:Arial, Helvetica, sans-serif; color:#333333;">

    <table width="100%" cellpadding="0" cellspacing="0" border="0"
           style="background-color:#f4f6f8; padding:25px 10px;">
        <tr>
            <td align="center">

                <table width="650" cellpadding="0" cellspacing="0" border="0"
                       style="max-width:650px; width:100%; background-color:#ffffff; border:1px solid #d9dee5;">

                    <!-- Official Header -->
                    <tr>
                        <td style="padding:25px 30px 18px; text-align:center; border-bottom:3px solid #263f60;">
                            <div style="font-size:20px; font-weight:bold; color:#263f60;">
                                GOVERNMENT OF MAHARASHTRA
                            </div>
                            <div style="font-size:16px; font-weight:bold; margin-top:5px;">
                                DIRECTORATE OF EDUCATION
                            </div>
                            <div style="font-size:12px; margin-top:5px; color:#555555;">
                                Secondary and Higher Secondary,<br>
                                Maharashtra State, Pune
                            </div>
                        </td>
                    </tr>

                    <!-- Title -->
                    <tr>
                        <td style="padding:25px 30px 10px; text-align:center;">
                            <div style="font-size:18px; font-weight:bold; color:#263f60;
                                        letter-spacing:1px;">
                                APPLICATION REMINDER
                            </div>
                            <div style="width:65px; height:3px; background-color:#c49a45;
                                        margin:10px auto;"></div>
                        </td>
                    </tr>

                    <!-- Message -->
                    <tr>
                        <td style="padding:15px 30px 25px; font-size:14px; line-height:1.8;">

                            <p>Dear Sir/Madam,</p>

                            <p>
                                This is to bring to your kind attention that the application
                                submitted by your institution is still pending for the
                                required approval/action.
                            </p>

                            <p style="font-weight:bold; margin-bottom:10px;">
                                Application Details:
                            </p>

                            <!-- Details Table -->
                            <table width="100%" cellpadding="10" cellspacing="0" border="0"
                                   style="border-collapse:collapse; font-size:14px;">

                                <tr>
                                    <td width="38%" style="border:1px solid #d9dee5;
                                        background-color:#f3f5f7; font-weight:bold;">
                                        Institution Name
                                    </td>
                                    <td style="border:1px solid #d9dee5;">
                                        <?= htmlspecialchars($institutionName, ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="border:1px solid #d9dee5;
                                        background-color:#f3f5f7; font-weight:bold;">
                                        Application ID
                                    </td>
                                    <td style="border:1px solid #d9dee5;">
                                        <?= htmlspecialchars($applicationId, ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="border:1px solid #d9dee5;
                                        background-color:#f3f5f7; font-weight:bold;">
                                        Pending Since
                                    </td>
                                    <td style="border:1px solid #d9dee5;">
                                        <?= htmlspecialchars((string)$pendingDays, ENT_QUOTES, 'UTF-8') ?> Days
                                    </td>
                                </tr>

                            </table>

                            <p style="margin-top:20px;">
                                You are hereby requested to kindly review the pending
                                application and take the necessary action at the earliest,
                                as per the applicable rules and prescribed procedure.
                            </p>

                            <p>
                                The relevant application details are enclosed herewith
                                in PDF format for your reference and necessary action.
                            </p>

                            <p>
                                Your prompt attention and cooperation in this matter
                                are appreciated.
                            </p>

                            <p style="margin-top:25px;">
                                Regards,<br>
                                <strong>Directorate of Education</strong><br>
                                Secondary and Higher Secondary<br>
                                Government of Maharashtra<br>
                                Pune, Maharashtra
                            </p>

                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding:15px 25px; text-align:center;
                                   background-color:#f3f5f7; border-top:1px solid #d9dee5;
                                   font-size:11px; color:#666666; line-height:1.6;">
                            This is an electronically generated reminder notification.<br>
                            Please refer to the attached PDF for application details.
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>
