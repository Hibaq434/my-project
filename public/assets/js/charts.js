/**
 * Charts and Data Visualization
 * Handles Chart.js configurations and eco-specific visualizations
 */

// Chart configuration defaults
Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
Chart.defaults.color = '#6B7280';
Chart.defaults.borderColor = '#E5E7EB';

// Eco-friendly color palette
const EcoColors = {
    primary: '#4ecb4a',    // eco-green (updated)
    secondary: '#abf62d',  // eco-lime (updated)
    accent: '#45af2a',     // eco-dark-green (updated)
    purple: '#8B5CF6',     // eco-purple
    success: '#4ecb4a',
    warning: '#D97706',
    error: '#DC2626',
    gray: '#6B7280',
    
    // Gradient colors for charts
    gradients: [
        '#abf62d', '#4ecb4a', '#45af2a', '#3d9824', '#35811e',
        '#abf62d', '#c4f964', '#d9fc8f', '#e8fdb4', '#f4fed9',
        '#45af2a', '#4ecb4a', '#68d664', '#8ee187', '#b4ecaa'
    ]
};

// Chart utility functions
const ChartUtils = {
    // Create responsive chart options
    getResponsiveOptions(title = '') {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: !!title,
                    text: title,
                    font: {
                        size: 16,
                        weight: 'bold'
                    },
                    color: '#1F2937'
                },
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    borderColor: EcoColors.primary,
                    borderWidth: 1,
                    cornerRadius: 8,
                    displayColors: true,
                    callbacks: {
                        labelColor: function(context) {
                            return {
                                borderColor: context.dataset.borderColor,
                                backgroundColor: context.dataset.backgroundColor
                            };
                        }
                    }
                }
            },
            animation: {
                duration: 400,
                easing: 'easeOutQuad'
            }
        };
    },

    // Create gradient background
    createGradient(ctx, color1, color2, direction = 'vertical') {
        const gradient = direction === 'vertical' 
            ? ctx.createLinearGradient(0, 0, 0, ctx.canvas.height)
            : ctx.createLinearGradient(0, 0, ctx.canvas.width, 0);
        
        gradient.addColorStop(0, color1);
        gradient.addColorStop(1, color2);
        return gradient;
    },

    // Format numbers for display
    formatNumber(value) {
        if (value >= 1000000) {
            return (value / 1000000).toFixed(1) + 'M';
        } else if (value >= 1000) {
            return (value / 1000).toFixed(1) + 'K';
        }
        return value.toString();
    },

    // Generate dates for the last N days
    generateDateLabels(days) {
        const labels = [];
        for (let i = days - 1; i >= 0; i--) {
            const date = new Date();
            date.setDate(date.getDate() - i);
            labels.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
        }
        return labels;
    },

    // Animate chart on load
    animateChart(chart) {
        chart.update('active');
    }
};

// Eco Progress Chart (Custom chart type)
class EcoProgressChart {
    constructor(ctx, data, options = {}) {
        this.ctx = ctx;
        this.data = data;
        this.options = {
            size: 120,
            thickness: 12,
            backgroundColor: '#E5E7EB',
            ...options
        };
        this.animationProgress = 0;
        this.init();
    }

    init() {
        this.canvas = this.ctx.canvas;
        this.resize();
        this.animate();
    }

    resize() {
        const size = this.options.size;
        this.canvas.width = size;
        this.canvas.height = size;
        this.centerX = size / 2;
        this.centerY = size / 2;
        this.radius = (size - this.options.thickness) / 2;
    }

