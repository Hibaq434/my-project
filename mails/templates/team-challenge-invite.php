<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Team Challenge Invitation - Eco Tracker</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f3f4f6;
        }
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
        }
        .header {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            padding: 40px 30px;
            text-align: center;
            color: white;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
        }
        .header .emoji {
            font-size: 48px;
            margin-bottom: 10px;
        }
        .content {
            padding: 40px 30px;
        }
        .greeting {
            font-size: 18px;
            color: #1f2937;
            margin-bottom: 20px;
        }
        .intro {
            font-size: 16px;
            line-height: 1.6;
            color: #4b5563;
            margin-bottom: 30px;
        }
        .challenge-card {
            background: linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%);
            border-left: 4px solid #10B981;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
        }
        .challenge-title {
            font-size: 22px;
            font-weight: 700;
            color: #047857;
            margin: 0 0 15px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .challenge-description {
            font-size: 15px;
            line-height: 1.6;
            color: #374151;
            margin-bottom: 20px;
        }
        .challenge-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #1f2937;
            background: white;
            padding: 10px 15px;
            border-radius: 6px;
            font-weight: 600;
        }
        .meta-item .icon {
            font-size: 18px;
        }
        .info-section {
            background: #FEF3C7;
            border: 1px solid #FDE047;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .info-section h3 {
            margin: 0 0 15px 0;
            color: #92400e;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .info-section p {
            margin: 0;
            line-height: 1.6;
            color: #451a03;
            font-size: 14px;
        }
        .cta-button {
            display: inline-block;
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white;
            text-decoration: none;
            padding: 16px 32px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 16px;
            text-align: center;
            margin: 20px 0;
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);
        }
        .footer {
            background-color: #f9fafb;
            padding: 30px;
            text-align: center;
            color: #6b7280;
            font-size: 14px;
            border-top: 1px solid #e5e7eb;
        }
        .footer a {
            color: #10B981;
            text-decoration: none;
        }
        .divider {
            height: 1px;
            background: #e5e7eb;
            margin: 30px 0;
        }
        .team-badge {
            background: #DBEAFE;
            color: #1e40af;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            <div class="emoji">👥</div>
            <h1>You've Been Invited!</h1>
            <p style="margin: 10px 0 0 0; font-size: 16px; opacity: 0.95;">Team Challenge Invitation</p>
        </div>
        
        <!-- Content -->
        <div class="content">
            <div class="greeting">Hi {{firstName}}! 👋</div>
            
            <p class="intro">
                Great news! <strong>{{inviterName}}</strong> has invited you to join a team challenge on Eco Tracker. 
                This is your chance to collaborate, make an impact together, and earn rewards!
            </p>
            
            <!-- Challenge Card -->
            <div class="challenge-card">
                <div class="challenge-title">
                    <span>🏆</span>
                    <span>{{challengeTitle}}</span>
                </div>
                
                <div class="challenge-description">
                    {{challengeDescription}}
                </div>
                
                <div class="team-badge">TEAM CHALLENGE</div>
                
                <div style="margin-top: 20px;">
                    <div class="challenge-meta">
                        <div class="meta-item">
                            <span class="icon">⏱️</span>
                            <span>{{daysLeft}} Days</span>
                        </div>
                        <div class="meta-item">
                            <span class="icon">⭐</span>
                            <span>{{ecoPoints}} Points</span>
                        </div>
                        <div class="meta-item">
                            <span class="icon">🎯</span>
                            <span>{{difficulty}}</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Info Section -->
            <div class="info-section">
                <h3>
                    <span>💡</span>
                    <span>Why Join This Team Challenge?</span>
                </h3>
                <p>
                    🤝 <strong>Collaborate:</strong> Work together with your team to achieve shared goals<br>
                    🏅 <strong>Earn Rewards:</strong> Gain {{ecoPoints}} eco points upon completion<br>
                    🌱 <strong>Make Impact:</strong> Create positive environmental change as a team<br>
                    📈 <strong>Track Progress:</strong> Monitor your team's progress in real-time
                </p>
            </div>
            
            <!-- CTA -->
            <center>
                <a href="{{baseUrl}}/public/challenges.php" class="cta-button">
                    View Challenge & Join Team
                </a>
            </center>
            
            <div class="divider"></div>
            
            <p style="font-size: 14px; color: #6b7280; line-height: 1.6;">
                <strong>Note:</strong> This team challenge is visible only to invited members. 
                Log in to your Eco Tracker account to view full details and start collaborating with your team!
            </p>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p style="margin: 0 0 10px 0;">
                <strong>Eco Tracker</strong> - Building a sustainable future together 🌍
            </p>
            <p style="margin: 0;">
                Questions? Visit our <a href="{{baseUrl}}/public/support.php">Support Center</a>
            </p>
        </div>
    </div>
</body>
</html>
