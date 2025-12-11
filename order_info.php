<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Order Information - The Pickled Flame</title>
    <link rel="stylesheet" href="styles.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
</head>
<body>
<?php include 'header.php'; ?>

<main class="order-info-page">
    <div class="order-info-container">
        <h1>How to Order</h1>
        
        <div class="order-steps">
            <div class="step">
               <div class="step-number">1</div>
                <div class="step-content">
              
                <h2>Browse Our Menu</h2>
                    <p>Start by exploring our delicious menu items. You can filter by category or use the search bar to find your favorites.</p>
                    <a href="menu.php" class="btn-primary">View Menu</a>
                </div>
            </div>

            <div class="step">
                <div class="step-number">2</div>
                <div class="step-content">
                    <h2>Add Items to Cart</h2>
           
           
                    <p>Select your desired items and add them to your cart. You can adjust quantities and review your selections at any time.</p>
                </div>
            </div>

            <div class="step">
                <div class="step-number">3</div>
                <div class="step-content">
                    <h2>Choose Delivery or Pickup</h2>
                    <p>When you're ready to order, you can choose between:</p>
                    <ul>
                        <li><strong>Delivery:</strong> We'll bring your order right to your door</li>
           
           
                        <li><strong>Pickup:</strong> Collect your order from our restaurant</li>
                    </ul>
                </div>
            </div>

            <div class="step">
                <div class="step-number">4</div>
                <div class="step-content">
                    <h2>Complete Your Order</h2>
                    <p>Review your order, select your preferred payment method, and complete your purchase. We accept various payment options including credit/debit cards, Apple Pay and PayPal.</p>
            
            
            
                </div>
            </div>
        </div>

        <div class="delivery-info">
            <h2>Delivery Information</h2>
            <div class="info-grid">
                <div class="info-card">
                    <i class="fas fa-clock"></i>
                    <h3>Delivery Times</h3>
               <p>Delivery is available during our opening hours:</p>
                    <p>Monday - Sunday: 12pm - 10pm</p>
                </div>

                <div class="info-card">
                  <i class="fas fa-map-marker-alt"></i>
                    <h3>Delivery Area</h3>
                    <p>We deliver within a 3-mile radius of our restaurant in Heath, Cardiff.</p>
             
                </div>

                <div class="info-card">
                    <i class="fas fa-utensils"></i>
                    <h3>Pickup</h3>
          
                    <p>Orders are typically ready for pickup within 30-45 minutes.</p>
                </div>
            </div>
        </div>

        <div class="cta-section">
            <h2>Ready to Order?</h2>
            <p>Start by browsing our menu and adding items to your cart.</p>
            <a href="menu.php" class="btn-primary">View Menu</a>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
</body>
</html> 