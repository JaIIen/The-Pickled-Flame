<?php
session_start();
include 'db_connect.php'; 
include 'header.php';
$cart = $_SESSION['cart'] ?? [];
$grandTotal = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Your Cart - The Pickled Flame</title>
    <link rel="stylesheet" href="styles.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <style>
        /* debugging styles, takes priority in here so keep in this file */
        
        .form-group {
            margin-bottom: 20px;
        }
        

        .form-group label {
            display: block;
            font-weight: 500;
            margin-bottom: 8px;
            color: #333;
        }
        
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            resize: vertical;
            min-height: 80px;
            font-family: inherit;
            transition: border-color 0.2s;
        }

        
        .form-group textarea:focus {
            border-color: #e05f2a;
            outline: none;
        }
        
        .form-group textarea::placeholder {
            color: #999;

        }
    </style>
    </head>
<body>


    <main class="cart-page-content">
        <h1>Your Cart</h1>

        <?php if (empty($cart)): ?>
            <p class="empty-cart-message">Your cart is currently empty. <a href="menu.php">Browse our menu!</a></p>
        <?php else: ?>
            <form id="cart-form"> <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Price</th>
                            <th>Quantity</th>

                         <th>Subtotal</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart as $itemId => $item): ?>
                            <?php
                                $subtotal = $item['price'] * $item['quantity'];
                                $grandTotal += $subtotal;
                            ?>
                            <tr data-item-row-id="<?php echo $itemId; // for js removal ?>">
                                <td class="item-name"><?php echo htmlspecialchars($item['name']); ?></td>
                                <td class="item-price-cell">£<?php echo number_format($item['price'], 2); ?></td>
                            <td class="item-quantity">
                                    <input type="number" class="quantity-input" value="<?php echo $item['quantity']; ?>" 
                                      min="1" data-item-id="<?php echo $itemId; ?>" 
                                           aria-label="Quantity for <?php echo htmlspecialchars($item['name']); ?>">
                                </td>
                                <td class="item-subtotal-cell">£<?php echo number_format($subtotal, 2); ?></td>
                           <td class="item-actions">
                                    <button type="button" class="remove-item-btn" title="Remove item" data-item-id="<?php echo $itemId; ?>">
                                        <i class="fas fa-trash-alt"></i>
                             </button>
                                </td>
                            </tr>
                 <?php endforeach; ?>
                    </tbody>
                </table>
            </form>
            <div class="cart-summary">
                <h3>Total: £<span id="grand-total-amount"><?php echo number_format($grandTotal, 2); ?></span></h3>
                
                <div class="promo-code-section">
                    <div class="form-group">
                        <label for="promo-code">Promo Code:</label>
                  <div class="promo-code-input-group">
                            <input type="text" id="promo-code" placeholder="Enter promo code">
                  <button type="button" id="apply-promo" class="btn-apply">Apply</button>
                        </div>
                        <div id="promo-message" class="promo-message"></div>
                    </div>
     </div>
                
                <div class="delivery-options">
             <h4>Choose your order method:</h4>
                    <div class="delivery-option-container">
                        <label class="delivery-option">
                            <input type="radio" name="delivery-method" value="pickup" id="pickup-option" checked>
                            <span class="option-label">Pickup (Free)</span>
                        </label>
                        <label class="delivery-option">
                     <input type="radio" name="delivery-method" value="delivery" id="delivery-option">
                            <span class="option-label">Delivery (£4.00)</span>
                        </label>
                    </div>
                    
                    <div id="delivery-address-container" style="display: none;">
                        <div class="form-group">
                            <label for="delivery-address">Delivery Address:</label>
                 <textarea id="delivery-address" rows="3" placeholder="Enter your full delivery address"></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
             <label for="order-notes">Special Instructions:</label>
                    <textarea id="order-notes" name="notes" rows="3" placeholder="Add any special instructions for your order (e.g., allergies, 'no cheese', etc.)"></textarea>
                </div>
            </div>
            <div class="cart-actions">
                <button class="checkout-btn">Proceed to Checkout</button>
                                    </div>
        <?php endif; ?>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // intialise cart view
            updateCartView();

            // event listeners for quantity inputs
            document.querySelectorAll('.quantity-input').forEach(input => {
                input.addEventListener('change', function() {
             const itemId = this.dataset.itemId;
                    const newQuantity = parseInt(this.value, 10);
                    handleQuantityUpdate(itemId, newQuantity);
                });
            });

            // event listeners for remove buttons
            document.querySelectorAll('.remove-item-btn').forEach(button => {
         button.addEventListener('click', function() {
                    const itemId = this.dataset.itemId;
                    handleRemoveItem(itemId);
                });
            });

            // delivery method handling
            const pickupOption = document.getElementById('pickup-option');
            const deliveryOption = document.getElementById('delivery-option');
     const deliveryAddressContainer = document.getElementById('delivery-address-container');
            const grandTotalElement = document.getElementById('grand-total-amount');
            
            // store the original  total
          
          let originalGrandTotal = parseFloat(grandTotalElement.textContent);
            const DELIVERY_FEE = 4.00;

         function updateDeliveryOption() {
         if (deliveryOption.checked) {
                    deliveryAddressContainer.style.display = 'block';
                    grandTotalElement.textContent = (originalGrandTotal + DELIVERY_FEE).toFixed(2);
                } else {
                    deliveryAddressContainer.style.display = 'none';
                    grandTotalElement.textContent = originalGrandTotal.toFixed(2);
        }
            }
     
     pickupOption.addEventListener('change', updateDeliveryOption);
            deliveryOption.addEventListener('change', updateDeliveryOption);

            // promo code handling
            const promoInput = document.getElementById('promo-code');
            const applyPromoBtn = document.getElementById('apply-promo');
       const promoMessage = document.getElementById('promo-message');
            
            let appliedPromoCode = null;
            let originalTotal = parseFloat(grandTotalElement.textContent);
            
            async function applyPromoCode() {
                const promoCode = promoInput.value.trim();
                if (!promoCode) {
           promoMessage.textContent = 'Please enter a promo code';
                    promoMessage.className = 'promo-message error';
               return;
                }
                
                   try {
                    const response = await fetch('cart_handler.php', {
                        method: 'POST',
                        headers: {
                     'Content-Type': 'application/x-www-form-urlencoded',
                 },
                        body: `action=validate_promo&promo_code=${encodeURIComponent(promoCode)}`
                    });
                    
               if (!response.ok) throw new Error('Network response was not ok');
                            const data = await response.json();
                    
                    if (data.status === 'success') {
                   // reset promo
                        if (appliedPromoCode) {
                            grandTotalElement.textContent = originalTotal.toFixed(2);
                        }
                        
                        // new promo
                        const discount = data.discount;
                        const newTotal = originalTotal - discount;
                     grandTotalElement.textContent = newTotal.toFixed(2);
                        
                        appliedPromoCode = promoCode;
                 promoMessage.textContent = `Promo code applied! You saved £${discount.toFixed(2)}`;
                 promoMessage.className = 'promo-message success';
                     
                        // diable input and button
                        promoInput.disabled = true;
                     applyPromoBtn.disabled = true;
                    } else {
                        promoMessage.textContent = data.message || 'Invalid promo code';
                        promoMessage.className = 'promo-message error';
                    }
                } catch (error) {
                    console.error('Error:', error);
              promoMessage.textContent = 'Error applying promo code. Please try again.';
                    promoMessage.className = 'promo-message error';
                }
            }
            
      applyPromoBtn.addEventListener('click', applyPromoCode);
            promoInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    applyPromoCode();
                }
            });

            // checkout handling
            const checkoutBtn = document.querySelector('.checkout-btn');
            if (checkoutBtn) {
                checkoutBtn.addEventListener('click', async function(e) {
              e.preventDefault();
                    
                    const deliveryMethod = document.querySelector('input[name="delivery-method"]:checked').value;
                    const notes = document.getElementById('order-notes').value;
              const formData = new FormData();
                    
                    formData.append('action', 'save_delivery_info');
               formData.append('delivery_method', deliveryMethod);
                    formData.append('notes', notes);
                    
                    if (deliveryMethod === 'delivery') {
                   const deliveryAddress = document.getElementById('delivery-address').value;
                        if (!deliveryAddress.trim()) {
                            alert('Please enter a delivery address.');
                return;
            }
                        formData.append('delivery_address', deliveryAddress);
                    }
                    
               try {
                        const response = await fetch('cart_handler.php', {
                            method: 'POST',
                            body: formData
                        });
                  
                        if (!response.ok) throw new Error('Network response was not ok');
          const data = await response.json();
                        
          if (data.status === 'success') {
                            window.location.href = 'checkout.php';
                    } else {
                            alert(data.message || 'Error saving delivery information');
                }
            } catch (error) {
                console.error('Error:', error);
                        alert('Error saving delivery information. Please try again.');
            }
                });
            }
        });

        // cart update funcs
        async function handleQuantityUpdate(itemId, newQuantity) {
            if (newQuantity < 1) {
                handleRemoveItem(itemId);
                return;
            }

            const formData = new FormData();
     formData.append('action', 'update_quantity');
            formData.append('item_id', itemId);
            formData.append('quantity', newQuantity);

            try {
           const response = await fetch('cart_handler.php', {
                    method: 'POST',
                    body: formData
                });
                if (!response.ok) throw new Error(`HTTP error! ${response.status}`);
        const data = await response.json();

                if (data.status === 'success') {
                    const row = document.querySelector(`tr[data-item-row-id="${itemId}"]`);
                    if (row) {
                        const price = parseFloat(row.querySelector('.item-price-cell').textContent.replace('£', ''));
            row.querySelector('.item-subtotal-cell').textContent = `£${(price * newQuantity).toFixed(2)}`;
            }
                    if (grandTotalElement) grandTotalElement.textContent = data.grand_total;
            updateCartView();
                } else {
                    alert('Error updating quantity: ' + data.message);
                    location.reload();
                }
            } catch (error) {
     console.error('Error updating quantity:', error);
                alert('Could not update quantity. Please try again.');
                location.reload();
            }
     }

        async function handleRemoveItem(itemId) {
            if (!confirm('Are you sure you want to remove this item from your cart?')) {
                return;
      }

            const formData = new FormData();
    formData.append('action', 'remove_item');
            formData.append('item_id', itemId);

            try {
                const response = await fetch('cart_handler.php', {
                    method: 'POST',
                    body: formData
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! ${response.status}`);
                }
                
       const data = await response.json();

                if (data.status === 'success') {
                    // remove the row from the table
                    const row = document.querySelector(`tr[data-item-row-id="${itemId}"]`);
                 if (row) {
                        row.remove();
                    }
                    
                    // update the *grand* total
                    const grandTotalElement = document.getElementById('grand-total-amount');
                    if (grandTotalElement) {
                        grandTotalElement.textContent = data.grand_total;
                    }
                    
                    // update cart view
                    updateCartView();

                    // reload page if cart empty
                    if (data.item_count === 0) {
                        location.reload();
              }
                } else {
                    console.error('Error removing item:', data.message);
                    // only show error if item wasnt removed
                    const row = document.querySelector(`tr[data-item-row-id="${itemId}"]`);
                    if (row) {
                    alert('Error removing item: ' + data.message);
                    }
                }
            } catch (error) {
                console.error('Error removing item:', error);
               
                const row = document.querySelector(`tr[data-item-row-id="${itemId}"]`);
          if (row) {
                alert('Could not remove item. Please try again.');
            }
        }
        }

        async function updateCartView() {
            try {
                const response = await fetch('cart_handler.php?action=get_cart_data');
                if (!response.ok) throw new Error(`HTTP error! ${response.status}`);
                const data = await response.json();

                if (data.status === 'success') {
                    // update cart count (in nav)
                    const cartCountElement = document.getElementById('cart-item-count');
               if (cartCountElement) {
                        cartCountElement.textContent = data.item_count;
                    }

                    // update mini cart if it exists
                    const miniCartDropdown = document.getElementById('mini-cart-dropdown');
                    if (miniCartDropdown) {
                   const miniCartItems = miniCartDropdown.querySelector('.mini-cart-items');
                        const miniCartTotal = miniCartDropdown.querySelector('.mini-cart-total-amount');
                        
                     if (miniCartItems && miniCartTotal) {
                            miniCartItems.innerHTML = '';
                            data.items.forEach(item => {
                           miniCartItems.innerHTML += `
                               <div class="mini-cart-item">
                                        <span class="mini-cart-item-name">${item.name}</span>
                                  <span class="mini-cart-item-quantity">x${item.quantity}</span>
                                        <span class="mini-cart-item-price">£${item.subtotal}</span>
                                    </div>
                                `;
                     });
                            miniCartTotal.textContent = `£${data.grand_total}`;
              }
                    }
                }
      } catch (error) {
          console.error('Error updating cart view:', error);
            }
        }
    </script>
</body>
</html>