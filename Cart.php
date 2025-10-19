<?php 
session_start();
require_once "Database.php";
require_once "CartClass.php";

if (!isset($_SESSION['user_id'])) header("Location: login.php");

$db = (new Database())->connect();
$cart = new Cart($db);

// Fetch cart items
$cart_items = $cart->getUserCart($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Your Cart</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f7f7f7; margin:0; padding:0; }
        header { background: #4CAF50; color: white; padding: 20px; text-align: center; }
        nav { text-align:center; margin:10px 0; }
        nav a { text-decoration:none; margin:0 15px; color:#4CAF50; font-weight:bold; }
        nav a:hover { color:#333; }
        .container { width: 90%; margin: 20px auto; }
        table { width: 100%; border-collapse: collapse; background: white; }
        th, td { padding: 12px; border: 1px solid #ccc; text-align: left; }
        th { background: #4CAF50; color: white; }
        .clear-btn { padding: 8px 12px; background:#f44336; color:white; border:none; border-radius:5px; cursor:pointer; text-decoration:none; display:inline-block; }
        .clear-btn:hover { background:#d32f2f; }
        .remove-btn { padding: 4px 8px; background:#f44336; color:white; border:none; border-radius:3px; cursor:pointer; font-size:12px; }
        .remove-btn:hover { background:#d32f2f; }
        img { width: 100px; border-radius: 5px; }
        .pay-btn { padding: 8px 12px; background:#4CAF50; color:white; border:none; border-radius:5px; cursor:pointer; margin-left:10px; }
        .pay-btn:hover { background:#45a049; }
        .total-section { margin-top: 20px; text-align: right; background: white; padding: 15px; border-radius: 5px; }
        .total-amount { font-size: 20px; font-weight: bold; color: #4CAF50; }
        .button-group { margin-top: 15px; }
    </style>
</head>
<body>

<header>
    <h1>Your Cart</h1>
</header>

<nav>
    <a href="home.php">Home</a>
    <a href="logout.php">Logout</a>
</nav>

<div class="container">
<?php 
// Display success or error messages
if (isset($_SESSION['message'])): 
    $msg_type = $_SESSION['message_type'] ?? 'success';
    $msg_color = ($msg_type === 'success') ? '#4CAF50' : '#f44336';
?>
    <div style="background: <?= $msg_color; ?>; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; text-align: center;">
        <?= htmlspecialchars($_SESSION['message']); ?>
    </div>
<?php 
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
endif; 
?>

<?php if($cart_items && $cart_items->num_rows > 0): ?>
    <form action="payment.php" method="POST" id="paymentForm">
        <table>
            <tr>
                <th>Select</th>
                <th>Photo</th>
                <th>Event Name</th>
                <th>Start</th>
                <th>End</th>
                <th>Place</th>
                <th>Amount (₹)</th>
                <th>Action</th>
            </tr>
            <?php while($row = $cart_items->fetch_assoc()): ?>
            <tr>
                <td>
                    <!-- Send event_id instead of cart id -->
                    <input type="checkbox" 
                           name="event_ids[]" 
                           value="<?= htmlspecialchars($row['id']); ?>" 
                           class="event-checkbox"
                           data-amount="<?= isset($row['amount']) ? $row['amount'] : 0; ?>"
                           checked>
                </td>
                <td>
                    <?php 
                        $img = (!empty($row['event_photo']) && file_exists("images/".$row['event_photo'])) 
                               ? "images/".$row['event_photo'] 
                               : "images/placeholder.jpg"; 
                    ?>
                    <img src="<?= htmlspecialchars($img); ?>" alt="<?= htmlspecialchars($row['event_name'] ?? 'No Event'); ?>">
                </td>
                <td><?= htmlspecialchars($row['event_name'] ?? 'Event removed'); ?></td>
                <td>
                    <?= (!empty($row['start_datetime']) && $row['start_datetime'] != '0000-00-00 00:00:00') 
                        ? date('d-m-Y H:i', strtotime($row['start_datetime'])) 
                        : 'Not set'; ?>
                </td>
                <td>
                    <?= (!empty($row['end_datetime']) && $row['end_datetime'] != '0000-00-00 00:00:00') 
                        ? date('d-m-Y H:i', strtotime($row['end_datetime'])) 
                        : 'Not set'; ?>
                </td>
                <td><?= htmlspecialchars($row['event_place'] ?? '-'); ?></td>
                <td class="event-amount">
                    <?= (isset($row['amount']) && $row['amount'] > 0) 
                        ? '₹' . htmlspecialchars($row['amount']) 
                        : 'Free'; ?>
                </td>
                <td>
                    <a href="remove_from_cart.php?event_id=<?= $row['id']; ?>" 
                       class="remove-btn" 
                       onclick="return confirm('Remove this event from cart?');">Remove</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
        
        <div class="total-section">
            <div class="total-amount">
                Total: ₹<span id="totalAmount">0</span>
            </div>
            <div class="button-group">
                <a class="clear-btn" href="clear_cart.php" onclick="return confirm('Clear entire cart?');">Clear Cart</a>
                <button type="submit" class="pay-btn">Pay Selected (₹<span id="payButtonAmount">0</span>)</button>
            </div>
        </div>
    </form>
<?php else: ?>
    <p>Your cart is empty. <a href="home.php">Browse Events</a></p>
<?php endif; ?>
</div>

<script>
// Calculate total amount for selected events
function updateTotal() {
    let total = 0;
    document.querySelectorAll('.event-checkbox:checked').forEach(function(checkbox) {
        let amount = parseFloat(checkbox.getAttribute('data-amount')) || 0;
        total += amount;
    });
    document.getElementById('totalAmount').textContent = total.toFixed(2);
    document.getElementById('payButtonAmount').textContent = total.toFixed(2);
}

// Update total on page load
updateTotal();

// Update total when checkboxes change
document.querySelectorAll('.event-checkbox').forEach(function(checkbox) {
    checkbox.addEventListener('change', updateTotal);
});

// Validate form before submission
document.getElementById('paymentForm').addEventListener('submit', function(e) {
    let checkedBoxes = document.querySelectorAll('.event-checkbox:checked');
    if (checkedBoxes.length === 0) {
        alert('Please select at least one event to proceed with payment.');
        e.preventDefault();
        return false;
    }
    
    let total = parseFloat(document.getElementById('totalAmount').textContent);
    if (total === 0) {
        alert('Cannot process payment for free events.');
        e.preventDefault();
        return false;
    }
});
</script>

</body>
</html>