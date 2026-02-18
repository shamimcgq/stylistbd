<?php
// header.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>The Eight Shop</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
<link rel="apple-touch-icon" sizes="180x180" href="/ims/favicons/apple-touch-icon.png">
<link rel="icon" type="image/png" sizes="32x32" href="/ims/favicons/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/ims/favicons/favicon-16x16.png">
<link rel="icon" type="image/png" sizes="192x192" href="/ims/favicons/android-chrome-192x192.png">
<link rel="shortcut icon" href="/ims/favicons/favicon.ico">

    <!-- Google Fonts: Inter + Noto Sans Bengali -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600&display=swap"
      rel="stylesheet">

    <!-- Use root-absolute paths so includes don’t break -->
    <link rel="stylesheet" href="/style.css" />

    <!-- Meta Pixel Code -->
    <script>
        !function(f,b,e,v,n,t,s){
          if(f.fbq) return;
          n=f.fbq=function(){ n.callMethod ?
            n.callMethod.apply(n,arguments) : n.queue.push(arguments)
          };
          if(!f._fbq) f._fbq=n;
          n.push=n; n.loaded=!0; n.version='2.0';
          n.queue=[];
          t=b.createElement(e); t.async=!0;
          t.src='https://connect.facebook.net/en_US/fbevents.js';
          s=b.getElementsByTagName(e)[0];
          s.parentNode.insertBefore(t,s)
        }(window, document,'script');

        fbq('init', '1895687071046486');
        fbq('track', 'PageView');
    </script>
    <noscript>
        <img height="1" width="1" style="display:none"
             src="https://www.facebook.com/tr?id=1895687071046486&ev=PageView&noscript=1"/>
    </noscript>
    <!-- End Meta Pixel Code -->
    
    
    
    <!-- Meta Pixel Code -->
    <!--<script>-->
    <!--!function(f,b,e,v,n,t,s)-->
    <!--{if(f.fbq)return;n=f.fbq=function(){n.callMethod?-->
    <!--n.callMethod.apply(n,arguments):n.queue.push(arguments)};-->
    <!--if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';-->
    <!--n.queue=[];t=b.createElement(e);t.async=!0;-->
    <!--t.src=v;s=b.getElementsByTagName(e)[0];-->
    <!--s.parentNode.insertBefore(t,s)}(window, document,'script',-->
    <!--'https://connect.facebook.net/en_US/fbevents.js');-->
    <!--fbq('init', '2022846024942313');-->
    <!--fbq('track', 'PageView');-->
    <!--</script>-->
    <!--<noscript><img height="1" width="1" style="display:none"-->
    <!--src="https://www.facebook.com/tr?id=2022846024942313&ev=PageView&noscript=1"-->
    <!--/></noscript>-->
    <!-- End Meta Pixel Code -->
    

    <!-- Main behavior script -->
    <script src="/script.js" defer></script>
</head>

<body>
    <!-- TOP UTILITY BAR -->
    <div class="top-utility-bar">
        <div class="container top-utility-inner">
          <a href="order-track.php" class="top-btn">
    <span class="top-btn-icon">📦</span>
    <span>Order Track</span>
</a>

<a href="about.php" class="top-btn">
    <span class="top-btn-icon">ℹ️</span>
    <span>About Us</span>
</a>

<a href="contact.php" class="top-btn">
    <span class="top-btn-icon">📞</span>
    <span>Contact</span>
</a>

        </div>
    </div>

    <!-- HEADER -->
    <header>
        <div class="container header-inner">
            <!-- Logo area (left) -->
            <a href="/" class="logo-wrap-link" style="text-decoration: none;">
                <div class="logo-wrap">
                    <img src="/ims/eight_shop.png" alt="The Eight Shop Logo">
                    <div class="logo-text">The Eight Shop</div>
                </div>
            </a>

            <!-- WhatsApp Buy button (middle) -->
            <div class="wa-btn-wrap">
                <a class="wa-btn" href="https://wa.me/8801711590717" target="_blank" rel="noopener">
                    <span class="icon">🟢</span>
                    <span>WhatsApp</span>
                </a>
            </div>

            <!-- Hamburger menu (right) -->
            <button class="hamburger" id="hamburgerBtn" aria-label="Open menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>

        
    </header>

    <!-- SMALL NAV MENU (HAMBURGER) -->
    <div class="nav-overlay" id="navOverlay">
        <nav class="nav-panel">
            <ul>
                <li><a href="/" onclick="closeNav()">Home</a></li>
                <li><a href="/#products" onclick="closeNav()">Products</a></li>
                <li><a href="/#contact" onclick="closeNav()">Help</a></li>
            </ul>
        </nav>
    </div>
