<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Habit Created - Eco Tracker</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #f3f4f6;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f3f4f6; padding: 40px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); padding: 40px 30px; text-align: center;">
                            <h1 style="color: #ffffff; margin: 0; font-size: 32px; font-weight: 900;">
                                🌱 New Habit Created!
                            </h1>
                            <p style="color: #D1FAE5; margin: 10px 0 0 0; font-size: 16px;">
                                Your eco-journey continues
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px 30px;">
                            <h2 style="color: #1F2937; margin: 0 0 20px 0; font-size: 24px; font-weight: 700;">
                                Hi {{firstName}}! 👋
                            </h2>
                            
                            <p style="color: #4B5563; font-size: 16px; line-height: 1.6; margin: 0 0 30px 0;">
                                Great news! You've successfully created a new eco-friendly habit. Here are the details:
                            </p>
                            
                            <!-- Habit Details Card -->
                            <div style="background: linear-gradient(135deg, #F0FDF4 0%, #ECFDF5 100%); border-left: 4px solid #10B981; padding: 25px; margin: 0 0 30px 0; border-radius: 8px;">
                                <table width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td style="padding-bottom: 15px;">
                                            <h3 style="color: #065F46; margin: 0 0 5px 0; font-size: 20px; font-weight: 700;">
                                                {{categoryIcon}} {{habitTitle}}
                                            </h3>
                                            <p style="color: #047857; margin: 0; font-size: 14px; font-style: italic;">
                                                {{categoryName}}
                                            </p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding-bottom: 15px;">
                                            <p style="color: #065F46; margin: 0; font-size: 15px; line-height: 1.6;">
                                                <strong>Description:</strong><br>
                                                {{habitDescription}}
                                            </p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <table width="100%" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td width="50%" style="padding-right: 10px;">
                                                        <div style="background-color: #ffffff; padding: 15px; border-radius: 8px; text-align: center;">
                                                            <p style="color: #6B7280; margin: 0 0 5px 0; font-size: 12px; font-weight: 600; text-transform: uppercase;">
                                                                Frequency
                                                            </p>
                                                            <p style="color: #10B981; margin: 0; font-size: 18px; font-weight: 700;">
                                                                {{frequency}}
                                                            </p>
                                                        </div>
                                                    </td>
                                                    <td width="50%" style="padding-left: 10px;">
                                                        <div style="background-color: #ffffff; padding: 15px; border-radius: 8px; text-align: center;">
                                                            <p style="color: #6B7280; margin: 0 0 5px 0; font-size: 12px; font-weight: 600; text-transform: uppercase;">
                                                                Eco Points
                                                            </p>
                                                            <p style="color: #F59E0B; margin: 0; font-size: 18px; font-weight: 700;">
                                                                {{ecoPoints}} pts
                                                            </p>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            
                            <!-- Approval Notice -->
                            <div style="background-color: #FEF9C3; border-left: 4px solid #F59E0B; padding: 20px; margin: 0 0 30px 0; border-radius: 8px;">
                                <p style="color: #92400E; margin: 0; font-size: 14px; line-height: 1.6;">
                                    <strong>⏳ Pending Approval:</strong><br>
                                    Your habit is currently awaiting admin approval. You'll receive another email once it's reviewed. This helps us maintain quality and ensure all habits align with our eco-friendly mission!
                                </p>
                            </div>
                            
                            <!-- Next Steps -->
                            <div style="background-color: #EFF6FF; border-left: 4px solid #3B82F6; padding: 20px; margin: 0 0 30px 0; border-radius: 8px;">
                                <h3 style="color: #1E40AF; margin: 0 0 15px 0; font-size: 18px; font-weight: 600;">
                                    📋 What's Next?
                                </h3>
                                <ul style="color: #1E3A8A; margin: 0; padding-left: 20px; line-height: 1.8;">
                                    <li>Wait for admin approval (usually within 24 hours)</li>
                                    <li>Once approved, start tracking your progress</li>
                                    <li>Earn eco-points for every completion</li>
                                    <li>Build your streak and compete with others</li>
                                </ul>
                            </div>
                            
                            <!-- CTA Button -->
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="padding: 20px 0;">
                                        <a href="http://localhost/echo/public/habits.php" style="display: inline-block; background-color: #10B981; color: #ffffff; text-decoration: none; padding: 16px 40px; border-radius: 8px; font-weight: 600; font-size: 16px; box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);">
                                            View My Habits →
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            
                            <p style="color: #6B7280; font-size: 14px; line-height: 1.6; margin: 30px 0 0 0; text-align: center;">
                                Keep up the great work! Every small action counts towards a sustainable future. 🌍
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
                            <p style="color: #9CA3AF; font-size: 12px; margin: 10px 0 0 0;">
                                You're receiving this email because you created a new habit on Eco Tracker.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
