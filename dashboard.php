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
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<div class='row'>
  <div class='col-md-8'>
    <div class='card mb-3'>
      <div class='card-body'>
        <h4 class='menu-title'>Menu</h4>
        <div class='row'>
          <?php foreach($products as $p): ?>
          <div class='col-md-3'>
            <div class='card product-card mb-3'>
              <?php if($p['image'] && file_exists($p['image'])): ?>
                <img src='<?=htmlspecialchars($p['image'])?>' class='card-img-top' alt='<?=htmlspecialchars($p['name'])?>'>
              <?php else: ?>
                <img src='https://via.placeholder.com/300x160?text=No+Image' class='card-img-top'>
              <?php endif; ?>
              <div class='card-body'>
                <h5 class='card-title'><?=htmlspecialchars($p['name'])?></h5>
                <p class='card-text'><strong><?=number_format($p['price'],2)?> PHP</strong></p>
                <input type='number' class='form-control mb-2 qty' min='1' value='1' data-id='<?= $p['id'] ?>' />
                <button class='btn btn-primary add-order' data-id='<?= $p['id'] ?>' data-name='<?=htmlspecialchars($p['name'],ENT_QUOTES)?>' data-price='<?= $p['price'] ?>'>Add to order</button>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <div class='col-md-4'>
    <div class='card order-panel mb-3'>
      <div class='card-body'>
        <h4>Ordered Items</h4>
        <div id='cart-items'></div>
        <hr>
        <h5>Total: <span id='total'>0.00</span> PHP</h5>
        <div class='mb-2'>
          <input type='number' id='payment' class='form-control' placeholder='Payment amount' />
        </div>
        <div class='d-grid'>
          <button id='pay' class='btn btn-success'>Pay!</button>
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
let cart = {};

function renderCart(){
  const container = $('#cart-items');
  container.empty();
  let total = 0;
  for(const id in cart){
    const it = cart[id];
    total += it.price * it.qty;
    container.append(`<div class='card mb-2'><div class='card-body d-flex justify-content-between align-items-center'><div><strong>${it.name}</strong><div class='text-success'>Qty: ${it.qty}</div></div><div>${(it.price*it.qty).toFixed(2)} PHP</div></div></div>`);
  }
  $('#total').text(total.toFixed(2));
}

$(document).on('click','.add-order', function(){
  const id = $(this).data('id');
  const price = parseFloat($(this).data('price'));
  const name = $(this).data('name');
  const qty = parseInt($(`.qty[data-id='${id}']`).val()) || 1;
  if(cart[id]) cart[id].qty += qty; else cart[id] = {id, name, price, qty};
  renderCart();
});

$('#pay').on('click', function(){
  const payment = parseFloat($('#payment').val());
  const total = parseFloat($('#total').text());
  
  if(Object.keys(cart).length === 0){ 
    Swal.fire({
      icon: 'warning',
      title: 'Cart Empty',
      text: 'Your cart is empty. Please add items before paying.'
    });
    return;
  }
  
  if(isNaN(payment)){ 
    Swal.fire({
      icon: 'error',
      title: 'Payment Required',
      text: 'Please enter a valid payment amount.'
    });
    return;
  }
  
  if(payment < total){ 
    Swal.fire({
      icon: 'error',
      title: 'Insufficient Payment',
      text: `Payment amount (${payment} PHP) is less than total (${total} PHP).`
    });
    return;
  }

  const payload = {items: cart, payment: payment};
  $.ajax({
    url: 'create_order.php',
    method: 'POST',
    data: {payload: JSON.stringify(payload)},
    success: function(res){
      try{
        const data = JSON.parse(res);
        if(data.success){ 
          Swal.fire({
            icon: 'success',
            title: 'Order Successful!',
            html: `Thank you for your order!<br>Change: <b>${(payment - total).toFixed(2)} PHP</b>`,
            confirmButtonText: 'Continue'
          }).then((result) => {
            cart = {};
            renderCart();
            $('#payment').val('');
          });
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Order Failed',
            text: data.error || 'An error occurred while processing your order.'
          });
        }
      } catch(e) { 
        Swal.fire({
          icon: 'error',
          title: 'Unexpected Response',
          text: 'There was an issue processing the server response.'
        });
      }
    },
    error: function() {
      Swal.fire({
        icon: 'error',
        title: 'Request Failed',
        text: 'Unable to connect to the server. Please try again.'
      });
    }
  });
});
</script>

<?php include 'footer.php'; ?>