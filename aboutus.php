<?php
// about.php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - 24/7 Online Medical Service</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            background: #f5f7fa;
            color: #2d3748;
        }

        .main-content {
            flex: 1;
            width: 100%;
        }

        /* About Section */
        .about-section {
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            padding: 60px 20px;
            flex-wrap: wrap;
        }

        .about-image {
            flex: 1;
            min-width: 300px;
            text-align: center;
        }

        .about-image img {
            width: 100%;
            max-width: 700px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .about-container {
            flex: 1;
            min-width: 300px;
            max-width: 600px;
            margin-left: 40px;
        }

        .about-container h2 {
            font-size: 32px;
            color: #2d3748;
            margin-bottom: 25px;
        }

        .about-container p {
            font-size: 18px;
            color: #4a5568;
            line-height: 1.8;
            margin-bottom: 20px;
        }

        .tagline {
            font-style: italic;
            color: #667eea;
            margin-top: 20px;
            font-size: 18px;
        }

        /* Team Section */
        .team-section {
            background: linear-gradient(to bottom, #f8f9fa, white);
            padding: 60px 20px;
            text-align: center;
        }

        .team-section h2 {
            font-size: 32px;
            color: #2d3748;
            margin-bottom: 40px;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            justify-content: center;
            max-width: 1100px;
            margin: 0 auto;
        }

        /* second row for last two members */
        .team-grid.second-row {
            grid-template-columns: repeat(2, 1fr);
            margin-top: 25px;
        }

        .team-card {
            background: white;
            padding: 30px 20px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .team-card img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 15px;
        }

        .team-card h3 {
            color: #667eea;
            font-size: 18px;
            margin-bottom: 5px;
        }

        .team-card p {
            color: #4a5568;
            font-size: 14px;
            margin: 0;
        }

        /* Biography Popup */
        .bio-popup {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(102,126,234,0.95);
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            opacity: 0;
            transform: scale(0.9);
            transition: all 0.3s ease;
            border-radius: 15px;
        }

        .team-card:hover .bio-popup {
            opacity: 1;
            transform: scale(1);
        }

        .bio-popup h4 {
            margin-bottom: 10px;
            font-size: 18px;
        }

        .bio-popup p {
            font-size: 14px;
            line-height: 1.6;
            text-align: center;
            color:white;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .about-section {
                flex-direction: column;
                text-align: center;
            }

            .about-container {
                margin-left: 0;
            }

            .team-grid {
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            }

            .team-grid.second-row {
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            }
        }
    </style>
</head>
<body>
    <?php include 'nav.php'; ?>

    <main class="main-content">
        <!-- About Section -->
        <section class="about-section">
            <div class="about-image">
                <img src="image/19.jpg" alt="Our Team Group Photo">
            </div>
            <div class="about-container">
                <h2>Who We Are</h2>
                <p>
                    Welcome to <strong>24/7 Online Medical Service</strong> — a trusted telemedicine platform built to make healthcare simple, fast, and accessible for every CAMT international student, anytime.
                </p>
                <p>
                    We understand that students and busy individuals often face challenges like long hospital queues, late-night health concerns, or even language barriers. That’s why we created a digital clinic that connects you with doctors instantly through secure video consultations, online prescriptions, and multilingual support.
                </p>
                <p class="tagline">✨ Your health matters, day and night — and we’re here to support you whenever you need it most.</p>
            </div>
        </section>

        <!-- Team Section -->
        <section class="team-section">
            <h2>Our Team</h2>
           

            <div class="team-grid">
                <div class="team-card">
                    <img src="image/26.jpg" alt="Dr. Anna Smith">
                    <h3>Naw Ka Nyaw Mu</h3>
                    <p>MMIT, 3rd Year</p>
                    <div class="bio-popup">
                        <h4>Dr. Anna Smith</h4>
                        <p> “A healthy system, like a healthy body, needs strong support inside.” </p>
                    </div>
                </div>

                <div class="team-card">
                    <img src="image/27.jpg" alt="Dr. John Lee">
                    <h3>Ketong Jin</h3>
                    <p>MMIT, 4th Year</p>
                    <div class="bio-popup">
                        <h4>Ketong Jin</h4>
                        <p>“Well-being starts with balance — in life and in design.” </p>
                    </div>
                </div>

                <div class="team-card">
                    <img src="image/25.jpg" alt="Dr. Maria Chen">
                    <h3>Seint San Yay</h3>
                    <p>MMIT, 3rd Year</p>
                    <div class="bio-popup">
                        <h4>Seint San Yay</h4>
                        <p> “Good design heals confusion — just like good care heals pain.” </p>
                    </div>
                </div>
            </div>

            <div class="team-grid second-row">
                <div class="team-card">
                    <img src="image/toe.jpg" alt="Dr. David Kim">
                    <h3>Toe Min Yu</h3>
                    <p>MMIT, 3rd Year</p>
                    <div class="bio-popup">
                        <h4>Toe Min Yu</h4>
                        <p>“Healthy minds create healthy ideas.” </p>
                    </div>
                </div>

                <div class="team-card">
                    <img src="image/28.jpg" alt="Dr. Emily Clark">
                    <h3>Phu Thet Yi Paing</h3>
                    <p>MMIT, 3rd Year</p>
                    <div class="bio-popup">
                        <h4>Phu Thet Yi Paing</h4>
                        <p> “Spreading knowledge is the best way to care for others.” </p>
                </div>
            </div>
        
            
        </section>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