    draw() {
        const ctx = this.ctx;
        const { centerX, centerY, radius } = this;
        const { thickness, backgroundColor } = this.options;
        
        ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
        
        // Draw background circle
        ctx.beginPath();
        ctx.arc(centerX, centerY, radius, 0, 2 * Math.PI);
        ctx.strokeStyle = backgroundColor;
        ctx.lineWidth = thickness;
        ctx.stroke();
        
        // Draw progress arc
        const progress = this.data.current / this.data.target;
        const animatedProgress = progress * this.animationProgress;
        const angle = 2 * Math.PI * animatedProgress - Math.PI / 2;
        
        if (animatedProgress > 0) {
            const gradient = ctx.createLinearGradient(0, 0, this.canvas.width, this.canvas.height);
            gradient.addColorStop(0, EcoColors.primary);
            gradient.addColorStop(1, EcoColors.secondary);
            
            ctx.beginPath();
            ctx.arc(centerX, centerY, radius, -Math.PI / 2, angle);
            ctx.strokeStyle = gradient;
            ctx.lineWidth = thickness;
            ctx.lineCap = 'round';
            ctx.stroke();
        }
        
        // Draw center text
        ctx.fillStyle = '#1F2937';
        ctx.font = 'bold 18px Inter';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        
        const percentage = Math.round(animatedProgress * 100);
        ctx.fillText(`${percentage}%`, centerX, centerY - 5);
        
        ctx.font = '12px Inter';
        ctx.fillStyle = '#6B7280';
        ctx.fillText(this.data.label || 'Progress', centerX, centerY + 15);
    }

    animate() {
        const startTime = Date.now();
        const duration = 1500;
        
        const animateFrame = () => {
            const elapsed = Date.now() - startTime;
            this.animationProgress = Math.min(elapsed / duration, 1);
            
            // Easing function
            this.animationProgress = 1 - Math.pow(1 - this.animationProgress, 3);
            
            this.draw();
            
            if (this.animationProgress < 1) {
                requestAnimationFrame(animateFrame);
            }
        };
        
        requestAnimationFrame(animateFrame);
    }

    update(newData) {
        this.data = { ...this.data, ...newData };
        this.animationProgress = 0;
        this.animate();
    }
}

// Habit Streak Visualization
class StreakVisualization {
    constructor(ctx, streakData, options = {}) {
        this.ctx = ctx;
        this.streakData = streakData;
        this.options = {
            cellSize: 12,
            cellGap: 2,
            weeksToShow: 20,
            ...options
        };
        this.init();
    }

    init() {
        this.draw();
    }

    draw() {
        const ctx = this.ctx;
        const { cellSize, cellGap, weeksToShow } = this.options;
        
        const totalWidth = weeksToShow * (cellSize + cellGap);
        const totalHeight = 7 * (cellSize + cellGap);
        
        ctx.canvas.width = totalWidth;
        ctx.canvas.height = totalHeight;
        
        // Draw grid
        for (let week = 0; week < weeksToShow; week++) {
            for (let day = 0; day < 7; day++) {
                const x = week * (cellSize + cellGap);
                const y = day * (cellSize + cellGap);
                
                const date = new Date();
                date.setDate(date.getDate() - (weeksToShow - week - 1) * 7 - (6 - day));
                
                const dateString = date.toISOString().split('T')[0];
                const intensity = this.streakData[dateString] || 0;
                
                ctx.fillStyle = this.getColorForIntensity(intensity);
                ctx.fillRect(x, y, cellSize, cellSize);
            }
        }
    }

    getColorForIntensity(intensity) {
        const colors = [
            '#EBEDF0', // No activity
            '#9BE9A8', // Low activity
            '#40C463', // Medium activity
            '#30A14E', // High activity
            '#216E39'  // Very high activity
        ];
        
        const index = Math.min(Math.floor(intensity / 2), colors.length - 1);
        return colors[index];
    }

    update(newStreakData) {
        this.streakData = newStreakData;
        this.draw();
    }
}

// Environmental Impact Chart
function createImpactChart(ctx, impactData) {
    const gradient = ChartUtils.createGradient(ctx, 
        'rgba(16, 185, 129, 0.2)', 
        'rgba(16, 185, 129, 0.02)'
    );

    return new Chart(ctx, {
        type: 'line',
        data: {
            labels: impactData.labels,
            datasets: [{
                label: 'CO₂ Saved (kg)',
                data: impactData.co2Saved,
                borderColor: EcoColors.primary,
                backgroundColor: gradient,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: EcoColors.primary,
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            ...ChartUtils.getResponsiveOptions('Environmental Impact'),
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value + ' kg';
                        }
                    }
                }
            }
        }
    });
}

