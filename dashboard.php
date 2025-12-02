<?php
require 'auth.php';
require_login();
// Only admins access POS; superadmins could also use it but typically admin role is cashier. test change 
if ($_SESSION['role']!='admin' && $_SESSION['role']!='superadmin') { die('Access denied'); }
require 'db.php';
// fetch products
$products = $pdo->query('SELECT p.*, u.username as added_by_user FROM products p LEFT JOIN users u ON p.added_by = u.id ORDER BY p.id DESC')->fetchAll();
include 'header.php';
?>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<div class='row' x-data="posSystem()">
  <div class='col-md-8'>
    <div class='card mb-3'>
      <div class='card-body'>
        <h4 class='menu-title'>Menu</h4>
        <div class='row'>
          <template x-for="product in products" :key="product.id">
            <div class='col-md-3'>
              <div class='card product-card mb-3'>
                <template x-if="product.image && product.imageExists">
                  <img :src="product.image" class='card-img-top' :alt="product.name">
                </template>
                <template x-if="!product.image || !product.imageExists">
                  <img src='https://via.placeholder.com/300x160?text=No+Image' class='card-img-top'>
                </template>
                <div class='card-body'>
                  <h5 class='card-title' x-text="product.name"></h5>
                  <p class='card-text'><strong x-text="product.price.toFixed(2) + ' PHP'"></strong></p>
                  <input type='number' class='form-control mb-2' min='1' x-model.number="product.tempQty" />
                  <button class='btn btn-primary' @click="addToCart(product)">Add to order</button>
                </div>
              </div>
            </div>
          </template>
        </div>
      </div>
    </div>
  </div>

  <div class='col-md-4'>
    <div class='card order-panel mb-3'>
      <div class='card-body'>
        <h4>Ordered Items</h4>
        <div id='cart-items'>
          <template x-for="item in cartItems" :key="item.id">
            <div class='card mb-2'>
              <div class='card-body d-flex justify-content-between align-items-center'>
                <div>
                  <strong x-text="item.name"></strong>
                  <div class='text-success' x-text="'Qty: ' + item.qty"></div>
                </div>
                <div x-text="(item.price * item.qty).toFixed(2) + ' PHP'"></div>
              </div>
            </div>
          </template>
        </div>
        <hr>
        <h5>Total: <span x-text="total.toFixed(2)"></span> PHP</h5>
        <div class='mb-2'>
          <input type='number' x-model.number="payment" class='form-control' placeholder='Payment amount' />
        </div>
        <div class='d-grid'>
          <button @click="validateAndPay()" class='btn btn-success'>Pay!</button>
        </div>
      </div>
    </div>
    <?php if($_SESSION['role']=='superadmin'): ?>
      <a href='users.php' class='btn btn-secondary w-100 mb-2'>Manage Users</a>
    <?php endif; ?>
    <a href='products.php' class='btn btn-secondary w-100 mb-2'>Manage Products</a>
    <a href='reports.php' class='btn btn-secondary w-100'>Reports</a>
  </div>
</div>

<script>
function posSystem() {
  return {
    cart: {},
    payment: '',
    products: <?php echo json_encode($products); ?>,
    
    init() {
      // Initialize tempQty for each product
      this.products.forEach(product => {
        product.tempQty = 1;
        product.imageExists = true;
      });
    },
    
    get cartItems() {
      return Object.values(this.cart);
    },
    
    get total() {
      return this.cartItems.reduce((sum, item) => sum + (item.price * item.qty), 0);
    },
    
    addToCart(product) {
      const qty = product.tempQty || 1;
      if(this.cart[product.id]) {
        this.cart[product.id].qty += qty;
      } else {
        this.cart[product.id] = {
          id: product.id, 
          name: product.name, 
          price: parseFloat(product.price), 
          qty: qty
        };
      }
    },
    
    validateAndPay() {
      if(this.cartItems.length === 0) {
        Swal.fire({
          icon: 'warning',
          title: 'Cart Empty',
          text: 'Your cart is empty. Please add items before paying.'
        });
        return;
      }
      
      const paymentAmount = parseFloat(this.payment);
      if(isNaN(paymentAmount)) {
        Swal.fire({
          icon: 'error',
          title: 'Payment Required',
          text: 'Please enter a valid payment amount.'
        });
        return;
      }
      
      if(paymentAmount < this.total) {
        Swal.fire({
          icon: 'error',
          title: 'Insufficient Payment',
          text: `Payment amount (${paymentAmount.toFixed(2)} PHP) is less than total (${this.total.toFixed(2)} PHP).`
        });
        return;
      }
      
      this.processPayment(paymentAmount);
    },
    
    async processPayment(paymentAmount) {
      const payload = {items: this.cart, payment: paymentAmount};
      
      try {
        const response = await fetch('create_order.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/x-www-form-urlencoded'},
          body: 'payload=' + encodeURIComponent(JSON.stringify(payload))
        });
        
        const data = await response.json();
        
        if(data.success) {
          await Swal.fire({
            icon: 'success',
            title: 'Order Successful!',
            html: `Thank you for your order!<br>Change: <b>${(paymentAmount - this.total).toFixed(2)} PHP</b>`,
            confirmButtonText: 'Continue'
          });
          
          this.cart = {};
          this.payment = '';
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Order Failed',
            text: data.error || 'An error occurred while processing your order.'
          });
        }
      } catch(error) {
        Swal.fire({
          icon: 'error',
          title: 'Request Failed',
          text: 'Unable to connect to the server. Please try again.'
        });
      }
    }
  }
}
</script>

<?php include 'footer.php'; ?>