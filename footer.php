<?php
// footer.php — shared footer for medical service
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* Make sure footer stays at bottom */
        body { 
            display: flex;
            flex-direction: column;
            min-height: 100vh; /* full screen height */
            margin: 0;
        }

        .wrapper { 
            flex: 1; /* pushes footer down */
        }

        .footer {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0 0 0;
            margin-top: 50px;
            position: relative;
        }

        .footer::before {
            content: '';
            position: absolute;
            top: -50px;
            left: 0;
            right: 0;
            height: 50px;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1200 120'%3E%3Cpath d='M0,0V46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5C438.64,32.43,512.34,53.67,583,72.05c69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C989.49,25,1113-14.29,1200,52.47V0Z' opacity='.25' fill='%23667eea'/%3E%3Cpath d='M0,0V15.81C13,36.92,27.64,56.86,47.69,72.05,99.41,111.27,165,111,224.58,91.58c31.15-10.15,60.09-26.07,89.67-39.8,40.92-19,84.73-46,130.83-49.67,36.26-2.85,70.9,9.42,98.6,31.56,31.77,25.39,62.32,62,103.63,73,40.44,10.79,81.35-6.69,119.13-24.28s75.16-39,116.92-43.05c59.73-5.85,113.28,22.88,168.9,38.84,30.2,8.66,59,6.17,87.09-7.5,22.43-10.89,48-26.93,60.65-49.24V0Z' opacity='.5' fill='%23667eea'/%3E%3Cpath d='M0,0V5.63C149.93,59,314.09,71.32,475.83,42.57c43-7.64,84.23-20.12,127.61-26.46,59-8.63,112.48,12.24,165.56,35.4C827.93,77.22,886,95.24,951.2,90c86.53-7,172.46-45.71,248.8-84.81V0Z' fill='%23667eea'/%3E%3C/svg%3E") no-repeat;
            background-size: cover;
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .footer-section h3 {
            font-size: 18px;
            margin-bottom: 15px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .footer-section h3::before {
            content: '';
            width: 4px;
            height: 18px;
            background: white;
            border-radius: 2px;
        }

        .footer-section p {
            line-height: 1.6;
            opacity: 0.9;
            margin-bottom: 12px;
            font-size: 14px;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 10px;
        }

        .footer-links a {
            color: white;
            text-decoration: none;
            opacity: 0.9;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .footer-links a::before {
            content: '▸';
            font-size: 12px;
            transition: transform 0.3s ease;
        }

        .footer-links a:hover {
            opacity: 1;
            padding-left: 5px;
        }

        .footer-links a:hover::before {
            transform: translateX(5px);
        }

        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .contact-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            opacity: 0.9;
            font-size: 14px;
        }

        .contact-icon {
            width: 35px;
            height: 35px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .social-links {
            display: flex;
            gap: 12px;
            margin-top: 15px;
        }

        .social-links a {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            font-size: 18px;
            transition: all 0.3s ease;
        }

        .social-links a:hover {
            background: white;
            color: #667eea;
            transform: translateY(-3px);
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.2);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin-top: 8px;
        }

        .footer-bottom {
            background: rgba(0, 0, 0, 0.2);
            padding: 15px 0;
            margin-top: 30px;
            text-align: center;
        }

        .footer-bottom-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .footer-bottom p {
            margin: 0;
            opacity: 0.9;
            font-size: 13px;
        }

        .footer-bottom-links {
            display: flex;
            gap: 20px;
        }

        .footer-bottom-links a {
            color: white;
            text-decoration: none;
            opacity: 0.9;
            font-size: 13px;
            transition: opacity 0.3s ease;
        }

        .footer-bottom-links a:hover {
            opacity: 1;
        }

        @media (max-width: 768px) {
            .footer {
                padding: 30px 0 0 0;
                margin-top: 40px;
            }

            .footer-container {
                grid-template-columns: 1fr;
                gap: 25px;
                padding: 0 20px;
            }

            .footer-bottom-content {
                flex-direction: column;
                text-align: center;
            }

            .footer-bottom-links {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="wrapper">
    
        
    </div>

    <footer class="footer">
        <div class="footer-container">
            <!-- About Section -->
            <div class="footer-section">
                <h3>About Us</h3>
                <p>Providing quality healthcare services 24/7. Your health is our priority. Access professional medical consultation anytime, anywhere.</p>
                <div class="badge">
                    <span>🏆</span>
                    <span>Trusted by 10,000+ patients</span>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="service.php">Our Services</a></li>
                    <li><a href="doctorlist.php">Find a Doctor</a></li>
                </ul>
            </div>

            <!-- Contact Info -->
            <div class="footer-section">
                <h3>Contact Us</h3>
                <div class="contact-info">
                    <div class="contact-item">
                    
                        <div>
                            <strong>Address</strong><br>
                            Address:239 Huay Kaew Rd, Suthep, Mueang Chiang Mai District, Chiang Mai 50200

                        </div>
                    </div>
                    <div class="contact-item">
                    
                        <div>
                            <strong>Email</strong><br>
                           kkamt.cmu@gmil.com
                        </div>
                    </div>
                    <div class="contact-item">
                    
                        <div>
                            <strong>Phone</strong><br>
                            094 703 3998
                        </div>
                    </div>
                </div>
            </div>

            <!-- Emergency & Social -->
            <div class="footer-section">
                <div class="emergency-box">
                    <h4>Ram Hospital Hotline</h4>
                    <p style="margin:0; font-size: 14px; opacity: 0.9;">Available 24/7 </p>
                    <div class="emergency-number">Deal 053-920-330</div>
                </div>
                
                <h3 style="margin-top: 25px;">Follow Us</h3>
                <div class="social-links">
                    <a href="#" title="Facebook">📘</a>
                    <a href="#" title="LinkedIn">🌐</a>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="footer-bottom-content">
                <p>&copy; <?= date('Y') ?> 24/7 Online Medical Service. All rights reserved.</p>
                <div class="footer-bottom-links">
                    <a href="privacy.php">Privacy Policy</a>
                    <a href="terms.php">Terms of Service</a>
                    <a href="disclaimer.php">Medical Disclaimer</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