// Habit Category Comparison Chart
function createCategoryComparisonChart(ctx, categoryData) {
    return new Chart(ctx, {
        type: 'radar',
        data: {
            labels: categoryData.map(c => c.name),
            datasets: [{
                label: 'This Month',
                data: categoryData.map(c => c.thisMonth),
                borderColor: EcoColors.primary,
                backgroundColor: 'rgba(16, 185, 129, 0.2)',
                pointBackgroundColor: EcoColors.primary,
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2
            }, {
                label: 'Last Month',
                data: categoryData.map(c => c.lastMonth),
                borderColor: EcoColors.gray,
                backgroundColor: 'rgba(107, 114, 128, 0.1)',
                pointBackgroundColor: EcoColors.gray,
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2
            }]
        },
        options: {
            ...ChartUtils.getResponsiveOptions('Category Performance'),
            scales: {
                r: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    },
                    angleLines: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                }
            }
        }
    });
}

// Leaderboard Chart
function createLeaderboardChart(ctx, leaderboardData) {
    return new Chart(ctx, {
        type: 'bar',
        data: {
            labels: leaderboardData.map(user => user.name),
            datasets: [{
                label: 'Eco Score',
                data: leaderboardData.map(user => user.score),
                backgroundColor: leaderboardData.map((_, index) => {
                    const colors = [EcoColors.primary, EcoColors.secondary, EcoColors.accent];
                    return colors[index] || EcoColors.gray;
                }),
                borderColor: leaderboardData.map((_, index) => {
                    const colors = [EcoColors.primary, EcoColors.secondary, EcoColors.accent];
                    return colors[index] || EcoColors.gray;
                }),
                borderWidth: 1,
                borderRadius: 8
            }]
        },
        options: {
            ...ChartUtils.getResponsiveOptions('Community Leaderboard'),
            indexAxis: 'y',
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return ChartUtils.formatNumber(value);
                        }
                    }
                },
                y: {
                    grid: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
}

// Goal Progress Chart
function createGoalProgressChart(ctx, goals) {
    const datasets = goals.map((goal, index) => ({
        label: goal.name,
        data: [goal.current],
        backgroundColor: EcoColors.gradients[index % EcoColors.gradients.length],
        borderColor: EcoColors.gradients[index % EcoColors.gradients.length],
        borderWidth: 1,
        maxValue: goal.target
    }));

    return new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Progress'],
            datasets: datasets
        },
        options: {
            ...ChartUtils.getResponsiveOptions('Goal Progress'),
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    max: Math.max(...goals.map(g => g.target)),
                    ticks: {
                        callback: function(value) {
                            return ChartUtils.formatNumber(value);
                        }
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        afterLabel: function(context) {
                            const dataset = context.dataset;
                            const percentage = ((context.raw / dataset.maxValue) * 100).toFixed(1);
                            return `${percentage}% of goal (${dataset.maxValue})`;
                        }
                    }
                }
            }
        }
    });
}

// Weekly Summary Chart
function createWeeklySummaryChart(ctx, weeklyData) {
    return new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                label: 'Habits Completed',
                data: weeklyData.habits,
                borderColor: EcoColors.primary,
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                fill: true,
                tension: 0.4
            }, {
                label: 'Points Earned',
                data: weeklyData.points,
                borderColor: EcoColors.accent,
                backgroundColor: 'rgba(245, 158, 11, 0.1)',
                fill: true,
                tension: 0.4,
                yAxisID: 'y1'
            }]
        },
        options: {
            ...ChartUtils.getResponsiveOptions('Weekly Summary'),
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Habits'
                    }
                },
                y1: {
                    beginAtZero: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Points'
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
}

// Export chart creation functions
window.EcoCharts = {
    ChartUtils,
    EcoColors,
    EcoProgressChart,
    StreakVisualization,
    createImpactChart,
    createCategoryComparisonChart,
    createLeaderboardChart,
    createGoalProgressChart,
    createWeeklySummaryChart
};