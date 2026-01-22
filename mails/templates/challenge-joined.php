<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Challenge Joined - Eco Tracker</title>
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
            background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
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
            background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%);
            border-left: 4px solid #3B82F6;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
        }
        .challenge-title {
            font-size: 22px;
            font-weight: 700;
            color: #1e40af;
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
            background: #F0FDF4;
            border: 1px solid #86EFAC;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .info-section h3 {
            margin: 0 0 15px 0;
            color: #15803d;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .info-list {
            margin: 0;
            padding-left: 20px;
            color: #166534;
        }
        .info-list li {
            margin-bottom: 10px;
            line-height: 1.5;
        }
        .cta-section {
            text-align: center;
            margin: 30px 0;
        }
        .cta-button {
            display: inline-block;
            background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
            color: white;
            text-decoration: none;
            padding: 16px 40px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            box-shadow: 0 4px 6px rgba(59, 130, 246, 0.3);
            transition: all 0.3s ease;
        }
        .cta-button:hover {
            box-shadow: 0 6px 12px rgba(59, 130, 246, 0.4);
        }
        .participants-section {
            background: #FEF3C7;
            border-left: 4px solid #F59E0B;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .participants-section h3 {
            margin: 0 0 10px 0;
            color: #92400e;
            font-size: 16px;
        }
        .participants-section p {
            margin: 0;
            color: #78350f;
            font-size: 14px;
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
            color: #3B82F6;
            text-decoration: none;
        }
        @media only screen and (max-width: 600px) {
            .content {
                padding: 30px 20px;
            }
            .header {
                padding: 30px 20px;
            }
            .challenge-meta {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            <div class="emoji">🎯</div>
            <h1>Challenge Accepted!</h1>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="greeting">Hi {{firstName}}! 👋</div>
            
            <div class="intro">
                Congratulations on joining a new eco-challenge! You've taken an important step toward making a positive environmental impact. We're excited to support you on this journey!
            </div>

            <!-- Challenge Details Card -->
            <div class="challenge-card">
                <h2 class="challenge-title">
                    <span>{{challengeIcon}}</span>
                    <span>{{challengeTitle}}</span>
                </h2>
                <div class="challenge-description">
                    {{challengeDescription}}
                </div>
                <div class="challenge-meta">
                    <div class="meta-item">
                        <span class="icon">📅</span>
                        <span>{{daysLeft}} days left</span>
                    </div>
                    <div class="meta-item">
                        <span class="icon">🎯</span>
                        <span>{{targetValue}}{{unit}}</span>
                    </div>
                    <div class="meta-item">
                        <span class="icon">⭐</span>
                        <span>{{ecoPoints}} eco points</span>
                    </div>
                    <div class="meta-item">
                        <span class="icon">🏆</span>
                        <span>{{difficulty}} level</span>
                    </div>
                </div>
            </div>

            <!-- Success Tips -->
            <div class="info-section">
                <h3>💡 Tips for Success</h3>
                <ul class="info-list">
                    <li><strong>Track daily:</strong> Log your progress regularly to stay motivated and see your impact grow</li>
                    <li><strong>Set reminders:</strong> Create daily reminders to help you stay consistent with your challenge</li>
                    <li><strong>Share your journey:</strong> Post updates in the community to inspire others and get support</li>
                    <li><strong>Celebrate milestones:</strong> Acknowledge your progress at 25%, 50%, and 75% completion</li>
                </ul>
            </div>

            <!-- Participants Info -->
            <div class="participants-section">
                <h3>🌍 Join the Community</h3>
                <p>{{participantCount}} eco-warriors are currently participating in this challenge. You're part of a growing movement making real environmental change!</p>
            </div>

            <!-- CTA Button -->
            <div class="cta-section">
                <a href="{{baseUrl}}/public/challenges.php" class="cta-button">
                    Track Your Progress →
                </a>
            </div>

            <div class="intro" style="margin-top: 30px; font-size: 14px;">
                Remember, every small action counts! Complete this challenge to earn <strong>{{ecoPoints}} eco points</strong> and make a meaningful contribution to sustainability.
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p style="margin: 0 0 10px 0;">
                <strong>Need help?</strong> Contact us at 
                <a href="mailto:support@eco-tracker.com">support@eco-tracker.com</a>
            </p>
            <p style="margin: 0;">
                You're receiving this email because you joined a challenge on Eco Tracker.
            </p>
        </div>
    </div>
</body>
</html>
