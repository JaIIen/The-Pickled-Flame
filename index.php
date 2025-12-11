<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>The Pickled Flame</title>
  <link rel="stylesheet" href="styles.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
</head>
<body>

 <?php include 'header.php';  ?>


  <section class="main-content">
    <div class="main-text">

            <p class="small">Hungry?</p>
            <h1>We've Got Something<br>for Everyone!</h1>
      <p class="sub">Pickup / Delivery available!</p>
          <button class="cta-btn">Check out our Menu</button>
          </div>
 
    </div>
    <div class="main-img">
        
      <img src="https://images.unsplash.com/photo-1600891964599-f61ba0e24092" alt="Delicious food"/>
    </div>
  </section>




<script>
    // hamburger menu toggle
    function toggleMenu() {
        const nav = document.getElementById('navLinks');
        nav.classList.toggle('active'); 
    }

    // accordion toggle for menu.php
    const categoryToggles = document.querySelectorAll('.category-toggle');
    categoryToggles.forEach(toggle => {
        toggle.addEventListener('click', () => {
            toggle.classList.toggle('active');
          const content = toggle.nextElementSibling;
          content.classList.toggle('show');
        });
    });

    // featured image for menu
    const menuItems = document.querySelectorAll('.menu-item'); 
   const featuredImage = document.getElementById('featured-image');
 const featuredImageName = document.getElementById('featured-image-name');
     const defaultFeaturedImageUrl = 'images/default_food.jpg';

    if (featuredImage) { 
        if(featuredImage.src.endsWith('beef_burger.jpg')) { // sets default for beef burger
            featuredImage.src = defaultFeaturedImageUrl;
        }
        menuItems.forEach(item => {
            item.addEventListener('mouseover', () => {
         const imageUrl = item.getAttribute('data-image');
        const itemName = item.getAttribute('data-name'); 
                featuredImage.src = (imageUrl && imageUrl !== 'null' && imageUrl !== '') ? imageUrl : defaultFeaturedImageUrl;
        if(featuredImageName) {
                   featuredImageName.textContent = itemName || '';
           }
    });
        });
    }


    // for live search filter on menu.php
    const searchBar = document.getElementById('search-bar');
    const allMenuItemsForSearch = document.querySelectorAll('.menu-list .menu-item'); // Renamed to avoid conflict
    const allCategorySectionsForSearch = document.querySelectorAll('.menu-list .category-section'); // Renamed
 const noResultsMessage = document.getElementById('no-results');

    if (searchBar) { 
        searchBar.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase().trim();
         let visibleItemsCount = 0;
            allCategorySectionsForSearch.forEach(section => {
                const itemsInCategory = section.querySelectorAll('.menu-item');
            let categoryHasVisibleItems = false;
               itemsInCategory.forEach(item => {
                    const nameElement = item.querySelector('h4');
                   const descriptionElement = item.querySelector('.description');
                const name = nameElement ? nameElement.textContent.toLowerCase() : '';
                   const description = descriptionElement ? descriptionElement.textContent.toLowerCase() : '';
                const isMatch = name.includes(searchTerm) || description.includes(searchTerm);

           if (isMatch) {
                item.classList.remove('hidden');
                 categoryHasVisibleItems = true;
                        visibleItemsCount++;
                    } else {
                item.classList.add('hidden');
         }
          });
          if (categoryHasVisibleItems) {
                    section.classList.remove('hidden');
                } else {
               section.classList.add('hidden');
        }
          });
            if (noResultsMessage) {
                noResultsMessage.style.display = (visibleItemsCount === 0 && searchTerm !== '') ? 'block' : 'none';
            }
 });
    }

    // shoppping cart func
    const cartItemCountElement = document.getElementById('cart-item-count');
    const miniCartDropdown = document.getElementById('mini-cart-dropdown');
    const miniCartTotalAmountElement = document.getElementById('mini-cart-total-amount'); // By ID, can be global

    let miniCartItemsContainer;
 let emptyMiniCartMessage;
    let miniCartTotalElement; 
    let miniCartViewBtn;

    function updateCartIcon(count) {
        if (cartItemCountElement) {
            cartItemCountElement.textContent = count;
        }
    }

    async function updateCartView() {
        console.log("updateCartView called");
        if (!miniCartDropdown) {

            if (cartItemCountElement) { 
                 try {
                    const response = await fetch('cart_handler.php?action=get_cart_data');
            if (response.ok) {
                        const data = await response.json();
                        if (data.status === 'success') updateCartIcon(data.item_count);
             }
                 } catch(e) { console.error("Error fetching cart count for icon only:", e); }
            }
            console.error("Mini cart dropdown element ('mini-cart-dropdown') NOT FOUND!");
            return;
        }

        // initialise mincart
       miniCartItemsContainer = miniCartDropdown.querySelector('.mini-cart-items');
        emptyMiniCartMessage = miniCartDropdown.querySelector('.empty-mini-cart');
        miniCartTotalElement = miniCartDropdown.querySelector('.mini-cart-total');
      miniCartViewBtn = miniCartDropdown.querySelector('.mini-cart-view-btn');

        if (!miniCartItemsContainer || !emptyMiniCartMessage || !miniCartTotalElement || !miniCartTotalAmountElement || !miniCartViewBtn) {
            console.error("One or more essential child elements of the mini-cart dropdown were not found. Check HTML structure and class/ID names.");
    if (emptyMiniCartMessage) {
              emptyMiniCartMessage.textContent = 'Error displaying cart contents.';
                 emptyMiniCartMessage.style.display = 'block';
            }
            if (miniCartTotalElement) miniCartTotalElement.style.display = 'none';
       if (miniCartViewBtn) miniCartViewBtn.style.display = 'none';
            return;
        }

        try {
            const response = await fetch('cart_handler.php?action=get_cart_data');
      console.log("updateCartView fetch response status:", response.status);
            if (!response.ok) {
         console.error("updateCartView fetch response NOT OK:", response);
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();
            console.log("updateCartView data received:", data);

            if (data.status === 'success') {
                updateCartIcon(data.item_count);
           miniCartItemsContainer.innerHTML = '';

              if (data.item_count > 0 && data.items) {
                    emptyMiniCartMessage.style.display = 'none';
                    miniCartTotalElement.style.display = 'block';
            miniCartViewBtn.style.display = 'block';
                    data.items.forEach(item => {
                   const itemDiv = document.createElement('div');
                        itemDiv.classList.add('mini-cart-item');
                        itemDiv.innerHTML = `
                       <span class="item-name" title="${item.name}">${item.name}</span>
                            <span class="item-qty">Qty: ${item.quantity}</span>
                      <span class="item-price">£${item.subtotal}</span>
                        `;
                        miniCartItemsContainer.appendChild(itemDiv);
                    });
                    miniCartTotalAmountElement.textContent = data.grand_total;
                } else {
          emptyMiniCartMessage.style.display = 'block';
                    miniCartTotalElement.style.display = 'none';
                    miniCartViewBtn.style.display = 'none';
                    miniCartTotalAmountElement.textContent = '0.00';
                }
            } else {
                console.error('Error in updateCartView (data.status not success):', data.message);
                emptyMiniCartMessage.textContent = 'Could not load cart.';
                emptyMiniCartMessage.style.display = 'block';
         miniCartTotalElement.style.display = 'none';
                miniCartViewBtn.style.display = 'none';
            }
        } catch (error) {
            console.error('Catch block error in updateCartView:', error);
      if(emptyMiniCartMessage) {
                emptyMiniCartMessage.textContent = 'Error loading cart data.';
                emptyMiniCartMessage.style.display = 'block';
            }
            if(miniCartTotalElement) miniCartTotalElement.style.display = 'none';
       if(miniCartViewBtn) miniCartViewBtn.style.display = 'none';
        }
    }

    // menu.php add to cart func
    const addToCartButtons = document.querySelectorAll('.add-to-cart-btn');
    console.log("Found addToCartButtons on this page:", addToCartButtons.length);

    addToCartButtons.forEach(button => {
        button.addEventListener('click', async function() {
            console.log("Add to Cart button clicked for item ID:", this.dataset.itemId);
     const itemId = this.dataset.itemId;
            const itemName = this.dataset.itemName;
     const itemPrice = this.dataset.itemPrice;

            const originalText = this.innerHTML;
            this.innerHTML = 'Adding...';
     this.disabled = true;

            const formData = new FormData();
            formData.append('action', 'add');
      formData.append('item_id', itemId);
      formData.append('item_name', itemName);
            formData.append('item_price', itemPrice);

            try {
         const response = await fetch('cart_handler.php', {
                    method: 'POST',
                    body: formData
                });
                console.log("Add to Cart fetch response status:", response.status);
                if (!response.ok) {
             console.error("Add to Cart fetch response NOT OK:", response);
              throw new Error(`HTTP error, status: ${response.status}`);
                }
                const data = await response.json();
                console.log("Add to Cart data received:", data);

                if (data.status === 'success') {
                    console.log("Calling updateCartView from Add to Cart success");
                    updateCartView();
                    
              this.innerHTML = '<i class="fas fa-check"></i> Added!';
                    this.classList.add('added');
                    setTimeout(() => {
                  this.innerHTML = originalText;
                        this.classList.remove('added');
                        this.disabled = false;
                    }, 1500);
                } else {
                    console.error('Error adding to cart (data.status not success):', data.message);
                    this.innerHTML = originalText;
                    this.disabled = false;
                    alert('Error: ' + data.message);
        }
            } catch (error) {
          console.error('Catch block error in Add to Cart:', error);
                this.innerHTML = originalText;
                this.disabled = false;
                alert('Could not add item to cart. Please try again.');
            }
        });
    });

    // intialise cart view when the page loads
    document.addEventListener('DOMContentLoaded', () => {
 console.log("DOMContentLoaded - calling updateCartView");
        updateCartView();


        const ctaButton = document.querySelector('.cta-btn');
      
        if (ctaButton && window.location.pathname.includes('index.php')) { 

            
            ctaButton.addEventListener('click', function() {
                window.location.href = 'menu.php';
            });
        }

            const logoutLinkDropdown = document.getElementById('logout-link-dropdown');
   
            if (logoutLinkDropdown) {
        logoutLinkDropdown.addEventListener('click', function(event) {
            event.preventDefault(); 
            if (confirm("Are you sure you want to logout?")) {
                window.location.href = 'logout.php'; 
            }
        });
    }
    });
</script>
</body>
</html>
