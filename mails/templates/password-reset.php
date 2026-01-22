<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset - Eco Tracker</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #f3f4f6;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f3f4f6; padding: 40px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%); padding: 40px 30px; text-align: center;">
                            <h1 style="color: #ffffff; margin: 0; font-size: 32px; font-weight: 900;">
                                🔒 Password Reset
                            </h1>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px 30px;">
                            <h2 style="color: #1F2937; margin: 0 0 20px 0; font-size: 24px; font-weight: 700;">
                                Hi {{firstName}},
                            </h2>
                            
                            <p style="color: #4B5563; font-size: 16px; line-height: 1.6; margin: 0 0 20px 0;">
                                We received a request to reset your password for your Eco Tracker account.
                            </p>
                            
                            <p style="color: #4B5563; font-size: 16px; line-height: 1.6; margin: 0 0 30px 0;">
                                Click the button below to reset your password:
                            </p>
                            
                            <!-- CTA Button -->
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="padding: 20px 0;">
                                        <a href="{{resetUrl}}" style="display: inline-block; background-color: #EF4444; color: #ffffff; text-decoration: none; padding: 16px 40px; border-radius: 8px; font-weight: 600; font-size: 16px; box-shadow: 0 4px 6px rgba(239, 68, 68, 0.3);">
                                            Reset Password
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            
                            <div style="background-color: #FEF2F2; border-left: 4px solid #EF4444; padding: 20px; margin: 30px 0; border-radius: 8px;">
                                <p style="color: #991B1B; margin: 0; font-size: 14px; line-height: 1.6;">
                                    <strong>⚠️ Security Notice:</strong><br>
                                    This link will expire in 1 hour. If you didn't request a password reset, please ignore this email or contact support if you have concerns.
                                </p>
                            </div>
                            
                            <p style="color: #6B7280; font-size: 14px; line-height: 1.6; margin: 0;">
                                If the button doesn't work, copy and paste this link into your browser:<br>
                                <a href="{{resetUrl}}" style="color: #10B981; word-break: break-all;">{{resetUrl}}</a>
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #F9FAFB; padding: 30px; text-align: center; border-top: 1px solid #E5E7EB;">
                            <p style="color: #6B7280; font-size: 14px; margin: 0 0 10px 0;">
                                Need help? Contact us at 
                                <a href="mailto:lukeedwin81@gmail.com" style="color: #10B981; text-decoration: none;">
                                    support@ecotracker.com
                                </a>
                            </p>
                            <p style="color: #9CA3AF; font-size: 12px; margin: 0;">
                                &copy; 2025 Eco Tracker. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
